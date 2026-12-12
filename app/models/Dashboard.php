<?php

class Dashboard extends Model
{
    // Saari ginti ek hi sawal mein
    public function counts(): array
    {
        $threshold = (int) setting('low_stock_threshold', '5');

        $sql = "SELECT
            (SELECT COUNT(*) FROM products)                                  AS products,
            (SELECT COUNT(*) FROM categories)                                AS categories,
            (SELECT COUNT(*) FROM users)                                     AS customers,
            (SELECT COUNT(*) FROM orders)                                    AS orders,
            (SELECT COUNT(*) FROM orders WHERE order_status = 'pending')     AS orders_pending,
            (SELECT COUNT(*) FROM orders WHERE order_status = 'processing')  AS orders_processing,
            (SELECT COUNT(*) FROM orders WHERE order_status = 'delivered')   AS orders_delivered,
            (SELECT COUNT(*) FROM orders WHERE order_status = 'cancelled')   AS orders_cancelled,
            (SELECT COUNT(*) FROM payments
              WHERE status IN ('pending','submitted','under_verification'))  AS payments_pending,
            (SELECT COUNT(*) FROM payments WHERE status = 'verified')        AS payments_verified,
            (SELECT COALESCE(SUM(amount), 0) FROM payments
              WHERE status = 'verified')                                     AS total_sales,
            (SELECT COUNT(*) FROM complaints)                                AS complaints,
            (SELECT COUNT(*) FROM complaints
              WHERE status IN ('submitted','under_review','in_progress'))    AS complaints_open,
            (SELECT COUNT(*) FROM products
              WHERE status = 1 AND stock_quantity <= ?)                      AS low_stock";

        return $this->query($sql, [$threshold])->fetch();
    }

    public function recentOrders(int $limit = 5): array
    {
        $sql = 'SELECT order_number, customer_name, total_amount, order_status
                FROM orders ORDER BY created_at DESC, id DESC LIMIT ' . (int) $limit;
        return $this->query($sql)->fetchAll();
    }

    public function recentPayments(int $limit = 5): array
    {
        $sql = 'SELECT o.order_number, p.transaction_id, p.amount, p.status
                FROM payments p
                JOIN orders o ON o.id = p.order_id
                ORDER BY p.created_at DESC, p.id DESC LIMIT ' . (int) $limit;
        return $this->query($sql)->fetchAll();
    }

    public function lowStock(int $limit = 5): array
    {
        $threshold = (int) setting('low_stock_threshold', '5');
        $sql = 'SELECT name, sku, stock_quantity
                FROM products
                WHERE status = 1 AND stock_quantity <= ?
                ORDER BY stock_quantity ASC LIMIT ' . (int) $limit;
        return $this->query($sql, [$threshold])->fetchAll();
    }
}