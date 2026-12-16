<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'Trippers Coffee') ?></title>
    <script>
        (function () {
            try {
                if (localStorage.getItem('trippers-theme') === 'dark') {
                    document.documentElement.setAttribute('data-theme', 'dark');
                    document.documentElement.setAttribute('data-bs-theme', 'dark');
                }
            } catch (error) {}
        })();
    </script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@600;700;800&display=swap" rel="stylesheet">
    <link href="<?= e(site_url('assets/css/app.css') . '?v=' . filemtime(FCPATH . 'assets/css/app.css')) ?>" rel="stylesheet">
</head>
<?php
$isPosPage = service('uri')->getSegment(1) === 'pos' && empty(service('uri')->getSegment(2));
$isDashboardPage = service('uri')->getSegment(1) === 'dashboard';
$isReportsPage = service('uri')->getSegment(1) === 'admin' && service('uri')->getSegment(2) === 'reports';
?>
<body class="<?= $isPosPage ? 'pos-route' : '' ?><?= $isDashboardPage ? ' dashboard-route' : '' ?><?= $isReportsPage ? ' reports-route' : '' ?>">
<?php
$currentSegments = service('uri')->getSegments();
$isAdmin = isset($currentUser) && ($currentUser['role'] ?? '') === 'admin';
$navPaths = ['dashboard', 'pos', 'pos/orders', 'shifts', 'customers', 'refunds', 'admin/inventory', 'admin/catalog', 'admin/reports', 'admin/users', 'admin/activity'];
$activeNav = '';
foreach ($navPaths as $navPath) {
    $targetSegments = explode('/', $navPath);
    $lastOffset = count($currentSegments) - count($targetSegments);
    for ($offset = 0; $offset <= $lastOffset; $offset++) {
        if (array_slice($currentSegments, $offset, count($targetSegments)) === $targetSegments
            && strlen($navPath) > strlen($activeNav)) {
            $activeNav = $navPath;
        }
    }
}
$nav = static function (string $url, string $label) use ($activeNav): void {
    $active = trim($url, '/') === $activeNav ? ' active' : '';
    echo '<a href="' . e(site_url($url)) . '" class="nav-link' . $active . '">' . e($label) . '</a>';
};
?>
<div class="app-shell <?= $isPosPage ? 'pos-shell' : '' ?>">
    <?php if (! empty($currentUser)): ?>
        <aside class="sidebar">
            <div class="brand">
                <span class="brand-mark" aria-hidden="true"><img src="<?= e(site_url('assets/images/coffee-beans-left.svg')) ?>" alt=""></span>
                <div>
                    <strong>Trippers Coffee</strong>
                    <small>Batangas · POS & Inventory</small>
                </div>
            </div>

            <nav class="nav flex-column">
                <?php $nav('dashboard', 'Dashboard'); ?>
                <?php $nav('pos', 'Point of Sale'); ?>
                <?php $nav('pos/orders', 'Order Queue'); ?>
                <?php $nav('shifts', 'Cashier Shifts'); ?>
                <?php $nav('customers', 'Loyalty Customers'); ?>
                <?php $nav('refunds', 'Void & Refunds'); ?>

                <?php if ($isAdmin): ?>
                    <div class="nav-section">Owner</div>
                    <?php $nav('admin/inventory', 'Inventory'); ?>
                    <?php $nav('admin/catalog', 'Catalog & Recipes'); ?>
                    <?php $nav('admin/reports', 'Reports'); ?>
                    <?php $nav('admin/users', 'Users'); ?>
                    <?php $nav('admin/activity', 'Activity Log'); ?>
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
                <div class="topbar-context" aria-label="Current Manila date and time">
                    <span class="topbar-label">
                        <span data-live-day><?= e(strtoupper(date('l'))) ?></span>
                        <span class="topbar-date-separator">|</span>
                        <span data-live-date><?= e(date('F j, Y')) ?></span>
                    </span>
                    <span class="topbar-time">
                        <time data-live-clock datetime="<?= e(date(DATE_ATOM)) ?>"><?= e(date('g:i A')) ?></time>
                        <span class="topbar-timezone">PHT</span>
                    </span>
                </div>
                <div class="topbar-user">
                    <button class="theme-toggle" type="button" data-theme-toggle aria-label="Switch to dark mode" aria-pressed="false" title="Switch to dark mode">
                        <svg class="icon-moon" xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/></svg>
                        <svg class="icon-sun" xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2"/><path d="M12 20v2"/><path d="m4.93 4.93 1.41 1.41"/><path d="m17.66 17.66 1.41 1.41"/><path d="M2 12h2"/><path d="M20 12h2"/><path d="m6.34 17.66-1.41 1.41"/><path d="m19.07 4.93-1.41 1.41"/></svg>
                    </button>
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
<?php if ($isDashboardPage): ?>
<script src="<?= e(site_url('assets/js/dashboard.js') . '?v=' . filemtime(FCPATH . 'assets/js/dashboard.js')) ?>"></script>
<?php endif; ?>
<?php if ($isReportsPage): ?>
<script src="<?= e(site_url('assets/js/reports.js') . '?v=' . filemtime(FCPATH . 'assets/js/reports.js')) ?>"></script>
<?php endif; ?>
</body>
</html>
