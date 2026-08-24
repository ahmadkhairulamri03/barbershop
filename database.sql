-- Database creation for Kallolo Barbershop Booking System

CREATE DATABASE IF NOT EXISTS kallolo_barbershop;
USE kallolo_barbershop;

CREATE TABLE IF NOT EXISTS bookings (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    booking_code VARCHAR(20) NOT NULL UNIQUE,
    customer_name VARCHAR(100) NOT NULL,
    whatsapp VARCHAR(20) NOT NULL,
    service_name VARCHAR(100) NOT NULL,
    price DECIMAL(12,2) NOT NULL,
    duration_minutes INT NOT NULL,
    booking_date DATE NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    capster_name VARCHAR(100) NOT NULL,
    payment_method ENUM('cash','transfer') NOT NULL,
    payment_status ENUM('pending','verified','rejected') NOT NULL DEFAULT 'pending',
    booking_status ENUM('pending','confirmed','completed','cancelled') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    -- Indexes for efficient scheduling queries
    INDEX idx_booking_date (booking_date),
    INDEX idx_capster_name (capster_name),
    INDEX idx_start_time (start_time),
    INDEX idx_end_time (end_time),
    INDEX idx_date_capster (booking_date, capster_name)
);

-- Dummy Data for Testing
INSERT INTO bookings (
    booking_code, customer_name, whatsapp, service_name, price, duration_minutes, 
    booking_date, start_time, end_time, capster_name, payment_method, payment_status, booking_status
) VALUES 
('KLL-TEST01', 'Customer Test', '0800000000', 'Haircut Classic', 35000, 45, '2026-08-26', '10:00:00', '10:45:00', 'Budi', 'cash', 'pending', 'pending'),
('KLL-TEST02', 'Budi Santoso', '0812345678', 'Royal Shaving', 50000, 30, '2026-08-26', '11:00:00', '11:30:00', 'Rian', 'transfer', 'verified', 'confirmed');
