<?php

class Order extends Model
{
    protected string $table = 'orders';

    // Shehar ke hisaab se delivery: pehle us shehar ka rule, warna default (city khali)
    public function deliveryFor(string $city, float $subtotal): array
    {
        $rule = null;

        if ($city !== '') {
            $rule = $this->query('SELECT * FROM delivery_rules WHERE LOWER(city) = LOWER(?) LIMIT 1', [$city])->fetch() ?: null;
        }
        if (!$rule) {
            $rule = $this->query('SELECT * FROM delivery_rules WHERE city IS NULL LIMIT 1')->fetch() ?: null;
        }

        if (!$rule || (int) $rule['is_available'] !== 1) {
            return ['available' => false, 'charge' => 0.0, 'min_order' => 0.0, 'days' => '', 'free_from' => null];
        }

        $charge   = (float) $rule['delivery_charge'];
        $freeFrom = $rule['free_delivery_above'] !== null ? (float) $rule['free_delivery_above'] : null;

        if ($freeFrom !== null && $subtotal >= $freeFrom) {
            $charge = 0.0;
        }

        return [
            'available' => true,
            'charge'    => $charge,
            'min_order' => (float) $rule['min_order_amount'],
            'days'      => $rule['est_days_min'] . '-' . $rule['est_days_max'] . ' working days',
            'free_from' => $freeFrom,
        ];
    }

    public function cities(): array
    {
        return array_column($this->query(
            'SELECT city FROM delivery_rules WHERE city IS NOT NULL AND is_available = 1 ORDER BY city'
        )->fetchAll(), 'city');
    }

    public function paymentMethods(): array
    {
        return $this->query('SELECT id, name FROM payment_methods WHERE status = 1 ORDER BY display_order, id')->fetchAll();
    }

    public function paymentMethodName(int $id): ?string
    {
        $name = $this->query('SELECT name FROM payment_methods WHERE id = ? AND status = 1', [$id])->fetchColumn();

        return $name !== false ? (string) $name : null;
    }

    // Order ownership: sirf wohi customer apna order dekh sakta hai
    public function findForUser(string $number, int $userId): ?array
    {
        $row = $this->query('SELECT * FROM orders WHERE order_number = ? AND user_id = ? LIMIT 1', [$number, $userId])->fetch();

        return $row ?: null;
    }

    public function items(int $orderId): array
    {
        return $this->query('SELECT * FROM order_items WHERE order_id = ? ORDER BY id', [$orderId])->fetchAll();
    }

    // Order banana. [order number, galti ka message] wapas deta hai
    public function place(int $userId, array $c, array $cart): array
    {
        if (!$cart) {
            return [null, 'Your cart is empty.'];
        }

        try {
            $this->db->beginTransaction();

            $lines   = [];
            $regular = 0.0;
            $payable = 0.0;

            // Price aur stock hamesha database se, cart ya browser se nahi
            foreach ($cart as $id => $want) {
                $p = $this->query(
                    'SELECT p.id, p.name, p.sku, p.price, p.discount_price, p.stock_quantity,
                            (SELECT i.image_path FROM product_images i WHERE i.product_id = p.id
                              ORDER BY i.is_primary DESC, i.display_order ASC, i.id ASC LIMIT 1) AS image
                     FROM products p
                     JOIN categories c ON c.id = p.category_id AND c.status = 1
                     WHERE p.id = ? AND p.status = 1',
                    [(int) $id]
                )->fetch();

                $qty = max(1, min((int) $want, 20));

                if (!$p || (int) $p['stock_quantity'] < $qty) {
                    $this->db->rollBack();

                    return [null, ($p['name'] ?? 'An item') . ' is no longer available in the requested quantity. Please review your cart.'];
                }

                $price = (float) $p['price'];
                $sale  = $p['discount_price'] !== null ? (float) $p['discount_price'] : null;
                $unit  = ($sale !== null && $sale > 0 && $sale < $price) ? $sale : $price;

                $regular += $price * $qty;
                $payable += $unit * $qty;
                $lines[]  = [$p, $qty, $unit];
            }

            $payable  = round($payable, 2);
            $delivery = $this->deliveryFor($c['city'], $payable);

            if (!$delivery['available']) {
                $this->db->rollBack();

                return [null, 'Sorry, we do not deliver to this city yet.'];
            }
            if ($payable < $delivery['min_order']) {
                $this->db->rollBack();

                return [null, 'The minimum order for this city is ' . money($delivery['min_order']) . '.'];
            }

            $discount = round($regular - $payable, 2);
            $total    = round($payable + $delivery['charge'], 2);
            $number   = $this->newNumber();

            $this->query(
                'INSERT INTO orders
                   (order_number, user_id, customer_name, customer_email, customer_phone, shipping_address, city,
                    postal_code, notes, subtotal, discount_amount, delivery_charge, total_amount, payment_method)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    $number, $userId, $c['name'], $c['email'], $c['phone'], $c['address'], $c['city'],
                    $c['postal_code'] !== '' ? $c['postal_code'] : null,
                    $c['notes'] !== '' ? $c['notes'] : null,
                    round($regular, 2), $discount, $delivery['charge'], $total, $c['payment_method'],
                ]
            );
            $orderId = (int) $this->db->lastInsertId();

            foreach ($lines as [$p, $qty, $unit]) {
                // Order ke waqt ka snapshot: naam, SKU, price copy hota hai
                $this->query(
                    'INSERT INTO order_items (order_id, product_id, product_name, product_sku, product_image, unit_price, quantity, line_total)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                    [$orderId, (int) $p['id'], $p['name'], $p['sku'], $p['image'], $unit, $qty, round($unit * $qty, 2)]
                );

                // Stock ek hi sawal mein ghatana aur jaanchna (do log ek saath kharidein to bhi stock minus nahi hota)
                $update = $this->query(
                    'UPDATE products SET stock_quantity = stock_quantity - ? WHERE id = ? AND stock_quantity >= ?',
                    [$qty, (int) $p['id'], $qty]
                );
                if ($update->rowCount() !== 1) {
                    $this->db->rollBack();

                    return [null, $p['name'] . ' just went out of stock. Please review your cart.'];
                }
            }

            $this->query(
                'INSERT INTO order_status_history (order_id, old_status, new_status, changed_by, note) VALUES (?, NULL, ?, NULL, ?)',
                [$orderId, 'pending', 'Order placed by customer']
            );

            $this->db->commit();

            return [$number, null];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    private function newNumber(): string
    {
        do {
            $number = 'SS-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
        } while ((int) $this->query('SELECT COUNT(*) FROM orders WHERE order_number = ?', [$number])->fetchColumn() > 0);

        return $number;
    }
}