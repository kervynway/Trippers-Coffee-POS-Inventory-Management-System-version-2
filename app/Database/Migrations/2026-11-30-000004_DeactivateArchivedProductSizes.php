<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;

class DeactivateArchivedProductSizes extends Migration
{
    public function up(): void
    {
        $products = $this->db->table('products')
            ->select('id')
            ->where('active', 0)
            ->get()
            ->getResultArray();
        $productIds = array_column($products, 'id');

        if ($productIds !== []) {
            $this->db->table('product_sizes')
                ->whereIn('product_id', $productIds)
                ->update(['active' => 0]);
        }
    }

    public function down(): void
    {
        throw new RuntimeException(
            'Archived product sizes cannot be safely reactivated after menu changes.'
        );
    }
}
