<?php
$isLogin = $mode === 'login';
$val     = fn(string $key) => $old[$key] ?? '';
$invalid = fn(string $key) => isset($errors[$key]) ? ' is-invalid' : '';
$err     = fn(string $key) => isset($errors[$key]) ? '<div class="invalid-feedback">' . e($errors[$key]) . '</div>' : '';
?>
<section class="container page-head">
    <nav class="breadcrumb-lite mb-2"><a href="<?= url('/') ?>">Home</a> / <?= $isLogin ? 'Login' : 'Register' ?></nav>
</section>

<section class="container pb-5">
    <div class="summary-card mx-auto" style="max-width: 460px;">
        <h1 class="h3 mb-1"><?= $isLogin ? 'Login' : 'Create your account' ?></h1>
        <p class="text-muted mb-4">
            <?= $isLogin ? 'Welcome back. Please sign in to continue.' : 'Register to place orders and track them.' ?>
        </p>

        <?php if (isset($errors['form'])): ?>
            <div class="alert alert-danger py-2 small" role="alert"><?= e($errors['form']) ?></div>
        <?php endif; ?>

        <form method="post" action="<?= url($isLogin ? '/login' : '/register') ?>" novalidate>
            <?= csrf_field() ?>

            <?php if (!$isLogin): ?>
                <div class="mb-3">
                    <label for="name" class="form-label">Full name</label>
                    <input type="text" id="name" name="name" maxlength="100" required autocomplete="name"
                           class="form-control rounded-0<?= $invalid('name') ?>" value="<?= e($val('name')) ?>">
                    <?= $err('name') ?>
                </div>
            <?php endif; ?>

            <div class="mb-3">
                <label for="email" class="form-label">Email</label>
                <input type="email" id="email" name="email" maxlength="150" required autocomplete="email"
                       class="form-control rounded-0<?= $invalid('email') ?>" value="<?= e($val('email')) ?>">
                <?= $err('email') ?>
            </div>

            <?php if (!$isLogin): ?>
                <div class="mb-3">
                    <label for="phone" class="form-label">Phone (optional)</label>
                    <input type="tel" id="phone" name="phone" maxlength="20" autocomplete="tel"
                           class="form-control rounded-0<?= $invalid('phone') ?>" value="<?= e($val('phone')) ?>">
                    <?= $err('phone') ?>
                </div>
            <?php endif; ?>

            <div class="mb-3">
                <label for="password" class="form-label">Password</label>
                <input type="password" id="password" name="password" maxlength="128" required
                       autocomplete="<?= $isLogin ? 'current-password' : 'new-password' ?>"
                       class="form-control rounded-0<?= $invalid('password') ?>">
                <?= $err('password') ?>
                <?php if (!$isLogin): ?>
                    <div class="form-text">At least 8 characters, with letters and numbers.</div>
                <?php endif; ?>
            </div>

            <?php if (!$isLogin): ?>
                <div class="mb-3">
                    <label for="password_confirm" class="form-label">Confirm password</label>
                    <input type="password" id="password_confirm" name="password_confirm" maxlength="128" required
                           autocomplete="new-password" class="form-control rounded-0<?= $invalid('password_confirm') ?>">
                    <?= $err('password_confirm') ?>
                </div>
            <?php endif; ?>

            <button type="submit" class="btn btn-accent w-100 mt-2">
                <?= $isLogin ? 'Login' : 'Create Account' ?>
            </button>
        </form>

        <p class="text-center small mt-3 mb-0">
            <?php if ($isLogin): ?>
                New here? <a href="<?= url('/register') ?>">Create an account</a>
            <?php else: ?>
                Already have an account? <a href="<?= url('/login') ?>">Login</a>
            <?php endif; ?>
        </p>
    </div>
</section>