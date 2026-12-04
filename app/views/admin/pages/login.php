<div class="auth-wrap">
    <div class="auth-card">
        <h1 class="auth-brand"><?= e(setting('site_name', 'SmartShop')) ?></h1>
        <p class="text-muted mb-4">Admin Panel Login</p>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger py-2 small" role="alert"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" action="<?= admin_url('/login') ?>" autocomplete="on">
            <?= csrf_field() ?>

            <div class="mb-3">
                <label for="email" class="form-label">Email</label>
                <input type="email" class="form-control rounded-0" id="email" name="email"
                       maxlength="150" required autofocus autocomplete="username">
            </div>

            <div class="mb-4">
                <label for="password" class="form-label">Password</label>
                <input type="password" class="form-control rounded-0" id="password" name="password"
                       maxlength="128" required autocomplete="current-password">
            </div>

            <button type="submit" class="btn btn-dark w-100 rounded-0 py-2">Sign In</button>
        </form>
    </div>
</div>