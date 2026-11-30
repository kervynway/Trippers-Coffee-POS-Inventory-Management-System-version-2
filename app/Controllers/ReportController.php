<?php

namespace App\Controllers;

use RuntimeException;

class ReportController extends BaseController
{
    public function index(): string
    {
        return $this->render('reports/index', $this->reportData(), 'Reports | Trippers Coffee');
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

        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $start)) {
            $start = date('Y-m-d');
        }
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $end)) {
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
