<?php

namespace App\Controllers;

use DateTimeImmutable;

class DashboardController extends BaseController
{
    private const PERIODS = ['today', 'week', 'month', 'year'];

    private const PERIOD_LABELS = [
        'today' => 'Today',
        'week'  => 'This Week',
        'month' => 'This Month',
        'year'  => 'This Year',
    ];

    private const COMPARISON_LABELS = [
        'today' => 'vs yesterday',
        'week'  => 'vs previous week',
        'month' => 'vs previous month',
        'year'  => 'vs last year',
    ];

    private const STATUS_META = [
        'pending'   => ['label' => 'Pending',          'color' => '#e6a24b'],
        'preparing' => ['label' => 'Preparing',        'color' => '#6fa8dc'],
        'ready'     => ['label' => 'Ready for Pickup', 'color' => '#8fd0a5'],
        'completed' => ['label' => 'Completed',        'color' => '#4fa97a'],
        'cancelled' => ['label' => 'Cancelled',        'color' => '#d2604f'],
    ];

    public function index(): string
    {
        $payload = $this->buildDashboardData($this->requestedPeriod());

        return $this->render('dashboard/index', [
            'dash'             => $payload,
            'dashboardPayload' => $payload,
        ], 'Dashboard | Trippers Coffee');
    }

    public function data()
    {
        return $this->json($this->buildDashboardData($this->requestedPeriod()));
    }

    private function requestedPeriod(): string
    {
        $period = strtolower(trim((string) $this->request->getGet('period')));

        return in_array($period, self::PERIODS, true) ? $period : 'today';
    }

    /**
     * Current window and an immediately preceding window of equal length.
     *
     * @return array<string, DateTimeImmutable|string>
     */
    private function window(string $period): array
    {
        $now = new DateTimeImmutable('now');

        $start = match ($period) {
            'week'  => $now->modify('-' . (int) $now->format('w') . ' days')->setTime(0, 0, 0),
            'month' => $now->modify('first day of this month')->setTime(0, 0, 0),
            'year'  => $now->modify('first day of january this year')->setTime(0, 0, 0),
            default => $now->setTime(0, 0, 0),
        };

        $seconds = max(1, $now->getTimestamp() - $start->getTimestamp());
        $previousEnd = $start->modify('-1 second');
        $previousStart = $previousEnd->modify('-' . $seconds . ' seconds');

        return [
            'start'         => $start->format('Y-m-d H:i:s'),
            'end'           => $now->format('Y-m-d H:i:s'),
            'previousStart' => $previousStart->format('Y-m-d H:i:s'),
            'previousEnd'   => $previousEnd->format('Y-m-d H:i:s'),
            'startDate'     => $start,
            'now'           => $now,
        ];
    }

    private function netSales(string $start, string $end): float
    {
        $gross = (float) ($this->db->table('orders')
            ->selectSum('total', 'value')
            ->where('status', 'completed')
            ->where('completed_at >=', $start)
            ->where('completed_at <=', $end)
            ->get()->getRow()->value ?? 0);

        $refunds = (float) ($this->db->table('refunds')
            ->selectSum('refunds.amount', 'value')
            ->join('orders', 'orders.id = refunds.order_id')
            ->where('refunds.status', 'approved')
            ->where('refunds.reviewed_at >=', $start)
            ->where('refunds.reviewed_at <=', $end)
            ->get()->getRow()->value ?? 0);

        return max(0, $gross - $refunds);
    }

    private function approvedRefunds(string $start, string $end): float
    {
        return (float) ($this->db->table('refunds')
            ->selectSum('amount', 'value')
            ->where('status', 'approved')
            ->where('reviewed_at >=', $start)
            ->where('reviewed_at <=', $end)
            ->get()->getRow()->value ?? 0);
    }

    /**
     * @return array{direction: string, label: string}
     */
    private function trend(float $current, float $previous): array
    {
        if ($previous <= 0.0) {
            return $current > 0.0
                ? ['direction' => 'new', 'label' => 'New']
                : ['direction' => 'flat', 'label' => '0%'];
        }

        $percent = (($current - $previous) / $previous) * 100;
        $direction = $percent > 0.05 ? 'up' : ($percent < -0.05 ? 'down' : 'flat');

        return [
            'direction' => $direction,
            'label'     => number_format(abs($percent), 1) . '%',
        ];
    }

    private function quantity(float $value): string
    {
        return rtrim(rtrim(number_format($value, 3), '0'), '.');
    }

    private function bucketExpression(string $period, string $column): string
    {
        return match ($period) {
            'today' => "DATE_FORMAT({$column}, '%H')",
            'year'  => "DATE_FORMAT({$column}, '%Y-%m')",
            default => "DATE({$column})",
        };
    }

