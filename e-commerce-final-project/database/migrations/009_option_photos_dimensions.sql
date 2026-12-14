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
