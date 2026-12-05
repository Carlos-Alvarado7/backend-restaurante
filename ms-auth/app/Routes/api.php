<?php

use App\Controllers\AuthController;
use App\Middleware\AuthMiddleware;
use Slim\App;

/** @var App $app */
$authController = new AuthController();

$app->get('/health', function ($request, $response) {
    $response->getBody()->write(json_encode([
        'success' => true,
        'service' => 'ms-auth',
        'status' => 'online',
    ], JSON_UNESCAPED_UNICODE));
    return $response->withHeader('Content-Type', 'application/json');
});

$app->post('/login', [$authController, 'login']);

$app->group('', function ($group) use ($authController) {
    $group->post('/logout', [$authController, 'logout']);
    $group->get('/me', [$authController, 'me']);
})->add(new AuthMiddleware());
