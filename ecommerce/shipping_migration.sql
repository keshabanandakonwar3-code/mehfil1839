-- Brew & Brine shipping module migration
-- Import this file into the existing assam_taste_market database.

-- Add the customer profile address columns used by checkout when they are missing.
SET @profile_cols = 'address,country,state,city,pincode';
SET @has_user_address = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='users' AND COLUMN_NAME='address');
SET @sql_user_address = IF(@has_user_address=0, 'ALTER TABLE users ADD COLUMN address TEXT NULL AFTER phone', 'SELECT 1');
PREPARE stmt_user_address FROM @sql_user_address; EXECUTE stmt_user_address; DEALLOCATE PREPARE stmt_user_address;
SET @has_user_country = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='users' AND COLUMN_NAME='country');
SET @sql_user_country = IF(@has_user_country=0, 'ALTER TABLE users ADD COLUMN country VARCHAR(100) NULL AFTER address', 'SELECT 1');
PREPARE stmt_user_country FROM @sql_user_country; EXECUTE stmt_user_country; DEALLOCATE PREPARE stmt_user_country;
SET @has_user_state = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='users' AND COLUMN_NAME='state');
SET @sql_user_state = IF(@has_user_state=0, 'ALTER TABLE users ADD COLUMN state VARCHAR(100) NULL AFTER country', 'SELECT 1');
PREPARE stmt_user_state FROM @sql_user_state; EXECUTE stmt_user_state; DEALLOCATE PREPARE stmt_user_state;
SET @has_user_city = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='users' AND COLUMN_NAME='city');
SET @sql_user_city = IF(@has_user_city=0, 'ALTER TABLE users ADD COLUMN city VARCHAR(100) NULL AFTER state', 'SELECT 1');
PREPARE stmt_user_city FROM @sql_user_city; EXECUTE stmt_user_city; DEALLOCATE PREPARE stmt_user_city;
SET @has_user_pincode = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='users' AND COLUMN_NAME='pincode');
SET @sql_user_pincode = IF(@has_user_pincode=0, 'ALTER TABLE users ADD COLUMN pincode VARCHAR(12) NULL AFTER city', 'SELECT 1');
PREPARE stmt_user_pincode FROM @sql_user_pincode; EXECUTE stmt_user_pincode; DEALLOCATE PREPARE stmt_user_pincode;

-- Add checkout shipping fee to existing orders if missing.
SET @has_order_shipping_fee = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='orders' AND COLUMN_NAME='shipping_fee');
SET @sql_order_shipping_fee = IF(@has_order_shipping_fee=0, 'ALTER TABLE orders ADD COLUMN shipping_fee DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER total', 'SELECT 1');
PREPARE stmt_order_shipping_fee FROM @sql_order_shipping_fee; EXECUTE stmt_order_shipping_fee; DEALLOCATE PREPARE stmt_order_shipping_fee;

-- Add destination state/country only when missing (compatible with MySQL 5.7+).
SET @has_shipping_state = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='orders' AND COLUMN_NAME='shipping_state');
SET @sql_shipping_state = IF(@has_shipping_state=0, 'ALTER TABLE orders ADD COLUMN shipping_state VARCHAR(100) NOT NULL DEFAULT ''Assam'' AFTER pincode', 'SELECT 1');
PREPARE stmt_shipping_state FROM @sql_shipping_state; EXECUTE stmt_shipping_state; DEALLOCATE PREPARE stmt_shipping_state;
SET @has_shipping_country = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='orders' AND COLUMN_NAME='shipping_country');
SET @sql_shipping_country = IF(@has_shipping_country=0, 'ALTER TABLE orders ADD COLUMN shipping_country VARCHAR(100) NOT NULL DEFAULT ''India'' AFTER shipping_state', 'SELECT 1');
PREPARE stmt_shipping_country FROM @sql_shipping_country; EXECUTE stmt_shipping_country; DEALLOCATE PREPARE stmt_shipping_country;

