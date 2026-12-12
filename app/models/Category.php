<?php

class Category extends Model
{
    protected string $table = 'categories';

    
    public function listing(): array
    {
        $sql = 'SELECT c.*, p.name AS parent_name,
                       (SELECT COUNT(*) FROM products x WHERE x.category_id = c.id) AS product_count
                FROM categories c
                LEFT JOIN categories p ON p.id = c.parent_id
                ORDER BY COALESCE(p.display_order, c.display_order),
                         COALESCE(c.parent_id, c.id),
                         (c.parent_id IS NOT NULL),
                         c.display_order, c.name';

        return $this->query($sql)->fetchAll();
    }

    // Parent ban sakne wali categories (sirf top-level, aur khud ko chhor kar)
    public function parentOptions(?int $exceptId = null): array
    {
        $sql    = 'SELECT id, name FROM categories WHERE parent_id IS NULL';
        $params = [];

        if ($exceptId !== null) {
            $sql .= ' AND id <> ?';
            $params[] = $exceptId;
        }

        return $this->query($sql . ' ORDER BY display_order, name', $params)->fetchAll();
    }

    public function isValidParent(int $id): bool
    {
        return (int) $this->query(
            'SELECT COUNT(*) FROM categories WHERE id = ? AND parent_id IS NULL', [$id]
        )->fetchColumn() > 0;
    }

    public function hasChildren(int $id): bool
    {
        return (int) $this->query(
            'SELECT COUNT(*) FROM categories WHERE parent_id = ?', [$id]
        )->fetchColumn() > 0;
    }

    public function productCount(int $id): int
    {
        return (int) $this->query(
            'SELECT COUNT(*) FROM products WHERE category_id = ?', [$id]
        )->fetchColumn();
    }

    // Slug pehle se ho to aage -2, -3 laga do
    public function uniqueSlug(string $base): string
    {
        $slug = $base;
        $n    = 2;

        while ((int) $this->query('SELECT COUNT(*) FROM categories WHERE slug = ?', [$slug])->fetchColumn() > 0) {
            $slug = $base . '-' . $n++;
        }

        return $slug;
    }
}