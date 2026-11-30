<?php

namespace App\Controllers;

use RuntimeException;

class RefundController extends BaseController
{
    public function index(): string
    {
        $refunds = $this->db->table('refunds')
            ->select('refunds.*, orders.order_no, orders.total AS order_total, orders.payment_method, orders.status AS order_status, requester.full_name AS requested_name, reviewer.full_name AS reviewed_name')
            ->join('orders', 'orders.id = refunds.order_id')
            ->join('users requester', 'requester.id = refunds.requested_by', 'left')
            ->join('users reviewer', 'reviewer.id = refunds.reviewed_by', 'left')
            ->orderBy('refunds.id', 'DESC')
            ->limit(100)
            ->get()
            ->getResultArray();

        return $this->render('refunds/index', [
            'refunds' => $refunds,
            'orders'  => $this->db->table('orders')
                ->select('id, order_no, total, status')
                ->whereIn('status', ['completed', 'ready'])
                ->orderBy('id', 'DESC')
                ->limit(100)
                ->get()
                ->getResultArray(),
        ], 'Void & Refunds | Trippers Coffee');
    }

    public function store()
    {
        try {
            $orderId = (int) $this->request->getPost('order_id');
            $order   = $this->db->table('orders')->where('id', $orderId)->get()->getRowArray();

            if ($order === null) {
                throw new RuntimeException('Order not found.');
            }

            $amount = (float) $this->request->getPost('amount');
            $reason = trim((string) $this->request->getPost('reason'));
            $type   = (string) $this->request->getPost('refund_type');

            if ($amount <= 0 || $amount > (float) $order['total']) {
                throw new RuntimeException('Refund amount must be between zero and the order total.');
            }
            if ($reason === '') {
                throw new RuntimeException('A reason is required.');
            }
            if (! in_array($type, ['void', 'refund'], true)) {
                throw new RuntimeException('Invalid refund type.');
            }

            $this->db->table('refunds')->insert([
                'refund_no'    => $this->nextRefundNo(),
                'order_id'     => $orderId,
                'refund_type'  => $type,
                'amount'       => $amount,
                'reason'       => $reason,
                'status'       => 'pending',
                'restock'      => $this->request->getPost('restock') !== null ? 1 : 0,
                'requested_by' => $this->currentUserId(),
                'created_at'   => date('Y-m-d H:i:s'),
            ]);

            log_trippers_activity('Requested ' . $type, 'Refund', 'Order #' . $orderId . ' amount ' . money($amount));

            return redirect()->back()->with('success', 'Refund request submitted for owner approval.');
        } catch (\Throwable $exception) {
            return redirect()->back()->with('error', $exception->getMessage());
        }
    }

    public function reviewForm($id): string
    {
        $refund = $this->db->table('refunds')
            ->select('refunds.*, orders.order_no, orders.total AS order_total, orders.status AS order_status')
            ->join('orders', 'orders.id = refunds.order_id')
            ->where('refunds.id', (int) $id)
            ->get()
            ->getRowArray();

        if ($refund === null) {
            show_404();
        }

        return $this->render('refunds/review', ['refund' => $refund], 'Review Refund | Trippers Coffee');
    }

    public function review($id)
    {
        try {
            $decision = (string) $this->request->getPost('decision');
            if (! in_array($decision, ['approve', 'reject'], true)) {
                throw new RuntimeException('Invalid review decision.');
            }

            $refund = $this->db->table('refunds')->where('id', (int) $id)->where('status', 'pending')->get()->getRowArray();
            if ($refund === null) {
                throw new RuntimeException('This request has already been reviewed.');
            }

            $order = $this->db->table('orders')->where('id', $refund['order_id'])->get()->getRowArray();

            $this->db->transStart();

            $this->db->table('refunds')->where('id', (int) $id)->update([
                'status'      => $decision === 'approve' ? 'approved' : 'rejected',
                'reviewed_by' => $this->currentUserId(),
                'reviewed_at' => date('Y-m-d H:i:s'),
            ]);

            if ($decision === 'approve' && $order !== null) {
                if ((int) $refund['restock'] === 1 && (int) $order['stock_deducted'] === 1) {
                    $this->inventory->restockOrder(
                        (int) $order['id'],
                        date('Y-m-d'),
                        $this->currentUserId(),
                        $this->currentUserName(),
                        (int) $id
                    );
                    $this->db->table('orders')->where('id', $order['id'])->update(['stock_deducted' => 2]);
                }

                $fullVoid = $refund['refund_type'] === 'void'
                    || (float) $refund['amount'] >= (float) $order['total'];

                if ($fullVoid) {
                    $this->db->table('orders')->where('id', $order['id'])->update([
                        'status'             => 'cancelled',
                        'cancellation_reason'=> 'Approved void/refund #' . $id,
                        'cancelled_at'       => date('Y-m-d H:i:s'),
                        'updated_at'         => date('Y-m-d H:i:s'),
                    ]);
                }
            }

            $this->db->transComplete();
            if ($this->db->transStatus() === false) {
                throw new RuntimeException('Review could not be saved.');
            }

            log_trippers_activity(ucfirst($decision) . ' refund', 'Refund', 'Request #' . $id);

            return redirect()->to(site_url('refunds'))->with('success', 'Refund request ' . $decision . 'd.');
        } catch (\Throwable $exception) {
            try {
                if ($this->db->transStatus() !== false) {
                    $this->db->transRollback();
                }
            } catch (\Throwable $ignored) {
                log_message('error', 'Refund rollback failed.');
            }

            return redirect()->back()->with('error', $exception->getMessage());
        }
    }

    private function nextRefundNo(): string
    {
        $prefix = 'RFD-' . date('Ymd') . '-';
        $count  = $this->db->table('refunds')->like('refund_no', $prefix, 'after')->countAllResults();

        return $prefix . str_pad((string) ($count + 1), 4, '0', STR_PAD_LEFT);
    }
}
