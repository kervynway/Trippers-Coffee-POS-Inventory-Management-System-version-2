<?php foreach ($sizes as $size): ?>
    <span class="size-option d-none" data-size-id="<?= (int) $size['id'] ?>" data-product-id="<?= (int) $size['product_id'] ?>" data-size-name="<?= e($size['name']) ?>" data-adjustment="<?= e($size['price_adjustment']) ?>" data-default="<?= (int) $size['is_default'] ?>"></span>
<?php endforeach; ?>
<?php foreach ($addons as $addon): ?>
    <input class="addon-option d-none" type="checkbox" value="<?= (int) $addon['id'] ?>" data-name="<?= e($addon['name']) ?>" data-price="<?= e($addon['price']) ?>">
<?php endforeach; ?>

<div class="pos-screen">
<div id="posMessage" class="alert d-none"></div>

<?php if (empty($activeShift)): ?>
    <div class="alert alert-warning">No open shift. <a href="<?= e(site_url('shifts')) ?>">Clock in</a> before taking payment.</div>
<?php endif; ?>

<div class="d-flex justify-content-between align-items-end mb-3">
    <div>
        <h4 class="mb-0">Point of Sale</h4>
        <div class="text-muted-small">Walk-in counter and social media delivery orders</div>
    </div>
    <a href="<?= e(site_url('pos/orders')) ?>" class="btn btn-outline-primary btn-sm">Order queue (<?= count($activeOrders) ?>)</a>
</div>

<div class="row g-3 pos-workspace">
    <div class="col-xl-8 pos-menu-pane">
        <div class="pos-menu-scroll">
        <div class="card mb-3">
            <div class="card-body d-flex flex-wrap gap-2">
                <button class="btn btn-sm btn-primary category-filter active" data-category="all">All drinks</button>
                <?php foreach ($groupedProducts as $group): ?>
                    <button class="btn btn-sm btn-outline-secondary category-filter" data-category="<?= e($group['category']) ?>"><?= e($group['category']) ?></button>
                <?php endforeach; ?>
            </div>
        </div>

        <?php foreach ($groupedProducts as $group): ?>
            <h6 class="mt-3 mb-2"><?= e($group['category']) ?></h6>
            <div class="row g-2">
                <?php foreach ($group['products'] as $product): ?>
                    <div class="col-6 col-md-4 col-lg-3 col-product">
                        <div class="product-tile p-3" data-product-id="<?= (int) $product['id'] ?>" data-name="<?= e($product['name']) ?>" data-price="<?= e($product['base_price']) ?>" data-category="<?= e($product['category_name']) ?>">
                            <?php if (! empty($product['image_path'])): ?>
                                <img class="product-image" src="<?= e(site_url('product-image/' . rawurlencode($product['image_path']))) ?>" alt="<?= e($product['name']) ?>" loading="lazy">
                            <?php else: ?>
                                <div class="product-image-placeholder" aria-label="No product photo">No photo</div>
                            <?php endif; ?>
                            <div class="product-name"><?= e($product['name']) ?></div>
                            <div class="text-muted-small mb-2"><?= e($product['description']) ?></div>
                            <div class="product-price"><?= e(money($product['base_price'])) ?></div>
                            <div class="text-muted-small">Tap to choose size or temperature</div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
        </div>
    </div>

    <div class="col-xl-4 pos-order-pane">
        <div class="pos-order-scroll">
        <div class="card pos-order-card">
            <div class="card-header">Current order</div>
            <div class="card-body">
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label" for="orderType">Order type</label>
                        <select class="form-select" id="orderType">
                            <option value="dine_in">Dine-in</option>
                            <option value="takeout">Takeout</option>
                            <option value="delivery">Social media delivery</option>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label" for="discountCode">Promotion</label>
                        <select class="form-select" id="discountCode">
                            <option value="">No discount</option>
                            <?php foreach ($discounts as $discount): ?>
                                <option value="<?= e($discount['code']) ?>" data-type="<?= e($discount['discount_type']) ?>" data-value="<?= e($discount['value']) ?>" data-requires="<?= (int) $discount['requires_id'] ?>"><?= e($discount['label']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="d-none mb-2" id="idVerifiedBox">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="idVerified">
                        <label class="form-check-label small" for="idVerified">Valid ID verified for senior / PWD discount</label>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label" for="customerSearch">Loyalty lookup</label>
                    <input class="form-control" id="customerSearch" placeholder="Phone, name, or @handle">
                    <input type="hidden" id="customerId">
                    <div id="customerResults" class="list-group mt-1"></div>
                    <div class="text-muted-small mt-1" id="customerLoyalty">No customer linked</div>
                </div>

                <div class="row g-2">
                    <div class="col-6"><input class="form-control form-control-sm" id="customerName" placeholder="Customer name"></div>
                    <div class="col-6"><input class="form-control form-control-sm" id="customerPhone" placeholder="Contact number"></div>
                    <div class="col-6"><input class="form-control form-control-sm" id="socialHandle" placeholder="@social handle"></div>
                    <div class="col-6"><input class="form-control form-control-sm" id="deliveryFee" type="number" step="0.01" min="0" value="0" placeholder="Delivery fee"></div>
                </div>

                <div class="d-none mt-2" id="deliveryFields">
                    <textarea class="form-control form-control-sm" id="deliveryAddress" rows="2" placeholder="Delivery address"></textarea>
                </div>

                <hr>
                <div id="cartItems"></div>
                <hr>

                <div class="d-flex justify-content-between"><span>Subtotal</span><span id="cartSubtotal">₱0.00</span></div>
                <div class="d-flex justify-content-between text-muted-small"><span>Promotion</span><span id="cartDiscount">−₱0.00</span></div>
                <div class="d-flex justify-content-between text-muted-small"><span>5-signature reward</span><span id="cartLoyalty">−₱0.00</span></div>
                <div class="d-flex justify-content-between text-muted-small"><span>Delivery fee</span><span id="cartDelivery">₱0.00</span></div>
                <div class="d-flex justify-content-between cart-total mt-2"><span>Total</span><span id="cartTotal">₱0.00</span></div>
                <input type="hidden" id="orderTotal">

                <textarea class="form-control form-control-sm mt-3" id="orderNotes" rows="2" placeholder="Order notes"></textarea>

                <div class="d-grid gap-2 mt-3">
                    <button class="btn btn-outline-primary" id="holdOrder">Hold order</button>
                    <button class="btn btn-primary" id="payComplete">Pay & complete</button>
                </div>
            </div>
        </div>

        </div>
    </div>
</div>
</div>

<div class="modal fade" id="customizeModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Customize <span id="customProductName"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="customProductId">
                <div class="row g-3">
                    <div class="col-6">
                        <label class="form-label" for="customSize">Size / temperature</label>
                        <select class="form-select" id="customSize"></select>
                    </div>
                    <div class="col-6">
                        <label class="form-label" for="customQuantity">Quantity</label>
                        <input class="form-control" id="customQuantity" type="number" min="1" value="1">
                    </div>
                </div>
                <div class="mt-3">
                    <label class="form-label">Add-ons</label>
                    <div id="customAddons" class="row g-1"></div>
                </div>
                <div class="mt-3 d-none" id="customFlavorBox">
                    <label class="form-label" for="customFlavor">Fruit soda flavour</label>
                    <select class="form-select" id="customFlavor">
                        <option value="">Choose a flavour</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-primary" id="addCustomItem">Add to order</button>
            </div>
        </div>
    </div>
</div>

<?= view('pos/_payment_modal') ?>
