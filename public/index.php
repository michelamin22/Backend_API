<?php
/**
 * Front controller / router de la API.
 *
 * Arranque de la demo:
 *   php -S localhost:8000 -t public public/index.php
 *
 * - Las rutas que empiezan con /api/* las maneja la API REST.
 * - Cualquier otra ruta sirve el panel de demostración (dashboard.html).
 */

declare(strict_types=1);

use App\Core\ApiException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;

error_reporting(E_ALL);
ini_set('display_errors', '1');

// --- Autoloader PSR-4 simple (sin Composer, para que la demo corra ya) ------
spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    if (str_starts_with($class, $prefix)) {
        $relative = str_replace('\\', '/', substr($class, strlen($prefix)));
        $file = __DIR__ . '/../src/' . $relative . '.php';
        if (is_file($file)) {
            require $file;
        }
    }
});

$request = Request::capture();

// --- CORS preflight ---------------------------------------------------------
if ($request->method === 'OPTIONS') {
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Headers: Content-Type, X-Api-Key');
    header('Access-Control-Allow-Methods: GET, POST, PATCH, PUT, DELETE, OPTIONS');
    http_response_code(204);
    exit;
}

// --- Si no es /api, servir el panel de demostración -------------------------
if (!str_starts_with($request->path, '/api')) {
    header('Content-Type: text/html; charset=utf-8');
    readfile(__DIR__ . '/dashboard.html');
    exit;
}

// --- Definición de rutas de la API ------------------------------------------
$router = new Router();

// Salud y métricas
$router->get('/api/health', ['App\Controllers\StatsController', 'health']);
$router->get('/api/stats',  ['App\Controllers\StatsController', 'stats']);

// Clientes
$router->get('/api/clients',       ['App\Controllers\ClientController', 'index']);
$router->get('/api/clients/{id}',  ['App\Controllers\ClientController', 'show']);
$router->post('/api/clients',      ['App\Controllers\ClientController', 'store']);

// Stock / Productos
$router->get('/api/products',            ['App\Controllers\ProductController', 'index']);
$router->post('/api/products',           ['App\Controllers\ProductController', 'store']);
$router->post('/api/products/{id}/stock',['App\Controllers\ProductController', 'adjustStock']);

// Ventas
$router->get('/api/sales',  ['App\Controllers\SaleController', 'index']);
$router->post('/api/sales', ['App\Controllers\SaleController', 'store']);

// Presupuestos
$router->get('/api/budgets',              ['App\Controllers\BudgetController', 'index']);
$router->get('/api/budgets/{id}',         ['App\Controllers\BudgetController', 'show']);
$router->post('/api/budgets',             ['App\Controllers\BudgetController', 'store']);
$router->patch('/api/budgets/{id}/status',['App\Controllers\BudgetController', 'changeStatus']);

// Integración con ERP externo
$router->post('/api/integrations/erp/import/{entity}', ['App\Controllers\IntegrationController', 'importErp']);
$router->post('/api/integrations/erp/export/{entity}', ['App\Controllers\IntegrationController', 'exportErp']);
$router->get('/api/integrations/logs',                 ['App\Controllers\IntegrationController', 'logs']);

// Webhooks
$router->get('/api/webhooks/subscriptions',  ['App\Controllers\WebhookController', 'subscriptions']);
$router->post('/api/webhooks/subscriptions', ['App\Controllers\WebhookController', 'createSubscription']);
$router->get('/api/webhooks/deliveries',     ['App\Controllers\WebhookController', 'deliveries']);
$router->post('/api/webhooks/incoming',      ['App\Controllers\WebhookController', 'incoming']);
$router->post('/api/webhooks/_echo',         ['App\Controllers\WebhookController', 'echo']);

// Mensajería / Botmaker
$router->get('/api/messages',           ['App\Controllers\MessageController', 'index']);
$router->get('/api/messages/templates', ['App\Controllers\MessageController', 'templates']);
$router->post('/api/messages/send',     ['App\Controllers\MessageController', 'send']);
$router->post('/api/messages/campaign', ['App\Controllers\MessageController', 'campaign']);

// --- Despacho con manejo de errores -----------------------------------------
try {
    $result = $router->dispatch($request);
    Response::json($result, 200);
} catch (ApiException $e) {
    Response::error($e->getMessage(), $e->statusCode());
} catch (\Throwable $e) {
    Response::error('Error interno: ' . $e->getMessage(), 500, [
        'type' => get_class($e),
        'file' => basename($e->getFile()) . ':' . $e->getLine(),
    ]);
}
