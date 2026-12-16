<?php
$socials = [
    'facebook_url'  => 'bi-facebook',
    'instagram_url' => 'bi-instagram',
    'twitter_url'   => 'bi-twitter-x',
];
$whatsapp = preg_replace('/\D/', '', setting('whatsapp_number'));
?>
<footer class="site-footer mt-5 pt-5 pb-3">
    <div class="container">
        <div class="row g-4">

            <div class="col-md-4">
                <h5 class="brand text-white"><?= e(setting('site_name', 'SmartShop')) ?></h5>
                <p class="small footer-text">
                    <?= e(setting('footer_description', 'SmartShop is your own online shop for quality products, delivered to your door.')) ?>
                </p>
                <div class="d-flex gap-3 fs-5">
                    <?php foreach ($socials as $key => $icon): ?>
                        <?php if (preg_match('#^https?://#i', setting($key))): ?>
                            <a href="<?= e(setting($key)) ?>" class="footer-link" target="_blank" rel="noopener noreferrer">
                                <i class="bi <?= $icon ?>"></i>
                            </a>
                        <?php endif; ?>
                    <?php endforeach; ?>
                    <?php if ($whatsapp !== ''): ?>
                        <a href="https://wa.me/<?= e($whatsapp) ?>" class="footer-link" target="_blank" rel="noopener noreferrer">
                            <i class="bi bi-whatsapp"></i>
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <div class="col-6 col-md-4">
                <h6 class="text-white">Quick Links</h6>
                <ul class="list-unstyled small">
                    <li><a class="footer-link" href="<?= url('/about') ?>">About Us</a></li>
                    <li><a class="footer-link" href="<?= url('/contact') ?>">Contact Us</a></li>
                    <li><a class="footer-link" href="<?= url('/complaints') ?>">Complaints</a></li>
                    <li><a class="footer-link" href="<?= url('/page/privacy-policy') ?>">Privacy Policy</a></li>
                    <li><a class="footer-link" href="<?= url('/page/terms-conditions') ?>">Terms &amp; Conditions</a></li>
                    <li><a class="footer-link" href="<?= url('/page/shipping-policy') ?>">Shipping Policy</a></li>
                    <li><a class="footer-link" href="<?= url('/page/return-policy') ?>">Return Policy</a></li>
                </ul>
            </div>

            <div class="col-6 col-md-4">
                <h6 class="text-white">Contact</h6>
                <ul class="list-unstyled small footer-text">
                    <li><i class="bi bi-geo-alt me-2"></i><?= e(setting('business_address', 'Hyderabad, Sindh, Pakistan')) ?></li>
                    <li><i class="bi bi-telephone me-2"></i><?= e(setting('business_phone', '+92 311 0033548')) ?></li>
                    <li><i class="bi bi-envelope me-2"></i><?= e(setting('business_email', 'info@smartshop.local')) ?></li>
                    <li><i class="bi bi-clock me-2"></i><?= e(setting('business_hours', 'Mon - Sat: 9:00 AM - 6:00 PM')) ?></li>
                </ul>
            </div>

        </div>
        <hr class="footer-line mt-4">
        <p class="text-center small footer-text mb-0">
            <?= e(setting('copyright_text', '© ' . date('Y') . ' SmartShop. All rights reserved.')) ?>
        </p>
    </div>
</footer>