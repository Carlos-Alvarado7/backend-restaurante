<?php

use Illuminate\Database\Capsule\Manager as Capsule;

$capsule = new Capsule();

$capsule->addConnection([
    'driver' => 'mysql',
    'host' => $_ENV['DB_HOST'] ?? '127.0.0.1',
    'port' => $_ENV['DB_PORT'] ?? '3306',
    'database' => $_ENV['DB_DATABASE'] ?? 'db_pedidos',
    'username' => $_ENV['DB_USERNAME'] ?? 'root',
    'password' => $_ENV['DB_PASSWORD'] ?? '',
    'charset' => 'utf8mb4',
    'collation' => 'utf8mb4_unicode_ci',
    'prefix' => '',
]);

$capsule->addConnection([
    'driver' => 'mysql',
    'host' => $_ENV['AUTH_DB_HOST'] ?? '127.0.0.1',
    'port' => $_ENV['AUTH_DB_PORT'] ?? '3306',
    'database' => $_ENV['AUTH_DB_DATABASE'] ?? 'db_auth',
    'username' => $_ENV['AUTH_DB_USERNAME'] ?? 'root',
    'password' => $_ENV['AUTH_DB_PASSWORD'] ?? '',
    'charset' => 'utf8mb4',
    'collation' => 'utf8mb4_unicode_ci',
    'prefix' => '',
], 'auth');

$capsule->addConnection([
    'driver' => 'mysql',
    'host' => $_ENV['RESERVAS_DB_HOST'] ?? '127.0.0.1',
    'port' => $_ENV['RESERVAS_DB_PORT'] ?? '3306',
    'database' => $_ENV['RESERVAS_DB_DATABASE'] ?? 'db_reservas',
    'username' => $_ENV['RESERVAS_DB_USERNAME'] ?? 'root',
    'password' => $_ENV['RESERVAS_DB_PASSWORD'] ?? '',
    'charset' => 'utf8mb4',
    'collation' => 'utf8mb4_unicode_ci',
    'prefix' => '',
], 'reservas');

$capsule->setAsGlobal();
$capsule->bootEloquent();

return $capsule;
