<?php
$isEdit  = $category !== null;
$action  = $isEdit ? admin_url('/categories/' . (int) $category['id'] . '/update') : admin_url('/categories');
$val     = fn(string $key, $default = '') => $old[$key] ?? $default;
$invalid = fn(string $key) => isset($errors[$key]) ? ' is-invalid' : '';
$err     = fn(string $key) => isset($errors[$key]) ? '<div class="invalid-feedback">' . e($errors[$key]) . '</div>' : '';
?>
<div class="panel" style="max-width: 760px;">
    <div class="panel-head"><?= $isEdit ? 'Edit Category' : 'New Category' ?></div>

    <form method="post" action="<?= $action ?>" enctype="multipart/form-data" class="p-4" novalidate>
        <?= csrf_field() ?>

        <div class="mb-3">
            <label for="name" class="form-label">Name <span class="text-danger">*</span></label>
            <input type="text" id="name" name="name" maxlength="100" required
                   class="form-control rounded-0<?= $invalid('name') ?>" value="<?= e($val('name')) ?>">
            <?= $err('name') ?>
        </div>

        <div class="mb-3">
            <label for="parent_id" class="form-label">Parent category</label>
            <select id="parent_id" name="parent_id" class="form-select rounded-0<?= $invalid('parent_id') ?>">
                <option value="">None (top-level category)</option>
                <?php foreach ($parents as $p): ?>
                    <option value="<?= (int) $p['id'] ?>"
                        <?= (int) $val('parent_id', 0) === (int) $p['id'] ? 'selected' : '' ?>>
                        <?= e($p['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?= $err('parent_id') ?>
        </div>

        <div class="mb-3">
            <label for="description" class="form-label">Description</label>
            <textarea id="description" name="description" rows="3" maxlength="1000"
                      class="form-control rounded-0<?= $invalid('description') ?>"><?= e($val('description')) ?></textarea>
            <?= $err('description') ?>
        </div>

        <div class="mb-3">
            <label for="image" class="form-label">Image (JPG, PNG or WEBP, up to 2 MB)</label>

            <?php if ($isEdit && !empty($category['image'])): ?>
                <div class="d-flex align-items-center gap-3 mb-2">
                    <img src="<?= e(url('uploads/categories/' . $category['image'])) ?>" alt=""
                         width="64" height="64" class="object-fit-cover border">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="remove_image" name="remove_image" value="1">
                        <label class="form-check-label" for="remove_image">Remove current image</label>
                    </div>
                </div>
            <?php endif; ?>

            <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp"
                   class="form-control rounded-0<?= $invalid('image') ?>">
            <?= $err('image') ?>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-sm-6">
                <label for="display_order" class="form-label">Display order</label>
                <input type="number" id="display_order" name="display_order" min="0" max="9999"
                       class="form-control rounded-0" value="<?= (int) $val('display_order', 0) ?>">
                <div class="form-text">Smaller numbers appear first.</div>
            </div>
            <div class="col-sm-6 d-flex align-items-end">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" role="switch" id="status" name="status" value="1"
                           <?= (int) $val('status', 1) === 1 ? 'checked' : '' ?>>
                    <label class="form-check-label" for="status">Active (visible on the website)</label>
                </div>
            </div>
        </div>

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-dark rounded-0 px-4">
                <?= $isEdit ? 'Save Changes' : 'Create Category' ?>
            </button>
            <a href="<?= admin_url('/categories') ?>" class="btn btn-outline-secondary rounded-0">Cancel</a>
        </div>
    </form>
</div>