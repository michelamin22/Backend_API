<?php
namespace App\Services;

use App\Models\Message;
use App\Support\Log;

/**
 * Integración con Botmaker (mensajería y campañas de WhatsApp).
 *
 * Este servicio representa la "continuación y mejoras sobre la integración
 * existente con Botmaker" mencionada en el proyecto: centraliza el envío de
 * mensajes transaccionales y de campañas, con plantillas y registro de cada
 * envío.
 *
 * En modo simulación no realiza llamadas externas; registra el mensaje como
 * enviado. En producción ('botmaker.simulate' = false) usa la API real de
 * Botmaker (endpoint /message/v2).
 */
class BotmakerService
{
    private array $config;

    /** Plantillas de mensajes transaccionales. */
    private const TEMPLATES = [
        'presupuesto_enviado'   => '¡Hola {cliente}! Te enviamos el presupuesto {codigo} por un total de ${total}. Tiene validez hasta el {vence}. ¿Lo revisamos juntos?',
        'presupuesto_aprobado'  => '¡Gracias {cliente}! Confirmamos la aprobación del presupuesto {codigo}. Ya generamos tu pedido y te avisamos cuando esté listo. 🚀',
        'presupuesto_rechazado' => 'Hola {cliente}, registramos que el presupuesto {codigo} no avanzó. Si quieres, lo ajustamos a tu necesidad. ¡Quedamos a disposición!',
        'venta_confirmada'      => '¡Hola {cliente}! Tu compra por ${total} fue confirmada. Gracias por elegirnos.',
        'campania_generica'     => '{texto}',
    ];

    public function __construct()
    {
        $this->config = (require __DIR__ . '/../../config/config.php')['botmaker'];
    }

    /**
     * Envía un mensaje individual usando una plantilla.
     *
     * @param string $template clave de self::TEMPLATES
     * @param array  $vars     variables a interpolar ({cliente}, {codigo}, ...)
     */
    public function send(string $phone, string $recipientName, string $template, array $vars = [], ?string $context = null, ?string $campaign = null): array
    {
        $body = $this->renderTemplate($template, $vars);
        $result = $this->dispatch($phone, $body);

        $messageId = Message::create([
            'channel'             => 'whatsapp',
            'recipient'           => $phone,
            'recipient_name'      => $recipientName,
            'template'            => $template,
            'body'                => $body,
            'campaign'            => $campaign,
            'status'              => $result['status'],
            'provider'            => 'botmaker',
            'provider_message_id' => $result['provider_message_id'],
            'context'             => $context,
        ]);

        Log::record('outbound', 'Botmaker', 'messages', 'send', $result['status'],
            "Mensaje '{$template}' a {$recipientName} ({$phone})",
            ['message_id' => $messageId, 'body' => $body]);

        return ['id' => $messageId, 'body' => $body] + $result;
    }

    /**
     * Envía una campaña a una lista de destinatarios.
     * @param array $recipients lista de ['phone' => ..., 'name' => ...]
     */
    public function campaign(string $name, array $recipients, string $text): array
    {
        $sent = [];
        foreach ($recipients as $r) {
            $sent[] = $this->send(
                $r['phone'], $r['name'] ?? 'Cliente',
                'campania_generica', ['texto' => $text],
                'Campaña', $name
            );
        }

        Log::record('outbound', 'Botmaker', 'campaigns', 'campaign', 'success',
            "Campaña '{$name}' enviada a " . count($sent) . ' destinatario(s)');

        return ['campaign' => $name, 'total' => count($sent), 'messages' => $sent];
    }

    public function templates(): array
    {
        return array_keys(self::TEMPLATES);
    }

    private function renderTemplate(string $template, array $vars): string
    {
        $text = self::TEMPLATES[$template] ?? ($vars['texto'] ?? '');
        foreach ($vars as $key => $value) {
            $text = str_replace('{' . $key . '}', (string) $value, $text);
        }
        return $text;
    }

    /** Realiza el envío contra Botmaker (o lo simula en la demo). */
    private function dispatch(string $phone, string $body): array
    {
        if ($this->config['simulate']) {
            return [
                'status'              => 'sent',
                'provider_message_id' => 'BM-' . strtoupper(bin2hex(random_bytes(5))),
            ];
        }

        // Llamada real a la API de Botmaker.
        $ch = curl_init($this->config['base_url'] . '/message/v2');
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'access-token: ' . $this->config['access_token'],
            ],
            CURLOPT_POSTFIELDS => json_encode([
                'chatPlatform'    => 'whatsapp',
                'chatChannelNumber' => $phone,
                'platformContactId' => $phone,
                'messageText'     => $body,
            ]),
        ]);
        $raw  = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $ok = $code >= 200 && $code < 300;
        return [
            'status'              => $ok ? 'sent' : 'failed',
            'provider_message_id' => $ok ? (json_decode($raw, true)['messageId'] ?? null) : null,
        ];
    }
}