CREATE TABLE IF NOT EXISTS shipping_companies (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    tracking_url VARCHAR(500) NULL,
    api_provider ENUM('manual','shiprocket') NOT NULL DEFAULT 'manual',
    status ENUM('active','inactive') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_shipping_company_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS shipments (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id BIGINT UNSIGNED NOT NULL,
    seller_id INT UNSIGNED NOT NULL,
    shipping_company_id INT UNSIGNED NULL,
    courier_name VARCHAR(150) NULL,
    tracking_number VARCHAR(150) NULL,
    shipment_reference VARCHAR(150) NULL,
    shiprocket_order_id BIGINT NULL,
    shiprocket_shipment_id BIGINT NULL,
    shipping_cost DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    status ENUM('pending','ready_to_ship','shipped','in_transit','out_for_delivery','delivered','cancelled','returned') NOT NULL DEFAULT 'pending',
    label_url VARCHAR(500) NULL,
    pickup_requested_at DATETIME NULL,
    shipped_at DATETIME NULL,
    delivered_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_order_seller_shipment (order_id,seller_id),
    KEY idx_shipment_order (order_id),
    KEY idx_shipment_seller (seller_id),
    KEY idx_shipment_tracking (tracking_number),
    CONSTRAINT fk_shipments_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    CONSTRAINT fk_shipments_seller FOREIGN KEY (seller_id) REFERENCES users(id) ON DELETE RESTRICT,
    CONSTRAINT fk_shipments_company FOREIGN KEY (shipping_company_id) REFERENCES shipping_companies(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Package measurements and carrier cost are editable by the administrator.
SET @has_package_weight = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='shipments' AND COLUMN_NAME='package_weight');
SET @sql_package_weight = IF(@has_package_weight=0, 'ALTER TABLE shipments ADD COLUMN package_weight DECIMAL(8,3) NOT NULL DEFAULT 0.500 AFTER shipping_cost', 'SELECT 1');
PREPARE stmt_package_weight FROM @sql_package_weight; EXECUTE stmt_package_weight; DEALLOCATE PREPARE stmt_package_weight;
SET @has_package_length = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='shipments' AND COLUMN_NAME='package_length');
SET @sql_package_length = IF(@has_package_length=0, 'ALTER TABLE shipments ADD COLUMN package_length DECIMAL(8,2) NOT NULL DEFAULT 20.00 AFTER package_weight', 'SELECT 1');
PREPARE stmt_package_length FROM @sql_package_length; EXECUTE stmt_package_length; DEALLOCATE PREPARE stmt_package_length;
SET @has_package_breadth = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='shipments' AND COLUMN_NAME='package_breadth');
SET @sql_package_breadth = IF(@has_package_breadth=0, 'ALTER TABLE shipments ADD COLUMN package_breadth DECIMAL(8,2) NOT NULL DEFAULT 15.00 AFTER package_length', 'SELECT 1');
PREPARE stmt_package_breadth FROM @sql_package_breadth; EXECUTE stmt_package_breadth; DEALLOCATE PREPARE stmt_package_breadth;
SET @has_package_height = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='shipments' AND COLUMN_NAME='package_height');
SET @sql_package_height = IF(@has_package_height=0, 'ALTER TABLE shipments ADD COLUMN package_height DECIMAL(8,2) NOT NULL DEFAULT 10.00 AFTER package_breadth', 'SELECT 1');
PREPARE stmt_package_height FROM @sql_package_height; EXECUTE stmt_package_height; DEALLOCATE PREPARE stmt_package_height;

CREATE TABLE IF NOT EXISTS shipment_tracking_history (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    shipment_id BIGINT UNSIGNED NOT NULL,
    status VARCHAR(50) NOT NULL,
    location VARCHAR(200) NULL,
    description TEXT NULL,
    updated_by ENUM('admin','seller','courier','system') NOT NULL DEFAULT 'system',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_shipment_history (shipment_id,created_at),
    CONSTRAINT fk_tracking_shipment FOREIGN KEY (shipment_id) REFERENCES shipments(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO shipping_companies(name,tracking_url,api_provider,status) VALUES
('Shiprocket','https://shiprocket.in/tracking/','shiprocket','active'),
('Delhivery','https://www.delhivery.com/track/package/','manual','active'),
('DTDC','https://www.dtdc.com/track/','manual','active'),
('Blue Dart','https://www.bluedart.com/tracking','manual','active'),
('India Post','https://www.indiapost.gov.in/_layouts/15/dop.portal.tracking/trackconsignment.aspx','manual','active');

-- Create seller-specific parcels for historical confirmed orders (safe to re-run).
INSERT IGNORE INTO shipments(order_id,seller_id,status,shipped_at,delivered_at)
SELECT o.id, oi.seller_id,
       CASE WHEN o.status='delivered' THEN 'delivered'
            WHEN o.status='shipped' THEN 'shipped'
            WHEN o.status='processing' THEN 'ready_to_ship'
            ELSE 'pending' END,
       CASE WHEN o.status IN ('shipped','delivered') THEN o.created_at ELSE NULL END,
       CASE WHEN o.status='delivered' THEN o.created_at ELSE NULL END
FROM orders o
JOIN order_items oi ON oi.order_id=o.id
WHERE o.status IN ('placed','processing','shipped','delivered')
GROUP BY o.id,oi.seller_id;

INSERT INTO shipment_tracking_history(shipment_id,status,description,updated_by)
SELECT sh.id,sh.status,'Shipment record initialized during shipping-module installation.','system'
FROM shipments sh
WHERE NOT EXISTS (SELECT 1 FROM shipment_tracking_history h WHERE h.shipment_id=sh.id);
