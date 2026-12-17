<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Home::index');

// Explicit routes only (no auto routing). Task 5 adds the auth filter here.
$routes->get('dashboard', 'Dashboard::index');
