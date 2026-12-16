<?php

class AdminMethodController extends Crud
{
    protected string $table = 'payment_methods';
    protected string $route = 'payment-methods';
    protected string $heading = 'Payment Methods';
    protected string $active = 'methods';
    protected string $folder = 'payment_methods';
    protected string $order = 'display_order ASC, id ASC';

    protected array $fields = [
        ['name' => 'name', 'label' => 'Method name', 'type' => 'text', 'required' => true, 'max' => 100],
        ['name' => 'account_holder', 'label' => 'Account holder', 'type' => 'text', 'required' => true, 'max' => 100],
        ['name' => 'account_number', 'label' => 'Account number', 'type' => 'text', 'required' => true, 'max' => 60],
        ['name' => 'iban', 'label' => 'IBAN (optional)', 'type' => 'text', 'max' => 40],
        ['name' => 'instructions', 'label' => 'Payment instructions', 'type' => 'textarea', 'max' => 1000],
        ['name' => 'logo', 'label' => 'Logo (JPG, PNG or WEBP, up to 2 MB)', 'type' => 'image'],
        ['name' => 'display_order', 'label' => 'Display order', 'type' => 'number', 'int' => true, 'min' => 0, 'max' => 9999, 'required' => true, 'default' => 0],
        ['name' => 'status', 'label' => 'Active', 'type' => 'checkbox', 'default' => 1],
    ];

    protected array $columns = [
        ['Logo', 'logo', 'image'], ['Name', 'name'], ['Account number', 'account_number'],
        ['Order', 'display_order'], ['Status', 'status', 'status'],
    ];
}