<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddProductInventoryTracking extends Migration
{
    public function up(): void
    {
        if (! $this->db->fieldExists('track_inventory', 'products')) {
            $this->forge->addColumn('products', [
                'track_inventory' => [
                    'type'       => 'TINYINT',
                    'constraint' => 1,
                    'default'    => 1,
                    'null'       => false,
                    'after'      => 'active',
                ],
            ]);
        }
    }

    public function down(): void
    {
        if ($this->db->fieldExists('track_inventory', 'products')) {
            $this->forge->dropColumn('products', 'track_inventory');
        }
    }
}
