<?php
$isEdit  = $product !== null;
$action  = $isEdit ? admin_url('/products/' . (int) $product['id'] . '/update') : admin_url('/products');
$val     = fn(string $key, $default = '') => $old[$key] ?? $default;
$invalid = fn(string $key) => isset($errors[$key]) ? ' is-invalid' : '';
$err     = fn(string $key) => isset($errors[$key]) ? '<div class="invalid-feedback d-block">' . e($errors[$key]) . '</div>' : '';
?>
<div class="panel" style="max-width: 900px;">
    <div class="panel-head"><?= $isEdit ? 'Edit Product' : 'New Product' ?></div>

    <form method="post" action="<?= $action ?>" enctype="multipart/form-data" class="p-4" novalidate>
        <?= csrf_field() ?>

        <div class="row g-3">
            <div class="col-md-8">
                <label for="name" class="form-label">Product name <span class="text-danger">*</span></label>
                <input type="text" id="name" name="name" maxlength="200" required
                       class="form-control rounded-0<?= $invalid('name') ?>" value="<?= e($val('name')) ?>">
                <?= $err('name') ?>
            </div>
            <div class="col-md-4">
                <label for="sku" class="form-label">SKU <span class="text-danger">*</span></label>
                <input type="text" id="sku" name="sku" maxlength="50" required
                       class="form-control rounded-0<?= $invalid('sku') ?>" value="<?= e($val('sku')) ?>">
                <?= $err('sku') ?>
            </div>

            <div class="col-md-6">
                <label for="category_id" class="form-label">Category <span class="text-danger">*</span></label>
                <select id="category_id" name="category_id" class="form-select rounded-0<?= $invalid('category_id') ?>">
                    <option value="">Choose a category</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= (int) $c['id'] ?>"
                            <?= (int) $val('category_id', 0) === (int) $c['id'] ? 'selected' : '' ?>>
                            <?= e($c['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?= $err('category_id') ?>
            </div>
            <div class="col-md-6">
                <label for="stock_quantity" class="form-label">Stock quantity <span class="text-danger">*</span></label>
                <input type="number" id="stock_quantity" name="stock_quantity" min="0" max="999999" required
                       class="form-control rounded-0<?= $invalid('stock_quantity') ?>"
                       value="<?= e($val('stock_quantity', 0)) ?>">
                <?= $err('stock_quantity') ?>
            </div>

            <div class="col-md-6">
                <label for="price" class="form-label">Price <span class="text-danger">*</span></label>
                <input type="number" id="price" name="price" min="0.01" step="0.01" required
                       class="form-control rounded-0<?= $invalid('price') ?>" value="<?= e($val('price')) ?>">
                <?= $err('price') ?>
            </div>
            <div class="col-md-6">
                <label for="discount_price" class="form-label">Discount price (optional)</label>
                <input type="number" id="discount_price" name="discount_price" min="0.01" step="0.01"
                       class="form-control rounded-0<?= $invalid('discount_price') ?>" value="<?= e($val('discount_price')) ?>">
                <?= $err('discount_price') ?>
            </div>

            <div class="col-12">
                <label for="short_description" class="form-label">Short description</label>
                <input type="text" id="short_description" name="short_description" maxlength="500"
                       class="form-control rounded-0<?= $invalid('short_description') ?>"
                       value="<?= e($val('short_description')) ?>">
                <?= $err('short_description') ?>
            </div>

            <div class="col-12">
                <label for="description" class="form-label">Full description</label>
                <textarea id="description" name="description" rows="5" maxlength="10000"
                          class="form-control rounded-0<?= $invalid('description') ?>"><?= e($val('description')) ?></textarea>
                <?= $err('description') ?>
            </div>

            <div class="col-12">
                <label for="specs" class="form-label">Specifications</label>
                <textarea id="specs" name="specs" rows="4"
                          class="form-control rounded-0<?= $invalid('specs') ?>"
                          placeholder="One per line, for example:&#10;Colour: Black&#10;Material: Leather"><?= e($val('specs_text')) ?></textarea>
                <?= $err('specs') ?>
            </div>

            <div class="col-12">
                <label class="form-label">Images (JPG, PNG or WEBP, up to 2 MB each, maximum 8)</label>

                <?php if (!empty($images)): ?>
                    <div class="row g-3 mb-3">
                        <?php foreach ($images as $img): ?>
                            <div class="col-6 col-md-3">
                                <div class="border p-2 h-100">
                                    <img src="<?= e(url('uploads/products/' . $img['image_path'])) ?>" alt=""
                                         class="w-100 object-fit-cover mb-2" style="aspect-ratio:1/1">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="primary_image"
                                               id="primary_<?= (int) $img['id'] ?>" value="<?= (int) $img['id'] ?>"
                                               <?= (int) $img['is_primary'] === 1 ? 'checked' : '' ?>>
                                        <label class="form-check-label small" for="primary_<?= (int) $img['id'] ?>">Main image</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="remove_images[]"
                                               id="remove_<?= (int) $img['id'] ?>" value="<?= (int) $img['id'] ?>">
                                        <label class="form-check-label small text-danger" for="remove_<?= (int) $img['id'] ?>">Remove</label>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <input type="file" name="images[]" multiple accept="image/jpeg,image/png,image/webp"
                       class="form-control rounded-0<?= $invalid('images') ?>">
                <div class="form-text">You can select several images at once. The first image becomes the main image if none is chosen.</div>
                <?= $err('images') ?>
            </div>

            <div class="col-12 d-flex flex-wrap gap-4">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" role="switch" id="is_featured" name="is_featured" value="1"
                           <?= (int) $val('is_featured', 0) === 1 ? 'checked' : '' ?>>
                    <label class="form-check-label" for="is_featured">Featured</label>
                </div>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" role="switch" id="is_best_seller" name="is_best_seller" value="1"
                           <?= (int) $val('is_best_seller', 0) === 1 ? 'checked' : '' ?>>
                    <label class="form-check-label" for="is_best_seller">Best seller</label>
                </div>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" role="switch" id="status" name="status" value="1"
                           <?= (int) $val('status', 1) === 1 ? 'checked' : '' ?>>
                    <label class="form-check-label" for="status">Active (visible on the website)</label>
                </div>
            </div>
        </div>

        <div class="d-flex gap-2 mt-4">
            <button type="submit" class="btn btn-dark rounded-0 px-4"><?= $isEdit ? 'Save Changes' : 'Create Product' ?></button>
            <a href="<?= admin_url('/products') ?>" class="btn btn-outline-secondary rounded-0">Cancel</a>
        </div>
    </form>
</div>