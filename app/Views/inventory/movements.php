<?php
$formatQuantity = static function ($value): string {
    return rtrim(rtrim(number_format((float) $value, 3, '.', ''), '0'), '.');
};
?>

<div class="d-flex justify-content-between align-items-end mb-3">
    <div><h4 class="mb-0">Inventory Movements</h4><div class="text-muted-small">Full audit of in, out, waste, and correction entries.</div></div>
    <form class="d-flex gap-2" method="get" action="<?= e(site_url('admin/inventory/movements')) ?>">
        <input class="form-control form-control-sm" type="date" name="date" value="<?= e($date) ?>" max="<?= e($today) ?>" aria-label="Movement date">
        <select class="form-select form-select-sm" name="type" style="max-width:140px">
            <option value="">All types</option>
            <?php foreach (['in', 'out', 'waste', 'adjustment'] as $option): ?>
                <option value="<?= e($option) ?>" <?= $type === $option ? 'selected' : '' ?>><?= e(ucfirst($option)) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-sm btn-primary">Filter</button>
    </form>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table mb-0">
            <thead><tr><th>#</th><th>Date</th><th>Ingredient</th><th>Type</th><th class="text-end">Quantity</th><th>Reference</th><th>Reason</th><th>User</th></tr></thead>
            <tbody>
            <?php foreach ($movements as $movement): ?>
                <tr>
                    <td><?= (int) $movement['id'] ?></td>
                    <td><?= e($movement['stock_date']) ?></td>
                    <td><?= e($movement['ingredient_name']) ?></td>
                    <td><?= e(ucfirst($movement['movement_type'])) ?></td>
                    <td class="text-end"><?= e($formatQuantity($movement['quantity'])) ?> <?= e($movement['unit']) ?></td>
                    <td><?= e($movement['reference_type'] ?? '-') ?> <?= $movement['reference_id'] ? '#' . (int) $movement['reference_id'] : '' ?></td>
                    <td><?= e($movement['reason'] ?? '') ?></td>
                    <td><?= e($movement['encoded_by_name'] ?? $movement['user_name'] ?? '-') ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if ($movements === []): ?><tr><td colspan="8" class="text-muted">No movements found.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
