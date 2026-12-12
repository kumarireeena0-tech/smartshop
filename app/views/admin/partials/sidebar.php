<?php
$active = $active ?? '';

$menu = [
    ['dashboard',  'bi-speedometer2',      'Dashboard',     '/dashboard'],
    ['categories', 'bi-tags',              'Categories',    '/categories'],
    ['products',   'bi-box-seam',          'Products',      '/products'],
    ['orders',     'bi-bag-check',         'Orders',        '/orders'],
    ['payments',   'bi-credit-card',       'Payments',      '/payments'],
    ['customers',  'bi-people',            'Customers',     '/customers'],
    ['reviews',    'bi-star',              'Reviews',       '/reviews'],
    ['complaints', 'bi-exclamation-circle', 'Complaints',   '/complaints'],
    ['banners',    'bi-images',            'Banners',       '/banners'],
    ['delivery',   'bi-truck',             'Delivery',      '/delivery'],
    ['pages',      'bi-file-text',         'Content Pages', '/pages'],
    ['messages',   'bi-envelope',          'Messages',      '/messages'],
    ['reports',    'bi-graph-up',          'Reports',       '/reports'],
    ['settings',   'bi-gear',              'Settings',      '/settings'],
];
?>
<aside class="offcanvas-lg offcanvas-start admin-sidebar" tabindex="-1" id="adminSidebar" aria-labelledby="adminSidebarLabel">
    <div class="offcanvas-header">
        <span class="sidebar-brand" id="adminSidebarLabel"><?= e(setting('site_name', 'SmartShop')) ?></span>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"
                data-bs-target="#adminSidebar" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body">
        <nav class="w-100" aria-label="Admin menu">
            <div class="sidebar-brand d-none d-lg-block px-3 py-3"><?= e(setting('site_name', 'SmartShop')) ?></div>
            <ul class="list-unstyled mb-0">
                <?php foreach ($menu as [$key, $icon, $label, $path]): ?>
                    <li>
                        <a href="<?= admin_url($path) ?>" class="sidebar-link <?= $active === $key ? 'active' : '' ?>">
                            <i class="bi <?= $icon ?>"></i><span><?= e($label) ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </nav>
    </div>
</aside>