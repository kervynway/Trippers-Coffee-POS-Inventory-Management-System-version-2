<?php
$filters = [];
if ($date !== '') {
    $filters['date'] = $date;
}
if ($module !== '') {
    $filters['module'] = $module;
}
$pageUrl = static fn (int $targetPage): string => site_url('admin/activity') . '?' . http_build_query(array_merge($filters, ['page' => $targetPage]));
?>

<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3">
    <div>
        <h4 class="mb-1">Activity Log</h4>
        <div class="text-muted-small">Audit trail for authentication, orders, stock, and admin actions.</div>
    </div>
    <form class="activity-filters" method="get" action="<?= e(site_url('admin/activity')) ?>">
        <input class="form-control form-control-sm" type="date" name="date" value="<?= e($date) ?>" max="<?= e($today) ?>" aria-label="Filter activity by date">
        <select class="form-select form-select-sm" name="module" aria-label="Filter activity by module">
            <option value="">All modules</option>
            <?php foreach ($modules as $row): ?>
                <?php if ($row['module'] !== null && $row['module'] !== ''): ?>
                    <option value="<?= e($row['module']) ?>" <?= $module === $row['module'] ? 'selected' : '' ?>><?= e($row['module']) ?></option>
                <?php endif; ?>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-sm btn-primary" type="submit">Filter</button>
        <a class="btn btn-sm btn-outline-primary" href="<?= e(site_url('admin/activity')) ?>">Clear</a>
    </form>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0 activity-table">
            <thead><tr><th class="activity-when">When</th><th class="activity-user">User</th><th class="activity-action">Action</th><th class="activity-module">Module</th><th>Details</th></tr></thead>
            <tbody>
            <?php foreach ($logs as $log): ?>
                <?php $createdAt = strtotime($log['created_at']); ?>
                <tr>
                    <td class="activity-when">
                        <time datetime="<?= e(date(DATE_ATOM, $createdAt)) ?>"><?= e(date('M j, Y', $createdAt)) ?><span class="activity-time-separator">&#183;</span><?= e(date('g:i A', $createdAt)) ?></time>
                    </td>
                    <td class="activity-user"><?= e($log['user_name']) ?></td>
                    <td class="activity-action"><?= e($log['action']) ?></td>
                    <td class="activity-module"><span class="badge bg-light text-dark"><?= e($log['module']) ?></span></td>
                    <td class="activity-details">
                        <?= e($log['details'] ?? '') ?>
                        <?php if (! empty($log['ip_address'])): ?>
                            <details class="activity-ip-details">
                                <summary title="Network address recorded when this action occurred">IP address</summary>
                                <code><?= e($log['ip_address']) ?></code>
                            </details>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if ($logs === []): ?><tr><td colspan="5" class="text-muted py-4 text-center">No activity found for these filters.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="card-body border-top d-flex flex-wrap justify-content-between align-items-center gap-2 py-2">
        <span class="text-muted-small">Showing <?= (int) $firstRow ?>&ndash;<?= (int) $lastRow ?> of <?= (int) $total ?> entries</span>
        <?php if ($totalPages > 1): ?>
            <nav class="d-flex align-items-center gap-2" aria-label="Activity log pages">
                <?php if ($page > 1): ?><a class="btn btn-sm btn-outline-primary" href="<?= e($pageUrl($page - 1)) ?>">Previous</a><?php else: ?><span class="btn btn-sm btn-outline-secondary disabled">Previous</span><?php endif; ?>
                <span class="text-muted-small">Page <?= (int) $page ?> of <?= (int) $totalPages ?></span>
                <?php if ($page < $totalPages): ?><a class="btn btn-sm btn-outline-primary" href="<?= e($pageUrl($page + 1)) ?>">Next</a><?php else: ?><span class="btn btn-sm btn-outline-secondary disabled">Next</span><?php endif; ?>
            </nav>
        <?php endif; ?>
    </div>
</div>
