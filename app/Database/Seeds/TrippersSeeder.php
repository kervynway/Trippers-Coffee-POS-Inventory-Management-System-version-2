<?php

namespace App\Database\Seeds;

use App\Support\TrippersMenu;
use CodeIgniter\Database\Seeder;

/**
 * Rebuilds the POS demo dataset. Use this instead of importing trippers_db.sql,
 * never both at the same time.
 */
class TrippersSeeder extends Seeder
{
    private string $now;

    public function run(): void
    {
        $this->now = date('Y-m-d H:i:s');
        $db        = $this->db;

        // Clear in child-to-parent order so foreign keys stay valid.
        $tables = [
            'activity_logs', 'refunds', 'loyalty_events', 'order_item_addons', 'order_items',
            'orders', 'stock_movements', 'daily_stocks', 'shifts', 'product_recipes',
            'product_addons', 'product_addon_groups', 'addons', 'product_sizes', 'products', 'categories', 'customers', 'discounts',
            'ingredients', 'users',
        ];

        $db->query('SET FOREIGN_KEY_CHECKS = 0');
        foreach ($tables as $table) {
            $db->query('TRUNCATE TABLE ' . $db->escapeIdentifiers($table));
        }
        $db->query('SET FOREIGN_KEY_CHECKS = 1');

        $this->seedUsers();
        $this->seedCatalog();
        $this->seedProductAddons();
        $this->seedRecipes();
        $this->seedDailyStock();
        $this->seedCustomersAndDiscounts();
        $this->seedSalesAndLogs();
    }

    private function seedUsers(): void
    {
        $this->db->table('users')->insertBatch([
            [
                'username' => 'admin', 'full_name' => 'Maria Santos', 'email' => 'admin@tripperscoffee.ph',
                'password_hash' => '$2y$10$9ng95XSNqQWyBMaiXC4VMe9dUsi5.7TvDrb1vYnrXao1LLAcJOxCe',
                'role' => 'admin', 'active' => 1, 'failed_attempts' => 0,
                'created_at' => $this->now, 'updated_at' => $this->now,
            ],
            [
                'username' => 'cashier', 'full_name' => 'Ana Reyes', 'email' => 'cashier@tripperscoffee.ph',
                'password_hash' => '$2y$10$qv9J5rVF0tAVLxf5QvG5suvJfBF0NuRqYUbAMFHtqnLV4D2OM0DL2',
                'role' => 'cashier', 'active' => 1, 'failed_attempts' => 0,
                'created_at' => $this->now, 'updated_at' => $this->now,
            ],
            [
                'username' => 'barista', 'full_name' => 'Juan Dela Cruz', 'email' => 'juan@tripperscoffee.ph',
                'password_hash' => '$2y$10$qv9J5rVF0tAVLxf5QvG5suvJfBF0NuRqYUbAMFHtqnLV4D2OM0DL2',
                'role' => 'cashier', 'active' => 1, 'failed_attempts' => 0,
                'created_at' => $this->now, 'updated_at' => $this->now,
            ],
        ]);
    }

