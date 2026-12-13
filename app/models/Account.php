<?php

class Account extends Model
{
    protected string $table = 'users';

    private const RETURN_DAYS   = 7;
    private const MAX_ADDRESSES = 10;

    

    public function profile(int $userId): array
    {
        return $this->query('SELECT name, email, phone FROM users WHERE id = ? LIMIT 1', [$userId])->fetch() ?: [];
    }

    public function passwordHash(int $userId): string
    {
        return (string) $this->query('SELECT password FROM users WHERE id = ?', [$userId])->fetchColumn();
    }

    // ----- Orders -----

    public function orders(int $userId): array
    {
        return $this->query(
            'SELECT order_number, total_amount, order_status, payment_status, created_at
             FROM orders WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT 50',
            [$userId]
        )->fetchAll();
    }

    // Customer ko sirf status aur waqt dikhta hai, admin ke andar ke notes kabhi nahi
    public function timeline(int $orderId): array
    {
        return $this->query(
            'SELECT new_status, created_at FROM order_status_history
             WHERE order_id = ? AND (old_status IS NULL OR old_status <> new_status) ORDER BY id ASC',
            [$orderId]
        )->fetchAll();
    }

    // Order ko seedha cancel sirf tab, jab abhi pending ho aur payment verify na hui ho
    public function canCancel(array $order): bool
    {
        return $order['order_status'] === 'pending' && in_array($order['payment_status'], ['pending', 'rejected'], true);
    }

    // Return ki darkhwast delivery ke 7 din tak
    public function canReturn(array $order): bool
    {
        if ($order['order_status'] !== 'delivered') {
            return false;
        }

        $at = $this->query(
            "SELECT created_at FROM order_status_history WHERE order_id = ? AND new_status = 'delivered' ORDER BY id DESC LIMIT 1",
            [$order['id']]
        )->fetchColumn();

        return strtotime((string) ($at ?: $order['updated_at'])) >= strtotime('-' . self::RETURN_DAYS . ' days');
    }

    // Customer ki taraf se status badalna. Galti ho to message wapas, theek ho to null
    public function change(array $order, string $from, string $to, string $note): ?string
    {
        try {
            $this->db->beginTransaction();

            // "AND order_status = ?" ki wajah se do baar click par stock do baar wapas nahi aata
            $update = $this->query(
                'UPDATE orders SET order_status = ? WHERE id = ? AND order_status = ?', [$to, $order['id'], $from]
            );
            if ($update->rowCount() !== 1) {
                $this->db->rollBack();

                return 'This order has already changed. Please refresh the page.';
            }

            if ($to === 'cancelled') {
                $this->query(
                    'UPDATE products p JOIN order_items i ON i.product_id = p.id
                     SET p.stock_quantity = p.stock_quantity + i.quantity WHERE i.order_id = ?',
                    [$order['id']]
                );
            }

            $this->query(
                'INSERT INTO order_status_history (order_id, old_status, new_status, changed_by, note) VALUES (?, ?, ?, NULL, ?)',
                [$order['id'], $from, $to, $note]
            );

            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }

        return null;
    }

    // ----- Reviews -----

    // [product id => review ka status] un products ke liye jin ka review pehle likha ja chuka
    public function reviewedProducts(int $userId, array $productIds): array
    {
        if (!$productIds) {
            return [];
        }

        $marks = implode(',', array_fill(0, count($productIds), '?'));
        $rows  = $this->query(
            "SELECT product_id, status FROM reviews WHERE user_id = ? AND product_id IN ({$marks})",
            array_merge([$userId], $productIds)
        )->fetchAll();

        return array_column($rows, 'status', 'product_id');
    }

    public function addReview(int $userId, array $order, int $productId, int $rating, string $title, string $comment): ?string
    {
        $owns = (int) $this->query(
            'SELECT COUNT(*) FROM order_items WHERE order_id = ? AND product_id = ?', [$order['id'], $productId]
        )->fetchColumn();

        // Verified purchase: sirf delivered order ka apna product
        if ($order['order_status'] !== 'delivered' || $owns < 1) {
            return 'You can review only products from your delivered orders.';
        }

        try {
            $this->query(
                "INSERT INTO reviews (product_id, user_id, order_id, rating, title, comment, is_verified_purchase, status)
                 VALUES (?, ?, ?, ?, ?, ?, 1, 'pending')",
                [$productId, $userId, $order['id'], $rating, $title, $comment]
            );
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                return 'You have already reviewed this product.';
            }
            throw $e;
        }

        return null;
    }

    // ----- Addresses -----

    public function addresses(int $userId): array
    {
        return $this->query('SELECT * FROM addresses WHERE user_id = ? ORDER BY is_default DESC, id DESC', [$userId])->fetchAll();
    }

    public function addAddress(int $userId, array $a, bool $makeDefault): ?string
    {
        $count = (int) $this->query('SELECT COUNT(*) FROM addresses WHERE user_id = ?', [$userId])->fetchColumn();
        if ($count >= self::MAX_ADDRESSES) {
            return 'You can save up to ' . self::MAX_ADDRESSES . ' addresses.';
        }

        try {
            $this->db->beginTransaction();

            $default = $makeDefault || $count === 0;
            if ($default) {
                $this->query('UPDATE addresses SET is_default = 0 WHERE user_id = ?', [$userId]);
            }

            $this->query(
                'INSERT INTO addresses (user_id, full_name, phone, address_line, city, postal_code, is_default)
                 VALUES (?, ?, ?, ?, ?, ?, ?)',
                [$userId, $a['full_name'], $a['phone'], $a['address_line'], $a['city'],
                 $a['postal_code'] !== '' ? $a['postal_code'] : null, $default ? 1 : 0]
            );

            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }

        return null;
    }

    // "user_id" ki shart ki wajah se koi doosre customer ka pata nahi mita sakta
    public function deleteAddress(int $userId, int $id): void
    {
        $this->query('DELETE FROM addresses WHERE id = ? AND user_id = ?', [$id, $userId]);

        $hasDefault = (int) $this->query(
            'SELECT COUNT(*) FROM addresses WHERE user_id = ? AND is_default = 1', [$userId]
        )->fetchColumn();

        if ($hasDefault === 0) {
            $this->query('UPDATE addresses SET is_default = 1 WHERE user_id = ? ORDER BY id DESC LIMIT 1', [$userId]);
        }
    }

    public function setDefault(int $userId, int $id): void
    {
        $this->query('UPDATE addresses SET is_default = (id = ?) WHERE user_id = ?', [$id, $userId]);
    }
}