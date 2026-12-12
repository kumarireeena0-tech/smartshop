<?php

class CartController extends Controller
{
    private Cart $cart;

    public function __construct()
    {
        $this->cart = new Cart();
    }

    public function index(): void
    {
        $this->view('cart', [
            'title' => 'Shopping Cart',
            'cart'  => $this->cart->details(),
        ]);
    }

    public function add(): void
    {
        csrf_verify();

        [$ok, $message] = $this->cart->add($this->number('product_id'), $this->number('quantity'));

        flash($ok ? 'success' : 'error', $message);
        redirect('cart');
    }

    public function update(): void
    {
        csrf_verify();

        [$ok, $message] = $this->cart->setQty($this->number('product_id'), $this->number('quantity'));

        flash($ok ? 'success' : 'error', $message);
        redirect('cart');
    }

    public function remove(): void
    {
        csrf_verify();

        $this->cart->remove($this->number('product_id'));

        flash('success', 'Item removed from cart.');
        redirect('cart');
    }

    // Form se sirf chhota poora number lena, baaki sab 0
    private function number(string $key): int
    {
        $value = $_POST[$key] ?? '';

        return (is_string($value) && ctype_digit($value) && strlen($value) <= 6) ? (int) $value : 0;
    }
}