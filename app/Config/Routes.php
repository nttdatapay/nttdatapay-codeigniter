<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Home::index');
$routes->get('pay', 'PayController::index');
$routes->post('response', 'PayController::response');
