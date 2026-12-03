<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->setAutoRoute(false);

// Public authentication routes.
$routes->get('/', 'AuthController::index');
$routes->get('login', 'AuthController::login');
$routes->post('login', 'AuthController::attempt');
$routes->get('logout', 'AuthController::logout');
$routes->get('product-image/(:segment)', 'ProductImageController::show/$1');

// Every screen below requires an authenticated session.
$routes->group('', ['filter' => 'auth'], static function (RouteCollection $routes): void {
    $routes->get('dashboard', 'DashboardController::index');
    $routes->get('dashboard/data', 'DashboardController::data');

    // Cashier shift management.
    $routes->get('shifts', 'ShiftController::index');
    $routes->post('shifts/clock-in', 'ShiftController::clockIn');
    $routes->post('shifts/clock-out', 'ShiftController::clockOut');

    // POS and order workflow.
    $routes->get('pos', 'PosController::index');
    $routes->post('pos/store', 'PosController::store');
    $routes->post('pos/update/(:num)', 'PosController::update/$1');
    $routes->post('pos/status/(:num)', 'PosController::status/$1');
    $routes->post('pos/finalize/(:num)', 'PosController::finalize/$1');
    $routes->post('pos/cancel/(:num)', 'PosController::cancel/$1');
    $routes->get('pos/show/(:num)', 'PosController::show/$1');
    $routes->get('pos/orders', 'PosController::orders');
    $routes->get('pos/receipt/(:num)', 'PosController::receipt/$1');

    // Customer loyalty lookup/registration.
    $routes->get('customers', 'CustomerController::index');
    $routes->get('customers/lookup', 'CustomerController::lookup');
    $routes->get('customers/show/(:num)', 'CustomerController::show/$1');
    $routes->get('customers/history/(:num)', 'CustomerController::history/$1');
    $routes->post('customers/store', 'CustomerController::store');

    // Void and refund requests can be filed by cashiers.
    $routes->get('refunds', 'RefundController::index');
    $routes->post('refunds/store', 'RefundController::store');
});

// Owner-only administration, inventory, reports, and audit trails.
$routes->group('admin', ['filter' => ['auth', 'role:admin']], static function (RouteCollection $routes): void {
    $routes->post('customers/archive/(:num)', 'CustomerController::archive/$1');
    $routes->post('customers/restore/(:num)', 'CustomerController::restore/$1');

    $routes->get('inventory', 'InventoryController::index');
    $routes->post('inventory/opening', 'InventoryController::saveOpening');
    $routes->post('inventory/movement', 'InventoryController::movement');
    $routes->get('inventory/movements', 'InventoryController::movements');

    $routes->get('catalog', 'CatalogController::index');
    $routes->post('catalog/save/(:alpha)', 'CatalogController::save/$1');
    $routes->post('catalog/delete/(:alpha)/(:num)', 'CatalogController::delete/$1/$2');

    $routes->get('reports', 'ReportController::index');
    $routes->get('reports/data', 'ReportController::data');
    $routes->get('reports/print', 'ReportController::printView');
    $routes->get('reports/csv/(:alpha)', 'ReportController::csv/$1');
    $routes->get('reports/backup', 'ReportController::backup');

    $routes->get('refunds/review/(:num)', 'RefundController::reviewForm/$1');
    $routes->post('refunds/review/(:num)', 'RefundController::review/$1');

    $routes->get('users', 'AdminController::users');
    $routes->post('users/store', 'AdminController::storeUser');
    $routes->post('users/toggle/(:num)', 'AdminController::toggleUser/$1');
    $routes->post('users/reset-password/(:num)', 'AdminController::resetPassword/$1');
    $routes->get('activity', 'AdminController::activity');
});
