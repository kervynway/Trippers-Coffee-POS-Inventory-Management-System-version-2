<?php

namespace App\Controllers;

use App\Libraries\LoyaltyProgram;
use Config\Services;

class CustomerController extends BaseController
{
    public function index(): string
    {
        $search = trim((string) ($this->request->getGet('q') ?? ''));
        $builder = $this->db->table('customers');

        if ($search !== '') {
            $builder->groupStart()
                ->like('name', $search)
                ->orLike('phone', $search)
                ->orLike('social_handle', $search)
            ->groupEnd();
        }

        $customers = array_map(static function (array $row): array {
            $name = trim((string) $row['name']);
            $row['display_name'] = $name !== '' ? $name : 'Unnamed customer';
            $row['initials'] = self::initials($name);
            $row['signature_count'] = min(LoyaltyProgram::SIGNATURES_PER_REWARD, max(0, (int) $row['signature_count']));
            $row['stamps_remaining'] = LoyaltyProgram::SIGNATURES_PER_REWARD - $row['signature_count'];
            $row['progress_percent'] = (int) round(($row['signature_count'] / LoyaltyProgram::SIGNATURES_PER_REWARD) * 100);
            $row['reward_ready'] = (int) $row['reward_available'] === 1;
            $row['reward_count'] = (int) $row['reward_count'];

            return $row;
        }, $builder->orderBy('id', 'DESC')->limit(100)->get()->getResultArray());

        return $this->render('customers/index', [
            'customers' => $customers,
            'search'    => $search,
        ], 'Loyalty Customers | Trippers Coffee');
    }

    private static function initials(string $name): string
    {
        $parts = preg_split('/\s+/', $name, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        if ($parts === []) {
            return '?';
        }

        $letters = array_map(static fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)), array_slice($parts, 0, 2));

        return implode('', $letters);
    }

    public function history($id)
    {
        $customer = $this->db->table('customers')
            ->select('id, name, phone, social_handle, signature_count, reward_available, reward_count, created_at')
            ->where('id', (int) $id)
            ->get()->getRowArray();

        if ($customer === null) {
            return $this->json(['ok' => false, 'message' => 'Customer not found.'], 404);
        }

        $name = trim((string) $customer['name']);
        $customer['display_name'] = $name !== '' ? $name : 'Unnamed customer';
        $customer['initials'] = self::initials($name);
        $customer['signature_count'] = min(LoyaltyProgram::SIGNATURES_PER_REWARD, max(0, (int) $customer['signature_count']));
        $customer['reward_ready'] = (int) $customer['reward_available'] === 1;
        $customer['reward_count'] = (int) $customer['reward_count'];

        $events = $this->db->table('loyalty_events')
            ->select('loyalty_events.id, loyalty_events.order_id, orders.order_no, loyalty_events.stamps_awarded, loyalty_events.reward_unlocked, loyalty_events.note, loyalty_events.created_at')
            ->join('orders', 'orders.id = loyalty_events.order_id', 'left')
            ->where('loyalty_events.customer_id', (int) $id)
            ->orderBy('loyalty_events.id', 'DESC')
            ->limit(50)
            ->get()->getResultArray();

        foreach ($events as &$event) {
            $event['stamps_awarded'] = (int) $event['stamps_awarded'];
            $event['reward_unlocked'] = (int) $event['reward_unlocked'] === 1;
            $event['note'] = (string) ($event['note'] ?? '');
            $event['date_text'] = date('M j, Y · g:i A', strtotime((string) $event['created_at']));
        }
        unset($event);

        return $this->json([
            'ok'       => true,
            'customer' => $customer,
            'events'   => $events,
        ]);
    }

    public function lookup()
    {
        $query = trim((string) ($this->request->getGet('q') ?? ''));
        $query = ltrim($query, '@');

        if ($query === '') {
            return $this->json(['ok' => true, 'customers' => []]);
        }

        $customers = $this->db->table('customers')
            ->select('id, name, phone, social_handle, signature_count, reward_available, reward_count')
            ->where('active', 1)
            ->groupStart()
                ->like('phone', $query)
                ->orLike('name', $query)
                ->orLike('social_handle', $query)
            ->groupEnd()
            ->limit(10)
            ->get()
            ->getResultArray();

        return $this->json(['ok' => true, 'customers' => $customers]);
    }

    public function show($id)
    {
        $customer = $this->db->table('customers')->where('id', (int) $id)->get()->getRowArray();

        if ($customer === null) {
            return $this->json(['ok' => false, 'message' => 'Customer not found.'], 404);
        }

        return $this->json(['ok' => true, 'customer' => $customer]);
    }

    public function store()
    {
        $validation = Services::validation();
        $validation->setRules([
            'name'  => 'required|max_length[120]',
            'phone' => 'max_length[30]',
        ]);

        if (! $validation->withRequest($this->request)->run()) {
            return $this->json(['ok' => false, 'errors' => $validation->getErrors()], 422);
        }

        $this->db->table('customers')->insert([
            'name'           => trim((string) $this->request->getPost('name')),
            'phone'          => trim((string) $this->request->getPost('phone')) ?: null,
            'email'          => trim((string) $this->request->getPost('email')) ?: null,
            'social_handle'  => ltrim(trim((string) $this->request->getPost('social_handle')), '@') ?: null,
            'active'         => 1,
            'created_at'     => date('Y-m-d H:i:s'),
        ]);

        $id = (int) $this->db->insertID();
        log_trippers_activity('Registered customer', 'Loyalty', 'Customer #' . $id);

        return $this->json([
            'ok' => true,
            'customer' => $this->db->table('customers')->where('id', $id)->get()->getRowArray(),
        ]);
    }
}
