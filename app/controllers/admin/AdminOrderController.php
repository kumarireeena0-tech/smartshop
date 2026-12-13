<?php

class AdminOrderController extends Controller
{
    private const PER_PAGE = 15;

    protected string $portal = 'admin';
    private Sales $sales;

    public function __construct()
    {
        require_admin();
        $this->sales = new Sales();
    }

    public function index(): void
    {
        $f = [
            'q'       => $this->get('q', 100),
            'status'  => $this->choice('status', array_keys(Sales::ORDER_FLOW)),
            'payment' => $this->choice('payment', array_keys(Sales::PAYMENT_FLOW)),
        ];
        $p    = $this->get('page', 6);
        $page = ctype_digit($p) ? max(1, min(100000, (int) $p)) : 1;

        [$rows, $total] = $this->sales->orders($f, $page, self::PER_PAGE);

        $this->view('orders', [
            'title'  => 'Orders',
            'active' => 'orders',
            'order'  => null,
            'f'      => $f,
            'rows'   => $rows,
            'total'  => $total,
            'page'   => $page,
            'pages'  => max(1, (int) ceil($total / self::PER_PAGE)),
        ], 'admin');
    }

    public function show(string $id): void
    {
        $order = $this->find($id);

        $this->view('orders', [
            'title'    => 'Order ' . $order['order_number'],
            'active'   => 'orders',
            'order'    => $order,
            'items'    => $this->sales->orderItems((int) $order['id']),
            'payments' => $this->sales->orderPayments((int) $order['id']),
            'history'  => $this->sales->orderHistory((int) $order['id']),
        ], 'admin');
    }

    public function update(string $id): void
    {
        csrf_verify();

        $order = $this->find($id);
        $error = $this->sales->changeOrder(
            $order, $this->get('new_status', 30, true), $this->get('note', 500, true), (int) $_SESSION['admin_id']
        );

        flash($error === null ? 'success' : 'error', $error ?? 'Order updated.');
        redirect('admin/orders/' . (int) $order['id']);
    }

    private function find(string $id): array
    {
        $order = ctype_digit($id) ? $this->sales->order((int) $id) : null;

        if (!$order) {
            http_response_code(404);
            exit('404 - Page not found');
        }

        return $order;
    }

    // Address (GET) ya form (POST) se sirf text lena
    private function get(string $key, int $max, bool $post = false): string
    {
        $value = ($post ? $_POST : $_GET)[$key] ?? '';

        return is_string($value) ? mb_substr(trim($value), 0, $max) : '';
    }

    private function choice(string $key, array $allowed): string
    {
        $value = $this->get($key, 30);

        return in_array($value, $allowed, true) ? $value : '';
    }
}