<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Blocks anonymous users from protected POS routes and refreshes the
 * session user from the database on every request.
 */
class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $session = service('session');

        if (! $session->get('loggedIn') || ! $session->get('user')) {
            return redirect()->to(site_url('login'));
        }

        $user = \Config\Database::connect()
            ->table('users')
            ->select('id, username, full_name, role, active')
            ->where('id', $session->get('user')['id'])
            ->where('active', 1)
            ->get()
            ->getRowArray();

        if ($user === null) {
            $session->destroy();

            return redirect()->to(site_url('login'))->with('error', 'Your account is no longer active.');
        }

        $session->set('user', $user);

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
