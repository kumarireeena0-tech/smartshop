<?php
$pageUrl = function (array $override = []) use ($filters): string {
    $query = array_merge($filters, $override);
    $query = array_filter($query, fn($v) => $v !== '' && $v !== null && $v !== false && $v !== 0 && $v !== 'newest');

    return url('/products') . ($query ? '?' . http_build_query($query) : '');
};

$sortLabels = [
    'newest'      => 'Newest',
    'popular'     => 'Most popular',
    'bestselling' => 'Best selling',
    'price_asc'   => 'Price: low to high',
    'price_desc'  => 'Price: high to low',
];

$from       = $total > 0 ? ($page - 1) * $perPage + 1 : 0;
$to         = min($total, $page * $perPage);
$hasFilters = $filters['q'] !== '' || $filters['category'] !== '' || $filters['min'] !== null
           || $filters['max'] !== null || $filters['rating'] > 0 || $filters['stock'] || $filters['discount'];
?>
<section class="container page-head">
    <nav class="breadcrumb-lite mb-2"><a href="<?= url('/') ?>">Home</a> / Products</nav>
    <h1 class="h2 mb-0">Products</h1>
</section>

<section class="container pb-4">
    <div class="row g-4">

        <aside class="col-lg-3">
            <button class="btn btn-outline-dark rounded-0 w-100 d-lg-none mb-3" type="button"
                    data-bs-toggle="collapse" data-bs-target="#filterBox" aria-expanded="false" aria-controls="filterBox">
                <i class="bi bi-funnel me-1"></i>Filters
            </button>

            <form method="get" action="<?= url('/products') ?>" id="filterBox" class="filter-box collapse d-lg-block">
                <div class="filter-group">
                    <label class="filter-title" for="q">Search</label>
                    <input type="search" id="q" name="q" maxlength="100" class="form-control rounded-0"
                           placeholder="Name, SKU or keyword" value="<?= e($filters['q']) ?>">
                </div>

                <div class="filter-group">
                    <label class="filter-title" for="category">Category</label>
                    <select id="category" name="category" class="form-select rounded-0">
                        <option value="">All categories</option>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= e($c['slug']) ?>" <?= $filters['category'] === $c['slug'] ? 'selected' : '' ?>>
                                <?= e($c['name']) ?> (<?= (int) $c['total'] ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="filter-group">
                    <span class="filter-title">Price</span>
                    <div class="d-flex gap-2">
                        <input type="number" name="min" min="0" step="1" class="form-control rounded-0"
                               placeholder="Min" aria-label="Minimum price" value="<?= e($filters['min'] ?? '') ?>">
                        <input type="number" name="max" min="0" step="1" class="form-control rounded-0"
                               placeholder="Max" aria-label="Maximum price" value="<?= e($filters['max'] ?? '') ?>">
                    </div>
                </div>

                <div class="filter-group">
                    <label class="filter-title" for="rating">Rating</label>
                    <select id="rating" name="rating" class="form-select rounded-0">
                        <option value="">Any rating</option>
                        <?php foreach ([4, 3, 2] as $r): ?>
                            <option value="<?= $r ?>" <?= $filters['rating'] === $r ? 'selected' : '' ?>><?= $r ?> stars &amp; up</option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="filter-group">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="stock" name="stock" value="1" <?= $filters['stock'] ? 'checked' : '' ?>>
                        <label class="form-check-label" for="stock">In stock only</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="discount" name="discount" value="1" <?= $filters['discount'] ? 'checked' : '' ?>>
                        <label class="form-check-label" for="discount">On discount</label>
                    </div>
                </div>

                <div class="filter-group">
                    <label class="filter-title" for="sort">Sort by</label>
                    <select id="sort" name="sort" class="form-select rounded-0">
                        <?php foreach ($sortLabels as $value => $label): ?>
                            <option value="<?= e($value) ?>" <?= $filters['sort'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <button type="submit" class="btn btn-accent w-100">Apply</button>
                <?php if ($hasFilters): ?>
                    <a href="<?= url('/products') ?>" class="btn btn-link w-100 mt-1">Clear all filters</a>
                <?php endif; ?>
            </form>
        </aside>

        <div class="col-lg-9">
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
                <div class="small text-muted">
                    <?php if ($total > 0): ?>
                        Showing <?= (int) $from ?>-<?= (int) $to ?> of <?= (int) $total ?> products
                    <?php else: ?>
                        No products
                    <?php endif; ?>
                    <?php if ($filters['q'] !== ''): ?>for "<?= e($filters['q']) ?>"<?php endif; ?>
                </div>
            </div>

            <?php if (empty($rows)): ?>
                <div class="empty-state">
                    <i class="bi bi-search"></i>
                    <h2 class="h5 mt-2">No products found</h2>
                    <p class="text-muted mb-3">Try a different keyword or remove some filters.</p>
                    <a href="<?= url('/products') ?>" class="btn btn-accent">Show all products</a>
                </div>
            <?php else: ?>
                <div class="row g-3">
                    <?php foreach ($rows as $p): ?>
                        <div class="col-6 col-md-4">
                            <?php require APP_PATH . '/views/customer/partials/product_card.php'; ?>
                        </div>
                    <?php endforeach; ?>
                </div>

                <?php if ($pages > 1): ?>
                    <nav class="mt-4" aria-label="Product pages">
                        <ul class="pagination mb-0">
                            <?php for ($i = 1; $i <= $pages; $i++): ?>
                                <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                                    <a class="page-link" href="<?= e($pageUrl(['page' => $i])) ?>"><?= $i ?></a>
                                </li>
                            <?php endfor; ?>
                        </ul>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
        </div>

    </div>
</section>