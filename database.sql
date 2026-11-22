SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS `cargo_transport` 
    CHARACTER SET utf8mb4 COLLATE utf8mb4_persian_ci;
USE `cargo_transport`;

DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `username` VARCHAR(50) NOT NULL,
    `phone` VARCHAR(15) NOT NULL,
    `email` VARCHAR(100) DEFAULT NULL,
    `password` VARCHAR(255) NOT NULL,
    `full_name` VARCHAR(100) NOT NULL,
    `role` ENUM('Admin','Driver','FreightCompany','CargoOwner') NOT NULL,
    `company_name` VARCHAR(100) DEFAULT NULL,
    `license_plate` VARCHAR(30) DEFAULT NULL,
    `avatar` VARCHAR(255) DEFAULT NULL,
    `bio` TEXT DEFAULT NULL,
    `last_login` DATETIME DEFAULT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_username` (`username`),
    UNIQUE KEY `uniq_phone` (`phone`),
    UNIQUE KEY `uniq_email` (`email`),
    KEY `idx_role` (`role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_persian_ci;

DROP TABLE IF EXISTS `cargos`;
CREATE TABLE `cargos` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `cargo_type` VARCHAR(50) NOT NULL,
    `weight` DECIMAL(10,2) NOT NULL,
    `vehicle_type` ENUM('LightTruck','MediumTruck','HeavyTruck','Trailer') NOT NULL,
    `origin_city` VARCHAR(100) NOT NULL,
    `destination_city` VARCHAR(100) NOT NULL,
    `origin_address` TEXT DEFAULT NULL,
    `destination_address` TEXT DEFAULT NULL,
    `origin_postal_code` VARCHAR(20) DEFAULT NULL,
    `destination_postal_code` VARCHAR(20) DEFAULT NULL,
    `origin_lat` DECIMAL(10,7) DEFAULT NULL,
    `origin_lng` DECIMAL(10,7) DEFAULT NULL,
    `destination_lat` DECIMAL(10,7) DEFAULT NULL,
    `destination_lng` DECIMAL(10,7) DEFAULT NULL,
    `freight_charge` DECIMAL(18,0) DEFAULT 0,
    `insurance_amount` DECIMAL(18,0) DEFAULT NULL,
    `is_negotiable` TINYINT(1) DEFAULT 0,
    `loading_date` DATE DEFAULT NULL,
    `status` ENUM('Active','InTransit','Delivered','Cancelled') DEFAULT 'Active',
    `description` TEXT,
    `sender_name` VARCHAR(100) DEFAULT NULL,
    `sender_phone` VARCHAR(20) DEFAULT NULL,
    `receiver_name` VARCHAR(100) DEFAULT NULL,
    `receiver_phone` VARCHAR(20) DEFAULT NULL,
    `owner_id` INT(11) NOT NULL,
    `assigned_driver_id` INT(11) DEFAULT NULL,
    `freight_company_id` INT(11) DEFAULT NULL,
    `vehicle_preferences` VARCHAR(100) DEFAULT NULL,
    `vehicle_categories` VARCHAR(50) DEFAULT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_status` (`status`),
    KEY `idx_origin` (`origin_city`),
    KEY `idx_owner` (`owner_id`),
    CONSTRAINT `fk_cargo_owner` FOREIGN KEY (`owner_id`) 
        REFERENCES `users`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_persian_ci;

DROP TABLE IF EXISTS `otp_codes`;
CREATE TABLE `otp_codes` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `phone` VARCHAR(15) NOT NULL,
    `code` VARCHAR(10) NOT NULL,
    `expires_at` DATETIME NOT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_phone` (`phone`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

DROP TABLE IF EXISTS `cargo_photos`;
CREATE TABLE `cargo_photos` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `cargo_id` INT(11) NOT NULL,
    `user_id` INT(11) NOT NULL,
    `photo_path` VARCHAR(255) NOT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_cargo` (`cargo_id`),
    CONSTRAINT `fk_photo_cargo` FOREIGN KEY (`cargo_id`) 
        REFERENCES `cargos`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

DROP TABLE IF EXISTS `cargo_offers`;
CREATE TABLE `cargo_offers` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `cargo_id` INT(11) NOT NULL,
    `driver_id` INT(11) NOT NULL,
    `amount` DECIMAL(18,0) NOT NULL,
    `description` TEXT,
    `status` ENUM('pending','accepted','rejected') DEFAULT 'pending',
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_offer` (`cargo_id`, `driver_id`),
    CONSTRAINT `fk_offer_cargo` FOREIGN KEY (`cargo_id`) 
        REFERENCES `cargos`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

DROP TABLE IF EXISTS `payments`;
CREATE TABLE `payments` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `cargo_id` INT(11) NOT NULL,
    `user_id` INT(11) NOT NULL,
    `amount` DECIMAL(18,0) NOT NULL,
    `authority` VARCHAR(100) DEFAULT NULL,
    `ref_id` VARCHAR(100) DEFAULT NULL,
    `status` ENUM('pending','paid','failed','cancelled') DEFAULT 'pending',
    `gateway` VARCHAR(30) DEFAULT 'zarinpal',
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `paid_at` DATETIME DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_authority` (`authority`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

DROP TABLE IF EXISTS `messages`;
CREATE TABLE `messages` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `cargo_id` INT(11) NOT NULL,
    `sender_id` INT(11) NOT NULL,
    `receiver_id` INT(11) NOT NULL,
    `message` TEXT NOT NULL,
    `is_read` TINYINT(1) DEFAULT 0,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_conversation` (`cargo_id`, `sender_id`, `receiver_id`),
    KEY `idx_unread` (`receiver_id`, `is_read`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

DROP TABLE IF EXISTS `error_reports`;
CREATE TABLE `error_reports` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `user_id` INT(11) DEFAULT NULL,
    `page` VARCHAR(255) DEFAULT NULL,
    `error_message` TEXT,
    `user_notes` TEXT,
    `status` ENUM('new','read','fixed') DEFAULT 'new',
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET FOREIGN_KEY_CHECKS = 1;

-- کاربران نمونه
INSERT INTO `users` (`username`, `phone`, `email`, `password`, `full_name`, `role`, `company_name`, `license_plate`) VALUES
('admin',    '09120000001', 'admin@example.com',   '$2y$10$e0MYzXyjpJS7Pd0RVvHwHe1HlCS4bZJ18JuywdBqXRTF1R7H6LL2u', 'مدیر سیستم',   'Admin',          NULL,             NULL),
('driver1',  '09120000002', 'driver1@example.com', '$2y$10$e0MYzXyjpJS7Pd0RVvHwHe1HlCS4bZJ18JuywdBqXRTF1R7H6LL2u', 'علی رضایی',    'Driver',         NULL,             'ایران ۱۲-۳۴۵-۶۷'),
('driver2',  '09120000003', NULL,                  '$2y$10$e0MYzXyjpJS7Pd0RVvHwHe1HlCS4bZJ18JuywdBqXRTF1R7H6LL2u', 'حسن محمدی',    'Driver',         NULL,             'ایران ۷۷-۸۸۸-۹۹'),
('owner1',   '09120000004', 'owner1@example.com',  '$2y$10$e0MYzXyjpJS7Pd0RVvHwHe1HlCS4bZJ18JuywdBqXRTF1R7H6LL2u', 'رضا احمدی',    'CargoOwner',     NULL,             NULL),
('company1', '09120000005', NULL,                  '$2y$10$e0MYzXyjpJS7Pd0RVvHwHe1HlCS4bZJ18JuywdBqXRTF1R7H6LL2u', 'باربری پیشرو', 'FreightCompany', 'باربری پیشرو',   NULL);

-- بارهای نمونه
INSERT INTO `cargos` (`cargo_type`, `weight`, `vehicle_type`, `origin_city`, `destination_city`, `freight_charge`, `loading_date`, `status`, `owner_id`, `assigned_driver_id`, `vehicle_preferences`, `vehicle_categories`, `is_negotiable`) VALUES
('مواد غذایی',      5.50, 'MediumTruck', 'تهران', 'اصفهان', 5000000,  DATE_ADD(CURDATE(), INTERVAL 3 DAY), 'Active',    4, NULL, 'lighttruck_tented', 'LightTruck', 0),
('لوازم الکترونیکی', 2.30, 'LightTruck',  'مشهد',  'تهران',  3500000,  DATE_ADD(CURDATE(), INTERVAL 5 DAY), 'Active',    4, NULL, 'pickup_nissan',     'Pickup',     1),
('مصالح ساختمانی',   20.0, 'HeavyTruck',  'کرج',   'شیراز',  12000000, DATE_ADD(CURDATE(), INTERVAL 7 DAY), 'InTransit', 5, 2,    'truck_ten_wheel',   'Truck',      0);
USE cargo_transport;

CREATE TABLE IF NOT EXISTS `direct_messages` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `sender_id` INT(11) NOT NULL,
    `receiver_id` INT(11) NOT NULL,
    `message` TEXT NOT NULL,
    `is_read` TINYINT(1) DEFAULT 0,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_conversation` (`sender_id`, `receiver_id`),
    KEY `idx_unread` (`receiver_id`, `is_read`),
    CONSTRAINT `fk_dm_sender` FOREIGN KEY (`sender_id`) 
        REFERENCES `users`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_dm_receiver` FOREIGN KEY (`receiver_id`) 
        REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_persian_ci;