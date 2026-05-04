-- Active: 1774792586698@@127.0.0.1@3306@e_delivery_hub
-- ===========================================
-- E-Delivery Hub Database Schema
-- ===========================================

-- Create database if it doesn't exist
CREATE DATABASE IF NOT EXISTS e_delivery_hub;
USE e_delivery_hub;

-- ===========================================
-- 1. Table users (tous les utilisateurs)
-- ===========================================
CREATE TABLE IF NOT EXISTS users (
    id INT(11) PRIMARY KEY AUTO_INCREMENT,
    email VARCHAR(191) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    first_name VARCHAR(100),
    last_name VARCHAR(100),
    phone VARCHAR(20),
    role ENUM('admin', 'business', 'driver') NOT NULL,
    profile_picture VARCHAR(255),
    is_active BOOLEAN DEFAULT TRUE,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ===========================================
-- 2. Table businesses (entreprises)
-- ===========================================
CREATE TABLE IF NOT EXISTS businesses (
    id INT(11) PRIMARY KEY AUTO_INCREMENT,
    user_id INT(11) NOT NULL,
    business_name VARCHAR(255) NOT NULL,
    business_type ENUM('restaurant', 'ecommerce', 'pressing', 'couture',
                       'market', 'laundry', 'other') NOT NULL,
    address LONGTEXT,
    latitude DECIMAL(10, 8),
    longitude DECIMAL(11, 8),
    phone VARCHAR(20),
    email VARCHAR(191),
    description LONGTEXT,
    opening_hours LONGTEXT,  -- JSON: {"monday": "09:00-18:00", ...}
    delivery_zones LONGTEXT, -- JSON: {"radius": 10, "polygons": []}
    logo VARCHAR(255),
    settings LONGTEXT,       -- JSON: configuration spécifique au type
    is_approved BOOLEAN DEFAULT FALSE,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ===========================================
-- 3. Table drivers (livreurs)
-- ===========================================
CREATE TABLE IF NOT EXISTS drivers (
    id INT(11) PRIMARY KEY AUTO_INCREMENT,
    user_id INT(11) NOT NULL,
    vehicle_type ENUM('bike', 'motorcycle', 'car', 'scooter') NOT NULL,
    vehicle_plate VARCHAR(50),
    license_number VARCHAR(100),
    current_latitude DECIMAL(10, 8),
    current_longitude DECIMAL(11, 8),
    status ENUM('available', 'busy', 'offline') DEFAULT 'offline',
    total_deliveries INT DEFAULT 0,
    rating DECIMAL(2,1) DEFAULT 5.0,
    is_verified BOOLEAN DEFAULT FALSE,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ===========================================
-- 4. Table orders (commandes)
-- ===========================================
CREATE TABLE IF NOT EXISTS orders (
    id INT(11) PRIMARY KEY AUTO_INCREMENT,
    order_number VARCHAR(50) UNIQUE NOT NULL,
    business_id INT(11) NOT NULL,
    driver_id INT(11) NULL,

    -- Client
    customer_name VARCHAR(255) NOT NULL,
    customer_phone VARCHAR(20) NOT NULL,
    customer_address LONGTEXT NOT NULL,
    customer_latitude DECIMAL(10, 8),
    customer_longitude DECIMAL(11, 8),
    customer_instructions LONGTEXT,

    -- Détails commande
    items LONGTEXT NOT NULL,           -- JSON: liste des articles
    subtotal DECIMAL(10,2) NOT NULL,
    delivery_fee DECIMAL(10,2) NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL,

    -- Type de livraison
    delivery_type ENUM('standard', 'express', 'scheduled') DEFAULT 'standard',
    scheduled_time DATETIME NULL,

    -- Statut (cycle de vie)
    status ENUM('pending', 'confirmed', 'preparing', 'ready',
                'picked_up', 'in_transit', 'delivered', 'cancelled')
                DEFAULT 'pending',

    -- Dates
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    confirmed_at DATETIME NULL,
    picked_up_at DATETIME NULL,
    delivered_at DATETIME NULL,

    -- Preuve de livraison
    proof_image VARCHAR(255) NULL,
    signature VARCHAR(255) NULL,

    FOREIGN KEY (business_id) REFERENCES businesses(id),
    FOREIGN KEY (driver_id) REFERENCES drivers(id),
    INDEX idx_status (status),
    INDEX idx_business (business_id)
);

-- ===========================================
-- 5. Table order_status_history (historique)
-- ===========================================
CREATE TABLE IF NOT EXISTS order_status_history (
    id INT(11) PRIMARY KEY AUTO_INCREMENT,
    order_id INT(11) NOT NULL,
    status VARCHAR(50) NOT NULL,
    comment LONGTEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
);

-- ===========================================
-- 6. Table notifications (notifications)
-- ===========================================
CREATE TABLE IF NOT EXISTS notifications (
    id INT(11) PRIMARY KEY AUTO_INCREMENT,
    user_id INT(11) NOT NULL,
    order_id INT(11) NULL,
    title VARCHAR(255) NOT NULL,
    message LONGTEXT NOT NULL,
    is_read BOOLEAN DEFAULT FALSE,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE SET NULL
);

-- ===========================================
-- 7. Table delivery_zones (zones de livraison)
-- ===========================================
CREATE TABLE IF NOT EXISTS delivery_zones (
    id INT(11) PRIMARY KEY AUTO_INCREMENT,
    business_id INT(11) NOT NULL,
    zone_name VARCHAR(100) NOT NULL,
    coordinates LONGTEXT NOT NULL,    -- JSON: polygone ou cercle
    fee DECIMAL(10,2) NOT NULL,
    estimated_time INT NOT NULL,  -- minutes
    is_active BOOLEAN DEFAULT TRUE,
    FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE
);

-- ===========================================
-- 8. Table settings (paramètres système)
-- ===========================================
CREATE TABLE IF NOT EXISTS settings (
    id INT(11) PRIMARY KEY AUTO_INCREMENT,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value LONGTEXT,
    description LONGTEXT,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ===========================================
-- 9. Table business_favorite_drivers (favoris)
-- ===========================================
CREATE TABLE IF NOT EXISTS business_favorite_drivers (
    id INT(11) PRIMARY KEY AUTO_INCREMENT,
    business_id INT(11) NOT NULL,
    driver_id INT(11) NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_fav (business_id, driver_id),
    FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
    FOREIGN KEY (driver_id) REFERENCES drivers(id) ON DELETE CASCADE
);

-- ===========================================
-- 10. Table driver_ratings (notes par entreprise)
-- ===========================================
CREATE TABLE IF NOT EXISTS driver_ratings (
    id INT(11) PRIMARY KEY AUTO_INCREMENT,
    business_id INT(11) NOT NULL,
    driver_id INT(11) NOT NULL,
    rating TINYINT NOT NULL,
    comment LONGTEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_rating (business_id, driver_id),
    FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
    FOREIGN KEY (driver_id) REFERENCES drivers(id) ON DELETE CASCADE
);

-- Insert default settings (ignore if already exist)
INSERT IGNORE INTO settings (setting_key, setting_value, description) VALUES
('platform_name', 'E-Delivery Hub', 'Nom de la plateforme'),
('default_delivery_fee', '3.00', 'Frais de livraison par défaut'),
('express_fee', '2.00', 'Supplément livraison express'),
('commission_rate', '0.10', 'Taux de commission (10%)'),
('support_email', 'support@edeliveryhub.com', 'Email de support'),
('max_delivery_radius', '20', 'Rayon de livraison maximum en km');