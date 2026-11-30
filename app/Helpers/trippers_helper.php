<?php

use CodeIgniter\Database\BaseConnection;

if (! function_exists('money')) {
    /**
     * Format a peso amount consistently across POS, reports, and receipts.
     */
    function money($amount): string
    {
        return '₱' . number_format((float) $amount, 2);
    }
}

if (! function_exists('e')) {
    /**
     * Short alias for escaped output in views.
     */
    function e($value): string
    {
        return (string) esc($value);
    }
}

if (! function_exists('trippers_user')) {
    /**
     * Return the currently signed-in user from the session.
     */
    function trippers_user(): ?array
    {
        return service('session')->get('user');
    }
}

if (! function_exists('trippers_date')) {
    function trippers_date(?string $value = null): string
    {
        return date('Y-m-d', $value === null ? time() : strtotime($value));
    }
}

if (! function_exists('log_trippers_activity')) {
    /**
     * Append a row to the audit trail. Failures must not break a transaction.
     */
    function log_trippers_activity(string $action, string $module, string $details = '', ?int $userId = null): void
    {
        try {
            /** @var BaseConnection $db */
            $db = \Config\Database::connect();
            $user = $userId === null ? trippers_user() : null;

            $db->table('activity_logs')->insert([
                'user_id'    => $userId ?? ($user['id'] ?? null),
                'user_name'  => $user['full_name'] ?? ($user['username'] ?? 'System'),
                'action'     => $action,
                'module'     => $module,
                'details'    => $details,
                'ip_address' => service('request')->getIPAddress(),
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $exception) {
            log_message('error', 'Activity log failed: ' . $exception->getMessage());
        }
    }
}

if (! function_exists('status_badge')) {
    /**
     * Bootstrap badge class for the shared order/refund statuses.
     */
    function status_badge(string $status): string
    {
        $map = [
            'pending'    => 'secondary',
            'preparing'  => 'info',
            'ready'      => 'primary',
            'completed'  => 'success',
            'cancelled'  => 'danger',
            'approved'   => 'success',
            'rejected'   => 'danger',
            'open'       => 'warning',
            'closed'     => 'success',
            'refunded'   => 'danger',
        ];

        return '<span class="badge bg-' . ($map[$status] ?? 'secondary') . '">' . e(ucfirst($status)) . '</span>';
    }
}

if (! function_exists('trippers_setting')) {
    /**
     * Read a harmless local setting with an env fallback.
     */
    function trippers_setting(string $key, $default = null)
    {
        $value = env($key, null);

        return $value === null || $value === '' ? $default : $value;
    }
}
