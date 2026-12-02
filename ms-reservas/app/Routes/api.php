<?php

use App\Controllers\MesaController;
use App\Controllers\ReservaController;
use App\Middleware\AuthMiddleware;
use Slim\App;

/** @var App $app */
$mesaController = new MesaController();
$reservaController = new ReservaController();

$app->group('', function ($group) use ($mesaController, $reservaController) {
    $group->get('/mesas', [$mesaController, 'index']);
    $group->post('/mesas', [$mesaController, 'store']);
    $group->put('/mesas/{id}', [$mesaController, 'update']);
    $group->patch('/mesas/{id}/estado', [$mesaController, 'cambiarEstado']);

    $group->get('/reservas', [$reservaController, 'index']);
    $group->post('/reservas', [$reservaController, 'store']);
    $group->put('/reservas/{id}', [$reservaController, 'update']);
    $group->patch('/reservas/{id}/cancelar', [$reservaController, 'cancelar']);
})->add(new AuthMiddleware());
