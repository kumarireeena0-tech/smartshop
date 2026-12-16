<?php

class AdminDeliveryController extends Crud
{
    protected string $table = 'delivery_rules';
    protected string $route = 'delivery';
    protected string $heading = 'Delivery Rules';
    protected string $active = 'delivery';
    protected string $order = 'city IS NOT NULL, city ASC';

    protected array $fields = [
        ['name' => 'city', 'label' => 'City', 'type' => 'text', 'max' => 100, 'hint' => 'Leave empty for the default rule (all other cities).'],
        ['name' => 'region', 'label' => 'Region (optional)', 'type' => 'text', 'max' => 100],
        ['name' => 'delivery_charge', 'label' => 'Delivery charge', 'type' => 'number', 'min' => 0, 'max' => 99999, 'required' => true, 'default' => 0],
        ['name' => 'free_delivery_above', 'label' => 'Free delivery above (optional)', 'type' => 'number', 'min' => 0, 'max' => 99999999],
        ['name' => 'min_order_amount', 'label' => 'Minimum order amount', 'type' => 'number', 'min' => 0, 'max' => 99999999, 'required' => true, 'default' => 0],
        ['name' => 'est_days_min', 'label' => 'Delivery days (from)', 'type' => 'number', 'int' => true, 'min' => 0, 'max' => 60, 'required' => true, 'default' => 2],
        ['name' => 'est_days_max', 'label' => 'Delivery days (to)', 'type' => 'number', 'int' => true, 'min' => 0, 'max' => 60, 'required' => true, 'default' => 5],
        ['name' => 'is_available', 'label' => 'Delivery available', 'type' => 'checkbox', 'default' => 1],
    ];

    protected array $columns = [
        ['City', 'city', 'text', 'Default (all other cities)'], ['Charge', 'delivery_charge', 'money'],
        ['Free above', 'free_delivery_above', 'money'], ['Min order', 'min_order_amount', 'money'],
        ['Available', 'is_available', 'status'],
    ];
}