<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
// HEAD is for uptime monitors, CI4 does not map it to GET.
$routes->match(['GET', 'HEAD', 'POST'], 'login', 'Auth::login');
$routes->get('logout', 'Auth::logout');

$routes->group('', ['filter' => 'auth'], static function (RouteCollection $routes): void {
    $routes->match(['GET', 'HEAD'], '/', 'Dashboard::index');
    $routes->get('dashboard', 'Dashboard::index');

    $routes->get('inventory', 'Inventory::index');
    $routes->match(['GET', 'POST'], 'tambah', 'Inventory::create');
    $routes->match(['GET', 'POST'], 'edit/(:num)', 'Inventory::edit/$1');
    $routes->get('asset/(:num)/detail', 'Inventory::show/$1');
    $routes->post('hapus/(:num)', 'Inventory::destroy/$1');
    $routes->post('inventory/bulk_delete', 'Inventory::bulkDestroy');
    $routes->post('inventory/import', 'Inventory::importExcel');
    $routes->get('inventory/import/template', 'Inventory::downloadTemplate');

    $routes->get('reports', 'Reports::index');
    $routes->get('reports/export/csv', 'Reports::exportCsv');

    $routes->match(['GET', 'POST'], 'settings', 'Settings::index');
    $routes->post('settings/user', 'Settings::storeUser');
    $routes->post('settings/user/password', 'Settings::updatePassword');
    $routes->post('settings/user/(:num)', 'Settings::destroyUser/$1');
    $routes->post('settings/master', 'Settings::storeMasterData');
    $routes->post('settings/delete/(kategori|lokasi)/(:num)', 'Settings::destroyMasterData/$1/$2');
});
