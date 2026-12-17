<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Home::index');

// Public routes: no auth filter
$routes->match(['GET', 'POST'], 'auth/login', 'Auth::login');
$routes->get('auth/logout', 'Auth::logout');

// Signed-in routes
$routes->group('', ['filter' => 'auth'], static function ($routes) {
    $routes->get('dashboard', 'Dashboard::index');
});