-- GasConnect Online Gas Booking Management System
-- MySQL 8+ / MariaDB 10.4+ (XAMPP compatible)
-- Import this whole file in phpMyAdmin or run: mysql -u root < database/schema.sql

CREATE DATABASE IF NOT EXISTS gas_booking CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE gas_booking;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS activity_logs;
DROP TABLE IF EXISTS notifications;
DROP TABLE IF EXISTS contact_messages;
DROP TABLE IF EXISTS booking_history;
DROP TABLE IF EXISTS bookings;
DROP TABLE IF EXISTS inventory;
DROP TABLE IF EXISTS settings;
DROP TABLE IF EXISTS users;

SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    phone VARCHAR(20) NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('customer', 'admin') NOT NULL DEFAULT 'customer',
    address TEXT NULL,
    city VARCHAR(100) NULL,
    state VARCHAR(100) NULL,
    pincode VARCHAR(10) NULL,
    avatar VARCHAR(255) NULL,
    status ENUM('active', 'blocked') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_users_role (role),
    INDEX idx_users_phone (phone)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE inventory (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    cylinder_type VARCHAR(80) NOT NULL UNIQUE,
    description VARCHAR(255) NOT NULL,
    price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    stock_quantity INT UNSIGNED NOT NULL DEFAULT 0,
    reorder_level INT UNSIGNED NOT NULL DEFAULT 10,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE bookings (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    booking_ref VARCHAR(30) NOT NULL UNIQUE,
    user_id INT UNSIGNED NOT NULL,
    inventory_id INT UNSIGNED NOT NULL,
    quantity INT UNSIGNED NOT NULL DEFAULT 1,
    delivery_fee DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    total_amount DECIMAL(10,2) NOT NULL,
    delivery_address TEXT NOT NULL,
    city VARCHAR(100) NOT NULL,
    state VARCHAR(100) NOT NULL,
    pincode VARCHAR(10) NOT NULL,
    preferred_date DATE NOT NULL,
    delivery_slot VARCHAR(50) NOT NULL,
    payment_method ENUM('cod', 'demo_online') NOT NULL DEFAULT 'cod',
    payment_status ENUM('pending', 'paid', 'failed', 'refunded') NOT NULL DEFAULT 'pending',
    status ENUM('pending', 'confirmed', 'packed', 'out_for_delivery', 'delivered', 'cancelled') NOT NULL DEFAULT 'pending',
    admin_note TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_bookings_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_bookings_inventory FOREIGN KEY (inventory_id) REFERENCES inventory(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    INDEX idx_bookings_user (user_id),
    INDEX idx_bookings_status (status),
    INDEX idx_bookings_date (preferred_date),
    INDEX idx_bookings_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE booking_history (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    booking_id BIGINT UNSIGNED NOT NULL,
    status VARCHAR(40) NOT NULL,
    note VARCHAR(255) NULL,
    changed_by INT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_history_booking FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_history_user FOREIGN KEY (changed_by) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX idx_history_booking (booking_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE contact_messages (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL,
    phone VARCHAR(20) NULL,
    subject VARCHAR(150) NOT NULL,
    message TEXT NOT NULL,
    status ENUM('new', 'read', 'replied') NOT NULL DEFAULT 'new',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_messages_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE notifications (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    title VARCHAR(150) NOT NULL,
    message TEXT NOT NULL,
    type VARCHAR(30) NOT NULL DEFAULT 'info',
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE,
    INDEX idx_notifications_user (user_id, is_read)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE activity_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NULL,
    action VARCHAR(80) NOT NULL,
    description VARCHAR(255) NOT NULL,
    ip_address VARCHAR(45) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_logs_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX idx_logs_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE settings (
    setting_key VARCHAR(80) PRIMARY KEY,
    setting_value TEXT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Demo accounts. Change these passwords before a real deployment.
-- Admin: admin@gasconnect.local / Admin@123
-- Customer: student@example.com / Student@123
INSERT INTO users (name, email, phone, password, role, address, city, state, pincode)
VALUES ('GasConnect Administrator', 'admin@gasconnect.local', '9000000001', '$2y$12$YQr47lIRYi4PQ7/12Zxy6OlqE5vrS4oIyD8mmw8mP0uhon3m556ZC', 'admin', 'GasConnect Head Office', 'Tirupati', 'Andhra Pradesh', '517501');

INSERT INTO users (name, email, phone, password, role, address, city, state, pincode)
VALUES ('Demo Student', 'student@example.com', '9000000002', '$2y$12$mshf.S4uohZyVM07vIi3KO/R6U6AQ37PyTyeFIfg1GPYYt9/7DWee', 'customer', '12, Demo Street, Near College', 'Tirupati', 'Andhra Pradesh', '517501');

-- Prices and stock are demonstration data, not a live LPG tariff.
INSERT INTO inventory (cylinder_type, description, price, stock_quantity, reorder_level) VALUES
('Domestic 14.2 kg', 'Standard household LPG cylinder', 903.00, 48, 12),
('Domestic 5 kg', 'Compact cylinder for small families', 365.00, 30, 8),
('Commercial 19 kg', 'Cylinder for shops and small businesses', 1845.00, 22, 6),
('Industrial 47.5 kg', 'High-capacity cylinder for commercial use', 4200.00, 10, 3);

INSERT INTO settings (setting_key, setting_value) VALUES
('site_name', 'GasConnect'),
('support_email', 'support@gasconnect.local'),
('support_phone', '+91 90000 00000'),
('delivery_fee', '0.00'),
('address', 'Tirupati, Andhra Pradesh, India'),
('announcement', 'Academic demo: online payments are simulated. No real money is collected.');

-- Optional sample bookings make the first admin dashboard useful.
-- Delete the demo rows before using the system for real customers.
INSERT IGNORE INTO bookings
(booking_ref, user_id, inventory_id, quantity, delivery_fee, total_amount, delivery_address, city, state, pincode, preferred_date, delivery_slot, payment_method, payment_status, status, admin_note, created_at)
SELECT 'GCDEMO1001', u.id, i.id, 1, 0, 903.00, '12, Demo Street, Near College', 'Tirupati', 'Andhra Pradesh', '517501', CURDATE(), '09:00 AM - 12:00 PM', 'cod', 'pending', 'pending', 'Sample booking for classroom demonstration', NOW()
FROM users u, inventory i
WHERE u.email = 'student@example.com' AND i.cylinder_type = 'Domestic 14.2 kg';

INSERT IGNORE INTO bookings
(booking_ref, user_id, inventory_id, quantity, delivery_fee, total_amount, delivery_address, city, state, pincode, preferred_date, delivery_slot, payment_method, payment_status, status, admin_note, created_at)
SELECT 'GCDEMO1002', u.id, i.id, 1, 0, 1845.00, '12, Demo Street, Near College', 'Tirupati', 'Andhra Pradesh', '517501', DATE_ADD(CURDATE(), INTERVAL 1 DAY), '02:00 PM - 06:00 PM', 'demo_online', 'paid', 'out_for_delivery', 'Sample booking for classroom demonstration', DATE_SUB(NOW(), INTERVAL 1 DAY)
FROM users u, inventory i
WHERE u.email = 'student@example.com' AND i.cylinder_type = 'Commercial 19 kg';

INSERT IGNORE INTO bookings
(booking_ref, user_id, inventory_id, quantity, delivery_fee, total_amount, delivery_address, city, state, pincode, preferred_date, delivery_slot, payment_method, payment_status, status, admin_note, created_at)
SELECT 'GCDEMO1003', u.id, i.id, 2, 0, 730.00, '12, Demo Street, Near College', 'Tirupati', 'Andhra Pradesh', '517501', DATE_SUB(CURDATE(), INTERVAL 2 DAY), '09:00 AM - 12:00 PM', 'cod', 'paid', 'delivered', 'Sample booking for classroom demonstration', DATE_SUB(NOW(), INTERVAL 3 DAY)
FROM users u, inventory i
WHERE u.email = 'student@example.com' AND i.cylinder_type = 'Domestic 5 kg';

INSERT INTO booking_history (booking_id, status, note, changed_by, created_at)
SELECT b.id, 'pending', 'Demo booking created', b.user_id, b.created_at
FROM bookings b
WHERE b.booking_ref IN ('GCDEMO1001', 'GCDEMO1002', 'GCDEMO1003')
  AND NOT EXISTS (SELECT 1 FROM booking_history h WHERE h.booking_id = b.id AND h.status = 'pending');

INSERT INTO booking_history (booking_id, status, note, changed_by, created_at)
SELECT b.id, b.status, 'Demo status update', (SELECT id FROM users WHERE email = 'admin@gasconnect.local' LIMIT 1), b.updated_at
FROM bookings b
WHERE b.booking_ref IN ('GCDEMO1002', 'GCDEMO1003')
  AND NOT EXISTS (SELECT 1 FROM booking_history h WHERE h.booking_id = b.id AND h.status = b.status);

INSERT INTO notifications (user_id, title, message, type)
SELECT id, 'Welcome to GasConnect', 'Your demo account is ready. Explore booking, tracking, invoices, and profile settings.', 'info'
FROM users WHERE email = 'student@example.com'
  AND NOT EXISTS (SELECT 1 FROM notifications n WHERE n.user_id = users.id AND n.title = 'Welcome to GasConnect');
