<?php
namespace App\Support;

use App\Models\IntegrationLog;

/**
 * Registro centralizado de actividad de integraciones. Cada operación que
 * entra o sale del sistema deja una traza auditable; es la base para el
 * "buen manejo de debugging y análisis de integraciones complejas" que pide
 * el proyecto.
 */
class Log
{
    /**
     * @param string $direction inbound | outbound | internal
     */
    public static function record(
        string $direction,
        string $system,
        string $entity,
        string $action,
        string $status,
        string $message,
        $payload = null
    ): int {
        return IntegrationLog::create([
            'direction' => $direction,
            'system'    => $system,
            'entity'    => $entity,
            'action'    => $action,
            'status'    => $status,
            'message'   => $message,
            'payload'   => $payload !== null ? json_encode($payload, JSON_UNESCAPED_UNICODE) : null,
        ]);
    }
}
