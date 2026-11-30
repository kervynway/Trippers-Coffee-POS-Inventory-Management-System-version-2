<div class="row g-3">
    <div class="col-lg-5">
        <?php if (empty($activeShift)): ?>
            <div class="card">
                <div class="card-header">Clock in</div>
                <div class="card-body">
                    <p class="text-muted-small">Record your opening cash float before taking orders.</p>
                    <form method="post" action="<?= e(site_url('shifts/clock-in')) ?>">
                        <div class="mb-3">
                            <label class="form-label" for="opening_float">Opening cash float</label>
                            <input class="form-control" id="opening_float" name="opening_float" type="number" step="0.01" min="0" value="500.00" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="notes">Notes</label>
                            <input class="form-control" id="notes" name="notes" maxlength="255" placeholder="Optional">
                        </div>
                        <button class="btn btn-primary" type="submit">Start shift</button>
                    </form>
                </div>
            </div>
        <?php else: ?>
            <div class="card">
                <div class="card-header d-flex justify-content-between"><span>Active shift #<?= (int) $activeShift['id'] ?></span><?= status_badge('open') ?></div>
                <div class="card-body">
                    <div class="row g-2">
                        <div class="col-6"><div class="text-muted-small">Opened</div><strong><?= e(date('M j, h:i A', strtotime($activeShift['opened_at']))) ?></strong></div>
                        <div class="col-6"><div class="text-muted-small">Opening float</div><strong><?= e(money($activeShift['opening_float'])) ?></strong></div>
                        <div class="col-6"><div class="text-muted-small">Orders so far</div><strong><?= (int) ($live['orders'] ?? 0) ?></strong></div>
                        <div class="col-6"><div class="text-muted-small">Sales so far</div><strong><?= e(money($live['sales'] ?? 0)) ?></strong></div>
                        <div class="col-6"><div class="text-muted-small">Cash sales</div><strong><?= e(money($live['cash'] ?? 0)) ?></strong></div>
                        <div class="col-6"><div class="text-muted-small">Expected cash</div><strong><?= e(money(($activeShift['opening_float'] ?? 0) + ($live['cash'] ?? 0))) ?></strong></div>
                    </div>
                    <hr>
                    <form method="post" action="<?= e(site_url('shifts/clock-out')) ?>">
                        <div class="mb-3">
                            <label class="form-label" for="closing_count">Closing cash count</label>
                            <input class="form-control" id="closing_count" name="closing_count" type="number" step="0.01" min="0" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="close_notes">Notes</label>
                            <input class="form-control" id="close_notes" name="notes" maxlength="255" placeholder="Optional">
                        </div>
                        <button class="btn btn-primary" type="submit">Close & reconcile shift</button>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <div class="col-lg-7">
        <div class="card">
            <div class="card-header">Shift history</div>
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead><tr><th>#</th><th>Cashier</th><th>Opened</th><th>Sales</th><th>Expected</th><th>Counted</th><th>Variance</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach ($shifts as $shift): ?>
                        <tr>
                            <td><?= (int) $shift['id'] ?></td>
                            <td><?= e($shift['full_name']) ?></td>
                            <td><?= e(date('M j, h:i A', strtotime($shift['opened_at']))) ?></td>
                            <td><?= e(money($shift['sales_total'])) ?></td>
                            <td><?= $shift['expected_cash'] !== null ? e(money($shift['expected_cash'])) : '—' ?></td>
                            <td><?= $shift['closing_count'] !== null ? e(money($shift['closing_count'])) : '—' ?></td>
                            <td class="<?= (float) $shift['variance'] < 0 ? 'text-danger' : '' ?>"><?= $shift['variance'] !== null ? e(money($shift['variance'])) : '—' ?></td>
                            <td><?= status_badge($shift['status']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($shifts === []): ?><tr><td colspan="8" class="text-muted">No shifts recorded.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
