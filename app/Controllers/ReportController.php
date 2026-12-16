<?php

namespace App\Controllers;

use RuntimeException;

class ReportController extends BaseController
{
    private const PERIODS = ['today', 'week', 'month', 'year', 'custom'];

    private const STATUS_META = [
        'pending'   => ['label' => 'Pending',          'color' => '#e6a24b'],
        'preparing' => ['label' => 'Preparing',        'color' => '#6fa8dc'],
        'ready'     => ['label' => 'Ready for Pickup', 'color' => '#8fd0a5'],
        'completed' => ['label' => 'Completed',        'color' => '#4fa97a'],
        'cancelled' => ['label' => 'Cancelled',        'color' => '#d2604f'],
    ];

    private const CATEGORY_COLORS = ['#e0b45c', '#a97bd4', '#6fa8dc', '#7fd0a0', '#e6a24b', '#d2604f', '#b9a58e'];

    public function index(): string
    {
        $payload = $this->buildReportData();

        return $this->render('reports/index', [
            'report'        => $payload,
            'reportPayload' => $payload,
        ], 'Reports | Trippers Coffee');
    }

    public function data()
    {
        return $this->json($this->buildReportData());
    }

    private function parseDate(string $value): ?\DateTimeImmutable
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        [$year, $month, $day] = array_map('intval', explode('-', $value));
        if (! checkdate($month, $day, $year)) {
            return null;
        }

