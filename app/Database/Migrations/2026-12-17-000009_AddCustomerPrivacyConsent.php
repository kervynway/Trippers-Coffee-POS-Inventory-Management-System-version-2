<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddCustomerPrivacyConsent extends Migration
{
    public function up(): void
    {
        $columns = [];

        if (! $this->db->fieldExists('privacy_consent_at', 'customers')) {
            $columns['privacy_consent_at'] = [
                'type' => 'DATETIME',
                'null' => true,
                'after' => 'created_at',
            ];
        }

        if (! $this->db->fieldExists('privacy_notice_version', 'customers')) {
            $columns['privacy_notice_version'] = [
                'type' => 'VARCHAR',
                'constraint' => 32,
                'null' => true,
                'after' => 'privacy_consent_at',
            ];
        }

        if (! $this->db->fieldExists('privacy_consent_by', 'customers')) {
            $columns['privacy_consent_by'] = [
                'type' => 'INT',
                'constraint' => 10,
                'unsigned' => true,
                'null' => true,
                'after' => 'privacy_notice_version',
            ];
        }

        if ($columns !== []) {
            $this->forge->addColumn('customers', $columns);
        }
    }

    public function down(): void
    {
        foreach (['privacy_consent_by', 'privacy_notice_version', 'privacy_consent_at'] as $column) {
            if ($this->db->fieldExists($column, 'customers')) {
                $this->forge->dropColumn('customers', $column);
            }
        }
    }
}