    private function seedCatalog(): void
    {
        $categories = [
            ['name' => 'Hot Coffee', 'slug' => 'hot-coffee', 'description' => 'Espresso-based drinks served hot', 'sort_order' => 1],
            ['name' => 'Iced Coffee', 'slug' => 'iced-coffee', 'description' => 'Chilled coffee favorites', 'sort_order' => 2],
            ['name' => 'Milk & Latte', 'slug' => 'milk-latte', 'description' => 'Creamy milk-based beverages', 'sort_order' => 3],
            ['name' => 'Non-Coffee', 'slug' => 'non-coffee', 'description' => 'Tea, chocolate, and refreshing drinks', 'sort_order' => 4],
        ];
        foreach ($categories as $category) {
            $this->db->table('categories')->insert(array_merge($category, ['active' => 0, 'created_at' => $this->now]));
        }

        $products = [
            ['Espresso', 1, 'Rich single shot', 70.00],
            ['Americano', 1, 'Espresso with hot water', 90.00],
            ['Latte', 3, 'Espresso with steamed milk', 110.00],
            ['Cappuccino', 3, 'Espresso, steamed milk, and foam', 110.00],
            ['Iced Americano', 2, 'Americano over ice', 100.00],
            ['Iced Latte', 2, 'Espresso and milk over ice', 125.00],
            ['Matcha Latte', 4, 'Japanese matcha with milk', 130.00],
            ['Chocolate Drink', 4, 'Creamy chocolate favorite', 120.00],
            ['Fruit Tea', 4, 'Refreshing fruit tea base', 110.00],
        ];
        foreach ($products as $index => [$name, $categoryId, $description, $price]) {
            $this->db->table('products')->insert([
                'category_id' => $categoryId, 'name' => $name,
                'slug' => 'demo-' . strtolower(str_replace(' ', '-', $name)),
                'description' => $description, 'base_price' => $price, 'active' => 0,
                'sort_order' => $index + 1, 'created_at' => $this->now,
            ]);
        }

        $sizes = [
            ['Small', -10.00, 0, 1], ['Regular', 0.00, 1, 2], ['Large', 20.00, 0, 3],
        ];
        $productIds = $this->db->table('products')->select('id, name')->get()->getResultArray();
        foreach ($productIds as $product) {
            foreach ($sizes as [$name, $adjustment, $isDefault, $order]) {
                $this->db->table('product_sizes')->insert([
                    'product_id' => $product['id'], 'name' => $name, 'price_adjustment' => $adjustment,
                    'is_default' => $isDefault, 'active' => 0, 'sort_order' => $order, 'created_at' => $this->now,
                ]);
            }
        }

        $this->seedRealMenu();

        foreach ([
            ['Extra Milk', 20.00], ['Vanilla Syrup', 15.00], ['Caramel Syrup', 15.00],
            ['Whipped Cream', 15.00], ['Oat Milk', 25.00],
        ] as $index => [$name, $price]) {
            $this->db->table('addons')->insert([
                'name' => $name, 'price' => $price, 'active' => 0, 'sort_order' => $index + 3, 'created_at' => $this->now,
            ]);
        }

        $ingredients = [
            ['Espresso Beans', 'g', 100.000], ['Water', 'ml', 500.000], ['Milk', 'ml', 300.000],
            ['Chocolate Powder', 'g', 100.000], ['Matcha Powder', 'g', 50.000], ['Fruit Tea Base', 'ml', 300.000],
            ['Ice', 'g', 500.000], ['Vanilla Syrup', 'ml', 100.000], ['Caramel Syrup', 'ml', 100.000],
            ['Whipped Cream', 'g', 100.000], ['Oat Milk', 'ml', 200.000], ['Cups', 'pcs', 50.000], ['Lids', 'pcs', 50.000],
            ['Sugar', 'g', 50.000], ['Condensed Milk', 'pcs', 2.000], ['Coffee', 'g', 50.000],
            ['Salted Caramel Syrup', 'ml', 100.000], ['Ube Sauce', 'ml', 100.000],
            ['Hazelnut and White Sauce', 'ml', 100.000], ['Strawberry Jam', 'g', 300.000],
            ['Nutella', 'pcs', 1.000], ['Biscoff', 'pcs', 1.000], ['Hazelnut and Cocoa', 'g', 100.000],
            ['Frappe Powder', 'g', 50.000], ['Crushed Oreo', 'g', 50.000], ['Crushed Biscoff', 'g', 25.000],
            ['Green Apple Flavor', 'g', 125.000], ['Strawberry Flavor', 'g', 125.000],
            ['Blueberry Flavor', 'g', 125.000], ['Lychee Flavor', 'g', 125.000],
        ];
        foreach ($ingredients as [$name, $unit, $threshold]) {
            $this->db->table('ingredients')->insert([
                'name' => $name, 'unit' => $unit, 'low_stock_threshold' => $threshold,
                'active' => 1, 'created_at' => $this->now,
            ]);
        }
    }

    private function seedProductAddons(): void
    {
        $products = $this->db->table('products')
            ->select('products.id, products.slug, categories.slug AS category_slug')
            ->join('categories', 'categories.id = products.category_id')
            ->where('products.active', 1)
            ->get()->getResultArray();
        $addons = $this->db->table('addons')->where('active', 1)->get()->getResultArray();

        foreach ($products as $product) {
            $flavors = $product['slug'] === 'fruit-soda'
                ? array_values(array_filter($addons, static fn ($addon) => str_ends_with(strtolower($addon['name']), 'flavor')))
                : [];
            $extras = array_values(array_filter($addons, function ($addon) use ($product): bool {
                $name = strtolower($addon['name']);
                if (str_ends_with($name, 'flavor')) {
                    return false;
                }
                if ($name === 'extra shot') {
                    return $product['category_slug'] === 'coffee';
                }
                return true;
            }));

            if ($product['slug'] === 'fruit-soda' && ! array_filter($extras, static fn ($addon) => strtolower($addon['name']) === 'upsize')) {
                $upsize = $this->db->table('addons')->where('name', 'Upsize')->where('active', 1)->get()->getRowArray();
                if ($upsize !== null) {
                    $extras[] = $upsize;
                }
            }

            if ($flavors !== []) {
                $this->seedProductAddonGroup((int) $product['id'], 'Flavour', 'single_required', $flavors);
            }
            if ($extras !== []) {
                $this->seedProductAddonGroup((int) $product['id'], 'Add-ons', 'multiple', $extras);
            }
        }
    }

