<div class="d-flex justify-content-between align-items-end mb-3">
    <div><h4 class="mb-0">Activity Log</h4><div class="text-muted-small">Audit trail for authentication, orders, stock, and admin actions.</div></div>
    <form class="d-flex gap-2" method="get" action="<?= e(site_url('admin/activity')) ?>">
        <select class="form-select form-select-sm" name="module" style="max-width:180px">
            <option value="">All modules</option>
            <?php foreach ($modules as $row): ?>
                <option value="<?= e($row['module']) ?>" <?= $module === $row['module'] ? 'selected' : '' ?>><?= e($row['module']) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-sm btn-primary">Filter</button>
    </form>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table mb-0">
            <thead><tr><th>#</th><th>When</th><th>User</th><th>Action</th><th>Module</th><th>Details</th><th>IP</th></tr></thead>
            <tbody>
            <?php foreach ($logs as $log): ?>
                <tr>
                    <td><?= (int) $log['id'] ?></td>
                    <td><?= e(date('M j, Y h:i A', strtotime($log['created_at']))) ?></td>
                    <td><?= e($log['user_name']) ?></td>
                    <td><?= e($log['action']) ?></td>
                    <td><?= e($log['module']) ?></td>
                    <td class="text-muted-small"><?= e($log['details'] ?? '') ?></td>
                    <td><?= e($log['ip_address'] ?? '') ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if ($logs === []): ?><tr><td colspan="7" class="text-muted">No activity recorded.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
