<?php
namespace App\Services;

use App\Models\Budget;
use App\Models\BudgetStatusHistory;
use App\Models\Client;
use App\Models\Product;
use App\Models\Sale;
use App\Support\Log;

/**
 * Orquesta la lógica de negocio que se dispara al cambiar el estado de un
 * presupuesto. Es el corazón de la "sincronización de cambios de presupuestos
 * y estados" que pide el proyecto.
 *
 * Al cambiar un estado se encadenan automáticamente:
 *   enviado    -> mensaje Botmaker al cliente   + webhook budget.sent
 *   aprobado   -> genera la venta, descuenta stock, avisa al cliente,
 *                 webhook budget.approved
 *   rechazado  -> mensaje Botmaker              + webhook budget.rejected
 *   (siempre)  -> webhook budget.status_changed
 */
class SyncService
{
    private WebhookDispatcher $webhooks;
    private BotmakerService   $botmaker;

    public function __construct()
    {
        $this->webhooks = new WebhookDispatcher();
        $this->botmaker = new BotmakerService();
    }

    /**
     * Procesa un cambio de estado de presupuesto.
     * @return array detalle de las acciones encadenadas (para mostrar en la demo)
     */
    public function onBudgetStatusChanged(array $budget, string $from, string $to): array
    {
        $actions = [];
        $client  = $budget['client_id'] ? Client::find($budget['client_id']) : null;

        // 1) Historial de estados (trazabilidad).
        BudgetStatusHistory::create([
            'budget_id'   => $budget['id'],
            'from_status' => $from,
            'to_status'   => $to,
            'note'        => "Transición {$from} → {$to}",
        ]);
        $actions[] = "Historial registrado: {$from} → {$to}";

        Log::record('internal', 'API', 'budgets', 'status_change', 'info',
            "Presupuesto {$budget['code']}: {$from} → {$to}");

        // 2) Acciones específicas por estado.
        if ($to === 'aprobado') {
            $sale = $this->createSaleFromBudget($budget);
            $actions[] = "Venta #{$sale['id']} generada automáticamente (\${$sale['total']})";
            $actions[] = $this->discountStock($budget);

            if ($client) {
                $this->botmaker->send($client['phone'], $client['name'], 'presupuesto_aprobado',
                    ['cliente' => $client['name'], 'codigo' => $budget['code']],
                    "Presupuesto {$budget['code']}");
                $actions[] = "Mensaje Botmaker enviado a {$client['name']}";
            }
        } elseif ($to === 'enviado' && $client) {
            $this->botmaker->send($client['phone'], $client['name'], 'presupuesto_enviado', [
                'cliente' => $client['name'],
                'codigo'  => $budget['code'],
                'total'   => number_format((float) $budget['total'], 2),
                'vence'   => $budget['valid_until'] ?? 's/d',
            ], "Presupuesto {$budget['code']}");
            $actions[] = "Mensaje Botmaker enviado a {$client['name']}";
        } elseif ($to === 'rechazado' && $client) {
            $this->botmaker->send($client['phone'], $client['name'], 'presupuesto_rechazado',
                ['cliente' => $client['name'], 'codigo' => $budget['code']],
                "Presupuesto {$budget['code']}");
            $actions[] = "Mensaje Botmaker enviado a {$client['name']}";
        }

        // 3) Webhooks salientes hacia sistemas externos.
        $eventMap = ['enviado' => 'budget.sent', 'aprobado' => 'budget.approved', 'rechazado' => 'budget.rejected'];
        $payload  = [
            'budget_code' => $budget['code'],
            'client'      => $client['name'] ?? null,
            'total'       => (float) $budget['total'],
            'from_status' => $from,
            'to_status'   => $to,
        ];

        if (isset($eventMap[$to])) {
            $r = $this->webhooks->dispatch($eventMap[$to], $payload);
            $actions[] = "Webhook '{$eventMap[$to]}' despachado a {$r['subscribers']} suscriptor(es)";
        }
        $r = $this->webhooks->dispatch('budget.status_changed', $payload);
        $actions[] = "Webhook 'budget.status_changed' despachado a {$r['subscribers']} suscriptor(es)";

        return $actions;
    }

    /** Genera una venta a partir de un presupuesto aprobado. */
    private function createSaleFromBudget(array $budget): array
    {
        $id = Sale::create([
            'client_id'  => $budget['client_id'],
            'budget_id'  => $budget['id'],
            'total'      => $budget['total'],
            'status'     => 'confirmada',
            'channel'    => 'presupuesto',
            'items_json' => $budget['items_json'],
            'source'     => 'auto-budget',
        ]);
        Log::record('internal', 'API', 'sales', 'create', 'success',
            "Venta generada desde presupuesto {$budget['code']}", ['sale_id' => $id]);

        return ['id' => $id, 'total' => $budget['total']];
    }

    /** Descuenta del stock las líneas del presupuesto aprobado. */
    private function discountStock(array $budget): string
    {
        $items   = json_decode($budget['items_json'] ?? '[]', true) ?: [];
        $updated = 0;

        foreach ($items as $item) {
            if (empty($item['sku'])) {
                continue;
            }
            $product = Product::findBy('sku', $item['sku']);
            if ($product) {
                $newQty = max(0, (int) $product['stock_qty'] - (int) ($item['qty'] ?? 0));
                Product::update($product['id'], ['stock_qty' => $newQty]);
                $updated++;
            }
        }
        return "Stock actualizado en {$updated} producto(s)";
    }
}