    private function seedProductAddonGroup(int $productId, string $name, string $mode, array $addons): void
    {
        $this->db->table('product_addon_groups')->insert([
            'product_id' => $productId,
            'name' => $name,
            'selection_mode' => $mode,
            'sort_order' => $name === 'Flavour' ? 1 : 2,
            'created_at' => $this->now,
        ]);
        $groupId = (int) $this->db->insertID();
        foreach ($addons as $addon) {
            $this->db->table('product_addons')->insert([
                'group_id' => $groupId,
                'addon_id' => (int) $addon['id'],
                'created_at' => $this->now,
            ]);
        }
    }

    private function seedRealMenu(): void
    {
        $categoryIds = [];
        foreach (TrippersMenu::categories() as $category) {
            $row = $this->db->table('categories')->where('slug', $category['slug'])->get()->getRowArray();
            $data = [
                'name'        => $category['name'],
                'description' => $category['description'],
                'active'      => 1,
                'sort_order'  => $category['sort_order'],
            ];

            if ($row === null) {
                $data['slug'] = $category['slug'];
                $data['created_at'] = $this->now;
                $this->db->table('categories')->insert($data);
                $categoryIds[$category['slug']] = (int) $this->db->insertID();
            } else {
                $this->db->table('categories')->where('id', $row['id'])->update($data);
                $categoryIds[$category['slug']] = (int) $row['id'];
            }
        }

        foreach (TrippersMenu::products() as $index => $product) {
            $this->db->table('products')->insert([
                'category_id' => $categoryIds[$product['category']],
                'name'        => $product['name'],
                'slug'        => $product['slug'],
                'description' => null,
                'base_price'  => $product['price'],
                'active'      => 1,
                'sort_order'  => $index + 1,
                'created_at'  => $this->now,
            ]);
            $productId = (int) $this->db->insertID();

            foreach ($product['sizes'] as $sizeOrder => $size) {
                $this->db->table('product_sizes')->insert([
                    'product_id'      => $productId,
                    'name'            => $size['name'],
                    'price_adjustment'=> 0,
                    'is_default'      => $size['is_default'],
                    'active'          => 1,
                    'sort_order'      => $sizeOrder + 1,
                    'created_at'      => $this->now,
                ]);
            }
        }

        foreach (TrippersMenu::addons() as $addon) {
            $this->db->table('addons')->insert(array_merge($addon, [
                'active'     => 1,
                'created_at' => $this->now,
            ]));
        }
    }

