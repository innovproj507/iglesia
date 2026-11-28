<?php

use Cms\Http\Middleware\CsrfMiddleware;
use Cms\Http\Router;
use Cms\Install\InstallController;

/** @var Router $router */
// Kernel bloquea todas las rutas /install* en cuanto existe .env (sitio ya instalado).
$router->get('/install', [InstallController::class, 'show']);
$router->post('/install/advance/{step}', [InstallController::class, 'advance'], [CsrfMiddleware::class]);
$router->post('/install/database', [InstallController::class, 'testDatabase'], [CsrfMiddleware::class]);
$router->post('/install/migrate', [InstallController::class, 'migrate'], [CsrfMiddleware::class]);
$router->post('/install/admin', [InstallController::class, 'createAdmin'], [CsrfMiddleware::class]);
