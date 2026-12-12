<?php

class Product extends Model
{
    protected string $table = 'products';


    public function paginate(string $search, int $page, int $perPage = 10): array
    {
        $where  = '1 = 1';
        $params = [];

        if ($search !== '') {
            $where  = '(p.name LIKE ? OR p.sku LIKE ?)';
            $like   = '%' . $search . '%';
            $params = [$like, $like];
        }

        $total  = (int) $this->query("SELECT COUNT(*) FROM products p WHERE {$where}", $params)->fetchColumn();
        $offset = max(0, ($page - 1) * $perPage);

        $sql = "SELECT p.*, c.name AS category_name,
                       (SELECT i.image_path FROM product_images i
                         WHERE i.product_id = p.id
                         ORDER BY i.is_primary DESC, i.display_order ASC, i.id ASC LIMIT 1) AS image
                FROM products p
                JOIN categories c ON c.id = p.category_id
                WHERE {$where}
                ORDER BY p.id DESC
                LIMIT " . (int) $perPage . ' OFFSET ' . (int) $offset;

        return [$this->query($sql, $params)->fetchAll(), $total];
    }

    public function skuExists(string $sku, ?int $ignoreId = null): bool
    {
        $sql    = 'SELECT COUNT(*) FROM products WHERE sku = ?';
        $params = [$sku];

        if ($ignoreId !== null) {
            $sql     .= ' AND id <> ?';
            $params[] = $ignoreId;
        }

        return (int) $this->query($sql, $params)->fetchColumn() > 0;
    }

    // Naam se web address ("Red Shoes" se "red-shoes"), pehle se ho to -2, -3
    public function makeSlug(string $name): string
    {
        $base = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($name)), '-');
        $base = $base !== '' ? $base : 'product';

        $slug = $base;
        $n    = 2;
        while ((int) $this->query('SELECT COUNT(*) FROM products WHERE slug = ?', [$slug])->fetchColumn() > 0) {
            $slug = $base . '-' . $n++;
        }

        return $slug;
    }

    // ----- Tasveerein -----

    public function images(int $productId): array
    {
        return $this->query(
            'SELECT * FROM product_images WHERE product_id = ? ORDER BY is_primary DESC, display_order ASC, id ASC',
            [$productId]
        )->fetchAll();
    }

    public function addImage(int $productId, string $file): void
    {
        $order = (int) $this->query(
            'SELECT COALESCE(MAX(display_order), 0) + 1 FROM product_images WHERE product_id = ?', [$productId]
        )->fetchColumn();

        $this->query(
            'INSERT INTO product_images (product_id, image_path, is_primary, display_order) VALUES (?, ?, 0, ?)',
            [$productId, $file, $order]
        );
    }

    // Tasveer hatata hai (sirf isi product ki) aur file ka naam wapas deta hai
    public function removeImage(int $productId, int $imageId): ?string
    {
        $row = $this->query(
            'SELECT image_path FROM product_images WHERE id = ? AND product_id = ?', [$imageId, $productId]
        )->fetch();

        if (!$row) {
            return null;
        }

        $this->query('DELETE FROM product_images WHERE id = ? AND product_id = ?', [$imageId, $productId]);

        return $row['image_path'];
    }

    // Hamesha sirf ek primary: chuni hui, warna jo pehle se ho, warna pehli tasveer
    public function fixPrimary(int $productId, int $chosenId = 0): void
    {
        $rows = $this->query(
            'SELECT id, is_primary FROM product_images WHERE product_id = ? ORDER BY display_order, id', [$productId]
        )->fetchAll();

        if (!$rows) {
            return;
        }

        $ids     = array_map('intval', array_column($rows, 'id'));
        $current = 0;
        foreach ($rows as $r) {
            if ((int) $r['is_primary'] === 1) {
                $current = (int) $r['id'];
                break;
            }
        }

        $primary = in_array($chosenId, $ids, true) ? $chosenId : ($current > 0 ? $current : $ids[0]);

        $this->query('UPDATE product_images SET is_primary = (id = ?) WHERE product_id = ?', [$primary, $productId]);
    }

    // ----- Specifications (Naam: Value) -----

    public function specsText(int $productId): string
    {
        $rows = $this->query(
            'SELECT spec_name, spec_value FROM product_specs WHERE product_id = ? ORDER BY display_order, id',
            [$productId]
        )->fetchAll();

        return implode("\n", array_map(fn($r) => $r['spec_name'] . ': ' . $r['spec_value'], $rows));
    }

    public function saveSpecs(int $productId, array $pairs): void
    {
        $this->query('DELETE FROM product_specs WHERE product_id = ?', [$productId]);

        foreach ($pairs as $i => [$name, $value]) {
            $this->query(
                'INSERT INTO product_specs (product_id, spec_name, spec_value, display_order) VALUES (?, ?, ?, ?)',
                [$productId, $name, $value, $i]
            );
        }
    }
}