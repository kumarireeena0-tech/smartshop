<?php
$val     = fn(string $k) => $old[$k] ?? '';
$invalid = fn(string $k) => isset($errors[$k]) ? ' is-invalid' : '';
$err     = fn(string $k) => isset($errors[$k]) ? '<div class="invalid-feedback d-block">' . e($errors[$k]) . '</div>' : '';
$status  = $order['payment_status'];
?>
<section class="container page-head">
    <nav class="breadcrumb-lite mb-2"><a href="<?= url('/') ?>">Home</a> / Payment</nav>
    <h1 class="h2 mb-0">Payment for order <?= e($order['order_number']) ?></h1>
</section>

<section class="container pb-5">
    <div class="row g-4">

        <div class="col-lg-6">
            <div class="summary-card mb-3">
                <div class="summary-row"><span>Total to pay</span><strong><?= e(money($order['total_amount'])) ?></strong></div>
                <div class="summary-row"><span>Payment status</span><?= Sales::badge($status) ?></div>
                <div class="summary-row mb-0"><span>Order status</span><?= Sales::badge($order['order_status']) ?></div>
            </div>

            <div class="summary-card">
                <h2 class="h5 mb-3">Pay to one of these accounts</h2>
                <?php if (empty($methods)): ?>
                    <p class="text-muted mb-0">No payment methods are available right now.</p>
                <?php endif; ?>
                <?php foreach ($methods as $m): ?>
                    <div class="border p-3 mb-2">
                        <div class="fw-semibold"><?= e($m['name']) ?></div>
                        <div class="small">Account holder: <?= e($m['account_holder']) ?></div>
                        <div class="small">Account number: <?= e($m['account_number']) ?></div>
                        <?php if (!empty($m['iban'])): ?><div class="small">IBAN: <?= e($m['iban']) ?></div><?php endif; ?>
                        <?php if (!empty($m['instructions'])): ?>
                            <div class="small text-muted mt-1"><?= nl2br(e($m['instructions'])) ?></div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="col-lg-6">
            <?php if ($canPay): ?>
                <div class="summary-card mb-3">
                    <h2 class="h5 mb-1">Submit your payment details</h2>
                    <p class="small text-muted">After paying, enter the details below and upload your receipt.</p>

                    <form method="post" action="<?= e(url('/order/' . $order['order_number'] . '/payment')) ?>"
                          enctype="multipart/form-data" novalidate>
                        <?= csrf_field() ?>

                        <div class="mb-3">
                            <span class="form-label d-block">Payment method used</span>
                            <?php foreach ($methods as $m): ?>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="payment_method_id"
                                           id="pm_<?= (int) $m['id'] ?>" value="<?= (int) $m['id'] ?>"
                                           <?= (int) $val('payment_method_id') === (int) $m['id'] ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="pm_<?= (int) $m['id'] ?>"><?= e($m['name']) ?></label>
                                </div>
                            <?php endforeach; ?>
                            <?= $err('payment_method_id') ?>
                        </div>

                        <div class="mb-3">
                            <label for="transaction_id" class="form-label">Transaction ID</label>
                            <input type="text" id="transaction_id" name="transaction_id" maxlength="100" required
                                   class="form-control rounded-0<?= $invalid('transaction_id') ?>" value="<?= e($val('transaction_id')) ?>">
                            <?= $err('transaction_id') ?>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-sm-6">
                                <label for="amount" class="form-label">Amount paid</label>
                                <input type="number" id="amount" name="amount" min="0.01" step="0.01" required
                                       class="form-control rounded-0<?= $invalid('amount') ?>" value="<?= e($val('amount')) ?>">
                                <?= $err('amount') ?>
                            </div>
                            <div class="col-sm-6">
                                <label for="payment_date" class="form-label">Payment date</label>
                                <input type="date" id="payment_date" name="payment_date" max="<?= e(date('Y-m-d')) ?>" required
                                       class="form-control rounded-0<?= $invalid('payment_date') ?>" value="<?= e($val('payment_date')) ?>">
                                <?= $err('payment_date') ?>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="receipt" class="form-label">Receipt (JPG, PNG, WEBP or PDF, up to 2 MB)</label>
                            <input type="file" id="receipt" name="receipt" accept="image/jpeg,image/png,image/webp,application/pdf"
                                   class="form-control rounded-0<?= $invalid('receipt') ?>">
                            <?= $err('receipt') ?>
                        </div>

                        <button type="submit" class="btn btn-accent w-100">Submit payment</button>
                    </form>
                </div>
            <?php else: ?>
                <div class="summary-card mb-3">
                    <?php if ($order['order_status'] === 'cancelled'): ?>
                        <p class="mb-0">This order has been cancelled.</p>
                    <?php elseif ($status === 'verified'): ?>
                        <p class="mb-0 text-success"><i class="bi bi-check-circle me-1"></i>Your payment has been verified. Thank you!</p>
                    <?php elseif ($status === 'refunded'): ?>
                        <p class="mb-0">This payment has been refunded.</p>
                    <?php else: ?>
                        <p class="mb-0">Your payment details are being reviewed. We will update the status here.</p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($payments)): ?>
                <div class="summary-card">
                    <h2 class="h6 mb-3">Your submissions</h2>
                    <?php foreach ($payments as $p): ?>
                        <div class="border-bottom pb-2 mb-2">
                            <div class="d-flex justify-content-between">
                                <span class="small"><?= e($p['method_name']) ?> &middot; <?= e($p['transaction_id']) ?></span>
                                <?= Sales::badge($p['status']) ?>
                            </div>
                            <div class="small text-muted"><?= e(money($p['amount'])) ?> &middot; <?= e(date('d M Y', strtotime($p['payment_date']))) ?></div>
                            <?php if ($p['status'] === 'rejected' && !empty($p['rejection_reason'])): ?>
                                <div class="small text-danger">Reason: <?= e($p['rejection_reason']) ?></div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

    </div>
</section>