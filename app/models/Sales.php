<?php

class Sales extends Model
{
    protected string $table = 'orders';

    // Har status se aage kaun sa status ho sakta hai
    public const ORDER_FLOW = [
        'pending'          => ['confirmed', 'cancelled'],
        'confirmed'        => ['processing', 'cancelled'],
        'processing'       => ['shipped', 'cancelled'],
        'shipped'          => ['out_for_delivery', 'delivered'],
        'out_for_delivery' => ['delivered'],
        'delivered'        => ['return_requested', 'returned'],
        'return_requested' => ['returned', 'delivered'],
        'returned'         => ['refunded'],
        'cancelled'        => [],
        'refunded'         => [],
    ];

    public const PAYMENT_FLOW = [
        'pending'            => [],
        'submitted'          => ['under_verification', 'verified', 'rejected'],
        'under_verification' => ['verified', 'rejected'],
        'verified'           => ['refunded'],
        'rejected'           => [],
        'refunded'           => [],
    ];

    // Status ka rangeen chhota nishan (views mein seedha chalta hai)
    public static function badge(string $status): string
    {
        $colors = [
            'pending' => 'warning', 'submitted' => 'info', 'under_verification' => 'info', 'confirmed' => 'info',
            'processing' => 'info', 'shipped' => 'primary', 'out_for_delivery' => 'primary',
            'delivered' => 'success', 'verified' => 'success', 'cancelled' => 'danger', 'rejected' => 'danger',
            'return_requested' => 'warning', 'returned' => 'secondary', 'refunded' => 'secondary',
        ];

        return '<span class="badge text-bg-' . ($colors[$status] ?? 'secondary') . '">'
             . e(ucwords(str_replace('_', ' ', $status))) . '</span>';
    }

    // ---------- Orders (admin) ----------

    public function orders(array $f, int $page, int $per): array
    {
        $where  = ['1 = 1'];
        $params = [];

        if ($f['q'] !== '') {
            $like    = '%' . addcslashes($f['q'], '%_\\') . '%';
            $where[] = '(o.order_number LIKE :q1 OR o.customer_name LIKE :q2 OR o.customer_email LIKE :q3 OR o.customer_phone LIKE :q4)';
            foreach (['q1', 'q2', 'q3', 'q4'] as $k) {
                $params[$k] = $like;
            }
        }
        if ($f['status'] !== '') {
            $where[]         = 'o.order_status = :st';
            $params['st']    = $f['status'];
        }
        if ($f['payment'] !== '') {
            $where[]         = 'o.payment_status = :ps';
            $params['ps']    = $f['payment'];
        }

        $w     = implode(' AND ', $where);
        $total = (int) $this->query("SELECT COUNT(*) FROM orders o WHERE {$w}", $params)->fetchColumn();
        $rows  = $this->query(
            "SELECT o.* FROM orders o WHERE {$w} ORDER BY o.created_at DESC, o.id DESC LIMIT "
            . (int) $per . ' OFFSET ' . (int) max(0, ($page - 1) * $per),
            $params
        )->fetchAll();

        return [$rows, $total];
    }

    public function order(int $id): ?array
    {
        return $this->query('SELECT * FROM orders WHERE id = ? LIMIT 1', [$id])->fetch() ?: null;
    }

    public function orderItems(int $id): array
    {
        return $this->query('SELECT * FROM order_items WHERE order_id = ? ORDER BY id', [$id])->fetchAll();
    }

    public function orderHistory(int $id): array
    {
        return $this->query(
            'SELECT h.*, a.name AS admin_name FROM order_status_history h
             LEFT JOIN admins a ON a.id = h.changed_by WHERE h.order_id = ? ORDER BY h.id DESC',
            [$id]
        )->fetchAll();
    }

