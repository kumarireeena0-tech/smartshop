<?php

$router->get('/', 'HomeController@index');

$router->get('/products', 'CatalogController@index');
$router->get('/product/{slug}', 'CatalogController@show');
$router->get('/quick/{slug}', 'QuickViewController@show');

$router->get('/cart', 'CartController@index');
$router->post('/cart/add', 'CartController@add');
$router->post('/cart/update', 'CartController@update');
$router->post('/cart/remove', 'CartController@remove');

$router->get('/about', 'PageController@about');
$router->get('/contact', 'PageController@contact');
$router->post('/contact', 'PageController@send');
$router->get('/page/{slug}', 'PageController@show');

$router->get('/login', 'AuthController@showLogin');
$router->post('/login', 'AuthController@login');
$router->get('/register', 'AuthController@showRegister');
$router->post('/register', 'AuthController@register');
$router->post('/logout', 'AuthController@logout');

$router->get('/checkout', 'CheckoutController@index');
$router->get('/checkout/delivery', 'CheckoutController@delivery');
$router->post('/checkout', 'CheckoutController@place');
$router->get('/order/placed/{number}', 'CheckoutController@placed');

$router->get('/order/{number}/payment', 'PaymentController@show');
$router->post('/order/{number}/payment', 'PaymentController@submit');

$router->get('/account', 'AccountController@index');
$router->get('/account/orders', 'AccountController@orders');
$router->get('/account/orders/{number}', 'AccountController@order');
$router->post('/account/orders/{number}/cancel', 'AccountController@cancel');
$router->post('/account/orders/{number}/return', 'AccountController@returnRequest');
$router->post('/account/orders/{number}/review', 'AccountController@review');
$router->get('/account/profile', 'AccountController@profile');
$router->post('/account/profile', 'AccountController@updateProfile');
$router->post('/account/password', 'AccountController@updatePassword');
$router->get('/account/addresses', 'AccountController@addresses');
$router->post('/account/addresses', 'AccountController@addAddress');
$router->post('/account/addresses/{id}/delete', 'AccountController@deleteAddress');
$router->post('/account/addresses/{id}/default', 'AccountController@defaultAddress');

$router->get('/complaints', 'ComplaintController@index');
$router->post('/complaints', 'ComplaintController@store');
$router->get('/complaints/{ticket}', 'ComplaintController@show');