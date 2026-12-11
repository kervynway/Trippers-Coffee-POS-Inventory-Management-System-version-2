-- Trippers Coffee POS - ready-to-import sample database with the current menu.
-- Importing resets trippers_coffee_pos and restores sample users and sales.
-- Demo logins: admin / admin123 and cashier / cashier123

CREATE DATABASE IF NOT EXISTS `trippers_coffee_pos` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `trippers_coffee_pos`;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `refunds`;
DROP TABLE IF EXISTS `loyalty_events`;
DROP TABLE IF EXISTS `order_item_addons`;
DROP TABLE IF EXISTS `order_items`;
DROP TABLE IF EXISTS `orders`;
DROP TABLE IF EXISTS `discounts`;
DROP TABLE IF EXISTS `customers`;
DROP TABLE IF EXISTS `stock_movements`;
DROP TABLE IF EXISTS `daily_stocks`;
DROP TABLE IF EXISTS `shifts`;
DROP TABLE IF EXISTS `product_recipes`;
DROP TABLE IF EXISTS `product_addons`;
DROP TABLE IF EXISTS `product_addon_groups`;
DROP TABLE IF EXISTS `ingredients`;
DROP TABLE IF EXISTS `addons`;
DROP TABLE IF EXISTS `product_sizes`;
DROP TABLE IF EXISTS `products`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `activity_logs`;
DROP TABLE IF EXISTS `users`;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(50) NOT NULL,
  `full_name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(150) DEFAULT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` VARCHAR(20) NOT NULL DEFAULT 'cashier',
  `active` TINYINT(1) NOT NULL DEFAULT 1,
  `failed_attempts` INT NOT NULL DEFAULT 0,
  `locked_until` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL,
  `updated_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `activity_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `user_name` VARCHAR(100) NOT NULL,
  `action` VARCHAR(100) NOT NULL,
  `module` VARCHAR(50) NOT NULL,
  `details` TEXT DEFAULT NULL,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `created_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_activity_created` (`created_at`),
  CONSTRAINT `fk_activity_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `slug` VARCHAR(100) NOT NULL,
  `description` VARCHAR(255) DEFAULT NULL,
  `active` TINYINT(1) NOT NULL DEFAULT 1,
  `sort_order` INT NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_categories_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `products` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(120) NOT NULL,
  `slug` VARCHAR(120) NOT NULL,
  `description` VARCHAR(255) DEFAULT NULL,
  `image_path` VARCHAR(255) DEFAULT NULL,
  `base_price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `addon_selection_mode` VARCHAR(20) NOT NULL DEFAULT 'multiple',
  `active` TINYINT(1) NOT NULL DEFAULT 1,
  `track_inventory` TINYINT(1) NOT NULL DEFAULT 1,
  `sort_order` INT NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_products_slug` (`slug`),
  KEY `idx_products_category` (`category_id`),
  CONSTRAINT `fk_products_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `product_sizes` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `product_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(50) NOT NULL,
  `price_adjustment` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `is_default` TINYINT(1) NOT NULL DEFAULT 0,
  `active` TINYINT(1) NOT NULL DEFAULT 1,
  `sort_order` INT NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_sizes_product` (`product_id`),
  CONSTRAINT `fk_sizes_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `addons` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `active` TINYINT(1) NOT NULL DEFAULT 1,
  `sort_order` INT NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_addons_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `product_addon_groups` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `product_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(100) NOT NULL,
  `selection_mode` VARCHAR(20) NOT NULL DEFAULT 'multiple',
  `sort_order` INT NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_product_addon_groups_product` (`product_id`),
  CONSTRAINT `fk_product_addon_groups_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `product_addons` (
  `group_id` INT UNSIGNED NOT NULL,
  `addon_id` INT UNSIGNED NOT NULL,
  `created_at` DATETIME NOT NULL,
  PRIMARY KEY (`group_id`, `addon_id`),
  KEY `idx_product_addons_addon` (`addon_id`),
  CONSTRAINT `fk_product_addons_group` FOREIGN KEY (`group_id`) REFERENCES `product_addon_groups` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_product_addons_addon` FOREIGN KEY (`addon_id`) REFERENCES `addons` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `ingredients` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `unit` VARCHAR(20) NOT NULL DEFAULT 'pcs',
  `low_stock_threshold` DECIMAL(10,3) NOT NULL DEFAULT 0.000,
  `active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ingredients_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `product_recipes` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `product_id` INT UNSIGNED DEFAULT NULL,
  `size_id` INT UNSIGNED DEFAULT NULL,
  `addon_id` INT UNSIGNED DEFAULT NULL,
  `ingredient_id` INT UNSIGNED NOT NULL,
  `quantity` DECIMAL(10,3) NOT NULL DEFAULT 0.000,
  `notes` VARCHAR(255) DEFAULT NULL,
  `created_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_recipes_product` (`product_id`, `size_id`),
  KEY `idx_recipes_addon` (`addon_id`),
  CONSTRAINT `fk_recipe_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_recipe_size` FOREIGN KEY (`size_id`) REFERENCES `product_sizes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_recipe_addon` FOREIGN KEY (`addon_id`) REFERENCES `addons` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_recipe_ingredient` FOREIGN KEY (`ingredient_id`) REFERENCES `ingredients` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `shifts` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `cashier_id` INT UNSIGNED NOT NULL,
  `cashier_name` VARCHAR(100) NOT NULL,
  `opened_at` DATETIME NOT NULL,
  `closed_at` DATETIME DEFAULT NULL,
  `opening_float` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `closing_count` DECIMAL(10,2) DEFAULT NULL,
  `expected_cash` DECIMAL(10,2) DEFAULT NULL,
  `variance` DECIMAL(10,2) DEFAULT NULL,
  `order_count` INT NOT NULL DEFAULT 0,
  `sales_total` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `status` VARCHAR(20) NOT NULL DEFAULT 'open',
  `notes` VARCHAR(255) DEFAULT NULL,
  `created_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_shifts_cashier` (`cashier_id`, `opened_at`),
  CONSTRAINT `fk_shifts_cashier` FOREIGN KEY (`cashier_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `daily_stocks` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `stock_date` DATE NOT NULL,
  `ingredient_id` INT UNSIGNED NOT NULL,
  `opening_qty` DECIMAL(10,3) NOT NULL DEFAULT 0.000,
  `current_qty` DECIMAL(10,3) NOT NULL DEFAULT 0.000,
  `encoded_by` INT UNSIGNED DEFAULT NULL,
  `created_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_daily_stock` (`stock_date`, `ingredient_id`),
  CONSTRAINT `fk_daily_ingredient` FOREIGN KEY (`ingredient_id`) REFERENCES `ingredients` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_daily_user` FOREIGN KEY (`encoded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `stock_movements` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `stock_date` DATE NOT NULL,
  `daily_stock_id` INT UNSIGNED DEFAULT NULL,
  `ingredient_id` INT UNSIGNED NOT NULL,
  `movement_type` VARCHAR(20) NOT NULL,
  `quantity` DECIMAL(10,3) NOT NULL,
  `reference_type` VARCHAR(30) DEFAULT NULL,
  `reference_id` INT UNSIGNED DEFAULT NULL,
  `reason` VARCHAR(255) DEFAULT NULL,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `user_name` VARCHAR(100) DEFAULT NULL,
  `created_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_movements_date` (`stock_date`),
  KEY `idx_movements_ingredient` (`ingredient_id`),
  CONSTRAINT `fk_movement_stock` FOREIGN KEY (`daily_stock_id`) REFERENCES `daily_stocks` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_movement_ingredient` FOREIGN KEY (`ingredient_id`) REFERENCES `ingredients` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_movement_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `customers` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `phone` VARCHAR(30) DEFAULT NULL,
  `email` VARCHAR(150) DEFAULT NULL,
  `social_handle` VARCHAR(100) DEFAULT NULL,
  `signature_count` INT NOT NULL DEFAULT 0,
  `reward_available` TINYINT(1) NOT NULL DEFAULT 0,
  `reward_count` INT NOT NULL DEFAULT 0,
  `active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_customers_phone` (`phone`),
  KEY `idx_customers_handle` (`social_handle`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `discounts` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(50) NOT NULL,
  `label` VARCHAR(100) NOT NULL,
  `discount_type` VARCHAR(20) NOT NULL DEFAULT 'percent',
  `value` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `requires_id` TINYINT(1) NOT NULL DEFAULT 0,
  `active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_discounts_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `orders` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_no` VARCHAR(30) NOT NULL,
  `order_type` VARCHAR(20) NOT NULL DEFAULT 'dine_in',
  `customer_id` INT UNSIGNED DEFAULT NULL,
  `customer_name` VARCHAR(120) DEFAULT NULL,
  `customer_phone` VARCHAR(30) DEFAULT NULL,
  `delivery_address` TEXT DEFAULT NULL,
  `social_handle` VARCHAR(100) DEFAULT NULL,
  `cashier_id` INT UNSIGNED NOT NULL,
  `shift_id` INT UNSIGNED DEFAULT NULL,
  `status` VARCHAR(20) NOT NULL DEFAULT 'pending',
  `subtotal` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `discount_id` INT UNSIGNED DEFAULT NULL,
  `discount_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `loyalty_discount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `delivery_fee` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `total` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `payment_method` VARCHAR(20) DEFAULT NULL,
  `payment_reference` VARCHAR(100) DEFAULT NULL,
  `amount_tendered` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `change_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `notes` TEXT DEFAULT NULL,
  `stock_deducted` TINYINT(1) NOT NULL DEFAULT 0,
  `cancellation_reason` VARCHAR(255) DEFAULT NULL,
  `payment_failure_reason` VARCHAR(255) DEFAULT NULL,
  `completed_at` DATETIME DEFAULT NULL,
  `cancelled_at` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL,
  `updated_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_orders_no` (`order_no`),
  KEY `idx_orders_status` (`status`),
  KEY `idx_orders_created` (`created_at`),
  KEY `idx_orders_shift` (`shift_id`),
  CONSTRAINT `fk_orders_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_orders_cashier` FOREIGN KEY (`cashier_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_orders_shift` FOREIGN KEY (`shift_id`) REFERENCES `shifts` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_orders_discount` FOREIGN KEY (`discount_id`) REFERENCES `discounts` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `order_items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` INT UNSIGNED NOT NULL,
  `product_id` INT UNSIGNED NOT NULL,
  `size_id` INT UNSIGNED NOT NULL,
  `product_name` VARCHAR(120) NOT NULL,
  `size_name` VARCHAR(50) NOT NULL,
  `unit_price` DECIMAL(10,2) NOT NULL,
  `quantity` INT NOT NULL DEFAULT 1,
  `line_total` DECIMAL(10,2) NOT NULL,
  `notes` VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_items_order` (`order_id`),
  CONSTRAINT `fk_items_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_items_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_items_size` FOREIGN KEY (`size_id`) REFERENCES `product_sizes` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `order_item_addons` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_item_id` INT UNSIGNED NOT NULL,
  `addon_id` INT UNSIGNED NOT NULL,
  `addon_name` VARCHAR(100) NOT NULL,
  `price` DECIMAL(10,2) NOT NULL,
  `quantity` INT NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `idx_item_addons_item` (`order_item_id`),
  CONSTRAINT `fk_item_addons_item` FOREIGN KEY (`order_item_id`) REFERENCES `order_items` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_item_addons_addon` FOREIGN KEY (`addon_id`) REFERENCES `addons` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `loyalty_events` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `customer_id` INT UNSIGNED NOT NULL,
  `order_id` INT UNSIGNED DEFAULT NULL,
  `stamps_awarded` INT NOT NULL DEFAULT 1,
  `reward_unlocked` TINYINT(1) NOT NULL DEFAULT 0,
  `note` VARCHAR(255) DEFAULT NULL,
  `created_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_loyalty_customer` (`customer_id`),
  CONSTRAINT `fk_loyalty_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_loyalty_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `refunds` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `refund_no` VARCHAR(30) NOT NULL,
  `order_id` INT UNSIGNED NOT NULL,
  `refund_type` VARCHAR(20) NOT NULL DEFAULT 'refund',
  `amount` DECIMAL(10,2) NOT NULL,
  `reason` VARCHAR(255) NOT NULL,
  `status` VARCHAR(20) NOT NULL DEFAULT 'pending',
  `restock` TINYINT(1) NOT NULL DEFAULT 1,
  `requested_by` INT UNSIGNED DEFAULT NULL,
  `reviewed_by` INT UNSIGNED DEFAULT NULL,
  `reviewed_at` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_refunds_no` (`refund_no`),
  KEY `idx_refunds_status` (`status`),
  CONSTRAINT `fk_refunds_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_refunds_requester` FOREIGN KEY (`requested_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_refunds_reviewer` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ----------------------------------------------------------------------
-- Sample users. Password hashes are bcrypt for admin123 / cashier123.
-- ----------------------------------------------------------------------
INSERT INTO `users` (`id`, `username`, `full_name`, `email`, `password_hash`, `role`, `active`, `failed_attempts`, `locked_until`, `created_at`, `updated_at`) VALUES
(1, 'admin', 'Maria Santos', 'admin@tripperscoffee.ph', '$2y$10$9ng95XSNqQWyBMaiXC4VMe9dUsi5.7TvDrb1vYnrXao1LLAcJOxCe', 'admin', 1, 0, NULL, '2026-11-30 08:00:00', '2026-11-30 08:00:00'),
(2, 'cashier', 'Ana Reyes', 'cashier@tripperscoffee.ph', '$2y$10$qv9J5rVF0tAVLxf5QvG5suvJfBF0NuRqYUbAMFHtqnLV4D2OM0DL2', 'cashier', 1, 0, NULL, '2026-11-30 08:00:00', '2026-11-30 08:00:00'),
(3, 'barista', 'Juan Dela Cruz', 'juan@tripperscoffee.ph', '$2y$10$qv9J5rVF0tAVLxf5QvG5suvJfBF0NuRqYUbAMFHtqnLV4D2OM0DL2', 'cashier', 1, 0, NULL, '2026-11-30 08:00:00', '2026-11-30 08:00:00');

INSERT INTO `categories` (`id`, `name`, `slug`, `description`, `active`, `sort_order`, `created_at`) VALUES
(1, 'Hot Coffee', 'hot-coffee', 'Archived demo category', 0, 1, NOW()),
(2, 'Iced Coffee', 'iced-coffee', 'Archived demo category', 0, 2, NOW()),
(3, 'Milk & Latte', 'milk-latte', 'Archived demo category', 0, 3, NOW()),
(4, 'Non-Coffee', 'non-coffee', '16 oz', 1, 2, NOW()),
(5, 'Coffee', 'coffee', 'Hot or iced, 16 oz', 1, 1, NOW()),
(6, 'Premium Non-Coffee', 'premium-non-coffee', '16 oz', 1, 3, NOW()),
(7, 'Frappe', 'frappe', '22 oz', 1, 4, NOW()),
(8, 'Ube Series', 'ube-series', '16 oz', 1, 5, NOW()),
(9, 'Matcha Series', 'matcha-series', '16 oz', 1, 6, NOW());

INSERT INTO `products` (`id`, `category_id`, `name`, `slug`, `description`, `base_price`, `active`, `sort_order`, `created_at`) VALUES
(1, 1, 'Espresso', 'demo-espresso', 'Archived demo product', 70.00, 0, 1, NOW()),
(2, 1, 'Americano', 'demo-americano', 'Archived demo product', 90.00, 0, 2, NOW()),
(3, 3, 'Latte', 'demo-latte', 'Archived demo product', 110.00, 0, 3, NOW()),
(4, 3, 'Cappuccino', 'demo-cappuccino', 'Archived demo product', 110.00, 0, 4, NOW()),
(5, 2, 'Iced Americano', 'demo-iced-americano', 'Archived demo product', 100.00, 0, 5, NOW()),
(6, 2, 'Iced Latte', 'demo-iced-latte', 'Archived demo product', 125.00, 0, 6, NOW()),
(7, 4, 'Matcha Latte', 'demo-matcha-latte', 'Archived demo product', 130.00, 0, 7, NOW()),
(8, 4, 'Chocolate Drink', 'demo-chocolate-drink', 'Archived demo product', 120.00, 0, 8, NOW()),
(9, 4, 'Fruit Tea', 'demo-fruit-tea', 'Archived demo product', 110.00, 0, 9, NOW()),
(10, 5, 'Cafe Latte', 'cafe-latte', NULL, 49.00, 1, 1, NOW()),
(11, 5, 'Americano', 'americano', NULL, 49.00, 1, 2, NOW()),
(12, 5, 'Vietnamese', 'vietnamese', NULL, 59.00, 1, 3, NOW()),
(13, 5, 'Spanish Latte', 'spanish-latte', NULL, 59.00, 1, 4, NOW()),
(14, 5, 'Mocha Latte', 'mocha-latte', NULL, 59.00, 1, 5, NOW()),
(15, 5, 'White Mocha', 'white-mocha', NULL, 59.00, 1, 6, NOW()),
(16, 5, 'Caramel Latte', 'caramel-latte', NULL, 59.00, 1, 7, NOW()),
(17, 5, 'Hazelnut', 'hazelnut', NULL, 59.00, 1, 8, NOW()),
(18, 5, 'Caramel Hazelnut', 'caramel-hazelnut', NULL, 69.00, 1, 9, NOW()),
(19, 5, 'Caramel Macchiato', 'caramel-macchiato', NULL, 69.00, 1, 10, NOW()),
(20, 5, 'Caramel Mocha', 'caramel-mocha', NULL, 69.00, 1, 11, NOW()),
(21, 5, 'Salted Caramel', 'salted-caramel', NULL, 69.00, 1, 12, NOW()),
(22, 5, 'French Vanilla', 'french-vanilla', NULL, 69.00, 1, 13, NOW()),
(23, 4, 'Iced Choco', 'iced-choco', NULL, 49.00, 1, 14, NOW()),
(24, 4, 'Strawberry Latte', 'strawberry-latte', NULL, 49.00, 1, 15, NOW()),
(25, 4, 'Strawberry Oreo', 'strawberry-oreo', NULL, 59.00, 1, 16, NOW()),
(26, 4, 'Cookies and Cream', 'cookies-and-cream', NULL, 59.00, 1, 17, NOW()),
(27, 4, 'Choco Hazelnut', 'choco-hazelnut', NULL, 59.00, 1, 18, NOW()),
(28, 4, 'Fruit Soda', 'fruit-soda', NULL, 49.00, 1, 19, NOW()),
(29, 4, 'Vanilla Strawberry', 'vanilla-strawberry', NULL, 59.00, 1, 20, NOW()),
(30, 4, 'White Cookie', 'white-cookie', NULL, 69.00, 1, 21, NOW()),
(31, 6, 'Biscoff Latte', 'biscoff-latte', NULL, 79.00, 1, 22, NOW()),
(32, 6, 'Nutella Latte', 'nutella-latte', NULL, 79.00, 1, 23, NOW()),
(33, 7, 'Strawberry', 'strawberry-frappe', NULL, 89.00, 1, 24, NOW()),
(34, 7, 'Oreo Matcha', 'oreo-matcha-frappe', NULL, 89.00, 1, 25, NOW()),
(35, 7, 'Cookies and Cream', 'cookies-and-cream-frappe', NULL, 89.00, 1, 26, NOW()),
(36, 7, 'Ube', 'ube-frappe', NULL, 89.00, 1, 27, NOW()),
(37, 7, 'Caramel', 'caramel-frappe', NULL, 89.00, 1, 28, NOW()),
(38, 7, 'Chocolate', 'chocolate-frappe', NULL, 89.00, 1, 29, NOW()),
(39, 8, 'Ube Latte', 'ube-latte', NULL, 59.00, 1, 30, NOW()),
(40, 8, 'Ube Oreo', 'ube-oreo', NULL, 69.00, 1, 31, NOW()),
(41, 8, 'Cafe Ube', 'cafe-ube', NULL, 69.00, 1, 32, NOW()),
(42, 8, 'Ube Matcha', 'ube-matcha', NULL, 69.00, 1, 33, NOW()),
(43, 9, 'Matcha Latte', 'matcha-latte', NULL, 59.00, 1, 34, NOW()),
(44, 9, 'Oreo Matcha', 'oreo-matcha', NULL, 59.00, 1, 35, NOW()),
(45, 9, 'Dirty Matcha', 'dirty-matcha', NULL, 59.00, 1, 36, NOW()),
(46, 9, 'Matcha Strawberry', 'matcha-strawberry', NULL, 59.00, 1, 37, NOW());

INSERT INTO `product_sizes` (`product_id`, `name`, `price_adjustment`, `is_default`, `active`, `sort_order`, `created_at`)
SELECT p.id, s.size_name, s.adjustment, s.default_flag, 0, s.order_no, NOW()
FROM `products` p
CROSS JOIN (
  SELECT 'Small' AS size_name, CAST(-10.00 AS DECIMAL(10,2)) AS adjustment, 0 AS default_flag, 1 AS order_no
  UNION ALL SELECT 'Regular', CAST(0.00 AS DECIMAL(10,2)), 1, 2
  UNION ALL SELECT 'Large', CAST(20.00 AS DECIMAL(10,2)), 0, 3
) s
WHERE p.id BETWEEN 1 AND 9;

INSERT INTO `product_sizes` (`product_id`, `name`, `price_adjustment`, `is_default`, `active`, `sort_order`, `created_at`)
SELECT p.id, s.size_name, 0.00, s.default_flag, 1, s.order_no, NOW()
FROM `products` p
CROSS JOIN (
  SELECT 'Hot 16oz' AS size_name, 1 AS default_flag, 1 AS order_no
  UNION ALL SELECT 'Iced 16oz', 0, 2
) s
WHERE p.category_id = 5;

INSERT INTO `product_sizes` (`product_id`, `name`, `price_adjustment`, `is_default`, `active`, `sort_order`, `created_at`)
SELECT p.id, IF(p.category_id = 7, '22oz', '16oz'), 0.00, 1, 1, 1, NOW()
FROM `products` p
WHERE p.id BETWEEN 10 AND 46 AND p.category_id <> 5;

INSERT INTO `addons` (`id`, `name`, `price`, `active`, `sort_order`, `created_at`) VALUES
(1, 'Extra Shot', 10.00, 1, 1, NOW()),
(2, 'Extra Milk', 20.00, 0, 2, NOW()),
(3, 'Vanilla Syrup', 15.00, 0, 3, NOW()),
(4, 'Caramel Syrup', 15.00, 0, 4, NOW()),
(5, 'Whipped Cream', 15.00, 0, 5, NOW()),
(6, 'Oat Milk', 25.00, 0, 6, NOW()),
(7, 'Upsize', 20.00, 1, 2, NOW());

INSERT INTO `addons` (`id`, `name`, `price`, `active`, `sort_order`, `created_at`) VALUES
(8, 'Green Apple Flavor', 0.00, 1, 3, NOW()),
(9, 'Strawberry Flavor', 0.00, 1, 4, NOW()),
(10, 'Blueberry Flavor', 0.00, 1, 5, NOW()),
(11, 'Lychee Flavor', 0.00, 1, 6, NOW());

INSERT INTO `product_addon_groups` (`product_id`, `name`, `selection_mode`, `sort_order`, `created_at`)
SELECT p.id, 'Add-ons', 'multiple', 1, NOW() FROM `products` p
WHERE p.active = 1 AND p.id <> 28;
INSERT INTO `product_addons` (`group_id`, `addon_id`, `created_at`)
SELECT g.id, a.id, NOW() FROM `product_addon_groups` g
JOIN `products` p ON p.id = g.product_id CROSS JOIN `addons` a
WHERE g.name = 'Add-ons' AND (a.id = 7 OR (a.id = 1 AND p.category_id = 5));
INSERT INTO `product_addon_groups` (`product_id`, `name`, `selection_mode`, `sort_order`, `created_at`) VALUES
(28, 'Flavour', 'single_required', 1, NOW()),
(28, 'Add-ons', 'multiple', 2, NOW());
INSERT INTO `product_addons` (`group_id`, `addon_id`, `created_at`)
SELECT g.id, a.id, NOW() FROM `product_addon_groups` g JOIN `addons` a
WHERE g.product_id = 28 AND g.name = 'Flavour' AND a.id BETWEEN 8 AND 11;
INSERT INTO `product_addons` (`group_id`, `addon_id`, `created_at`)
SELECT g.id, 7, NOW() FROM `product_addon_groups` g
WHERE g.product_id = 28 AND g.name = 'Add-ons';
UPDATE `products` SET `addon_selection_mode` = 'single_required' WHERE `id` = 28;

INSERT INTO `ingredients` (`id`, `name`, `unit`, `low_stock_threshold`, `active`, `created_at`) VALUES
(1, 'Espresso Beans', 'g', 100.000, 1, NOW()),
(2, 'Water', 'ml', 500.000, 1, NOW()),
(3, 'Milk', 'ml', 300.000, 1, NOW()),
(4, 'Chocolate Powder', 'g', 100.000, 1, NOW()),
(5, 'Matcha Powder', 'g', 50.000, 1, NOW()),
(6, 'Fruit Tea Base', 'ml', 300.000, 1, NOW()),
(7, 'Ice', 'g', 500.000, 1, NOW()),
(8, 'Vanilla Syrup', 'ml', 100.000, 1, NOW()),
(9, 'Caramel Syrup', 'ml', 100.000, 1, NOW()),
(10, 'Whipped Cream', 'g', 100.000, 1, NOW()),
(11, 'Oat Milk', 'ml', 200.000, 1, NOW()),
(12, 'Cups', 'pcs', 50.000, 1, NOW()),
(13, 'Lids', 'pcs', 50.000, 1, NOW());

-- Base recipe per product; size factor scales the exact ingredient quantities.
INSERT INTO `product_recipes` (`product_id`, `size_id`, `ingredient_id`, `quantity`, `notes`, `created_at`)
SELECT p.id, sz.id, i.id, ROUND(base.qty * CASE sz.name WHEN 'Small' THEN 0.85 WHEN 'Large' THEN 1.25 ELSE 1.00 END, 3), CONCAT(sz.name, ' recipe'), NOW()
FROM (
  SELECT 'Espresso' AS product_name, 'Espresso Beans' AS ingredient_name, 18.000 AS qty UNION ALL
  SELECT 'Espresso', 'Cups', 1.000 UNION ALL SELECT 'Espresso', 'Lids', 1.000 UNION ALL
  SELECT 'Americano', 'Espresso Beans', 18.000 UNION ALL SELECT 'Americano', 'Water', 150.000 UNION ALL SELECT 'Americano', 'Cups', 1.000 UNION ALL SELECT 'Americano', 'Lids', 1.000 UNION ALL
  SELECT 'Latte', 'Espresso Beans', 18.000 UNION ALL SELECT 'Latte', 'Milk', 180.000 UNION ALL SELECT 'Latte', 'Cups', 1.000 UNION ALL SELECT 'Latte', 'Lids', 1.000 UNION ALL
  SELECT 'Cappuccino', 'Espresso Beans', 18.000 UNION ALL SELECT 'Cappuccino', 'Milk', 120.000 UNION ALL SELECT 'Cappuccino', 'Cups', 1.000 UNION ALL SELECT 'Cappuccino', 'Lids', 1.000 UNION ALL
  SELECT 'Iced Americano', 'Espresso Beans', 18.000 UNION ALL SELECT 'Iced Americano', 'Water', 150.000 UNION ALL SELECT 'Iced Americano', 'Ice', 150.000 UNION ALL SELECT 'Iced Americano', 'Cups', 1.000 UNION ALL SELECT 'Iced Americano', 'Lids', 1.000 UNION ALL
  SELECT 'Iced Latte', 'Espresso Beans', 18.000 UNION ALL SELECT 'Iced Latte', 'Milk', 180.000 UNION ALL SELECT 'Iced Latte', 'Ice', 150.000 UNION ALL SELECT 'Iced Latte', 'Cups', 1.000 UNION ALL SELECT 'Iced Latte', 'Lids', 1.000 UNION ALL
  SELECT 'Matcha Latte', 'Matcha Powder', 8.000 UNION ALL SELECT 'Matcha Latte', 'Milk', 200.000 UNION ALL SELECT 'Matcha Latte', 'Cups', 1.000 UNION ALL SELECT 'Matcha Latte', 'Lids', 1.000 UNION ALL
  SELECT 'Chocolate Drink', 'Chocolate Powder', 25.000 UNION ALL SELECT 'Chocolate Drink', 'Milk', 200.000 UNION ALL SELECT 'Chocolate Drink', 'Cups', 1.000 UNION ALL SELECT 'Chocolate Drink', 'Lids', 1.000 UNION ALL
  SELECT 'Fruit Tea', 'Fruit Tea Base', 200.000 UNION ALL SELECT 'Fruit Tea', 'Ice', 150.000 UNION ALL SELECT 'Fruit Tea', 'Cups', 1.000 UNION ALL SELECT 'Fruit Tea', 'Lids', 1.000
) base
JOIN `products` p ON p.name = base.product_name
JOIN `ingredients` i ON i.name = base.ingredient_name
JOIN `product_sizes` sz ON sz.product_id = p.id
WHERE p.active = 0;

-- Add-on recipes are shared by every drink that can use the add-on.
INSERT INTO `product_recipes` (`product_id`, `size_id`, `addon_id`, `ingredient_id`, `quantity`, `notes`, `created_at`) VALUES
(NULL, NULL, (SELECT id FROM `addons` WHERE name = 'Extra Shot'), (SELECT id FROM `ingredients` WHERE name = 'Espresso Beans'), 9.000, 'Extra espresso shot', NOW()),
(NULL, NULL, (SELECT id FROM `addons` WHERE name = 'Extra Milk'), (SELECT id FROM `ingredients` WHERE name = 'Milk'), 120.000, 'Extra milk', NOW()),
(NULL, NULL, (SELECT id FROM `addons` WHERE name = 'Vanilla Syrup'), (SELECT id FROM `ingredients` WHERE name = 'Vanilla Syrup'), 15.000, 'Vanilla syrup pump', NOW()),
(NULL, NULL, (SELECT id FROM `addons` WHERE name = 'Caramel Syrup'), (SELECT id FROM `ingredients` WHERE name = 'Caramel Syrup'), 15.000, 'Caramel syrup pump', NOW()),
(NULL, NULL, (SELECT id FROM `addons` WHERE name = 'Whipped Cream'), (SELECT id FROM `ingredients` WHERE name = 'Whipped Cream'), 20.000, 'Whipped cream topping', NOW()),
(NULL, NULL, (SELECT id FROM `addons` WHERE name = 'Oat Milk'), (SELECT id FROM `ingredients` WHERE name = 'Oat Milk'), 180.000, 'Oat milk swap', NOW());

-- 1-day opening stock for today. Current quantities already reflect the sample order.
INSERT INTO `daily_stocks` (`stock_date`, `ingredient_id`, `opening_qty`, `current_qty`, `encoded_by`, `created_at`)
SELECT CURRENT_DATE(), i.id,
  CASE i.name
    WHEN 'Espresso Beans' THEN 500.000 WHEN 'Water' THEN 3000.000 WHEN 'Milk' THEN 2000.000
    WHEN 'Chocolate Powder' THEN 500.000 WHEN 'Matcha Powder' THEN 300.000 WHEN 'Fruit Tea Base' THEN 1200.000
    WHEN 'Ice' THEN 2500.000 WHEN 'Vanilla Syrup' THEN 600.000 WHEN 'Caramel Syrup' THEN 600.000
    WHEN 'Whipped Cream' THEN 500.000 WHEN 'Oat Milk' THEN 800.000 WHEN 'Cups' THEN 300.000 ELSE 300.000
  END,
  CASE i.name
    WHEN 'Espresso Beans' THEN 464.000 WHEN 'Water' THEN 2850.000 WHEN 'Milk' THEN 1820.000
    WHEN 'Chocolate Powder' THEN 500.000 WHEN 'Matcha Powder' THEN 300.000 WHEN 'Fruit Tea Base' THEN 1200.000
    WHEN 'Ice' THEN 2350.000 WHEN 'Vanilla Syrup' THEN 600.000 WHEN 'Caramel Syrup' THEN 600.000
    WHEN 'Whipped Cream' THEN 500.000 WHEN 'Oat Milk' THEN 800.000 WHEN 'Cups' THEN 298.000 ELSE 298.000
  END,
  1, NOW()
FROM `ingredients` i;

INSERT INTO `customers` (`id`, `name`, `phone`, `email`, `social_handle`, `signature_count`, `reward_available`, `reward_count`, `active`, `created_at`) VALUES
(1, 'Liza Fernandez', '09171234567', 'liza@example.com', '@liza.f', 0, 1, 1, 1, NOW()),
(2, 'Mark Bautista', '09181234568', 'mark@example.com', '@markb', 4, 0, 0, 1, NOW()),
(3, 'Jenna Rivera', '09191234569', NULL, '@jenna.r', 2, 0, 0, 1, NOW()),
(4, 'Paul Garcia', '09201234570', NULL, '@paulg', 0, 1, 2, 1, NOW()),
(5, 'Rica Mae', '09211234571', NULL, NULL, 1, 0, 0, 1, NOW());

INSERT INTO `discounts` (`id`, `code`, `label`, `discount_type`, `value`, `requires_id`, `active`, `created_at`) VALUES
(1, 'SENIOR20', 'Senior / PWD 20% (valid ID)', 'percent', 20.00, 1, 1, NOW()),
(2, 'PROMO10', 'Launch Promo 10%', 'percent', 10.00, 0, 1, NOW()),
(3, 'FLAT50', '₱50 Off Coupon', 'fixed', 50.00, 0, 1, NOW());

INSERT INTO `shifts` (`id`, `cashier_id`, `cashier_name`, `opened_at`, `closed_at`, `opening_float`, `closing_count`, `expected_cash`, `variance`, `order_count`, `sales_total`, `status`, `notes`, `created_at`) VALUES
(1, 2, 'Ana Reyes', '2026-11-30 08:00:00', '2026-11-30 17:00:00', 500.00, 715.00, 710.00, 5.00, 1, 210.00, 'closed', 'Sample reconciled shift', '2026-11-30 08:00:00');

INSERT INTO `orders` (`id`, `order_no`, `order_type`, `customer_id`, `customer_name`, `customer_phone`, `delivery_address`, `social_handle`, `cashier_id`, `shift_id`, `status`, `subtotal`, `discount_id`, `discount_amount`, `loyalty_discount`, `delivery_fee`, `total`, `payment_method`, `payment_reference`, `amount_tendered`, `change_amount`, `notes`, `stock_deducted`, `cancellation_reason`, `completed_at`, `cancelled_at`, `created_at`, `updated_at`) VALUES
(1, 'TRP-20261130-0001', 'dine_in', NULL, 'Walk-in Customer', NULL, NULL, NULL, 2, 1, 'completed', 210.00, NULL, 0.00, 0.00, 0.00, 210.00, 'cash', NULL, 300.00, 90.00, 'Sample completed order', 1, NULL, '2026-11-30 09:15:00', NULL, '2026-11-30 09:10:00', '2026-11-30 09:15:00'),
(2, 'TRP-20261130-0002', 'delivery', 2, 'Mark Bautista', '09181234568', 'Brgy. Poblacion, Batangas City', '@markb', 2, NULL, 'pending', 145.00, NULL, 0.00, 0.00, 30.00, 175.00, NULL, NULL, 0.00, 0.00, 'For 3 PM delivery', 0, NULL, NULL, NULL, '2026-11-30 10:00:00', '2026-11-30 10:00:00');

INSERT INTO `order_items` (`id`, `order_id`, `product_id`, `size_id`, `product_name`, `size_name`, `unit_price`, `quantity`, `line_total`, `notes`) VALUES
(1, 1, 3, (SELECT id FROM `product_sizes` WHERE product_id = 3 AND name = 'Regular'), 'Latte', 'Regular', 110.00, 1, 110.00, NULL),
(2, 1, 5, (SELECT id FROM `product_sizes` WHERE product_id = 5 AND name = 'Regular'), 'Iced Americano', 'Regular', 100.00, 1, 100.00, NULL),
(3, 2, 6, (SELECT id FROM `product_sizes` WHERE product_id = 6 AND name = 'Large'), 'Iced Latte', 'Large', 145.00, 1, 145.00, NULL);

INSERT INTO `loyalty_events` (`customer_id`, `order_id`, `stamps_awarded`, `reward_unlocked`, `note`, `created_at`) VALUES
(1, NULL, 1, 1, 'Fifth signature reward unlocked', '2026-11-28 15:20:00'),
(2, NULL, 1, 0, 'Fourth signature recorded', '2026-11-29 11:10:00'),
(3, NULL, 1, 0, 'Second signature recorded', '2026-11-29 14:45:00'),
(4, NULL, 1, 1, 'Fifth signature reward unlocked', '2026-11-30 08:55:00');

INSERT INTO `stock_movements` (`stock_date`, `daily_stock_id`, `ingredient_id`, `movement_type`, `quantity`, `reference_type`, `reference_id`, `reason`, `user_id`, `user_name`, `created_at`) VALUES
(CURRENT_DATE(), (SELECT id FROM `daily_stocks` WHERE stock_date = CURRENT_DATE() AND ingredient_id = 1), 1, 'out', -36.000, 'order', 1, 'Latte + Iced Americano', 2, 'Ana Reyes', '2026-11-30 09:15:00'),
(CURRENT_DATE(), (SELECT id FROM `daily_stocks` WHERE stock_date = CURRENT_DATE() AND ingredient_id = 2), 2, 'out', -150.000, 'order', 1, 'Iced Americano water', 2, 'Ana Reyes', '2026-11-30 09:15:00'),
(CURRENT_DATE(), (SELECT id FROM `daily_stocks` WHERE stock_date = CURRENT_DATE() AND ingredient_id = 3), 3, 'out', -180.000, 'order', 1, 'Latte milk', 2, 'Ana Reyes', '2026-11-30 09:15:00'),
(CURRENT_DATE(), (SELECT id FROM `daily_stocks` WHERE stock_date = CURRENT_DATE() AND ingredient_id = 7), 7, 'out', -150.000, 'order', 1, 'Iced Americano ice', 2, 'Ana Reyes', '2026-11-30 09:15:00'),
(CURRENT_DATE(), (SELECT id FROM `daily_stocks` WHERE stock_date = CURRENT_DATE() AND ingredient_id = 12), 12, 'out', -2.000, 'order', 1, 'Two cups used', 2, 'Ana Reyes', '2026-11-30 09:15:00'),
(CURRENT_DATE(), (SELECT id FROM `daily_stocks` WHERE stock_date = CURRENT_DATE() AND ingredient_id = 13), 13, 'out', -2.000, 'order', 1, 'Two lids used', 2, 'Ana Reyes', '2026-11-30 09:15:00');

INSERT INTO `activity_logs` (`user_id`, `user_name`, `action`, `module`, `details`, `ip_address`, `created_at`) VALUES
(1, 'Maria Santos', 'Created sample data', 'Setup', 'Imported trippers_db.sql sample dataset', '127.0.0.1', '2026-11-30 08:05:00'),
(2, 'Ana Reyes', 'Completed order', 'POS', 'TRP-20261130-0001 completed for ₱210.00', '127.0.0.1', '2026-11-30 09:15:00');
