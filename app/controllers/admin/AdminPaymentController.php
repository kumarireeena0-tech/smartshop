<?php

class AdminPaymentController extends Controller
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
            'q'      => $this->text($_GET['q'] ?? '', 100),
            'status' => $this->text($_GET['status'] ?? '', 30),
        ];
        if (!array_key_exists($f['status'], Sales::PAYMENT_FLOW)) {
            $f['status'] = '';
        }

        $p    = $this->text($_GET['page'] ?? '', 6);
        $page = ctype_digit($p) ? max(1, min(100000, (int) $p)) : 1;

        [$rows, $total] = $this->sales->payments($f, $page, self::PER_PAGE);

        $this->view('payments', [
            'title'   => 'Payments',
            'active'  => 'payments',
            'payment' => null,
            'f'       => $f,
            'rows'    => $rows,
            'total'   => $total,
            'page'    => $page,
            'pages'   => max(1, (int) ceil($total / self::PER_PAGE)),
        ], 'admin');
    }

    public function show(string $id): void
    {
        $payment = $this->find($id);

        $this->view('payments', [
            'title'    => 'Payment #' . (int) $payment['id'],
            'active'   => 'payments',
            'payment'  => $payment,
            'receipts' => $this->sales->receipts((int) $payment['id']),
            'history'  => $this->sales->paymentHistory((int) $payment['id']),
        ], 'admin');
    }

    public function update(string $id): void
    {
        csrf_verify();

        $payment = $this->find($id);
        $refund  = $this->text($_POST['refund_amount'] ?? '', 12);

        $error = $this->sales->changePayment(
            $payment,
            $this->text($_POST['action'] ?? '', 20),
            $this->text($_POST['note'] ?? '', 500),
            is_numeric($refund) ? (float) $refund : 0.0,
            (int) $_SESSION['admin_id']
        );

        flash($error === null ? 'success' : 'error', $error ?? 'Payment updated.');
        redirect('admin/payments/' . (int) $payment['id']);
    }

    // Receipt sirf login ke baad aur isi raaste se dikhti hai
    public function receipt(string $id): void
    {
        $r    = ctype_digit($id) ? $this->sales->receipt((int) $id) : null;
        $name = $r ? basename((string) $r['file_path']) : '';
        $file = ROOT_PATH . '/storage/receipts/' . $name;
        $mime = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];

        if (!$r || !in_array($r['mime_type'], $mime, true)
            || !preg_match('/^[a-f0-9]{32}\.(jpg|png|webp|pdf)$/', $name) || !is_file($file)) {
            http_response_code(404);
            exit('404 - Page not found');
        }

        header('Content-Type: ' . $r['mime_type']);
        header('Content-Length: ' . filesize($file));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        header('Content-Disposition: inline; filename="receipt-' . (int) $r['id'] . '.' . pathinfo($name, PATHINFO_EXTENSION) . '"');
        readfile($file);
        exit;
    }

    private function find(string $id): array
    {
        $payment = ctype_digit($id) ? $this->sales->payment((int) $id) : null;

        if (!$payment) {
            http_response_code(404);
            exit('404 - Page not found');
        }

        return $payment;
    }

    private function text($value, int $max): string
    {
        return is_string($value) ? mb_substr(trim($value), 0, $max) : '';
    }
}