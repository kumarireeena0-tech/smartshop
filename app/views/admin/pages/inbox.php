<?php
$badge = fn(string $s) => '<span class="badge text-bg-' . ([
    'approved' => 'success', 'resolved' => 'success', 'responded' => 'success', 'closed' => 'secondary',
    'rejected' => 'danger', 'high' => 'danger', 'pending' => 'warning', 'unread' => 'warning', 'read' => 'info',
    'submitted' => 'info', 'medium' => 'info', 'under_review' => 'primary', 'in_progress' => 'primary',
][$s] ?? 'secondary') . '">' . e(ucwords(str_replace('_', ' ', $s))) . '</span>';

$post = fn(string $to, string $text, string $cls, string $ask = '') => '<form method="post" action="' . e(admin_url($to)) . '" class="d-inline"'
    . ($ask !== '' ? ' onsubmit="return confirm(\'' . $ask . '\');"' : '') . '>' . csrf_field()
    . '<button type="submit" class="btn btn-sm ' . $cls . ' rounded-0">' . e($text) . '</button></form>';

$pageUrl = fn(int $p) => admin_url('/' . $kind) . '?' . http_build_query(array_filter($flt + ['page' => $p], fn($v) => $v !== ''));
$when    = fn(string $d) => e(date('d M Y, H:i', strtotime($d)));

foreach (['success' => 'success', 'error' => 'danger'] as $k => $c):
    $m = flash($k);
    if ($m): ?>
        <div class="alert alert-<?= $c ?> alert-dismissible fade show" role="alert"><?= e($m) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>
    <?php endif;
endforeach;
?>
<form method="get" action="<?= admin_url('/' . $kind) ?>" class="row g-2 mb-3">
    <div class="col-md-5">
        <input type="search" name="q" value="<?= e($flt['q']) ?>" class="form-control rounded-0" placeholder="Search" aria-label="Search">
    </div>
    <?php if ($statuses): ?>
        <div class="col-md-4">
            <select name="status" class="form-select rounded-0" aria-label="Status">
                <option value="">All statuses</option>
                <?php foreach ($statuses as $s): ?>
                    <option value="<?= e($s) ?>" <?= $flt['status'] === $s ? 'selected' : '' ?>><?= e(ucwords(str_replace('_', ' ', $s))) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    <?php endif; ?>
    <div class="col-md-3 d-flex gap-2">
        <button type="submit" class="btn btn-dark rounded-0 flex-grow-1">Filter</button>
        <a href="<?= admin_url('/' . $kind) ?>" class="btn btn-outline-secondary rounded-0">Reset</a>
    </div>
</form>

