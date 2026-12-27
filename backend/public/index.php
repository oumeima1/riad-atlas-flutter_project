<?php
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';

$router = new Riad\Api\Router();
Riad\Routes\ApiRoutes::register($router, $db, $config);
$router->dispatch();