    /**
     * @return array<int, array{key: string, label: string, full: string}>
     */
    private function buckets(string $period, DateTimeImmutable $start, DateTimeImmutable $now): array
    {
        $buckets = [];

        if ($period === 'today') {
            for ($hour = 0; $hour < 24; $hour++) {
                if ($hour === 0) {
                    $label = '12 AM';
                } elseif ($hour < 12) {
                    $label = $hour . ' AM';
                } elseif ($hour === 12) {
                    $label = '12 PM';
                } else {
                    $label = ($hour - 12) . ' PM';
                }

                $buckets[] = [
                    'key'   => str_pad((string) $hour, 2, '0', STR_PAD_LEFT),
                    'label' => $label,
                    'full'  => $now->format('M j, Y') . ' at ' . $label,
                ];
            }

            return $buckets;
        }

        if ($period === 'year') {
            $year = (int) $now->format('Y');
            for ($month = 1; $month <= (int) $now->format('n'); $month++) {
                $date = (new DateTimeImmutable())->setDate($year, $month, 1);
                $buckets[] = [
                    'key'   => $date->format('Y-m'),
                    'label' => $date->format('M'),
                    'full'  => $date->format('F Y'),
                ];
            }

            return $buckets;
        }

        $cursor = $start;
        while ($cursor <= $now) {
            $buckets[] = [
                'key'   => $cursor->format('Y-m-d'),
                'label' => $period === 'week' ? $cursor->format('D j') : $cursor->format('j'),
                'full'  => $cursor->format('l, F j, Y'),
            ];
            $cursor = $cursor->modify('+1 day');
        }

        return $buckets;
    }

    private function yearChartScaleMax(DateTimeImmutable $now): float
    {
        $start = $now->modify('first day of january this year')->setTime(0, 0, 0);
        $expression = $this->bucketExpression('year', 'completed_at');
        $rows = $this->db->table('orders')
            ->select($expression . ' AS bucket, SUM(total) AS value', false)
            ->where('status', 'completed')
            ->where('completed_at >=', $start->format('Y-m-d H:i:s'))
            ->where('completed_at <=', $now->format('Y-m-d H:i:s'))
            ->groupBy('bucket')
            ->get()->getResultArray();

        $maximum = 0.0;
        foreach ($rows as $row) {
            $maximum = max($maximum, (float) $row['value']);
        }

        return $maximum;
    }

