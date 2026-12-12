<?php

class Cart extends Model
{
    protected string $table = 'products';

    private const MAX_QTY = 20;

    // Cart mein daalna. [kamyab?, message] wapas deta hai
    public function add(int $productId, int $qty): array
    {
        $product = $this->available($productId);
        if (!$product) {
            return [false, 'This product is not available.'];
        }

        $limit = min((int) $product['stock_quantity'], self::MAX_QTY);
        if ($limit < 1) {
            return [false, 'This product is out of stock.'];
        }

        $wanted = (int) ($_SESSION['cart'][$productId] ?? 0) + max(1, $qty);
        $_SESSION['cart'][$productId] = min($wanted, $limit);
        $this->syncCount();

        return [true, $wanted > $limit ? "Only {$limit} available, quantity adjusted." : 'Added to cart.'];
    }

    public function setQty(int $productId, int $qty): array
    {
        if (!isset($_SESSION['cart'][$productId])) {
            return [false, 'This item is not in your cart.'];
        }

        if ($qty < 1) {
            $this->remove($productId);

            return [true, 'Item removed from cart.'];
        }

        $product = $this->available($productId);
        $limit   = $product ? min((int) $product['stock_quantity'], self::MAX_QTY) : 0;

        if ($limit < 1) {
            $this->remove($productId);

            return [false, 'This product is no longer available and was removed.'];
        }

        $_SESSION['cart'][$productId] = min($qty, $limit);
        $this->syncCount();

        return [true, $qty > $limit ? "Only {$limit} available, quantity adjusted." : 'Cart updated.'];
    }

    public function remove(int $productId): void
    {
        unset($_SESSION['cart'][$productId]);
        $this->syncCount();
    }

    // Cart page ke liye: har item, total aur delivery, sab server par nikalta hai
    public function details(): array
    {
        $cart     = $_SESSION['cart'] ?? [];
        $items    = [];
        $notes    = [];
        $subtotal = 0.0;

        if ($cart) {
            $ids   = array_map('intval', array_keys($cart));
            $marks = implode(',', array_fill(0, count($ids), '?'));

            $sql = "SELECT p.id, p.name, p.slug, p.sku, p.price, p.discount_price, p.stock_quantity,
                           (SELECT i.image_path FROM product_images i WHERE i.product_id = p.id
                             ORDER BY i.is_primary DESC, i.display_order ASC, i.id ASC LIMIT 1) AS image
                    FROM products p
                    JOIN categories c ON c.id = p.category_id AND c.status = 1
                    WHERE p.status = 1 AND p.id IN ({$marks})";

            $rows = [];
            foreach ($this->query($sql, $ids)->fetchAll() as $r) {
                $rows[(int) $r['id']] = $r;
            }

            foreach ($cart as $id => $want) {
                $id    = (int) $id;
                $r     = $rows[$id] ?? null;
                $limit = $r ? min((int) $r['stock_quantity'], self::MAX_QTY) : 0;

                if (!$r || $limit < 1) {
                    unset($_SESSION['cart'][$id]);
                    $notes[] = ($r['name'] ?? 'An item') . ' was removed because it is no longer available.';
                    continue;
                }

                $qty = max(1, min((int) $want, $limit));
                if ($qty !== (int) $want) {
                    $notes[] = 'Quantity of ' . $r['name'] . ' was adjusted to match the available stock.';
                }
                $_SESSION['cart'][$id] = $qty;

                $price = (float) $r['price'];
                $sale  = $r['discount_price'] !== null ? (float) $r['discount_price'] : null;
                $unit  = ($sale !== null && $sale > 0 && $sale < $price) ? $sale : $price;
                $line  = round($unit * $qty, 2);
                $subtotal += $line;

                $items[] = [
                    'id'         => $id,
                    'name'       => $r['name'],
                    'slug'       => $r['slug'],
                    'sku'        => $r['sku'],
                    'image'      => $r['image'],
                    'unit_price' => $unit,
                    'qty'        => $qty,
                    'line_total' => $line,
                    'max'        => $limit,
                ];
            }
        }

        $rule = $this->query(
            'SELECT delivery_charge, free_delivery_above, min_order_amount
             FROM delivery_rules WHERE city IS NULL AND is_available = 1 LIMIT 1'
        )->fetch();

        $delivery = 0.0;
        $freeFrom = null;
        $minOrder = 0.0;

        if ($rule && $subtotal > 0) {
            $delivery = (float) $rule['delivery_charge'];
            $freeFrom = $rule['free_delivery_above'] !== null ? (float) $rule['free_delivery_above'] : null;
            $minOrder = (float) $rule['min_order_amount'];

            if ($freeFrom !== null && $subtotal >= $freeFrom) {
                $delivery = 0.0;
            }
        }

        $this->syncCount();

        return [
            'items'     => $items,
            'notes'     => $notes,
            'count'     => array_sum(array_column($items, 'qty')),
            'subtotal'  => round($subtotal, 2),
            'has_rule'  => (bool) $rule,
            'delivery'  => $delivery,
            'free_from' => $freeFrom,
            'min_order' => $minOrder,
            'total'     => round($subtotal + $delivery, 2),
        ];
    }

    private function available(int $id): ?array
    {
        $row = $this->query(
            'SELECT p.id, p.stock_quantity
             FROM products p
             JOIN categories c ON c.id = p.category_id AND c.status = 1
             WHERE p.id = ? AND p.status = 1 LIMIT 1',
            [$id]
        )->fetch();

        return $row ?: null;
    }

    // Header ke cart badge ka number
    private function syncCount(): void
    {
        $_SESSION['cart_count'] = array_sum($_SESSION['cart'] ?? []);
    }
}