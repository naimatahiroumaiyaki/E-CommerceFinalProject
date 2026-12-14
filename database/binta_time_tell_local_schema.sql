-- Bintu Évora Fragrances E-commerce Platform

USE `binta_time_tell`;

CREATE TABLE IF NOT EXISTS `fp_users` (
  `user_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `first_name` VARCHAR(80) NOT NULL,
  `last_name` VARCHAR(80) NOT NULL,
  `email` VARCHAR(190) NOT NULL,
  `phone` VARCHAR(25) DEFAULT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `account_role` ENUM('customer','admin') NOT NULL DEFAULT 'customer',
  `customer_type` ENUM('retail','wholesale') NOT NULL DEFAULT 'retail',
  `wholesale_status` ENUM('not_applicable','pending','approved','rejected') NOT NULL DEFAULT 'not_applicable',
  `account_status` ENUM('active','suspended') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`), UNIQUE KEY `uq_fp_users_email` (`email`),
  UNIQUE KEY `uq_fp_users_phone` (`phone`), KEY `idx_fp_users_wholesale_status` (`wholesale_status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `fp_wholesale_applications` (
  `wholesale_application_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `business_name` VARCHAR(180) NOT NULL,
  `business_type` VARCHAR(100) NOT NULL,
  `city` VARCHAR(100) NOT NULL,
  `region` VARCHAR(100) NOT NULL,
  `website_social_url` VARCHAR(255) DEFAULT NULL,
  `estimated_monthly_order_volume` VARCHAR(120) DEFAULT NULL,
  `application_note` VARCHAR(500) DEFAULT NULL,
  `submitted_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`wholesale_application_id`),
  UNIQUE KEY `uq_fp_wholesale_applications_user` (`user_id`),
  CONSTRAINT `fk_fp_wholesale_applications_user`
    FOREIGN KEY (`user_id`) REFERENCES `fp_users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `fp_categories` (
  `category_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_name` VARCHAR(100) NOT NULL, `description` TEXT DEFAULT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1, `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`category_id`), UNIQUE KEY `uq_fp_categories_name` (`category_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `fp_brands` (
  `brand_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `brand_name` VARCHAR(120) NOT NULL, `description` TEXT DEFAULT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`brand_id`), UNIQUE KEY `uq_fp_brands_name` (`brand_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `fp_products` (
  `product_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id` BIGINT UNSIGNED NOT NULL, `brand_id` BIGINT UNSIGNED DEFAULT NULL,
  `product_name` VARCHAR(180) NOT NULL, `description` TEXT DEFAULT NULL,
  `sku` VARCHAR(60) DEFAULT NULL, `retail_price` DECIMAL(10,2) NOT NULL,
  `stock_quantity` INT UNSIGNED NOT NULL DEFAULT 0, `image_path` VARCHAR(255) DEFAULT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`product_id`), UNIQUE KEY `uq_fp_products_sku` (`sku`),
  KEY `idx_fp_products_category` (`category_id`), KEY `idx_fp_products_brand` (`brand_id`),
  KEY `idx_fp_products_name` (`product_name`),
  CONSTRAINT `fk_fp_products_category` FOREIGN KEY (`category_id`) REFERENCES `fp_categories` (`category_id`),
  CONSTRAINT `fk_fp_products_brand` FOREIGN KEY (`brand_id`) REFERENCES `fp_brands` (`brand_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `fp_wholesale_prices` (
  `wholesale_price_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `product_id` BIGINT UNSIGNED NOT NULL, `minimum_quantity` INT UNSIGNED NOT NULL,
  `unit_price` DECIMAL(10,2) NOT NULL, `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`wholesale_price_id`),
  UNIQUE KEY `uq_fp_wholesale_product_min_qty` (`product_id`, `minimum_quantity`),
  CONSTRAINT `fk_fp_wholesale_prices_product` FOREIGN KEY (`product_id`) REFERENCES `fp_products` (`product_id`) ON DELETE CASCADE,
  CONSTRAINT `chk_fp_wholesale_min_qty` CHECK (`minimum_quantity` > 0),
  CONSTRAINT `chk_fp_wholesale_unit_price` CHECK (`unit_price` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `fp_addresses` (
  `address_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, `user_id` BIGINT UNSIGNED NOT NULL,
  `recipient_name` VARCHAR(160) NOT NULL, `phone` VARCHAR(25) NOT NULL,
  `address_line` VARCHAR(255) NOT NULL, `city` VARCHAR(100) NOT NULL,
  `region` VARCHAR(100) DEFAULT NULL, `delivery_notes` VARCHAR(500) DEFAULT NULL,
  `is_default` TINYINT(1) NOT NULL DEFAULT 0, `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`address_id`), KEY `idx_fp_addresses_user` (`user_id`),
  CONSTRAINT `fk_fp_addresses_user` FOREIGN KEY (`user_id`) REFERENCES `fp_users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `fp_carts` (
  `cart_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, `user_id` BIGINT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`cart_id`), UNIQUE KEY `uq_fp_carts_user` (`user_id`),
  CONSTRAINT `fk_fp_carts_user` FOREIGN KEY (`user_id`) REFERENCES `fp_users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `fp_cart_items` (
  `cart_item_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, `cart_id` BIGINT UNSIGNED NOT NULL,
  `product_id` BIGINT UNSIGNED NOT NULL, `quantity` INT UNSIGNED NOT NULL DEFAULT 1,
  `added_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`cart_item_id`), UNIQUE KEY `uq_fp_cart_product` (`cart_id`, `product_id`),
  CONSTRAINT `fk_fp_cart_items_cart` FOREIGN KEY (`cart_id`) REFERENCES `fp_carts` (`cart_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_fp_cart_items_product` FOREIGN KEY (`product_id`) REFERENCES `fp_products` (`product_id`),
  CONSTRAINT `chk_fp_cart_quantity` CHECK (`quantity` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `fp_orders` (
  `order_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, `order_number` VARCHAR(40) NOT NULL,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `order_status` ENUM('pending_payment','paid','processing','ready_for_pickup','shipped','completed','cancelled','refunded') NOT NULL DEFAULT 'pending_payment',
  `fulfilment_method` ENUM('delivery','pickup') NOT NULL,
  `delivery_address_id` BIGINT UNSIGNED DEFAULT NULL,
  `subtotal` DECIMAL(10,2) NOT NULL, `delivery_fee` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `total_amount` DECIMAL(10,2) NOT NULL, `customer_notes` VARCHAR(500) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`order_id`), UNIQUE KEY `uq_fp_orders_number` (`order_number`),
  KEY `idx_fp_orders_user` (`user_id`), KEY `idx_fp_orders_status` (`order_status`),
  CONSTRAINT `fk_fp_orders_user` FOREIGN KEY (`user_id`) REFERENCES `fp_users` (`user_id`),
  CONSTRAINT `fk_fp_orders_address` FOREIGN KEY (`delivery_address_id`) REFERENCES `fp_addresses` (`address_id`),
  CONSTRAINT `chk_fp_orders_amounts` CHECK (`subtotal` >= 0 AND `delivery_fee` >= 0 AND `total_amount` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `fp_order_items` (
  `order_item_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, `order_id` BIGINT UNSIGNED NOT NULL,
  `product_id` BIGINT UNSIGNED NOT NULL, `product_name_snapshot` VARCHAR(180) NOT NULL,
  `quantity` INT UNSIGNED NOT NULL, `unit_price` DECIMAL(10,2) NOT NULL,
  `line_total` DECIMAL(10,2) NOT NULL,
  PRIMARY KEY (`order_item_id`), KEY `idx_fp_order_items_order` (`order_id`),
  KEY `idx_fp_order_items_product` (`product_id`),
  CONSTRAINT `fk_fp_order_items_order` FOREIGN KEY (`order_id`) REFERENCES `fp_orders` (`order_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_fp_order_items_product` FOREIGN KEY (`product_id`) REFERENCES `fp_products` (`product_id`),
  CONSTRAINT `chk_fp_order_items_quantity` CHECK (`quantity` > 0),
  CONSTRAINT `chk_fp_order_items_prices` CHECK (`unit_price` >= 0 AND `line_total` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `fp_payments` (
  `payment_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, `order_id` BIGINT UNSIGNED NOT NULL,
  `payment_gateway` VARCHAR(60) NOT NULL, `gateway_reference` VARCHAR(150) DEFAULT NULL,
  `amount` DECIMAL(10,2) NOT NULL, `currency` CHAR(3) NOT NULL DEFAULT 'GHS',
  `payment_method` ENUM('mobile_money','card','cash') NOT NULL,
  `payment_status` ENUM('pending','successful','failed','cancelled','refunded') NOT NULL DEFAULT 'pending',
  `paid_at` DATETIME DEFAULT NULL, `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`payment_id`), UNIQUE KEY `uq_fp_payment_gateway_reference` (`gateway_reference`),
  KEY `idx_fp_payments_order` (`order_id`), KEY `idx_fp_payments_status` (`payment_status`),
  CONSTRAINT `fk_fp_payments_order` FOREIGN KEY (`order_id`) REFERENCES `fp_orders` (`order_id`),
  CONSTRAINT `chk_fp_payments_amount` CHECK (`amount` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `fp_reviews` (
  `review_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, `user_id` BIGINT UNSIGNED NOT NULL,
  `product_id` BIGINT UNSIGNED NOT NULL, `order_item_id` BIGINT UNSIGNED NOT NULL,
  `rating` TINYINT UNSIGNED NOT NULL, `review_text` TEXT DEFAULT NULL,
  `moderation_status` ENUM('pending','published','hidden') NOT NULL DEFAULT 'pending',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`review_id`), UNIQUE KEY `uq_fp_review_order_item` (`order_item_id`),
  KEY `idx_fp_reviews_product_status` (`product_id`, `moderation_status`),
  CONSTRAINT `fk_fp_reviews_user` FOREIGN KEY (`user_id`) REFERENCES `fp_users` (`user_id`),
  CONSTRAINT `fk_fp_reviews_product` FOREIGN KEY (`product_id`) REFERENCES `fp_products` (`product_id`),
  CONSTRAINT `fk_fp_reviews_order_item` FOREIGN KEY (`order_item_id`) REFERENCES `fp_order_items` (`order_item_id`),
  CONSTRAINT `chk_fp_reviews_rating` CHECK (`rating` BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `fp_stock_movements` (
  `movement_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, `product_id` BIGINT UNSIGNED NOT NULL,
  `admin_user_id` BIGINT UNSIGNED DEFAULT NULL,
  `movement_type` ENUM('stock_added','sale','order_cancelled','return','adjustment') NOT NULL,
  `quantity_change` INT NOT NULL, `reference_note` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`movement_id`), KEY `idx_fp_stock_movements_product` (`product_id`),
  KEY `idx_fp_stock_movements_admin` (`admin_user_id`),
  CONSTRAINT `fk_fp_stock_movements_product` FOREIGN KEY (`product_id`) REFERENCES `fp_products` (`product_id`),
  CONSTRAINT `fk_fp_stock_movements_admin` FOREIGN KEY (`admin_user_id`) REFERENCES `fp_users` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS fp_login_attempts (
    attempt_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email_hash CHAR(64) NOT NULL,
    ip_address VARCHAR(45) NOT NULL,
    attempted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_login_email_ip (
        email_hash,
        ip_address,
        attempted_at
    )
) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `fp_remember_tokens` (
  `token_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `token_hash` CHAR(64) NOT NULL,
  `expires_at` DATETIME NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`token_id`),
  UNIQUE KEY `uq_fp_remember_tokens_hash` (`token_hash`),
  KEY `idx_fp_remember_tokens_user` (`user_id`),
  CONSTRAINT `fk_fp_remember_tokens_user` FOREIGN KEY (`user_id`)
    REFERENCES `fp_users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `fp_password_resets` (
  `reset_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `token_hash` CHAR(64) NOT NULL,
  `expires_at` DATETIME NOT NULL,
  `used_at` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`reset_id`),
  UNIQUE KEY `uq_fp_password_resets_hash` (`token_hash`),
  KEY `idx_fp_password_resets_user` (`user_id`),
  CONSTRAINT `fk_fp_password_resets_user` FOREIGN KEY (`user_id`)
    REFERENCES `fp_users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;