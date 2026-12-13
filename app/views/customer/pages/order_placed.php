<section class="container page-head">
    <nav class="breadcrumb-lite mb-2"><a href="<?= url('/') ?>">Home</a> / Order placed</nav>
</section>

<section class="container pb-5">
    <div class="summary-card text-center mb-4">
        <div class="feature-item mb-2"><i class="bi bi-check-circle"></i></div>
        <h1 class="h3">Thank you, <?= e($order['customer_name']) ?>!</h1>
        <p class="mb-1">Your order has been placed.</p>
        <p class="mb-0">Order number: <strong><?= e($order['order_number']) ?></strong></p>
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="table-responsive bg-white border">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Product</th>
                            <th class="text-center">Qty</th>
                            <th class="text-end">Price</th>
                            <th class="text-end">Total</th>
                        </tr>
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

            <div class="summary-card mt-3">
                <h2 class="h6">Delivery address</h2>
                <p class="mb-0">
                    <?= e($order['customer_name']) ?><br>
                    <?= e($order['shipping_address']) ?>, <?= e($order['city']) ?>
                    <?= $order['postal_code'] ? e($order['postal_code']) : '' ?><br>
                    <?= e($order['customer_phone']) ?>
                </p>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="summary-card">
                <h2 class="h5 mb-3">Order Summary</h2>
                <div class="summary-row"><span>Subtotal</span><span><?= e(money($order['subtotal'])) ?></span></div>
                <?php if ((float) $order['discount_amount'] > 0): ?>
                    <div class="summary-row"><span>Discount</span><span>- <?= e(money($order['discount_amount'])) ?></span></div>
                <?php endif; ?>
                <div class="summary-row">
                    <span>Delivery</span>
                    <span><?= (float) $order['delivery_charge'] > 0 ? e(money($order['delivery_charge'])) : 'Free' ?></span>
                </div>
                <div class="summary-row summary-total"><span>Total</span><span><?= e(money($order['total_amount'])) ?></span></div>

                <div class="small text-muted mb-1">Payment method: <?= e($order['payment_method']) ?></div>
                <div class="small text-muted mb-3">
                    Payment status: <span class="badge text-bg-warning">Pending</span>
                    Order status: <span class="badge text-bg-info">Pending</span>
                </div>

                <a href="<?= e(url('/order/' . $order['order_number'] . '/payment')) ?>" class="btn btn-accent w-100">Submit payment details</a>
            </div>
        </div>
    </div>
</section>