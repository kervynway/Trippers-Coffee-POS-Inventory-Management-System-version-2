<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddPaymentFailureReason extends Migration
{
    public function up(): void
    {
        if (! $this->db->fieldExists('payment_failure_reason', 'orders')) {
            $this->forge->addColumn('orders', [
                'payment_failure_reason' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                    'after'      => 'cancellation_reason',
                ],
            ]);
        }
    }

    public function down(): void
    {
        if ($this->db->fieldExists('payment_failure_reason', 'orders')) {
            $this->forge->dropColumn('orders', 'payment_failure_reason');
        }
    }
}
