<?php
$price     = (float) $product['price'];
$sale      = $product['discount_price'] !== null ? (float) $product['discount_price'] : null;
$onSale    = $sale !== null && $price > 0 && $sale < $price;
$stock     = (int) $product['stock_quantity'];
$low       = (int) setting('low_stock_threshold', '5');
$average   = $summary['average'] !== null ? (float) $summary['average'] : null;
$count     = (int) $summary['total'];
$mainImage = !empty($images) ? url('uploads/products/' . $images[0]['image_path']) : asset('customer/images/placeholder.svg');

$stars = function (float $value): string {
    $html = '';
    for ($i = 1; $i <= 5; $i++) {
        $icon  = $value >= $i ? 'bi-star-fill' : ($value >= $i - 0.5 ? 'bi-star-half' : 'bi-star');
        $html .= '<i class="bi ' . $icon . '"></i>';
    }

    return $html;
};
?>
<section class="container page-head">
    <nav class="breadcrumb-lite">
        <a href="<?= url('/') ?>">Home</a> /
        <a href="<?= e(url('/products?category=' . urlencode($product['category_slug']))) ?>"><?= e($product['category_name']) ?></a> /
        <?= e($product['name']) ?>
    </nav>
</section>

<section class="container pb-4">
    <div class="row g-4">

        <div class="col-md-6">
            <div class="gallery-main">
                <img id="mainImage" src="<?= e($mainImage) ?>" alt="<?= e($product['name']) ?>">
            </div>
            <?php if (count($images) > 1): ?>
                <div class="gallery-thumbs">
                    <?php foreach ($images as $i => $img): ?>
                        <?php $full = url('uploads/products/' . $img['image_path']); ?>
                        <button type="button" class="gallery-thumb <?= $i === 0 ? 'active' : '' ?>"
                                data-gallery-thumb data-full="<?= e($full) ?>" aria-label="Show image <?= $i + 1 ?>">
                            <img src="<?= e($full) ?>" alt="">
                        </button>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="col-md-6">
            <h1 class="h2 mb-2"><?= e($product['name']) ?></h1>

            <div class="d-flex align-items-center gap-2 mb-2 small">
                <?php if ($average !== null): ?>
                    <span class="stars"><?= $stars($average) ?></span>
                    <span><?= e(number_format($average, 1)) ?> (<?= $count ?> review<?= $count === 1 ? '' : 's' ?>)</span>
                <?php else: ?>
                    <span class="text-muted">No reviews yet</span>
                <?php endif; ?>
            </div>

            <div class="mb-3">
                <?php if ($onSale): ?>
                    <span class="detail-price"><?= e(money($sale)) ?></span>
                    <span class="old-price"><?= e(money($price)) ?></span>
                    <span class="badge text-bg-danger ms-1">-<?= (int) round((1 - $sale / $price) * 100) ?>%</span>
                <?php else: ?>
                    <span class="detail-price"><?= e(money($price)) ?></span>
                <?php endif; ?>
            </div>

            <ul class="list-unstyled small mb-3">
                <li><span class="text-muted">SKU:</span> <?= e($product['sku']) ?></li>
                <li><span class="text-muted">Category:</span> <?= e($product['category_name']) ?></li>
                <li>
                    <span class="text-muted">Availability:</span>
                    <?php if ($stock === 0): ?>
                        <span class="text-danger fw-semibold">Out of stock</span>
                    <?php elseif ($stock <= $low): ?>
                        <span class="text-warning fw-semibold">Only <?= $stock ?> left</span>
                    <?php else: ?>
                        <span class="text-success fw-semibold">In stock</span>
                    <?php endif; ?>
                </li>
            </ul>

            <?php if (!empty($product['short_description'])): ?>
                <p class="text-muted"><?= e($product['short_description']) ?></p>
            <?php endif; ?>

            <form method="post" action="<?= url('/cart/add') ?>" class="mt-3">
                <?= csrf_field() ?>
                <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">

                <div class="mb-3">
                    <label class="form-label small text-muted" for="qty">Quantity</label>
                    <div class="qty-box">
                        <button type="button" class="qty-btn" data-qty="-1" aria-label="Decrease quantity">-</button>
                        <input type="number" id="qty" name="quantity" class="qty-input" value="1"
                               min="1" max="<?= max(1, min($stock, 20)) ?>" <?= $stock === 0 ? 'disabled' : '' ?>>
                        <button type="button" class="qty-btn" data-qty="1" aria-label="Increase quantity">+</button>
                    </div>
                </div>

                <div class="d-flex flex-wrap gap-2">
                    <button type="submit" name="buy_now" value="0" class="btn btn-accent btn-lg" <?= $stock === 0 ? 'disabled' : '' ?>>
                        <i class="bi bi-bag-plus me-1"></i>Add to Cart
                    </button>
                    <button type="submit" name="buy_now" value="1" class="btn btn-outline-dark btn-lg rounded-0" <?= $stock === 0 ? 'disabled' : '' ?>>
                        Buy Now
                    </button>
                </div>
            </form>
        </div>
    </div>

    <ul class="nav nav-tabs mt-5" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-desc" type="button" role="tab">Description</button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-specs" type="button" role="tab">Specifications</button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-reviews" type="button" role="tab">Reviews (<?= $count ?>)</button>
        </li>
    </ul>

    <div class="tab-content tab-box">
        <div class="tab-pane fade show active" id="tab-desc" role="tabpanel">
            <?php if (!empty($product['description'])): ?>
                <p class="mb-0"><?= nl2br(e($product['description'])) ?></p>
            <?php else: ?>
                <p class="text-muted mb-0">No description available.</p>
            <?php endif; ?>
        </div>

        <div class="tab-pane fade" id="tab-specs" role="tabpanel">
            <?php if (empty($specs)): ?>
                <p class="text-muted mb-0">No specifications available.</p>
            <?php else: ?>
                <table class="table table-sm mb-0">
                    <tbody>
                        <?php foreach ($specs as $s): ?>
                            <tr>
                                <th scope="row" class="fw-semibold" style="width:35%"><?= e($s['spec_name']) ?></th>
                                <td><?= e($s['spec_value']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

        <div class="tab-pane fade" id="tab-reviews" role="tabpanel">
            <?php if (empty($reviews)): ?>
                <p class="text-muted mb-0">No reviews yet.</p>
            <?php else: ?>
                <?php foreach ($reviews as $r): ?>
                    <div class="review-item">
                        <div class="stars"><?= $stars((float) $r['rating']) ?></div>
                        <div class="fw-semibold"><?= e($r['title']) ?></div>
                        <div><?= nl2br(e($r['comment'])) ?></div>
                        <div class="small text-muted mt-1">
                            <?= e($r['name']) ?> - <?= e(date('d M Y', strtotime($r['created_at']))) ?>
                            <?php if ((int) $r['is_verified_purchase'] === 1): ?>
                                <span class="badge text-bg-success ms-1">Verified purchase</span>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php if (!empty($related)): ?>
    <section class="container section-block">
        <h2 class="section-title">You may also like</h2>
        <div class="row g-3">
            <?php foreach ($related as $p): ?>
                <div class="col-6 col-md-3">
                    <?php require APP_PATH . '/views/customer/partials/product_card.php'; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

<script src="<?= asset('customer/js/main.js') ?>"></script>