<?php
namespace App\Services;

use App\Models\WebhookSubscription;
use App\Models\WebhookDelivery;
use App\Support\Log;

/**
 * Despacha webhooks salientes hacia los sistemas suscriptos.
 *
 * Cada entrega:
 *  - se firma con HMAC-SHA256 (cabecera X-Signature) para que el receptor
 *    pueda validar la autenticidad;
 *  - se realiza por HTTP POST real;
 *  - queda registrada en webhook_deliveries (código de respuesta, cuerpo,
 *    estado) para auditoría y reintentos.
 */
class WebhookDispatcher
{
    private string $secret;
    private int    $timeout;
    private bool   $simulate;

    public function __construct()
    {
        $cfg = (require __DIR__ . '/../../config/config.php')['webhooks'];
        $this->secret   = $cfg['signing_secret'];
        $this->timeout  = $cfg['timeout'];
        $this->simulate = $cfg['simulate'];
    }

    /**
     * Emite un evento hacia todas las suscripciones que lo escuchan.
     * @return array resumen de entregas realizadas
     */
    public function dispatch(string $event, array $data): array
    {
        $subscriptions = WebhookSubscription::query(
            'SELECT * FROM webhook_subscriptions WHERE active = 1 AND (event = ? OR event = ?)',
            [$event, '*']
        );

        $envelope = [
            'event'       => $event,
            'occurred_at' => gmdate('c'),
            'data'        => $data,
        ];
        $payload   = json_encode($envelope, JSON_UNESCAPED_UNICODE);
        $signature = 'sha256=' . hash_hmac('sha256', $payload, $this->secret);

        $deliveries = [];
        foreach ($subscriptions as $sub) {
            $result = $this->deliver($sub['target_url'], $payload, $signature);

            $deliveryId = WebhookDelivery::create([
                'subscription_id' => $sub['id'],
                'event'           => $event,
                'target_url'      => $sub['target_url'],
                'payload'         => $payload,
                'signature'       => $signature,
                'response_code'   => $result['code'],
                'response_body'   => $result['body'],
                'status'          => $result['ok'] ? 'success' : 'failed',
                'attempts'        => 1,
            ]);

            Log::record('outbound', 'Webhook', 'webhooks', $event,
                $result['ok'] ? 'success' : 'error',
                ($result['ok'] ? 'Webhook entregado a ' : 'Fallo al entregar webhook a ') . $sub['target_url'],
                ['delivery_id' => $deliveryId, 'http_code' => $result['code']]);

            $deliveries[] = [
                'delivery_id'  => $deliveryId,
                'target_url'   => $sub['target_url'],
                'http_code'    => $result['code'],
                'status'       => $result['ok'] ? 'success' : 'failed',
            ];
        }

        return [
            'event'       => $event,
            'signature'   => $signature,
            'subscribers' => count($subscriptions),
            'deliveries'  => $deliveries,
        ];
    }

    /** POST HTTP firmado hacia la URL del suscriptor. */
    private function deliver(string $url, string $payload, string $signature): array
    {
        // Modo demo: se omite la llamada HTTP real (el payload ya va firmado).
        if ($this->simulate) {
            return ['ok' => true, 'code' => 202, 'body' => '{"accepted":true,"mode":"simulado"}'];
        }

        if (!function_exists('curl_init')) {
            return ['ok' => false, 'code' => 0, 'body' => 'cURL no disponible'];
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => $this->timeout,
            CURLOPT_POSTFIELDS     => $payload,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'X-Signature: ' . $signature,
                'X-Webhook-Event: integration-hub',
            ],
        ]);
        $body  = curl_exec($ch);
        $code  = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        return [
            'ok'   => $code >= 200 && $code < 300,
            'code' => $code,
            'body' => $body !== false ? substr((string) $body, 0, 500) : $error,
        ];
    }
}
