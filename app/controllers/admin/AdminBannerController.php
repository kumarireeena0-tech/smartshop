<?php

class AdminBannerController extends Crud
{
    protected string $table = 'banners';
    protected string $route = 'banners';
    protected string $heading = 'Banners';
    protected string $active = 'banners';
    protected string $folder = 'banners';
    protected string $order = 'position ASC, display_order ASC, id DESC';

    protected array $fields = [
        ['name' => 'title', 'label' => 'Title', 'type' => 'text', 'required' => true, 'max' => 150],
        ['name' => 'subtitle', 'label' => 'Subtitle', 'type' => 'text', 'max' => 255],
        ['name' => 'image', 'label' => 'Image (JPG, PNG or WEBP, up to 2 MB)', 'type' => 'image', 'required' => true],
        ['name' => 'button_text', 'label' => 'Button text', 'type' => 'text', 'max' => 50],
        ['name' => 'button_url', 'label' => 'Button link', 'type' => 'url', 'max' => 255, 'hint' => 'Example: /products or https://example.com'],
        ['name' => 'position', 'label' => 'Position', 'type' => 'select', 'required' => true, 'default' => 'home_slider',
         'options' => ['home_slider' => 'Home slider', 'home_promo' => 'Home promo box']],
        ['name' => 'display_order', 'label' => 'Display order', 'type' => 'number', 'int' => true, 'min' => 0, 'max' => 9999, 'required' => true, 'default' => 0],
        ['name' => 'start_date', 'label' => 'Show from (optional)', 'type' => 'datetime'],
        ['name' => 'end_date', 'label' => 'Show until (optional)', 'type' => 'datetime'],
        ['name' => 'status', 'label' => 'Active', 'type' => 'checkbox', 'default' => 1],
    ];

    protected array $columns = [
        ['Image', 'image', 'image'], ['Title', 'title'], ['Position', 'position'],
        ['Order', 'display_order'], ['Status', 'status', 'status'],
    ];
}