<div class="panel">
    <div class="panel-head"><?= e(ucfirst($kind)) ?> (<?= (int) $total ?>)</div>

    <?php if (empty($rows)): ?>
        <p class="empty-note">Nothing found.</p>

    <?php elseif ($kind === 'customers'): ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light"><tr><th>Name</th><th>Email</th><th>Phone</th><th class="text-center">Orders</th><th class="text-end">Paid</th><th>Joined</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <td class="fw-semibold"><?= e($r['name']) ?></td>
                            <td class="small"><?= e($r['email']) ?></td>
                            <td class="small"><?= e($r['phone'] ?? '-') ?></td>
                            <td class="text-center"><?= (int) $r['orders'] ?></td>
                            <td class="text-end text-nowrap"><?= e(money($r['spent'])) ?></td>
                            <td class="small text-nowrap"><?= e(date('d M Y', strtotime($r['created_at']))) ?></td>
                            <td><?= (int) $r['status'] === 1 ? '<span class="badge text-bg-success">Active</span>' : '<span class="badge text-bg-secondary">Inactive</span>' ?></td>
                            <td class="text-end text-nowrap">
                                <a href="<?= e(admin_url('/orders') . '?q=' . urlencode($r['email'])) ?>" class="btn btn-sm btn-outline-dark rounded-0">Orders</a>
                                <?= $post('/customers/' . (int) $r['id'] . '/toggle', (int) $r['status'] === 1 ? 'Deactivate' : 'Activate', 'btn-outline-secondary') ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    <?php elseif ($kind === 'reviews'): ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light"><tr><th>Product</th><th>Customer</th><th>Rating</th><th>Review</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <td class="fw-semibold"><?= e($r['product']) ?></td>
                            <td class="small"><?= e($r['customer']) ?><?= (int) $r['is_verified_purchase'] === 1 ? ' <span class="badge text-bg-success">Verified</span>' : '' ?></td>
                            <td class="text-nowrap"><?= (int) $r['rating'] ?>/5</td>
                            <td class="small"><strong><?= e($r['title']) ?></strong><br><?= nl2br(e($r['comment'])) ?></td>
                            <td><?= $badge($r['status']) ?></td>
                            <td class="text-end text-nowrap">
                                <?= $r['status'] !== 'approved' ? $post('/reviews/' . (int) $r['id'] . '/approve', 'Approve', 'btn-outline-success') : '' ?>
                                <?= $r['status'] !== 'rejected' ? $post('/reviews/' . (int) $r['id'] . '/reject', 'Reject', 'btn-outline-warning') : '' ?>
                                <?= $post('/reviews/' . (int) $r['id'] . '/delete', 'Delete', 'btn-outline-danger', 'Delete this review?') ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    <?php elseif ($kind === 'messages'): ?>
        <div class="p-3">
            <?php foreach ($rows as $r): ?>
                <details class="border mb-2 bg-white" <?= $r['status'] === 'unread' ? 'open' : '' ?>>
                    <summary class="p-2 d-flex flex-wrap justify-content-between gap-2">
                        <span><strong><?= e($r['subject']) ?></strong> <span class="text-muted small">from <?= e($r['name']) ?></span></span>
                        <span><?= $badge($r['status']) ?> <span class="small text-muted"><?= $when($r['created_at']) ?></span></span>
                    </summary>
                    <div class="p-3 border-top">
                        <div class="small text-muted mb-2"><?= e($r['email']) ?> &middot; <?= e($r['phone'] ?? '-') ?></div>
                        <p><?= nl2br(e($r['message'])) ?></p>
                        <?= $r['status'] === 'unread' ? $post('/messages/' . (int) $r['id'] . '/read', 'Mark as read', 'btn-outline-dark') : '' ?>
                        <?= $r['status'] !== 'responded' ? $post('/messages/' . (int) $r['id'] . '/responded', 'Mark as responded', 'btn-outline-success') : '' ?>
                        <?= $post('/messages/' . (int) $r['id'] . '/delete', 'Delete', 'btn-outline-danger', 'Delete this message?') ?>
                    </div>
                </details>
            <?php endforeach; ?>
        </div>

    <?php else: ?>
        <div class="p-3">
            <div class="small text-muted mb-2">Email notifications are not enabled. Replies are shown to the customer inside their account.</div>
            <?php foreach ($rows as $r): $cid = (int) $r['id']; ?>
                <details class="border mb-2 bg-white">
                    <summary class="p-2 d-flex flex-wrap justify-content-between gap-2">
                        <span><strong><?= e($r['ticket_number']) ?></strong> &middot; <?= e($r['subject']) ?> <span class="text-muted small">(<?= e($r['customer_name']) ?>)</span></span>
                        <span><?= $badge($r['status']) ?> <?= $badge($r['priority']) ?></span>
                    </summary>
                    <div class="p-3 border-top">
                        <div class="small text-muted mb-2">
                            <?= e($r['email']) ?> &middot; <?= e($r['phone'] ?? '-') ?> &middot; <?= e($r['category']) ?>
                            <?= $r['order_number'] ? ' &middot; Order ' . e($r['order_number']) : '' ?> &middot; <?= $when($r['created_at']) ?>
                        </div>
                        <p><?= nl2br(e($r['description'])) ?></p>
                        <?php if (!empty($r['attachment'])): ?>
                            <p><a href="<?= admin_url('/complaints/attachment/' . $cid) ?>" target="_blank" rel="noopener"><i class="bi bi-paperclip"></i> View attachment</a></p>
                        <?php endif; ?>

                        <?php foreach ($replies[$cid] ?? [] as $rp): ?>
                            <div class="border-start border-3 ps-2 mb-2 small">
                                <?= $rp['reply_type'] === 'internal_note' ? '<span class="badge text-bg-secondary">Internal note</span>' : '<span class="badge text-bg-primary">Reply</span>' ?>
                                <?= e($rp['message']) ?>
                                <div class="text-muted"><?= e($rp['admin_name'] ?? 'Admin') ?> &middot; <?= $when($rp['created_at']) ?></div>
                            </div>
                        <?php endforeach; ?>

                        <form method="post" action="<?= admin_url('/complaints/' . $cid . '/reply') ?>" class="mt-3">
                            <?= csrf_field() ?>
                            <textarea name="message" rows="3" maxlength="3000" required class="form-control rounded-0 mb-2" placeholder="Write a reply or an internal note" aria-label="Reply"></textarea>
                            <div class="d-flex gap-2">
                                <select name="type" class="form-select form-select-sm rounded-0" style="max-width:210px" aria-label="Type">
                                    <option value="reply">Reply to customer</option><option value="internal_note">Internal note</option>
                                </select>
                                <button type="submit" class="btn btn-sm btn-dark rounded-0">Save</button>
                            </div>
                        </form>

                        <form method="post" action="<?= admin_url('/complaints/' . $cid . '/status') ?>" class="d-flex flex-wrap gap-2 mt-3">
                            <?= csrf_field() ?>
                            <select name="status" class="form-select form-select-sm rounded-0" style="max-width:180px" aria-label="Status">
                                <?php foreach ($statuses as $s): ?>
                                    <option value="<?= e($s) ?>" <?= $r['status'] === $s ? 'selected' : '' ?>><?= e(ucwords(str_replace('_', ' ', $s))) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <select name="priority" class="form-select form-select-sm rounded-0" style="max-width:140px" aria-label="Priority">
                                <?php foreach (['low', 'medium', 'high'] as $pr): ?>
                                    <option value="<?= $pr ?>" <?= $r['priority'] === $pr ? 'selected' : '' ?>><?= ucfirst($pr) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="btn btn-sm btn-outline-dark rounded-0">Update status</button>
                        </form>
                    </div>
                </details>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if ($pages > 1): ?>
        <nav class="p-3" aria-label="Pages">
            <ul class="pagination pagination-sm mb-0">
                <?php for ($i = 1; $i <= $pages; $i++): ?>
                    <li class="page-item <?= $i === $pg ? 'active' : '' ?>"><a class="page-link rounded-0" href="<?= e($pageUrl($i)) ?>"><?= $i ?></a></li>
                <?php endfor; ?>
            </ul>
        </nav>
    <?php endif; ?>
</div>