<div class="topbar d-none d-md-block">
    <div class="container d-flex justify-content-between">
        <span><i class="bi bi-telephone me-1"></i><?= e(setting('business_phone')) ?></span>
        <span><i class="bi bi-clock me-1"></i><?= e(setting('business_hours')) ?></span>
    </div>
</div>

<nav class="navbar navbar-expand-lg site-nav sticky-top">
    <div class="container">
        <a class="navbar-brand brand" href="<?= url('/') ?>"><?= e(setting('site_name', 'SmartShop')) ?></a>

        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse"
                data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Menu">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav mx-lg-auto">
                <li class="nav-item"><a class="nav-link" href="<?= url('/') ?>">Home</a></li>
                <li class="nav-item"><a class="nav-link" href="<?= url('/products') ?>">Products</a></li>
                <li class="nav-item"><a class="nav-link" href="<?= url('/about') ?>">About</a></li>
                <li class="nav-item"><a class="nav-link" href="<?= url('/contact') ?>">Contact</a></li>
            </ul>

            <form class="d-flex me-lg-3 my-2 my-lg-0" action="<?= url('/products') ?>" method="get" role="search">
                <input class="form-control form-control-sm rounded-0" type="search" name="q"
                       placeholder="Search products or SKU" aria-label="Search">
            </form>

            <div class="d-flex align-items-center gap-3">
                <a href="<?= url('/cart') ?>" class="position-relative text-dark" aria-label="Cart">
                    <i class="bi bi-bag fs-5"></i>
                    <span class="cart-badge"><?= (int) ($_SESSION['cart_count'] ?? 0) ?></span>
                </a>
                <a href="<?= url('/login') ?>" class="btn btn-accent btn-sm">Login</a>
            </div>
        </div>
    </div>
</nav>