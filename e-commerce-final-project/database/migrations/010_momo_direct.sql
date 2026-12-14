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
