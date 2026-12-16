<?php

class Charts extends Model
{
    protected string $table = 'orders';

    public function monthlySales(): array
    {
        $rows = $this->query("SELECT DATE_FORMAT(verified_at, '%Y-%m') AS m, SUM(amount) AS t FROM payments
                              WHERE status = 'verified' AND verified_at >= DATE_FORMAT(NOW() - INTERVAL 11 MONTH, '%Y-%m-01') GROUP BY m")->fetchAll();
        $map = array_column($rows, 't', 'm');
        $labels = $values = [];
        for ($i = 11; $i >= 0; $i--) {
            $k        = date('Y-m', strtotime("first day of -{$i} month"));
            $labels[] = date('M Y', strtotime($k . '-01'));
            $values[] = (float) ($map[$k] ?? 0);
        }

        return [$labels, $values];
    }

    public function dailyOrders(): array
    {
        $rows = $this->query('SELECT DATE(created_at) AS d, COUNT(*) AS c FROM orders WHERE created_at >= CURDATE() - INTERVAL 13 DAY GROUP BY d')->fetchAll();
        $map = array_column($rows, 'c', 'd');
        $labels = $values = [];
        for ($i = 13; $i >= 0; $i--) {
            $k        = date('Y-m-d', strtotime("-{$i} day"));
            $labels[] = date('d M', strtotime($k));
            $values[] = (int) ($map[$k] ?? 0);
        }

        return [$labels, $values];
    }

    public function statusCounts(string $column): array
    {
        $col  = $column === 'payment_status' ? 'payment_status' : 'order_status';
        $rows = $this->query("SELECT {$col} AS s, COUNT(*) AS c FROM orders GROUP BY {$col}")->fetchAll();

        return [array_map(fn($r) => ucwords(str_replace('_', ' ', $r['s'])), $rows), array_map(fn($r) => (int) $r['c'], $rows)];
    }

    public function topProducts(int $limit = 5): array
    {
        return $this->query("SELECT i.product_name, SUM(i.quantity) AS qty FROM order_items i JOIN orders o ON o.id = i.order_id
                             WHERE o.order_status NOT IN ('cancelled','returned','refunded') GROUP BY i.product_id, i.product_name ORDER BY qty DESC LIMIT " . (int) $limit)->fetchAll();
    }

    public function recentCustomers(int $limit = 5): array
    {
        return $this->query('SELECT name, email, created_at FROM users ORDER BY id DESC LIMIT ' . (int) $limit)->fetchAll();
    }

    public function recentComplaints(int $limit = 5): array
    {
        return $this->query('SELECT ticket_number, subject, status FROM complaints ORDER BY id DESC LIMIT ' . (int) $limit)->fetchAll();
    }
}