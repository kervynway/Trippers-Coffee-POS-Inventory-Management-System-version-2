<?php

namespace App\Controllers;

use Config\Services;

class ShiftController extends BaseController
{
    public function index(): string
    {
        $shifts = $this->db->table('shifts')
            ->select('shifts.*, users.full_name')
            ->join('users', 'users.id = shifts.cashier_id')
            ->orderBy('shifts.opened_at', 'DESC')
            ->limit(30)
            ->get()
            ->getResultArray();

        $active = $this->activeShift();
        $live   = ['orders' => 0, 'sales' => 0, 'cash' => 0];

        if ($active !== null) {
            $live = [
                'orders' => $this->db->table('orders')
                    ->where('shift_id', $active['id'])->where('status', 'completed')->countAllResults(),
                'sales'  => (float) ($this->db->table('orders')
                    ->selectSum('total', 'value')->where('shift_id', $active['id'])
                    ->where('status', 'completed')->get()->getRow()->value ?? 0),
                'cash'   => (float) ($this->db->table('orders')
                    ->selectSum('total', 'value')->where('shift_id', $active['id'])
                    ->where('status', 'completed')->where('payment_method', 'cash')
                    ->get()->getRow()->value ?? 0),
            ];
        }

        return $this->render('shifts/index', [
            'shifts'      => $shifts,
            'activeShift' => $active,
            'live'        => $live,
        ], 'Cashier Shifts | Trippers Coffee');
    }

    public function clockIn()
    {
        $validation = Services::validation();
        $validation->setRules([
            'opening_float' => 'required|numeric|greater_than_equal_to[0]',
        ]);

        if (! $validation->withRequest($this->request)->run()) {
            return redirect()->back()->withInput()->with('errors', $validation->getErrors());
        }

        if ($this->activeShift() !== null) {
            return redirect()->back()->with('error', 'You already have an open shift. Close it first.');
        }

        $now  = date('Y-m-d H:i:s');
        $data = [
            'cashier_id'    => $this->currentUserId(),
            'cashier_name'  => $this->currentUserName(),
            'opened_at'     => $now,
            'opening_float' => (float) $this->request->getPost('opening_float'),
            'status'        => 'open',
            'notes'         => trim((string) $this->request->getPost('notes')) ?: null,
            'created_at'    => $now,
        ];

        $this->db->table('shifts')->insert($data);
        $shiftId = $this->db->insertID();
        $this->session->set('shift_id', $shiftId);

        log_trippers_activity('Clocked in', 'Shift', 'Shift #' . $shiftId . ' opened with ' . money($data['opening_float']));

        return redirect()->to(site_url('pos'))->with('success', 'Shift started. Opening float recorded.');
    }

    public function clockOut()
    {
        $validation = Services::validation();
        $validation->setRules([
            'closing_count' => 'required|numeric|greater_than_equal_to[0]',
        ]);

        if (! $validation->withRequest($this->request)->run()) {
            return redirect()->back()->withInput()->with('errors', $validation->getErrors());
        }

        $shift = $this->activeShift();
        if ($shift === null) {
            return redirect()->back()->with('error', 'No open shift found for this cashier.');
        }

        $shiftId      = (int) $shift['id'];
        $closingCount = (float) $this->request->getPost('closing_count');

        $grossSales = (float) ($this->db->table('orders')
            ->selectSum('total', 'value')
            ->where('shift_id', $shiftId)
            ->where('status', 'completed')
            ->get()->getRow()->value ?? 0);

        $approvedRefunds = (float) ($this->db->table('refunds')
            ->selectSum('refunds.amount', 'value')
            ->join('orders', 'orders.id = refunds.order_id')
            ->where('orders.shift_id', $shiftId)
            ->where('refunds.status', 'approved')
            ->get()->getRow()->value ?? 0);

        $cashSales = (float) ($this->db->table('orders')
            ->selectSum('total', 'value')
            ->where('shift_id', $shiftId)
            ->where('status', 'completed')
            ->where('payment_method', 'cash')
            ->get()->getRow()->value ?? 0);

        $cashRefunds = (float) ($this->db->table('refunds')
            ->selectSum('refunds.amount', 'value')
            ->join('orders', 'orders.id = refunds.order_id')
            ->where('orders.shift_id', $shiftId)
            ->where('refunds.status', 'approved')
            ->where('orders.payment_method', 'cash')
            ->get()->getRow()->value ?? 0);

        $orderCount  = $this->db->table('orders')->where('shift_id', $shiftId)->where('status', 'completed')->countAllResults();
        $salesTotal  = max(0, $grossSales - $approvedRefunds);
        $expected    = (float) $shift['opening_float'] + $cashSales - $cashRefunds;
        $variance    = $closingCount - $expected;

        $this->db->table('shifts')->where('id', $shiftId)->update([
            'closed_at'     => date('Y-m-d H:i:s'),
            'closing_count' => $closingCount,
            'expected_cash' => $expected,
            'variance'      => $variance,
            'order_count'   => $orderCount,
            'sales_total'   => $salesTotal,
            'status'        => 'closed',
            'notes'         => trim((string) $this->request->getPost('notes')) ?: $shift['notes'],
        ]);

        $this->session->remove('shift_id');
        log_trippers_activity(
            'Clocked out',
            'Shift',
            sprintf('Shift #%d closed. Expected %s, counted %s, variance %s.', $shiftId, money($expected), money($closingCount), money($variance))
        );

        return redirect()->to(site_url('shifts'))->with('success', 'Shift closed and reconciled.');
    }
}
