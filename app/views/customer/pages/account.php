<?php
$old     = $old ?? [];
$errors  = $errors ?? [];
$val     = fn(string $k, $d = '') => $old[$k] ?? $d;
$invalid = fn(string $k) => isset($errors[$k]) ? ' is-invalid' : '';
$err     = fn(string $k) => isset($errors[$k]) ? '<div class="invalid-feedback d-block">' . e($errors[$k]) . '</div>' : '';
$label   = fn(string $s) => ucwords(str_replace('_', ' ', $s));
$current = $section === 'order' ? 'orders' : $section;
$menu    = [
    'orders'     => ['bi-bag-check', 'My Orders', '/account/orders'],
    'profile'    => ['bi-person', 'Profile and Password', '/account/profile'],
    'addresses'  => ['bi-geo-alt', 'Addresses', '/account/addresses'],
    'complaints' => ['bi-exclamation-circle', 'Complaints', '/complaints'],
];
?>
<section class="container page-head">
    <nav class="breadcrumb-lite mb-2"><a href="<?= url('/') ?>">Home</a> / <a href="<?= url('/account/orders') ?>">My Account</a></nav>
    <h1 class="h2 mb-0"><?= e($title) ?></h1>
</section>

<section class="container pb-5">
    <div class="row g-4">

        <aside class="col-lg-3">
            <div class="list-group rounded-0">
                <?php foreach ($menu as $key => [$icon, $text, $path]): ?>
                    <a href="<?= url($path) ?>" class="list-group-item list-group-item-action rounded-0"
                       <?= $current === $key ? 'style="background:var(--accent);border-color:var(--accent);color:#fff"' : '' ?>>
                        <i class="bi <?= $icon ?> me-2"></i><?= e($text) ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </aside>

        <div class="col-lg-9">

<?php if ($section === 'orders'): ?>

    <?php if (empty($rows)): ?>
        <div class="empty-state">
            <i class="bi bi-bag"></i>
            <h2 class="h5 mt-2">No orders yet</h2>
            <p class="text-muted mb-3">When you place an order, it will appear here.</p>
            <a href="<?= url('/products') ?>" class="btn btn-accent">Start shopping</a>
        </div>
    <?php else: ?>
        <div class="table-responsive bg-white border">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr><th>Order</th><th>Date</th><th class="text-end">Total</th><th>Payment</th><th>Status</th><th></th></tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <td class="fw-semibold"><?= e($r['order_number']) ?></td>
                            <td class="small text-nowrap"><?= e(date('d M Y', strtotime($r['created_at']))) ?></td>
                            <td class="text-end text-nowrap"><?= e(money($r['total_amount'])) ?></td>
                            <td><?= Sales::badge($r['payment_status']) ?></td>
                            <td><?= Sales::badge($r['order_status']) ?></td>
                            <td class="text-end">
                                <a href="<?= e(url('/account/orders/' . $r['order_number'])) ?>" class="btn btn-sm btn-outline-dark rounded-0">View</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

