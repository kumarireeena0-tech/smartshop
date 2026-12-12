<?php
$cards = [
    ['Total Products',     'products',           'bi-box-seam'],
    ['Total Categories',   'categories',         'bi-tags'],
    ['Total Customers',    'customers',          'bi-people'],
    ['Total Orders',       'orders',             'bi-bag-check'],
    ['Pending Orders',     'orders_pending',     'bi-hourglass-split'],
    ['Processing Orders',  'orders_processing',  'bi-gear'],
    ['Delivered Orders',   'orders_delivered',   'bi-check2-circle'],
    ['Cancelled Orders',   'orders_cancelled',   'bi-x-circle'],
    ['Pending Payments',   'payments_pending',   'bi-clock-history'],
    ['Verified Payments',  'payments_verified',  'bi-patch-check'],
    ['Total Sales',        'total_sales',        'bi-cash-stack'],
    ['Total Complaints',   'complaints',         'bi-exclamation-circle'],
    ['Open Complaints',    'complaints_open',    'bi-chat-left-dots'],
    ['Low-stock Products', 'low_stock',          'bi-exclamation-triangle'],
];

$badge = [
    'pending' => 'warning', 'confirmed' => 'info', 'processing' => 'info',
    'shipped' => 'primary', 'out_for_delivery' => 'primary', 'delivered' => 'success',
    'cancelled' => 'danger', 'return_requested' => 'warning', 'returned' => 'secondary',
    'refunded' => 'secondary', 'submitted' => 'info', 'under_verification' => 'info',
    'verified' => 'success', 'rejected' => 'danger',
];
?>
<div class="mb-4">
    <h2 class="h4 mb-1">Welcome back, <?= e($_SESSION['admin_name'] ?? '') ?></h2>
    <p class="text-muted mb-0">Here is an overview of your store.</p>
</div>

<div class="row g-3 mb-4">
    <?php foreach ($cards as [$label, $key, $icon]): ?>
        <div class="col-6 col-md-4 col-xl-3">
            <div class="stat-card">
                <div class="stat-icon"><i class="bi <?= $icon ?>"></i></div>
                <div>
                    <div class="stat-value">
                        <?= $key === 'total_sales' ? e(money($counts[$key])) : e(number_format((int) $counts[$key])) ?>
                    </div>
                    <div class="stat-label"><?= e($label) ?></div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="row g-3">

    <div class="col-lg-4">
        <div class="panel">
            <div class="panel-head">Recent Orders</div>
            <div class="panel-body">
                <?php if (empty($recentOrders)): ?>
                    <p class="empty-note">No orders yet.</p>
                <?php else: ?>
                    <table class="table table-sm align-middle mb-0">
                        <tbody>
                        <?php foreach ($recentOrders as $o): ?>
                            <tr>
                                <td>
                                    <div class="small fw-semibold"><?= e($o['order_number']) ?></div>
                                    <div class="small text-muted"><?= e($o['customer_name']) ?></div>
                                </td>
                                <td class="small text-end"><?= e(money($o['total_amount'])) ?></td>
                                <td class="text-end">
                                    <span class="badge text-bg-<?= e($badge[$o['order_status']] ?? 'secondary') ?>">
                                        <?= e(ucwords(str_replace('_', ' ', $o['order_status']))) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="panel">
            <div class="panel-head">Recent Payments</div>
            <div class="panel-body">
                <?php if (empty($recentPayments)): ?>
                    <p class="empty-note">No payment submissions yet.</p>
                <?php else: ?>
                    <table class="table table-sm align-middle mb-0">
                        <tbody>
                        <?php foreach ($recentPayments as $p): ?>
                            <tr>
                                <td>
                                    <div class="small fw-semibold"><?= e($p['order_number']) ?></div>
                                    <div class="small text-muted"><?= e($p['transaction_id']) ?></div>
                                </td>
                                <td class="small text-end"><?= e(money($p['amount'])) ?></td>
                                <td class="text-end">
                                    <span class="badge text-bg-<?= e($badge[$p['status']] ?? 'secondary') ?>">
                                        <?= e(ucwords(str_replace('_', ' ', $p['status']))) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="panel">
            <div class="panel-head">Low-stock Alerts</div>
            <div class="panel-body">
                <?php if (empty($lowStock)): ?>
                    <p class="empty-note">All products are well stocked.</p>
                <?php else: ?>
                    <table class="table table-sm align-middle mb-0">
                        <tbody>
                        <?php foreach ($lowStock as $s): ?>
                            <tr>
                                <td>
                                    <div class="small fw-semibold"><?= e($s['name']) ?></div>
                                    <div class="small text-muted"><?= e($s['sku']) ?></div>
                                </td>
                                <td class="text-end">
                                    <span class="badge text-bg-danger"><?= e((int) $s['stock_quantity']) ?> left</span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
    </div>

</div>