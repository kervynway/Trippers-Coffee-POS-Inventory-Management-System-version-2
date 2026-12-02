<?php
$dash = $dash ?? [];
$period = $dash['period'] ?? 'today';
$periods = [
    'today' => 'Today',
    'week'  => 'This Week',
    'month' => 'This Month',
    'year'  => 'This Year',
];
$firstName = trim(explode(' ', (string) ($currentUser['full_name'] ?? 'Admin'))[0] ?? '') ?: 'Admin';
$trendArrow = static fn (string $direction): string => $direction === 'down' ? '↓' : ($direction === 'flat' ? '→' : '↑');
?>
<div class="dashboard-page">
    <section class="dash-welcome">
        <div class="dash-welcome-main">
            <span class="dash-welcome-icon" aria-hidden="true">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M4 8h13v6a5 5 0 0 1-5 5H9a5 5 0 0 1-5-5V8Z"/>
                    <path d="M17 9h1.5a2.5 2.5 0 0 1 0 5H17"/>
                    <path d="M8 3c0 1-1 1.5-1 2.5M12 3c0 1-1 1.5-1 2.5"/>
                    <path d="M3 21h15"/>
                </svg>
            </span>
            <div>
                <div class="dash-eyebrow">TRIPPERS COFFEE <span>·</span> BUSINESS OVERVIEW</div>
                <h1>Good day, <?= e($firstName) ?>!</h1>
                <p>Here's your business overview today.</p>
            </div>
        </div>
        <div class="dash-welcome-side">
            <button type="button" class="dash-refresh" id="dashboardRefresh" aria-label="Refresh dashboard data">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M20 7v5h-5"/><path d="M4.93 9A8 8 0 0 1 18.5 6.5L20 12M4 17v-5h5"/><path d="M19.07 15A8 8 0 0 1 5.5 17.5L4 12"/>
                </svg>
                <span data-refresh-label>Refresh</span>
            </button>
            <span class="visually-hidden" id="dashboardRefreshStatus" aria-live="polite"></span>
            <div class="dash-periods" role="group" aria-label="Dashboard date range">
                <?php foreach ($periods as $key => $label): ?>
                    <a href="<?= e(site_url('dashboard?period=' . $key)) ?>"
                       class="dash-period<?= $key === $period ? ' active' : '' ?>"
                       data-period="<?= e($key) ?>"
                       aria-pressed="<?= $key === $period ? 'true' : 'false' ?>"><?= e($label) ?></a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section class="row g-3 dash-cards" aria-label="Summary cards">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card dash-card dash-stat h-100">
                <div class="dash-stat-top">
                    <span class="dash-stat-label">Total Sales</span>
                    <span class="dash-stat-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2v20"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7H14a3.5 3.5 0 0 1 0 7H6"/></svg>
                    </span>
                </div>
                <div class="dash-stat-value" data-field="salesText"><?= e($dash['salesText'] ?? money(0)) ?></div>
                <div class="dash-stat-foot">
                    <span class="dash-trend trend-<?= e($dash['salesTrend']['direction'] ?? 'flat') ?>" data-trend="sales">
                        <span data-trend-arrow><?= e($trendArrow($dash['salesTrend']['direction'] ?? 'flat')) ?></span>
                        <span data-trend-label><?= e($dash['salesTrend']['label'] ?? '0%') ?></span>
                    </span>
                    <span data-field="comparisonLabel"><?= e($dash['comparisonLabel'] ?? '') ?></span>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card dash-card dash-stat h-100">
                <div class="dash-stat-top">
                    <span class="dash-stat-label">Total Orders</span>
                    <span class="dash-stat-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2h9l5 5v15H6z"/><path d="M14 2v6h6"/><path d="M9 13h7M9 17h7"/></svg>
                    </span>
                </div>
                <div class="dash-stat-value" data-field="totalOrdersText"><?= e($dash['totalOrdersText'] ?? '0') ?></div>
                <div class="dash-stat-foot">
                    <span class="dash-trend trend-<?= e($dash['ordersTrend']['direction'] ?? 'flat') ?>" data-trend="orders">
                        <span data-trend-arrow><?= e($trendArrow($dash['ordersTrend']['direction'] ?? 'flat')) ?></span>
                        <span data-trend-label><?= e($dash['ordersTrend']['label'] ?? '0%') ?></span>
                    </span>
                    <span data-field="comparisonLabel"><?= e($dash['comparisonLabel'] ?? '') ?></span>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card dash-card dash-stat h-100">
                <div class="dash-stat-top">
                    <span class="dash-stat-label">Completed Orders</span>
                    <span class="dash-stat-icon dash-stat-icon-green" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/></svg>
                    </span>
                </div>
                <div class="dash-stat-value" data-field="completedText"><?= e($dash['completedText'] ?? '0') ?></div>
                <div class="dash-stat-foot">
                    <span class="dash-trend trend-up">
                        <span data-trend-arrow>✓</span>
                        <span data-field="completionNote"><?= (int) ($dash['completionRate'] ?? 0) ?>% of orders completed</span>
                    </span>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card dash-card dash-stat h-100">
                <div class="dash-stat-top">
                    <span class="dash-stat-label">Low Stock Alerts</span>
                    <span class="dash-stat-icon dash-stat-icon-red" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 2 20h20L12 3Z"/><path d="M12 9v5"/><path d="M12 17h.01"/></svg>
                    </span>
                </div>
                <div class="dash-stat-value <?= (int) ($dash['lowStockCount'] ?? 0) > 0 ? 'text-warn' : '' ?>" data-field="lowStockCount"><?= (int) ($dash['lowStockCount'] ?? 0) ?></div>
                <div class="dash-stat-foot">
                    <span class="dash-trend trend-down"><span class="dash-dot-warn"></span> Needs restocking</span>
                    <a class="dash-stat-link" href="<?= e($dash['inventoryUrl'] ?? site_url('admin/inventory')) ?>">View Details →</a>
                </div>
            </div>
        </div>
    </section>

    <section class="row g-3 dash-analytics" aria-label="Sales and order charts">
        <div class="col-12 col-xl-7">
            <div class="card dash-card h-100">
                <div class="dash-card-head">
                    <div>
                        <h2>Sales Overview</h2>
                        <p>Net revenue <span data-period-caption><?= e($dash['periodCaption'] ?? strtolower($dash['periodLabel'] ?? 'today')) ?></span> · after approved refunds</p>
                    </div>
                    <span class="dash-series-key"><span></span> Net sales</span>
                </div>
                <div class="card-body dash-sales-body">
                    <div class="dash-chart-wrap">
                        <canvas id="salesChart" class="dash-chart-canvas" role="img" aria-label="Line chart showing net sales over the selected period"></canvas>
                        <div class="dash-tooltip" id="salesTooltip" hidden></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-xl-5">
            <div class="card dash-card h-100">
                <div class="dash-card-head">
                    <div>
                        <h2>Order Workflow</h2>
                        <p>Order distribution <span data-period-caption><?= e($dash['periodCaption'] ?? strtolower($dash['periodLabel'] ?? 'today')) ?></span></p>
                    </div>
                </div>
                <div class="card-body dash-donut-body">
                    <div class="dash-donut-wrap">
                        <div class="dash-donut-holder">
                            <canvas id="statusChart" class="dash-donut-canvas" role="img" aria-label="Donut chart showing the distribution of order statuses"></canvas>
                            <div class="dash-donut-center">
                                <strong data-field="statusTotal"><?= (int) ($dash['statusTotal'] ?? 0) ?></strong>
                                <span>Orders</span>
                            </div>
                        </div>
                        <ul class="dash-legend" data-field="statusLegend">
                            <?php foreach ($dash['statuses'] ?? [] as $status): ?>
                                <li>
                                    <span class="dash-legend-dot" style="background-color: <?= e($status['color']) ?>"></span>
                                    <span class="dash-legend-label"><?= e($status['label']) ?></span>
                                    <strong><?= (int) $status['value'] ?></strong>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="row g-3 dash-bottom" aria-label="Top products and stock alerts">
        <div class="col-12 col-xl-6">
            <div class="card dash-card h-100">
                <div class="dash-card-head">
                    <div>
                        <h2>Top-Selling Drinks</h2>
                        <p>Best performers <span data-period-caption><?= e($dash['periodCaption'] ?? strtolower($dash['periodLabel'] ?? 'today')) ?></span></p>
                    </div>
                    <a class="dash-link" href="<?= e(site_url('pos')) ?>">Open POS →</a>
                </div>
                <div class="card-body" data-field="topDrinks">
                    <?php if (! empty($dash['topDrinks'])): ?>
                        <?php $feature = $dash['topDrinks'][0]; ?>
                        <div class="dash-feature-drink">
                            <?php if (! empty($feature['imageUrl'])): ?>
                                <img class="dash-drink-img" src="<?= e($feature['imageUrl']) ?>" alt="<?= e($feature['name']) ?>" loading="lazy">
                            <?php else: ?>
                                <span class="dash-drink-img dash-drink-placeholder" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M4 8h13v6a5 5 0 0 1-5 5H9a5 5 0 0 1-5-5V8Z"/><path d="M17 9h1.5a2.5 2.5 0 0 1 0 5H17"/></svg>
                                </span>
                            <?php endif; ?>
                            <div class="dash-feature-info">
                                <span class="dash-rank">#1 BEST SELLER</span>
                                <strong class="dash-drink-name"><?= e($feature['name']) ?></strong>
                                <span class="dash-drink-meta"><?= (int) $feature['qty'] ?> sold <span>·</span> <?= e($feature['revenueText']) ?></span>
                            </div>
                        </div>
                        <?php if (count($dash['topDrinks']) > 1): ?>
                            <ul class="dash-drink-list">
                                <?php foreach (array_slice($dash['topDrinks'], 1) as $index => $drink): ?>
                                    <li>
                                        <span class="dash-rank-small">#<?= $index + 2 ?></span>
                                        <span class="dash-drink-name"><?= e($drink['name']) ?></span>
                                        <span class="dash-drink-meta"><?= (int) $drink['qty'] ?> <span>·</span> <?= e($drink['revenueText']) ?></span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="dash-empty">No completed sales in this period yet.</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-12 col-xl-6">
            <div class="card dash-card h-100">
                <div class="dash-card-head">
                    <div>
                        <h2>Low Stock Ingredients</h2>
                        <p>Ingredients below their minimum threshold</p>
                    </div>
                    <a class="dash-link" href="<?= e($dash['inventoryUrl'] ?? site_url('admin/inventory')) ?>">View All →</a>
                </div>
                <div class="card-body" data-field="lowStock">
                    <?php if (! empty($dash['lowStock'])): ?>
                        <ul class="dash-stock-list">
                            <?php foreach ($dash['lowStock'] as $row): ?>
                                <li class="dash-stock-row">
                                    <span class="dash-stock-icon<?= $row['critical'] ? ' critical' : '' ?>" aria-hidden="true">!</span>
                                    <div class="dash-stock-info">
                                        <strong><?= e($row['name']) ?></strong>
                                        <span>Minimum <?= e($row['thresholdText']) ?></span>
                                    </div>
                                    <span class="dash-stock-qty <?= $row['critical'] ? 'critical' : '' ?>"><?= e($row['remainingText']) ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <div class="dash-empty">All ingredients are above their threshold.</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>
</div>

<script type="application/json" id="dashboard-payload"><?= json_encode($dashboardPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?></script>
