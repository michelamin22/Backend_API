<?php
namespace App\Controllers;

use App\Core\ApiException;
use App\Core\Request;
use App\Models\Client;
use App\Models\Message;
use App\Services\BotmakerService;

/** Endpoints de mensajería y campañas (integración con Botmaker). */
class MessageController
{
    public static function index(Request $req): array
    {
        $messages = Message::all('', [], 'id DESC', 100);
        return ['ok' => true, 'count' => count($messages), 'data' => $messages];
    }

    public static function templates(Request $req): array
    {
        return ['ok' => true, 'data' => (new BotmakerService())->templates()];
    }

    /**
     * Envía un mensaje individual de WhatsApp vía Botmaker.
     * Acepta una plantilla + variables, o un texto libre.
     */
    public static function send(Request $req): array
    {
        $body = $req->body();
        if (empty($body['phone'])) {
            throw new ApiException("El campo 'phone' es obligatorio", 422);
        }

        $botmaker = new BotmakerService();
        $template = $body['template'] ?? 'campania_generica';
        $vars     = $body['vars'] ?? [];
        if (!empty($body['text'])) {
            $vars['texto'] = $body['text'];
        }

        $result = $botmaker->send(
            $body['phone'],
            $body['name'] ?? 'Cliente',
            $template,
            $vars,
            $body['context'] ?? 'Envío manual'
        );

        return ['ok' => true, 'message' => 'Mensaje enviado vía Botmaker', 'data' => $result];
    }

    /**
     * Envía una campaña. Si no se indican destinatarios, se envía a todos los
     * clientes que tengan teléfono cargado.
     */
    public static function campaign(Request $req): array
    {
        $body = $req->body();
        if (empty($body['name']) || empty($body['text'])) {
            throw new ApiException("Los campos 'name' y 'text' son obligatorios", 422);
        }

        $recipients = $body['recipients'] ?? [];
        if (!$recipients) {
            foreach (Client::all('phone IS NOT NULL AND phone != ""') as $client) {
                $recipients[] = ['phone' => $client['phone'], 'name' => $client['name']];
            }
        }
        if (!$recipients) {
            throw new ApiException('No hay destinatarios con teléfono para la campaña', 422);
        }

        $result = (new BotmakerService())->campaign($body['name'], $recipients, $body['text']);
        return ['ok' => true, 'message' => 'Campaña enviada', 'data' => $result];
    }
}
