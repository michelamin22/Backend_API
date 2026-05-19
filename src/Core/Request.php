<?php
namespace App\Core;

/**
 * Encapsula la petición HTTP entrante.
 */
class Request
{
    public string $method;
    public string $path;
    public array  $query  = [];
    public array  $params = [];   // parámetros de ruta, ej. {id}
    public array  $headers = [];
    private ?array $body   = null;

    public static function capture(): self
    {
        $req = new self();
        $req->method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $req->path   = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $req->query  = $_GET;

        foreach ($_SERVER as $key => $value) {
            if (str_starts_with($key, 'HTTP_')) {
                $name = str_replace('_', '-', strtolower(substr($key, 5)));
                $req->headers[$name] = $value;
            }
        }
        return $req;
    }

    /** Cuerpo JSON de la petición como arreglo asociativo. */
    public function body(): array
    {
        if ($this->body === null) {
            $raw = file_get_contents('php://input') ?: '';
            $decoded = json_decode($raw, true);
            $this->body = is_array($decoded) ? $decoded : [];
        }
        return $this->body;
    }

    /** Atajo: valor del cuerpo JSON o del query string. */
    public function input(string $key, $default = null)
    {
        $body = $this->body();
        return $body[$key] ?? $this->query[$key] ?? $default;
    }

    public function param(string $key, $default = null)
    {
        return $this->params[$key] ?? $default;
    }

    public function header(string $key, $default = null)
    {
        return $this->headers[strtolower($key)] ?? $default;
    }
}
