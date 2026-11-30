<?php

namespace App\Controllers;

use App\Libraries\InventoryService;
use CodeIgniter\Controller;
use CodeIgniter\HTTP\CLIRequest;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;
use Psr\Log\LoggerInterface;

/**
 * Shared services for every authenticated controller.
 */
abstract class BaseController extends Controller
{
    protected $session;
    protected $user;
    protected InventoryService $inventory;
    protected $db;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger): void
    {
        parent::initController($request, $response, $logger);

        helper(['url', 'form', 'session', 'text', 'security', 'trippers']);

        $this->session   = service('session');
        $this->user      = $this->session->get('user');
        $this->db        = Database::connect();
        $this->inventory = new InventoryService();
    }

    /**
     * Render a page inside the shared Bootstrap admin shell.
     *
     * @param array<string, mixed> $data
     */
    protected function render(string $view, array $data = [], string $title = 'Trippers Coffee'): string
    {
        $data['title']       = $title;
        $data['currentUser'] = $this->user;
        $data['activeShift'] = $this->activeShift();
        $data['content']     = view($view, $data);

        return view('layouts/main', $data);
    }

    /**
     * Render a standalone page such as a printable receipt or report.
     *
     * @param array<string, mixed> $data
     */
    protected function standalone(string $view, array $data = [], string $title = 'Trippers Coffee'): string
    {
        $data['title']       = $title;
        $data['currentUser'] = $this->user;

        return view($view, $data);
    }

    /**
     * @param array<string, mixed> $payload
     */
    protected function json(array $payload, int $status = 200): ResponseInterface
    {
        return $this->response->setStatusCode($status)->setJSON($payload);
    }

    protected function currentUserId(): int
    {
        return (int) ($this->user['id'] ?? 0);
    }

    protected function currentUserName(): string
    {
        return (string) ($this->user['full_name'] ?? $this->user['username'] ?? 'System');
    }

    /**
     * Find the cashier's open shift for today's operating day.
     */
    protected function activeShift(): ?array
    {
        if ($this->currentUserId() === 0) {
            return null;
        }

        return $this->db->table('shifts')
            ->where('cashier_id', $this->currentUserId())
            ->where('status', 'open')
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();
    }

    /**
     * Orders must belong to an open shift before payment can be finalized.
     */
    protected function requireActiveShift(): array
    {
        $shift = $this->activeShift();

        if ($shift === null) {
            throw new \RuntimeException('Please clock in before taking payment.');
        }

        return $shift;
    }
}
