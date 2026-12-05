<?php

use App\Controllers\PedidoController;
use App\Middleware\AuthMiddleware;
use Slim\App;

/** @var App $app */
$pedidoController = new PedidoController();

$app->get('/health', function ($request, $response) {
    $response->getBody()->write(json_encode([
        'success' => true,
        'service' => 'ms-pedidos',
        'status' => 'online',
    ], JSON_UNESCAPED_UNICODE));
    return $response->withHeader('Content-Type', 'application/json');
});

$app->group('', function ($group) use ($pedidoController) {
    $group->get('/pedidos', [$pedidoController, 'index']);
    $group->get('/pedidos/{id}', [$pedidoController, 'show']);
    $group->post('/pedidos', [$pedidoController, 'store']);
    $group->post('/pedidos/{id}/items', [$pedidoController, 'addItem']);
    $group->put('/pedidos/{id}/items/{itemId}', [$pedidoController, 'updateItem']);
    $group->delete('/pedidos/{id}/items/{itemId}', [$pedidoController, 'deleteItem']);
    $group->patch('/pedidos/{id}/estado', [$pedidoController, 'cambiarEstado']);
})->add(new AuthMiddleware());
