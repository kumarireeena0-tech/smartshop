<?php
$val     = fn(string $key) => $old[$key] ?? '';
$invalid = fn(string $key) => isset($errors[$key]) ? ' is-invalid' : '';
$err     = fn(string $key) => isset($errors[$key]) ? '<div class="invalid-feedback d-block">' . e($errors[$key]) . '</div>' : '';
$chosen  = (int) ($old['payment_method_id'] ?? 0);

$deliveryText = !$delivery['available'] ? 'Not available' : ($delivery['charge'] > 0 ? money($delivery['charge']) : 'Free');
$total        = $cart['subtotal'] + $delivery['charge'];
?>
<section class="container page-head">
    <nav class="breadcrumb-lite mb-2"><a href="<?= url('/') ?>">Home</a> / <a href="<?= url('/cart') ?>">Cart</a> / Checkout</nav>
    <h1 class="h2 mb-0">Checkout</h1>
</section>

<section class="container pb-4">
    <form method="post" action="<?= url('/checkout') ?>" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="checkout_token" value="<?= e($token) ?>">

        <div class="row g-4">

            <div class="col-lg-7">
                <div class="summary-card mb-3">
                    <h2 class="h5 mb-3">Contact and delivery details</h2>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="name" class="form-label">Full name</label>
                            <input type="text" id="name" name="name" maxlength="100" required autocomplete="name"
                                   class="form-control rounded-0<?= $invalid('name') ?>" value="<?= e($val('name')) ?>">
                            <?= $err('name') ?>
                        </div>
                        <div class="col-md-6">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" id="email" name="email" maxlength="150" required autocomplete="email"
                                   class="form-control rounded-0<?= $invalid('email') ?>" value="<?= e($val('email')) ?>">
                            <?= $err('email') ?>
                        </div>
                        <div class="col-md-6">
                            <label for="phone" class="form-label">Phone number</label>
                            <input type="tel" id="phone" name="phone" maxlength="20" required autocomplete="tel"
                                   class="form-control rounded-0<?= $invalid('phone') ?>" value="<?= e($val('phone')) ?>">
                            <?= $err('phone') ?>
                        </div>
                        <div class="col-md-6">
                            <label for="city" class="form-label">City</label>
                            <input type="text" id="city" name="city" maxlength="100" required list="cityList" autocomplete="address-level2"
                                   data-delivery-url="<?= e(url('/checkout/delivery')) ?>"
                                   class="form-control rounded-0<?= $invalid('city') ?>" value="<?= e($val('city')) ?>">
                            <datalist id="cityList">
                                <?php foreach ($cities as $city): ?>
                                    <option value="<?= e($city) ?>">
                                <?php endforeach; ?>
                            </datalist>
                            <?= $err('city') ?>
                        </div>
                        <div class="col-12">
                            <label for="address" class="form-label">Delivery address</label>
                            <input type="text" id="address" name="address" maxlength="255" required autocomplete="street-address"
                                   class="form-control rounded-0<?= $invalid('address') ?>" value="<?= e($val('address')) ?>">
                            <?= $err('address') ?>
                        </div>
                        <div class="col-md-6">
                            <label for="postal_code" class="form-label">Postal code (optional)</label>
                            <input type="text" id="postal_code" name="postal_code" maxlength="20" autocomplete="postal-code"
                                   class="form-control rounded-0<?= $invalid('postal_code') ?>" value="<?= e($val('postal_code')) ?>">
                            <?= $err('postal_code') ?>
                        </div>
                        <div class="col-12">
                            <label for="notes" class="form-label">Order notes (optional)</label>
                            <textarea id="notes" name="notes" rows="2" maxlength="1000"
                                      class="form-control rounded-0"><?= e($val('notes')) ?></textarea>
                        </div>
                    </div>
                </div>

                <div class="summary-card">
                    <h2 class="h5 mb-1">Payment method</h2>
                    <p class="small text-muted">Pay using one of these options. You will see the account details after placing your order.</p>

                    <?php if (empty($methods)): ?>
                        <div class="alert alert-warning small mb-0">No payment methods are available right now. Please try again later.</div>
                    <?php else: ?>
                        <?php foreach ($methods as $m): ?>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="radio" name="payment_method_id"
                                       id="pm_<?= (int) $m['id'] ?>" value="<?= (int) $m['id'] ?>"
                                       <?= $chosen === (int) $m['id'] ? 'checked' : '' ?>>
                                <label class="form-check-label" for="pm_<?= (int) $m['id'] ?>"><?= e($m['name']) ?></label>
                            </div>
                        <?php endforeach; ?>
                        <?= $err('payment_method_id') ?>
                    <?php endif; ?>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="summary-card">
                    <h2 class="h5 mb-3">Order Summary</h2>

                    <?php foreach ($cart['items'] as $it): ?>
                        <div class="summary-row small">
                            <span><?= e($it['name']) ?> &times; <?= (int) $it['qty'] ?></span>
                            <span><?= e(money($it['line_total'])) ?></span>
                        </div>
                    <?php endforeach; ?>

                    <hr>
                    <div class="summary-row">
                        <span>Subtotal</span>
                        <span><?= e(money($cart['subtotal'])) ?></span>
                    </div>
                    <div class="summary-row">
                        <span>Delivery</span>
                        <span id="deliveryText"><?= e($deliveryText) ?></span>
                    </div>
                    <div class="small text-muted mb-2" id="deliveryNote">
                        <?= $delivery['available'] ? 'Estimated delivery: ' . e($delivery['days']) . '.' : 'Sorry, we do not deliver to this city yet.' ?>
                    </div>
                    <div class="summary-row summary-total">
                        <span>Total payable</span>
                        <span id="totalText"><?= e(money($total)) ?></span>
                    </div>

                    <button type="submit" class="btn btn-accent w-100 mt-3" <?= empty($methods) ? 'disabled' : '' ?>>Place Order</button>
                    <a href="<?= url('/cart') ?>" class="btn btn-link w-100 mt-1">&larr; Back to cart</a>
                </div>
            </div>

        </div>
    </form>
</section>

<script src="<?= asset('customer/js/main.js') ?>"></script>