    // Status badalna ya sirf note likhna. Galti ho to message wapas, theek ho to null
    public function changeOrder(array $order, string $new, string $note, int $adminId): ?string
    {
        $current = $order['order_status'];

        if ($new !== '' && !in_array($new, self::ORDER_FLOW[$current] ?? [], true)) {
            return 'This status change is not allowed.';
        }
        if ($new === '' && $note === '') {
            return 'Choose a new status or write a note.';
        }

        try {
            $this->db->beginTransaction();

            if ($new !== '') {
                $this->query('UPDATE orders SET order_status = ? WHERE id = ?', [$new, $order['id']]);

                // Cancel hone par maal wapas stock mein
                if ($new === 'cancelled') {
                    $this->query(
                        'UPDATE products p JOIN order_items i ON i.product_id = p.id
                         SET p.stock_quantity = p.stock_quantity + i.quantity WHERE i.order_id = ?',
                        [$order['id']]
                    );
                }
            }

            $this->query(
                'INSERT INTO order_status_history (order_id, old_status, new_status, changed_by, note) VALUES (?, ?, ?, ?, ?)',
                [$order['id'], $current, $new !== '' ? $new : $current, $adminId, $note !== '' ? $note : null]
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

    // ---------- Payments ----------

    public function payments(array $f, int $page, int $per): array
    {
        $where  = ['1 = 1'];
        $params = [];

        if ($f['q'] !== '') {
            $like    = '%' . addcslashes($f['q'], '%_\\') . '%';
            $where[] = '(o.order_number LIKE :q1 OR p.transaction_id LIKE :q2 OR o.customer_name LIKE :q3)';
            foreach (['q1', 'q2', 'q3'] as $k) {
                $params[$k] = $like;
            }
        }
        if ($f['status'] !== '') {
            $where[]      = 'p.status = :st';
            $params['st'] = $f['status'];
        }

        $w     = implode(' AND ', $where);
        $total = (int) $this->query(
            "SELECT COUNT(*) FROM payments p JOIN orders o ON o.id = p.order_id WHERE {$w}", $params
        )->fetchColumn();
        $rows  = $this->query(
            "SELECT p.*, o.order_number, o.customer_name FROM payments p JOIN orders o ON o.id = p.order_id
             WHERE {$w} ORDER BY p.created_at DESC, p.id DESC LIMIT "
            . (int) $per . ' OFFSET ' . (int) max(0, ($page - 1) * $per),
            $params
        )->fetchAll();

        return [$rows, $total];
    }

    public function payment(int $id): ?array
    {
        return $this->query(
            'SELECT p.*, o.order_number, o.customer_name, o.customer_email, o.total_amount, o.order_status, a.name AS verified_by_name
             FROM payments p JOIN orders o ON o.id = p.order_id
             LEFT JOIN admins a ON a.id = p.verified_by WHERE p.id = ? LIMIT 1',
            [$id]
        )->fetch() ?: null;
    }

    public function orderPayments(int $orderId): array
    {
        return $this->query('SELECT * FROM payments WHERE order_id = ? ORDER BY id DESC', [$orderId])->fetchAll();
    }

    public function receipts(int $paymentId): array
    {
        return $this->query('SELECT * FROM payment_receipts WHERE payment_id = ? ORDER BY id', [$paymentId])->fetchAll();
    }

    public function receipt(int $id): ?array
    {
        return $this->query('SELECT * FROM payment_receipts WHERE id = ? LIMIT 1', [$id])->fetch() ?: null;
    }

    public function paymentHistory(int $id): array
    {
        return $this->query(
            'SELECT h.*, a.name AS admin_name FROM payment_status_history h
             LEFT JOIN admins a ON a.id = h.changed_by WHERE h.payment_id = ? ORDER BY h.id DESC',
            [$id]
        )->fetchAll();
    }

    // Approve, reject, review ya refund. Galti ho to message wapas, theek ho to null
    public function changePayment(array $pay, string $action, string $note, float $refund, int $adminId): ?string
    {
        $map = ['verify' => 'verified', 'reject' => 'rejected', 'review' => 'under_verification', 'refund' => 'refunded'];
        $new = $map[$action] ?? null;
        $old = $pay['status'];

        if ($new === null || !in_array($new, self::PAYMENT_FLOW[$old] ?? [], true)) {
            return 'This action is not allowed for the current payment status.';
        }
        if ($new === 'rejected' && $note === '') {
            return 'Please write the reason for rejecting this payment.';
        }
        if ($new === 'refunded' && ($refund <= 0 || $refund > (float) $pay['amount'])) {
            return 'Enter a refund amount greater than 0 and not more than the payment amount.';
        }

        $note = $note !== '' ? $note : null;

        try {
            $this->db->beginTransaction();

            if ($new === 'verified') {
                $this->query('UPDATE payments SET status = ?, verified_by = ?, verified_at = NOW(), admin_note = COALESCE(?, admin_note) WHERE id = ?',
                    [$new, $adminId, $note, $pay['id']]);
            } elseif ($new === 'rejected') {
                $this->query('UPDATE payments SET status = ?, rejection_reason = ?, verified_by = ?, verified_at = NOW() WHERE id = ?',
                    [$new, $note, $adminId, $pay['id']]);
            } elseif ($new === 'refunded') {
                $this->query('UPDATE payments SET status = ?, refund_amount = ?, refund_note = ?, refunded_at = NOW() WHERE id = ?',
                    [$new, round($refund, 2), $note, $pay['id']]);
            } else {
                $this->query('UPDATE payments SET status = ?, admin_note = COALESCE(?, admin_note) WHERE id = ?',
                    [$new, $note, $pay['id']]);
            }

            $this->query('UPDATE orders SET payment_status = ? WHERE id = ?', [$new, $pay['order_id']]);
            $this->query('INSERT INTO payment_status_history (payment_id, old_status, new_status, changed_by, note) VALUES (?, ?, ?, ?, ?)',
                [$pay['id'], $old, $new, $adminId, $note]);

            // Payment verify hote hi pending order khud "confirmed" ho jata hai
            if ($new === 'verified') {
                $state = $this->query('SELECT order_status FROM orders WHERE id = ?', [$pay['order_id']])->fetchColumn();
                if ($state === 'pending') {
                    $this->query("UPDATE orders SET order_status = 'confirmed' WHERE id = ?", [$pay['order_id']]);
                    $this->query('INSERT INTO order_status_history (order_id, old_status, new_status, changed_by, note) VALUES (?, ?, ?, ?, ?)',
                        [$pay['order_id'], 'pending', 'confirmed', $adminId, 'Payment verified']);
                }
            }

            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }

        return null;
    }

    // ---------- Customer ki taraf ----------

    public function activeMethods(): array
    {
        return $this->query(
            'SELECT id, name, account_holder, account_number, iban, instructions
             FROM payment_methods WHERE status = 1 ORDER BY display_order, id'
        )->fetchAll();
    }

    public function transactionUsed(string $transactionId): bool
    {
        return (int) $this->query(
            "SELECT COUNT(*) FROM payments WHERE transaction_id = ? AND status <> 'rejected'", [$transactionId]
        )->fetchColumn() > 0;
    }

    public function submitPayment(array $order, array $method, array $d, array $r): void
    {
        try {
            $this->db->beginTransaction();

            $this->query(
                "INSERT INTO payments (order_id, payment_method_id, method_name, transaction_id, amount, payment_date, status)
                 VALUES (?, ?, ?, ?, ?, ?, 'submitted')",
                [$order['id'], $method['id'], $method['name'], $d['transaction_id'], $d['amount'], $d['payment_date']]
            );
            $paymentId = (int) $this->db->lastInsertId();

            $this->query(
                'INSERT INTO payment_receipts (payment_id, file_path, original_name, mime_type, file_size) VALUES (?, ?, ?, ?, ?)',
                [$paymentId, $r['name'], $r['original'], $r['mime'], $r['size']]
            );
            $this->query("UPDATE orders SET payment_status = 'submitted' WHERE id = ?", [$order['id']]);
            $this->query(
                "INSERT INTO payment_status_history (payment_id, old_status, new_status, changed_by, note)
                 VALUES (?, NULL, 'submitted', NULL, 'Submitted by customer')",
                [$paymentId]
            );

            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }
}