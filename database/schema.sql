CREATE DATABASE IF NOT EXISTS train_booking_system
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE train_booking_system;

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(160) NOT NULL UNIQUE,
    mobile VARCHAR(20) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS admins (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(160) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS trains (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    train_no VARCHAR(30) NOT NULL UNIQUE,
    name VARCHAR(150) NOT NULL,
    source_station VARCHAR(120) NOT NULL,
    destination_station VARCHAR(120) NOT NULL,
    departure_time TIME NOT NULL,
    arrival_time TIME NOT NULL,
    fare DECIMAL(10,2) NOT NULL,
    total_seats INT UNSIGNED NOT NULL,
    seat_layout VARCHAR(50) NOT NULL DEFAULT '2x2',
    status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_train_route (source_station, destination_station),
    INDEX idx_train_status (status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS bookings (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    pnr VARCHAR(20) NOT NULL UNIQUE,
    user_id INT UNSIGNED NOT NULL,
    train_id INT UNSIGNED NOT NULL,
    journey_date DATE NOT NULL,
    passenger_count INT UNSIGNED NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    status ENUM('confirmed', 'cancelled') NOT NULL DEFAULT 'confirmed',
    booked_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    cancelled_at DATETIME NULL,
    cancelled_by_type ENUM('user', 'admin', 'system') NULL,
    cancelled_by_id INT UNSIGNED NULL,
    cancellation_reason VARCHAR(255) NULL,
    CONSTRAINT fk_bookings_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_bookings_train FOREIGN KEY (train_id) REFERENCES trains(id) ON DELETE RESTRICT,
    INDEX idx_booking_date_status (journey_date, status),
    INDEX idx_booking_user (user_id),
    INDEX idx_booking_train_date (train_id, journey_date)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS booking_passengers (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    booking_id INT UNSIGNED NOT NULL,
    passenger_name VARCHAR(120) NOT NULL,
    age INT UNSIGNED NOT NULL,
    gender ENUM('Male', 'Female', 'Other') NOT NULL,
    seat_number INT UNSIGNED NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_passengers_booking FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
    INDEX idx_passenger_booking (booking_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS booking_seats (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    booking_id INT UNSIGNED NOT NULL,
    train_id INT UNSIGNED NOT NULL,
    journey_date DATE NOT NULL,
    seat_number INT UNSIGNED NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_seats_booking FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
    CONSTRAINT fk_seats_train FOREIGN KEY (train_id) REFERENCES trains(id) ON DELETE RESTRICT,
    UNIQUE KEY uniq_active_seat (train_id, journey_date, seat_number),
    INDEX idx_seats_booking (booking_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS activities (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    actor_type ENUM('user', 'admin', 'system') NOT NULL DEFAULT 'system',
    actor_id INT UNSIGNED NULL,
    action VARCHAR(160) NOT NULL,
    details TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_activity_created (created_at)
) ENGINE=InnoDB;
