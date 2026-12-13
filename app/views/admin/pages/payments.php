<?php foreach (['success' => 'success', 'error' => 'danger'] as $key => $class): ?>
    <?php $message = flash($key); ?>
    <?php if ($message): ?>
        <div class="alert alert-<?= $class ?> alert-dismissible fade show" role="alert">
            <?= e($message) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
<?php endforeach; ?>

<?php if ($payment === null): ?>
    <?php
    $label   = fn(string $s) => ucwords(str_replace('_', ' ', $s));
    $pageUrl = fn(int $p) => admin_url('/payments') . '?' . http_build_query(
        array_filter(['q' => $f['q'], 'status' => $f['status'], 'page' => $p], fn($v) => $v !== '')
    );
    ?>
    <form method="get" action="<?= admin_url('/payments') ?>" class="row g-2 mb-3">
        <div class="col-md-5">
            <input type="search" name="q" value="<?= e($f['q']) ?>" class="form-control rounded-0"
                   placeholder="Order number, transaction ID or customer" aria-label="Search payments">
        </div>
        <div class="col-md-4">
            <select name="status" class="form-select rounded-0" aria-label="Payment status">
                <option value="">All payment statuses</option>
                <?php foreach (array_keys(Sales::PAYMENT_FLOW) as $s): ?>
                    <option value="<?= e($s) ?>" <?= $f['status'] === $s ? 'selected' : '' ?>><?= e($label($s)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-dark rounded-0 flex-grow-1">Filter</button>
            <a href="<?= admin_url('/payments') ?>" class="btn btn-outline-secondary rounded-0">Reset</a>
        </div>
    </form>

    <div class="panel">
        <div class="panel-head">All Payments (<?= (int) $total ?>)</div>
        <?php if (empty($rows)): ?>
            <p class="empty-note">No payments found.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Order</th><th>Customer</th><th>Method</th><th>Transaction ID</th>
                            <th class="text-end">Amount</th><th>Date</th><th>Status</th><th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $r): ?>
                            <tr>
                                <td class="fw-semibold"><?= e($r['order_number']) ?></td>
                                <td><?= e($r['customer_name']) ?></td>
                                <td><?= e($r['method_name']) ?></td>
                                <td class="small"><?= e($r['transaction_id']) ?></td>
                                <td class="text-end text-nowrap"><?= e(money($r['amount'])) ?></td>
                                <td class="small text-nowrap"><?= e(date('d M Y', strtotime($r['payment_date']))) ?></td>
                                <td><?= Sales::badge($r['status']) ?></td>
                                <td class="text-end">
                                    <a href="<?= admin_url('/payments/' . (int) $r['id']) ?>" class="btn btn-sm btn-outline-dark rounded-0">Review</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($pages > 1): ?>
                <nav class="p-3" aria-label="Payment pages">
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
    $allowed   = Sales::PAYMENT_FLOW[$payment['status']] ?? [];
    $actionFor = ['under_verification' => 'review', 'verified' => 'verify', 'rejected' => 'reject', 'refunded' => 'refund'];
    $actionTxt = [
        'review' => 'Mark as under verification', 'verify' => 'Approve payment (verified)',
        'reject' => 'Reject payment', 'refund' => 'Record a refund',
    ];
    $mismatch = abs((float) $payment['amount'] - (float) $payment['total_amount']) > 0.01;
    $label    = fn(string $s) => ucwords(str_replace('_', ' ', $s));
    ?>
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h2 class="h4 mb-1">Payment for order
                <a href="<?= admin_url('/orders/' . (int) $payment['order_id']) ?>" class="text-decoration-none"><?= e($payment['order_number']) ?></a>
            </h2>
            <div class="small text-muted">Submitted <?= e(date('d M Y, H:i', strtotime($payment['created_at']))) ?></div>
        </div>
        <div class="d-flex align-items-center gap-2">
            <?= Sales::badge($payment['status']) ?>
            <a href="<?= admin_url('/payments') ?>" class="btn btn-sm btn-outline-secondary rounded-0">Back to payments</a>
        </div>
    </div>

    <?php if ($mismatch): ?>
        <div class="alert alert-warning small">
            The submitted amount (<?= e(money($payment['amount'])) ?>) is different from the order total
            (<?= e(money($payment['total_amount'])) ?>). Check the receipt carefully before approving.
        </div>
    <?php endif; ?>

    <div class="row g-3">
        <div class="col-lg-7">
            <div class="panel mb-3">
                <div class="panel-head">Payment details</div>
                <div class="panel-body py-3">
                    <div class="summary-row"><span>Customer</span><span><?= e($payment['customer_name']) ?> (<?= e($payment['customer_email']) ?>)</span></div>
                    <div class="summary-row"><span>Method</span><span><?= e($payment['method_name']) ?></span></div>
                    <div class="summary-row"><span>Transaction ID</span><span><?= e($payment['transaction_id']) ?></span></div>
                    <div class="summary-row"><span>Amount paid</span><strong><?= e(money($payment['amount'])) ?></strong></div>
                    <div class="summary-row"><span>Order total</span><span><?= e(money($payment['total_amount'])) ?></span></div>
                    <div class="summary-row"><span>Payment date</span><span><?= e(date('d M Y', strtotime($payment['payment_date']))) ?></span></div>
                    <?php if (!empty($payment['verified_by_name'])): ?>
                        <div class="summary-row"><span>Reviewed by</span><span><?= e($payment['verified_by_name']) ?></span></div>
                    <?php endif; ?>
                    <?php if (!empty($payment['rejection_reason'])): ?>
                        <div class="text-danger small">Rejection reason: <?= e($payment['rejection_reason']) ?></div>
                    <?php endif; ?>
                    <?php if (!empty($payment['admin_note'])): ?>
                        <div class="small text-muted">Admin note: <?= e($payment['admin_note']) ?></div>
                    <?php endif; ?>
                    <?php if ($payment['refund_amount'] !== null): ?>
                        <div class="small">Refunded: <?= e(money($payment['refund_amount'])) ?>
                            <?= !empty($payment['refund_note']) ? '(' . e($payment['refund_note']) . ')' : '' ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="panel">
                <div class="panel-head">Receipt</div>
                <div class="panel-body py-3">
                    <?php if (empty($receipts)): ?>
                        <p class="text-muted small mb-0">No receipt uploaded.</p>
                    <?php endif; ?>
                    <?php foreach ($receipts as $r): ?>
                        <?php $src = admin_url('/payments/receipt/' . (int) $r['id']); ?>
                        <div class="mb-3">
                            <?php if (strpos($r['mime_type'], 'image/') === 0): ?>
                                <a href="<?= $src ?>" target="_blank" rel="noopener">
                                    <img src="<?= $src ?>" alt="Payment receipt" class="img-fluid border" style="max-height:380px">
                                </a>
                            <?php endif; ?>
                            <div class="small mt-1">
                                <?= e($r['original_name']) ?> (<?= e(number_format($r['file_size'] / 1024, 0)) ?> KB) &middot;
                                <a href="<?= $src ?>" target="_blank" rel="noopener">Open in new tab</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="panel mb-3">
                <div class="panel-head">Decision</div>
                <div class="panel-body py-3">
                    <?php if (empty($allowed)): ?>
                        <p class="text-muted small mb-0">This payment is in a final state, so no further action is possible.</p>
                    <?php else: ?>
                        <form method="post" action="<?= admin_url('/payments/' . (int) $payment['id'] . '/action') ?>">
                            <?= csrf_field() ?>
                            <label for="action" class="form-label small">Action</label>
                            <select id="action" name="action" class="form-select rounded-0 mb-2" required>
                                <?php foreach ($allowed as $s): ?>
                                    <option value="<?= e($actionFor[$s]) ?>"><?= e($actionTxt[$actionFor[$s]]) ?></option>
                                <?php endforeach; ?>
                            </select>

                            <label for="note" class="form-label small">Note or reason (required when rejecting)</label>
                            <textarea id="note" name="note" rows="3" maxlength="500" class="form-control rounded-0 mb-2"></textarea>

                            <?php if (in_array('refunded', $allowed, true)): ?>
                                <label for="refund_amount" class="form-label small">Refund amount</label>
                                <input type="number" id="refund_amount" name="refund_amount" min="0.01" step="0.01"
                                       max="<?= e($payment['amount']) ?>" class="form-control rounded-0 mb-2"
                                       value="<?= e($payment['amount']) ?>">
                            <?php endif; ?>

                            <button type="submit" class="btn btn-dark rounded-0 w-100">Apply</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>

            <div class="panel">
                <div class="panel-head">Status history</div>
                <div class="panel-body py-3">
                    <?php foreach ($history as $h): ?>
                        <div class="border-bottom pb-2 mb-2 small">
                            <div>
                                <?= $h['old_status'] !== null ? Sales::badge($h['old_status']) . ' &rarr; ' : '' ?><?= Sales::badge($h['new_status']) ?>
                            </div>
                            <?php if (!empty($h['note'])): ?><div><?= e($h['note']) ?></div><?php endif; ?>
                            <div class="text-muted">
                                <?= e(date('d M Y, H:i', strtotime($h['created_at']))) ?> &middot; <?= e($h['admin_name'] ?? 'Customer') ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>