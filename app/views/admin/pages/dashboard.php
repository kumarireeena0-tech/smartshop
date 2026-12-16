<?php
$cards = [
    ['Total Products',     'products',          'bi-box-seam'],
    ['Total Categories',   'categories',        'bi-tags'],
    ['Total Customers',    'customers',         'bi-people'],
    ['Total Orders',       'orders',            'bi-bag-check'],
    ['Pending Orders',     'orders_pending',    'bi-hourglass-split'],
    ['Processing Orders',  'orders_processing', 'bi-gear'],
    ['Delivered Orders',   'orders_delivered',  'bi-check2-circle'],
    ['Cancelled Orders',   'orders_cancelled',  'bi-x-circle'],
    ['Pending Payments',   'payments_pending',  'bi-clock-history'],
    ['Verified Payments',  'payments_verified', 'bi-patch-check'],
    ['Total Sales',        'total_sales',       'bi-cash-stack'],
    ['Total Complaints',   'complaints',        'bi-exclamation-circle'],
    ['Open Complaints',    'complaints_open',   'bi-chat-left-dots'],
    ['Low-stock Products', 'low_stock',         'bi-exclamation-triangle'],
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
                                <td class="text-end"><?= Sales::badge($o['order_status']) ?></td>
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
                                <td class="text-end"><?= Sales::badge($p['status']) ?></td>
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
                                    <span class="badge text-bg-danger"><?= (int) $s['stock_quantity'] ?> left</span>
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

<div class="row g-3 mt-1">
    <div class="col-lg-8">
        <div class="panel"><div class="panel-head">Monthly sales (verified payments)</div>
            <div class="panel-body"><canvas id="salesChart" height="110"></canvas></div></div>
    </div>
    <div class="col-lg-4">
        <div class="panel"><div class="panel-head">Order status</div>
            <div class="panel-body"><canvas id="orderChart"></canvas></div></div>
    </div>
    <div class="col-lg-8">
        <div class="panel"><div class="panel-head">Orders per day (last 14 days)</div>
            <div class="panel-body"><canvas id="dailyChart" height="110"></canvas></div></div>
    </div>
    <div class="col-lg-4">
        <div class="panel"><div class="panel-head">Payment status</div>
            <div class="panel-body"><canvas id="paymentChart"></canvas></div></div>
    </div>

    <div class="col-lg-4">
        <div class="panel"><div class="panel-head">Top-selling products</div>
            <div class="panel-body">
                <?php if (empty($topProducts)): ?><p class="empty-note">No sales yet.</p><?php endif; ?>
                <?php foreach ($topProducts as $t): ?>
                    <div class="d-flex justify-content-between small border-bottom py-2">
                        <span><?= e($t['product_name']) ?></span><strong><?= (int) $t['qty'] ?> sold</strong>
                    </div>
                <?php endforeach; ?>
            </div></div>
    </div>
    <div class="col-lg-4">
        <div class="panel"><div class="panel-head">Recent customers</div>
            <div class="panel-body">
                <?php if (empty($recentCustomers)): ?><p class="empty-note">No customers yet.</p><?php endif; ?>
                <?php foreach ($recentCustomers as $c): ?>
                    <div class="small border-bottom py-2">
                        <strong><?= e($c['name']) ?></strong><br><span class="text-muted"><?= e($c['email']) ?></span>
                    </div>
                <?php endforeach; ?>
            </div></div>
    </div>
    <div class="col-lg-4">
        <div class="panel"><div class="panel-head">Recent complaints</div>
            <div class="panel-body">
                <?php if (empty($recentComplaints)): ?><p class="empty-note">No complaints yet.</p><?php endif; ?>
                <?php foreach ($recentComplaints as $c): ?>
                    <div class="small border-bottom py-2">
                        <strong><?= e($c['ticket_number']) ?></strong> - <?= e($c['subject']) ?><br>
                        <span class="text-muted"><?= e(ucwords(str_replace('_', ' ', $c['status']))) ?></span>
                    </div>
                <?php endforeach; ?>
            </div></div>
    </div>
</div>

<script type="application/json" id="chartData"><?= json_encode($charts, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
(function () {
    if (!window.Chart) { return; }
    var d = JSON.parse(document.getElementById('chartData').textContent);
    var colors = ['#1f3a5f', '#c98a00', '#2e7d32', '#b3261e', '#6b6b6b', '#0288d1', '#8e24aa', '#ef6c00', '#00897b', '#5d4037'];

    var bar = function (id, p, label) {
        new Chart(document.getElementById(id), {
            type: 'bar',
            data: { labels: p[0], datasets: [{ label: label, data: p[1], backgroundColor: '#1f3a5f' }] },
            options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
        });
    };
    var pie = function (id, p) {
        new Chart(document.getElementById(id), {
            type: 'doughnut',
            data: { labels: p[0], datasets: [{ data: p[1], backgroundColor: colors }] }
        });
    };

    bar('salesChart', d.sales, 'Sales');
    bar('dailyChart', d.daily, 'Orders');
    pie('orderChart', d.order);
    pie('paymentChart', d.payment);
})();
</script>