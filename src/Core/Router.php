<?php
namespace App\Core;

/**
 * Router minimalista. Soporta parámetros de ruta del tipo {id}.
 */
class Router
{
    private array $routes = [];

    public function get(string $pattern, callable $handler): void    { $this->add('GET', $pattern, $handler); }
    public function post(string $pattern, callable $handler): void   { $this->add('POST', $pattern, $handler); }
    public function patch(string $pattern, callable $handler): void  { $this->add('PATCH', $pattern, $handler); }
    public function put(string $pattern, callable $handler): void    { $this->add('PUT', $pattern, $handler); }
    public function delete(string $pattern, callable $handler): void { $this->add('DELETE', $pattern, $handler); }

    private function add(string $method, string $pattern, callable $handler): void
    {
        // Convierte /api/clients/{id} en una expresión regular.
        $regex = preg_replace('#\{([a-zA-Z_]+)\}#', '(?P<$1>[^/]+)', $pattern);
        $this->routes[] = [
            'method' => $method,
            'regex'  => '#^' . $regex . '$#',
            'handler'=> $handler,
        ];
    }

    /**
     * Resuelve la petición y devuelve el resultado del handler.
     * El handler recibe el Request y debe devolver un arreglo (se serializa a JSON).
     */
    public function dispatch(Request $request)
    {
        foreach ($this->routes as $route) {
            if ($route['method'] !== $request->method) {
                continue;
            }
            if (preg_match($route['regex'], $request->path, $matches)) {
                foreach ($matches as $key => $value) {
                    if (!is_int($key)) {
                        $request->params[$key] = $value;
                    }
                }
                return ($route['handler'])($request);
            }
        }

        throw new ApiException('Recurso no encontrado: ' . $request->method . ' ' . $request->path, 404);
    }
}
