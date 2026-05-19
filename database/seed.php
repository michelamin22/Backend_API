<?php
/**
 * Carga datos de ejemplo para la demo.
 * Uso:  php database/seed.php
 *
 * Es idempotente: vacía las tablas y vuelve a cargar el set de datos base.
 */

declare(strict_types=1);

spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    if (str_starts_with($class, $prefix)) {
        $file = __DIR__ . '/../src/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
        if (is_file($file)) {
            require $file;
        }
    }
});

use App\Core\Database;

$config  = require __DIR__ . '/../config/config.php';
$appUrl  = $config['app']['url'];
$pdo     = Database::connection();           // crea el esquema si no existe (SQLite)

// --- Limpieza ---------------------------------------------------------------
$tables = ['webhook_deliveries', 'webhook_subscriptions', 'integration_logs',
           'messages', 'budget_status_history', 'sales', 'budgets',
           'products', 'clients'];
foreach ($tables as $t) {
    $pdo->exec("DELETE FROM {$t}");
}
if ($config['db']['driver'] === 'sqlite') {
    // Reinicia los contadores AUTOINCREMENT (si la tabla de secuencias existe).
    try {
        $pdo->exec('DELETE FROM sqlite_sequence');
    } catch (\Throwable $e) {
        // sqlite_sequence aún no existe en una base recién creada: se ignora.
    }
}

// --- Clientes ---------------------------------------------------------------
$clients = [
    ['Distribuidora del Norte S.A.', 'compras@delnorte.com.ar', '5491145678901', '30-71045821-4', 'Av. Córdoba 1234, CABA'],
    ['Ferretería El Tornillo',        'ventas@eltornillo.com',  '5493415559087', '20-28456712-9', 'Mitre 880, Rosario'],
    ['Constructora Pilar SRL',        'admin@pilar.com',        '5492304451122', '30-70998123-1', 'Ruta 8 Km 50, Pilar'],
    ['Vidriería Cristal Sur',         'info@cristalsur.com.ar', '5492216667788', '27-33124567-8', 'Calle 7 N° 2200, La Plata'],
];
$stmt = $pdo->prepare('INSERT INTO clients (name,email,phone,document,address,source) VALUES (?,?,?,?,?,?)');
foreach ($clients as $c) {
    $stmt->execute([$c[0], $c[1], $c[2], $c[3], $c[4], 'local']);
}

// --- Productos / Stock ------------------------------------------------------
$products = [
    ['SKU-100', 'Cemento Portland 50kg',   8500.00, 320],
    ['SKU-101', 'Hierro nervado 8mm x 12m',12300.00,180],
    ['SKU-102', 'Ladrillo hueco 12x18x33', 420.00,  9500],
    ['SKU-103', 'Membrana asfáltica 4mm',  18900.00,64],
    ['SKU-104', 'Pintura látex 20L',       32500.00,47],
    ['SKU-105', 'Caño PVC 110mm x 4m',     6800.00, 210],
];
$stmt = $pdo->prepare('INSERT INTO products (sku,name,price,stock_qty,warehouse,source) VALUES (?,?,?,?,?,?)');
foreach ($products as $p) {
    $stmt->execute([$p[0], $p[1], $p[2], $p[3], 'CENTRAL', 'local']);
}

// --- Presupuestos -----------------------------------------------------------
$budgets = [
    ['PRE-0001', 1, 'borrador', '2026-06-20', [
        ['sku' => 'SKU-100', 'name' => 'Cemento Portland 50kg', 'qty' => 40, 'unit_price' => 8500.00],
        ['sku' => 'SKU-102', 'name' => 'Ladrillo hueco 12x18x33','qty' => 1500,'unit_price' => 420.00],
    ]],
    ['PRE-0002', 3, 'enviado', '2026-06-10', [
        ['sku' => 'SKU-101', 'name' => 'Hierro nervado 8mm x 12m','qty' => 30,'unit_price' => 12300.00],
        ['sku' => 'SKU-103', 'name' => 'Membrana asfáltica 4mm',  'qty' => 12,'unit_price' => 18900.00],
    ]],
    ['PRE-0003', 2, 'borrador', '2026-06-25', [
        ['sku' => 'SKU-104', 'name' => 'Pintura látex 20L', 'qty' => 8, 'unit_price' => 32500.00],
    ]],
];
$stmt = $pdo->prepare(
    'INSERT INTO budgets (code,client_id,total,status,valid_until,items_json,source) VALUES (?,?,?,?,?,?,?)'
);
foreach ($budgets as $b) {
    $total = 0.0;
    foreach ($b[4] as $i) {
        $total += $i['qty'] * $i['unit_price'];
    }
    $stmt->execute([$b[0], $b[1], $total, $b[2], $b[3], json_encode($b[4], JSON_UNESCAPED_UNICODE), 'local']);
}

// --- Ventas -----------------------------------------------------------------
$stmt = $pdo->prepare('INSERT INTO sales (client_id,total,status,channel,source) VALUES (?,?,?,?,?)');
$stmt->execute([1, 425000.00, 'confirmada', 'mostrador', 'local']);
$stmt->execute([4, 98600.00,  'confirmada', 'web',       'local']);

// --- Suscripciones de webhooks ----------------------------------------------
$stmt = $pdo->prepare('INSERT INTO webhook_subscriptions (event,target_url,description,active) VALUES (?,?,?,?)');
$stmt->execute(['*', $appUrl . '/api/webhooks/_echo',
    'Receptor de prueba incluido en la demo (recibe todos los eventos)', 1]);
$stmt->execute(['budget.approved', 'https://erp-externo.example.com/hooks/ventas',
    'Notifica al ERP externo cuando se aprueba un presupuesto', 1]);

echo "Datos de demo cargados correctamente:\n";
foreach (['clients', 'products', 'budgets', 'sales', 'webhook_subscriptions'] as $t) {
    $n = $pdo->query("SELECT COUNT(*) c FROM {$t}")->fetch()['c'];
    echo "  - {$t}: {$n}\n";
}
echo "\nBase de datos: " . $config['db']['driver'] . "\n";
echo "Listo. Ahora ejecutá:  php -S localhost:8000 -t public public/index.php\n";
