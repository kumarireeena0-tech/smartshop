<?php
$loggedIn  = !empty($_SESSION['user_id']);
$firstName = $loggedIn ? explode(' ', (string) ($_SESSION['user_name'] ?? ''))[0] : '';
?>
<div class="topbar d-none d-md-block">
    <div class="container d-flex justify-content-between">
        <span><i class="bi bi-telephone me-1"></i><?= e(setting('business_phone')) ?></span>
        <span><i class="bi bi-clock me-1"></i><?= e(setting('business_hours')) ?></span>
    </div>
</div>

<nav class="navbar navbar-expand-lg site-nav sticky-top">
    <div class="container">
        <a class="navbar-brand brand" href="<?= url('/') ?>">
            <?php if (setting('site_logo') !== ''): ?>
                <img src="<?= e(url('uploads/settings/' . setting('site_logo'))) ?>"
                     alt="<?= e(setting('site_name', 'SmartShop')) ?>" height="36">
            <?php else: ?>
                <?= e(setting('site_name', 'SmartShop')) ?>
            <?php endif; ?>
        </a>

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

                <?php if ($loggedIn): ?>
                    <a href="<?= url('/account/orders') ?>" class="small text-dark text-decoration-none">
                        <i class="bi bi-person-circle me-1"></i>Hi, <?= e($firstName) ?>
                    </a>
                    <form method="post" action="<?= url('/logout') ?>" class="m-0">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-accent btn-sm">Logout</button>
                    </form>
                <?php else: ?>
                    <a href="<?= url('/login') ?>" class="btn btn-accent btn-sm">Login</a>
                    <a href="<?= url('/register') ?>" class="btn btn-outline-dark btn-sm rounded-0">Register</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>

<?php foreach (['success' => 'success', 'error' => 'danger'] as $key => $class): ?>
    <?php $flash = flash($key); ?>
    <?php if ($flash): ?>
        <div class="container mt-3">
            <div class="alert alert-<?= $class ?> alert-dismissible fade show mb-0" role="alert">
                <?= e($flash) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        </div>
    <?php endif; ?>
<?php endforeach; ?>