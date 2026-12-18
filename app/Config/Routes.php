<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
// The home page is the dashboard (CI4's welcome page showed the version and environment).
$routes->addRedirect('/', 'dashboard');

// Public routes: no auth filter
$routes->match(['GET', 'POST'], 'auth/login', 'Auth::login');
// POST with a CSRF token, so another site can't sign you out with a link or an image.
$routes->post('auth/logout', 'Auth::logout');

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

    // Groups: classic forms that post back to the same URL, so GET and POST share a route.
    $routes->group('groups', static function ($routes) {
        $routes->get('/', 'Groups::index', ['filter' => 'permission:viewGroup']);
        $routes->match(['GET', 'POST'], 'create', 'Groups::create', ['filter' => 'permission:createGroup']);
        $routes->match(['GET', 'POST'], 'edit/(:num)', 'Groups::edit/$1', ['filter' => 'permission:updateGroup']);
        $routes->match(['GET', 'POST'], 'delete/(:num)', 'Groups::delete/$1', ['filter' => 'permission:deleteGroup']);
    });

    $routes->group('users', static function ($routes) {
        $routes->get('/', 'Users::index', ['filter' => 'permission:viewUser']);
        $routes->match(['GET', 'POST'], 'create', 'Users::create', ['filter' => 'permission:createUser']);
        $routes->match(['GET', 'POST'], 'edit/(:num)', 'Users::edit/$1', ['filter' => 'permission:updateUser']);
        $routes->match(['GET', 'POST'], 'delete/(:num)', 'Users::delete/$1', ['filter' => 'permission:deleteUser']);
        // The signed-in user's own pages
        $routes->get('profile', 'Users::profile', ['filter' => 'permission:viewProfile']);
        $routes->match(['GET', 'POST'], 'setting', 'Users::setting', ['filter' => 'permission:updateSetting']);
    });

    $routes->match(['GET', 'POST'], 'company', 'Company::index', ['filter' => 'permission:updateCompany']);

    $routes->group('products', static function ($routes) {
        $routes->get('/', 'Products::index', ['filter' => 'permission:viewProduct']);
        $routes->get('fetchProductData', 'Products::fetchProductData', ['filter' => 'permission:viewProduct']);
        $routes->match(['GET', 'POST'], 'create', 'Products::create', ['filter' => 'permission:createProduct']);
        $routes->match(['GET', 'POST'], 'update/(:num)', 'Products::update/$1', ['filter' => 'permission:updateProduct']);
        $routes->post('remove', 'Products::remove', ['filter' => 'permission:deleteProduct']);
    });

    $routes->group('orders', static function ($routes) {
        $routes->get('/', 'Orders::index', ['filter' => 'permission:viewOrder']);
        $routes->get('fetchOrdersData', 'Orders::fetchOrdersData', ['filter' => 'permission:viewOrder']);
        $routes->match(['GET', 'POST'], 'create', 'Orders::create', ['filter' => 'permission:createOrder']);
        $routes->match(['GET', 'POST'], 'update/(:num)', 'Orders::update/$1', ['filter' => 'permission:updateOrder']);
        // Used by the create and edit forms, so either permission is enough.
        $routes->post('getProductValueById', 'Orders::getProductValueById', ['filter' => 'permission:createOrder,updateOrder']);
        $routes->post('getTableProductRow', 'Orders::getTableProductRow', ['filter' => 'permission:createOrder,updateOrder']);
        $routes->post('remove', 'Orders::remove', ['filter' => 'permission:deleteOrder']);
        $routes->get('printDiv/(:num)', 'Orders::printDiv/$1', ['filter' => 'permission:viewOrder']);
    });

    // The year picker posts back to the same page.
    $routes->match(['GET', 'POST'], 'reports', 'Reports::index', ['filter' => 'permission:viewReports']);
    $routes->get('reports/export', 'Reports::export', ['filter' => 'permission:viewReports']);

    $routes->group('category', static function ($routes) {
        $routes->get('/', 'Category::index', ['filter' => 'permission:viewCategory']);
        $routes->get('fetchCategoryData', 'Category::fetchCategoryData', ['filter' => 'permission:viewCategory']);
        $routes->post('fetchCategoryDataById/(:num)', 'Category::fetchCategoryDataById/$1', ['filter' => 'permission:viewCategory']);
        $routes->post('create', 'Category::create', ['filter' => 'permission:createCategory']);
        $routes->post('update/(:num)', 'Category::update/$1', ['filter' => 'permission:updateCategory']);
        $routes->post('remove', 'Category::remove', ['filter' => 'permission:deleteCategory']);
    });

    $routes->group('stores', static function ($routes) {
        $routes->get('/', 'Stores::index', ['filter' => 'permission:viewStore']);
        $routes->get('fetchStoresData', 'Stores::fetchStoresData', ['filter' => 'permission:viewStore']);
        $routes->post('fetchStoresDataById/(:num)', 'Stores::fetchStoresDataById/$1', ['filter' => 'permission:viewStore']);
        $routes->post('create', 'Stores::create', ['filter' => 'permission:createStore']);
        $routes->post('update/(:num)', 'Stores::update/$1', ['filter' => 'permission:updateStore']);
        $routes->post('remove', 'Stores::remove', ['filter' => 'permission:deleteStore']);
    });

    $routes->group('attributes', static function ($routes) {
        $routes->get('/', 'Attributes::index', ['filter' => 'permission:viewAttribute']);
        $routes->get('fetchAttributeData', 'Attributes::fetchAttributeData', ['filter' => 'permission:viewAttribute']);
        $routes->post('fetchAttributeDataById/(:num)', 'Attributes::fetchAttributeDataById/$1', ['filter' => 'permission:viewAttribute']);
        $routes->post('create', 'Attributes::create', ['filter' => 'permission:createAttribute']);
        $routes->post('update/(:num)', 'Attributes::update/$1', ['filter' => 'permission:updateAttribute']);
        $routes->post('remove', 'Attributes::remove', ['filter' => 'permission:deleteAttribute']);

        // Values sub-page
        $routes->get('addvalue/(:num)', 'Attributes::addvalue/$1', ['filter' => 'permission:viewAttribute']);
        $routes->get('fetchAttributeValueData/(:num)', 'Attributes::fetchAttributeValueData/$1', ['filter' => 'permission:viewAttribute']);
        $routes->post('fetchAttributeValueById/(:num)', 'Attributes::fetchAttributeValueById/$1', ['filter' => 'permission:viewAttribute']);
        $routes->post('createValue', 'Attributes::createValue', ['filter' => 'permission:createAttribute']);
        $routes->post('updateValue/(:num)', 'Attributes::updateValue/$1', ['filter' => 'permission:updateAttribute']);
        $routes->post('removeValue', 'Attributes::removeValue', ['filter' => 'permission:deleteAttribute']);
    });
});