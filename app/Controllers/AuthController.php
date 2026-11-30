<?php

namespace App\Controllers;

use Config\Services;

class AuthController extends BaseController
{
    public function index()
    {
        return $this->session->get('loggedIn')
            ? redirect()->to(site_url('dashboard'))
            : redirect()->to(site_url('login'));
    }

    public function login(): string
    {
        return $this->render('auth/login', [], 'Sign in | Trippers Coffee');
    }

    public function attempt()
    {
        $validation = Services::validation();
        $validation->setRules([
            'username' => 'required|max_length[50]',
            'password' => 'required',
        ]);

        if (! $validation->withRequest($this->request)->run()) {
            return redirect()->back()->withInput()->with('errors', $validation->getErrors());
        }

        $username = strtolower(trim((string) $this->request->getPost('username')));
        $password = (string) $this->request->getPost('password');
        $now      = date('Y-m-d H:i:s');

        $user = $this->db->table('users')->where('username', $username)->get()->getRowArray();

        if ($user === null) {
            log_trippers_activity('Failed login', 'Auth', 'Unknown username: ' . $username);
            return redirect()->back()->withInput()->with('error', 'Invalid username or password.');
        }

        if (! empty($user['locked_until']) && strtotime($user['locked_until']) > time()) {
            $minutes = (int) ceil((strtotime($user['locked_until']) - time()) / 60);
            return redirect()->back()->withInput()->with('error', "Account locked. Try again in {$minutes} minute(s).");
        }

        if (! password_verify($password, $user['password_hash'])) {
            $attempts  = (int) $user['failed_attempts'] + 1;
            $lockedFor = $attempts >= 5 ? date('Y-m-d H:i:s', strtotime('+15 minutes')) : null;

            $this->db->table('users')->where('id', $user['id'])->update([
                'failed_attempts' => $attempts,
                'locked_until'    => $lockedFor,
                'updated_at'      => $now,
            ]);

            log_trippers_activity('Failed login', 'Auth', 'Password failed for ' . $username, (int) $user['id']);

            $message = $lockedFor !== null
                ? 'Too many failed attempts. Account locked for 15 minutes.'
                : 'Invalid username or password.';

            return redirect()->back()->withInput()->with('error', $message);
        }

        if ((int) $user['active'] !== 1) {
            return redirect()->back()->withInput()->with('error', 'This account is inactive. Ask the owner to reactivate it.');
        }

        $this->db->table('users')->where('id', $user['id'])->update([
            'failed_attempts' => 0,
            'locked_until'    => null,
            'updated_at'      => $now,
        ]);

        $this->session->set([
            'loggedIn' => true,
            'user'     => [
                'id'        => (int) $user['id'],
                'username'  => $user['username'],
                'full_name' => $user['full_name'],
                'role'      => $user['role'],
            ],
        ]);

        log_trippers_activity('Logged in', 'Auth', 'Welcome ' . $user['full_name'], (int) $user['id']);

        return redirect()->to(site_url('dashboard'))->with('success', 'Welcome back, ' . $user['full_name'] . '!');
    }

    public function logout()
    {
        log_trippers_activity('Logged out', 'Auth', 'Session ended');
        $this->session->destroy();

        return redirect()->to(site_url('login'))->with('success', 'You have been signed out.');
    }
}
