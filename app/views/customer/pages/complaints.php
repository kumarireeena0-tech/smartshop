<?php
$old     = $old ?? [];
$errors  = $errors ?? [];
$val     = fn(string $k) => $old[$k] ?? '';
$invalid = fn(string $k) => isset($errors[$k]) ? ' is-invalid' : '';
$err     = fn(string $k) => isset($errors[$k]) ? '<div class="invalid-feedback d-block">' . e($errors[$k]) . '</div>' : '';
$badge   = fn(string $s) => '<span class="badge text-bg-' . (['resolved' => 'success', 'closed' => 'secondary', 'under_review' => 'primary', 'in_progress' => 'primary'][$s] ?? 'info') . '">' . e(ucwords(str_replace('_', ' ', $s))) . '</span>';
?>
<section class="container page-head">
    <nav class="breadcrumb-lite mb-2"><a href="<?= url('/') ?>">Home</a> / <a href="<?= url('/complaints') ?>">Complaints</a></nav>
    <h1 class="h2 mb-0">Complaints</h1>
</section>

<section class="container pb-5">
<?php if ($mode === 'detail'): ?>
    <div class="summary-card mb-3">
        <div class="d-flex flex-wrap justify-content-between gap-2 mb-2">
            <div><div class="fw-semibold"><?= e($c['ticket_number']) ?></div><div class="small text-muted"><?= e(date('d M Y, H:i', strtotime($c['created_at']))) ?></div></div>
            <div><?= $badge($c['status']) ?></div>
        </div>
        <div class="fw-semibold"><?= e($c['subject']) ?></div>
        <div class="small text-muted mb-2"><?= e($c['category']) ?><?= $c['order_number'] ? ' &middot; Order ' . e($c['order_number']) : '' ?></div>
        <p class="mb-0"><?= nl2br(e($c['description'])) ?></p>
    </div>
    <div class="summary-card">
        <h2 class="h6 mb-3">Our replies</h2>
        <?php if (empty($replies)): ?><p class="text-muted small mb-0">No reply yet. We will respond as soon as possible.</p><?php endif; ?>
        <?php foreach ($replies as $r): ?>
            <div class="border-start border-3 ps-3 mb-3">
                <?= nl2br(e($r['message'])) ?>
                <div class="small text-muted"><?= e(date('d M Y, H:i', strtotime($r['created_at']))) ?></div>
            </div>
        <?php endforeach; ?>
    </div>
    <a href="<?= url('/complaints') ?>" class="btn btn-link ps-0 mt-2">&larr; All complaints</a>

<?php else: ?>
    <div class="row g-4">
        <div class="col-lg-6">
            <div class="summary-card">
                <h2 class="h5 mb-3">Submit a complaint</h2>
                <form method="post" action="<?= url('/complaints') ?>" enctype="multipart/form-data" novalidate>
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label for="category" class="form-label">Category</label>
                        <select id="category" name="category" class="form-select rounded-0<?= $invalid('category') ?>">
                            <option value="">Choose a category</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= e($cat) ?>" <?= $val('category') === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?= $err('category') ?>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="order" class="form-label">Order number (optional)</label>
                            <input type="text" id="order" name="order" maxlength="40" class="form-control rounded-0<?= $invalid('order') ?>" value="<?= e($val('order')) ?>">
                            <?= $err('order') ?>
                        </div>
                        <div class="col-md-6">
                            <label for="phone" class="form-label">Phone (optional)</label>
                            <input type="tel" id="phone" name="phone" maxlength="20" class="form-control rounded-0<?= $invalid('phone') ?>" value="<?= e($val('phone')) ?>">
                            <?= $err('phone') ?>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="subject" class="form-label">Subject</label>
                        <input type="text" id="subject" name="subject" maxlength="200" required class="form-control rounded-0<?= $invalid('subject') ?>" value="<?= e($val('subject')) ?>">
                        <?= $err('subject') ?>
                    </div>
                    <div class="mb-3">
                        <label for="description" class="form-label">Describe the problem</label>
                        <textarea id="description" name="description" rows="5" maxlength="3000" required class="form-control rounded-0<?= $invalid('description') ?>"><?= e($val('description')) ?></textarea>
                        <?= $err('description') ?>
                    </div>
                    <div class="mb-3">
                        <label for="attachment" class="form-label">Attachment (optional: JPG, PNG, WEBP or PDF, up to 2 MB)</label>
                        <input type="file" id="attachment" name="attachment" accept="image/jpeg,image/png,image/webp,application/pdf" class="form-control rounded-0<?= $invalid('attachment') ?>">
                        <?= $err('attachment') ?>
                    </div>
                    <button type="submit" class="btn btn-accent w-100">Submit complaint</button>
                </form>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="summary-card">
                <h2 class="h5 mb-3">Your complaints</h2>
                <?php if (empty($rows)): ?><p class="text-muted mb-0">You have not submitted any complaint.</p><?php endif; ?>
                <?php foreach ($rows as $r): ?>
                    <a href="<?= e(url('/complaints/' . $r['ticket_number'])) ?>" class="d-block text-decoration-none text-dark border-bottom py-2">
                        <div class="d-flex justify-content-between"><strong><?= e($r['ticket_number']) ?></strong><?= $badge($r['status']) ?></div>
                        <div class="small"><?= e($r['subject']) ?></div>
                        <div class="small text-muted"><?= e(date('d M Y', strtotime($r['created_at']))) ?></div>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
<?php endif; ?>
</section>