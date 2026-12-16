<?php

class Feedback extends Model
{
    protected string $table = 'contact_messages';

    private function like(string $q): string
    {
        return '%' . addcslashes($q, '%_\\') . '%';
    }

    private function slice(string $select, string $from, string $where, array $p, string $order, int $page, int $per): array
    {
        $total = (int) $this->query("SELECT COUNT(*) FROM {$from} WHERE {$where}", $p)->fetchColumn();
        $rows  = $this->query(
            "SELECT {$select} FROM {$from} WHERE {$where} ORDER BY {$order} LIMIT " . (int) $per . ' OFFSET ' . (int) ((max(1, $page) - 1) * $per),
            $p
        )->fetchAll();

        return [$rows, $total];
    }

    // ---------- Admin: Customers ----------

    public function customers(string $q, int $page, int $per): array
    {
        $w = '1 = 1';
        $p = [];
        if ($q !== '') {
            $l = $this->like($q);
            $w = '(u.name LIKE :a OR u.email LIKE :b OR u.phone LIKE :c)';
            $p = ['a' => $l, 'b' => $l, 'c' => $l];
        }

        return $this->slice(
            "u.id, u.name, u.email, u.phone, u.status, u.created_at,
             (SELECT COUNT(*) FROM orders o WHERE o.user_id = u.id) AS orders,
             (SELECT COALESCE(SUM(o.total_amount), 0) FROM orders o WHERE o.user_id = u.id AND o.payment_status = 'verified') AS spent",
            'users u', $w, $p, 'u.id DESC', $page, $per
        );
    }

    public function toggleCustomer(int $id): void
    {
        $this->query('UPDATE users SET status = 1 - status WHERE id = ?', [$id]);
    }

    // ---------- Admin: Reviews ----------

    public function reviews(string $status, string $q, int $page, int $per): array
    {
        $w = ['1 = 1'];
        $p = [];
        if ($status !== '') {
            $w[]     = 'r.status = :s';
            $p['s']  = $status;
        }
        if ($q !== '') {
            $l   = $this->like($q);
            $w[] = '(p.name LIKE :a OR r.title LIKE :b OR u.name LIKE :c)';
            $p  += ['a' => $l, 'b' => $l, 'c' => $l];
        }

        return $this->slice(
            'r.*, p.name AS product, u.name AS customer',
            'reviews r JOIN products p ON p.id = r.product_id JOIN users u ON u.id = r.user_id',
            implode(' AND ', $w), $p, 'r.id DESC', $page, $per
        );
    }

    public function setReview(int $id, string $status): void
    {
        $this->query('UPDATE reviews SET status = ? WHERE id = ?', [$status, $id]);
    }

    public function deleteReview(int $id): void
    {
        $this->query('DELETE FROM reviews WHERE id = ?', [$id]);
    }

    // ---------- Admin: Contact messages ----------

    public function messages(string $status, string $q, int $page, int $per): array
    {
        $w = ['1 = 1'];
        $p = [];
        if ($status !== '') {
            $w[]    = 'm.status = :s';
            $p['s'] = $status;
        }
        if ($q !== '') {
            $l   = $this->like($q);
            $w[] = '(m.name LIKE :a OR m.email LIKE :b OR m.subject LIKE :c)';
            $p  += ['a' => $l, 'b' => $l, 'c' => $l];
        }

        return $this->slice('m.*', 'contact_messages m', implode(' AND ', $w), $p, 'm.id DESC', $page, $per);
    }

    public function setMessage(int $id, string $status): void
    {
        $this->query('UPDATE contact_messages SET status = ? WHERE id = ?', [$status, $id]);
    }

    public function deleteMessage(int $id): void
    {
        $this->query('DELETE FROM contact_messages WHERE id = ?', [$id]);
    }

    // ---------- Admin: Complaints ----------

    public function complaints(string $status, string $q, int $page, int $per): array
    {
        $w = ['1 = 1'];
        $p = [];
        if ($status !== '') {
            $w[]    = 'c.status = :s';
            $p['s'] = $status;
        }
        if ($q !== '') {
            $l   = $this->like($q);
            $w[] = '(c.ticket_number LIKE :a OR c.customer_name LIKE :b OR c.email LIKE :c OR c.subject LIKE :d)';
            $p  += ['a' => $l, 'b' => $l, 'c' => $l, 'd' => $l];
        }

        return $this->slice(
            'c.*, o.order_number', 'complaints c LEFT JOIN orders o ON o.id = c.order_id',
            implode(' AND ', $w), $p, 'c.id DESC', $page, $per
        );
    }

    public function repliesFor(array $ids): array
    {
        if (!$ids) {
            return [];
        }

        $marks = implode(',', array_fill(0, count($ids), '?'));
        $out   = [];
        $rows  = $this->query(
            "SELECT r.*, a.name AS admin_name FROM complaint_replies r
             LEFT JOIN admins a ON a.id = r.admin_id WHERE r.complaint_id IN ({$marks}) ORDER BY r.id", $ids
        )->fetchAll();

        foreach ($rows as $r) {
            $out[$r['complaint_id']][] = $r;
        }

        return $out;
    }

    public function reply(int $id, int $adminId, string $type, string $message): void
    {
        $this->query(
            'INSERT INTO complaint_replies (complaint_id, admin_id, reply_type, message, email_sent) VALUES (?, ?, ?, ?, 0)',
            [$id, $adminId, $type, $message]
        );
        if ($type === 'reply') {
            $this->query("UPDATE complaints SET status = 'under_review' WHERE id = ? AND status = 'submitted'", [$id]);
        }
    }

    public function setComplaint(int $id, string $status, string $priority): void
    {
        $this->query('UPDATE complaints SET status = ?, priority = ? WHERE id = ?', [$status, $priority, $id]);
    }

    public function attachment(int $id): ?string
    {
        $name = $this->query('SELECT attachment FROM complaints WHERE id = ?', [$id])->fetchColumn();

        return $name ? (string) $name : null;
    }

    // ---------- Customer: Complaints ----------

    public function orderIdFor(int $userId, string $number): ?int
    {
        $id = $this->query('SELECT id FROM orders WHERE order_number = ? AND user_id = ?', [$number, $userId])->fetchColumn();

        return $id ? (int) $id : null;
    }

    public function createComplaint(int $userId, ?int $orderId, array $d, ?string $file): string
    {
        $ticket = 'TKT-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));

        $this->query(
            'INSERT INTO complaints (ticket_number, user_id, order_id, customer_name, email, phone, subject, category, description, attachment)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$ticket, $userId, $orderId, $d['name'], $d['email'], $d['phone'] !== '' ? $d['phone'] : null,
             $d['subject'], $d['category'], $d['description'], $file]
        );

        return $ticket;
    }

    public function myComplaints(int $userId): array
    {
        return $this->query('SELECT ticket_number, subject, category, status, created_at FROM complaints WHERE user_id = ? ORDER BY id DESC', [$userId])->fetchAll();
    }

    public function myComplaint(string $ticket, int $userId): ?array
    {
        $row = $this->query(
            'SELECT c.*, o.order_number FROM complaints c LEFT JOIN orders o ON o.id = c.order_id WHERE c.ticket_number = ? AND c.user_id = ?',
            [$ticket, $userId]
        )->fetch();

        return $row ?: null;
    }

    // Customer ko sirf "reply", admin ke internal notes kabhi nahi
    public function publicReplies(int $id): array
    {
        return $this->query("SELECT message, created_at FROM complaint_replies WHERE complaint_id = ? AND reply_type = 'reply' ORDER BY id", [$id])->fetchAll();
    }
}