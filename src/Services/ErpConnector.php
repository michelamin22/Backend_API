<?php
namespace App\Services;

/**
 * Conector con el ERP / sistema de gestión externo.
 *
 * En modo simulación (config 'erp.simulate' = true) devuelve datos de ejemplo
 * con el formato típico de un ERP, de modo que la demo funciona sin depender
 * de un servicio externo.
 *
 * En producción se pone 'simulate' = false: el método request() realiza la
 * llamada HTTP real contra la API del ERP del cliente. El resto del código
 * (mapeo de campos, importación, deduplicación) no cambia.
 */
class ErpConnector
{
    private array $config;

    public function __construct()
    {
        $this->config = (require __DIR__ . '/../../config/config.php')['erp'];
    }

    /** Trae clientes desde el ERP. */
    public function fetchClients(): array
    {
        return $this->request('GET', '/customers', [], [
            ['id_cliente' => 'C-1001', 'razon_social' => 'Distribuidora del Norte S.A.', 'cuit' => '30-71045821-4', 'email' => 'compras@delnorte.com.ar', 'telefono' => '5491145678901', 'domicilio' => 'Av. Córdoba 1234, CABA'],
            ['id_cliente' => 'C-1002', 'razon_social' => 'Ferretería El Tornillo',        'cuit' => '20-28456712-9', 'email' => 'ventas@eltornillo.com',      'telefono' => '5493415559087', 'domicilio' => 'Mitre 880, Rosario'],
            ['id_cliente' => 'C-1003', 'razon_social' => 'Constructora Pilar SRL',         'cuit' => '30-70998123-1', 'email' => 'admin@constructorapilar.com', 'telefono' => '5492304451122', 'domicilio' => 'Ruta 8 Km 50, Pilar'],
            ['id_cliente' => 'C-1004', 'razon_social' => 'Corralón Sur',                   'cuit' => '27-33124567-8', 'email' => 'info@corralonsur.com.ar',    'telefono' => '5492216667788', 'domicilio' => 'Calle 7 N° 2200, La Plata'],
        ]);
    }

    /** Trae el stock de productos desde el ERP. */
    public function fetchStock(): array
    {
        return $this->request('GET', '/stock', [], [
            ['codigo' => 'SKU-100', 'descripcion' => 'Cemento Portland 50kg',   'precio' => 8500.00, 'existencia' => 320, 'deposito' => 'CENTRAL'],
            ['codigo' => 'SKU-101', 'descripcion' => 'Hierro nervado 8mm x 12m', 'precio' => 12300.00, 'existencia' => 180, 'deposito' => 'CENTRAL'],
            ['codigo' => 'SKU-102', 'descripcion' => 'Ladrillo hueco 12x18x33',  'precio' => 420.00,  'existencia' => 9500, 'deposito' => 'DEPOSITO-2'],
            ['codigo' => 'SKU-103', 'descripcion' => 'Membrana asfáltica 4mm',   'precio' => 18900.00, 'existencia' => 64,  'deposito' => 'CENTRAL'],
            ['codigo' => 'SKU-104', 'descripcion' => 'Pintura látex 20L',        'precio' => 32500.00, 'existencia' => 47,  'deposito' => 'DEPOSITO-2'],
        ]);
    }

    /** Trae ventas registradas en el ERP. */
    public function fetchSales(): array
    {
        return $this->request('GET', '/sales', [], [
            ['nro_comprobante' => 'FA-0001-00012', 'id_cliente' => 'C-1001', 'importe_total' => 425000.00, 'estado' => 'facturada', 'fecha' => '2026-05-12'],
            ['nro_comprobante' => 'FA-0001-00013', 'id_cliente' => 'C-1002', 'importe_total' => 98600.00,  'estado' => 'facturada', 'fecha' => '2026-05-14'],
            ['nro_comprobante' => 'FA-0001-00014', 'id_cliente' => 'C-1004', 'importe_total' => 254300.00, 'estado' => 'facturada', 'fecha' => '2026-05-16'],
        ]);
    }

    /** Trae presupuestos desde el ERP. */
    public function fetchBudgets(): array
    {
        return $this->request('GET', '/quotes', [], [
            ['nro_presupuesto' => 'PRE-5001', 'id_cliente' => 'C-1003', 'total' => 1875000.00, 'estado_erp' => 'pendiente', 'vencimiento' => '2026-06-15'],
            ['nro_presupuesto' => 'PRE-5002', 'id_cliente' => 'C-1001', 'total' => 642000.00,  'estado_erp' => 'pendiente', 'vencimiento' => '2026-06-01'],
        ]);
    }

    /**
     * Envía (exporta) un registro hacia el ERP externo.
     * @param string $entity clients|sales|budgets
     */
    public function push(string $entity, array $payload): array
    {
        $response = $this->request('POST', '/' . $entity, $payload, [
            'received' => true,
            'erp_id'   => strtoupper(substr($entity, 0, 3)) . '-' . random_int(9000, 9999),
            'status'   => 'accepted',
        ]);
        return $response;
    }

    /**
     * Punto único de salida HTTP. En modo simulación devuelve $simulatedBody;
     * en producción ejecuta la llamada real con cURL.
     */
    private function request(string $method, string $path, array $body, $simulatedBody)
    {
        if ($this->config['simulate']) {
            // Pequeña latencia simulada para que la demo sea realista.
            usleep(120000);
            return $simulatedBody;
        }

        $ch = curl_init($this->config['base_url'] . $path);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST  => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $this->config['api_key'],
            ],
            CURLOPT_POSTFIELDS => $body ? json_encode($body) : null,
        ]);
        $raw = curl_exec($ch);
        curl_close($ch);

        return json_decode($raw, true) ?: [];
    }
}
