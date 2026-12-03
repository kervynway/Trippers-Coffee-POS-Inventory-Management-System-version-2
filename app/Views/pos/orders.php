<div id="posMessage" class="alert d-none"></div>

<div class="d-flex justify-content-between align-items-end mb-3">
    <div>
        <h4 class="mb-0">Order Queue</h4>
        <div class="text-muted-small">Edit or cancel before completion; stock moves only on finalize.</div>
    </div>
    <a href="<?= e(site_url('pos')) ?>" class="btn btn-primary btn-sm">New order</a>
</div>

<div class="card mb-3">
    <div class="card-header">Active orders</div>
    <div class="table-responsive">
        <table class="table mb-0 align-middle">
            <thead><tr><th>Order</th><th>Type</th><th>Customer</th><th>Status</th><th class="text-end">Total</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($activeOrders as $order): ?>
                <tr>
                    <td><strong><?= e($order['order_no']) ?></strong><div class="text-muted-small"><?= e(date('h:i A', strtotime($order['created_at']))) ?></div></td>
                    <td><?= e(str_replace('_', ' ', $order['order_type'])) ?></td>
                    <td><?= e($order['customer_name'] ?? $order['loyalty_name'] ?? 'Walk-in') ?></td>
                    <td>
                        <?= status_badge($order['status']) ?>
                        <?php if (! empty($order['payment_failure_reason'])): ?>
                            <div class="text-danger text-muted-small mt-1">Payment issue: <?= e($order['payment_failure_reason']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td class="text-end"><?= e(money($order['total'])) ?></td>
                    <td class="text-end">
                        <a class="btn btn-sm btn-outline-primary" href="<?= e(site_url('pos?edit=' . $order['id'])) ?>">Edit</a>
                        <?php if ($order['status'] === 'pending'): ?>
                            <button class="btn btn-sm btn-outline-info" data-status-order="<?= (int) $order['id'] ?>" data-status="preparing">Prepare</button>
                        <?php endif; ?>
                        <?php if (in_array($order['status'], ['pending', 'preparing'], true)): ?>
                            <button class="btn btn-sm btn-outline-primary" data-status-order="<?= (int) $order['id'] ?>" data-status="ready">Ready</button>
                        <?php endif; ?>
                        <button class="btn btn-sm btn-success" data-finalize-order="<?= (int) $order['id'] ?>" data-total="<?= e($order['total']) ?>">Payment</button>
                        <button class="btn btn-sm btn-outline-danger" data-cancel-order="<?= (int) $order['id'] ?>">Cancel</button>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if ($activeOrders === []): ?><tr><td colspan="6" class="text-muted">No active orders.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <div class="card-header">Recently completed / cancelled</div>
    <div class="table-responsive">
        <table class="table mb-0">
            <thead><tr><th>Order</th><th>Customer</th><th>Payment</th><th>Status</th><th class="text-end">Total</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($recentOrders as $order): ?>
                <tr>
                    <td><?= e($order['order_no']) ?></td>
                    <td><?= e($order['customer_name'] ?? 'Walk-in') ?></td>
                    <td><?= e(strtoupper($order['payment_method'] ?? '—')) ?></td>
                    <td>
                        <?= status_badge($order['status']) ?>
                        <?php if ($order['status'] === 'cancelled' && ! empty($order['cancellation_reason'])): ?>
                            <div class="text-muted-small mt-1">Reason: <?= e($order['cancellation_reason']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td class="text-end"><?= e(money($order['total'])) ?></td>
                    <td><?php if ($order['status'] === 'completed'): ?><a class="btn btn-sm btn-link" href="<?= e(site_url('pos/receipt/' . $order['id'])) ?>">Receipt</a><?php endif; ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if ($recentOrders === []): ?><tr><td colspan="6" class="text-muted">No recent completed or cancelled orders.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?= view('pos/_payment_modal') ?>