    /**
     * @return array<string, mixed>
     */
    private function buildDashboardData(string $period): array
    {
        $window = $this->window($period);
        $start = $window['start'];
        $end = $window['end'];
        $previousStart = $window['previousStart'];
        $previousEnd = $window['previousEnd'];
        /** @var DateTimeImmutable $now */
        $now = $window['now'];
        /** @var DateTimeImmutable $startDate */
        $startDate = $window['startDate'];

        $sales = $this->netSales($start, $end);
        $previousSales = $this->netSales($previousStart, $previousEnd);
        $refunds = $this->approvedRefunds($start, $end);

        $totalOrders = $this->db->table('orders')
            ->where('created_at >=', $start)->where('created_at <=', $end)
            ->countAllResults();

        $previousTotalOrders = $this->db->table('orders')
            ->where('created_at >=', $previousStart)->where('created_at <=', $previousEnd)
            ->countAllResults();

        $completedOrders = $this->db->table('orders')
            ->where('status', 'completed')
            ->where('completed_at >=', $start)->where('completed_at <=', $end)
            ->countAllResults();

        $lowStockRows = $this->db->table('daily_stocks')
            ->select('ingredients.name, ingredients.unit, ingredients.low_stock_threshold, daily_stocks.current_qty')
            ->join('ingredients', 'ingredients.id = daily_stocks.ingredient_id')
            ->where('daily_stocks.stock_date', $now->format('Y-m-d'))
            ->where('daily_stocks.current_qty <=', 'ingredients.low_stock_threshold', false)
            ->where('ingredients.active', 1)
            ->orderBy('daily_stocks.current_qty', 'ASC')
            ->get()->getResultArray();

        $lowStock = [];
        foreach (array_slice($lowStockRows, 0, 5) as $row) {
            $remaining = (float) $row['current_qty'];
            $threshold = (float) $row['low_stock_threshold'];
            $lowStock[] = [
                'name'          => $row['name'],
                'remaining'     => $remaining,
                'remainingText' => $this->quantity($remaining) . ' ' . $row['unit'],
                'thresholdText' => $this->quantity($threshold) . ' ' . $row['unit'],
                'critical'      => $threshold > 0 && $remaining <= ($threshold / 2),
            ];
        }

        $topDrinkRows = $this->db->table('order_items')
            ->select('order_items.product_name, products.image_path, SUM(order_items.quantity) AS qty, SUM(order_items.line_total) AS revenue')
            ->join('orders', 'orders.id = order_items.order_id')
            ->join('products', 'products.id = order_items.product_id', 'left')
            ->where('orders.status', 'completed')
            ->where('orders.completed_at >=', $start)
            ->where('orders.completed_at <=', $end)
            ->groupBy('order_items.product_name, products.image_path')
            ->orderBy('qty', 'DESC')
            ->limit(3)
            ->get()->getResultArray();

        $topDrinks = [];
        foreach ($topDrinkRows as $row) {
            $topDrinks[] = [
                'name'        => $row['product_name'],
                'qty'         => (int) $row['qty'],
                'revenue'     => (float) $row['revenue'],
                'revenueText' => money($row['revenue']),
                'imageUrl'    => empty($row['image_path'])
                    ? null
                    : site_url('product-image/' . rawurlencode($row['image_path'])),
            ];
        }

        $buckets = $this->buckets($period, $startDate, $now);
        $salesExpression = $this->bucketExpression($period, 'completed_at');
        $refundExpression = $this->bucketExpression($period, 'reviewed_at');

        $salesRows = $this->db->table('orders')
            ->select($salesExpression . ' AS bucket, SUM(total) AS value', false)
            ->where('status', 'completed')
            ->where('completed_at >=', $start)
            ->where('completed_at <=', $end)
            ->groupBy('bucket')
            ->get()->getResultArray();

        $refundRows = $this->db->table('refunds')
            ->select($refundExpression . ' AS bucket, SUM(amount) AS value', false)
            ->where('status', 'approved')
            ->where('reviewed_at >=', $start)
            ->where('reviewed_at <=', $end)
            ->groupBy('bucket')
            ->get()->getResultArray();

        $salesByBucket = [];
        foreach ($salesRows as $row) {
            $salesByBucket[$row['bucket']] = (float) $row['value'];
        }
        $refundByBucket = [];
        foreach ($refundRows as $row) {
            $refundByBucket[$row['bucket']] = (float) $row['value'];
        }

        $chartLabels = [];
        $chartFullLabels = [];
        $chartValues = [];
        foreach ($buckets as $bucket) {
            $chartLabels[] = $bucket['label'];
            $chartFullLabels[] = $bucket['full'];
            $chartValues[] = round(max(0, ($salesByBucket[$bucket['key']] ?? 0) - ($refundByBucket[$bucket['key']] ?? 0)), 2);
        }

        $chartScaleMax = 0.0;
        if ($period === 'year') {
            foreach ($salesByBucket as $value) {
                $chartScaleMax = max($chartScaleMax, $value);
            }
        } else {
            $chartScaleMax = $this->yearChartScaleMax($now);
        }

        $statusRows = $this->db->table('orders')
            ->select('status, COUNT(*) AS value')
            ->where('created_at >=', $start)->where('created_at <=', $end)
            ->groupBy('status')
            ->get()->getResultArray();

        $statusCounts = [];
        foreach ($statusRows as $row) {
            $statusCounts[$row['status']] = (int) $row['value'];
        }

        $statuses = [];
        foreach (self::STATUS_META as $key => $meta) {
            $statuses[] = [
                'key'   => $key,
                'label' => $meta['label'],
                'color' => $meta['color'],
                'value' => $statusCounts[$key] ?? 0,
            ];
        }

        $salesTrend = $this->trend($sales, $previousSales);
        $ordersTrend = $this->trend((float) $totalOrders, (float) $previousTotalOrders);
        $completionRate = $totalOrders > 0 ? round(($completedOrders / $totalOrders) * 100) : 0;

        return [
            'period'            => $period,
            'periodLabel'       => self::PERIOD_LABELS[$period],
            'periodCaption'     => $this->periodCaption($period, $startDate, $now),
            'comparisonLabel'   => self::COMPARISON_LABELS[$period],
            'generatedDate'     => $now->format('l, F j, Y'),
            'generatedTime'     => $now->format('g:i A') . ' PHT',
            'sales'             => $sales,
            'salesText'         => money($sales),
            'salesTrend'        => $salesTrend,
            'refundsText'       => money($refunds),
            'totalOrders'       => $totalOrders,
            'totalOrdersText'   => number_format($totalOrders),
            'ordersTrend'       => $ordersTrend,
            'completedOrders'   => $completedOrders,
            'completedText'     => number_format($completedOrders),
            'completionRate'    => $completionRate,
            'lowStockCount'     => count($lowStockRows),
            'lowStock'          => $lowStock,
            'topDrinks'         => $topDrinks,
            'chart'             => [
                'labels'    => $chartLabels,
                'fullLabels'=> $chartFullLabels,
                'values'    => $chartValues,
                'scaleMax'  => $chartScaleMax,
            ],
            'statuses'          => $statuses,
            'statusTotal'       => array_sum(array_column($statuses, 'value')),
            'inventoryUrl'      => site_url('admin/inventory'),
            'refreshedAt'       => $now->format('Y-m-d H:i:s'),
        ];
    }

    private function periodCaption(string $period, DateTimeImmutable $startDate, DateTimeImmutable $now): string
    {
        return match ($period) {
            'week'  => $startDate->format('M j') . ' – ' . $startDate->modify('+6 days')->format('M j, Y'),
            'month' => $startDate->format('F') . ' 1–' . $startDate->modify('last day of this month')->format('j, Y'),
            'year'  => 'This year ' . $now->format('Y'),
            default => 'Today',
        };
    }
}
