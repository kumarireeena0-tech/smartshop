<?php

class Content extends Model
{
    protected string $table = 'pages';

    public function page(string $slug): ?array
    {
        $row = $this->query(
            'SELECT slug, title, content FROM pages WHERE slug = ? AND status = 1 LIMIT 1',
            [$slug]
        )->fetch();

        return $row ?: null;
    }

    public function team(): array
    {
        return $this->query(
            'SELECT name, designation, bio FROM team_members WHERE status = 1 ORDER BY display_order ASC, id ASC'
        )->fetchAll();
    }

    public function saveMessage(array $d): void
    {
        $this->query(
            'INSERT INTO contact_messages (name, email, phone, subject, message) VALUES (?, ?, ?, ?, ?)',
            [$d['name'], $d['email'], $d['phone'] !== '' ? $d['phone'] : null, $d['subject'], $d['message']]
        );
    }
}