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

    // Brands: the pattern for Category, Stores and Attributes. One permission per route.
    $routes->group('brands', static function ($routes) {
        $routes->get('/', 'Brands::index', ['filter' => 'permission:viewBrand']);
        $routes->get('fetchBrandData', 'Brands::fetchBrandData', ['filter' => 'permission:viewBrand']);
        $routes->post('fetchBrandDataById/(:num)', 'Brands::fetchBrandDataById/$1', ['filter' => 'permission:viewBrand']);
        $routes->post('create', 'Brands::create', ['filter' => 'permission:createBrand']);
        $routes->post('update/(:num)', 'Brands::update/$1', ['filter' => 'permission:updateBrand']);
        $routes->post('remove', 'Brands::remove', ['filter' => 'permission:deleteBrand']);
    });
});