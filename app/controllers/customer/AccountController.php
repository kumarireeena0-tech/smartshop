<?php

class AccountController extends Controller
{
    private Account $account;
    private Order $orderModel;
    private int $userId;

    public function __construct()
    {
        if (empty($_SESSION['user_id'])) {
            flash('error', 'Please login to view your account.');
            redirect('login');
        }

        $this->userId     = (int) $_SESSION['user_id'];
        $this->account    = new Account();
        $this->orderModel = new Order();
    }

    public function index(): void
    {
        redirect('account/orders');
    }

    // ----- Orders -----

    public function orders(): void
    {
        $this->page('orders', 'My Orders', ['rows' => $this->account->orders($this->userId)]);
    }

    public function order(string $number): void
    {
        $order = $this->mine($number);
        $items = $this->orderModel->items((int) $order['id']);
        $ids   = array_values(array_filter(array_map(fn($i) => (int) ($i['product_id'] ?? 0), $items)));

        $this->page('order', 'Order ' . $order['order_number'], [
            'order'     => $order,
            'items'     => $items,
            'timeline'  => $this->account->timeline((int) $order['id']),
            'canCancel' => $this->account->canCancel($order),
            'canReturn' => $this->account->canReturn($order),
            'reviewed'  => $order['order_status'] === 'delivered' ? $this->account->reviewedProducts($this->userId, $ids) : [],
        ]);
    }

    public function cancel(string $number): void
    {
        csrf_verify();
        $order = $this->mine($number);

        if (!$this->account->canCancel($order)) {
            flash('error', 'This order can no longer be cancelled online. Please contact us.');
        } else {
            $error = $this->account->change($order, $order['order_status'], 'cancelled', 'Cancelled by customer');
            flash($error === null ? 'success' : 'error', $error ?? 'Your order has been cancelled.');
        }

        redirect('account/orders/' . $order['order_number']);
    }

    public function returnRequest(string $number): void
    {
        csrf_verify();
        $order  = $this->mine($number);
        $reason = $this->clean($_POST['reason'] ?? '', 500);

        if (mb_strlen($reason) < 5) {
            flash('error', 'Please tell us the reason for the return (at least 5 characters).');
        } elseif (!$this->account->canReturn($order)) {
            flash('error', 'The return period for this order has ended.');
        } else {
            $error = $this->account->change($order, 'delivered', 'return_requested', 'Return requested: ' . $reason);
            flash($error === null ? 'success' : 'error', $error ?? 'Your return request has been submitted. We will contact you soon.');
        }

        redirect('account/orders/' . $order['order_number']);
    }

    public function review(string $number): void
    {
        csrf_verify();
        $order     = $this->mine($number);
        $productId = $this->whole($_POST['product_id'] ?? '');
        $rating    = $this->whole($_POST['rating'] ?? '');
        $title     = $this->clean($_POST['title'] ?? '', 150);
        $comment   = $this->clean($_POST['comment'] ?? '', 2000);

        if ($productId < 1 || $rating < 1 || $rating > 5 || $title === '' || mb_strlen($comment) < 10) {
            flash('error', 'Please choose a rating, add a title and write at least 10 characters in your review.');
        } else {
            $error = $this->account->addReview($this->userId, $order, $productId, $rating, $title, $comment);
            flash($error === null ? 'success' : 'error', $error ?? 'Thank you! Your review will appear after approval.');
        }

        redirect('account/orders/' . $order['order_number']);
    }

    // ----- Profile aur password -----

    public function profile(): void
    {
        $this->page('profile', 'Profile and Password', ['user' => $this->account->profile($this->userId)]);
    }

    public function updateProfile(): void
    {
        csrf_verify();

        $old    = ['name' => $this->clean($_POST['name'] ?? '', 100), 'phone' => $this->clean($_POST['phone'] ?? '', 20)];
        $errors = [];

        if (mb_strlen($old['name']) < 2) {
            $errors['name'] = 'Please enter your name (2 to 100 characters).';
        }
        if ($old['phone'] !== '' && !preg_match('/^[0-9+\-\s()]{7,20}$/', $old['phone'])) {
            $errors['phone'] = 'Please enter a valid phone number.';
        }

        if ($errors) {
            $this->page('profile', 'Profile and Password', ['user' => $this->account->profile($this->userId), 'old' => $old, 'errors' => $errors], 422);
            return;
        }

        $this->account->update($this->userId, ['name' => $old['name'], 'phone' => $old['phone'] !== '' ? $old['phone'] : null]);
        $_SESSION['user_name'] = $old['name'];

        flash('success', 'Your profile has been updated.');
        redirect('account/profile');
    }

