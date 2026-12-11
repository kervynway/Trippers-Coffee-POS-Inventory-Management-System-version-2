<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Creates every table required by the Trippers Coffee POS.
 * The same DDL is mirrored in trippers_db.sql for phpMyAdmin imports.
 */
class CreateTrippersSchema extends Migration
{
    public function up(): void
    {
        $tables = [
            "CREATE TABLE IF NOT EXISTS users (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                username VARCHAR(50) NOT NULL,
                full_name VARCHAR(100) NOT NULL,
                email VARCHAR(150) NULL,
                password_hash VARCHAR(255) NOT NULL,
                role VARCHAR(20) NOT NULL DEFAULT 'cashier',
                active TINYINT(1) NOT NULL DEFAULT 1,
                failed_attempts INT NOT NULL DEFAULT 0,
                locked_until DATETIME NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uq_users_username (username)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",

            "CREATE TABLE IF NOT EXISTS activity_logs (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                user_id INT UNSIGNED NULL,
                user_name VARCHAR(100) NOT NULL,
                action VARCHAR(100) NOT NULL,
                module VARCHAR(50) NOT NULL,
                details TEXT NULL,
                ip_address VARCHAR(45) NULL,
                created_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                KEY idx_activity_created (created_at),
                CONSTRAINT fk_activity_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",

            "CREATE TABLE IF NOT EXISTS categories (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                name VARCHAR(100) NOT NULL,
                slug VARCHAR(100) NOT NULL,
                description VARCHAR(255) NULL,
                active TINYINT(1) NOT NULL DEFAULT 1,
                sort_order INT NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uq_categories_slug (slug)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",

            "CREATE TABLE IF NOT EXISTS products (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                category_id INT UNSIGNED NOT NULL,
                name VARCHAR(120) NOT NULL,
                slug VARCHAR(120) NOT NULL,
                description VARCHAR(255) NULL,
                base_price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                active TINYINT(1) NOT NULL DEFAULT 1,
                track_inventory TINYINT(1) NOT NULL DEFAULT 1,
                sort_order INT NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uq_products_slug (slug),
                KEY idx_products_category (category_id),
                CONSTRAINT fk_products_category FOREIGN KEY (category_id) REFERENCES categories (id) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",

            "CREATE TABLE IF NOT EXISTS product_sizes (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                product_id INT UNSIGNED NOT NULL,
                name VARCHAR(50) NOT NULL,
                price_adjustment DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                is_default TINYINT(1) NOT NULL DEFAULT 0,
                active TINYINT(1) NOT NULL DEFAULT 1,
                sort_order INT NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                KEY idx_sizes_product (product_id),
                CONSTRAINT fk_sizes_product FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",

            "CREATE TABLE IF NOT EXISTS addons (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                name VARCHAR(100) NOT NULL,
                price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                active TINYINT(1) NOT NULL DEFAULT 1,
                sort_order INT NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uq_addons_name (name)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",

            "CREATE TABLE IF NOT EXISTS ingredients (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                name VARCHAR(100) NOT NULL,
                unit VARCHAR(20) NOT NULL DEFAULT 'pcs',
                low_stock_threshold DECIMAL(10,3) NOT NULL DEFAULT 0.000,
                active TINYINT(1) NOT NULL DEFAULT 1,
                created_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uq_ingredients_name (name)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",

            "CREATE TABLE IF NOT EXISTS product_recipes (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                product_id INT UNSIGNED NULL,
                size_id INT UNSIGNED NULL,
                addon_id INT UNSIGNED NULL,
                ingredient_id INT UNSIGNED NOT NULL,
                quantity DECIMAL(10,3) NOT NULL DEFAULT 0.000,
                notes VARCHAR(255) NULL,
                created_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                KEY idx_recipes_product (product_id, size_id),
                KEY idx_recipes_addon (addon_id),
                CONSTRAINT fk_recipe_product FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE CASCADE,
                CONSTRAINT fk_recipe_size FOREIGN KEY (size_id) REFERENCES product_sizes (id) ON DELETE CASCADE,
                CONSTRAINT fk_recipe_addon FOREIGN KEY (addon_id) REFERENCES addons (id) ON DELETE CASCADE,
                CONSTRAINT fk_recipe_ingredient FOREIGN KEY (ingredient_id) REFERENCES ingredients (id) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",

            "CREATE TABLE IF NOT EXISTS shifts (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                cashier_id INT UNSIGNED NOT NULL,
                cashier_name VARCHAR(100) NOT NULL,
                opened_at DATETIME NOT NULL,
                closed_at DATETIME NULL,
                opening_float DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                closing_count DECIMAL(10,2) NULL,
                expected_cash DECIMAL(10,2) NULL,
                variance DECIMAL(10,2) NULL,
                order_count INT NOT NULL DEFAULT 0,
                sales_total DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                status VARCHAR(20) NOT NULL DEFAULT 'open',
                notes VARCHAR(255) NULL,
                created_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                KEY idx_shifts_cashier (cashier_id, opened_at),
                CONSTRAINT fk_shifts_cashier FOREIGN KEY (cashier_id) REFERENCES users (id) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",

            "CREATE TABLE IF NOT EXISTS daily_stocks (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                stock_date DATE NOT NULL,
                ingredient_id INT UNSIGNED NOT NULL,
                opening_qty DECIMAL(10,3) NOT NULL DEFAULT 0.000,
                current_qty DECIMAL(10,3) NOT NULL DEFAULT 0.000,
                encoded_by INT UNSIGNED NULL,
                created_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uq_daily_stock (stock_date, ingredient_id),
                CONSTRAINT fk_daily_ingredient FOREIGN KEY (ingredient_id) REFERENCES ingredients (id) ON DELETE RESTRICT,
                CONSTRAINT fk_daily_user FOREIGN KEY (encoded_by) REFERENCES users (id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",

            "CREATE TABLE IF NOT EXISTS stock_movements (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                stock_date DATE NOT NULL,
                daily_stock_id INT UNSIGNED NULL,
                ingredient_id INT UNSIGNED NOT NULL,
                movement_type VARCHAR(20) NOT NULL,
                quantity DECIMAL(10,3) NOT NULL,
                reference_type VARCHAR(30) NULL,
                reference_id INT UNSIGNED NULL,
                reason VARCHAR(255) NULL,
                user_id INT UNSIGNED NULL,
                user_name VARCHAR(100) NULL,
                created_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                KEY idx_movements_date (stock_date),
                KEY idx_movements_ingredient (ingredient_id),
                CONSTRAINT fk_movement_stock FOREIGN KEY (daily_stock_id) REFERENCES daily_stocks (id) ON DELETE SET NULL,
                CONSTRAINT fk_movement_ingredient FOREIGN KEY (ingredient_id) REFERENCES ingredients (id) ON DELETE RESTRICT,
                CONSTRAINT fk_movement_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",

            "CREATE TABLE IF NOT EXISTS customers (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                name VARCHAR(120) NOT NULL,
                phone VARCHAR(30) NULL,
                email VARCHAR(150) NULL,
                social_handle VARCHAR(100) NULL,
                signature_count INT NOT NULL DEFAULT 0,
                reward_available TINYINT(1) NOT NULL DEFAULT 0,
                reward_count INT NOT NULL DEFAULT 0,
                active TINYINT(1) NOT NULL DEFAULT 1,
                created_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                KEY idx_customers_phone (phone),
                KEY idx_customers_handle (social_handle)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",

            "CREATE TABLE IF NOT EXISTS discounts (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                code VARCHAR(50) NOT NULL,
                label VARCHAR(100) NOT NULL,
                discount_type VARCHAR(20) NOT NULL DEFAULT 'percent',
                value DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                requires_id TINYINT(1) NOT NULL DEFAULT 0,
                active TINYINT(1) NOT NULL DEFAULT 1,
                created_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uq_discounts_code (code)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",

            "CREATE TABLE IF NOT EXISTS orders (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                order_no VARCHAR(30) NOT NULL,
                order_type VARCHAR(20) NOT NULL DEFAULT 'dine_in',
                customer_id INT UNSIGNED NULL,
                customer_name VARCHAR(120) NULL,
                customer_phone VARCHAR(30) NULL,
                delivery_address TEXT NULL,
                social_handle VARCHAR(100) NULL,
                cashier_id INT UNSIGNED NOT NULL,
                shift_id INT UNSIGNED NULL,
                status VARCHAR(20) NOT NULL DEFAULT 'pending',
                subtotal DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                discount_id INT UNSIGNED NULL,
                discount_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                loyalty_discount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                delivery_fee DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                total DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                payment_method VARCHAR(20) NULL,
                payment_reference VARCHAR(100) NULL,
                amount_tendered DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                change_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                notes TEXT NULL,
                stock_deducted TINYINT(1) NOT NULL DEFAULT 0,
                cancellation_reason VARCHAR(255) NULL,
                payment_failure_reason VARCHAR(255) NULL,
                completed_at DATETIME NULL,
                cancelled_at DATETIME NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uq_orders_no (order_no),
                KEY idx_orders_status (status),
                KEY idx_orders_created (created_at),
                KEY idx_orders_shift (shift_id),
                CONSTRAINT fk_orders_customer FOREIGN KEY (customer_id) REFERENCES customers (id) ON DELETE SET NULL,
                CONSTRAINT fk_orders_cashier FOREIGN KEY (cashier_id) REFERENCES users (id) ON DELETE RESTRICT,
                CONSTRAINT fk_orders_shift FOREIGN KEY (shift_id) REFERENCES shifts (id) ON DELETE SET NULL,
                CONSTRAINT fk_orders_discount FOREIGN KEY (discount_id) REFERENCES discounts (id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",

            "CREATE TABLE IF NOT EXISTS order_items (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                order_id INT UNSIGNED NOT NULL,
                product_id INT UNSIGNED NOT NULL,
                size_id INT UNSIGNED NOT NULL,
                product_name VARCHAR(120) NOT NULL,
                size_name VARCHAR(50) NOT NULL,
                unit_price DECIMAL(10,2) NOT NULL,
                quantity INT NOT NULL DEFAULT 1,
                line_total DECIMAL(10,2) NOT NULL,
                notes VARCHAR(255) NULL,
                PRIMARY KEY (id),
                KEY idx_items_order (order_id),
                CONSTRAINT fk_items_order FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE,
                CONSTRAINT fk_items_product FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE RESTRICT,
                CONSTRAINT fk_items_size FOREIGN KEY (size_id) REFERENCES product_sizes (id) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",

            "CREATE TABLE IF NOT EXISTS order_item_addons (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                order_item_id INT UNSIGNED NOT NULL,
                addon_id INT UNSIGNED NOT NULL,
                addon_name VARCHAR(100) NOT NULL,
                price DECIMAL(10,2) NOT NULL,
                quantity INT NOT NULL DEFAULT 1,
                PRIMARY KEY (id),
                KEY idx_item_addons_item (order_item_id),
                CONSTRAINT fk_item_addons_item FOREIGN KEY (order_item_id) REFERENCES order_items (id) ON DELETE CASCADE,
                CONSTRAINT fk_item_addons_addon FOREIGN KEY (addon_id) REFERENCES addons (id) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",

            "CREATE TABLE IF NOT EXISTS loyalty_events (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                customer_id INT UNSIGNED NOT NULL,
                order_id INT UNSIGNED NULL,
                stamps_awarded INT NOT NULL DEFAULT 1,
                reward_unlocked TINYINT(1) NOT NULL DEFAULT 0,
                note VARCHAR(255) NULL,
                created_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                KEY idx_loyalty_customer (customer_id),
                CONSTRAINT fk_loyalty_customer FOREIGN KEY (customer_id) REFERENCES customers (id) ON DELETE CASCADE,
                CONSTRAINT fk_loyalty_order FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",

            "CREATE TABLE IF NOT EXISTS refunds (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                refund_no VARCHAR(30) NOT NULL,
                order_id INT UNSIGNED NOT NULL,
                refund_type VARCHAR(20) NOT NULL DEFAULT 'refund',
                amount DECIMAL(10,2) NOT NULL,
                reason VARCHAR(255) NOT NULL,
                status VARCHAR(20) NOT NULL DEFAULT 'pending',
                restock TINYINT(1) NOT NULL DEFAULT 1,
                requested_by INT UNSIGNED NULL,
                reviewed_by INT UNSIGNED NULL,
                reviewed_at DATETIME NULL,
                created_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uq_refunds_no (refund_no),
                KEY idx_refunds_status (status),
                CONSTRAINT fk_refunds_order FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE RESTRICT,
                CONSTRAINT fk_refunds_requester FOREIGN KEY (requested_by) REFERENCES users (id) ON DELETE SET NULL,
                CONSTRAINT fk_refunds_reviewer FOREIGN KEY (reviewed_by) REFERENCES users (id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",
        ];

        foreach ($tables as $sql) {
            $this->db->query($sql);
        }
    }

    public function down(): void
    {
        $tables = [
            'refunds', 'loyalty_events', 'order_item_addons', 'order_items', 'orders',
            'discounts', 'customers', 'stock_movements', 'daily_stocks', 'shifts',
            'product_recipes', 'ingredients', 'addons', 'product_sizes', 'products',
            'categories', 'activity_logs', 'users',
        ];

        foreach ($tables as $table) {
            $this->db->query('DROP TABLE IF EXISTS ' . $table);
        }
    }
}
