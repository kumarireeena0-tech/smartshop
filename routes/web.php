<?php

$router->get('/', 'HomeController@index');

$router->get('/products', 'CatalogController@index');
$router->get('/product/{slug}', 'CatalogController@show');

$router->get('/cart', 'CartController@index');
$router->post('/cart/add', 'CartController@add');
$router->post('/cart/update', 'CartController@update');
$router->post('/cart/remove', 'CartController@remove');

$router->get('/about', 'PageController@about');
$router->get('/contact', 'PageController@contact');
$router->post('/contact', 'PageController@send');
$router->get('/page/{slug}', 'PageController@show');