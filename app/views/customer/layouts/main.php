<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'Home') ?> | <?= e(setting('site_name', 'SmartShop')) ?></title>
    <?php if (setting('favicon') !== ''): ?>
        <link rel="icon" href="<?= e(url('uploads/settings/' . setting('favicon'))) ?>">
    <?php endif; ?>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Playfair+Display:ital,wght@0,500;0,700;1,500&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= asset('customer/css/style.css') ?>?v=<?= filemtime(ROOT_PATH . '/public/assets/customer/css/style.css') ?>" rel="stylesheet">
</head>
<body class="d-flex flex-column min-vh-100">

    <?php require APP_PATH . '/views/customer/partials/header.php'; ?>

    <main class="flex-grow-1">
        <?= $content ?>
    </main>

    <?php require APP_PATH . '/views/customer/partials/footer.php'; ?>

    <div class="modal fade" id="quickView" tabindex="-1" aria-labelledby="qvName" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered"><div class="modal-content rounded-0">
            <div class="modal-header border-0"><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
            <div class="modal-body pt-0"><div class="row g-4">
                <div class="col-md-6">
                    <div class="gallery-main"><img id="qvMain" src="" alt=""></div>
                    <div class="gallery-thumbs" id="qvThumbs"></div>
                </div>
                <div class="col-md-6">
                    <h2 class="h4" id="qvName"></h2>
                    <div class="small mb-2" id="qvRating"></div>
                    <div class="mb-2"><span class="detail-price" id="qvPrice"></span><span class="old-price" id="qvOld"></span></div>
                    <p class="text-muted small" id="qvShort"></p>
                    <div class="small mb-3" id="qvStock"></div>
                    <form method="post" action="<?= url('/cart/add') ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="product_id" id="qvId" value="">
                        <div class="qty-box mb-3">
                            <button type="button" class="qty-btn" data-qv-qty="-1" aria-label="Decrease">-</button>
                            <input type="number" name="quantity" id="qvQty" class="qty-input" value="1" min="1" max="1">
                            <button type="button" class="qty-btn" data-qv-qty="1" aria-label="Increase">+</button>
                        </div>
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-accent" id="qvAdd">Add to Cart</button>
                            <a href="#" class="btn btn-outline-dark rounded-0" id="qvLink">View details</a>
                        </div>
                    </form>
                </div>
            </div></div>
        </div></div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="<?= asset('customer/js/quickview.js') ?>"></script>
</body>
</html>