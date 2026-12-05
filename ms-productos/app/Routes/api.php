<?php

use App\Controllers\ProductoController;
use App\Middleware\AuthMiddleware;
use Slim\App;

/** @var App $app */
$productoController = new ProductoController();

$app->get('/health', function ($request, $response) {
    $response->getBody()->write(json_encode([
        'success' => true,
        'service' => 'ms-productos',
        'status' => 'online',
    ], JSON_UNESCAPED_UNICODE));
    return $response->withHeader('Content-Type', 'application/json');
});

$app->group('', function ($group) use ($productoController) {
    $group->get('/productos', [$productoController, 'index']);
    $group->post('/productos', [$productoController, 'store']);
    $group->put('/productos/{id}', [$productoController, 'update']);
    $group->delete('/productos/{id}', [$productoController, 'destroy']);
    $group->get('/categorias', [$productoController, 'categorias']);
})->add(new AuthMiddleware());
