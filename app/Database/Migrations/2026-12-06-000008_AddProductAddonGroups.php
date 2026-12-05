<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddProductAddonGroups extends Migration
{
    public function up(): void
    {
        $legacyOptions = $this->db->table('product_addons')
            ->select('product_addons.product_id, product_addons.addon_id, addons.name AS addon_name')
            ->join('addons', 'addons.id = product_addons.addon_id')
            ->get()->getResultArray();
        $byProduct = [];
        foreach ($legacyOptions as $option) {
            $byProduct[(int) $option['product_id']][] = $option;
        }

        $products = $this->db->table('products')->get()->getResultArray();
        $upsize = $this->db->table('addons')->where('name', 'Upsize')->where('active', 1)->get()->getRowArray();

        $this->db->query('DROP TABLE product_addons');
        $this->db->query("CREATE TABLE product_addon_groups (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            product_id INT UNSIGNED NOT NULL,
            name VARCHAR(100) NOT NULL,
            selection_mode VARCHAR(20) NOT NULL DEFAULT 'multiple',
            sort_order INT NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            KEY idx_product_addon_groups_product (product_id),
            CONSTRAINT fk_product_addon_groups_product FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
        $this->db->query("CREATE TABLE product_addons (
            group_id INT UNSIGNED NOT NULL,
            addon_id INT UNSIGNED NOT NULL,
            created_at DATETIME NOT NULL,
            PRIMARY KEY (group_id, addon_id),
            KEY idx_product_addons_addon (addon_id),
            CONSTRAINT fk_product_addons_group FOREIGN KEY (group_id) REFERENCES product_addon_groups (id) ON DELETE CASCADE,
            CONSTRAINT fk_product_addons_addon FOREIGN KEY (addon_id) REFERENCES addons (id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        $now = date('Y-m-d H:i:s');
        foreach ($products as $product) {
            $options = $byProduct[(int) $product['id']] ?? [];
            $flavors = array_values(array_filter($options, static fn ($option) => str_ends_with(strtolower($option['addon_name']), 'flavor')));
            $extras = array_values(array_filter($options, static fn ($option) => ! str_ends_with(strtolower($option['addon_name']), 'flavor')));

            // Fruit Soda gets an optional Upsize group alongside its required flavour group.
            if ($product['slug'] === 'fruit-soda' && $upsize !== null
                && ! in_array((int) $upsize['id'], array_map(static fn ($option) => (int) $option['addon_id'], $extras), true)) {
                $extras[] = ['addon_id' => $upsize['id'], 'addon_name' => $upsize['name']];
            }

            if ($flavors !== []) {
                $mode = ($product['addon_selection_mode'] ?? 'multiple') === 'single_required' ? 'single_required' : 'multiple';
                $this->insertGroup((int) $product['id'], 'Flavour', $mode, 1, $flavors, $now);
            }
            if ($extras !== []) {
                $this->insertGroup((int) $product['id'], 'Add-ons', 'multiple', 2, $extras, $now);
            }
        }
    }

    private function insertGroup(int $productId, string $name, string $mode, int $sortOrder, array $options, string $now): void
    {
        $this->db->table('product_addon_groups')->insert([
            'product_id' => $productId,
            'name' => $name,
            'selection_mode' => $mode,
            'sort_order' => $sortOrder,
            'created_at' => $now,
        ]);
        $groupId = (int) $this->db->insertID();
        foreach ($options as $option) {
            $this->db->table('product_addons')->insert([
                'group_id' => $groupId,
                'addon_id' => (int) $option['addon_id'],
                'created_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        $options = $this->db->table('product_addon_groups')
            ->select('product_addon_groups.product_id, product_addons.addon_id')
            ->join('product_addons', 'product_addons.group_id = product_addon_groups.id')
            ->get()->getResultArray();
        $this->db->query('DROP TABLE IF EXISTS product_addons');
        $this->db->query('DROP TABLE IF EXISTS product_addon_groups');
        $this->db->query("CREATE TABLE product_addons (
            product_id INT UNSIGNED NOT NULL,
            addon_id INT UNSIGNED NOT NULL,
            created_at DATETIME NOT NULL,
            PRIMARY KEY (product_id, addon_id),
            KEY idx_product_addons_addon (addon_id),
            CONSTRAINT fk_product_addons_product FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE CASCADE,
            CONSTRAINT fk_product_addons_addon FOREIGN KEY (addon_id) REFERENCES addons (id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
        $seen = [];
        foreach ($options as $option) {
            $key = (int) $option['product_id'] . ':' . (int) $option['addon_id'];
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $this->db->table('product_addons')->insert([
                'product_id' => (int) $option['product_id'],
                'addon_id' => (int) $option['addon_id'],
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        }
    }
}
