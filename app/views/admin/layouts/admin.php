<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($title ?? 'Admin') ?> | <?= e(setting('site_name', 'SmartShop')) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Playfair+Display:wght@500;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
       <link href="<?= asset('admin/css/admin.css') ?>?v=<?= filemtime(ROOT_PATH . '/public/assets/admin/css/admin.css') ?>" rel="stylesheet">
</head>
<body>
<div class="d-lg-flex admin-shell">

    <?php require APP_PATH . '/views/admin/partials/sidebar.php'; ?>

    <div class="admin-main flex-grow-1">
        <header class="admin-topbar">
            <button class="btn btn-sm d-lg-none me-2" type="button" data-bs-toggle="offcanvas"
                    data-bs-target="#adminSidebar" aria-controls="adminSidebar" aria-label="Open menu">
                <i class="bi bi-list fs-4"></i>
            </button>

            <h1 class="topbar-title"><?= e($title ?? '') ?></h1>

            <div class="ms-auto d-flex align-items-center gap-3">
                <span class="small text-muted d-none d-sm-inline">
                    <i class="bi bi-person-circle me-1"></i><?= e($_SESSION['admin_name'] ?? '') ?>
                </span>
                <form method="post" action="<?= admin_url('/logout') ?>" class="m-0">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-sm btn-outline-dark rounded-0">Logout</button>
                </form>
            </div>
        </header>

        <div class="admin-content">
            <?= $content ?>
        </div>
    </div>

</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>