    private function seedRecipes(): void
    {
        $base = [
            'Espresso'         => ['Espresso Beans' => 18, 'Cups' => 1, 'Lids' => 1],
            'Americano'        => ['Espresso Beans' => 18, 'Water' => 150, 'Cups' => 1, 'Lids' => 1],
            'Latte'            => ['Espresso Beans' => 18, 'Milk' => 180, 'Cups' => 1, 'Lids' => 1],
            'Cappuccino'       => ['Espresso Beans' => 18, 'Milk' => 120, 'Cups' => 1, 'Lids' => 1],
            'Iced Americano'   => ['Espresso Beans' => 18, 'Water' => 150, 'Ice' => 150, 'Cups' => 1, 'Lids' => 1],
            'Iced Latte'       => ['Espresso Beans' => 18, 'Milk' => 180, 'Ice' => 150, 'Cups' => 1, 'Lids' => 1],
            'Matcha Latte'     => ['Matcha Powder' => 8, 'Milk' => 200, 'Cups' => 1, 'Lids' => 1],
            'Chocolate Drink'  => ['Chocolate Powder' => 25, 'Milk' => 200, 'Cups' => 1, 'Lids' => 1],
            'Fruit Tea'        => ['Fruit Tea Base' => 200, 'Ice' => 150, 'Cups' => 1, 'Lids' => 1],
        ];
        $factors = ['Small' => 0.85, 'Regular' => 1.0, 'Large' => 1.25];

        $products = $this->db->table('products')->select('id, name')->where('active', 0)->get()->getResultArray();
        $ingredients = $this->db->table('ingredients')->select('id, name')->get()->getResultArray();
        $ingredientIds = array_column($ingredients, 'id', 'name');

        $rows = [];
        foreach ($products as $product) {
            if (! isset($base[$product['name']])) {
                continue;
            }
            $sizes = $this->db->table('product_sizes')->where('product_id', $product['id'])->get()->getResultArray();
            foreach ($sizes as $size) {
                foreach ($base[$product['name']] as $ingredientName => $quantity) {
                    $rows[] = [
                        'product_id' => $product['id'], 'size_id' => $size['id'], 'addon_id' => null,
                        'ingredient_id' => $ingredientIds[$ingredientName],
                        'quantity' => round($quantity * $factors[$size['name']], 3),
                        'notes' => $size['name'] . ' recipe', 'created_at' => $this->now,
                    ];
                }
            }
        }

        $addonRecipes = [
            'Extra Shot' => ['Espresso Beans' => 9], 'Extra Milk' => ['Milk' => 120],
            'Vanilla Syrup' => ['Vanilla Syrup' => 15], 'Caramel Syrup' => ['Caramel Syrup' => 15],
            'Whipped Cream' => ['Whipped Cream' => 20], 'Oat Milk' => ['Oat Milk' => 180],
            'Green Apple Flavor' => ['Green Apple Flavor' => 50],
            'Strawberry Flavor' => ['Strawberry Flavor' => 50],
            'Blueberry Flavor' => ['Blueberry Flavor' => 50],
            'Lychee Flavor' => ['Lychee Flavor' => 50],
        ];
        $addons = $this->db->table('addons')->select('id, name')->get()->getResultArray();
        foreach ($addons as $addon) {
            if (! isset($addonRecipes[$addon['name']])) {
                continue;
            }
            foreach ($addonRecipes[$addon['name']] as $ingredientName => $quantity) {
                $rows[] = [
                    'product_id' => null, 'size_id' => null, 'addon_id' => $addon['id'],
                    'ingredient_id' => $ingredientIds[$ingredientName], 'quantity' => $quantity,
                    'notes' => $addon['name'] . ' recipe', 'created_at' => $this->now,
                ];
            }
        }

        $this->db->table('product_recipes')->insertBatch($rows);
    }

    private function seedDailyStock(): void
    {
        $opening = [
            'Espresso Beans' => 500, 'Water' => 3000, 'Milk' => 2000, 'Chocolate Powder' => 500,
            'Matcha Powder' => 300, 'Fruit Tea Base' => 1200, 'Ice' => 2500, 'Vanilla Syrup' => 600,
            'Caramel Syrup' => 600, 'Whipped Cream' => 500, 'Oat Milk' => 800, 'Cups' => 300, 'Lids' => 300,
            'Sugar' => 500, 'Condensed Milk' => 10, 'Coffee' => 500, 'Salted Caramel Syrup' => 1000,
            'Ube Sauce' => 1000, 'Hazelnut and White Sauce' => 1000, 'Strawberry Jam' => 3000,
            'Nutella' => 1, 'Biscoff' => 1, 'Hazelnut and Cocoa' => 1000, 'Frappe Powder' => 500,
            'Crushed Oreo' => 500, 'Crushed Biscoff' => 250, 'Green Apple Flavor' => 1250,
            'Strawberry Flavor' => 1250, 'Blueberry Flavor' => 1250, 'Lychee Flavor' => 1250,
        ];
        $used = [
            'Espresso Beans' => 36, 'Water' => 150, 'Milk' => 180, 'Ice' => 150, 'Cups' => 2, 'Lids' => 2,
        ];

        $rows = [];
        foreach ($this->db->table('ingredients')->select('id, name')->get()->getResultArray() as $ingredient) {
            $rows[] = [
                'stock_date' => date('Y-m-d'), 'ingredient_id' => $ingredient['id'],
                'opening_qty' => $opening[$ingredient['name']],
                'current_qty' => $opening[$ingredient['name']] - ($used[$ingredient['name']] ?? 0),
                'encoded_by' => 1, 'created_at' => $this->now,
            ];
        }
        $this->db->table('daily_stocks')->insertBatch($rows);
    }

