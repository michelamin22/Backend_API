<?php
namespace App\Controllers;

use App\Core\ApiException;
use App\Core\Request;
use App\Models\Budget;
use App\Models\BudgetStatusHistory;
use App\Models\Client;
use App\Services\SyncService;
use App\Support\Log;

/** Endpoints REST de Presupuestos + sincronización de estados. */
class BudgetController
{
    public static function index(Request $req): array
    {
        $budgets = Budget::query(
            'SELECT b.*, c.name AS client_name
               FROM budgets b LEFT JOIN clients c ON c.id = b.client_id
              ORDER BY b.id DESC LIMIT 200'
        );
        return ['ok' => true, 'count' => count($budgets), 'data' => $budgets];
    }

    public static function show(Request $req): array
    {
        $budget = Budget::find($req->param('id'));
        if (!$budget) {
            throw new ApiException('Presupuesto no encontrado', 404);
        }
        $budget['items']   = json_decode($budget['items_json'] ?? '[]', true);
        $budget['history'] = BudgetStatusHistory::all('budget_id = ?', [$budget['id']], 'id ASC');
        return ['ok' => true, 'data' => $budget];
    }

    public static function store(Request $req): array
    {
        $body  = $req->body();
        $items = $body['items'] ?? [];

        if (empty($body['client_id']) || !Client::find($body['client_id'])) {
            throw new ApiException("Se requiere un 'client_id' válido", 422);
        }

        $total = $body['total'] ?? self::sumItems($items);
        $code  = $body['code'] ?? 'PRE-' . str_pad((string) (Budget::count() + 1), 4, '0', STR_PAD_LEFT);

        $id = Budget::create([
            'external_id' => $body['external_id'] ?? null,
            'code'        => $code,
            'client_id'   => $body['client_id'],
            'total'       => $total,
            'status'      => 'borrador',
            'valid_until' => $body['valid_until'] ?? date('Y-m-d', strtotime('+30 days')),
            'notes'       => $body['notes'] ?? null,
            'items_json'  => json_encode($items, JSON_UNESCAPED_UNICODE),
            'source'      => $body['source'] ?? 'local',
        ]);

        Log::record('inbound', 'API', 'budgets', 'create', 'success', "Presupuesto {$code} creado");
        return ['ok' => true, 'message' => 'Presupuesto creado', 'data' => Budget::find($id)];
    }

    /**
     * Cambia el estado de un presupuesto y dispara la sincronización
     * automática (ventas, stock, mensajería y webhooks).
     */
    public static function changeStatus(Request $req): array
    {
        $budget = Budget::find($req->param('id'));
        if (!$budget) {
            throw new ApiException('Presupuesto no encontrado', 404);
        }

        $newStatus = (string) $req->input('status', '');
        if (!in_array($newStatus, Budget::STATUSES, true)) {
            throw new ApiException(
                "Estado inválido. Valores permitidos: " . implode(', ', Budget::STATUSES), 422
            );
        }

        $oldStatus = $budget['status'];
        if ($oldStatus === $newStatus) {
            throw new ApiException("El presupuesto ya está en estado '{$newStatus}'", 409);
        }

        Budget::update($budget['id'], [
            'status'     => $newStatus,
            'updated_at' => gmdate('Y-m-d H:i:s'),
        ]);

        // Encadena toda la lógica de negocio asociada al cambio de estado.
        $actions = (new SyncService())->onBudgetStatusChanged($budget, $oldStatus, $newStatus);

        return [
            'ok'      => true,
            'message' => "Presupuesto {$budget['code']}: {$oldStatus} → {$newStatus}",
            'budget'  => Budget::find($budget['id']),
            'chain'   => $actions, // acciones automáticas encadenadas
        ];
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
