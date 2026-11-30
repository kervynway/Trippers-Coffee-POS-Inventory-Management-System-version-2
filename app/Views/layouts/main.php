<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'Trippers Coffee') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= e(site_url('assets/css/app.css') . '?v=' . filemtime(FCPATH . 'assets/css/app.css')) ?>" rel="stylesheet">
</head>
<?php $isPosPage = service('uri')->getSegment(1) === 'pos' && empty(service('uri')->getSegment(2)); ?>
<body class="<?= $isPosPage ? 'pos-route' : '' ?>">
<?php
$segment = service('uri')->getSegment(1);
$isAdmin = isset($currentUser) && ($currentUser['role'] ?? '') === 'admin';
$nav = static function (string $url, string $label, string $key) use ($segment): void {
    $active = $segment === $key ? ' active' : '';
    echo '<a href="' . e(site_url($url)) . '" class="nav-link' . $active . '">' . e($label) . '</a>';
};
?>
<div class="app-shell <?= $isPosPage ? 'pos-shell' : '' ?>">
    <?php if (! empty($currentUser)): ?>
        <aside class="sidebar">
            <div class="brand">
                <span class="brand-mark">T</span>
                <div>
                    <strong>Trippers Coffee</strong>
                    <small>Batangas · POS & Inventory</small>
                </div>
            </div>

            <nav class="nav flex-column">
                <?php $nav('dashboard', 'Dashboard', 'dashboard'); ?>
                <?php $nav('pos', 'Point of Sale', 'pos'); ?>
                <?php $nav('pos/orders', 'Order Queue', 'pos'); ?>
                <?php $nav('shifts', 'Cashier Shifts', 'shifts'); ?>
                <?php $nav('customers', 'Loyalty Customers', 'customers'); ?>
                <?php $nav('refunds', 'Void & Refunds', 'refunds'); ?>

                <?php if ($isAdmin): ?>
                    <div class="nav-section">Owner</div>
                    <?php $nav('admin/inventory', '1-Day Stock', 'admin'); ?>
                    <?php $nav('admin/catalog', 'Catalog & Recipes', 'admin'); ?>
                    <?php $nav('admin/reports', 'Reports & Backup', 'admin'); ?>
                    <?php $nav('admin/users', 'Users', 'admin'); ?>
                    <?php $nav('admin/activity', 'Activity Log', 'admin'); ?>
                <?php endif; ?>
            </nav>

            <div class="sidebar-foot">
                <span class="status-dot"></span>
                <?php if (! empty($activeShift)): ?>
                    Shift open<br><small>Started <?= e(date('h:i A', strtotime($activeShift['opened_at']))) ?></small>
                <?php else: ?>
                    No open shift<br><small><a href="<?= e(site_url('shifts')) ?>">Clock in here</a></small>
                <?php endif; ?>
            </div>
        </aside>
    <?php endif; ?>

    <div class="main-area">
        <?php if (! empty($currentUser)): ?>
            <header class="topbar">
                <div>
                    <span class="topbar-label"><?= e($title ?? 'Trippers Coffee') ?></span>
                </div>
                <div class="topbar-user">
                    <span class="role-pill"><?= e(ucfirst($currentUser['role'])) ?></span>
                    <span><?= e($currentUser['full_name']) ?></span>
                    <a class="btn btn-sm btn-outline-secondary" href="<?= e(site_url('logout')) ?>">Sign out</a>
                </div>
            </header>
        <?php endif; ?>

        <main class="content-area <?= empty($currentUser) ? 'auth-area' : '' ?><?= $isPosPage ? ' pos-content' : '' ?>">
            <?php if (session()->getFlashdata('error')): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?= e(session()->getFlashdata('error')) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if (session()->getFlashdata('success')): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <?= e(session()->getFlashdata('success')) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php $errors = session()->getFlashdata('errors'); ?>
            <?php if (! empty($errors)): ?>
                <div class="alert alert-warning" role="alert">
                    <ul class="mb-0">
                        <?php foreach ((array) $errors as $error): ?>
                            <li><?= e($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <?= $content ?>
        </main>
    </div>
</div>

<script>window.TRIPPERS_BASE = '<?= e(site_url()) ?>';</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(site_url('assets/js/app.js') . '?v=' . filemtime(FCPATH . 'assets/js/app.js')) ?>"></script>
<script src="<?= e(site_url('assets/js/pos.js') . '?v=' . filemtime(FCPATH . 'assets/js/pos.js')) ?>"></script>
</body>
</html>
