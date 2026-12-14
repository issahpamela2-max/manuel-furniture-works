-- AI use: approach discussed with AI; implemented and modified by me.
SET NAMES utf8mb4;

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

SET NAMES utf8mb4;

DELIMITER $$

DROP PROCEDURE IF EXISTS hm_add_column $$
CREATE PROCEDURE hm_add_column(IN tbl VARCHAR(64), IN col VARCHAR(64), IN definition TEXT)
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM information_schema.columns
        WHERE table_schema = DATABASE() AND table_name = tbl AND column_name = col
    ) THEN
        SET @sql = CONCAT('ALTER TABLE `', tbl, '` ADD COLUMN `', col, '` ', definition);
        PREPARE stmt FROM @sql;
        EXECUTE stmt;
        DEALLOCATE PREPARE stmt;
    END IF;
END $$

DELIMITER ;

CALL hm_add_column('hm_product_sizes', 'option_type', "ENUM('size','colour','material','finish') NOT NULL DEFAULT 'size' AFTER `size_id`");
CALL hm_add_column('hm_product_sizes', 'swatch_hex', "CHAR(7) NULL DEFAULT NULL");
CALL hm_add_column('hm_product_sizes', 'sort_order', "INT NOT NULL DEFAULT 0");

SET @has_old_key = (SELECT COUNT(*) FROM information_schema.statistics
    WHERE table_schema = DATABASE() AND table_name = 'hm_product_sizes' AND index_name = 'unique_size_name');
