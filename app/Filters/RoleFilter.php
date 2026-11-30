<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Role guard. An admin may enter any area; cashiers are limited to POS work.
 */
class RoleFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $session = service('session');
        $user    = $session->get('user');

        if (! $session->get('loggedIn') || ! $user) {
            return redirect()->to(site_url('login'));
        }

        $required = is_array($arguments) ? ($arguments[0] ?? null) : $arguments;

        if ($required !== null && $user['role'] !== 'admin' && $user['role'] !== $required) {
            return redirect()->to(site_url('dashboard'))->with('error', 'You do not have permission to view that page.');
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
