<?php

use App\Filters\RoleFilter;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class RoleFilterTest extends CIUnitTestCase
{
    protected function tearDown(): void
    {
        service('session')->destroy();
        parent::tearDown();
    }

    public function testAnonymousUserIsRedirectedToLogin(): void
    {
        $session = service('session');
        $session->remove(['loggedIn', 'user']);

        $response = (new RoleFilter())->before(service('request'), 'admin');

        $this->assertInstanceOf(RedirectResponse::class, $response);
    }

    public function testCashierCannotEnterAdminArea(): void
    {
        $session = service('session');
        $session->set([
            'loggedIn' => true,
            'user'     => [
                'id'   => 2,
                'role' => 'cashier',
            ],
        ]);

        $response = (new RoleFilter())->before(service('request'), 'admin');

        $this->assertInstanceOf(RedirectResponse::class, $response);
    }

    public function testAdminCanEnterAdminArea(): void
    {
        $session = service('session');
        $session->set([
            'loggedIn' => true,
            'user'     => [
                'id'   => 1,
                'role' => 'admin',
            ],
        ]);

        $this->assertNull((new RoleFilter())->before(service('request'), 'admin'));
    }
}