<?php elseif ($section === 'order'): ?>

    <?php
    $flow   = ['pending', 'confirmed', 'processing', 'shipped', 'out_for_delivery', 'delivered'];
    $idx    = array_search($order['order_status'], $flow, true);
    $pct    = $idx === false ? 0 : (int) round($idx / (count($flow) - 1) * 100);
    $canPay = $order['order_status'] !== 'cancelled' && in_array($order['payment_status'], ['pending', 'rejected'], true);
    ?>

    <div class="summary-card mb-3">
        <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
            <div>
                <div class="fw-semibold"><?= e($order['order_number']) ?></div>
                <div class="small text-muted">Placed <?= e(date('d M Y, H:i', strtotime($order['created_at']))) ?></div>
            </div>
            <div class="d-flex align-items-center gap-2">
                <?= Sales::badge($order['order_status']) ?> <?= Sales::badge($order['payment_status']) ?>
            </div>
        </div>

        <?php if ($idx !== false): ?>
            <div class="progress mb-2" style="height:8px" role="progressbar" aria-valuenow="<?= $pct ?>" aria-valuemin="0" aria-valuemax="100">
                <div class="progress-bar" style="width: <?= $pct ?>%; background: var(--accent)"></div>
            </div>
            <div class="d-flex flex-wrap justify-content-between gap-1 small text-muted">
                <?php foreach ($flow as $i => $step): ?>
                    <span class="<?= $idx >= $i ? 'fw-semibold text-dark' : '' ?>"><?= e($label($step)) ?></span>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="small mb-0">This order is <strong><?= e($label($order['order_status'])) ?></strong>.</p>
        <?php endif; ?>
    </div>

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="table-responsive bg-white border mb-3">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr><th>Product</th><th class="text-center">Qty</th><th class="text-end">Price</th><th class="text-end">Total</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $it): ?>
                            <?php $img = !empty($it['product_image']) ? url('uploads/products/' . $it['product_image']) : asset('customer/images/placeholder.svg'); ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-3">
                                        <img src="<?= e($img) ?>" alt="" class="cart-thumb">
                                        <div>
                                            <div class="fw-semibold"><?= e($it['product_name']) ?></div>
                                            <div class="small text-muted">SKU: <?= e($it['product_sku']) ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td class="text-center"><?= (int) $it['quantity'] ?></td>
                                <td class="text-end text-nowrap"><?= e(money($it['unit_price'])) ?></td>
                                <td class="text-end text-nowrap"><?= e(money($it['line_total'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="summary-card mb-3">
                <h2 class="h6">Delivery address</h2>
                <p class="mb-0">
                    <?= e($order['customer_name']) ?><br>
                    <?= e($order['shipping_address']) ?>, <?= e($order['city']) ?>
                    <?= $order['postal_code'] ? e($order['postal_code']) : '' ?><br>
                    <?= e($order['customer_phone']) ?>
                </p>
            </div>

            <?php if ($order['order_status'] === 'delivered'): ?>
                <div class="summary-card">
                    <h2 class="h6 mb-3">Review your items</h2>
                    <?php foreach ($items as $it): ?>
                        <?php $pid = (int) ($it['product_id'] ?? 0); ?>
                        <?php if ($pid < 1) { continue; } ?>
                        <div class="border-bottom pb-3 mb-3">
                            <div class="fw-semibold mb-2"><?= e($it['product_name']) ?></div>

                            <?php if (isset($reviewed[$pid])): ?>
                                <span class="small text-muted">Your review:</span>
                                <?php $rv = ['pending' => 'warning', 'approved' => 'success', 'rejected' => 'danger'][$reviewed[$pid]] ?? 'secondary'; ?>
                                <span class="badge text-bg-<?= $rv ?>"><?= e($label((string) $reviewed[$pid])) ?></span>
                            <?php else: ?>
                                <form method="post" action="<?= e(url('/account/orders/' . $order['order_number'] . '/review')) ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="product_id" value="<?= $pid ?>">
                                    <div class="row g-2">
                                        <div class="col-sm-3">
                                            <select name="rating" class="form-select form-select-sm rounded-0" aria-label="Rating" required>
                                                <option value="">Rating</option>
                                                <?php for ($s = 5; $s >= 1; $s--): ?>
                                                    <option value="<?= $s ?>"><?= $s ?> star<?= $s > 1 ? 's' : '' ?></option>
                                                <?php endfor; ?>
                                            </select>
                                        </div>
                                        <div class="col-sm-9">
                                            <input type="text" name="title" maxlength="150" required placeholder="Review title"
                                                   class="form-control form-control-sm rounded-0" aria-label="Review title">
                                        </div>
                                        <div class="col-12">
                                            <textarea name="comment" rows="2" maxlength="2000" required placeholder="Write your review"
                                                      class="form-control form-control-sm rounded-0" aria-label="Review"></textarea>
                                        </div>
                                        <div class="col-12">
                                            <button type="submit" class="btn btn-sm btn-dark rounded-0">Submit review</button>
                                        </div>
                                    </div>
                                </form>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="col-lg-4">
            <div class="summary-card mb-3">
                <h2 class="h6 mb-3">Summary</h2>
                <div class="summary-row"><span>Subtotal</span><span><?= e(money($order['subtotal'])) ?></span></div>
                <?php if ((float) $order['discount_amount'] > 0): ?>
                    <div class="summary-row"><span>Discount</span><span>- <?= e(money($order['discount_amount'])) ?></span></div>
                <?php endif; ?>
                <div class="summary-row">
                    <span>Delivery</span>
                    <span><?= (float) $order['delivery_charge'] > 0 ? e(money($order['delivery_charge'])) : 'Free' ?></span>
                </div>
                <div class="summary-row summary-total"><span>Total</span><span><?= e(money($order['total_amount'])) ?></span></div>
                <div class="small text-muted mb-2">Payment method: <?= e($order['payment_method'] ?? '-') ?></div>
                <?php if ($canPay): ?>
                    <a href="<?= e(url('/order/' . $order['order_number'] . '/payment')) ?>" class="btn btn-accent w-100">Submit payment details</a>
                <?php elseif (in_array($order['payment_status'], ['submitted', 'under_verification', 'verified', 'refunded'], true)): ?>
                    <a href="<?= e(url('/order/' . $order['order_number'] . '/payment')) ?>" class="btn btn-outline-dark rounded-0 w-100">View payment</a>
                <?php endif; ?>
            </div>

            <?php if ($canCancel): ?>
                <div class="summary-card mb-3">
                    <h2 class="h6">Cancel this order</h2>
                    <p class="small text-muted">You can cancel while the order is still pending.</p>
                    <form method="post" action="<?= e(url('/account/orders/' . $order['order_number'] . '/cancel')) ?>"
                          onsubmit="return confirm('Cancel this order?');">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-outline-danger rounded-0 w-100">Cancel order</button>
                    </form>
                </div>
            <?php endif; ?>

            <?php if ($canReturn): ?>
                <div class="summary-card mb-3">
                    <h2 class="h6">Request a return</h2>
                    <p class="small text-muted">Returns can be requested within 7 days of delivery.</p>
                    <form method="post" action="<?= e(url('/account/orders/' . $order['order_number'] . '/return')) ?>">
                        <?= csrf_field() ?>
                        <textarea name="reason" rows="3" maxlength="500" required placeholder="Why do you want to return?"
                                  class="form-control rounded-0 mb-2" aria-label="Return reason"></textarea>
                        <button type="submit" class="btn btn-outline-dark rounded-0 w-100">Request return</button>
                    </form>
                </div>
            <?php endif; ?>

            <div class="summary-card">
                <h2 class="h6 mb-3">Order progress</h2>
                <?php foreach ($timeline as $t): ?>
                    <div class="d-flex justify-content-between small border-bottom py-2">
                        <?= Sales::badge($t['new_status']) ?>
                        <span class="text-muted"><?= e(date('d M Y, H:i', strtotime($t['created_at']))) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

<?php elseif ($section === 'profile'): ?>

    <div class="summary-card mb-3">
        <h2 class="h5 mb-3">Profile</h2>
        <form method="post" action="<?= url('/account/profile') ?>" novalidate>
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="name" class="form-label">Full name</label>
                    <input type="text" id="name" name="name" maxlength="100" required
                           class="form-control rounded-0<?= $invalid('name') ?>" value="<?= e($val('name', $user['name'] ?? '')) ?>">
                    <?= $err('name') ?>
                </div>
                <div class="col-md-6">
                    <label for="phone" class="form-label">Phone</label>
                    <input type="tel" id="phone" name="phone" maxlength="20"
                           class="form-control rounded-0<?= $invalid('phone') ?>" value="<?= e($val('phone', $user['phone'] ?? '')) ?>">
                    <?= $err('phone') ?>
                </div>
                <div class="col-12">
                    <label class="form-label">Email</label>
                    <input type="email" class="form-control rounded-0" value="<?= e($user['email'] ?? '') ?>" disabled>
                    <div class="form-text">Your email is your login and cannot be changed here.</div>
                </div>
            </div>
            <button type="submit" class="btn btn-accent mt-3">Save changes</button>
        </form>
    </div>

    <div class="summary-card">
        <h2 class="h5 mb-3">Change password</h2>
        <form method="post" action="<?= url('/account/password') ?>" novalidate>
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-12">
                    <label for="current_password" class="form-label">Current password</label>
                    <input type="password" id="current_password" name="current_password" maxlength="128" required
                           autocomplete="current-password" class="form-control rounded-0<?= $invalid('current_password') ?>">
                    <?= $err('current_password') ?>
                </div>
                <div class="col-md-6">
                    <label for="new_password" class="form-label">New password</label>
                    <input type="password" id="new_password" name="new_password" maxlength="128" required
                           autocomplete="new-password" class="form-control rounded-0<?= $invalid('new_password') ?>">
                    <?= $err('new_password') ?>
                    <div class="form-text">At least 8 characters, with letters and numbers.</div>
                </div>
                <div class="col-md-6">
                    <label for="confirm_password" class="form-label">Confirm new password</label>
                    <input type="password" id="confirm_password" name="confirm_password" maxlength="128" required
                           autocomplete="new-password" class="form-control rounded-0<?= $invalid('confirm_password') ?>">
                    <?= $err('confirm_password') ?>
                </div>
            </div>
            <button type="submit" class="btn btn-accent mt-3">Change password</button>
        </form>
    </div>

<?php else: ?>

    <div class="row g-3 mb-3">
        <?php if (empty($rows)): ?>
            <div class="col-12"><div class="empty-state py-4"><p class="text-muted mb-0">You have no saved addresses yet.</p></div></div>
        <?php endif; ?>
        <?php foreach ($rows as $a): ?>
            <div class="col-md-6">
                <div class="summary-card h-100">
                    <div class="d-flex justify-content-between mb-1">
                        <span class="fw-semibold"><?= e($a['full_name']) ?></span>
                        <?php if ((int) $a['is_default'] === 1): ?><span class="badge text-bg-success">Default</span><?php endif; ?>
                    </div>
                    <div class="small">
                        <?= e($a['address_line']) ?>, <?= e($a['city']) ?> <?= $a['postal_code'] ? e($a['postal_code']) : '' ?><br>
                        <?= e($a['phone']) ?>
                    </div>
                    <div class="d-flex gap-2 mt-3">
                        <?php if ((int) $a['is_default'] !== 1): ?>
                            <form method="post" action="<?= url('/account/addresses/' . (int) $a['id'] . '/default') ?>">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-sm btn-outline-dark rounded-0">Make default</button>
                            </form>
                        <?php endif; ?>
                        <form method="post" action="<?= url('/account/addresses/' . (int) $a['id'] . '/delete') ?>"
                              onsubmit="return confirm('Delete this address?');">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-0">Delete</button>
                        </form>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="summary-card">
        <h2 class="h5 mb-3">Add a new address</h2>
        <form method="post" action="<?= url('/account/addresses') ?>" novalidate>
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="full_name" class="form-label">Full name</label>
                    <input type="text" id="full_name" name="full_name" maxlength="100" required
                           class="form-control rounded-0<?= $invalid('full_name') ?>" value="<?= e($val('full_name')) ?>">
                    <?= $err('full_name') ?>
                </div>
                <div class="col-md-6">
                    <label for="phone" class="form-label">Phone</label>
                    <input type="tel" id="phone" name="phone" maxlength="20" required
                           class="form-control rounded-0<?= $invalid('phone') ?>" value="<?= e($val('phone')) ?>">
                    <?= $err('phone') ?>
                </div>
                <div class="col-12">
                    <label for="address_line" class="form-label">Address</label>
                    <input type="text" id="address_line" name="address_line" maxlength="255" required
                           class="form-control rounded-0<?= $invalid('address_line') ?>" value="<?= e($val('address_line')) ?>">
                    <?= $err('address_line') ?>
                </div>
                <div class="col-md-6">
                    <label for="city" class="form-label">City</label>
                    <input type="text" id="city" name="city" maxlength="100" required
                           class="form-control rounded-0<?= $invalid('city') ?>" value="<?= e($val('city')) ?>">
                    <?= $err('city') ?>
                </div>
                <div class="col-md-6">
                    <label for="postal_code" class="form-label">Postal code (optional)</label>
                    <input type="text" id="postal_code" name="postal_code" maxlength="20"
                           class="form-control rounded-0<?= $invalid('postal_code') ?>" value="<?= e($val('postal_code')) ?>">
                    <?= $err('postal_code') ?>
                </div>
                <div class="col-12">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="is_default" name="is_default" value="1">
                        <label class="form-check-label" for="is_default">Make this my default address</label>
                    </div>
                </div>
            </div>
            <button type="submit" class="btn btn-accent mt-3">Save address</button>
        </form>
    </div>

<?php endif; ?>

        </div>
    </div>
</section>