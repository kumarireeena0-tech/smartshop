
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

