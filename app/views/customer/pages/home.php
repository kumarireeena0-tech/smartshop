<?php
$slides = array_values(array_filter($banners, fn($b) => $b['position'] === 'home_slider'));
$promos = array_slice(array_values(array_filter($banners, fn($b) => $b['position'] === 'home_promo')), 0, 3);
$bLink  = fn(?string $u) => $u === null ? '' : (strpos($u, '/') === 0 ? url($u) : $u);
?>

<?php if ($slides): ?>
    <div id="homeSlider" class="carousel slide" data-bs-ride="carousel">
        <div class="carousel-inner">
            <?php foreach ($slides as $i => $b): ?>
                <div class="carousel-item <?= $i === 0 ? 'active' : '' ?>">
                    <img src="<?= e(url('uploads/banners/' . $b['image'])) ?>" class="d-block w-100"
                         alt="<?= e($b['title']) ?>" style="height:420px;object-fit:cover">
                    <div class="carousel-caption text-start bg-dark bg-opacity-50 p-3" style="left:8%;right:auto;max-width:520px">
                        <h2 class="h2 text-white"><?= e($b['title']) ?></h2>
                        <?php if (!empty($b['subtitle'])): ?><p class="mb-2"><?= e($b['subtitle']) ?></p><?php endif; ?>
                        <?php if (!empty($b['button_text']) && !empty($b['button_url'])): ?>
                            <a href="<?= e($bLink($b['button_url'])) ?>" class="btn btn-light rounded-0"><?= e($b['button_text']) ?></a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php if (count($slides) > 1): ?>
            <button class="carousel-control-prev" type="button" data-bs-target="#homeSlider" data-bs-slide="prev">
                <span class="carousel-control-prev-icon"></span><span class="visually-hidden">Previous</span>
            </button>
            <button class="carousel-control-next" type="button" data-bs-target="#homeSlider" data-bs-slide="next">
                <span class="carousel-control-next-icon"></span><span class="visually-hidden">Next</span>
            </button>
        <?php endif; ?>
    </div>
<?php else: ?>
    <section class="hero">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-7">
                    <p class="hero-tag">Welcome to <?= e(setting('site_name', 'SmartShop')) ?></p>
                    <h1 class="hero-title">
                        Quality within reach.<br>
                        <em>Style without limits.</em>
                    </h1>
                    <p class="hero-text">
                        Discover products you love, with simple payment and delivery to your door.
                    </p>
                    <a href="<?= url('/products') ?>" class="btn btn-accent btn-lg">Shop Now</a>
                    <a href="<?= url('/about') ?>" class="btn btn-outline-dark btn-lg rounded-0 ms-2">Our Story</a>
                </div>
            </div>
        </div>
    </section>
<?php endif; ?>

<?php if ($promos): ?>
    <section class="container section-block">
        <div class="row g-3">
            <?php foreach ($promos as $b): ?>
                <div class="col-md-<?= (int) (12 / count($promos)) ?>">
                    <a href="<?= e($bLink($b['button_url'])) ?>" class="d-block position-relative text-decoration-none">
                        <img src="<?= e(url('uploads/banners/' . $b['image'])) ?>" alt="<?= e($b['title']) ?>"
                             class="w-100" style="height:200px;object-fit:cover">
                        <span class="position-absolute bottom-0 start-0 m-3 bg-dark bg-opacity-50 text-white px-2 py-1"><?= e($b['title']) ?></span>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

<section class="feature-strip">
    <div class="container">
        <div class="row text-center g-3 py-4">
            <div class="col-6 col-md-3 feature-item">
                <i class="bi bi-truck"></i>
                <h6 class="mt-2 mb-0">Fast Delivery</h6>
                <small class="text-muted">Nationwide shipping</small>
            </div>
            <div class="col-6 col-md-3 feature-item">
                <i class="bi bi-shield-check"></i>
                <h6 class="mt-2 mb-0">Secure Payment</h6>
                <small class="text-muted">Verified manual payments</small>
            </div>
            <div class="col-6 col-md-3 feature-item">
                <i class="bi bi-arrow-repeat"></i>
                <h6 class="mt-2 mb-0">Easy Returns</h6>
                <small class="text-muted">Simple return policy</small>
            </div>
            <div class="col-6 col-md-3 feature-item">
                <i class="bi bi-headset"></i>
                <h6 class="mt-2 mb-0">Support</h6>
                <small class="text-muted">Help when you need it</small>
            </div>
        </div>
    </div>
</section>

<?php if (!empty($categories)): ?>
    <section class="container section-block">
        <h2 class="section-title">Shop by Category</h2>
        <div class="row g-3">
            <?php foreach ($categories as $c): ?>
                <div class="col-6 col-md-4 col-lg-2">
                    <a href="<?= e(url('/products?category=' . urlencode($c['slug']))) ?>" class="category-tile">
                        <?php if (!empty($c['image'])): ?>
                            <img src="<?= e(url('uploads/categories/' . $c['image'])) ?>" alt="" loading="lazy">
                        <?php else: ?>
                            <span class="category-fallback"><i class="bi bi-tag"></i></span>
                        <?php endif; ?>
                        <span class="category-name"><?= e($c['name']) ?></span>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

<?php foreach ($sections as $heading => $items): ?>
    <?php if (!empty($items)): ?>
        <section class="container section-block">
            <div class="d-flex justify-content-between align-items-end mb-3">
                <h2 class="section-title mb-0"><?= e($heading) ?></h2>
                <a href="<?= url('/products') ?>" class="small text-decoration-none">View all</a>
            </div>
            <div class="row g-3">
                <?php foreach ($items as $p): ?>
                    <div class="col-6 col-md-4 col-lg-3">
                        <?php require APP_PATH . '/views/customer/partials/product_card.php'; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
<?php endforeach; ?>