    private function seedCustomersAndDiscounts(): void
    {
        $this->db->table('customers')->insertBatch([
            ['name' => 'Liza Fernandez', 'phone' => '09171234567', 'email' => 'liza@example.com', 'social_handle' => '@liza.f', 'signature_count' => 0, 'reward_available' => 1, 'reward_count' => 1, 'active' => 1, 'created_at' => $this->now],
            ['name' => 'Mark Bautista', 'phone' => '09181234568', 'email' => 'mark@example.com', 'social_handle' => '@markb', 'signature_count' => 4, 'reward_available' => 0, 'reward_count' => 0, 'active' => 1, 'created_at' => $this->now],
            ['name' => 'Jenna Rivera', 'phone' => '09191234569', 'email' => null, 'social_handle' => '@jenna.r', 'signature_count' => 2, 'reward_available' => 0, 'reward_count' => 0, 'active' => 1, 'created_at' => $this->now],
            ['name' => 'Paul Garcia', 'phone' => '09201234570', 'email' => null, 'social_handle' => '@paulg', 'signature_count' => 0, 'reward_available' => 1, 'reward_count' => 2, 'active' => 1, 'created_at' => $this->now],
            ['name' => 'Rica Mae', 'phone' => '09211234571', 'email' => null, 'social_handle' => null, 'signature_count' => 1, 'reward_available' => 0, 'reward_count' => 0, 'active' => 1, 'created_at' => $this->now],
        ]);

        $this->db->table('discounts')->insertBatch([
            ['code' => 'SENIOR20', 'label' => 'Senior / PWD 20% (valid ID)', 'discount_type' => 'percent', 'value' => 20.00, 'requires_id' => 1, 'active' => 1, 'created_at' => $this->now],
            ['code' => 'PROMO10', 'label' => 'Launch Promo 10%', 'discount_type' => 'percent', 'value' => 10.00, 'requires_id' => 0, 'active' => 1, 'created_at' => $this->now],
            ['code' => 'FLAT50', 'label' => '₱50 Off Coupon', 'discount_type' => 'fixed', 'value' => 50.00, 'requires_id' => 0, 'active' => 1, 'created_at' => $this->now],
        ]);
    }