    public function updatePassword(): void
    {
        csrf_verify();

        $current = $this->raw('current_password');
        $new     = $this->raw('new_password');
        $confirm = $this->raw('confirm_password');
        $hash    = $this->account->passwordHash($this->userId);
        $errors  = [];

        if ($hash === '' || !password_verify($current, $hash)) {
            $errors['current_password'] = 'Your current password is not correct.';
        }
        if (strlen($new) < 8 || strlen($new) > 128 || !preg_match('/[A-Za-z]/', $new) || !preg_match('/[0-9]/', $new)) {
            $errors['new_password'] = 'Password must be 8 to 128 characters and include letters and numbers.';
        } elseif ($new !== $confirm) {
            $errors['confirm_password'] = 'The two passwords do not match.';
        }

        if ($errors) {
            $this->page('profile', 'Profile and Password', ['user' => $this->account->profile($this->userId), 'errors' => $errors], 422);
            return;
        }

        $this->account->update($this->userId, ['password' => password_hash($new, PASSWORD_DEFAULT)]);
        session_regenerate_id(true);

        flash('success', 'Your password has been changed.');
        redirect('account/profile');
    }

    // ----- Addresses -----

    public function addresses(): void
    {
        $this->page('addresses', 'My Addresses', ['rows' => $this->account->addresses($this->userId)]);
    }

    public function addAddress(): void
    {
        csrf_verify();

        $a = [
            'full_name'    => $this->clean($_POST['full_name'] ?? '', 100),
            'phone'        => $this->clean($_POST['phone'] ?? '', 20),
            'address_line' => $this->clean($_POST['address_line'] ?? '', 255),
            'city'         => $this->clean($_POST['city'] ?? '', 100),
            'postal_code'  => $this->clean($_POST['postal_code'] ?? '', 20),
        ];
        $errors = [];

        if (mb_strlen($a['full_name']) < 2) {
            $errors['full_name'] = 'Please enter the full name.';
        }
        if (!preg_match('/^[0-9+\-\s()]{7,20}$/', $a['phone'])) {
            $errors['phone'] = 'Please enter a valid phone number.';
        }
        if (mb_strlen($a['address_line']) < 5) {
            $errors['address_line'] = 'Please enter the full address.';
        }
        if (!preg_match('/^[\p{L}\s.\'-]{2,100}$/u', $a['city'])) {
            $errors['city'] = 'Please enter the city.';
        }
        if ($a['postal_code'] !== '' && !preg_match('/^[A-Za-z0-9\s-]{3,20}$/', $a['postal_code'])) {
            $errors['postal_code'] = 'Please enter a valid postal code.';
        }

        if ($errors) {
            $this->page('addresses', 'My Addresses', ['rows' => $this->account->addresses($this->userId), 'old' => $a, 'errors' => $errors], 422);
            return;
        }

        $error = $this->account->addAddress($this->userId, $a, isset($_POST['is_default']));

        flash($error === null ? 'success' : 'error', $error ?? 'Address saved.');
        redirect('account/addresses');
    }

    public function deleteAddress(string $id): void
    {
        csrf_verify();
        $this->account->deleteAddress($this->userId, $this->whole($id));

        flash('success', 'Address deleted.');
        redirect('account/addresses');
    }

    public function defaultAddress(string $id): void
    {
        csrf_verify();
        $this->account->setDefault($this->userId, $this->whole($id));

        flash('success', 'Default address updated.');
        redirect('account/addresses');
    }

    // ----- Madadgar -----

    // Order ownership: sirf apna order
    private function mine(string $number): array
    {
        $order = preg_match('/^[A-Z0-9-]{6,40}$/', $number) ? $this->orderModel->findForUser($number, $this->userId) : null;

        if (!$order) {
            http_response_code(404);
            exit('404 - Page not found');
        }

        return $order;
    }

    private function page(string $section, string $title, array $data, int $status = 200): void
    {
        http_response_code($status);
        $this->view('account', $data + ['section' => $section, 'title' => $title]);
    }

    private function clean($value, int $max): string
    {
        return is_string($value) ? mb_substr(trim($value), 0, $max) : '';
    }

    // Password jaisa text: bina chhede
    private function raw(string $key): string
    {
        $value = $_POST[$key] ?? '';

        return is_string($value) ? $value : '';
    }

    private function whole($value): int
    {
        return (is_string($value) && ctype_digit($value) && strlen($value) <= 9) ? (int) $value : 0;
    }
}