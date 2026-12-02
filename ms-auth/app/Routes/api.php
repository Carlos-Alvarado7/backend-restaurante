<?php

use App\Controllers\AuthController;
use App\Middleware\AuthMiddleware;
use Slim\App;

/** @var App $app */
$authController = new AuthController();

$app->post('/login', [$authController, 'login']);

$app->group('', function ($group) use ($authController) {
    $group->post('/logout', [$authController, 'logout']);
    $group->get('/me', [$authController, 'me']);
})->add(new AuthMiddleware());