    private function seedSalesAndLogs(): void
    {
        $this->db->table('shifts')->insert([
            'cashier_id' => 2, 'cashier_name' => 'Ana Reyes', 'opened_at' => '2026-11-30 08:00:00',
            'closed_at' => '2026-11-30 17:00:00', 'opening_float' => 500.00, 'closing_count' => 715.00,
            'expected_cash' => 710.00, 'variance' => 5.00, 'order_count' => 1, 'sales_total' => 210.00,
            'status' => 'closed', 'notes' => 'Sample reconciled shift', 'created_at' => $this->now,
        ]);

        $this->db->table('orders')->insertBatch([
            [
                'order_no' => 'TRP-' . date('Ymd') . '-0001', 'order_type' => 'dine_in', 'customer_id' => null,
                'customer_name' => 'Walk-in Customer', 'customer_phone' => null, 'delivery_address' => null,
                'social_handle' => null, 'cashier_id' => 2, 'shift_id' => 1, 'status' => 'completed',
                'subtotal' => 210.00, 'discount_id' => null, 'discount_amount' => 0.00,
                'loyalty_discount' => 0.00, 'delivery_fee' => 0.00, 'total' => 210.00,
                'payment_method' => 'cash', 'payment_reference' => null, 'amount_tendered' => 300.00,
                'change_amount' => 90.00, 'notes' => 'Sample completed order', 'stock_deducted' => 1,
                'cancellation_reason' => null, 'completed_at' => '2026-11-30 09:15:00',
                'cancelled_at' => null, 'created_at' => $this->now, 'updated_at' => $this->now,
            ],
            [
                'order_no' => 'TRP-' . date('Ymd') . '-0002', 'order_type' => 'delivery', 'customer_id' => 2,
                'customer_name' => 'Mark Bautista', 'customer_phone' => '09181234568',
                'delivery_address' => 'Brgy. Poblacion, Batangas City', 'social_handle' => '@markb',
                'cashier_id' => 2, 'shift_id' => null, 'status' => 'pending', 'subtotal' => 145.00,
                'discount_id' => null, 'discount_amount' => 0.00, 'loyalty_discount' => 0.00,
                'delivery_fee' => 30.00, 'total' => 175.00, 'payment_method' => null,
                'payment_reference' => null, 'amount_tendered' => 0.00, 'change_amount' => 0.00,
                'notes' => 'For 3 PM delivery', 'stock_deducted' => 0, 'cancellation_reason' => null,
                'completed_at' => null, 'cancelled_at' => null, 'created_at' => $this->now, 'updated_at' => $this->now,
            ],
        ]);

        $latteSize = $this->db->table('product_sizes')->where('product_id', 3)->where('name', 'Regular')->get()->getRowArray();
        $icedSize  = $this->db->table('product_sizes')->where('product_id', 5)->where('name', 'Regular')->get()->getRowArray();
        $largeSize = $this->db->table('product_sizes')->where('product_id', 6)->where('name', 'Large')->get()->getRowArray();

        $this->db->table('order_items')->insertBatch([
            ['order_id' => 1, 'product_id' => 3, 'size_id' => $latteSize['id'], 'product_name' => 'Latte', 'size_name' => 'Regular', 'unit_price' => 110.00, 'quantity' => 1, 'line_total' => 110.00],
            ['order_id' => 1, 'product_id' => 5, 'size_id' => $icedSize['id'], 'product_name' => 'Iced Americano', 'size_name' => 'Regular', 'unit_price' => 100.00, 'quantity' => 1, 'line_total' => 100.00],
            ['order_id' => 2, 'product_id' => 6, 'size_id' => $largeSize['id'], 'product_name' => 'Iced Latte', 'size_name' => 'Large', 'unit_price' => 145.00, 'quantity' => 1, 'line_total' => 145.00],
        ]);

        $this->db->table('loyalty_events')->insertBatch([
            ['customer_id' => 1, 'stamps_awarded' => 1, 'reward_unlocked' => 1, 'note' => 'Fifth signature reward unlocked', 'created_at' => $this->now],
            ['customer_id' => 2, 'stamps_awarded' => 1, 'reward_unlocked' => 0, 'note' => 'Fourth signature recorded', 'created_at' => $this->now],
            ['customer_id' => 3, 'stamps_awarded' => 1, 'reward_unlocked' => 0, 'note' => 'Second signature recorded', 'created_at' => $this->now],
            ['customer_id' => 4, 'stamps_awarded' => 1, 'reward_unlocked' => 1, 'note' => 'Fifth signature reward unlocked', 'created_at' => $this->now],
        ]);

        $movements = [];
        $consumed = [
            1 => ['quantity' => 36.000, 'reason' => 'Latte + Iced Americano'],
            2 => ['quantity' => 150.000, 'reason' => 'Iced Americano water'],
            3 => ['quantity' => 180.000, 'reason' => 'Latte milk'],
            7 => ['quantity' => 150.000, 'reason' => 'Iced Americano ice'],
            12 => ['quantity' => 2.000, 'reason' => 'Two cups used'],
            13 => ['quantity' => 2.000, 'reason' => 'Two lids used'],
        ];
        foreach ($this->db->table('ingredients')->select('id, name')->get()->getResultArray() as $ingredient) {
            if (! isset($consumed[$ingredient['id']])) {
                continue;
            }
            $daily = $this->db->table('daily_stocks')
                ->where('stock_date', date('Y-m-d'))->where('ingredient_id', $ingredient['id'])->get()->getRowArray();
            $movements[] = [
                'stock_date' => date('Y-m-d'), 'daily_stock_id' => $daily['id'], 'ingredient_id' => $ingredient['id'],
                'movement_type' => 'out', 'quantity' => -$consumed[$ingredient['id']]['quantity'],
                'reference_type' => 'order', 'reference_id' => 1, 'reason' => $consumed[$ingredient['id']]['reason'],
                'user_id' => 2, 'user_name' => 'Ana Reyes', 'created_at' => $this->now,
            ];
        }
        $this->db->table('stock_movements')->insertBatch($movements);

        $this->db->table('activity_logs')->insertBatch([
            ['user_id' => 1, 'user_name' => 'Maria Santos', 'action' => 'Created sample data', 'module' => 'Setup', 'details' => 'Ran TrippersSeeder', 'ip_address' => '127.0.0.1', 'created_at' => $this->now],
            ['user_id' => 2, 'user_name' => 'Ana Reyes', 'action' => 'Completed order', 'module' => 'POS', 'details' => 'Sample completed order for ₱210.00', 'ip_address' => '127.0.0.1', 'created_at' => $this->now],
        ]);
    }
}
