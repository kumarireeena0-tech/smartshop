<?php

class Report extends Model
{
    protected string $table = 'orders';

    public const DEFS = [
        'daily_sales' => ['title' => 'Daily sales', 'q' => null, 'sum' => 'sales',
            'cols' => [['Date', 'd'], ['Payments', 'n', 'int'], ['Sales', 'sales', 'money']],
            'sql' => "SELECT DATE(verified_at) AS d, COUNT(*) AS n, SUM(amount) AS sales FROM payments WHERE status = 'verified' AND DATE(verified_at) BETWEEN :from AND :to GROUP BY d ORDER BY d DESC"],
        'monthly_sales' => ['title' => 'Monthly sales', 'q' => null, 'sum' => 'sales',
            'cols' => [['Month', 'm'], ['Payments', 'n', 'int'], ['Sales', 'sales', 'money']],
            'sql' => "SELECT DATE_FORMAT(verified_at, '%Y-%m') AS m, COUNT(*) AS n, SUM(amount) AS sales FROM payments WHERE status = 'verified' AND DATE(verified_at) BETWEEN :from AND :to GROUP BY m ORDER BY m DESC"],
        'yearly_sales' => ['title' => 'Yearly sales', 'q' => null, 'sum' => 'sales',
            'cols' => [['Year', 'y'], ['Payments', 'n', 'int'], ['Sales', 'sales', 'money']],
            'sql' => "SELECT YEAR(verified_at) AS y, COUNT(*) AS n, SUM(amount) AS sales FROM payments WHERE status = 'verified' AND DATE(verified_at) BETWEEN :from AND :to GROUP BY y ORDER BY y DESC"],
        'orders' => ['title' => 'Orders', 'q' => ['(o.order_number LIKE :q1 OR o.customer_name LIKE :q2)', 2], 'sum' => 'total_amount',
            'cols' => [['Order', 'order_number'], ['Date', 'odate'], ['Customer', 'customer_name'], ['City', 'city'], ['Total', 'total_amount', 'money'], ['Payment', 'payment_status'], ['Status', 'order_status']],
            'sql' => "SELECT o.order_number, DATE(o.created_at) AS odate, o.customer_name, o.city, o.total_amount, o.payment_status, o.order_status FROM orders o WHERE DATE(o.created_at) BETWEEN :from AND :to {Q} ORDER BY o.id DESC"],
        'product_sales' => ['title' => 'Product sales', 'q' => ['(i.product_name LIKE :q1 OR i.product_sku LIKE :q2)', 2], 'sum' => 'revenue',
            'cols' => [['Product', 'product_name'], ['SKU', 'product_sku'], ['Quantity', 'qty', 'int'], ['Revenue', 'revenue', 'money']],
            'sql' => "SELECT i.product_name, i.product_sku, SUM(i.quantity) AS qty, SUM(i.line_total) AS revenue FROM order_items i JOIN orders o ON o.id = i.order_id WHERE o.order_status NOT IN ('cancelled','returned','refunded') AND DATE(o.created_at) BETWEEN :from AND :to {Q} GROUP BY i.product_sku, i.product_name ORDER BY revenue DESC"],
        'category_sales' => ['title' => 'Category sales', 'q' => null, 'sum' => 'revenue',
            'cols' => [['Category', 'category'], ['Quantity', 'qty', 'int'], ['Revenue', 'revenue', 'money']],
            'sql' => "SELECT COALESCE(c.name, 'Unknown') AS category, SUM(i.quantity) AS qty, SUM(i.line_total) AS revenue FROM order_items i JOIN orders o ON o.id = i.order_id LEFT JOIN products p ON p.id = i.product_id LEFT JOIN categories c ON c.id = p.category_id WHERE o.order_status NOT IN ('cancelled','returned','refunded') AND DATE(o.created_at) BETWEEN :from AND :to GROUP BY COALESCE(c.name, 'Unknown') ORDER BY revenue DESC"],
        'customers' => ['title' => 'Customers', 'q' => ['(u.name LIKE :q1 OR u.email LIKE :q2)', 2], 'sum' => null,
            'cols' => [['Name', 'name'], ['Email', 'email'], ['Phone', 'phone'], ['Joined', 'joined'], ['Orders', 'orders', 'int']],
            'sql' => "SELECT u.name, u.email, u.phone, DATE(u.created_at) AS joined, (SELECT COUNT(*) FROM orders o WHERE o.user_id = u.id) AS orders FROM users u WHERE DATE(u.created_at) BETWEEN :from AND :to {Q} ORDER BY u.id DESC"],
        'payments' => ['title' => 'Payments', 'q' => ['(o.order_number LIKE :q1 OR p.transaction_id LIKE :q2)', 2], 'sum' => 'amount',
            'cols' => [['Order', 'order_number'], ['Method', 'method_name'], ['Transaction ID', 'transaction_id'], ['Amount', 'amount', 'money'], ['Date', 'payment_date'], ['Status', 'status']],
            'sql' => "SELECT o.order_number, p.method_name, p.transaction_id, p.amount, p.payment_date, p.status FROM payments p JOIN orders o ON o.id = p.order_id WHERE DATE(p.created_at) BETWEEN :from AND :to {Q} ORDER BY p.id DESC"],
        'pending_payments' => ['title' => 'Pending payments', 'q' => ['(o.order_number LIKE :q1 OR p.transaction_id LIKE :q2)', 2], 'sum' => 'amount',
            'cols' => [['Order', 'order_number'], ['Method', 'method_name'], ['Transaction ID', 'transaction_id'], ['Amount', 'amount', 'money'], ['Date', 'payment_date'], ['Status', 'status']],
            'sql' => "SELECT o.order_number, p.method_name, p.transaction_id, p.amount, p.payment_date, p.status FROM payments p JOIN orders o ON o.id = p.order_id WHERE p.status IN ('submitted','under_verification') AND DATE(p.created_at) BETWEEN :from AND :to {Q} ORDER BY p.id DESC"],
        'delivered_orders' => ['title' => 'Delivered orders', 'q' => ['(o.order_number LIKE :q1 OR o.customer_name LIKE :q2)', 2], 'sum' => 'total_amount',
            'cols' => [['Order', 'order_number'], ['Date', 'odate'], ['Customer', 'customer_name'], ['City', 'city'], ['Total', 'total_amount', 'money']],
            'sql' => "SELECT o.order_number, DATE(o.created_at) AS odate, o.customer_name, o.city, o.total_amount FROM orders o WHERE o.order_status = 'delivered' AND DATE(o.created_at) BETWEEN :from AND :to {Q} ORDER BY o.id DESC"],
        'cancelled_orders' => ['title' => 'Cancelled orders', 'q' => ['(o.order_number LIKE :q1 OR o.customer_name LIKE :q2)', 2], 'sum' => 'total_amount',
            'cols' => [['Order', 'order_number'], ['Date', 'odate'], ['Customer', 'customer_name'], ['City', 'city'], ['Total', 'total_amount', 'money']],
            'sql' => "SELECT o.order_number, DATE(o.created_at) AS odate, o.customer_name, o.city, o.total_amount FROM orders o WHERE o.order_status = 'cancelled' AND DATE(o.created_at) BETWEEN :from AND :to {Q} ORDER BY o.id DESC"],
        'low_stock' => ['title' => 'Low stock', 'q' => null, 'sum' => null,
            'cols' => [['Product', 'name'], ['SKU', 'sku'], ['Stock', 'stock_quantity', 'int']],
            'sql' => "SELECT name, sku, stock_quantity FROM products WHERE status = 1 AND stock_quantity <= :th ORDER BY stock_quantity ASC"],
    ];

    public function run(string $key, string $from, string $to, string $q, int $limit): array
    {
        $d   = self::DEFS[$key];
        $sql = $d['sql'];
        $p   = [];

        if (str_contains($sql, ':from')) {
            $p['from'] = $from;
            $p['to']   = $to;
        }
        if (str_contains($sql, ':th')) {
            $p['th'] = (int) setting('low_stock_threshold', '5');
        }

        if ($d['q'] !== null && $q !== '') {
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $sql  = str_replace('{Q}', 'AND ' . $d['q'][0], $sql);
            for ($i = 1; $i <= $d['q'][1]; $i++) {
                $p['q' . $i] = $like;
            }
        } else {
            $sql = str_replace('{Q}', '', $sql);
        }

        return $this->query($sql . ' LIMIT ' . (int) $limit, $p)->fetchAll();
    }
}