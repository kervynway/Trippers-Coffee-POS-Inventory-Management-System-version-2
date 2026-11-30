<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= e(site_url('assets/css/app.css') . '?v=' . filemtime(FCPATH . 'assets/css/app.css')) ?>" rel="stylesheet">
</head>
<body>
<div class="container py-4" style="max-width:640px">
    <div class="card p-4">
        <div class="text-center mb-4">
            <div class="brand-mark" style="margin:0 auto 10px">T</div>
            <h4 class="mb-0">Trippers Coffee</h4>
            <div class="text-muted-small">Batangas · Official E-Receipt</div>
        </div>

        <div class="row small mb-3">
            <div class="col-6"><div class="text-muted-small">Order no.</div><strong><?= e($order['order_no']) ?></strong></div>
            <div class="col-6 text-end"><div class="text-muted-small">Date</div><strong><?= e(date('M j, Y h:i A', strtotime($order['completed_at'] ?? $order['created_at']))) ?></strong></div>
            <div class="col-6 mt-2"><div class="text-muted-small">Order type</div><strong><?= e(str_replace('_', ' ', $order['order_type'])) ?></strong></div>
            <div class="col-6 mt-2 text-end"><div class="text-muted-small">Cashier</div><strong><?= e($currentUser['full_name']) ?></strong></div>
            <?php if (! empty($order['customer_name'])): ?>
                <div class="col-12 mt-2"><div class="text-muted-small">Customer</div><strong><?= e($order['customer_name']) ?></strong></div>
            <?php endif; ?>
        </div>

        <table class="table table-sm">
            <thead><tr><th>Item</th><th class="text-center">Qty</th><th class="text-end">Amount</th></tr></thead>
            <tbody>
            <?php foreach ($items as $item): ?>
                <tr>
                    <td>
                        <?= e($item['product_name']) ?> <span class="text-muted-small">(<?= e($item['size_name']) ?>)</span>
                        <?php foreach ($item['addons'] as $addon): ?>
                            <div class="text-muted-small">+ <?= e($addon['addon_name']) ?></div>
                        <?php endforeach; ?>
                    </td>
                    <td class="text-center"><?= (int) $item['quantity'] ?></td>
                    <td class="text-end"><?= e(money($item['line_total'])) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>

        <div class="ms-auto" style="max-width:260px">
            <div class="d-flex justify-content-between small"><span>Subtotal</span><span><?= e(money($order['subtotal'])) ?></span></div>
            <div class="d-flex justify-content-between small text-muted-small"><span>Discount</span><span>−<?= e(money($order['discount_amount'])) ?></span></div>
            <div class="d-flex justify-content-between small text-muted-small"><span>Loyalty reward</span><span>−<?= e(money($order['loyalty_discount'])) ?></span></div>
            <div class="d-flex justify-content-between small text-muted-small"><span>Delivery fee</span><span><?= e(money($order['delivery_fee'])) ?></span></div>
            <div class="d-flex justify-content-between h5 mt-2"><span>Total</span><span><?= e(money($order['total'])) ?></span></div>
            <?php if (! empty($order['payment_method'])): ?>
                <div class="d-flex justify-content-between small"><span>Paid by</span><span><?= e(strtoupper($order['payment_method'])) ?></span></div>
                <?php if (! empty($order['payment_reference'])): ?>
                    <div class="d-flex justify-content-between small"><span>Reference</span><span><?= e($order['payment_reference']) ?></span></div>
                <?php endif; ?>
                <?php if ($order['payment_method'] === 'cash'): ?>
                    <div class="d-flex justify-content-between small"><span>Tendered</span><span><?= e(money($order['amount_tendered'])) ?></span></div>
                    <div class="d-flex justify-content-between small"><span>Change</span><span><?= e(money($order['change_amount'])) ?></span></div>
                <?php endif; ?>
            <?php endif; ?>
        </div>

        <?php if ((float) $order['loyalty_discount'] > 0): ?>
            <div class="alert alert-success small mt-3 mb-0">Five-signature loyalty reward applied. Thank you!</div>
        <?php endif; ?>

        <hr>
        <div class="text-center text-muted-small">Thank you for choosing Trippers Coffee.</div>

        <div class="no-print d-flex flex-column flex-sm-row gap-2 mt-4">
            <a class="btn btn-outline-primary flex-fill" href="<?= e(site_url('pos/orders')) ?>">Back to order queue</a>
            <button class="btn btn-primary" data-print>Print receipt</button>
        </div>
    </div>
</div>
<script>
    document.querySelector('[data-print]')?.addEventListener('click', () => window.print());
</script>
</body>
</html>
