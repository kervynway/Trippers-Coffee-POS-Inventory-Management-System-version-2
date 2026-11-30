<div class="d-flex justify-content-between align-items-end mb-3">
    <div>
        <h4 class="mb-0">1-Day Stock Protocol</h4>
        <div class="text-muted-small">Encode daily opening quantities and monitor live remaining stock.</div>
    </div>
    <form class="d-flex gap-2" method="get" action="<?= e(site_url('admin/inventory')) ?>">
        <input class="form-control form-control-sm" type="date" name="date" value="<?= e($date) ?>">
        <button class="btn btn-sm btn-primary">View day</button>
    </form>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-4">
        <div class="card stat-card p-3"><div class="stat-label">Ingredients tracked</div><div class="stat-value"><?= count($stock) ?></div></div>
    </div>
    <div class="col-md-4">
        <div class="card stat-card p-3"><div class="stat-label">Below threshold</div><div class="stat-value text-danger"><?= count(array_filter($stock, static fn ($row) => (float) $row['current_qty'] <= (float) $row['low_stock_threshold'])) ?></div></div>
    </div>
    <div class="col-md-4">
        <div class="card stat-card p-3"><div class="stat-label">Stock date</div><div class="stat-value" style="font-size:19px"><?= e($date) ?></div></div>
    </div>
</div>

<div class="card mb-3">
    <div class="card-header">Record stock movement</div>
    <div class="card-body">
        <form class="row g-2" method="post" action="<?= e(site_url('admin/inventory/movement')) ?>">
            <input type="hidden" name="date" value="<?= e($date) ?>">
            <div class="col-md-3"><select class="form-select form-select-sm" name="ingredient_id" required>
                <?php foreach ($ingredients as $ingredient): ?><option value="<?= (int) $ingredient['id'] ?>"><?= e($ingredient['name']) ?></option><?php endforeach; ?>
            </select></div>
            <div class="col-md-2"><select class="form-select form-select-sm" name="movement_type">
                <option value="in">Stock in</option><option value="waste">Spoilage / waste</option><option value="adjustment">Correction</option>
            </select></div>
            <div class="col-md-2"><input class="form-control form-control-sm" type="number" step="0.001" name="quantity" placeholder="Quantity" required></div>
            <div class="col-md-3"><input class="form-control form-control-sm" name="reason" maxlength="255" placeholder="Reason" required></div>
            <div class="col-md-2"><button class="btn btn-sm btn-primary w-100">Log movement</button></div>
        </form>
        <div class="text-muted-small mt-2">Use a negative quantity for a downward manual correction. Waste is always recorded as a reduction.</div>
    </div>
</div>

<div class="card mb-3">
    <div class="card-header">Daily stock · <?= e($date) ?></div>
    <div class="table-responsive">
        <table class="table mb-0 align-middle">
            <thead><tr><th>Ingredient</th><th class="text-end">Opening</th><th class="text-end">Remaining</th><th class="text-end">Threshold</th><th class="text-end">Status</th><th>Encode opening</th></tr></thead>
            <tbody>
            <?php foreach ($stock as $row): ?>
                <?php $low = (float) $row['current_qty'] <= (float) $row['low_stock_threshold']; ?>
                <tr>
                    <td><?= e($row['name']) ?> <span class="text-muted-small"><?= e($row['unit']) ?></span></td>
                    <td class="text-end"><?= e($row['opening_qty']) ?></td>
                    <td class="text-end <?= $low ? 'text-danger fw-bold' : '' ?>"><?= e($row['current_qty']) ?></td>
                    <td class="text-end"><?= e($row['low_stock_threshold']) ?></td>
                    <td class="text-end"><?= $low ? status_badge('open') : status_badge('closed') ?></td>
                    <td>
                        <form class="d-flex gap-1" method="post" action="<?= e(site_url('admin/inventory/opening')) ?>">
                            <input type="hidden" name="date" value="<?= e($date) ?>">
                            <input type="hidden" name="ingredient_id" value="<?= (int) $row['ingredient_id'] ?>">
                            <input class="form-control form-control-sm" type="number" step="0.001" min="0" name="opening_qty" value="<?= e($row['opening_qty']) ?>" style="width:100px" required>
                            <button class="btn btn-sm btn-outline-primary">Save</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex justify-content-between">
        <span>Latest movements</span>
        <a href="<?= e(site_url('admin/inventory/movements?date=' . $date)) ?>">All movements</a>
    </div>
    <div class="table-responsive">
        <table class="table mb-0">
            <thead><tr><th>Time</th><th>Ingredient</th><th>Type</th><th class="text-end">Qty</th><th>Reference</th><th>Reason</th></tr></thead>
            <tbody>
            <?php foreach ($movements as $movement): ?>
                <tr>
                    <td><?= e(date('h:i A', strtotime($movement['created_at']))) ?></td>
                    <td><?= e($movement['ingredient_name']) ?></td>
                    <td><?= e(ucfirst($movement['movement_type'])) ?></td>
                    <td class="text-end"><?= e($movement['quantity']) ?> <?= e($movement['unit']) ?></td>
                    <td><?= e($movement['reference_type'] ?? '—') ?> <?= $movement['reference_id'] ? '#' . (int) $movement['reference_id'] : '' ?></td>
                    <td><?= e($movement['reason'] ?? '') ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if ($movements === []): ?><tr><td colspan="6" class="text-muted">No movements for this day.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
