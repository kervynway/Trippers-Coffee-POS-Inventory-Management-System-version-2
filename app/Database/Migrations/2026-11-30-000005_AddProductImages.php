<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddProductImages extends Migration
{
    public function up(): void
    {
        $this->forge->addColumn('products', [
            'image_path' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
                'after'      => 'description',
            ],
        ]);
    }

    public function down(): void
    {
        $this->forge->dropColumn('products', 'image_path');
    }
}
