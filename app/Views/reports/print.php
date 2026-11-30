<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= e(site_url('assets/css/app.css')) ?>" rel="stylesheet">
</head>
<body>
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-end mb-3">
        <div>
            <div class="brand-mark">T</div>
            <h4 class="mb-0">Trippers Coffee · Daily Report</h4>
            <div class="text-muted-small"><?= e($start) ?> to <?= e($end) ?></div>
        </div>
        <button class="btn btn-primary btn-sm no-print" data-print>Print</button>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-3"><div class="card p-3"><div class="stat-label">Gross</div><strong><?= e(money($grossSales)) ?></strong></div></div>
        <div class="col-3"><div class="card p-3"><div class="stat-label">Refunds</div><strong><?= e(money($refundTotal)) ?></strong></div></div>
        <div class="col-3"><div class="card p-3"><div class="stat-label">Net sales</div><strong><?= e(money($netSales)) ?></strong></div></div>
        <div class="col-3"><div class="card p-3"><div class="stat-label">Orders</div><strong><?= (int) $orderCount ?></strong></div></div>
    </div>

    <div class="row g-3">
        <div class="col-6">
            <div class="card"><div class="card-header">Payments</div><table class="table table-sm mb-0">
                <thead><tr><th>Method</th><th class="text-end">Orders</th><th class="text-end">Revenue</th></tr></thead>
                <tbody><?php foreach ($payments as $row): ?><tr><td><?= e(strtoupper($row['method'])) ?></td><td class="text-end"><?= (int) $row['orders'] ?></td><td class="text-end"><?= e(money($row['revenue'])) ?></td></tr><?php endforeach; ?></tbody>
            </table></div>
        </div>
        <div class="col-6">
            <div class="card"><div class="card-header">Top drinks</div><table class="table table-sm mb-0">
                <thead><tr><th>Drink</th><th class="text-end">Qty</th><th class="text-end">Revenue</th></tr></thead>
                <tbody><?php foreach ($topDrinks as $row): ?><tr><td><?= e($row['product_name']) ?></td><td class="text-end"><?= (int) $row['qty'] ?></td><td class="text-end"><?= e(money($row['revenue'])) ?></td></tr><?php endforeach; ?></tbody>
            </table></div>
        </div>
        <div class="col-6">
            <div class="card"><div class="card-header">Shift reconciliation</div><table class="table table-sm mb-0">
                <thead><tr><th>Cashier</th><th>Sales</th><th>Expected</th><th>Counted</th><th>Variance</th></tr></thead>
                <tbody><?php foreach ($shifts as $row): ?><tr><td><?= e($row['cashier_name']) ?></td><td><?= e(money($row['sales_total'])) ?></td><td><?= e(money($row['expected_cash'])) ?></td><td><?= e(money($row['closing_count'])) ?></td><td><?= e(money($row['variance'])) ?></td></tr><?php endforeach; ?></tbody>
            </table></div>
        </div>
        <div class="col-6">
            <div class="card"><div class="card-header">Stock remaining / waste</div><table class="table table-sm mb-0">
                <thead><tr><th>Ingredient</th><th class="text-end">Remaining</th><th class="text-end">Waste</th></tr></thead>
                <tbody><?php foreach ($stock as $row): ?><tr><td><?= e($row['name']) ?></td><td class="text-end"><?= e($row['current_qty']) ?></td><td class="text-end"><?= e($row['waste']) ?></td></tr><?php endforeach; ?></tbody>
            </table></div>
        </div>
    </div>
</div>
<script>document.querySelector('[data-print]')?.addEventListener('click', () => window.print());</script>
</body>
</html>
