<?php

namespace App\Controllers;

class DashboardController extends BaseController
{
    public function index(): string
    {
        $today = date('Y-m-d');

        $grossSales = (float) ($this->db->table('orders')
            ->selectSum('total', 'value')
            ->where('status', 'completed')
            ->where('DATE(completed_at)', $today)
            ->get()->getRow()->value ?? 0);

        $refunds = (float) ($this->db->table('refunds')
            ->selectSum('refunds.amount', 'value')
            ->join('orders', 'orders.id = refunds.order_id')
            ->where('refunds.status', 'approved')
            ->where('DATE(refunds.reviewed_at)', $today)
            ->get()->getRow()->value ?? 0);

        $ordersToday = $this->db->table('orders')
            ->where('status', 'completed')
            ->where('DATE(completed_at)', $today)
            ->countAllResults();

        $lowStock = $this->db->table('daily_stocks')
            ->select('daily_stocks.*, ingredients.name, ingredients.unit, ingredients.low_stock_threshold')
            ->join('ingredients', 'ingredients.id = daily_stocks.ingredient_id')
            ->where('daily_stocks.stock_date', $today)
            ->where('daily_stocks.current_qty <=', 'ingredients.low_stock_threshold', false)
            ->orderBy('daily_stocks.current_qty', 'ASC')
            ->get()
            ->getResultArray();

        $topDrinks = $this->db->table('order_items')
            ->select('order_items.product_name, SUM(order_items.quantity) AS qty, SUM(order_items.line_total) AS revenue')
            ->join('orders', 'orders.id = order_items.order_id')
            ->where('orders.status', 'completed')
            ->where('DATE(orders.completed_at)', $today)
            ->groupBy('order_items.product_name')
            ->orderBy('qty', 'DESC')
            ->limit(5)
            ->get()
            ->getResultArray();

        $recentOrders = $this->db->table('orders')
            ->select('orders.id, orders.order_no, orders.order_type, orders.status, orders.total, orders.created_at, customers.name AS customer_name')
            ->join('customers', 'customers.id = orders.customer_id', 'left')
            ->orderBy('orders.id', 'DESC')
            ->limit(6)
            ->get()
            ->getResultArray();

        return $this->render('dashboard/index', [
            'salesToday'    => max(0, $grossSales - $refunds),
            'ordersToday'   => $ordersToday,
            'lowStock'      => $lowStock,
            'topDrinks'     => $topDrinks,
            'recentOrders'  => $recentOrders,
            'pendingOrders' => $this->db->table('orders')->whereIn('status', ['pending', 'preparing', 'ready'])->countAllResults(),
        ], 'Dashboard | Trippers Coffee');
    }
}
