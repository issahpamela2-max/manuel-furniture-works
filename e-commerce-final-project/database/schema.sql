-- AI use: approach discussed with AI; implemented and modified by me.
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE `hm_customer` (
  `customer_id` int(11) NOT NULL AUTO_INCREMENT,
  `customer_name` varchar(100) NOT NULL,
  `customer_email` varchar(100) NOT NULL,
  `customer_pass` varchar(150) NOT NULL,
  `customer_country` varchar(30) NOT NULL,
  `customer_city` varchar(30) NOT NULL,
  `customer_contact` varchar(15) NOT NULL,
  `customer_image` varchar(100) DEFAULT NULL,
  `user_role` int(11) NOT NULL DEFAULT 2,
  `customer_status` varchar(20) NOT NULL DEFAULT 'active',
  `closed_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`customer_id`),
  UNIQUE KEY `unique_customer_email` (`customer_email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE `hm_login_attempts` (
  `attempt_id` int(11) NOT NULL AUTO_INCREMENT,
  `email` varchar(100) NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `attempted_at` datetime NOT NULL,
  PRIMARY KEY (`attempt_id`),
  KEY `hm_idx_login_email_time` (`email`,`attempted_at`),
  KEY `hm_idx_login_ip_time` (`ip_address`,`attempted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE `hm_password_resets` (
  `reset_id` int(11) NOT NULL AUTO_INCREMENT,
  `customer_id` int(11) NOT NULL,
  `token_hash` char(64) NOT NULL,
  `expires_at` datetime NOT NULL,
  `used_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`reset_id`),
  UNIQUE KEY `hm_uniq_reset_token` (`token_hash`),
  KEY `hm_idx_reset_customer` (`customer_id`),
  CONSTRAINT `hm_fk_reset_customer` FOREIGN KEY (`customer_id`) REFERENCES `hm_customer` (`customer_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE `hm_categories` (
  `cat_id` int(11) NOT NULL AUTO_INCREMENT,
  `cat_name` varchar(100) NOT NULL,
  `parent_category_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`cat_id`),
  KEY `fk_category_parent` (`parent_category_id`),
  CONSTRAINT `fk_category_parent` FOREIGN KEY (`parent_category_id`) REFERENCES `hm_categories` (`cat_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE `hm_products` (
  `product_id` int(11) NOT NULL AUTO_INCREMENT,
  `product_cat` int(11) NOT NULL,
  `product_title` varchar(200) NOT NULL,
  `product_price` double NOT NULL,
  `product_desc` varchar(500) DEFAULT NULL,
  `product_image` varchar(100) DEFAULT NULL,
  `product_keywords` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `product_stock` int(11) NOT NULL DEFAULT 20,
  PRIMARY KEY (`product_id`),
  KEY `idx_product_cat` (`product_cat`),
  CONSTRAINT `fk_product_category` FOREIGN KEY (`product_cat`) REFERENCES `hm_categories` (`cat_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE `hm_product_sizes` (
  `size_id` int(11) NOT NULL AUTO_INCREMENT,
  `size_name` varchar(50) NOT NULL,
  PRIMARY KEY (`size_id`),
  UNIQUE KEY `unique_size_name` (`size_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE `hm_product_size_options` (
  `product_id` int(11) NOT NULL,
  `size_id` int(11) NOT NULL,
  `price` double DEFAULT NULL,
  `stock_qty` int(11) NOT NULL DEFAULT 20,
  PRIMARY KEY (`product_id`,`size_id`),
  KEY `fk_product_size_size` (`size_id`),
  CONSTRAINT `fk_product_size_product` FOREIGN KEY (`product_id`) REFERENCES `hm_products` (`product_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_product_size_size` FOREIGN KEY (`size_id`) REFERENCES `hm_product_sizes` (`size_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE `hm_cart` (
  `c_id` int(11) NOT NULL,
  `p_id` int(11) NOT NULL,
  `size_id` int(11) NOT NULL DEFAULT 0,
  `qty` int(11) NOT NULL DEFAULT 1,
  PRIMARY KEY (`c_id`,`p_id`,`size_id`),
  KEY `idx_cart_product` (`p_id`),
  CONSTRAINT `fk_cart_customer` FOREIGN KEY (`c_id`) REFERENCES `hm_customer` (`customer_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_cart_product` FOREIGN KEY (`p_id`) REFERENCES `hm_products` (`product_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE `hm_delivery_areas` (
  `area_id` int(11) NOT NULL AUTO_INCREMENT,
  `region` varchar(60) NOT NULL DEFAULT '',
  `area_name` varchar(80) NOT NULL,
  `delivery_fee` decimal(8,2) NOT NULL DEFAULT 20.00,
  `delivery_days` varchar(40) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`area_id`),
  UNIQUE KEY `hm_uniq_area_name` (`area_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE `hm_orders` (
  `order_id` int(11) NOT NULL AUTO_INCREMENT,
  `customer_id` int(11) NOT NULL,
  `invoice_no` int(11) NOT NULL,
  `order_date` date NOT NULL,
  `order_status` varchar(100) NOT NULL DEFAULT 'pending',
  `fulfilment` enum('delivery','pickup') NOT NULL DEFAULT 'delivery',
  `delivery_name` varchar(100) NOT NULL DEFAULT '',
  `delivery_phone` varchar(20) NOT NULL DEFAULT '',
  `delivery_city` varchar(100) NOT NULL DEFAULT '',
  `delivery_address` varchar(255) NOT NULL DEFAULT '',
  `delivery_notes` varchar(255) DEFAULT NULL,
  `subtotal` double NOT NULL DEFAULT 0,
  `delivery_fee` double NOT NULL DEFAULT 0,
  `total_amount` double NOT NULL DEFAULT 0,
  `payment_reference` varchar(100) DEFAULT NULL,
  `payment_status` varchar(20) NOT NULL DEFAULT 'pending',
  `delivery_area_id` int(11) DEFAULT NULL,
  `paid_at` datetime DEFAULT NULL,
  `status_updated_at` datetime DEFAULT NULL,
  `stock_deducted` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`order_id`),
  KEY `idx_orders_customer` (`customer_id`),
  CONSTRAINT `fk_orders_customer` FOREIGN KEY (`customer_id`) REFERENCES `hm_customer` (`customer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE `hm_orderdetails` (
  `order_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `size_id` int(11) NOT NULL DEFAULT 0,
  `qty` int(11) NOT NULL,
  `unit_price` double DEFAULT NULL,
  PRIMARY KEY (`order_id`,`product_id`,`size_id`),
  KEY `idx_orderdetails_product` (`product_id`),
  CONSTRAINT `fk_orderdetails_order` FOREIGN KEY (`order_id`) REFERENCES `hm_orders` (`order_id`),
  CONSTRAINT `fk_orderdetails_product` FOREIGN KEY (`product_id`) REFERENCES `hm_products` (`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE `hm_payment` (
  `pay_id` int(11) NOT NULL AUTO_INCREMENT,
  `amt` double NOT NULL,
  `customer_id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `currency` varchar(3) NOT NULL,
  `reference` varchar(100) DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `channel` varchar(50) DEFAULT NULL,
  `paid_at` datetime DEFAULT NULL,
  `payment_date` date NOT NULL,
  PRIMARY KEY (`pay_id`),
  UNIQUE KEY `unique_payment_reference` (`reference`),
  KEY `idx_payment_customer` (`customer_id`),
  KEY `idx_payment_order` (`order_id`),
  CONSTRAINT `fk_payment_customer` FOREIGN KEY (`customer_id`) REFERENCES `hm_customer` (`customer_id`),
  CONSTRAINT `fk_payment_order` FOREIGN KEY (`order_id`) REFERENCES `hm_orders` (`order_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `hm_custom_requests` (
  `request_id` int(11) NOT NULL AUTO_INCREMENT,
  `customer_id` int(11) NOT NULL,
  `product_id` int(11) DEFAULT NULL,
  `furniture_type` varchar(60) NOT NULL,
  `room` varchar(60) DEFAULT NULL,
  `description` text NOT NULL,
  `width_cm` decimal(6,1) DEFAULT NULL,
  `depth_cm` decimal(6,1) DEFAULT NULL,
  `height_cm` decimal(6,1) DEFAULT NULL,
  `material` varchar(120) DEFAULT NULL,
  `finish` varchar(120) DEFAULT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `budget` varchar(40) DEFAULT NULL,
  `needed_by` date DEFAULT NULL,
  `contact_phone` varchar(20) NOT NULL DEFAULT '',
  `fulfilment` enum('delivery','pickup') NOT NULL DEFAULT 'pickup',
  `delivery_area_id` int(11) DEFAULT NULL,
  `delivery_address` varchar(255) DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'submitted',
  `quote_price` decimal(10,2) DEFAULT NULL,
  `quote_delivery_fee` decimal(10,2) DEFAULT NULL,
  `quote_total` decimal(10,2) DEFAULT NULL,
  `quote_lead_time` varchar(60) DEFAULT NULL,
  `quote_notes` text DEFAULT NULL,
  `quoted_at` datetime DEFAULT NULL,
  `deposit_method` enum('online','in_person') DEFAULT NULL,
  `admin_note` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`request_id`),
  KEY `idx_custom_customer` (`customer_id`),
  KEY `idx_custom_status` (`status`),
  CONSTRAINT `fk_custom_customer` FOREIGN KEY (`customer_id`) REFERENCES `hm_customer` (`customer_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `hm_custom_request_images` (
  `image_id` int(11) NOT NULL AUTO_INCREMENT,
  `request_id` int(11) NOT NULL,
  `file_name` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`image_id`),
  KEY `idx_custom_image_request` (`request_id`),
  CONSTRAINT `fk_custom_image_request` FOREIGN KEY (`request_id`) REFERENCES `hm_custom_requests` (`request_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `hm_custom_payments` (
  `payment_id` int(11) NOT NULL AUTO_INCREMENT,
  `request_id` int(11) NOT NULL,
  `stage` enum('deposit','balance') NOT NULL,
  `method` enum('online','in_person') NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `status` enum('pending','paid','failed') NOT NULL DEFAULT 'pending',
  `reference` varchar(100) DEFAULT NULL,
  `channel` varchar(30) DEFAULT NULL,
  `recorded_by` int(11) DEFAULT NULL,
  `paid_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`payment_id`),
  UNIQUE KEY `uniq_custom_payment_reference` (`reference`),
  KEY `idx_custom_payment_request` (`request_id`),
  CONSTRAINT `fk_custom_payment_request` FOREIGN KEY (`request_id`) REFERENCES `hm_custom_requests` (`request_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

SET FOREIGN_KEY_CHECKS = 1;
