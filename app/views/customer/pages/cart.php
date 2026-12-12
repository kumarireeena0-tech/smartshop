<section class="container page-head">
    <nav class="breadcrumb-lite mb-2"><a href="<?= url('/') ?>">Home</a> / Cart</nav>
    <h1 class="h2 mb-0">Shopping Cart</h1>
</section>

<section class="container pb-4">

    <?php foreach (['success' => 'success', 'error' => 'danger'] as $key => $class): ?>
        <?php $message = flash($key); ?>
        <?php if ($message): ?>
            <div class="alert alert-<?= $class ?> alert-dismissible fade show" role="alert">
                <?= e($message) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
    <?php endforeach; ?>

    <?php foreach ($cart['notes'] as $note): ?>
        <div class="alert alert-warning py-2 small"><?= e($note) ?></div>
    <?php endforeach; ?>

    <?php if (empty($cart['items'])): ?>
        <div class="empty-state">
            <i class="bi bi-bag"></i>
            <h2 class="h5 mt-2">Your cart is empty</h2>
            <p class="text-muted mb-3">Browse our products and add something you like.</p>
            <a href="<?= url('/products') ?>" class="btn btn-accent">Continue shopping</a>
        </div>
    <?php else: ?>
        <div class="row g-4">

            <div class="col-lg-8">
                <div class="table-responsive bg-white border">
                    <table class="table align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Product</th>
                                <th>Price</th>
                                <th>Quantity</th>
                                <th class="text-end">Total</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($cart['items'] as $it): ?>
                                <?php $img = !empty($it['image']) ? url('uploads/products/' . $it['image']) : asset('customer/images/placeholder.svg'); ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-3">
                                            <img src="<?= e($img) ?>" alt="" class="cart-thumb">
                                            <div>
                                                <a href="<?= e(url('/product/' . $it['slug'])) ?>" class="fw-semibold text-decoration-none text-dark">
                                                    <?= e($it['name']) ?>
                                                </a>
                                                <div class="small text-muted">SKU: <?= e($it['sku']) ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-nowrap"><?= e(money($it['unit_price'])) ?></td>
                                    <td>
                                        <form method="post" action="<?= url('/cart/update') ?>" class="d-flex gap-1">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="product_id" value="<?= (int) $it['id'] ?>">
                                            <input type="number" name="quantity" value="<?= (int) $it['qty'] ?>"
                                                   min="1" max="<?= (int) $it['max'] ?>"
                                                   class="form-control form-control-sm rounded-0 cart-qty" aria-label="Quantity">
                                            <button type="submit" class="btn btn-sm btn-outline-dark rounded-0">Update</button>
                                        </form>
                                    </td>
                                    <td class="text-end text-nowrap fw-semibold"><?= e(money($it['line_total'])) ?></td>
                                    <td class="text-end">
                                        <form method="post" action="<?= url('/cart/remove') ?>">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="product_id" value="<?= (int) $it['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-link text-danger" aria-label="Remove item">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <a href="<?= url('/products') ?>" class="btn btn-link ps-0 mt-2">&larr; Continue shopping</a>
            </div>

            <div class="col-lg-4">
                <div class="summary-card">
                    <h2 class="h5 mb-3">Order Summary</h2>

                    <div class="summary-row">
                        <span>Items</span>
                        <span><?= (int) $cart['count'] ?></span>
                    </div>
                    <div class="summary-row">
                        <span>Subtotal</span>
                        <span><?= e(money($cart['subtotal'])) ?></span>
                    </div>
                    <div class="summary-row">
                        <span>Estimated delivery</span>
                        <span>
                            <?php if (!$cart['has_rule']): ?>
                                At checkout
                            <?php elseif ($cart['delivery'] > 0): ?>
                                <?= e(money($cart['delivery'])) ?>
                            <?php else: ?>
                                <span class="text-success">Free</span>
                            <?php endif; ?>
                        </span>
                    </div>

                    <?php if ($cart['free_from'] !== null && $cart['subtotal'] < $cart['free_from']): ?>
                        <div class="small text-muted mb-2">
                            Add <?= e(money($cart['free_from'] - $cart['subtotal'])) ?> more for free delivery.
                        </div>
                    <?php endif; ?>

                    <div class="summary-row summary-total">
                        <span>Total</span>
                        <span><?= e(money($cart['total'])) ?></span>
                    </div>

                    <div class="small text-muted mb-3">
                        The final delivery charge is calculated at checkout based on your city.
                    </div>

                    <?php if ($cart['min_order'] > $cart['subtotal']): ?>
                        <div class="alert alert-warning py-2 small">
                            The minimum order amount is <?= e(money($cart['min_order'])) ?>.
                        </div>
                        <span class="btn btn-accent w-100 disabled">Proceed to Checkout</span>
                    <?php else: ?>
                        <a href="<?= url('/checkout') ?>" class="btn btn-accent w-100">Proceed to Checkout</a>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    <?php endif; ?>
</section>