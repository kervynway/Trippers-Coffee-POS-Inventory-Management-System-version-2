<?php

namespace App\Controllers;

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

        return $this->render('customers/index', [
            'customers' => $builder->orderBy('id', 'DESC')->limit(100)->get()->getResultArray(),
            'search'    => $search,
        ], 'Loyalty Customers | Trippers Coffee');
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
