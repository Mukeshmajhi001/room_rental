-- Room Rental Management System Database
-- Run this SQL to set up the database

CREATE DATABASE IF NOT EXISTS room_rental_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE room_rental_db;

-- Admin Table
CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    phone VARCHAR(20),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Landlord/Owner Details
CREATE TABLE IF NOT EXISTS landlord (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    phone VARCHAR(20),
    email VARCHAR(100),
    address TEXT,
    bank_name VARCHAR(100),
    bank_account VARCHAR(50),
    qr_code_image VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Rooms Table
CREATE TABLE IF NOT EXISTS rooms (
    id INT AUTO_INCREMENT PRIMARY KEY,
    room_number VARCHAR(20) NOT NULL UNIQUE,
    room_type VARCHAR(50),
    floor_number INT DEFAULT 1,
    monthly_rent DECIMAL(10,2) NOT NULL,
    description TEXT,
    features TEXT,
    image VARCHAR(255),
    status ENUM('available','occupied','maintenance') DEFAULT 'available',
    max_occupants INT DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Tenants Table
CREATE TABLE IF NOT EXISTS tenants (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    email VARCHAR(100),
    address TEXT,
    profile_image VARCHAR(255),
    citizenship_id_image VARCHAR(255),
    room_id INT,
    move_in_date DATE,
    advance_payment DECIMAL(10,2) DEFAULT 0,
    status ENUM('active','inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE SET NULL
);

-- Payments Table
CREATE TABLE IF NOT EXISTS payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tenant_id INT NOT NULL,
    room_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    payment_date DATE NOT NULL,
    payment_for_month DATE NOT NULL,
    payment_method VARCHAR(50) DEFAULT 'cash',
    notes TEXT,
    receipt_number VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE
);

-- Bills Table (Electricity & Water)
CREATE TABLE IF NOT EXISTS bills (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tenant_id INT NOT NULL,
    room_id INT NOT NULL,
    bill_type ENUM('electricity','water','other') NOT NULL,
    bill_month DATE NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    units_consumed DECIMAL(10,2),
    status ENUM('pending','paid') DEFAULT 'pending',
    paid_date DATE,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE
);

-- QR Codes Table
CREATE TABLE IF NOT EXISTS qr_codes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(100),
    image VARCHAR(255) NOT NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert Default Admin (password: Mukesh_pass)
INSERT INTO admins (username, password, full_name, email) VALUES 
('Mukesh', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Mukesh Admin', 'admin@roomrental.com')
ON DUPLICATE KEY UPDATE id=id;

-- Update admin password properly
UPDATE admins SET password = '$2y$12$LQv3c1yqBWVHxkd0LHAkCOYz6TieOe8VHK6eRfblAK8YKtTiXH2eK' WHERE username = 'Mukesh';

-- Insert Sample Landlord
INSERT INTO landlord (full_name, phone, email, address, bank_name, bank_account) VALUES
('Ram Prasad Sharma', '9800000000', 'landlord@example.com', 'Kathmandu, Nepal', 'Nepal Bank', '123456789')
ON DUPLICATE KEY UPDATE id=id;

-- Sample Rooms
INSERT INTO rooms (room_number, room_type, floor_number, monthly_rent, description, features, status) VALUES
('101', '1BHK', 1, 8000.00, 'Spacious 1 BHK room on ground floor', 'Attached Bathroom,Balcony,WiFi Ready', 'available'),
('102', 'Single', 1, 5000.00, 'Single occupancy room', 'Shared Bathroom,Window View', 'available'),
('201', '2BHK', 2, 12000.00, 'Large 2 BHK apartment', 'Attached Bathroom,Kitchen,Balcony,WiFi Ready,Parking', 'available'),
('202', 'Single', 2, 5500.00, 'Single room with balcony', 'Balcony,Shared Bathroom', 'available')
ON DUPLICATE KEY UPDATE id=id;
