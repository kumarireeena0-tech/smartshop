<?php

class PaymentController extends Controller
{
    private Sales $sales;
    private Order $orders;

    public function __construct()
    {
        if (empty($_SESSION['user_id'])) {
            flash('error', 'Please login to continue.');
            redirect('login');
        }

        $this->sales  = new Sales();
        $this->orders = new Order();
    }

    public function show(string $number): void
    {
        $order = $this->mine($number);

        $this->form($order, [
            'payment_method_id' => '',
            'transaction_id'    => '',
            'amount'            => number_format((float) $order['total_amount'], 2, '.', ''),
            'payment_date'      => date('Y-m-d'),
        ], []);
    }

    public function submit(string $number): void
    {
        csrf_verify();

        $order = $this->mine($number);

        if (!$this->canPay($order)) {
            flash('error', 'Payment cannot be submitted for this order right now.');
            redirect('order/' . $order['order_number'] . '/payment');
        }

        $old = [
            'payment_method_id' => $this->clean($_POST['payment_method_id'] ?? '', 6),
            'transaction_id'    => $this->clean($_POST['transaction_id'] ?? '', 100),
            'amount'            => $this->clean($_POST['amount'] ?? '', 12),
            'payment_date'      => $this->clean($_POST['payment_date'] ?? '', 10),
        ];
        $errors = [];

        $method = null;
        foreach ($this->sales->activeMethods() as $m) {
            if ((string) $m['id'] === $old['payment_method_id']) {
                $method = $m;
            }
        }
        if ($method === null) {
            $errors['payment_method_id'] = 'Please choose the payment method you used.';
        }

        if (!preg_match('/^[A-Za-z0-9._-]{4,100}$/', $old['transaction_id'])) {
            $errors['transaction_id'] = 'Enter the transaction ID (letters and numbers, at least 4 characters).';
        } elseif ($this->sales->transactionUsed($old['transaction_id'])) {
            $errors['transaction_id'] = 'This transaction ID has already been submitted.';
        }

        if (!is_numeric($old['amount']) || (float) $old['amount'] <= 0 || (float) $old['amount'] > 99999999.99) {
            $errors['amount'] = 'Enter the amount you paid.';
        }

        $date = DateTime::createFromFormat('Y-m-d', $old['payment_date']);
        if (!$date || $date->format('Y-m-d') !== $old['payment_date']
            || $old['payment_date'] > date('Y-m-d') || $old['payment_date'] < substr($order['created_at'], 0, 10)) {
            $errors['payment_date'] = 'Enter a valid payment date (not before the order date, not in the future).';
        }

        $receipt = null;
        if (!$errors) {
            try {
                $receipt = Upload::receipt($_FILES['receipt'] ?? []);
            } catch (RuntimeException $e) {
                $errors['receipt'] = $e->getMessage();
            }
            if (!$errors && $receipt === null) {
                $errors['receipt'] = 'Please upload your payment receipt.';
            }
        }

        if ($errors) {
            $this->form($order, $old, $errors, 422);
            return;
        }

        try {
            $this->sales->submitPayment($order, $method, [
                'transaction_id' => $old['transaction_id'],
                'amount'         => round((float) $old['amount'], 2),
                'payment_date'   => $old['payment_date'],
            ], $receipt);
        } catch (Throwable $e) {
            @unlink(ROOT_PATH . '/storage/receipts/' . $receipt['name']);
            throw $e;
        }

        flash('success', 'Payment details submitted. We will verify them shortly.');
        redirect('order/' . $order['order_number'] . '/payment');
    }

    private function canPay(array $order): bool
    {
        return $order['order_status'] !== 'cancelled' && in_array($order['payment_status'], ['pending', 'rejected'], true);
    }

    // Order ownership: sirf apna order
    private function mine(string $number): array
    {
        $order = preg_match('/^[A-Z0-9-]{6,40}$/', $number)
            ? $this->orders->findForUser($number, (int) $_SESSION['user_id'])
            : null;

        if (!$order) {
            http_response_code(404);
            exit('404 - Page not found');
        }

        return $order;
    }

    private function form(array $order, array $old, array $errors, int $status = 200): void
    {
        http_response_code($status);

        $this->view('payment', [
            'title'    => 'Payment',
            'order'    => $order,
            'old'      => $old,
            'errors'   => $errors,
            'methods'  => $this->sales->activeMethods(),
            'payments' => $this->sales->orderPayments((int) $order['id']),
            'canPay'   => $this->canPay($order),
        ]);
    }

    private function clean($value, int $max): string
    {
        return is_string($value) ? mb_substr(trim($value), 0, $max) : '';
    }
}