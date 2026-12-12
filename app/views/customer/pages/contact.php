<?php
$val      = fn(string $key) => $old[$key] ?? '';
$invalid  = fn(string $key) => isset($errors[$key]) ? ' is-invalid' : '';
$err      = fn(string $key) => isset($errors[$key]) ? '<div class="invalid-feedback">' . e($errors[$key]) . '</div>' : '';
$socials  = [
    'facebook_url'  => 'bi-facebook',
    'instagram_url' => 'bi-instagram',
    'twitter_url'   => 'bi-twitter-x',
];
$whatsapp = preg_replace('/\D/', '', setting('whatsapp_number'));
$map      = setting('map_embed_url');
$mapOk    = (bool) preg_match('#^https://www\.google\.com/maps/embed\?#', $map);
?>
<section class="container page-head">
    <nav class="breadcrumb-lite mb-2"><a href="<?= url('/') ?>">Home</a> / Contact Us</nav>
    <h1 class="h2 mb-0">Contact Us</h1>
</section>

<section class="container pb-4">
    <div class="row g-4">

        <div class="col-lg-7">
            <div class="summary-card">
                <h2 class="h5 mb-3">Send us a message</h2>

                <?php $message = flash('success'); ?>
                <?php if ($message): ?>
                    <div class="alert alert-success" role="alert"><?= e($message) ?></div>
                <?php endif; ?>
                <?php if (isset($errors['form'])): ?>
                    <div class="alert alert-danger" role="alert"><?= e($errors['form']) ?></div>
                <?php endif; ?>

                <form method="post" action="<?= url('/contact') ?>">
                    <?= csrf_field() ?>

                    <div class="visually-hidden" aria-hidden="true">
                        <label for="website">Leave this field empty</label>
                        <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="name" class="form-label">Your name <span class="text-danger">*</span></label>
                            <input type="text" id="name" name="name" maxlength="100" required
                                   class="form-control rounded-0<?= $invalid('name') ?>" value="<?= e($val('name')) ?>">
                            <?= $err('name') ?>
                        </div>
                        <div class="col-md-6">
                            <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                            <input type="email" id="email" name="email" maxlength="150" required
                                   class="form-control rounded-0<?= $invalid('email') ?>" value="<?= e($val('email')) ?>">
                            <?= $err('email') ?>
                        </div>
                        <div class="col-md-6">
                            <label for="phone" class="form-label">Phone (optional)</label>
                            <input type="tel" id="phone" name="phone" maxlength="20"
                                   class="form-control rounded-0<?= $invalid('phone') ?>" value="<?= e($val('phone')) ?>">
                            <?= $err('phone') ?>
                        </div>
                        <div class="col-md-6">
                            <label for="subject" class="form-label">Subject <span class="text-danger">*</span></label>
                            <input type="text" id="subject" name="subject" maxlength="200" required
                                   class="form-control rounded-0<?= $invalid('subject') ?>" value="<?= e($val('subject')) ?>">
                            <?= $err('subject') ?>
                        </div>
                        <div class="col-12">
                            <label for="message" class="form-label">Message <span class="text-danger">*</span></label>
                            <textarea id="message" name="message" rows="6" maxlength="3000" required
                                      class="form-control rounded-0<?= $invalid('message') ?>"><?= e($val('message')) ?></textarea>
                            <?= $err('message') ?>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-accent mt-3 px-4">Send Message</button>
                </form>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="summary-card mb-3">
                <h2 class="h5 mb-3">Get in touch</h2>
                <ul class="list-unstyled mb-3">
                    <li class="mb-2"><i class="bi bi-geo-alt me-2"></i><?= e(setting('business_address')) ?></li>
                    <li class="mb-2">
                        <i class="bi bi-telephone me-2"></i>
                        <a href="tel:<?= e(preg_replace('/[^0-9+]/', '', setting('business_phone'))) ?>" class="text-decoration-none">
                            <?= e(setting('business_phone')) ?>
                        </a>
                    </li>
                    <li class="mb-2">
                        <i class="bi bi-envelope me-2"></i>
                        <a href="mailto:<?= e(setting('business_email')) ?>" class="text-decoration-none">
                            <?= e(setting('business_email')) ?>
                        </a>
                    </li>
                    <li><i class="bi bi-clock me-2"></i><?= e(setting('business_hours')) ?></li>
                </ul>

                <div class="d-flex gap-3 fs-4">
                    <?php foreach ($socials as $key => $icon): ?>
                        <?php if (preg_match('#^https?://#i', setting($key))): ?>
                            <a href="<?= e(setting($key)) ?>" target="_blank" rel="noopener noreferrer"><i class="bi <?= $icon ?>"></i></a>
                        <?php endif; ?>
                    <?php endforeach; ?>
                    <?php if ($whatsapp !== ''): ?>
                        <a href="https://wa.me/<?= e($whatsapp) ?>" target="_blank" rel="noopener noreferrer"><i class="bi bi-whatsapp"></i></a>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($mapOk): ?>
                <div class="ratio ratio-4x3 border">
                    <iframe src="<?= e($map) ?>" title="Our location" loading="lazy"
                            referrerpolicy="no-referrer-when-downgrade" style="border:0"></iframe>
                </div>
            <?php endif; ?>
        </div>

    </div>
</section>