<?php foreach (['success' => 'success', 'error' => 'danger'] as $key => $class): ?>
    <?php $message = flash($key); ?>
    <?php if ($message): ?>
        <div class="alert alert-<?= $class ?> alert-dismissible fade show" role="alert">
            <?= e($message) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
<?php endforeach; ?>