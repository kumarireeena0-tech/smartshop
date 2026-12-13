<?php foreach (['success' => 'success', 'error' => 'danger'] as $key => $class): ?>
    <?php $message = flash($key); ?>
    <?php if ($message): ?>
        <div class="alert alert-<?= $class ?> alert-dismissible fade show" role="alert">
            <?= e($message) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
<?php endforeach; ?>

<?php if ($order === null): ?>
    <?php
    $label   = fn(string $s) => ucwords(str_replace('_', ' ', $s));
    $pageUrl = fn(int $p) => admin_url('/orders') . '?' . http_build_query(
        array_filter(['q' => $f['q'], 'status' => $f['status'], 'payment' => $f['payment'], 'page' => $p], fn($v) => $v !== '')
    );
    ?>
    <form method="get" action="<?= admin_url('/orders') ?>" class="row g-2 mb-3">
        <div class="col-md-4">
            <input type="search" name="q" value="<?= e($f['q']) ?>" class="form-control rounded-0"
                   placeholder="Order number, name, email or phone" aria-label="Search orders">
        </div>
        <div class="col-md-3">
            <select name="status" class="form-select rounded-0" aria-label="Order status">
                <option value="">All order statuses</option>
                <?php foreach (array_keys(Sales::ORDER_FLOW) as $s): ?>
                    <option value="<?= e($s) ?>" <?= $f['status'] === $s ? 'selected' : '' ?>><?= e($label($s)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <select name="payment" class="form-select rounded-0" aria-label="Payment status">
                <option value="">All payment statuses</option>
                <?php foreach (array_keys(Sales::PAYMENT_FLOW) as $s): ?>
                    <option value="<?= e($s) ?>" <?= $f['payment'] === $s ? 'selected' : '' ?>><?= e($label($s)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-dark rounded-0 flex-grow-1">Filter</button>
            <a href="<?= admin_url('/orders') ?>" class="btn btn-outline-secondary rounded-0">Reset</a>
        </div>
    </form>

    <div class="panel">
        <div class="panel-head">All Orders (<?= (int) $total ?>)</div>
        <?php if (empty($rows)): ?>
            <p class="empty-note">No orders found.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Order</th><th>Customer</th><th>Date</th>
                            <th class="text-end">Total</th><th>Payment</th><th>Status</th><th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $r): ?>
                            <tr>
                                <td class="fw-semibold"><?= e($r['order_number']) ?></td>
                                <td>
                                    <div><?= e($r['customer_name']) ?></div>
                                    <div class="small text-muted"><?= e($r['city']) ?></div>
                                </td>
                                <td class="small text-nowrap"><?= e(date('d M Y', strtotime($r['created_at']))) ?></td>
                                <td class="text-end text-nowrap"><?= e(money($r['total_amount'])) ?></td>
                                <td><?= Sales::badge($r['payment_status']) ?></td>
                                <td><?= Sales::badge($r['order_status']) ?></td>
                                <td class="text-end">
                                    <a href="<?= admin_url('/orders/' . (int) $r['id']) ?>" class="btn btn-sm btn-outline-dark rounded-0">View</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($pages > 1): ?>
                <nav class="p-3" aria-label="Order pages">
                    <ul class="pagination pagination-sm mb-0">
                        <?php for ($i = 1; $i <= $pages; $i++): ?>
                            <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                                <a class="page-link rounded-0" href="<?= e($pageUrl($i)) ?>"><?= $i ?></a>
                            </li>
                        <?php endfor; ?>
                    </ul>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </div>

<?php else: ?>
    <?php
    $next  = Sales::ORDER_FLOW[$order['order_status']] ?? [];
    $label = fn(string $s) => ucwords(str_replace('_', ' ', $s));
    ?>
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h2 class="h4 mb-1">Order <?= e($order['order_number']) ?></h2>
            <div class="small text-muted">Placed <?= e(date('d M Y, H:i', strtotime($order['created_at']))) ?></div>
        </div>
        <div class="d-flex align-items-center gap-2">
            <?= Sales::badge($order['order_status']) ?> <?= Sales::badge($order['payment_status']) ?>
            <a href="<?= admin_url('/orders') ?>" class="btn btn-sm btn-outline-secondary rounded-0">Back to orders</a>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="panel mb-3">
                <div class="panel-head">Items</div>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light">
                            <tr><th>Product</th><th class="text-center">Qty</th><th class="text-end">Price</th><th class="text-end">Total</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $it): ?>
                                <?php $img = !empty($it['product_image']) ? url('uploads/products/' . $it['product_image']) : asset('customer/images/placeholder.svg'); ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <img src="<?= e($img) ?>" alt="" width="44" height="44" class="object-fit-contain border">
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
            </div>

            <div class="panel mb-3">
                <div class="panel-head">Customer and delivery</div>
                <div class="panel-body py-3">
                    <div class="fw-semibold"><?= e($order['customer_name']) ?></div>
                    <div class="small"><?= e($order['customer_email']) ?> &middot; <?= e($order['customer_phone']) ?></div>
                    <div class="mt-2">
                        <?= e($order['shipping_address']) ?>, <?= e($order['city']) ?>
                        <?= $order['postal_code'] ? e($order['postal_code']) : '' ?>
                    </div>
                    <?php if (!empty($order['notes'])): ?>
                        <div class="small text-muted mt-2">Customer note: <?= e($order['notes']) ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="panel">
                <div class="panel-head">Payments for this order</div>
                <div class="panel-body py-3">
                    <?php if (empty($payments)): ?>
                        <p class="text-muted small mb-0">No payment has been submitted yet.</p>
                    <?php endif; ?>
                    <?php foreach ($payments as $p): ?>
                        <div class="d-flex justify-content-between align-items-center border-bottom py-2">
                            <div class="small">
                                <?= e($p['method_name']) ?> &middot; <?= e($p['transaction_id']) ?> &middot; <?= e(money($p['amount'])) ?>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <?= Sales::badge($p['status']) ?>
                                <a href="<?= admin_url('/payments/' . (int) $p['id']) ?>" class="btn btn-sm btn-outline-dark rounded-0">Review</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="panel mb-3">
                <div class="panel-head">Totals</div>
                <div class="panel-body py-3">
                    <div class="summary-row"><span>Subtotal</span><span><?= e(money($order['subtotal'])) ?></span></div>
                    <?php if ((float) $order['discount_amount'] > 0): ?>
                        <div class="summary-row"><span>Discount</span><span>- <?= e(money($order['discount_amount'])) ?></span></div>
                    <?php endif; ?>
                    <div class="summary-row"><span>Delivery</span><span><?= e(money($order['delivery_charge'])) ?></span></div>
                    <div class="summary-row summary-total mb-0"><span>Total</span><span><?= e(money($order['total_amount'])) ?></span></div>
                    <div class="small text-muted mt-2">Payment method: <?= e($order['payment_method'] ?? '-') ?></div>
                </div>
            </div>

            <div class="panel mb-3">
                <div class="panel-head">Update order</div>
                <form method="post" action="<?= admin_url('/orders/' . (int) $order['id'] . '/status') ?>" class="panel-body py-3">
                    <?= csrf_field() ?>
                    <label for="new_status" class="form-label small">New status</label>
                    <select id="new_status" name="new_status" class="form-select rounded-0 mb-2">
                        <option value="">No status change (note only)</option>
                        <?php foreach ($next as $s): ?>
                            <option value="<?= e($s) ?>"><?= e($label($s)) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <label for="note" class="form-label small">Note (optional)</label>
                    <textarea id="note" name="note" rows="3" maxlength="500" class="form-control rounded-0 mb-2"></textarea>
                    <?php if (in_array('cancelled', $next, true)): ?>
                        <div class="form-text mb-2">Cancelling returns the items to stock.</div>
                    <?php endif; ?>
                    <button type="submit" class="btn btn-dark rounded-0 w-100">Save</button>
                </form>
            </div>

            <div class="panel">
                <div class="panel-head">History</div>
                <div class="panel-body py-3">
                    <?php foreach ($history as $h): ?>
                        <div class="border-bottom pb-2 mb-2 small">
                            <div>
                                <?= $h['old_status'] !== null && $h['old_status'] !== $h['new_status'] ? Sales::badge($h['old_status']) . ' &rarr; ' : '' ?>
                                <?= Sales::badge($h['new_status']) ?>
                            </div>
                            <?php if (!empty($h['note'])): ?><div><?= e($h['note']) ?></div><?php endif; ?>
                            <div class="text-muted">
                                <?= e(date('d M Y, H:i', strtotime($h['created_at']))) ?> &middot; <?= e($h['admin_name'] ?? 'Customer or system') ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>