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
