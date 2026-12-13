<?php

class CheckoutController extends Controller
{
    private Order $orders;

    public function __construct()
    {
        if (empty($_SESSION['user_id'])) {
            flash('error', 'Please login to continue to checkout.');
            redirect('login');
        }

        $this->orders = new Order();
    }

    public function index(): void
    {
        $cart = $this->cartOrLeave();
        $user = (new Customer())->find((int) $_SESSION['user_id']) ?: [];

        $this->showForm($cart, [
            'name'  => (string) ($user['name'] ?? ''),
            'email' => (string) ($user['email'] ?? ''),
            'phone' => (string) ($user['phone'] ?? ''),
        ], []);
    }

    // Shehar likhte hi delivery aur total ka live jawab (JavaScript yahan se maangti hai)
    public function delivery(): void
    {
        $cart = (new Cart())->details();
        $city = $this->clean($_GET['city'] ?? '', 100);
        $d    = $this->orders->deliveryFor($city, $cart['subtotal']);

        if (!$d['available']) {
            $note = 'Sorry, we do not deliver to this city yet.';
        } elseif ($cart['subtotal'] < $d['min_order']) {
            $note = 'The minimum order for this city is ' . money($d['min_order']) . '.';
        } else {
            $note = 'Estimated delivery: ' . $d['days'] . '.';
            if ($d['free_from'] !== null && $cart['subtotal'] < $d['free_from']) {
                $note .= ' Add ' . money($d['free_from'] - $cart['subtotal']) . ' more for free delivery.';
            }
        }

        $this->json([
            'delivery' => !$d['available'] ? 'Not available' : ($d['charge'] > 0 ? money($d['charge']) : 'Free'),
            'total'    => money($cart['subtotal'] + $d['charge']),
            'note'     => $note,
        ]);
    }

    public function place(): void
    {
        csrf_verify();

        // Dobara click ya refresh par doosra order nahi banta
        $sent     = $_POST['checkout_token'] ?? '';
        $expected = $_SESSION['checkout_token'] ?? '';

        if (!is_string($sent) || $expected === '' || !hash_equals($expected, $sent)) {
            if (!empty($_SESSION['last_order'])) {
                redirect('order/placed/' . $_SESSION['last_order']);
            }
            flash('error', 'This checkout page has expired. Please try again.');
            redirect('cart');
        }

        $cart = $this->cartOrLeave();

        $old = [
            'name'              => $this->clean($_POST['name'] ?? '', 100),
            'email'             => strtolower($this->clean($_POST['email'] ?? '', 150)),
            'phone'             => $this->clean($_POST['phone'] ?? '', 20),
            'city'              => $this->clean($_POST['city'] ?? '', 100),
            'address'           => $this->clean($_POST['address'] ?? '', 255),
            'postal_code'       => $this->clean($_POST['postal_code'] ?? '', 20),
            'notes'             => $this->clean($_POST['notes'] ?? '', 1000),
            'payment_method_id' => $this->clean($_POST['payment_method_id'] ?? '', 6),
        ];
        $errors = [];

        if (mb_strlen($old['name']) < 2) {
            $errors['name'] = 'Please enter your full name.';
        }
        if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Please enter a valid email address.';
        }
        if (!preg_match('/^[0-9+\-\s()]{7,20}$/', $old['phone'])) {
            $errors['phone'] = 'Please enter a valid phone number.';
        }
        if (!preg_match('/^[\p{L}\s.\'-]{2,100}$/u', $old['city'])) {
            $errors['city'] = 'Please enter your city.';
        }
        if (mb_strlen($old['address']) < 5) {
            $errors['address'] = 'Please enter your full delivery address.';
        }
        if ($old['postal_code'] !== '' && !preg_match('/^[A-Za-z0-9\s-]{3,20}$/', $old['postal_code'])) {
            $errors['postal_code'] = 'Please enter a valid postal code.';
        }

        $method = ctype_digit($old['payment_method_id']) ? $this->orders->paymentMethodName((int) $old['payment_method_id']) : null;
        if ($method === null) {
            $errors['payment_method_id'] = 'Please choose a payment method.';
        }

        if ($errors) {
            $this->showForm($cart, $old, $errors, 422);
            return;
        }

        [$number, $problem] = $this->orders->place((int) $_SESSION['user_id'], $old + ['payment_method' => $method], $_SESSION['cart'] ?? []);

        if ($number === null) {
            flash('error', $problem);
            redirect('cart');
        }

        unset($_SESSION['checkout_token']);
        $_SESSION['cart']       = [];
        $_SESSION['cart_count'] = 0;
        $_SESSION['last_order'] = $number;

        redirect('order/placed/' . $number);
    }

    public function placed(string $number): void
    {
        $order = preg_match('/^[A-Z0-9-]{6,40}$/', $number) ? $this->orders->findForUser($number, (int) $_SESSION['user_id']) : null;

        if (!$order) {
            http_response_code(404);
            exit('404 - Page not found');
        }

        $this->view('order_placed', [
            'title' => 'Order Placed',
            'order' => $order,
            'items' => $this->orders->items((int) $order['id']),
        ]);
    }

    private function cartOrLeave(): array
    {
        $cart = (new Cart())->details();

        if (empty($cart['items'])) {
            flash('error', 'Your cart is empty.');
            redirect('cart');
        }

        return $cart;
    }

    private function showForm(array $cart, array $old, array $errors, int $status = 200): void
    {
        http_response_code($status);
        $_SESSION['checkout_token'] = bin2hex(random_bytes(16));

        $this->view('checkout', [
            'title'    => 'Checkout',
            'cart'     => $cart,
            'old'      => $old,
            'errors'   => $errors,
            'cities'   => $this->orders->cities(),
            'methods'  => $this->orders->paymentMethods(),
            'delivery' => $this->orders->deliveryFor($old['city'] ?? '', $cart['subtotal']),
            'token'    => $_SESSION['checkout_token'],
        ]);
    }

    
    private function clean($value, int $max): string
    {
        return is_string($value) ? mb_substr(trim($value), 0, $max) : '';
    }
}