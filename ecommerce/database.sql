CREATE DATABASE IF NOT EXISTS assam_taste_market CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE assam_taste_market;
CREATE TABLE users (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(120) NOT NULL,email VARCHAR(190) NOT NULL UNIQUE,phone VARCHAR(30) NULL,
 address TEXT NULL,country VARCHAR(100) NULL,state VARCHAR(100) NULL,city VARCHAR(100) NULL,pincode VARCHAR(12) NULL,
 password VARCHAR(255) NOT NULL,role ENUM('customer','seller') NOT NULL DEFAULT 'customer',
 status ENUM('active','blocked') NOT NULL DEFAULT 'active',created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE admins (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,email VARCHAR(190) NOT NULL UNIQUE,
 password VARCHAR(255) NOT NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE products (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,seller_id INT UNSIGNED NOT NULL,
 name VARCHAR(180) NOT NULL,category ENUM('tea','pickle') NOT NULL,description TEXT NULL,
 price DECIMAL(10,2) NOT NULL,weight VARCHAR(60) NOT NULL,stock INT UNSIGNED NOT NULL DEFAULT 0,
 image VARCHAR(255) NULL,status ENUM('pending','active','rejected','deleted') NOT NULL DEFAULT 'pending',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 CONSTRAINT fk_products_seller FOREIGN KEY(seller_id) REFERENCES users(id),
 INDEX idx_products_shop(status,category,created_at)
) ENGINE=InnoDB;
CREATE TABLE orders (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,customer_id INT UNSIGNED NOT NULL,
 total DECIMAL(12,2) NOT NULL,shipping_fee DECIMAL(10,2) NOT NULL DEFAULT 0.00,status ENUM('awaiting_payment','placed','processing','shipped','delivered','cancelled') NOT NULL,
 payment_method ENUM('cod','razorpay') NOT NULL,payment_status ENUM('pending','paid','failed','refunded') NOT NULL DEFAULT 'pending',
 transaction_id VARCHAR(120) NULL,shipping_name VARCHAR(120) NOT NULL,phone VARCHAR(30) NOT NULL,
 address TEXT NOT NULL,city VARCHAR(100) NOT NULL,pincode VARCHAR(12) NOT NULL,
 shipping_state VARCHAR(100) NOT NULL DEFAULT 'Assam',shipping_country VARCHAR(100) NOT NULL DEFAULT 'India',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_orders_customer FOREIGN KEY(customer_id) REFERENCES users(id),INDEX idx_orders_customer(customer_id)
) ENGINE=InnoDB;
CREATE TABLE order_items (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,order_id BIGINT UNSIGNED NOT NULL,
 product_id INT UNSIGNED NOT NULL,seller_id INT UNSIGNED NOT NULL,product_name VARCHAR(180) NOT NULL,
 unit_price DECIMAL(10,2) NOT NULL,quantity INT UNSIGNED NOT NULL,
 CONSTRAINT fk_items_order FOREIGN KEY(order_id) REFERENCES orders(id),
 CONSTRAINT fk_items_product FOREIGN KEY(product_id) REFERENCES products(id),
 CONSTRAINT fk_items_seller FOREIGN KEY(seller_id) REFERENCES users(id),INDEX idx_items_seller(seller_id)
) ENGINE=InnoDB;


-- Shipping module tables are also defined in shipping_migration.sql.


-- Shipping companies and seller-specific parcels.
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
    package_weight DECIMAL(8,3) NOT NULL DEFAULT 0.500,
    package_length DECIMAL(8,2) NOT NULL DEFAULT 20.00,
    package_breadth DECIMAL(8,2) NOT NULL DEFAULT 15.00,
    package_height DECIMAL(8,2) NOT NULL DEFAULT 10.00,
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

-- Historical-order parcel backfill is included in shipping_migration.sql for existing installations.
