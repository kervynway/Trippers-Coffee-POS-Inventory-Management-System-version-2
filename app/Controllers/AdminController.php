<?php

namespace App\Controllers;

use Config\Services;

class AdminController extends BaseController
{
    public function users(): string
    {
        return $this->render('admin/users', [
            'users' => $this->db->table('users')->orderBy('id', 'ASC')->get()->getResultArray(),
        ], 'Users | Trippers Coffee');
    }

    public function storeUser()
    {
        $id       = (int) $this->request->getPost('id');
        $password = (string) $this->request->getPost('password');

        $rules = [
            'username'  => 'required|max_length[50]|is_unique[users.username,id,' . $id . ']',
            'full_name' => 'required|max_length[100]',
            'role'      => 'required|in_list[admin,cashier]',
        ];
        if ($id === 0 || $password !== '') {
            $rules['password'] = 'required|min_length[6]';
        }

        $validation = Services::validation();
        $validation->setRules($rules);

        if (! $validation->withRequest($this->request)->run()) {
            return redirect()->back()->withInput()->with('errors', $validation->getErrors());
        }

        $data  = [
            'username'  => strtolower(trim((string) $this->request->getPost('username'))),
            'full_name' => trim((string) $this->request->getPost('full_name')),
            'email'     => trim((string) $this->request->getPost('email')) ?: null,
            'role'      => (string) $this->request->getPost('role'),
            'active'    => $this->request->getPost('active') !== null ? 1 : 0,
            'updated_at'=> date('Y-m-d H:i:s'),
        ];

        if ($password !== '') {
            $data['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
        }

        try {
            if ($id > 0) {
                $this->db->table('users')->where('id', $id)->update($data);
                if (! $this->db->affectedRows()) {
                    $existing = $this->db->table('users')->where('id', $id)->get()->getRowArray();
                    if ($existing === null) {
                        throw new \RuntimeException('User not found.');
                    }
                }
                $message = 'User updated.';
            } else {
                $data['created_at'] = date('Y-m-d H:i:s');
                $this->db->table('users')->insert($data);
                $message = 'User created.';
            }

            log_trippers_activity('Saved user', 'Admin', $data['username']);

            return redirect()->back()->with('success', $message);
        } catch (\Throwable $exception) {
            return redirect()->back()->with('error', $exception->getMessage());
        }
    }

    public function toggleUser($id)
    {
        $user = $this->db->table('users')->where('id', (int) $id)->get()->getRowArray();
        if ($user === null) {
            return redirect()->back()->with('error', 'User not found.');
        }

        $this->db->table('users')->where('id', (int) $id)->update([
            'active'     => (int) $user['active'] === 1 ? 0 : 1,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        log_trippers_activity('Toggled user', 'Admin', $user['username']);

        return redirect()->back()->with('success', 'User access updated.');
    }

    public function resetPassword($id)
    {
        $validation = Services::validation();
        $validation->setRules(['new_password' => 'required|min_length[6]']);

        if (! $validation->withRequest($this->request)->run()) {
            return redirect()->back()->with('errors', $validation->getErrors());
        }

        $this->db->table('users')->where('id', (int) $id)->update([
            'password_hash' => password_hash((string) $this->request->getPost('new_password'), PASSWORD_DEFAULT),
            'updated_at'    => date('Y-m-d H:i:s'),
        ]);

        log_trippers_activity('Reset password', 'Admin', 'User #' . (int) $id);

        return redirect()->back()->with('success', 'Password reset.');
    }

    public function activity(): string
    {
        $builder = $this->db->table('activity_logs');

        $module = (string) ($this->request->getGet('module') ?? '');
        if ($module !== '') {
            $builder->where('module', $module);
        }

        return $this->render('admin/activity', [
            'logs'    => $builder->orderBy('id', 'DESC')->limit(200)->get()->getResultArray(),
            'modules' => $this->db->table('activity_logs')->select('module')->distinct()->get()->getResultArray(),
            'module'  => $module,
        ], 'Activity Log | Trippers Coffee');
    }
}
