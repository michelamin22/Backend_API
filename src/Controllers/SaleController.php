<?php
namespace App\Controllers;

use App\Core\ApiException;
use App\Core\Request;
use App\Models\Client;
use App\Models\Sale;
use App\Support\Log;

/** Endpoints REST de Ventas. */
class SaleController
{
    public static function index(Request $req): array
    {
        $sales = Sale::query(
            'SELECT s.*, c.name AS client_name
               FROM sales s LEFT JOIN clients c ON c.id = s.client_id
              ORDER BY s.id DESC LIMIT 200'
        );
        return ['ok' => true, 'count' => count($sales), 'data' => $sales];
    }

    public static function store(Request $req): array
    {
        $body  = $req->body();
        $items = $body['items'] ?? [];

        if (empty($body['client_id'])) {
            throw new ApiException("El campo 'client_id' es obligatorio", 422);
        }
        if (!Client::find($body['client_id'])) {
            throw new ApiException('El cliente indicado no existe', 422);
        }

        $total = $body['total'] ?? self::sumItems($items);

        $id = Sale::create([
            'external_id' => $body['external_id'] ?? null,
            'client_id'   => $body['client_id'],
            'total'       => $total,
            'status'      => $body['status'] ?? 'confirmada',
            'channel'     => $body['channel'] ?? 'api',
            'items_json'  => json_encode($items, JSON_UNESCAPED_UNICODE),
            'source'      => $body['source'] ?? 'local',
        ]);

        Log::record('inbound', 'API', 'sales', 'create', 'success',
            "Venta registrada vía API REST (total \${$total})");

        return ['ok' => true, 'message' => 'Venta registrada', 'data' => Sale::find($id)];
    }

    private static function sumItems(array $items): float
    {
        $total = 0.0;
        foreach ($items as $item) {
            $total += (float) ($item['qty'] ?? 0) * (float) ($item['unit_price'] ?? 0);
        }
        return $total;
    }
}
