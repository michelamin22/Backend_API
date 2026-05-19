<?php
namespace App\Controllers;

use App\Core\ApiException;
use App\Core\Request;
use App\Models\Budget;
use App\Models\Client;
use App\Models\Product;
use App\Models\WebhookDelivery;
use App\Models\WebhookSubscription;
use App\Support\Log;

/**
 * Gestión de webhooks: suscripciones, entregas salientes y recepción de
 * webhooks entrantes desde sistemas externos.
 */
class WebhookController
{
    /** Lista las suscripciones de webhooks salientes. */
    public static function subscriptions(Request $req): array
    {
        $subs = WebhookSubscription::all('', [], 'id ASC');
        return ['ok' => true, 'count' => count($subs), 'data' => $subs];
    }

    /** Registra una nueva suscripción de webhook. */
    public static function createSubscription(Request $req): array
    {
        $body = $req->body();
        if (empty($body['event']) || empty($body['target_url'])) {
            throw new ApiException("Los campos 'event' y 'target_url' son obligatorios", 422);
        }

        $id = WebhookSubscription::create([
            'event'       => $body['event'],
            'target_url'  => $body['target_url'],
            'description' => $body['description'] ?? null,
            'active'      => 1,
        ]);

        Log::record('inbound', 'Webhook', 'webhooks', 'subscribe', 'success',
            "Suscripción al evento '{$body['event']}' → {$body['target_url']}");

        return ['ok' => true, 'message' => 'Suscripción registrada', 'data' => WebhookSubscription::find($id)];
    }

    /** Historial de entregas de webhooks salientes. */
    public static function deliveries(Request $req): array
    {
        $rows = WebhookDelivery::all('', [], 'id DESC', 60);
        foreach ($rows as &$row) {
            $row['payload'] = $row['payload'] ? json_decode($row['payload'], true) : null;
        }
        return ['ok' => true, 'count' => count($rows), 'data' => $rows];
    }

    /**
     * Receptor de webhooks entrantes desde sistemas externos.
     * El sistema externo notifica un evento y aquí se procesa.
     */
    public static function incoming(Request $req): array
    {
        $body  = $req->body();
        $event = $body['event'] ?? 'unknown';
        $data  = $body['data'] ?? [];

        Log::record('inbound', 'Webhook', 'webhooks', $event, 'info',
            "Webhook entrante recibido: '{$event}'", $body);

        // Procesamiento según el tipo de evento.
        $outcome = match ($event) {
            'stock.updated'  => self::applyStockUpdate($data),
            'client.created' => self::applyClientCreated($data),
            'budget.status_changed' => self::applyBudgetStatus($data),
            default => 'Evento recibido y registrado (sin procesador específico)',
        };

        return ['ok' => true, 'message' => 'Webhook procesado', 'event' => $event, 'outcome' => $outcome];
    }

    /**
     * Endpoint "echo": receptor de webhooks incluido en la demo. Sirve como
     * destino real para probar la entrega de webhooks salientes de punta a punta.
     */
    public static function echo(Request $req): array
    {
        return [
            'ok'        => true,
            'received'  => true,
            'event'     => $req->body()['event'] ?? null,
            'signature' => $req->header('x-signature'),
            'note'      => 'Webhook recibido correctamente por el endpoint de prueba',
        ];
    }

    // ---- Procesadores de eventos entrantes ---------------------------------

    private static function applyStockUpdate(array $data): string
    {
        if (empty($data['sku'])) {
            return 'Sin SKU en el payload; no se aplicó ningún cambio';
        }
        $product = Product::findBy('sku', $data['sku']);
        if (!$product) {
            return "Producto {$data['sku']} no encontrado";
        }
        Product::update($product['id'], ['stock_qty' => (int) ($data['stock_qty'] ?? $product['stock_qty'])]);
        return "Stock de {$data['sku']} actualizado a {$data['stock_qty']}";
    }

    private static function applyClientCreated(array $data): string
    {
        if (empty($data['name'])) {
            return 'Sin nombre en el payload; no se creó el cliente';
        }
        Client::create([
            'external_id' => $data['external_id'] ?? null,
            'name'        => $data['name'],
            'email'       => $data['email'] ?? null,
            'phone'       => $data['phone'] ?? null,
            'source'      => 'webhook',
        ]);
        return "Cliente '{$data['name']}' creado desde webhook entrante";
    }

    private static function applyBudgetStatus(array $data): string
    {
        if (empty($data['code'])) {
            return 'Sin código de presupuesto en el payload';
        }
        $budget = Budget::findBy('code', $data['code']);
        if (!$budget) {
            return "Presupuesto {$data['code']} no encontrado";
        }
        Budget::update($budget['id'], ['status' => $data['status'] ?? $budget['status']]);
        return "Presupuesto {$data['code']} sincronizado a estado '{$data['status']}'";
    }
}