SET @sql = IF(@has_old_key > 0, 'ALTER TABLE hm_product_sizes DROP INDEX unique_size_name', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @has_new_key = (SELECT COUNT(*) FROM information_schema.statistics
    WHERE table_schema = DATABASE() AND table_name = 'hm_product_sizes' AND index_name = 'unique_option');
SET @sql = IF(@has_new_key = 0, 'ALTER TABLE hm_product_sizes ADD UNIQUE KEY unique_option (option_type, size_name)', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

ALTER TABLE hm_products MODIFY product_desc TEXT NOT NULL;
ALTER TABLE hm_products MODIFY product_keywords VARCHAR(255) NOT NULL;

CALL hm_add_column('hm_products', 'origin', "ENUM('manufactured','sourced') NOT NULL DEFAULT 'manufactured'");
CALL hm_add_column('hm_products', 'supplier_name', "VARCHAR(120) NULL DEFAULT NULL");
CALL hm_add_column('hm_products', 'material', "VARCHAR(120) NULL DEFAULT NULL");
CALL hm_add_column('hm_products', 'finish', "VARCHAR(120) NULL DEFAULT NULL");
CALL hm_add_column('hm_products', 'width_cm', "DECIMAL(6,1) NULL DEFAULT NULL");
CALL hm_add_column('hm_products', 'depth_cm', "DECIMAL(6,1) NULL DEFAULT NULL");
CALL hm_add_column('hm_products', 'height_cm', "DECIMAL(6,1) NULL DEFAULT NULL");
CALL hm_add_column('hm_products', 'availability', "ENUM('in_stock','made_to_order','in_store_only') NOT NULL DEFAULT 'in_stock'");
CALL hm_add_column('hm_products', 'lead_time', "VARCHAR(60) NULL DEFAULT NULL");
CALL hm_add_column('hm_products', 'is_customisable', "TINYINT(1) NOT NULL DEFAULT 0");
CALL hm_add_column('hm_products', 'is_featured', "TINYINT(1) NOT NULL DEFAULT 0");

CREATE TABLE IF NOT EXISTS hm_product_images (
    image_id INT NOT NULL AUTO_INCREMENT,
    product_id INT NOT NULL,
    image_file VARCHAR(150) NOT NULL,
    sort_order INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (image_id),
    KEY idx_product_images_product (product_id, sort_order),
    CONSTRAINT fk_product_images_product FOREIGN KEY (product_id)
        REFERENCES hm_products (product_id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CALL hm_add_column('hm_categories', 'sort_order', "INT NOT NULL DEFAULT 0");

INSERT INTO hm_categories (cat_name, parent_category_id, sort_order)
SELECT 'Furniture', NULL, 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM hm_categories WHERE cat_name = 'Furniture');

INSERT INTO hm_categories (cat_name, parent_category_id, sort_order)
SELECT 'Home Décor', NULL, 2 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM hm_categories WHERE cat_name = 'Home Décor');

SET @furniture = (SELECT cat_id FROM hm_categories WHERE cat_name = 'Furniture' LIMIT 1);
SET @decor = (SELECT cat_id FROM hm_categories WHERE cat_name = 'Home Décor' LIMIT 1);

INSERT INTO hm_categories (cat_name, parent_category_id, sort_order)
SELECT t.name, @furniture, t.pos
FROM (
    SELECT 'Living Room' AS name, 1 AS pos UNION ALL
    SELECT 'Bedroom', 2 UNION ALL
    SELECT 'Kitchen & Cabinets', 3 UNION ALL
    SELECT 'Dining', 4 UNION ALL
    SELECT 'Office', 5 UNION ALL
    SELECT 'Other Furniture', 6
) t
WHERE NOT EXISTS (SELECT 1 FROM hm_categories c WHERE c.cat_name = t.name);

INSERT INTO hm_categories (cat_name, parent_category_id, sort_order)
SELECT t.name, @decor, t.pos
FROM (
    SELECT 'Rugs & Carpets' AS name, 1 AS pos UNION ALL
    SELECT 'Curtains & Blinds', 2 UNION ALL
    SELECT 'Mirrors & Wall Art', 3 UNION ALL
    SELECT 'Decorative Lighting', 4 UNION ALL
    SELECT 'Cushions, Vases & Ornaments', 5 UNION ALL
    SELECT 'Other Accessories', 6
) t
WHERE NOT EXISTS (SELECT 1 FROM hm_categories c WHERE c.cat_name = t.name);

INSERT IGNORE INTO hm_product_sizes (option_type, size_name, swatch_hex, sort_order) VALUES
('size', 'Single', NULL, 1),
('size', 'Double', NULL, 2),
('size', 'Queen', NULL, 3),
('size', 'King', NULL, 4),
('size', '2-seater', NULL, 10),
('size', '3-seater', NULL, 11),
('size', '4-seater', NULL, 12),
('size', 'Seats 4', NULL, 20),
('size', 'Seats 6', NULL, 21),
('size', 'Seats 8', NULL, 22),
('colour', 'Natural Oak', '#C89A6B', 1),
('colour', 'Walnut', '#5C3E28', 2),
('colour', 'Mahogany', '#7A3B2E', 3),
('colour', 'Ebony', '#2B211C', 4),
('colour', 'Ivory', '#EFE7DA', 5),
('colour', 'Charcoal', '#4A4A4A', 6),
('colour', 'Emerald', '#1F4D45', 7),
('colour', 'Tan', '#B57A4A', 8),
('material', 'Solid Wawa', NULL, 1),
('material', 'Solid Odum', NULL, 2),
('material', 'Solid Mahogany', NULL, 3),
('material', 'Fabric', NULL, 10),
('material', 'Leather', NULL, 11),
('material', 'Velvet', NULL, 12),
('finish', 'Matte', NULL, 1),
('finish', 'Satin', NULL, 2),
('finish', 'Gloss', NULL, 3);

DROP PROCEDURE IF EXISTS hm_add_column;

SET NAMES utf8mb4;

DROP TEMPORARY TABLE IF EXISTS tmp_sample_products;
CREATE TEMPORARY TABLE tmp_sample_products (
    title VARCHAR(200), category VARCHAR(100), price DOUBLE, image VARCHAR(100),
    keywords VARCHAR(255), description TEXT, origin VARCHAR(20), supplier VARCHAR(120),
    material VARCHAR(120), finish VARCHAR(120), w DECIMAL(6,1), d DECIMAL(6,1), h DECIMAL(6,1),
    availability VARCHAR(20), lead_time VARCHAR(60), customisable TINYINT, featured TINYINT, stock INT
) DEFAULT CHARSET=utf8mb4;

INSERT INTO tmp_sample_products VALUES
('Adwoa Leather Sofa', 'Living Room', 14500, 'sample-prod-leather-sofa.jpg', 'sofa, couch, leather, living room, seating',
 'A generous sofa in soft tan leather on a solid wawa frame, built and upholstered in our Obuasi workshop. Deep seats, firm back cushions and tapered hardwood legs.',
 'manufactured', NULL, 'Leather on a solid wawa frame', 'Tan leather, oiled legs', 220, 95, 85, 'in_stock', NULL, 1, 1, 0),
('Kumasi Velvet Sofa', 'Living Room', 12800, 'sample-prod-velvet-sofa.jpg', 'sofa, velvet, living room, modern',
 'A slim, modern sofa covered in rich velvet. Made to order in the colour of your choice, with walnut-stained legs.',
 'manufactured', NULL, 'Velvet, solid wood frame', 'Walnut-stained legs', 200, 90, 82, 'made_to_order', '3–4 weeks', 1, 1, 0),
('Ivory Accent Chair', 'Living Room', 4200, 'sample-prod-tufted-chair.jpg', 'chair, armchair, accent chair, tufted',
 'A button-tufted accent chair that brings softness to a bedroom or living room corner.',
 'manufactured', NULL, 'Linen-look fabric, hardwood frame', 'White lacquered legs', 68, 70, 86, 'in_stock', NULL, 0, 0, 0),
('Odum Side Table', 'Living Room', 1350, 'sample-prod-side-table.jpg', 'side table, end table, bedside, odum',
 'A compact side table in solid odum with an open shelf for books and magazines.',
 'manufactured', NULL, 'Solid odum', 'Hand-oiled', 45, 35, 55, 'in_stock', NULL, 1, 0, 0),
('Asante Dining Set', 'Dining', 18900, 'sample-dining-table.jpg', 'dining table, dining set, chairs, family table',
 'A solid wood dining table with matching chairs, sized for everyday family meals and Sunday gatherings.',
 'manufactured', NULL, 'Solid mahogany', 'Satin varnish', 180, 90, 76, 'in_stock', NULL, 1, 1, 0),
('Sapele Bed Frame', 'Bedroom', 9800, 'sample-bedroom-white.jpg', 'bed, bed frame, headboard, bedroom',
 'A sturdy bed frame with an upholstered headboard and solid slats. Made to order in your mattress size.',
 'manufactured', NULL, 'Solid sapele, fabric headboard', 'Dark walnut', 160, 210, 120, 'made_to_order', '2–3 weeks', 1, 1, 0),
('Two-Door Wardrobe', 'Bedroom', 7600, 'sample-wardrobe-wood.jpg', 'wardrobe, closet, bedroom storage',
 'A classic two-door wardrobe with a hanging rail, a shelf and a deep drawer. Can be built to fit your room.',
 'manufactured', NULL, 'Solid wawa with veneer doors', 'Warm walnut', 110, 60, 200, 'in_stock', NULL, 1, 0, 0),
('Fitted Kitchen Cabinets', 'Kitchen & Cabinets', 35000, 'sample-kitchen-wood.jpg', 'kitchen, cabinets, fitted kitchen, cupboards',
 'Wall and base cabinets designed and built for your kitchen. The price shown is a starting price for a small kitchen; we confirm the final price after measuring.',
 'manufactured', NULL, 'Moisture-resistant board with solid wood fronts', 'Your choice', NULL, NULL, NULL, 'made_to_order', '6–8 weeks', 1, 0, 0),
('Floating Office Desk', 'Office', 2900, 'sample-office-desk.jpg', 'desk, office, study, home office',
 'A wall-mounted desk that saves floor space, with a matching shelf above.',
 'manufactured', NULL, 'Solid odum', 'Natural oil', 120, 50, 3, 'in_stock', NULL, 1, 0, 6),
('Tall Open Cabinet', 'Other Furniture', 5200, 'sample-storage-wood.jpg', 'cabinet, shelving, storage, bathroom',
 'A tall open cabinet with eight compartments for towels, books or display pieces.',
 'manufactured', NULL, 'Oak-look veneer on solid frame', 'Light oak', 60, 35, 200, 'in_stock', NULL, 0, 0, 8),
('Medallion Woven Rug', 'Rugs & Carpets', 2400, 'sample-decor-rug.jpg', 'rug, carpet, woven, living room',
 'A soft woven rug with a traditional medallion pattern and fringed ends.',
 'sourced', 'Sample supplier A', 'Polyester blend', NULL, 240, 160, NULL, 'in_stock', NULL, 0, 0, 12),
('Round Wall Mirror', 'Mirrors & Wall Art', 680, 'sample-decor-mirror.jpg', 'mirror, round mirror, wall decor, hallway',
 'A round mirror with a slim black frame, ideal above a sideboard or in a hallway.',
 'sourced', 'Sample supplier B', 'Glass, metal frame', 'Black', 70, 3, 70, 'in_stock', NULL, 0, 0, 15),
('Brass Dome Pendant Light', 'Decorative Lighting', 420, 'sample-decor-pendants.jpg', 'light, pendant, lamp, lighting, brass',
 'A brushed brass dome pendant that gives a warm glow over a dining table or kitchen island.',
 'sourced', 'Sample supplier B', 'Metal', 'Brushed brass', 30, 30, 22, 'in_stock', NULL, 0, 0, 20),
('Speckled Ceramic Vases', 'Cushions, Vases & Ornaments', 350, 'sample-decor-vases.jpg', 'vase, ceramic, ornament, decor',
 'A set of three speckled ceramic vases in soft grey, for dried flowers or on their own.',
 'sourced', 'Sample supplier C', 'Ceramic', 'Matte glaze', NULL, NULL, 30, 'in_stock', NULL, 0, 0, 25),
('Framed Gallery Prints', 'Mirrors & Wall Art', 300, 'sample-decor-wallart.jpg', 'wall art, prints, frames, gallery wall',
 'A set of framed line-art prints for an easy gallery wall.',
 'sourced', 'Sample supplier C', 'Paper prints, wooden frames', 'Oak frames', 40, 3, 50, 'in_stock', NULL, 0, 0, 18);

INSERT INTO hm_products
    (product_cat, product_title, product_price, product_desc, product_image, product_keywords, product_stock,
     origin, supplier_name, material, finish, width_cm, depth_cm, height_cm, availability, lead_time, is_customisable, is_featured)
SELECT c.cat_id, t.title, t.price, t.description, t.image, t.keywords, t.stock,
       t.origin, t.supplier, t.material, t.finish, t.w, t.d, t.h, t.availability, t.lead_time, t.customisable, t.featured
FROM tmp_sample_products t
INNER JOIN hm_categories c ON c.cat_name = t.category
WHERE NOT EXISTS (SELECT 1 FROM hm_products p WHERE p.product_title = t.title);

DROP TEMPORARY TABLE IF EXISTS tmp_sample_options;
CREATE TEMPORARY TABLE tmp_sample_options (
    title VARCHAR(200), option_type VARCHAR(20), option_name VARCHAR(50), price DOUBLE, stock INT
) DEFAULT CHARSET=utf8mb4;

INSERT INTO tmp_sample_options VALUES
('Adwoa Leather Sofa', 'size', '2-seater', 12000, 3),
('Adwoa Leather Sofa', 'size', '3-seater', 14500, 4),
('Kumasi Velvet Sofa', 'colour', 'Emerald', 12800, 5),
('Kumasi Velvet Sofa', 'colour', 'Charcoal', 12800, 5),
('Kumasi Velvet Sofa', 'colour', 'Tan', 12800, 5),
('Ivory Accent Chair', 'colour', 'Ivory', 4200, 6),
('Ivory Accent Chair', 'colour', 'Tan', 4200, 2),
('Odum Side Table', 'colour', 'Natural Oak', 1350, 10),
('Odum Side Table', 'colour', 'Walnut', 1450, 8),
('Asante Dining Set', 'size', 'Seats 4', 14900, 3),
('Asante Dining Set', 'size', 'Seats 6', 18900, 3),
('Asante Dining Set', 'size', 'Seats 8', 22900, 1),
('Sapele Bed Frame', 'size', 'Double', 8600, 10),
('Sapele Bed Frame', 'size', 'Queen', 9800, 10),
('Sapele Bed Frame', 'size', 'King', 11200, 10),
('Two-Door Wardrobe', 'colour', 'Walnut', 7600, 4),
('Two-Door Wardrobe', 'colour', 'Mahogany', 7900, 3),
('Fitted Kitchen Cabinets', 'finish', 'Matte', 35000, 99),
('Fitted Kitchen Cabinets', 'finish', 'Satin', 35000, 99),
('Fitted Kitchen Cabinets', 'finish', 'Gloss', 38000, 99);

INSERT IGNORE INTO hm_product_size_options (product_id, size_id, price, stock_qty)
SELECT p.product_id, s.size_id, o.price, o.stock
FROM tmp_sample_options o
INNER JOIN hm_products p ON p.product_title = o.title
INNER JOIN hm_product_sizes s ON s.option_type = o.option_type AND s.size_name = o.option_name;

DROP TEMPORARY TABLE IF EXISTS tmp_sample_images;
CREATE TEMPORARY TABLE tmp_sample_images (title VARCHAR(200), image VARCHAR(150), pos INT) DEFAULT CHARSET=utf8mb4;

INSERT INTO tmp_sample_images VALUES
('Adwoa Leather Sofa', 'sample-living-warm.jpg', 1),
('Kumasi Velvet Sofa', 'sample-living-boho.jpg', 1),
('Asante Dining Set', 'sample-dining-green.jpg', 1),
('Sapele Bed Frame', 'sample-bedroom-luxe.jpg', 1),
('Fitted Kitchen Cabinets', 'sample-kitchen-island.jpg', 1),
('Floating Office Desk', 'sample-shelving-wall.jpg', 1),
('Brass Dome Pendant Light', 'sample-decor-rattan-lights.jpg', 1);

INSERT INTO hm_product_images (product_id, image_file, sort_order)
SELECT p.product_id, i.image, i.pos
FROM tmp_sample_images i
INNER JOIN hm_products p ON p.product_title = i.title
WHERE NOT EXISTS (
    SELECT 1 FROM hm_product_images x WHERE x.product_id = p.product_id AND x.image_file = i.image
);

DROP TEMPORARY TABLE IF EXISTS tmp_sample_products;
DROP TEMPORARY TABLE IF EXISTS tmp_sample_options;
DROP TEMPORARY TABLE IF EXISTS tmp_sample_images;

SET NAMES utf8mb4;

DELIMITER $$

DROP PROCEDURE IF EXISTS hm_add_column $$
CREATE PROCEDURE hm_add_column(IN tbl VARCHAR(64), IN col VARCHAR(64), IN definition TEXT)
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM information_schema.columns
        WHERE table_schema = DATABASE() AND table_name = tbl AND column_name = col
    ) THEN
        SET @sql = CONCAT('ALTER TABLE `', tbl, '` ADD COLUMN `', col, '` ', definition);
        PREPARE stmt FROM @sql;
        EXECUTE stmt;
        DEALLOCATE PREPARE stmt;
    END IF;
END $$

DELIMITER ;

ALTER TABLE hm_delivery_areas MODIFY area_name VARCHAR(80) NOT NULL;
CALL hm_add_column('hm_delivery_areas', 'region', "VARCHAR(60) NOT NULL DEFAULT '' AFTER `area_id`");
CALL hm_add_column('hm_delivery_areas', 'delivery_days', "VARCHAR(40) NULL DEFAULT NULL AFTER `delivery_fee`");

CALL hm_add_column('hm_orders', 'fulfilment', "ENUM('delivery','pickup') NOT NULL DEFAULT 'delivery' AFTER `order_status`");

DROP PROCEDURE IF EXISTS hm_add_column;

INSERT IGNORE INTO hm_delivery_areas (region, area_name, delivery_fee, delivery_days, is_active, sort_order) VALUES
    ('Obuasi',          'Obuasi town',           50.00,  '1 to 3 days',          1, 10),
    ('Obuasi',          'Obuasi outskirts',      80.00,  '1 to 3 days',          1, 20),
    ('Ashanti Region',  'Kumasi',                250.00, '2 to 5 days',          1, 30),
    ('Ashanti Region',  'Other Ashanti towns',   300.00, '3 to 6 days',          1, 40),
    ('Rest of Ghana',   'Greater Accra Region',  450.00, '5 to 10 working days', 1, 100),
    ('Rest of Ghana',   'Central Region',        400.00, '5 to 10 working days', 1, 110),
    ('Rest of Ghana',   'Western Region',        450.00, '5 to 10 working days', 1, 120),
    ('Rest of Ghana',   'Western North Region',  500.00, '5 to 10 working days', 1, 130),
    ('Rest of Ghana',   'Eastern Region',        400.00, '5 to 10 working days', 1, 140),
    ('Rest of Ghana',   'Volta Region',          500.00, '5 to 10 working days', 1, 150),
    ('Rest of Ghana',   'Oti Region',            550.00, '5 to 10 working days', 1, 160),
    ('Rest of Ghana',   'Bono Region',           400.00, '5 to 10 working days', 1, 170),
    ('Rest of Ghana',   'Bono East Region',      400.00, '5 to 10 working days', 1, 180),
    ('Rest of Ghana',   'Ahafo Region',          400.00, '5 to 10 working days', 1, 190),
    ('Rest of Ghana',   'Northern Region',       600.00, '7 to 14 working days', 1, 200),
    ('Rest of Ghana',   'Savannah Region',       650.00, '7 to 14 working days', 1, 210),
    ('Rest of Ghana',   'North East Region',     650.00, '7 to 14 working days', 1, 220),
    ('Rest of Ghana',   'Upper East Region',     700.00, '7 to 14 working days', 1, 230),
    ('Rest of Ghana',   'Upper West Region',     700.00, '7 to 14 working days', 1, 240);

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

SET NAMES utf8mb4;

DELIMITER $$

DROP PROCEDURE IF EXISTS hm_add_column $$
CREATE PROCEDURE hm_add_column(IN tbl VARCHAR(64), IN col VARCHAR(64), IN definition TEXT)
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM information_schema.columns
        WHERE table_schema = DATABASE() AND table_name = tbl AND column_name = col
    ) THEN
        SET @sql = CONCAT('ALTER TABLE `', tbl, '` ADD COLUMN `', col, '` ', definition);
        PREPARE stmt FROM @sql;
        EXECUTE stmt;
        DEALLOCATE PREPARE stmt;
    END IF;
