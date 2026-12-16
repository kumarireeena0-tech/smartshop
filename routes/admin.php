<?php

$router->get('/', 'AdminDashboardController@index');
$router->get('/dashboard', 'AdminDashboardController@index');

$router->get('/login', 'AdminAuthController@showLogin');
$router->post('/login', 'AdminAuthController@login');
$router->post('/logout', 'AdminAuthController@logout');

$router->get('/categories', 'AdminCategoryController@index');
$router->get('/categories/create', 'AdminCategoryController@create');
$router->post('/categories', 'AdminCategoryController@store');
$router->get('/categories/{id}/edit', 'AdminCategoryController@edit');
$router->post('/categories/{id}/update', 'AdminCategoryController@update');
$router->post('/categories/{id}/delete', 'AdminCategoryController@destroy');

$router->get('/products', 'AdminProductController@index');
$router->get('/products/create', 'AdminProductController@create');
$router->post('/products', 'AdminProductController@store');
$router->get('/products/{id}/edit', 'AdminProductController@edit');
$router->post('/products/{id}/update', 'AdminProductController@update');
$router->post('/products/{id}/delete', 'AdminProductController@destroy');

$router->get('/orders', 'AdminOrderController@index');
$router->get('/orders/{id}', 'AdminOrderController@show');
$router->post('/orders/{id}/status', 'AdminOrderController@update');

$router->get('/payments', 'AdminPaymentController@index');
$router->get('/payments/receipt/{id}', 'AdminPaymentController@receipt');
$router->get('/payments/{id}', 'AdminPaymentController@show');
$router->post('/payments/{id}/action', 'AdminPaymentController@update');

// Banners, Payment Methods, Delivery Rules, Content Pages: ek hi Crud se
foreach (['banners' => 'AdminBannerController', 'payment-methods' => 'AdminMethodController',
          'delivery' => 'AdminDeliveryController', 'pages' => 'AdminPageController'] as $path => $class) {
    $router->get("/{$path}", "{$class}@index");
    $router->get("/{$path}/create", "{$class}@create");
    $router->post("/{$path}", "{$class}@store");
    $router->get("/{$path}/{id}/edit", "{$class}@edit");
    $router->post("/{$path}/{id}/update", "{$class}@update");
    $router->post("/{$path}/{id}/delete", "{$class}@destroy");
}

$router->get('/customers', 'AdminInboxController@customers');
$router->post('/customers/{id}/toggle', 'AdminInboxController@toggleCustomer');
$router->get('/reviews', 'AdminInboxController@reviews');
$router->post('/reviews/{id}/{action}', 'AdminInboxController@reviewAction');
$router->get('/messages', 'AdminInboxController@messages');
$router->post('/messages/{id}/{action}', 'AdminInboxController@messageAction');
$router->get('/complaints', 'AdminInboxController@complaints');
$router->get('/complaints/attachment/{id}', 'AdminInboxController@attachment');
$router->post('/complaints/{id}/reply', 'AdminInboxController@complaintReply');
$router->post('/complaints/{id}/status', 'AdminInboxController@complaintStatus');

$router->get('/settings', 'AdminSettingsController@index');
$router->post('/settings', 'AdminSettingsController@update');

$router->get('/reports', 'AdminReportController@index');
$router->get('/reports/export', 'AdminReportController@export');