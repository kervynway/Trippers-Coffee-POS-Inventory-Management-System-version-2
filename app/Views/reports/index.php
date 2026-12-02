<?php
$report = $report ?? [];
$period = $report['period'] ?? 'today';
$periods = [
    'today'  => 'Today',
    'week'   => 'This Week',
    'month'  => 'This Month',
    'year'   => 'This Year',
    'custom' => 'Custom Date Range',
];
$filters = [
    'salesTrend' => ['label' => 'Net sales', 'color' => '#e0b45c'],
    'topDrinks'  => ['label' => 'Drinks sold', 'color' => '#e0b45c'],
];
?>
<div class="reports-page">
    <header class="reports-header">
        <div class="reports-heading">
            <h1>Reports</h1>
            <p>Explore your business performance with easy-to-read insights.</p>
        </div>
        <div class="reports-controls">
            <div class="report-filters" role="group" aria-label="Report date range">
                <?php foreach ($periods as $key => $label): ?>
                    <a href="<?= e(site_url('admin/reports?period=' . $key)) ?>"
                       class="report-filter<?= $key === $period ? ' active' : '' ?>"
                       data-period="<?= e($key) ?>"
                       aria-pressed="<?= $key === $period ? 'true' : 'false' ?>"><?= e($label) ?></a>
                <?php endforeach; ?>
            </div>
            <div class="reports-range" data-custom-range<?= $period === 'custom' ? '' : ' hidden' ?>>
                <input class="report-date" type="date" aria-label="Start date" data-range-start value="<?= e($report['startText'] ?? date('Y-m-d')) ?>">
                <span class="report-range-dash">–</span>
                <input class="report-date" type="date" aria-label="End date" data-range-end value="<?= e($report['endText'] ?? date('Y-m-d')) ?>">
                <button class="report-apply" type="button" data-apply-range>Apply</button>
            </div>
        </div>
    </header>

    <div class="row g-3 report-grid">
        <div class="col-12 col-xl-6">
            <div class="card report-card h-100">
                <div class="report-head">
                    <div>
                        <h2>Sales Trend</h2>
                        <p>Net revenue <span data-report-range><?= e($report['rangeLabel'] ?? '') ?></span></p>
                    </div>
                    <span class="report-key"><span style="background-color: <?= e($filters['salesTrend']['color']) ?>"></span> <?= e($filters['salesTrend']['label']) ?></span>
                </div>
                <div class="card-body">
                    <div class="report-chart-wrap">
                        <canvas id="salesTrendChart" class="report-canvas" role="img" aria-label="Line chart of net sales revenue over the selected date range"></canvas>
                        <div class="report-tooltip" id="salesTrendTooltip" hidden></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-xl-6">
            <div class="card report-card h-100">
                <div class="report-head">
                    <div>
                        <h2>Order Status</h2>
                        <p>Distribution of orders <span data-report-range><?= e($report['rangeLabel'] ?? '') ?></span></p>
                    </div>
                </div>
                <div class="card-body report-donut-body">
                    <div class="report-donut-wrap">
                        <div class="report-donut-holder">
                            <canvas id="orderStatusChart" class="report-donut-canvas" role="img" aria-label="Donut chart of order statuses"></canvas>
                            <div class="report-donut-center">
                                <strong data-field="statusTotal"><?= (int) ($report['statusTotal'] ?? 0) ?></strong>
                                <span>Orders</span>
                            </div>
                            <div class="report-tooltip" id="orderStatusTooltip" hidden></div>
                        </div>
                        <ul class="report-legend" data-field="statusLegend">
                            <?php foreach ($report['statuses'] ?? [] as $status): ?>
                                <li>
                                    <span class="report-dot" style="background-color: <?= e($status['color']) ?>"></span>
                                    <span class="report-legend-label"><?= e($status['label']) ?></span>
                                    <strong><?= (int) $status['value'] ?></strong>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-xl-6">
            <div class="card report-card h-100">
                <div class="report-head">
                    <div>
                        <h2>Top-Selling Drinks</h2>
                        <p>Quantity sold <span data-report-range><?= e($report['rangeLabel'] ?? '') ?></span></p>
                    </div>
                    <span class="report-key"><span style="background-color: <?= e($filters['topDrinks']['color']) ?>"></span> <?= e($filters['topDrinks']['label']) ?></span>
                </div>
                <div class="card-body">
                    <div class="report-chart-wrap">
                        <canvas id="topDrinksChart" class="report-canvas" role="img" aria-label="Bar chart of best-selling drinks by quantity"></canvas>
                        <div class="report-tooltip" id="topDrinksTooltip" hidden></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-xl-6">
            <div class="card report-card h-100">
                <div class="report-head">
                    <div>
                        <h2>Revenue by Category</h2>
                        <p>Net revenue share <span data-report-range><?= e($report['rangeLabel'] ?? '') ?></span></p>
                    </div>
                </div>
                <div class="card-body report-donut-body">
                    <div class="report-donut-wrap">
                        <div class="report-donut-holder">
                            <canvas id="categoryChart" class="report-donut-canvas" role="img" aria-label="Donut chart of revenue share by product category"></canvas>
                            <div class="report-donut-center report-donut-center-small">
                                <strong data-field="categoryCount"><?= count($report['categories'] ?? []) ?></strong>
                                <span>Categories</span>
                            </div>
                            <div class="report-tooltip" id="categoryTooltip" hidden></div>
                        </div>
                        <ul class="report-legend report-legend-wide" data-field="categoryLegend">
                            <?php foreach ($report['categories'] ?? [] as $category): ?>
                                <li>
                                    <span class="report-dot" style="background-color: <?= e($category['color'] ?? '#e0b45c') ?>"></span>
                                    <span class="report-legend-label"><?= e($category['name']) ?></span>
                                    <strong><?= e($category['revenueText']) ?></strong>
                                    <span class="report-percent"><?= e($category['percent']) ?>%</span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script type="application/json" id="reports-payload"><?= json_encode($reportPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?></script>
