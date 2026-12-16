<?php

class Setting extends Model
{
    protected string $table = 'website_settings';

    public function allKeyed(): array
    {
        $rows = $this->query('SELECT setting_key, setting_value FROM website_settings')->fetchAll();

        return array_column($rows, 'setting_value', 'setting_key');
    }

    public function save(string $key, ?string $value): void
    {
        $this->query(
            'INSERT INTO website_settings (setting_key, setting_value) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)',
            [$key, $value]
        );
    }
}