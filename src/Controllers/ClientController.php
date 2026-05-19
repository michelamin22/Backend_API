<?php
namespace App\Controllers;

use App\Core\ApiException;
use App\Core\Request;
use App\Models\Client;
use App\Support\Log;

/** Endpoints REST de Clientes del sistema propio. */
class ClientController
{
    public static function index(Request $req): array
    {
        $clients = Client::all();
        return ['ok' => true, 'count' => count($clients), 'data' => $clients];
    }

    public static function show(Request $req): array
    {
        $client = Client::find($req->param('id'));
        if (!$client) {
            throw new ApiException('Cliente no encontrado', 404);
        }
        return ['ok' => true, 'data' => $client];
    }

    public static function store(Request $req): array
    {
        $body = $req->body();
        if (empty($body['name'])) {
            throw new ApiException("El campo 'name' es obligatorio", 422);
        }

        $id = Client::create([
            'external_id' => $body['external_id'] ?? null,
            'name'        => $body['name'],
            'email'       => $body['email'] ?? null,
            'phone'       => $body['phone'] ?? null,
            'document'    => $body['document'] ?? null,
            'address'     => $body['address'] ?? null,
            'source'      => $body['source'] ?? 'local',
        ]);

        Log::record('inbound', 'API', 'clients', 'create', 'success',
            "Cliente '{$body['name']}' creado vía API REST");

        return ['ok' => true, 'message' => 'Cliente creado', 'data' => Client::find($id)];
    }
}
