<?php
namespace App\Controllers;

use App\Core\ApiException;
use App\Core\Request;
use App\Models\Budget;
use App\Models\Client;
use App\Models\IntegrationLog;
use App\Models\Product;
use App\Models\Sale;
use App\Services\ErpConnector;
use App\Support\Log;

/**
 * Integración con el ERP / sistema de gestión externo.
 * Importa datos hacia nuestro sistema y exporta datos hacia el sistema externo.
 */
class IntegrationController
{
    /**
     * Importa una entidad desde el ERP.
     * POST /api/integrations/erp/import/{entity}   entity = clients|stock|sales|budgets
     */
    public static function importErp(Request $req): array
    {
        $entity = $req->param('entity');
        $erp    = new ErpConnector();

        $result = match ($entity) {
            'clients' => self::importClients($erp->fetchClients()),
            'stock'   => self::importStock($erp->fetchStock()),
            'sales'   => self::importSales($erp->fetchSales()),
            'budgets' => self::importBudgets($erp->fetchBudgets()),
            default   => throw new ApiException("Entidad no soportada: '{$entity}'", 422),
        };

        Log::record('inbound', 'ERP', $entity, 'import', 'success',
            "Importación de {$entity}: {$result['imported']} nuevo(s), {$result['updated']} actualizado(s)",
            $result);

        return ['ok' => true, 'message' => "Importación de '{$entity}' completada", 'data' => $result];
    }

    /**
     * Exporta una entidad de nuestro sistema hacia el ERP.
     * POST /api/integrations/erp/export/{entity}
     */
    public static function exportErp(Request $req): array
    {
        $entity = $req->param('entity');
        $erp    = new ErpConnector();

        $records = match ($entity) {
            'clients' => Client::all('', [], 'id DESC', 50),
            'budgets' => Budget::all('', [], 'id DESC', 50),
            'sales'   => Sale::all('', [], 'id DESC', 50),
            default   => throw new ApiException("Entidad no exportable: '{$entity}'", 422),
        };

        $sent = [];
        foreach ($records as $record) {
            $response = $erp->push($entity, $record);
            $sent[]   = ['local_id' => $record['id'], 'erp_id' => $response['erp_id'] ?? null];
        }

        Log::record('outbound', 'ERP', $entity, 'export', 'success',
            "Exportación de {$entity}: " . count($sent) . ' registro(s) enviados al ERP', $sent);

        return [
            'ok'      => true,
            'message' => "Exportación de '{$entity}' al ERP completada",
            'data'    => ['exported' => count($sent), 'records' => $sent],
        ];
    }

    /** Devuelve el registro de actividad de integraciones (debugging / auditoría). */
    public static function logs(Request $req): array
    {
        $logs = IntegrationLog::all('', [], 'id DESC', 80);
        foreach ($logs as &$log) {
            $log['payload'] = $log['payload'] ? json_decode($log['payload'], true) : null;
        }
        return ['ok' => true, 'count' => count($logs), 'data' => $logs];
    }

    // ---- Mapeo e importación por entidad -----------------------------------

    private static function importClients(array $rows): array
    {
        $imported = $updated = 0;
        foreach ($rows as $row) {
            $data = [
                'external_id' => $row['id_cliente'],
                'name'        => $row['razon_social'],
                'document'    => $row['cuit'],
                'email'       => $row['email'],
                'phone'       => $row['telefono'],
                'address'     => $row['domicilio'],
                'source'      => 'erp',
            ];
            $existing = Client::findBy('external_id', $row['id_cliente']);
            if ($existing) {
                Client::update($existing['id'], $data);
                $updated++;
            } else {
                Client::create($data);
                $imported++;
            }
        }
        return ['entity' => 'clients', 'received' => count($rows), 'imported' => $imported, 'updated' => $updated];
    }

    private static function importStock(array $rows): array
    {
        $imported = $updated = 0;
        foreach ($rows as $row) {
            $data = [
                'external_id' => $row['codigo'],
                'sku'         => $row['codigo'],
                'name'        => $row['descripcion'],
                'price'       => $row['precio'],
                'stock_qty'   => $row['existencia'],
                'warehouse'   => $row['deposito'],
                'source'      => 'erp',
            ];
            $existing = Product::findBy('sku', $row['codigo']);
            if ($existing) {
                Product::update($existing['id'], $data);
                $updated++;
            } else {
                Product::create($data);
                $imported++;
            }
        }
        return ['entity' => 'stock', 'received' => count($rows), 'imported' => $imported, 'updated' => $updated];
    }

    private static function importSales(array $rows): array
    {
        $imported = $updated = 0;
        foreach ($rows as $row) {
            $client = Client::findBy('external_id', $row['id_cliente']);
            $data = [
                'external_id' => $row['nro_comprobante'],
                'client_id'   => $client['id'] ?? null,
                'total'       => $row['importe_total'],
                'status'      => $row['estado'],
                'channel'     => 'erp',
                'sold_at'     => $row['fecha'],
                'source'      => 'erp',
            ];
            $existing = Sale::findBy('external_id', $row['nro_comprobante']);
            if ($existing) {
                Sale::update($existing['id'], $data);
                $updated++;
            } else {
                Sale::create($data);
                $imported++;
            }
        }
        return ['entity' => 'sales', 'received' => count($rows), 'imported' => $imported, 'updated' => $updated];
    }

    private static function importBudgets(array $rows): array
    {
        // Mapeo de estados del ERP a los estados de nuestro sistema.
        $statusMap = ['pendiente' => 'enviado', 'aceptado' => 'aprobado', 'anulado' => 'rechazado'];

        $imported = $updated = 0;
        foreach ($rows as $row) {
            $client = Client::findBy('external_id', $row['id_cliente']);
            $data = [
                'external_id' => $row['nro_presupuesto'],
                'code'        => $row['nro_presupuesto'],
                'client_id'   => $client['id'] ?? null,
                'total'       => $row['total'],
                'status'      => $statusMap[$row['estado_erp']] ?? 'borrador',
                'valid_until' => $row['vencimiento'],
                'source'      => 'erp',
            ];
            $existing = Budget::findBy('code', $row['nro_presupuesto']);
            if ($existing) {
                Budget::update($existing['id'], $data);
                $updated++;
            } else {
                Budget::create($data);
                $imported++;
            }
        }
        return ['entity' => 'budgets', 'received' => count($rows), 'imported' => $imported, 'updated' => $updated];
    }
}
