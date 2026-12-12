<div class="d-flex justify-content-between align-items-center mb-3">
    <p class="text-muted mb-0">Organise your products into categories and subcategories.</p>
    <a href="<?= admin_url('/categories/create') ?>" class="btn btn-dark rounded-0">
        <i class="bi bi-plus-lg me-1"></i>Add Category
    </a>
</div>

<?php require APP_PATH . '/views/admin/partials/flash.php'; ?>

<div class="panel">
    <div class="panel-head">All Categories (<?= count($rows) ?>)</div>

    <?php if (empty($rows)): ?>
        <p class="empty-note">No categories yet. Create your first category.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width:70px">Image</th>
                        <th>Name</th>
                        <th>Parent</th>
                        <th class="text-center">Products</th>
                        <th class="text-center">Order</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <td>
                                <?php if (!empty($row['image'])): ?>
                                    <img src="<?= e(url('uploads/categories/' . $row['image'])) ?>" alt=""
                                         width="48" height="48" class="object-fit-cover border">
                                <?php else: ?>
                                    <div class="d-flex align-items-center justify-content-center border bg-light text-muted"
                                         style="width:48px;height:48px"><i class="bi bi-image"></i></div>
                                <?php endif; ?>
                            </td>
                            <td class="fw-semibold">
                                <?php if ($row['parent_id'] !== null): ?>
                                    <i class="bi bi-arrow-return-right text-muted ms-2 me-1"></i>
                                <?php endif; ?>
                                <?= e($row['name']) ?>
                            </td>
                            <td class="text-muted"><?= e($row['parent_name'] ?? '-') ?></td>
                            <td class="text-center"><?= (int) $row['product_count'] ?></td>
                            <td class="text-center"><?= (int) $row['display_order'] ?></td>
                            <td>
                                <?php if ((int) $row['status'] === 1): ?>
                                    <span class="badge text-bg-success">Active</span>
                                <?php else: ?>
                                    <span class="badge text-bg-secondary">Inactive</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="<?= admin_url('/categories/' . (int) $row['id'] . '/edit') ?>"
                                   class="btn btn-sm btn-outline-dark rounded-0">Edit</a>
                                <form method="post" action="<?= admin_url('/categories/' . (int) $row['id'] . '/delete') ?>"
                                      class="d-inline"
                                      onsubmit="return confirm('Delete this category? This cannot be undone.');">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-0">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>