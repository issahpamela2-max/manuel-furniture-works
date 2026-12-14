-- AI use: approach discussed with AI; implemented and modified by me.
SET NAMES utf8mb4;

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
