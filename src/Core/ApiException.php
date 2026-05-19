<?php
namespace App\Core;

/**
 * Excepción de negocio que el front controller traduce a una respuesta HTTP.
 */
class ApiException extends \Exception
{
    private int $statusCode;

    public function __construct(string $message, int $statusCode = 400)
    {
        parent::__construct($message);
        $this->statusCode = $statusCode;
    }

    public function statusCode(): int
    {
        return $this->statusCode;
    }
}
