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
