<?php
foreach (['success' => 'success', 'error' => 'danger'] as $k => $c):
    $m = flash($k);
    if ($m): ?>
        <div class="alert alert-<?= $c ?> alert-dismissible fade show" role="alert"><?= e($m) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>
    <?php endif;
endforeach;
?>
<form method="post" action="<?= admin_url('/settings') ?>" enctype="multipart/form-data" novalidate style="max-width: 900px;">
    <?= csrf_field() ?>

    <?php foreach ($groups as $group => $items): ?>
        <div class="panel mb-3">
            <div class="panel-head"><?= e($group) ?></div>
            <div class="p-3"><div class="row g-3">
                <?php foreach ($items as $key => $meta):
                    [$label, $type] = $meta;
                    $v   = $old[$key] ?? ($values[$key] ?? '');
                    $inv = isset($errors[$key]) ? ' is-invalid' : '';
                    ?>
                    <div class="<?= $type === 'textarea' ? 'col-12' : 'col-md-6' ?>">
                        <?php if ($type === 'checkbox'): ?>
                            <div class="form-check form-switch mt-4">
                                <input class="form-check-input" type="checkbox" role="switch" id="<?= e($key) ?>" name="<?= e($key) ?>" value="1"
                                       <?= ($v === '' || $v === '1') ? 'checked' : '' ?>>
                                <label class="form-check-label" for="<?= e($key) ?>"><?= e($label) ?></label>
                            </div>
                            <div class="form-text">Turn off to show a "maintenance" message to customers. Admin still works.</div>
                        <?php else: ?>
                            <label for="<?= e($key) ?>" class="form-label"><?= e($label) ?></label>
                            <?php if ($type === 'textarea'): ?>
                                <textarea id="<?= e($key) ?>" name="<?= e($key) ?>" rows="3" class="form-control rounded-0<?= $inv ?>"><?= e($v) ?></textarea>
                            <?php else: ?>
                                <input type="<?= $type === 'number' ? 'number' : 'text' ?>" id="<?= e($key) ?>" name="<?= e($key) ?>"
                                       class="form-control rounded-0<?= $inv ?>" value="<?= e($v) ?>">
                            <?php endif; ?>
                        <?php endif; ?>
                        <?php if (isset($errors[$key])): ?><div class="invalid-feedback d-block"><?= e($errors[$key]) ?></div><?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div></div>
        </div>
    <?php endforeach; ?>

    <div class="panel mb-3">
        <div class="panel-head">Logo and favicon</div>
        <div class="p-3"><div class="row g-3">
            <?php foreach ($images as $key => $label): ?>
                <div class="col-md-6">
                    <label for="<?= e($key) ?>" class="form-label"><?= e($label) ?> (JPG, PNG or WEBP)</label>
                    <?php if (!empty($values[$key])): ?>
                        <div class="d-flex align-items-center gap-3 mb-2">
                            <img src="<?= e(url('uploads/settings/' . $values[$key])) ?>" alt="" height="48" class="border p-1">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="remove_<?= e($key) ?>" name="remove_<?= e($key) ?>" value="1">
                                <label class="form-check-label" for="remove_<?= e($key) ?>">Remove</label>
                            </div>
                        </div>
                    <?php endif; ?>
                    <input type="file" id="<?= e($key) ?>" name="<?= e($key) ?>" accept="image/jpeg,image/png,image/webp"
                           class="form-control rounded-0<?= isset($errors[$key]) ? ' is-invalid' : '' ?>">
                    <?php if (isset($errors[$key])): ?><div class="invalid-feedback d-block"><?= e($errors[$key]) ?></div><?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div></div>
    </div>

    <button type="submit" class="btn btn-dark rounded-0 px-4">Save settings</button>
</form>