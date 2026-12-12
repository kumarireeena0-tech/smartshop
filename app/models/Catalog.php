<?php

class Catalog extends Model
{
    protected string $table = 'products';

    private const IMAGE_SQL  = '(SELECT i.image_path FROM product_images i WHERE i.product_id = p.id ORDER BY i.is_primary DESC, i.display_order ASC, i.id ASC LIMIT 1)';
    private const RATING_SQL = "(SELECT ROUND(AVG(r.rating), 1) FROM reviews r WHERE r.product_id = p.id AND r.status = 'approved')";
    private const SOLD_SQL   = "(SELECT COALESCE(SUM(oi.quantity), 0) FROM order_items oi JOIN orders o ON o.id = oi.order_id WHERE oi.product_id = p.id AND o.order_status NOT IN ('cancelled', 'returned', 'refunded'))";
    private const FINAL_SQL  = 'IF(p.discount_price IS NOT NULL AND p.discount_price < p.price, p.discount_price, p.price)';

    // ----- Homepage ke sections -----

    private function cards(string $where, string $order, int $limit, array $params = []): array
    {
        $sql = 'SELECT p.id, p.name, p.slug, p.price, p.discount_price, p.stock_quantity, '
             . self::IMAGE_SQL . ' AS image, ' . self::RATING_SQL . ' AS rating '
             . 'FROM products p JOIN categories c ON c.id = p.category_id AND c.status = 1 '
             . 'WHERE p.status = 1 AND ' . $where . ' '
             . 'ORDER BY ' . $order . ' LIMIT ' . (int) $limit;

        return $this->query($sql, $params)->fetchAll();
    }

    public function featured(int $limit = 8): array
    {
        return $this->cards('p.is_featured = 1', 'p.created_at DESC, p.id DESC', $limit);
    }

    public function latest(int $limit = 8): array
    {
        return $this->cards('1 = 1', 'p.created_at DESC, p.id DESC', $limit);
    }

    public function bestSellers(int $limit = 8): array
    {
        return $this->cards('p.is_best_seller = 1', 'p.views DESC, p.id DESC', $limit);
    }

    public function discounted(int $limit = 8): array
    {
        return $this->cards('p.discount_price IS NOT NULL AND p.discount_price < p.price', 'p.created_at DESC, p.id DESC', $limit);
    }

    public function related(int $productId, int $categoryId, int $limit = 4): array
    {
        return $this->cards('p.category_id = ? AND p.id <> ?', 'p.views DESC, p.id DESC', $limit, [$categoryId, $productId]);
    }

    public function categories(int $limit = 6): array
    {
        $sql = 'SELECT id, name, slug, image FROM categories WHERE status = 1 ORDER BY display_order ASC, name ASC LIMIT ' . (int) $limit;

        return $this->query($sql)->fetchAll();
    }

    // Filter wali patti ke liye: har category aur us ke active products ki ginti
    public function categoriesWithCount(): array
    {
        $sql = 'SELECT c.id, c.name, c.slug, COUNT(p.id) AS total
                FROM categories c
                LEFT JOIN products p ON p.category_id = c.id AND p.status = 1
                WHERE c.status = 1
                GROUP BY c.id, c.name, c.slug, c.display_order
                ORDER BY c.display_order ASC, c.name ASC';

        return $this->query($sql)->fetchAll();
    }

    // ----- Products ka page: search, filters, sorting, pages -----

