<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddProductAddons extends Migration
{
    public function up(): void
    {
        $this->db->query("ALTER TABLE products ADD COLUMN addon_selection_mode VARCHAR(20) NOT NULL DEFAULT 'multiple' AFTER base_price");
        $this->db->query("CREATE TABLE product_addons (
            product_id INT UNSIGNED NOT NULL,
            addon_id INT UNSIGNED NOT NULL,
            created_at DATETIME NOT NULL,
            PRIMARY KEY (product_id, addon_id),
            KEY idx_product_addons_addon (addon_id),
            CONSTRAINT fk_product_addons_product FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE CASCADE,
            CONSTRAINT fk_product_addons_addon FOREIGN KEY (addon_id) REFERENCES addons (id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        $products = $this->db->table('products')
            ->select('products.id, products.slug, categories.slug AS category_slug')
            ->join('categories', 'categories.id = products.category_id')
            ->get()->getResultArray();
        $addons = $this->db->table('addons')->where('active', 1)->get()->getResultArray();
        $now = date('Y-m-d H:i:s');

        foreach ($products as $product) {
            foreach ($addons as $addon) {
                $isFlavor = str_ends_with(strtolower($addon['name']), 'flavor');
                if ($isFlavor) {
                    $include = $product['slug'] === 'fruit-soda';
                } elseif (strtolower($addon['name']) === 'extra shot') {
                    $include = $product['category_slug'] === 'coffee';
                } elseif (strtolower($addon['name']) === 'upsize') {
                    $include = $product['slug'] !== 'fruit-soda';
                } else {
                    $include = $product['slug'] !== 'fruit-soda';
                }

                if ($include) {
                    $this->db->table('product_addons')->insert([
                        'product_id' => $product['id'],
                        'addon_id' => $addon['id'],
                        'created_at' => $now,
                    ]);
                }
            }

            if ($product['slug'] === 'fruit-soda') {
                $this->db->table('products')->where('id', $product['id'])
                    ->update(['addon_selection_mode' => 'single_required']);
            }
        }
    }

    public function down(): void
    {
        $this->db->query('DROP TABLE IF EXISTS product_addons');
        $this->db->query('ALTER TABLE products DROP COLUMN addon_selection_mode');
    }
}
