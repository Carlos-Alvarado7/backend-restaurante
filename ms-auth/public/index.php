<?php

use App\Middleware\CorsMiddleware;
use Dotenv\Dotenv;
use Slim\Exception\HttpNotFoundException;
use Slim\Factory\AppFactory;

require __DIR__ . '/../vendor/autoload.php';

$dotenv = Dotenv::createImmutable(dirname(__DIR__));
$dotenv->safeLoad();

require __DIR__ . '/../app/Config/database.php';

$app = AppFactory::create();
$app->addBodyParsingMiddleware();
$app->addRoutingMiddleware();

$errorMiddleware = $app->addErrorMiddleware(
    ($_ENV['APP_DEBUG'] ?? 'false') === 'true',
    true,
    true
);

$errorMiddleware->setDefaultErrorHandler(function ($request, $exception, $displayErrorDetails) use ($app) {
    $status = $exception instanceof HttpNotFoundException ? 404 : 500;
    $response = $app->getResponseFactory()->createResponse($status);
    $payload = [
        'success' => false,
        'message' => $displayErrorDetails ? $exception->getMessage() : 'Error interno del servidor',
    ];
    $response->getBody()->write(json_encode($payload, JSON_UNESCAPED_UNICODE));
    return $response
        ->withHeader('Content-Type', 'application/json')
        ->withHeader('Access-Control-Allow-Origin', '*')
        ->withHeader('Access-Control-Allow-Headers', 'Content-Type, Authorization')
        ->withHeader('Access-Control-Allow-Methods', 'GET, POST, PUT, PATCH, DELETE, OPTIONS')
        ->withStatus($status);
});

// Cors al final = middleware externo (envuelve también errores)
$app->add(new CorsMiddleware());

require __DIR__ . '/../app/Routes/api.php';

$app->run();
