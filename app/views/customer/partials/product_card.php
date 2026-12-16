<?php
$price  = (float) $p['price'];
$sale   = $p['discount_price'] !== null ? (float) $p['discount_price'] : null;
$onSale = $sale !== null && $price > 0 && $sale < $price;
$img    = !empty($p['image']) ? url('uploads/products/' . $p['image']) : asset('customer/images/placeholder.svg');
$link   = url('/product/' . $p['slug']);
$stock  = (int) $p['stock_quantity'];
?>
<div class="product-card">
    <a href="<?= e($link) ?>" class="product-img-wrap">
        <img src="<?= e($img) ?>" alt="<?= e($p['name']) ?>" loading="lazy">
        <?php if ($onSale): ?>
            <span class="product-badge">-<?= (int) round((1 - $sale / $price) * 100) ?>%</span>
        <?php endif; ?>
    </a>
    <div class="product-body">
        <h3 class="product-name"><a href="<?= e($link) ?>"><?= e($p['name']) ?></a></h3>
        <?php if ($p['rating'] !== null): ?>
            <div class="product-rating"><i class="bi bi-star-fill"></i> <?= e(number_format((float) $p['rating'], 1)) ?></div>
        <?php endif; ?>
        <div class="product-price">
            <?php if ($onSale): ?>
                <strong><?= e(money($sale)) ?></strong> <span class="old-price"><?= e(money($price)) ?></span>
            <?php else: ?>
                <strong><?= e(money($price)) ?></strong>
            <?php endif; ?>
        </div>
        <div class="small <?= $stock > 0 ? 'text-success' : 'text-danger' ?>"><?= $stock > 0 ? 'In stock' : 'Out of stock' ?></div>
        <button type="button" class="btn btn-sm btn-outline-dark rounded-0 mt-2" data-quickview="<?= e(url('/quick/' . $p['slug'])) ?>" data-link="<?= e($link) ?>">Quick View</button>
    </div>
</div>