<?php
$lowStock = (int) setting('low_stock_threshold', '5');
$link     = fn(int $p) => admin_url('/products') . '?' . http_build_query(['q' => $search, 'page' => $p]);
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <form method="get" action="<?= admin_url('/products') ?>" class="d-flex" role="search">
        <input type="search" name="q" value="<?= e($search) ?>" class="form-control rounded-0"
               placeholder="Search by name or SKU" style="min-width:260px" aria-label="Search products">
        <button type="submit" class="btn btn-dark rounded-0" aria-label="Search"><i class="bi bi-search"></i></button>
    </form>
    <a href="<?= admin_url('/products/create') ?>" class="btn btn-dark rounded-0">
        <i class="bi bi-plus-lg me-1"></i>Add Product
    </a>
</div>

<?php foreach (['success' => 'success', 'error' => 'danger'] as $key => $class): ?>
    <?php $message = flash($key); ?>
    <?php if ($message): ?>
        <div class="alert alert-<?= $class ?> alert-dismissible fade show" role="alert">
            <?= e($message) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
<?php endforeach; ?>

<div class="panel">
    <div class="panel-head">
        All Products (<?= (int) $total ?>)
        <?php if ($search !== ''): ?>
            <span class="text-muted fw-normal">for "<?= e($search) ?>"</span>
        <?php endif; ?>
    </div>

    <?php if (empty($rows)): ?>
        <p class="empty-note">No products found.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width:70px">Image</th>
                        <th>Product</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Stock</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row): ?>
                        <?php
                        $price  = (float) $row['price'];
                        $sale   = $row['discount_price'] !== null ? (float) $row['discount_price'] : null;
                        $onSale = $sale !== null && $sale < $price;
                        $stock  = (int) $row['stock_quantity'];
                        ?>
                        <tr>
                            <td>
                                <?php if (!empty($row['image'])): ?>
                                    <img src="<?= e(url('uploads/products/' . $row['image'])) ?>" alt=""
                                         width="48" height="48" class="object-fit-cover border">
                                <?php else: ?>
                                    <div class="d-flex align-items-center justify-content-center border bg-light text-muted"
                                         style="width:48px;height:48px"><i class="bi bi-image"></i></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="fw-semibold">
                                    <?= e($row['name']) ?>
                                    <?php if ((int) $row['is_featured'] === 1): ?>
                                        <i class="bi bi-star-fill text-warning ms-1" title="Featured"></i>
                                    <?php endif; ?>
                                </div>
                                <div class="small text-muted">SKU: <?= e($row['sku']) ?></div>
                            </td>
                            <td class="text-muted"><?= e($row['category_name']) ?></td>
                            <td class="text-nowrap">
                                <?php if ($onSale): ?>
                                    <span class="fw-semibold"><?= e(money($sale)) ?></span>
                                    <div class="small text-muted text-decoration-line-through"><?= e(money($price)) ?></div>
                                <?php else: ?>
                                    <?= e(money($price)) ?>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($stock === 0): ?>
                                    <span class="badge text-bg-danger">Out of stock</span>
                                <?php elseif ($stock <= $lowStock): ?>
                                    <span class="badge text-bg-warning"><?= $stock ?> left</span>
                                <?php else: ?>
                                    <?= $stock ?>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ((int) $row['status'] === 1): ?>
                                    <span class="badge text-bg-success">Active</span>
                                <?php else: ?>
                                    <span class="badge text-bg-secondary">Inactive</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="<?= admin_url('/products/' . (int) $row['id'] . '/edit') ?>"
                                   class="btn btn-sm btn-outline-dark rounded-0">Edit</a>
                                <form method="post" action="<?= admin_url('/products/' . (int) $row['id'] . '/delete') ?>"
                                      class="d-inline"
                                      onsubmit="return confirm('Delete this product and its images? This cannot be undone.');">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-0">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($pages > 1): ?>
            <nav class="p-3" aria-label="Product pages">
                <ul class="pagination pagination-sm mb-0">
                    <?php for ($p = 1; $p <= $pages; $p++): ?>
                        <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                            <a class="page-link rounded-0" href="<?= e($link($p)) ?>"><?= $p ?></a>
                        </li>
                    <?php endfor; ?>
                </ul>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</div>