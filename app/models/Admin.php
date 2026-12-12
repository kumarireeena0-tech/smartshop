<?php

class Admin extends Model
{
    protected string $table = 'admins';

    public function findByEmail(string $email): ?array
    {
        $row = $this->query('SELECT * FROM admins WHERE email = ? LIMIT 1', [$email])->fetch();
        return $row ?: null;
    }
}