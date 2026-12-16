<?php

class AdminPageController extends Crud
{
    protected string $table = 'pages';
    protected string $route = 'pages';
    protected string $heading = 'Content Pages';
    protected string $active = 'pages';
    protected string $order = 'id ASC';
    protected bool $canCreate = false;
    protected bool $canDelete = false;

    protected array $fields = [
        ['name' => 'slug', 'label' => 'Page address', 'type' => 'readonly'],
        ['name' => 'title', 'label' => 'Title', 'type' => 'text', 'required' => true, 'max' => 150],
        ['name' => 'content', 'label' => 'Content', 'type' => 'textarea', 'required' => true, 'max' => 50000,
         'hint' => 'Plain text. Leave an empty line between paragraphs.'],
        ['name' => 'status', 'label' => 'Visible on the website', 'type' => 'checkbox', 'default' => 1],
    ];

    protected array $columns = [['Title', 'title'], ['Address', 'slug'], ['Status', 'status', 'status']];
}