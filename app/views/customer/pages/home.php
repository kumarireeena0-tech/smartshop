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