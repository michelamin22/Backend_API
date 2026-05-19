<?php
namespace App\Controllers;

use App\Core\Request;
use App\Models\Budget;
use App\Models\Client;
use App\Models\IntegrationLog;
use App\Models\Message;
use App\Models\Product;
use App\Models\Sale;
use App\Models\WebhookDelivery;

/** Resumen agregado para el panel de la demo. */
class StatsController
{
    public static function stats(Request $req): array
    {
        $byStatus = [];
        foreach (Budget::query('SELECT status, COUNT(*) c FROM budgets GROUP BY status') as $row) {
            $byStatus[$row['status']] = (int) $row['c'];
        }

        $salesTotal = Sale::query('SELECT COALESCE(SUM(total),0) t FROM sales')[0]['t'];
        $stockValue = Product::query('SELECT COALESCE(SUM(price * stock_qty),0) t FROM products')[0]['t'];

        return [
            'ok'   => true,
            'data' => [
                'counts' => [
                    'clients'            => Client::count(),
                    'products'           => Product::count(),
                    'sales'              => Sale::count(),
                    'budgets'            => Budget::count(),
                    'messages'           => Message::count(),
                    'webhook_deliveries' => WebhookDelivery::count(),
                    'integration_logs'   => IntegrationLog::count(),
                ],
                'budgets_by_status' => $byStatus,
                'sales_total'       => round((float) $salesTotal, 2),
                'stock_value'       => round((float) $stockValue, 2),
                'recent_logs'       => IntegrationLog::all('', [], 'id DESC', 6),
            ],
        ];
    }

    /** Estado de salud del servicio (health check). */
    public static function health(Request $req): array
    {
        $config = require __DIR__ . '/../../config/config.php';
        return [
            'ok'      => true,
            'service' => $config['app']['name'],
            'version' => $config['app']['version'],
            'env'     => $config['app']['env'],
            'db'      => $config['db']['driver'],
            'time'    => gmdate('c'),
        ];
    }
}
