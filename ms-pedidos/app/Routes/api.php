<?php

use App\Controllers\PedidoController;
use App\Middleware\AuthMiddleware;
use Slim\App;

/** @var App $app */
$pedidoController = new PedidoController();

$app->group('', function ($group) use ($pedidoController) {
    $group->get('/pedidos', [$pedidoController, 'index']);
    $group->get('/pedidos/{id}', [$pedidoController, 'show']);
    $group->post('/pedidos', [$pedidoController, 'store']);
    $group->post('/pedidos/{id}/items', [$pedidoController, 'addItem']);
    $group->put('/pedidos/{id}/items/{itemId}', [$pedidoController, 'updateItem']);
    $group->delete('/pedidos/{id}/items/{itemId}', [$pedidoController, 'deleteItem']);
    $group->patch('/pedidos/{id}/estado', [$pedidoController, 'cambiarEstado']);
})->add(new AuthMiddleware());
