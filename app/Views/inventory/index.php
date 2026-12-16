<?php
$formatQuantity = static function ($value): string {
    return rtrim(rtrim(number_format((float) $value, 3, '.', ''), '0'), '.');
};
$lowStockCount = count(array_filter($stock, static fn ($row) => (float) $row['current_qty'] <= (float) $row['low_stock_threshold']));
?>

<style>
    .inventory-list-scroll {
        max-height: min(56vh, 560px);
        overflow: auto;
    }

    .inventory-list-scroll thead th {
        position: sticky;
        top: 0;
        z-index: 2;
        background: var(--bs-tertiary-bg, #f8f9fa);
    }

</style>

<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3">
    <div>
        <h4 class="mb-1">Inventory</h4>
        <div class="text-muted-small">Update opening counts or record a stock movement for several ingredients at once.</div>
    </div>
    <form class="d-flex gap-2" method="get" action="<?= e(site_url('admin/inventory')) ?>">
        <input class="form-control form-control-sm" type="date" name="date" value="<?= e($date) ?>" max="<?= e($today) ?>" aria-label="Inventory date">
        <button class="btn btn-sm btn-primary">View day</button>
    </form>
</div>

<div class="d-flex flex-wrap gap-2 align-items-center mb-3">
    <span class="badge bg-light text-dark"><?= count($stock) ?> ingredients</span>
    <span class="badge <?= $lowStockCount > 0 ? 'bg-danger' : 'bg-success' ?>"><?= $lowStockCount ?> at or below threshold</span>
    <span class="text-muted-small ms-sm-auto">Stock date: <?= e($date) ?></span>
</div>

<div class="card mb-3">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div class="inventory-tabs btn-group btn-group-sm" role="tablist" aria-label="Inventory action">
            <button class="btn btn-outline-primary active" type="button" role="tab" id="opening-tab" aria-selected="true" aria-controls="opening-panel" data-inventory-tab="opening">Opening count</button>
            <button class="btn btn-outline-primary" type="button" role="tab" id="movement-tab" aria-selected="false" aria-controls="movement-panel" data-inventory-tab="movement">Stock movement</button>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <input class="form-control form-control-sm" type="search" id="inventory-search" placeholder="Find an ingredient" aria-label="Search ingredients" style="width:210px">
            <label class="form-check mb-0 d-flex align-items-center gap-2 text-nowrap">
                <input class="form-check-input mt-0" type="checkbox" id="low-stock-only">
                <span class="small">Low stock only</span>
            </label>
        </div>
    </div>

    <section id="opening-panel" role="tabpanel" aria-labelledby="opening-tab" data-inventory-panel="opening">
        <form method="post" action="<?= e(site_url('admin/inventory/opening')) ?>">
            <input type="hidden" name="date" value="<?= e($date) ?>">
            <div class="card-body border-bottom py-2 text-muted-small">
                Enter the physical count for each ingredient. New days start with the previous recorded day's remaining stock.
            </div>
            <div class="table-responsive inventory-list-scroll">
                <table class="table table-sm mb-0 align-middle">
                    <thead><tr><th>Ingredient</th><th>Opening count</th><th class="text-end">Remaining</th><th class="text-end">Warn at</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach ($stock as $row): ?>
                        <?php $low = (float) $row['current_qty'] <= (float) $row['low_stock_threshold']; ?>
                        <tr data-inventory-row data-name="<?= e(mb_strtolower($row['name'])) ?>" data-low="<?= $low ? '1' : '0' ?>">
                            <td><?= e($row['name']) ?></td>
                            <td>
                                <div class="input-group input-group-sm" style="max-width:180px">
                                    <input class="form-control" type="number" step="0.001" min="0" name="opening_qty[<?= (int) $row['ingredient_id'] ?>]" value="<?= e($formatQuantity($row['opening_qty'])) ?>" inputmode="decimal" required aria-label="Opening count for <?= e($row['name']) ?>">
                                    <span class="input-group-text"><?= e($row['unit']) ?></span>
                                </div>
                            </td>
                            <td class="text-end <?= $low ? 'text-danger fw-bold' : '' ?>"><?= e($formatQuantity($row['current_qty'])) ?> <?= e($row['unit']) ?></td>
                            <td class="text-end"><?= e($formatQuantity($row['low_stock_threshold'])) ?> <?= e($row['unit']) ?></td>
                            <td><span class="badge <?= $low ? 'bg-danger' : 'bg-success' ?>"><?= $low ? 'Low' : 'In stock' ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    <tr data-inventory-empty hidden><td colspan="5" class="text-muted text-center py-4">No matching ingredients.</td></tr>
                    <?php if ($stock === []): ?><tr><td colspan="5" class="text-muted text-center py-4">No active ingredients to track.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div class="card-body border-top d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="text-muted-small">Saving updates all counts together and preserves movements already logged today.</div>
                <button class="btn btn-primary" <?= $stock === [] ? 'disabled' : '' ?>>Save opening counts</button>
            </div>
        </form>
    </section>

    <section id="movement-panel" role="tabpanel" aria-labelledby="movement-tab" data-inventory-panel="movement" hidden>
        <form method="post" action="<?= e(site_url('admin/inventory/movement')) ?>">
            <input type="hidden" name="date" value="<?= e($date) ?>">
            <div class="card-body border-bottom">
                <div class="row g-2 align-items-end">
                    <div class="col-sm-4 col-lg-3">
                        <label class="form-label form-label-sm" for="movement-type">Movement</label>
                        <select class="form-select form-select-sm" id="movement-type" name="movement_type" required>
                            <option value="in">Stock received</option>
                            <option value="waste">Waste or spoilage</option>
                            <option value="adjustment">Stock correction</option>
                        </select>
                    </div>
                    <div class="col-sm-8 col-lg-6">
                        <label class="form-label form-label-sm" for="movement-reason">Reason for this batch</label>
                        <input class="form-control form-control-sm" id="movement-reason" name="reason" maxlength="255" placeholder="For example: Morning delivery" required>
                    </div>
                    <div class="col-lg-3 text-muted-small" id="movement-help">Enter received amounts as positive quantities.</div>
                </div>
            </div>
            <div class="table-responsive inventory-list-scroll">
                <table class="table table-sm mb-0 align-middle">
                    <thead><tr><th>Ingredient</th><th class="text-end">Current</th><th>Amount changed</th></tr></thead>
                    <tbody>
                    <?php foreach ($stock as $row): ?>
                        <?php $low = (float) $row['current_qty'] <= (float) $row['low_stock_threshold']; ?>
                        <tr data-inventory-row data-name="<?= e(mb_strtolower($row['name'])) ?>" data-low="<?= $low ? '1' : '0' ?>">
                            <td><?= e($row['name']) ?><?php if ($low): ?> <span class="badge bg-danger">Low</span><?php endif; ?></td>
                            <td class="text-end <?= $low ? 'text-danger fw-bold' : '' ?>"><?= e($formatQuantity($row['current_qty'])) ?> <?= e($row['unit']) ?></td>
                            <td>
                                <div class="input-group input-group-sm" style="max-width:220px">
                                    <input class="form-control" type="number" step="0.001" name="quantity[<?= (int) $row['ingredient_id'] ?>]" placeholder="Leave blank" inputmode="decimal" aria-label="Movement amount for <?= e($row['name']) ?>">
                                    <span class="input-group-text"><?= e($row['unit']) ?></span>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <tr data-inventory-empty hidden><td colspan="3" class="text-muted text-center py-4">No matching ingredients.</td></tr>
                    <?php if ($stock === []): ?><tr><td colspan="3" class="text-muted text-center py-4">No active ingredients to update.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div class="card-body border-top d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="text-muted-small">Received adds; waste subtracts; corrections can be positive or negative. Stock cannot go below zero.</div>
                <button class="btn btn-outline-primary" <?= $stock === [] ? 'disabled' : '' ?>>Save movement batch</button>
            </div>
        </form>
    </section>
</div>

<details class="card">
    <summary class="card-header d-flex justify-content-between align-items-center" style="cursor:pointer">
        <span>Recent movement history <span class="text-muted-small">(<?= count($movements) ?>)</span></span>
        <a href="<?= e(site_url('admin/inventory/movements?date=' . $date)) ?>" onclick="event.stopPropagation()">Full history</a>
    </summary>
    <div class="table-responsive">
        <table class="table table-sm mb-0">
            <thead><tr><th>Time</th><th>Ingredient</th><th>Type</th><th class="text-end">Quantity</th><th>Reference</th><th>Reason</th></tr></thead>
            <tbody>
            <?php foreach ($movements as $movement): ?>
                <tr>
                    <td><?= e(date('h:i A', strtotime($movement['created_at']))) ?></td>
                    <td><?= e($movement['ingredient_name']) ?></td>
                    <td><?= e(ucfirst($movement['movement_type'])) ?></td>
                    <td class="text-end"><?= e($formatQuantity($movement['quantity'])) ?> <?= e($movement['unit']) ?></td>
                    <td><?= e($movement['reference_type'] ?? '-') ?> <?= $movement['reference_id'] ? '#' . (int) $movement['reference_id'] : '' ?></td>
                    <td><?= e($movement['reason'] ?? '') ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if ($movements === []): ?><tr><td colspan="6" class="text-muted">No movements for this day.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</details>

<script>
(() => {
    const tabs = [...document.querySelectorAll('[data-inventory-tab]')];
    const panels = [...document.querySelectorAll('[data-inventory-panel]')];
    const search = document.getElementById('inventory-search');
    const lowOnly = document.getElementById('low-stock-only');
    const movementType = document.getElementById('movement-type');
    const movementHelp = document.getElementById('movement-help');
    let activePanel = document.querySelector('[data-inventory-panel]:not([hidden])');

    const filterRows = () => {
        if (!activePanel) return;
        const query = (search?.value || '').trim().toLocaleLowerCase();
        const lowStock = Boolean(lowOnly?.checked);
        const rows = [...activePanel.querySelectorAll('[data-inventory-row]')];
        let visible = 0;

        rows.forEach((row) => {
            const matches = row.dataset.name.includes(query) && (!lowStock || row.dataset.low === '1');
            row.hidden = !matches;
            if (matches) visible++;
        });

        const empty = activePanel.querySelector('[data-inventory-empty]');
        if (empty) empty.hidden = visible !== 0;
    };

    tabs.forEach((tab) => {
        tab.addEventListener('click', () => {
            const target = tab.dataset.inventoryTab;
            tabs.forEach((item) => {
                const selected = item === tab;
                item.classList.toggle('active', selected);
                item.setAttribute('aria-selected', selected ? 'true' : 'false');
            });
            panels.forEach((panel) => {
                panel.hidden = panel.dataset.inventoryPanel !== target;
            });
            activePanel = panels.find((panel) => panel.dataset.inventoryPanel === target);
            filterRows();
        });
    });

    search?.addEventListener('input', filterRows);
    lowOnly?.addEventListener('change', filterRows);

    const helpText = {
        in: 'Enter received amounts as positive quantities.',
        waste: 'Enter waste as a positive amount; it will be subtracted.',
        adjustment: 'Enter a positive or negative difference from the current count.',
    };
    movementType?.addEventListener('change', () => {
        if (movementHelp) movementHelp.textContent = helpText[movementType.value] || '';
    });
})();
</script>
