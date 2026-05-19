<?php
namespace App\Controllers;

use App\Core\ApiException;
use App\Core\Request;
use App\Models\Product;
use App\Support\Log;

/** Endpoints REST de Stock / Productos. */
class ProductController
{
    public static function index(Request $req): array
    {
        $products = Product::all('', [], 'name ASC');
        return ['ok' => true, 'count' => count($products), 'data' => $products];
    }

    public static function store(Request $req): array
    {
        $body = $req->body();
        if (empty($body['sku']) || empty($body['name'])) {
            throw new ApiException("Los campos 'sku' y 'name' son obligatorios", 422);
        }
        if (Product::findBy('sku', $body['sku'])) {
            throw new ApiException("Ya existe un producto con SKU {$body['sku']}", 409);
        }

        $id = Product::create([
            'sku'       => $body['sku'],
            'name'      => $body['name'],
            'price'     => $body['price'] ?? 0,
            'stock_qty' => $body['stock_qty'] ?? 0,
            'warehouse' => $body['warehouse'] ?? 'CENTRAL',
            'source'    => $body['source'] ?? 'local',
        ]);

        Log::record('inbound', 'API', 'stock', 'create', 'success', "Producto {$body['sku']} creado");
        return ['ok' => true, 'message' => 'Producto creado', 'data' => Product::find($id)];
    }

    /** Ajusta la cantidad en stock de un producto. */
    public static function adjustStock(Request $req): array
    {
        $product = Product::find($req->param('id'));
        if (!$product) {
            throw new ApiException('Producto no encontrado', 404);
        }

        $delta = (int) $req->input('delta', 0);
        $newQty = max(0, (int) $product['stock_qty'] + $delta);
        Product::update($product['id'], ['stock_qty' => $newQty]);

        Log::record('internal', 'API', 'stock', 'adjust', 'success',
            "Stock de {$product['sku']}: {$product['stock_qty']} → {$newQty}");

        return ['ok' => true, 'message' => 'Stock actualizado', 'data' => Product::find($product['id'])];
    }
}
