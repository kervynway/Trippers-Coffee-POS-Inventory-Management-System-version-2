<?php $query = http_build_query(['start' => $start, 'end' => $end]); ?>
<div class="d-flex justify-content-between align-items-end mb-3">
    <div><h4 class="mb-0">End-of-Day Reports</h4><div class="text-muted-small">Sales, payments, shifts, stock, and local backup.</div></div>
    <form class="d-flex gap-2" method="get" action="<?= e(site_url('admin/reports')) ?>">
        <input class="form-control form-control-sm" type="date" name="start" value="<?= e($start) ?>">
        <input class="form-control form-control-sm" type="date" name="end" value="<?= e($end) ?>">
        <button class="btn btn-sm btn-primary">Apply</button>
    </form>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-3"><div class="card stat-card p-3"><div class="stat-label">Gross sales</div><div class="stat-value"><?= e(money($grossSales)) ?></div></div></div>
    <div class="col-md-3"><div class="card stat-card p-3"><div class="stat-label">Approved refunds</div><div class="stat-value text-danger"><?= e(money($refundTotal)) ?></div></div></div>
    <div class="col-md-3"><div class="card stat-card p-3"><div class="stat-label">Net sales</div><div class="stat-value"><?= e(money($netSales)) ?></div></div></div>
    <div class="col-md-3"><div class="card stat-card p-3"><div class="stat-label">Completed orders</div><div class="stat-value"><?= (int) $orderCount ?></div></div></div>
</div>

<div class="card mb-3">
    <div class="card-header d-flex flex-wrap gap-2 align-items-center">
        <span class="me-auto">Export & print</span>
        <a class="btn btn-sm btn-outline-primary" href="<?= e(site_url('admin/reports/print?' . $query)) ?>">Print report</a>
        <a class="btn btn-sm btn-outline-secondary" href="<?= e(site_url('admin/reports/csv/sales?' . $query)) ?>">Sales CSV</a>
        <a class="btn btn-sm btn-outline-secondary" href="<?= e(site_url('admin/reports/csv/drinks?' . $query)) ?>">Drinks CSV</a>
        <a class="btn btn-sm btn-outline-secondary" href="<?= e(site_url('admin/reports/csv/inventory?' . $query)) ?>">Inventory CSV</a>
        <a class="btn btn-sm btn-outline-secondary" href="<?= e(site_url('admin/reports/csv/shifts?' . $query)) ?>">Shifts CSV</a>
        <a class="btn btn-sm btn-outline-secondary" href="<?= e(site_url('admin/reports/csv/refunds?' . $query)) ?>">Refunds CSV</a>
        <a class="btn btn-sm btn-primary" href="<?= e(site_url('admin/reports/backup')) ?>">Download SQL backup</a>
    </div>
    <div class="card-body small">
        Restore guidance: stop Apache/MySQL, replace the XAMPP <code>mysql/data/trippers_coffee_pos</code> folder with the
        backed-up copy, then restart. Or import this dump through phpMyAdmin after creating an empty database.
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card mb-3">
            <div class="card-header">Payment method breakdown</div>
            <div class="table-responsive"><table class="table mb-0">
                <thead><tr><th>Method</th><th class="text-end">Orders</th><th class="text-end">Revenue</th></tr></thead>
                <tbody>
                <?php foreach ($payments as $payment): ?>
                    <tr><td><?= e(strtoupper($payment['method'])) ?></td><td class="text-end"><?= (int) $payment['orders'] ?></td><td class="text-end"><?= e(money($payment['revenue'])) ?></td></tr>
                <?php endforeach; ?>
                <?php if ($payments === []): ?><tr><td colspan="3" class="text-muted">No payments in range.</td></tr><?php endif; ?>
                </tbody>
            </table></div>
        </div>

        <div class="card">
            <div class="card-header">Top-selling drinks</div>
            <div class="table-responsive"><table class="table mb-0">
                <thead><tr><th>Drink</th><th class="text-end">Qty</th><th class="text-end">Revenue</th></tr></thead>
                <tbody>
                <?php foreach ($topDrinks as $drink): ?>
                    <tr><td><?= e($drink['product_name']) ?></td><td class="text-end"><?= (int) $drink['qty'] ?></td><td class="text-end"><?= e(money($drink['revenue'])) ?></td></tr>
                <?php endforeach; ?>
                <?php if ($topDrinks === []): ?><tr><td colspan="3" class="text-muted">No drink sales in range.</td></tr><?php endif; ?>
                </tbody>
            </table></div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card mb-3">
            <div class="card-header">Shift reconciliation</div>
            <div class="table-responsive"><table class="table mb-0">
                <thead><tr><th>Cashier</th><th>Sales</th><th>Expected</th><th>Counted</th><th>Variance</th></tr></thead>
                <tbody>
                <?php foreach ($shifts as $shift): ?>
                    <tr>
                        <td><?= e($shift['cashier_name']) ?></td>
                        <td><?= e(money($shift['sales_total'])) ?></td>
                        <td><?= e(money($shift['expected_cash'])) ?></td>
                        <td><?= e(money($shift['closing_count'])) ?></td>
                        <td class="<?= (float) $shift['variance'] < 0 ? 'text-danger' : 'text-success' ?>"><?= e(money($shift['variance'])) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if ($shifts === []): ?><tr><td colspan="5" class="text-muted">No closed shifts in range.</td></tr><?php endif; ?>
                </tbody>
            </table></div>
        </div>

        <div class="card">
            <div class="card-header">Remaining & wasted 1-day stock</div>
            <div class="table-responsive"><table class="table mb-0">
                <thead><tr><th>Date</th><th>Ingredient</th><th class="text-end">Opening</th><th class="text-end">Remaining</th><th class="text-end">Waste</th></tr></thead>
                <tbody>
                <?php foreach ($stock as $row): ?>
                    <tr>
                        <td><?= e($row['stock_date']) ?></td>
                        <td><?= e($row['name']) ?></td>
                        <td class="text-end"><?= e($row['opening_qty']) ?></td>
                        <td class="text-end <?= (float) $row['current_qty'] <= (float) $row['low_stock_threshold'] ? 'text-danger' : '' ?>"><?= e($row['current_qty']) ?></td>
                        <td class="text-end"><?= e($row['waste']) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if ($stock === []): ?><tr><td colspan="5" class="text-muted">No stock records in range.</td></tr><?php endif; ?>
                </tbody>
            </table></div>
        </div>
    </div>
</div>

<div class="card mt-3">
    <div class="card-header">Refund activity</div>
    <div class="table-responsive"><table class="table mb-0">
        <thead><tr><th>Number</th><th>Order</th><th>Type</th><th class="text-end">Amount</th><th>Status</th><th>Reason</th></tr></thead>
        <tbody>
        <?php foreach ($refunds as $refund): ?>
            <tr>
                <td><?= e($refund['refund_no']) ?></td><td><?= e($refund['order_no']) ?></td>
                <td><?= e(ucfirst($refund['refund_type'])) ?></td><td class="text-end"><?= e(money($refund['amount'])) ?></td>
                <td><?= status_badge($refund['status']) ?></td><td><?= e($refund['reason']) ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if ($refunds === []): ?><tr><td colspan="6" class="text-muted">No refunds in range.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
</div>
