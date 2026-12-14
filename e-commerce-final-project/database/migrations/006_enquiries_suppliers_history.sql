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
