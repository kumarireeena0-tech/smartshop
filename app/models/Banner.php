<?php

class Banner extends Model
{
    protected string $table = 'banners';

    // Sirf active aur schedule ke andar wale banners
    public function active(): array
    {
        return $this->query(
            'SELECT * FROM banners WHERE status = 1
             AND (start_date IS NULL OR start_date <= NOW()) AND (end_date IS NULL OR end_date >= NOW())
             ORDER BY display_order ASC, id DESC'
        )->fetchAll();
    }
}