    public function search(array $f, int $page, int $perPage): array
    {
        $inner  = ['p.status = 1'];
        $outer  = ['1 = 1'];
        $params = [];

        if ($f['q'] !== '') {
            $like    = '%' . addcslashes($f['q'], '%_\\') . '%';
            $inner[] = '(p.name LIKE :q1 OR p.sku LIKE :q2 OR p.short_description LIKE :q3 OR p.description LIKE :q4)';
            foreach (['q1', 'q2', 'q3', 'q4'] as $key) {
                $params[$key] = $like;
            }
        }
        if ($f['category'] !== '') {
            $inner[]         = 'c.slug = :cat';
            $params['cat']   = $f['category'];
        }
        if ($f['stock']) {
            $inner[] = 'p.stock_quantity > 0';
        }

        if ($f['min'] !== null) {
            $outer[]       = 't.final_price >= :min';
            $params['min'] = $f['min'];
        }
        if ($f['max'] !== null) {
            $outer[]       = 't.final_price <= :max';
            $params['max'] = $f['max'];
        }
        if ($f['rating'] > 0) {
            $outer[]          = 't.rating >= :rating';
            $params['rating'] = $f['rating'];
        }
        if ($f['discount']) {
            $outer[] = 't.final_price < t.price';
        }

        $orders = [
            'newest'      => 't.created_at DESC, t.id DESC',
            'popular'     => 't.views DESC, t.id DESC',
            'bestselling' => 't.sold DESC, t.id DESC',
            'price_asc'   => 't.final_price ASC, t.id ASC',
            'price_desc'  => 't.final_price DESC, t.id DESC',
        ];
        $order = $orders[$f['sort']] ?? $orders['newest'];

        $base = 'SELECT p.id, p.name, p.slug, p.sku, p.price, p.discount_price, p.stock_quantity, p.views, p.created_at, '
              . self::FINAL_SQL . ' AS final_price, '
              . self::IMAGE_SQL . ' AS image, '
              . self::RATING_SQL . ' AS rating, '
              . self::SOLD_SQL . ' AS sold '
              . 'FROM products p JOIN categories c ON c.id = p.category_id AND c.status = 1 '
              . 'WHERE ' . implode(' AND ', $inner);

        $where  = implode(' AND ', $outer);
        $offset = max(0, ($page - 1) * $perPage);

        $total = (int) $this->query("SELECT COUNT(*) FROM ({$base}) t WHERE {$where}", $params)->fetchColumn();
        $rows  = $this->query(
            "SELECT t.* FROM ({$base}) t WHERE {$where} ORDER BY {$order} LIMIT " . (int) $perPage . ' OFFSET ' . (int) $offset,
            $params
        )->fetchAll();

        return [$rows, $total];
    }

    // ----- Ek product ka page -----

    public function findBySlug(string $slug): ?array
    {
        $row = $this->query(
            'SELECT p.*, c.name AS category_name, c.slug AS category_slug
             FROM products p
             JOIN categories c ON c.id = p.category_id AND c.status = 1
             WHERE p.slug = ? AND p.status = 1 LIMIT 1',
            [$slug]
        )->fetch();

        return $row ?: null;
    }

    public function images(int $productId): array
    {
        return $this->query(
            'SELECT image_path FROM product_images WHERE product_id = ? ORDER BY is_primary DESC, display_order ASC, id ASC',
            [$productId]
        )->fetchAll();
    }

    public function specs(int $productId): array
    {
        return $this->query(
            'SELECT spec_name, spec_value FROM product_specs WHERE product_id = ? ORDER BY display_order ASC, id ASC',
            [$productId]
        )->fetchAll();
    }

    public function ratingSummary(int $productId): array
    {
        return $this->query(
            "SELECT ROUND(AVG(rating), 1) AS average, COUNT(*) AS total FROM reviews WHERE product_id = ? AND status = 'approved'",
            [$productId]
        )->fetch();
    }

    public function reviews(int $productId, int $limit = 10): array
    {
        return $this->query(
            "SELECT r.title, r.comment, r.rating, r.created_at, r.is_verified_purchase, u.name
             FROM reviews r
             JOIN users u ON u.id = r.user_id
             WHERE r.product_id = ? AND r.status = 'approved'
             ORDER BY r.created_at DESC LIMIT " . (int) $limit,
            [$productId]
        )->fetchAll();
    }

    public function addView(int $productId): void
    {
        $this->query('UPDATE products SET views = views + 1 WHERE id = ?', [$productId]);
    }
}