        return (new \DateTimeImmutable())->setDate($year, $month, $day)->setTime(0, 0, 0);
    }

    /**
     * @return array{period: string, startDate: \DateTimeImmutable, endDate: \DateTimeImmutable, start: string, end: string}
     */
    private function requestedRange(): array
    {
        $period = strtolower(trim((string) $this->request->getGet('period')));
        if (! in_array($period, self::PERIODS, true)) {
            $period = 'today';
        }

        $now = new \DateTimeImmutable('now');
        $today = $now->setTime(0, 0, 0);

        if ($period === 'custom') {
            $startDate = $this->parseDate((string) $this->request->getGet('start')) ?? $today;
            $endDate = $this->parseDate((string) $this->request->getGet('end')) ?? $today;
            $startDate = $startDate > $today ? $today : $startDate;
            $endDate = $endDate > $today ? $today : $endDate;
            if ($endDate < $startDate) {
                [$startDate, $endDate] = [$endDate, $startDate];
            }
        } else {
            $startDate = match ($period) {
                'week'  => $now->modify('-' . (int) $now->format('w') . ' days')->setTime(0, 0, 0),
                'month' => $now->modify('first day of this month')->setTime(0, 0, 0),
                'year'  => $now->modify('first day of january this year')->setTime(0, 0, 0),
                default => $now->setTime(0, 0, 0),
            };
            $endDate = $now;
        }

        $end = $period === 'custom' ? $endDate->setTime(23, 59, 59) : $now;

        return [
            'period'    => $period,
            'startDate' => $startDate,
            'endDate'   => $endDate,
            'start'     => $startDate->format('Y-m-d H:i:s'),
            'end'       => $end->format('Y-m-d H:i:s'),
        ];
    }

    /**
     * @return array{type: string, buckets: array<int, array{key: string, label: string, full: string}>}
     */
    private function bucketPlan(string $period, \DateTimeImmutable $startDate, \DateTimeImmutable $endDate): array
    {
        $buckets = [];

        if ($period === 'today') {
            for ($hour = 0; $hour < 24; $hour++) {
                $label = $hour === 0 ? '12 AM' : ($hour < 12 ? $hour . ' AM' : ($hour === 12 ? '12 PM' : ($hour - 12) . ' PM'));
                $buckets[] = ['key' => str_pad((string) $hour, 2, '0', STR_PAD_LEFT), 'label' => $label, 'full' => $startDate->format('M j, Y') . ' at ' . $label];
            }

            return ['type' => 'hour', 'buckets' => $buckets];
        }

        if ($period === 'year') {
            $cursor = $startDate->setDate((int) $startDate->format('Y'), 1, 1);
            while ($cursor <= $endDate) {
                $buckets[] = ['key' => $cursor->format('Y-m'), 'label' => $cursor->format('M'), 'full' => $cursor->format('F Y')];
                $cursor = $cursor->modify('first day of next month');
            }

            return ['type' => 'month', 'buckets' => $buckets];
        }

        $days = (int) $startDate->diff($endDate->setTime(0, 0, 0))->format('%a') + 1;

        if ($period !== 'month' && $days > 180) {
            $cursor = $startDate->setDate((int) $startDate->format('Y'), (int) $startDate->format('n'), 1);
            while ($cursor <= $endDate) {
                $buckets[] = ['key' => $cursor->format('Y-m'), 'label' => $cursor->format('M'), 'full' => $cursor->format('F Y')];
                $cursor = $cursor->modify('first day of next month');
            }

            return ['type' => 'month', 'buckets' => $buckets];
        }

        if ($period === 'month' || ($period === 'custom' && $days > 31)) {
            $index = 0;
            $cursor = $startDate;
            while ($cursor <= $endDate) {
                $weekEnd = $cursor->modify('+6 days');
                $buckets[] = [
                    'key'   => (string) $index,
                    'label' => 'W' . ($index + 1),
                    'full'  => $cursor->format('M j') . ' – ' . $weekEnd->format('M j, Y'),
                ];
                $cursor = $cursor->modify('+7 days');
                $index++;
            }

            return ['type' => 'week', 'buckets' => $buckets];
        }

        $cursor = $startDate;
        while ($cursor <= $endDate) {
            $buckets[] = ['key' => $cursor->format('Y-m-d'), 'label' => $cursor->format('M j'), 'full' => $cursor->format('l, F j, Y')];
            $cursor = $cursor->modify('+1 day');
        }

        return ['type' => 'day', 'buckets' => $buckets];
    }

    private function bucketExpression(string $type, string $column, string $startDate): string
    {
        return match ($type) {
            'hour'  => "DATE_FORMAT({$column}, '%H')",
            'week'  => "FLOOR(DATEDIFF({$column}, '{$startDate}') / 7)",
            'month' => "DATE_FORMAT({$column}, '%Y-%m')",
            default => "DATE({$column})",
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function buildReportData(): array
    {
        $range = $this->requestedRange();
        $start = $range['start'];
        $end = $range['end'];
        $startDate = $range['startDate'];
        $endDate = $range['endDate'];

        $plan = $this->bucketPlan($range['period'], $startDate, $endDate);
        $salesExpression = $this->bucketExpression($plan['type'], 'completed_at', $startDate->format('Y-m-d'));
        $refundExpression = $this->bucketExpression($plan['type'], 'reviewed_at', $startDate->format('Y-m-d'));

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

        $labels = [];
        $fullLabels = [];
        $values = [];
        foreach ($plan['buckets'] as $bucket) {
            $labels[] = $bucket['label'];
            $fullLabels[] = $bucket['full'];
            $values[] = round(max(0, ($salesByBucket[$bucket['key']] ?? 0) - ($refundByBucket[$bucket['key']] ?? 0)), 2);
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

        $topDrinkRows = $this->db->table('order_items')
            ->select('order_items.product_name, SUM(order_items.quantity) AS qty')
            ->join('orders', 'orders.id = order_items.order_id')
            ->where('orders.status', 'completed')
            ->where('orders.completed_at >=', $start)
            ->where('orders.completed_at <=', $end)
            ->groupBy('order_items.product_name')
            ->orderBy('qty', 'DESC')
            ->limit(10)
            ->get()->getResultArray();

        $topDrinks = array_map(static fn (array $row): array => [
            'name' => $row['product_name'],
            'qty'  => (int) $row['qty'],
        ], $topDrinkRows);

        $categoryRows = $this->db->table('order_items')
            ->select('categories.name AS category, SUM(order_items.line_total) AS value')
            ->join('orders', 'orders.id = order_items.order_id')
            ->join('products', 'products.id = order_items.product_id')
            ->join('categories', 'categories.id = products.category_id')
            ->where('orders.status', 'completed')
            ->where('orders.completed_at >=', $start)
            ->where('orders.completed_at <=', $end)
            ->groupBy('categories.name')
            ->get()->getResultArray();

        $categoryRefundRows = $this->db->table('refunds')
            ->select('categories.name AS category, SUM(refunds.amount * (order_items.line_total / NULLIF(orders.total, 0))) AS value', false)
            ->join('orders', 'orders.id = refunds.order_id')
            ->join('order_items', 'order_items.order_id = orders.id')
            ->join('products', 'products.id = order_items.product_id')
            ->join('categories', 'categories.id = products.category_id')
            ->where('refunds.status', 'approved')
            ->where('refunds.reviewed_at >=', $start)
            ->where('refunds.reviewed_at <=', $end)
            ->groupBy('categories.name')
            ->get()->getResultArray();

        $categoryGross = [];
        foreach ($categoryRows as $row) {
            $categoryGross[$row['category']] = (float) $row['value'];
        }
        $categoryRefunds = [];
        foreach ($categoryRefundRows as $row) {
            $categoryRefunds[$row['category']] = (float) $row['value'];
        }

        $categories = [];
        $paletteIndex = 0;
        foreach ($categoryGross as $name => $value) {
            $net = round(max(0, $value - ($categoryRefunds[$name] ?? 0)), 2);
            if ($net > 0) {
                $categories[] = [
                    'name'        => $name,
                    'value'       => $net,
                    'revenueText' => money($net),
                    'color'       => self::CATEGORY_COLORS[$paletteIndex % count(self::CATEGORY_COLORS)],
                ];
                $paletteIndex++;
            }
        }
        usort($categories, static fn (array $a, array $b): int => $b['value'] <=> $a['value']);

        $categoryTotal = array_sum(array_column($categories, 'value'));
        foreach ($categories as &$category) {
            $category['percent'] = $categoryTotal > 0 ? round(($category['value'] / $categoryTotal) * 100, 1) : 0;
        }
        unset($category);

        return [
            'period'      => $range['period'],
            'startText'   => $startDate->format('Y-m-d'),
            'endText'     => $endDate->format('Y-m-d'),
            'rangeLabel'  => $this->rangeLabel($range['period'], $startDate, $endDate),
            'salesChart'  => [
                'labels'     => $labels,
                'fullLabels' => $fullLabels,
                'values'     => $values,
            ],
            'statuses'    => $statuses,
            'statusTotal' => array_sum(array_column($statuses, 'value')),
            'topDrinks'   => $topDrinks,
            'categories'  => $categories,
            'updatedAt'   => date('g:i A'),
        ];
    }

    private function rangeLabel(string $period, \DateTimeImmutable $startDate, \DateTimeImmutable $endDate): string
    {
        return match ($period) {
            'today' => 'Today',
            'week'  => $startDate->format('M j') . ' – ' . $startDate->modify('+6 days')->format('M j, Y'),
            'month' => $startDate->format('F') . ' 1–' . $startDate->modify('last day of this month')->format('j, Y'),
            'year'  => 'This year ' . $startDate->format('Y'),
            default => $startDate->format('M j, Y') . ' – ' . $endDate->format('M j, Y'),
        };
    }

    public function printView(): string
    {
        return $this->standalone('reports/print', $this->reportData(), 'Printable Report');
    }

    public function csv($type)
    {
        $data = $this->reportData();
        $type = strtolower((string) $type);

        switch ($type) {
            case 'sales':
                $rows = array_map(static fn ($row) => [
                    $row['method'], $row['orders'], $row['revenue'],
                ], $data['payments']);
                $rows[] = ['NET SALES', '', $data['netSales']];
                return $this->csvResponse('sales-' . $data['start'] . '-to-' . $data['end'] . '.csv', ['Payment Method', 'Orders', 'Revenue'], $rows);

            case 'drinks':
                $rows = array_map(static fn ($row) => [
                    $row['product_name'], $row['qty'], $row['revenue'],
                ], $data['topDrinks']);
                return $this->csvResponse('top-drinks-' . $data['start'] . '-to-' . $data['end'] . '.csv', ['Drink', 'Quantity', 'Revenue'], $rows);

            case 'inventory':
                $rows = array_map(static fn ($row) => [
                    $row['name'], $row['unit'], $row['opening_qty'], $row['current_qty'],
                    $row['low_stock_threshold'], $row['movement_in'], $row['waste'],
                ], $data['stock']);
                return $this->csvResponse('inventory-' . $data['start'] . '-to-' . $data['end'] . '.csv', ['Ingredient', 'Unit', 'Opening', 'Remaining', 'Threshold', 'Added', 'Waste'], $rows);

            case 'shifts':
                $rows = array_map(static fn ($row) => [
                    $row['cashier_name'], $row['opened_at'], $row['closed_at'], $row['opening_float'],
                    $row['sales_total'], $row['expected_cash'], $row['closing_count'], $row['variance'], $row['status'],
                ], $data['shifts']);
                return $this->csvResponse('shifts-' . $data['start'] . '-to-' . $data['end'] . '.csv', ['Cashier', 'Opened', 'Closed', 'Float', 'Sales', 'Expected Cash', 'Counted', 'Variance', 'Status'], $rows);

            case 'refunds':
                $rows = array_map(static fn ($row) => [
                    $row['refund_no'], $row['order_no'], $row['refund_type'], $row['amount'],
                    $row['reason'], $row['status'], $row['reviewed_at'],
                ], $data['refunds']);
                return $this->csvResponse('refunds-' . $data['start'] . '-to-' . $data['end'] . '.csv', ['Refund No', 'Order', 'Type', 'Amount', 'Reason', 'Status', 'Reviewed'], $rows);

            default:
                throw new RuntimeException('Unknown CSV report.');
        }
    }

    /**
     * Generate a portable SQL dump without relying on mysqldump being on PATH.
     */
    public function backup()
    {
        $lines = [
            '-- Trippers Coffee database backup',
            '-- Generated ' . date('Y-m-d H:i:s'),
            'SET FOREIGN_KEY_CHECKS=0;',
            '',
        ];

        foreach ($this->db->listTables() as $table) {
            $create = $this->db->query('SHOW CREATE TABLE `' . $table . '`')->getRowArray();
            $lines[] = 'DROP TABLE IF EXISTS `' . $table . '`;';
            $lines[] = ($create['Create Table'] ?? '') . ';';
            $lines[] = '';

            $rows = $this->db->table($table)->get()->getResultArray();
            if ($rows === []) {
                continue;
            }

            $columns = array_keys($rows[0]);
            foreach ($rows as $row) {
                $values = [];
                foreach ($columns as $column) {
                    $values[] = $row[$column] === null ? 'NULL' : $this->db->escape($row[$column]);
                }
                $lines[] = 'INSERT INTO `' . $table . '` (`' . implode('`, `', $columns) . '`) VALUES (' . implode(', ', $values) . ');';
            }
            $lines[] = '';
        }

        $lines[] = 'SET FOREIGN_KEY_CHECKS=1;';

        return $this->response
            ->setHeader('Content-Type', 'application/sql; charset=utf-8')
            ->setHeader('Content-Disposition', 'attachment; filename="trippers-coffee-pos-backup-' . date('Ymd-His') . '.sql"')
            ->setBody(implode("\n", $lines));
    }

    /**
     * @return array<string, mixed>
     */
    private function reportData(): array
    {
        $start = (string) ($this->request->getGet('start') ?? date('Y-m-d'));
        $end   = (string) ($this->request->getGet('end') ?? date('Y-m-d'));

        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $start)
            || ! checkdate((int) substr($start, 5, 2), (int) substr($start, 8, 2), (int) substr($start, 0, 4))
            || $start > date('Y-m-d')) {
            $start = date('Y-m-d');
        }
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $end)
            || ! checkdate((int) substr($end, 5, 2), (int) substr($end, 8, 2), (int) substr($end, 0, 4))
            || $end > date('Y-m-d')) {
            $end = date('Y-m-d');
        }
        if ($end < $start) {
            [$start, $end] = [$end, $start];
        }

        $gross = (float) ($this->db->table('orders')
            ->selectSum('total', 'value')
            ->where('status', 'completed')
            ->where('DATE(completed_at) >=', $start)
            ->where('DATE(completed_at) <=', $end)
            ->get()->getRow()->value ?? 0);

        $refundTotal = (float) ($this->db->table('refunds')
            ->selectSum('refunds.amount', 'value')
            ->where('refunds.status', 'approved')
            ->where('DATE(refunds.reviewed_at) >=', $start)
            ->where('DATE(refunds.reviewed_at) <=', $end)
            ->get()->getRow()->value ?? 0);

        $payments = $this->db->table('orders')
            ->select('payment_method AS method, COUNT(*) AS orders, SUM(total) AS revenue')
            ->where('status', 'completed')
            ->where('payment_method IS NOT NULL')
            ->where('DATE(completed_at) >=', $start)
            ->where('DATE(completed_at) <=', $end)
            ->groupBy('payment_method')
            ->orderBy('revenue', 'DESC')
            ->get()
            ->getResultArray();

        $topDrinks = $this->db->table('order_items')
            ->select('order_items.product_name, SUM(order_items.quantity) AS qty, SUM(order_items.line_total) AS revenue')
            ->join('orders', 'orders.id = order_items.order_id')
            ->where('orders.status', 'completed')
            ->where('DATE(orders.completed_at) >=', $start)
            ->where('DATE(orders.completed_at) <=', $end)
            ->groupBy('order_items.product_name')
            ->orderBy('qty', 'DESC')
            ->limit(15)
            ->get()
            ->getResultArray();

        $shifts = $this->db->table('shifts')
            ->where('DATE(closed_at) >=', $start)
            ->where('DATE(closed_at) <=', $end)
            ->orderBy('closed_at', 'DESC')
            ->get()
            ->getResultArray();

        $stock = $this->db->table('daily_stocks')
            ->select('daily_stocks.*, ingredients.name, ingredients.unit, ingredients.low_stock_threshold,
                COALESCE(SUM(CASE WHEN stock_movements.movement_type = \'in\' THEN stock_movements.quantity ELSE 0 END), 0) AS movement_in,
                COALESCE(SUM(CASE WHEN stock_movements.movement_type = \'waste\' THEN ABS(stock_movements.quantity) ELSE 0 END), 0) AS waste')
            ->join('ingredients', 'ingredients.id = daily_stocks.ingredient_id')
            ->join('stock_movements', 'stock_movements.daily_stock_id = daily_stocks.id', 'left')
            ->where('daily_stocks.stock_date >=', $start)
            ->where('daily_stocks.stock_date <=', $end)
            ->groupBy('daily_stocks.id')
            ->orderBy('daily_stocks.stock_date', 'DESC')
            ->get()
            ->getResultArray();

        $refunds = $this->db->table('refunds')
            ->select('refunds.*, orders.order_no')
            ->join('orders', 'orders.id = refunds.order_id')
            ->where('DATE(refunds.created_at) >=', $start)
            ->where('DATE(refunds.created_at) <=', $end)
            ->orderBy('refunds.id', 'DESC')
            ->get()
            ->getResultArray();

        return [
            'start'       => $start,
            'end'         => $end,
            'grossSales'  => $gross,
            'refundTotal' => $refundTotal,
            'netSales'    => max(0, $gross - $refundTotal),
            'payments'    => $payments,
            'topDrinks'   => $topDrinks,
            'shifts'      => $shifts,
            'stock'       => $stock,
            'refunds'     => $refunds,
            'orderCount'  => $this->db->table('orders')
                ->where('status', 'completed')
                ->where('DATE(completed_at) >=', $start)
                ->where('DATE(completed_at) <=', $end)
                ->countAllResults(),
        ];
    }

    /**
     * @param array<int, string>          $headers
     * @param array<int, array<int, mixed>> $rows
     */
    private function csvResponse(string $filename, array $headers, array $rows)
    {
        $handle = fopen('php://temp', 'w+');
        fputcsv($handle, $headers);
        foreach ($rows as $row) {
            fputcsv($handle, $row);
        }
        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=utf-8')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->setBody($csv ?: '');
    }
}
