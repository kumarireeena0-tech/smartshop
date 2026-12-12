<?php

// Login aur dashboard
$router->get('/', 'AdminDashboardController@index');
$router->get('/dashboard', 'AdminDashboardController@index');

$router->get('/login', 'AdminAuthController@showLogin');
$router->post('/login', 'AdminAuthController@login');
$router->post('/logout', 'AdminAuthController@logout');

// Categories
$router->get('/categories', 'AdminCategoryController@index');
$router->get('/categories/create', 'AdminCategoryController@create');
$router->post('/categories', 'AdminCategoryController@store');
$router->get('/categories/{id}/edit', 'AdminCategoryController@edit');
$router->post('/categories/{id}/update', 'AdminCategoryController@update');
$router->post('/categories/{id}/delete', 'AdminCategoryController@destroy');

// Products
$router->get('/products', 'AdminProductController@index');
$router->get('/products/create', 'AdminProductController@create');
$router->post('/products', 'AdminProductController@store');
$router->get('/products/{id}/edit', 'AdminProductController@edit');
$router->post('/products/{id}/update', 'AdminProductController@update');
$router->post('/products/{id}/delete', 'AdminProductController@destroy');