END $$

DELIMITER ;

CREATE TABLE IF NOT EXISTS hm_wishlist (
    customer_id INT(11) NOT NULL,
    product_id INT(11) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (customer_id, product_id),
    KEY idx_wishlist_product (product_id),
    CONSTRAINT fk_wishlist_customer FOREIGN KEY (customer_id) REFERENCES hm_customer (customer_id) ON DELETE CASCADE,
    CONSTRAINT fk_wishlist_product FOREIGN KEY (product_id) REFERENCES hm_products (product_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS hm_reviews (
    review_id INT(11) NOT NULL AUTO_INCREMENT,
    product_id INT(11) NOT NULL,
    customer_id INT(11) NOT NULL,
    rating TINYINT(1) NOT NULL,
    title VARCHAR(100) NOT NULL DEFAULT '',
    body TEXT NOT NULL,
    status ENUM('pending','approved','hidden') NOT NULL DEFAULT 'pending',
    admin_reply VARCHAR(500) DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (review_id),
    UNIQUE KEY uq_review_once (product_id, customer_id),
    KEY idx_review_status (status),
    CONSTRAINT fk_review_product FOREIGN KEY (product_id) REFERENCES hm_products (product_id) ON DELETE CASCADE,
    CONSTRAINT fk_review_customer FOREIGN KEY (customer_id) REFERENCES hm_customer (customer_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS hm_promo_codes (
    promo_id INT(11) NOT NULL AUTO_INCREMENT,
    code VARCHAR(30) NOT NULL,
    description VARCHAR(120) NOT NULL DEFAULT '',
    discount_type ENUM('percent','fixed') NOT NULL DEFAULT 'percent',
    discount_value DECIMAL(10,2) NOT NULL,
    min_subtotal DECIMAL(10,2) NOT NULL DEFAULT 0,
    max_discount DECIMAL(10,2) DEFAULT NULL,
    starts_on DATE DEFAULT NULL,
    ends_on DATE DEFAULT NULL,
    usage_limit INT(11) DEFAULT NULL,
    times_used INT(11) NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (promo_id),
    UNIQUE KEY uq_promo_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CALL hm_add_column('hm_orders', 'promo_code', "VARCHAR(30) NULL DEFAULT NULL AFTER `delivery_fee`");
CALL hm_add_column('hm_orders', 'discount_amount', "DOUBLE NOT NULL DEFAULT 0 AFTER `promo_code`");

INSERT IGNORE INTO hm_promo_codes (code, description, discount_type, discount_value, min_subtotal, max_discount, is_active)
VALUES ('WELCOME10', '10% off a first order (up to GH₵500)', 'percent', 10.00, 500.00, 500.00, 1);

CREATE TABLE IF NOT EXISTS hm_subscribers (
    subscriber_id INT(11) NOT NULL AUTO_INCREMENT,
    email VARCHAR(100) NOT NULL,
    unsubscribe_token CHAR(32) NOT NULL,
    subscribed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    unsubscribed_at DATETIME DEFAULT NULL,
    PRIMARY KEY (subscriber_id),
    UNIQUE KEY uq_subscriber_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

DROP PROCEDURE IF EXISTS hm_add_column;

SET NAMES utf8mb4;

DELIMITER $$

DROP PROCEDURE IF EXISTS hm_add_column $$
CREATE PROCEDURE hm_add_column(IN tbl VARCHAR(64), IN col VARCHAR(64), IN definition TEXT)
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM information_schema.columns
        WHERE table_schema = DATABASE() AND table_name = tbl AND column_name = col
    ) THEN
        SET @sql = CONCAT('ALTER TABLE `', tbl, '` ADD COLUMN `', col, '` ', definition);
        PREPARE stmt FROM @sql;
        EXECUTE stmt;
        DEALLOCATE PREPARE stmt;
    END IF;
END $$

DELIMITER ;

CREATE TABLE IF NOT EXISTS hm_contact_messages (
    message_id INT(11) NOT NULL AUTO_INCREMENT,
    customer_id INT(11) DEFAULT NULL,
    sender_name VARCHAR(100) NOT NULL,
    sender_email VARCHAR(100) NOT NULL,
    sender_phone VARCHAR(20) DEFAULT NULL,
    subject VARCHAR(60) NOT NULL,
    message TEXT NOT NULL,
    status ENUM('new','replied','closed') NOT NULL DEFAULT 'new',
    reply TEXT DEFAULT NULL,
    replied_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (message_id),
    KEY idx_message_status (status),
    CONSTRAINT fk_message_customer FOREIGN KEY (customer_id) REFERENCES hm_customer (customer_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS hm_suppliers (
    supplier_id INT(11) NOT NULL AUTO_INCREMENT,
    supplier_name VARCHAR(120) NOT NULL,
    contact_person VARCHAR(100) DEFAULT NULL,
    phone VARCHAR(20) DEFAULT NULL,
    email VARCHAR(100) DEFAULT NULL,
    location VARCHAR(120) DEFAULT NULL,
    notes VARCHAR(500) DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (supplier_id),
    UNIQUE KEY uq_supplier_name (supplier_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CALL hm_add_column('hm_products', 'supplier_id', "INT(11) NULL DEFAULT NULL AFTER `supplier_name`");

INSERT IGNORE INTO hm_suppliers (supplier_name)
SELECT DISTINCT TRIM(supplier_name) FROM hm_products
WHERE origin = 'sourced' AND supplier_name IS NOT NULL AND TRIM(supplier_name) <> '';

UPDATE hm_products p
JOIN hm_suppliers s ON s.supplier_name = TRIM(p.supplier_name)
SET p.supplier_id = s.supplier_id
WHERE p.origin = 'sourced' AND p.supplier_id IS NULL;

CREATE TABLE IF NOT EXISTS hm_order_status_history (
    history_id INT(11) NOT NULL AUTO_INCREMENT,
    order_id INT(11) NOT NULL,
    status VARCHAR(30) NOT NULL,
    changed_at DATETIME NOT NULL,
    PRIMARY KEY (history_id),
    KEY idx_history_order (order_id),
    CONSTRAINT fk_history_order FOREIGN KEY (order_id) REFERENCES hm_orders (order_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO hm_order_status_history (order_id, status, changed_at)
SELECT o.order_id, o.order_status, COALESCE(o.status_updated_at, o.created_at)
FROM hm_orders o
WHERE NOT EXISTS (SELECT 1 FROM hm_order_status_history h WHERE h.order_id = o.order_id);

CALL hm_add_column('hm_orderdetails', 'product_title', "VARCHAR(200) NULL DEFAULT NULL AFTER `size_id`");
CALL hm_add_column('hm_orderdetails', 'option_label', "VARCHAR(100) NULL DEFAULT NULL AFTER `product_title`");

UPDATE hm_orderdetails d
JOIN hm_products p ON p.product_id = d.product_id
LEFT JOIN hm_product_sizes s ON s.size_id = d.size_id
SET d.product_title = p.product_title,
    d.option_label = s.size_name
WHERE d.product_title IS NULL;

DROP PROCEDURE IF EXISTS hm_add_column;

SET NAMES utf8mb4;

DELIMITER $$

DROP PROCEDURE IF EXISTS hm_add_column $$
CREATE PROCEDURE hm_add_column(IN tbl VARCHAR(64), IN col VARCHAR(64), IN definition TEXT)
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM information_schema.columns
        WHERE table_schema = DATABASE() AND table_name = tbl AND column_name = col
    ) THEN
        SET @sql = CONCAT('ALTER TABLE `', tbl, '` ADD COLUMN `', col, '` ', definition);
        PREPARE stmt FROM @sql;
        EXECUTE stmt;
        DEALLOCATE PREPARE stmt;
    END IF;
END $$

DELIMITER ;

CREATE TABLE IF NOT EXISTS hm_settings (
    setting_key VARCHAR(80) NOT NULL,
    setting_value MEDIUMTEXT NOT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CALL hm_add_column('hm_categories', 'cat_description', 'VARCHAR(200) DEFAULT NULL AFTER cat_name');
CALL hm_add_column('hm_categories', 'cat_image', 'VARCHAR(150) DEFAULT NULL AFTER cat_description');
CALL hm_add_column('hm_categories', 'show_on_home', 'TINYINT(1) NOT NULL DEFAULT 0 AFTER cat_image');

CALL hm_add_column('hm_custom_requests', 'quote_deposit_rate', 'DECIMAL(5,4) DEFAULT NULL AFTER quote_total');

DROP PROCEDURE IF EXISTS hm_add_column;

UPDATE hm_custom_requests SET quote_deposit_rate = 0.5000
WHERE quote_total IS NOT NULL AND quote_deposit_rate IS NULL;

UPDATE hm_categories SET cat_description = 'Furniture made in our Obuasi workshop. Many pieces can be made to your size, wood and finish.', cat_image = 'home/living-neutral.jpg'
WHERE cat_name = 'Furniture' AND parent_category_id IS NULL AND cat_image IS NULL;
UPDATE hm_categories SET cat_description = 'Rugs, lighting, mirrors and finishing touches, sourced from suppliers we trust.', cat_image = 'home/decor-vases.jpg', show_on_home = 1
WHERE cat_name = 'Home Décor' AND parent_category_id IS NULL AND cat_image IS NULL;
UPDATE hm_categories SET cat_description = 'Furniture that brings your living space together.', cat_image = 'home/living-warm.jpg', show_on_home = 1
WHERE cat_name = 'Living Room' AND cat_image IS NULL;
UPDATE hm_categories SET cat_description = 'Create a bedroom that feels comfortable and complete.', cat_image = 'home/bedroom-luxe.jpg', show_on_home = 1
WHERE cat_name = 'Bedroom' AND cat_image IS NULL;
UPDATE hm_categories SET cat_description = 'Make room for better organisation and everyday living.', cat_image = 'home/kitchen-wood.jpg', show_on_home = 1
WHERE cat_name = 'Kitchen & Cabinets' AND cat_image IS NULL;
UPDATE hm_categories SET cat_description = 'A table to gather around, made to fit your room.', cat_image = 'home/dining-table.jpg', show_on_home = 1
WHERE cat_name = 'Dining' AND cat_image IS NULL;
UPDATE hm_categories SET cat_description = 'Desks and storage for a calm place to work.', cat_image = 'home/office-green.jpg', show_on_home = 1
WHERE cat_name = 'Office' AND cat_image IS NULL;
UPDATE hm_categories SET cat_description = 'Rugs and carpets to warm up a room.', cat_image = 'home/decor-rug.jpg'
WHERE cat_name = 'Rugs & Carpets' AND cat_image IS NULL;
UPDATE hm_categories SET cat_description = 'Mirrors and wall art to finish a wall.', cat_image = 'home/decor-mirror.jpg'
WHERE cat_name = 'Mirrors & Wall Art' AND cat_image IS NULL;
UPDATE hm_categories SET cat_description = 'Pendants and lamps that set the mood.', cat_image = 'home/decor-pendants.jpg'
WHERE cat_name = 'Decorative Lighting' AND cat_image IS NULL;
UPDATE hm_categories SET cat_description = 'Cushions, vases and ornaments for the finishing touches.', cat_image = 'home/decor-vases.jpg'
WHERE cat_name = 'Cushions, Vases & Ornaments' AND cat_image IS NULL;

SET NAMES utf8mb4;

DELIMITER $$

DROP PROCEDURE IF EXISTS hm_add_column $$
CREATE PROCEDURE hm_add_column(IN tbl VARCHAR(64), IN col VARCHAR(64), IN definition TEXT)
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM information_schema.columns
        WHERE table_schema = DATABASE() AND table_name = tbl AND column_name = col
    ) THEN
        SET @sql = CONCAT('ALTER TABLE `', tbl, '` ADD COLUMN `', col, '` ', definition);
        PREPARE stmt FROM @sql;
        EXECUTE stmt;
        DEALLOCATE PREPARE stmt;
    END IF;
END $$

DROP PROCEDURE IF EXISTS hm_add_unique $$
CREATE PROCEDURE hm_add_unique(IN tbl VARCHAR(64), IN idx VARCHAR(64), IN col VARCHAR(64))
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM information_schema.statistics
        WHERE table_schema = DATABASE() AND table_name = tbl AND index_name = idx
    ) THEN
        SET @sql = CONCAT('ALTER TABLE `', tbl, '` ADD UNIQUE KEY `', idx, '` (`', col, '`)');
        PREPARE stmt FROM @sql;
        EXECUTE stmt;
        DEALLOCATE PREPARE stmt;
    END IF;
END $$

DELIMITER ;

CALL hm_add_column('hm_customer', 'customer_region', "VARCHAR(40) NOT NULL DEFAULT '' AFTER customer_country");
CALL hm_add_column('hm_customer', 'google_id', 'VARCHAR(64) DEFAULT NULL AFTER customer_pass');
CALL hm_add_unique('hm_customer', 'uniq_customer_google', 'google_id');
ALTER TABLE hm_customer MODIFY customer_city VARCHAR(80) NOT NULL DEFAULT '';
ALTER TABLE hm_customer MODIFY customer_contact VARCHAR(15) NOT NULL DEFAULT '';

DROP PROCEDURE IF EXISTS hm_add_column;
DROP PROCEDURE IF EXISTS hm_add_unique;

SET NAMES utf8mb4;

DELIMITER $$

DROP PROCEDURE IF EXISTS hm_add_column $$
CREATE PROCEDURE hm_add_column(IN tbl VARCHAR(64), IN col VARCHAR(64), IN definition TEXT)
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM information_schema.columns
        WHERE table_schema = DATABASE() AND table_name = tbl AND column_name = col
    ) THEN
        SET @sql = CONCAT('ALTER TABLE `', tbl, '` ADD COLUMN `', col, '` ', definition);
        PREPARE stmt FROM @sql;
        EXECUTE stmt;
        DEALLOCATE PREPARE stmt;
    END IF;
END $$

DELIMITER ;

CALL hm_add_column('hm_product_size_options', 'option_image', 'VARCHAR(150) NULL DEFAULT NULL');
CALL hm_add_column('hm_product_size_options', 'width_cm', 'DECIMAL(6,1) NULL DEFAULT NULL');
CALL hm_add_column('hm_product_size_options', 'depth_cm', 'DECIMAL(6,1) NULL DEFAULT NULL');
CALL hm_add_column('hm_product_size_options', 'height_cm', 'DECIMAL(6,1) NULL DEFAULT NULL');

DROP PROCEDURE IF EXISTS hm_add_column;

INSERT IGNORE INTO hm_product_sizes (option_type, size_name, swatch_hex, sort_order)
VALUES ('colour', 'Red', '#8E2A2A', 9);

INSERT IGNORE INTO hm_product_size_options (product_id, size_id, price, stock_qty)
SELECT p.product_id, s.size_id, NULL, 4
FROM hm_products p
JOIN hm_product_sizes s ON s.option_type = 'colour' AND s.size_name = 'Red'
WHERE p.product_title = 'Kumasi Velvet Sofa';

UPDATE hm_product_size_options o
JOIN hm_products p ON p.product_id = o.product_id
JOIN hm_product_sizes s ON s.size_id = o.size_id
SET o.option_image = CASE
        WHEN p.product_title = 'Kumasi Velvet Sofa' AND s.size_name = 'Emerald' THEN 'sample-prod-velvet-sofa.jpg'
        WHEN p.product_title = 'Kumasi Velvet Sofa' AND s.size_name = 'Charcoal' THEN 'sample-prod-velvet-sofa-charcoal.jpg'
        WHEN p.product_title = 'Kumasi Velvet Sofa' AND s.size_name = 'Tan' THEN 'sample-prod-velvet-sofa-tan.jpg'
        WHEN p.product_title = 'Kumasi Velvet Sofa' AND s.size_name = 'Red' THEN 'sample-prod-velvet-sofa-red.jpg'
        WHEN p.product_title = 'Ivory Accent Chair' AND s.size_name = 'Ivory' THEN 'sample-prod-tufted-chair.jpg'
        WHEN p.product_title = 'Odum Side Table' AND s.size_name = 'Natural Oak' THEN 'sample-prod-side-table.jpg'
        WHEN p.product_title = 'Odum Side Table' AND s.size_name = 'Walnut' THEN 'sample-prod-side-table-walnut.jpg'
        WHEN p.product_title = 'Two-Door Wardrobe' AND s.size_name = 'Mahogany' THEN 'sample-wardrobe-wood-mahogany.jpg'
        WHEN p.product_title = 'Two-Door Wardrobe' AND s.size_name = 'Walnut' THEN 'sample-wardrobe-wood-walnut.jpg'
        ELSE o.option_image
    END
WHERE s.option_type = 'colour' AND o.option_image IS NULL;

UPDATE hm_product_size_options o
JOIN hm_products p ON p.product_id = o.product_id
JOIN hm_product_sizes s ON s.size_id = o.size_id
SET o.width_cm = CASE
        WHEN p.product_title = 'Adwoa Leather Sofa' AND s.size_name = '2-seater' THEN 165
        WHEN p.product_title = 'Adwoa Leather Sofa' AND s.size_name = '3-seater' THEN 220
        WHEN p.product_title = 'Asante Dining Set' AND s.size_name = 'Seats 4' THEN 120
        WHEN p.product_title = 'Asante Dining Set' AND s.size_name = 'Seats 6' THEN 180
        WHEN p.product_title = 'Asante Dining Set' AND s.size_name = 'Seats 8' THEN 240
        WHEN p.product_title = 'Sapele Bed Frame' AND s.size_name = 'Double' THEN 140
        WHEN p.product_title = 'Sapele Bed Frame' AND s.size_name = 'Queen' THEN 160
        WHEN p.product_title = 'Sapele Bed Frame' AND s.size_name = 'King' THEN 185
    END,
    o.depth_cm = CASE
        WHEN p.product_title = 'Adwoa Leather Sofa' THEN 95
        WHEN p.product_title = 'Asante Dining Set' AND s.size_name = 'Seats 4' THEN 80
        WHEN p.product_title = 'Asante Dining Set' AND s.size_name = 'Seats 6' THEN 90
        WHEN p.product_title = 'Asante Dining Set' AND s.size_name = 'Seats 8' THEN 100
        WHEN p.product_title = 'Sapele Bed Frame' THEN 210
    END,
    o.height_cm = CASE
        WHEN p.product_title = 'Adwoa Leather Sofa' THEN 85
        WHEN p.product_title = 'Asante Dining Set' THEN 76
        WHEN p.product_title = 'Sapele Bed Frame' THEN 120
    END
WHERE s.option_type = 'size'
  AND o.width_cm IS NULL AND o.depth_cm IS NULL AND o.height_cm IS NULL
  AND p.product_title IN ('Adwoa Leather Sofa', 'Asante Dining Set', 'Sapele Bed Frame');

SET NAMES utf8mb4;

DELIMITER $$

DROP PROCEDURE IF EXISTS hm_add_column $$
CREATE PROCEDURE hm_add_column(IN tbl VARCHAR(64), IN col VARCHAR(64), IN definition TEXT)
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM information_schema.columns
        WHERE table_schema = DATABASE() AND table_name = tbl AND column_name = col
    ) THEN
        SET @sql = CONCAT('ALTER TABLE `', tbl, '` ADD COLUMN `', col, '` ', definition);
        PREPARE stmt FROM @sql;
        EXECUTE stmt;
        DEALLOCATE PREPARE stmt;
    END IF;
END $$

DROP PROCEDURE IF EXISTS hm_add_unique $$
CREATE PROCEDURE hm_add_unique(IN tbl VARCHAR(64), IN idx VARCHAR(64), IN col VARCHAR(64))
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM information_schema.statistics
        WHERE table_schema = DATABASE() AND table_name = tbl AND index_name = idx
    ) THEN
        SET @sql = CONCAT('ALTER TABLE `', tbl, '` ADD UNIQUE KEY `', idx, '` (`', col, '`)');
        PREPARE stmt FROM @sql;
        EXECUTE stmt;
        DEALLOCATE PREPARE stmt;
    END IF;
END $$

DELIMITER ;

CALL hm_add_column('hm_orders', 'payment_method', "VARCHAR(20) NOT NULL DEFAULT 'paystack'");
CALL hm_add_column('hm_orders', 'momo_txn_id', 'VARCHAR(40) NULL DEFAULT NULL');
CALL hm_add_column('hm_orders', 'momo_payer_phone', 'VARCHAR(20) NULL DEFAULT NULL');
CALL hm_add_column('hm_orders', 'momo_submitted_at', 'DATETIME NULL DEFAULT NULL');
CALL hm_add_unique('hm_orders', 'uniq_orders_momo_txn', 'momo_txn_id');

DROP PROCEDURE IF EXISTS hm_add_column;
DROP PROCEDURE IF EXISTS hm_add_unique;

UPDATE hm_categories
SET cat_image = 'products/sample-office-desk.jpg'
WHERE cat_image = 'home/office-green.jpg';
