<div class="d-flex justify-content-between align-items-end mb-3">
    <div>
        <h4 class="mb-0">Good day, <?= e(explode(' ', $currentUser['full_name'])[0]) ?></h4>
        <div class="text-muted-small">Live overview for <?= e(date('F j, Y')) ?></div>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= e(site_url('pos')) ?>" class="btn btn-primary btn-sm">Open POS</a>
        <a href="<?= e(site_url('shifts')) ?>" class="btn btn-outline-primary btn-sm">Shifts</a>
    </div>
</div>

<div class="row g-3">
    <div class="col-md-3">
        <div class="card stat-card p-3">
            <div class="stat-label">Net sales today</div>
            <div class="stat-value"><?= e(money($salesToday)) ?></div>
            <div class="text-muted-small">Approved refunds already deducted</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card p-3">
            <div class="stat-label">Completed orders</div>
            <div class="stat-value"><?= (int) $ordersToday ?></div>
            <div class="text-muted-small"><?= (int) $pendingOrders ?> still in the queue</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card p-3">
            <div class="stat-label">Low stock alerts</div>
            <div class="stat-value <?= count($lowStock) > 0 ? 'text-danger' : '' ?>"><?= count($lowStock) ?></div>
            <div class="text-muted-small">Against today's threshold</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card p-3">
            <div class="stat-label">Current shift</div>
            <div class="stat-value" style="font-size:18px"><?= ! empty($activeShift) ? 'Open' : 'Not started' ?></div>
            <div class="text-muted-small"><?= ! empty($activeShift) ? 'Float ' . e(money($activeShift['opening_float'])) : 'Clock in before checkout' ?></div>
        </div>
    </div>
</div>

<div class="row g-3 mt-1">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Recent orders</span>
                <a href="<?= e(site_url('pos/orders')) ?>" class="small">View queue</a>
            </div>
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead><tr><th>Order</th><th>Customer</th><th>Type</th><th>Status</th><th class="text-end">Total</th></tr></thead>
                    <tbody>
                    <?php foreach ($recentOrders as $order): ?>
                        <tr>
                            <td><a href="<?= e(site_url('pos/receipt/' . $order['id'])) ?>"><?= e($order['order_no']) ?></a></td>
                            <td><?= e($order['customer_name'] ?? 'Walk-in') ?></td>
                            <td><?= e(str_replace('_', ' ', $order['order_type'])) ?></td>
                            <td><?= status_badge($order['status']) ?></td>
                            <td class="text-end"><?= e(money($order['total'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($recentOrders === []): ?><tr><td colspan="5" class="text-muted">No orders yet.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card mb-3">
            <div class="card-header">Top drinks today</div>
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead><tr><th>Drink</th><th class="text-end">Qty</th><th class="text-end">Revenue</th></tr></thead>
                    <tbody>
                    <?php foreach ($topDrinks as $drink): ?>
                        <tr>
                            <td><?= e($drink['product_name']) ?></td>
                            <td class="text-end"><?= (int) $drink['qty'] ?></td>
                            <td class="text-end"><?= e(money($drink['revenue'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($topDrinks === []): ?><tr><td colspan="3" class="text-muted">No sales recorded today.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-header">Low stock</div>
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead><tr><th>Ingredient</th><th class="text-end">Remaining</th><th class="text-end">Threshold</th></tr></thead>
                    <tbody>
                    <?php foreach ($lowStock as $row): ?>
                        <tr>
                            <td><?= e($row['name']) ?></td>
                            <td class="text-end text-danger"><?= e(rtrim(rtrim(number_format((float) $row['current_qty'], 3), '0'), '.')) ?> <?= e($row['unit']) ?></td>
                            <td class="text-end"><?= e($row['low_stock_threshold']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($lowStock === []): ?><tr><td colspan="3" class="text-muted">All ingredients are above threshold.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
