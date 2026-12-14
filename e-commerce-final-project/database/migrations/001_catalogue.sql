-- AI use: approach discussed with AI; implemented and modified by me.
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
