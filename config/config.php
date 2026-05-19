<?php
/**
 * Configuración central de la demo.
 *
 * Para la demostración se usa SQLite (cero configuración: no requiere instalar
 * un servidor de base de datos). En producción basta con cambiar DB_DRIVER a
 * 'mysql' y completar las credenciales de MySQL / MariaDB; el resto del código
 * funciona sin cambios porque toda la capa de datos usa PDO.
 */

return [
    'app' => [
        'name'      => 'Integration Hub — Demo',
        'version'   => '1.0.0',
        'env'       => getenv('APP_ENV') ?: 'demo',
        'url'       => getenv('APP_URL') ?: 'http://localhost:8000',
        'api_key'   => getenv('API_KEY') ?: 'demo-api-key-2026',
    ],

    'db' => [
        'driver'   => getenv('DB_DRIVER') ?: 'sqlite',
        'sqlite'   => __DIR__ . '/../database/integration_hub.sqlite',
        'host'     => getenv('DB_HOST') ?: '127.0.0.1',
        'port'     => getenv('DB_PORT') ?: '3306',
        'database' => getenv('DB_NAME') ?: 'integration_hub',
        'username' => getenv('DB_USER') ?: 'root',
        'password' => getenv('DB_PASS') ?: '',
        'charset'  => 'utf8mb4',
    ],

    // Integración con ERP / sistema de gestión externo.
    'erp' => [
        'base_url' => getenv('ERP_URL') ?: 'https://erp-externo.example.com/api/v1',
        'api_key'  => getenv('ERP_KEY') ?: 'demo-erp-key',
        // En la demo el conector ERP funciona en modo simulación (datos de
        // ejemplo). En producción se cambia a false y se realizan llamadas HTTP
        // reales contra la API del sistema de gestión del cliente.
        'simulate' => true,
    ],

    // Integración con Botmaker (mensajería y campañas de WhatsApp).
    'botmaker' => [
        'base_url'     => getenv('BOTMAKER_URL') ?: 'https://go.botmaker.com/api/v1.0',
        'access_token' => getenv('BOTMAKER_TOKEN') ?: 'demo-botmaker-token',
        'simulate'     => true,
    ],

    'webhooks' => [
        // Secreto usado para firmar (HMAC-SHA256) los webhooks salientes.
        'signing_secret' => getenv('WEBHOOK_SECRET') ?: 'demo-webhook-secret',
        'timeout'        => 4, // segundos
        // En la demo la entrega se simula (el payload se firma igual). El
        // servidor embebido de PHP es de un solo hilo: una entrega HTTP real
        // hacia el mismo servidor lo bloquearía. En producción se pone false.
        'simulate'       => true,
    ],
];
