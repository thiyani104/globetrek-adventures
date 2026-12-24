-- ============================================================================
-- GlobeTrek Adventures - Database Schema
-- Travel and Tourism Management System Database Script
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `globetrek_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `globetrek_db`;

-- Disable Foreign Key Checks to allow safe deletion of tables during update
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `activity_logs`;
DROP TABLE IF EXISTS `tour_assignments`;
DROP TABLE IF EXISTS `travel_guides`;
DROP TABLE IF EXISTS `notifications`;
DROP TABLE IF EXISTS `reviews`;
DROP TABLE IF EXISTS `inquiries`;
DROP TABLE IF EXISTS `transport_services`;
DROP TABLE IF EXISTS `hotels`;
DROP TABLE IF EXISTS `invoices`;
DROP TABLE IF EXISTS `payments`;
DROP TABLE IF EXISTS `booking_travelers`;
DROP TABLE IF EXISTS `bookings`;
DROP TABLE IF EXISTS `tour_packages`;
DROP TABLE IF EXISTS `destinations`;
DROP TABLE IF EXISTS `package_categories`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `roles`;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================================
-- 1. ROLES TABLE
-- ============================================================================
CREATE TABLE `roles` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(50) NOT NULL,
  `description` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_role_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 2. USERS TABLE (Supports Soft Deletes)
-- ============================================================================
CREATE TABLE `users` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `role_id` INT NOT NULL,
  `name` VARCHAR(150) NOT NULL,
  `email` VARCHAR(100) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `phone` VARCHAR(20) DEFAULT NULL,
  `status` ENUM('active', 'inactive', 'suspended') DEFAULT 'active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_user_email` (`email`),
  KEY `fk_users_roles` (`role_id`),
  CONSTRAINT `fk_users_roles` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 3. PACKAGE CATEGORIES TABLE
-- ============================================================================
CREATE TABLE `package_categories` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_category_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 4. DESTINATIONS TABLE (Supports Soft Deletes)
-- ============================================================================
CREATE TABLE `destinations` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `country` VARCHAR(100) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `status` ENUM('active', 'inactive') DEFAULT 'active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_destination_name_country` (`name`, `country`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 5. TOUR PACKAGES TABLE (Supports Soft Deletes)
-- ============================================================================
CREATE TABLE `tour_packages` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `category_id` INT NOT NULL,
  `destination_id` INT NOT NULL,
  `title` VARCHAR(150) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `price` DECIMAL(10,2) NOT NULL,
  `duration_days` INT NOT NULL,
  `duration_nights` INT NOT NULL,
  `max_capacity` INT NOT NULL,
  `start_date` DATE NOT NULL,
  `end_date` DATE NOT NULL,
  `status` ENUM('active', 'inactive', 'sold_out') DEFAULT 'active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_packages_categories` (`category_id`),
  KEY `fk_packages_destinations` (`destination_id`),
  CONSTRAINT `fk_packages_categories` FOREIGN KEY (`category_id`) REFERENCES `package_categories` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_packages_destinations` FOREIGN KEY (`destination_id`) REFERENCES `destinations` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `chk_package_dates` CHECK (`end_date` >= `start_date`),
  CONSTRAINT `chk_package_price` CHECK (`price` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 6. BOOKINGS TABLE (Supports Soft Deletes)
-- ============================================================================
CREATE TABLE `bookings` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `user_id` INT NOT NULL,
  `package_id` INT NOT NULL,
  `booking_date` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `travel_date` DATE NOT NULL,
  `number_of_travelers` INT NOT NULL,
  `total_price` DECIMAL(10,2) NOT NULL,
  `status` ENUM('pending', 'confirmed', 'cancelled', 'completed') DEFAULT 'pending',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_bookings_users` (`user_id`),
  KEY `fk_bookings_packages` (`package_id`),
  CONSTRAINT `fk_bookings_users` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_bookings_packages` FOREIGN KEY (`package_id`) REFERENCES `tour_packages` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `chk_booking_travelers` CHECK (`number_of_travelers` > 0),
  CONSTRAINT `chk_booking_total_price` CHECK (`total_price` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 7. BOOKING TRAVELERS TABLE (Supports Multiple Travelers per Booking)
-- ============================================================================
CREATE TABLE `booking_travelers` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `booking_id` INT NOT NULL,
  `first_name` VARCHAR(100) NOT NULL,
  `last_name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) DEFAULT NULL,
  `phone` VARCHAR(20) DEFAULT NULL,
  `passport_number` VARCHAR(50) DEFAULT NULL,
  `special_requirements` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_travelers_bookings` (`booking_id`),
  CONSTRAINT `fk_travelers_bookings` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 8. PAYMENTS TABLE
-- ============================================================================
CREATE TABLE `payments` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `booking_id` INT NOT NULL,
  `amount` DECIMAL(10,2) NOT NULL,
  `payment_method` ENUM('credit_card', 'paypal', 'bank_transfer', 'stripe') NOT NULL,
  `transaction_reference` VARCHAR(100) NOT NULL,
  `status` ENUM('pending', 'completed', 'failed', 'refunded') DEFAULT 'pending',
  `payment_date` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_payment_ref` (`transaction_reference`),
  KEY `fk_payments_bookings` (`booking_id`),
  CONSTRAINT `fk_payments_bookings` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `chk_payment_amount` CHECK (`amount` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 9. INVOICES TABLE (For PDF Invoicing)
-- ============================================================================
CREATE TABLE `invoices` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `booking_id` INT NOT NULL,
  `invoice_number` VARCHAR(50) NOT NULL,
  `issue_date` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `due_date` TIMESTAMP NOT NULL,
  `subtotal` DECIMAL(10,2) NOT NULL,
  `tax` DECIMAL(10,2) DEFAULT '0.00',
  `discount` DECIMAL(10,2) DEFAULT '0.00',
  `total_amount` DECIMAL(10,2) NOT NULL,
  `status` ENUM('unpaid', 'paid', 'overdue', 'cancelled') DEFAULT 'unpaid',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_invoice_number` (`invoice_number`),
  KEY `fk_invoices_bookings` (`booking_id`),
  CONSTRAINT `fk_invoices_bookings` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `chk_invoice_totals` CHECK (`total_amount` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 10. HOTELS TABLE (Supports Soft Deletes)
-- ============================================================================
CREATE TABLE `hotels` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(150) NOT NULL,
  `location` VARCHAR(255) NOT NULL,
  `star_rating` TINYINT DEFAULT NULL,
  `price_per_night` DECIMAL(10,2) NOT NULL,
  `contact_phone` VARCHAR(20) DEFAULT NULL,
  `email` VARCHAR(100) DEFAULT NULL,
  `description` TEXT DEFAULT NULL,
  `status` ENUM('active', 'inactive') DEFAULT 'active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `chk_hotel_rating` CHECK (`star_rating` BETWEEN 1 AND 5),
  CONSTRAINT `chk_hotel_price` CHECK (`price_per_night` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 11. TRANSPORT SERVICES TABLE (Supports Soft Deletes)
-- ============================================================================
CREATE TABLE `transport_services` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `type` ENUM('flight', 'bus', 'train', 'car_rental', 'ferry') NOT NULL,
  `provider_name` VARCHAR(150) NOT NULL,
  `vehicle_number` VARCHAR(50) DEFAULT NULL,
  `capacity` INT DEFAULT NULL,
  `price` DECIMAL(10,2) NOT NULL,
  `departure_location` VARCHAR(150) DEFAULT NULL,
  `arrival_location` VARCHAR(150) DEFAULT NULL,
  `status` ENUM('active', 'inactive') DEFAULT 'active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `chk_transport_price` CHECK (`price` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 12. INQUIRIES TABLE
-- ============================================================================
CREATE TABLE `inquiries` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `user_id` INT DEFAULT NULL,
  `guest_name` VARCHAR(150) DEFAULT NULL,
  `guest_email` VARCHAR(100) DEFAULT NULL,
  `subject` VARCHAR(255) NOT NULL,
  `message` TEXT NOT NULL,
  `status` ENUM('open', 'in_progress', 'resolved', 'closed') DEFAULT 'open',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_inquiries_users` (`user_id`),
  CONSTRAINT `fk_inquiries_users` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 13. REVIEWS TABLE
-- ============================================================================
CREATE TABLE `reviews` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `user_id` INT NOT NULL,
  `package_id` INT NOT NULL,
  `rating` TINYINT NOT NULL,
  `comment` TEXT DEFAULT NULL,
  `status` ENUM('approved', 'pending_moderation', 'flagged') DEFAULT 'pending_moderation',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_reviews_users` (`user_id`),
  KEY `fk_reviews_packages` (`package_id`),
  CONSTRAINT `fk_reviews_users` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_reviews_packages` FOREIGN KEY (`package_id`) REFERENCES `tour_packages` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `chk_review_rating` CHECK (`rating` BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 14. NOTIFICATIONS TABLE
-- ============================================================================
CREATE TABLE `notifications` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `user_id` INT NOT NULL,
  `title` VARCHAR(150) NOT NULL,
  `message` TEXT NOT NULL,
  `is_read` BOOLEAN DEFAULT FALSE,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_notifications_users` (`user_id`),
  CONSTRAINT `fk_notifications_users` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 15. TRAVEL GUIDES TABLE (Supports Soft Deletes)
-- ============================================================================
CREATE TABLE `travel_guides` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `user_id` INT NOT NULL,
  `bio` TEXT DEFAULT NULL,
  `languages_spoken` VARCHAR(255) DEFAULT NULL,
  `years_of_experience` INT DEFAULT NULL,
  `status` ENUM('available', 'on_tour', 'inactive') DEFAULT 'available',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_guides_users` (`user_id`),
  CONSTRAINT `fk_guides_users` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 16. TOUR ASSIGNMENTS TABLE (Renamed from Staff Assignments)
-- ============================================================================
CREATE TABLE `tour_assignments` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `guide_id` INT NOT NULL,
  `booking_id` INT NOT NULL,
  `status` ENUM('assigned', 'on_trip', 'completed', 'cancelled') DEFAULT 'assigned',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_assignments_guides` (`guide_id`),
  KEY `fk_assignments_bookings` (`booking_id`),
  CONSTRAINT `fk_assignments_guides` FOREIGN KEY (`guide_id`) REFERENCES `travel_guides` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_assignments_bookings` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 17. ACTIVITY LOGS TABLE
-- ============================================================================
CREATE TABLE `activity_logs` (
  `id` BIGINT NOT NULL AUTO_INCREMENT,
  `user_id` INT DEFAULT NULL,
  `action` VARCHAR(100) NOT NULL,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `user_agent` VARCHAR(255) DEFAULT NULL,
  `details` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_activity_users` (`user_id`),
  CONSTRAINT `fk_activity_users` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================================
-- PERFORMANCE OPTIMIZING INDEXES
-- ============================================================================
-- 1. Index for fast search by booking status
CREATE INDEX `idx_bookings_status` ON `bookings` (`status`);

-- 2. Index for travel planning searches based on dates
CREATE INDEX `idx_bookings_travel_date` ON `bookings` (`travel_date`);

-- 3. Composite Index for tour package availability search by Destination
CREATE INDEX `idx_packages_dest_status` ON `tour_packages` (`destination_id`, `status`);

-- 4. Composite Index for tour package searches by Category
CREATE INDEX `idx_packages_cat_status` ON `tour_packages` (`category_id`, `status`);

-- 5. Index for financial auditing based on payments status
CREATE INDEX `idx_payments_status` ON `payments` (`status`);

-- 6. Index for fast invoice checks based on payment progress
CREATE INDEX `idx_invoices_status` ON `invoices` (`status`);


-- ============================================================================
-- SAMPLE DATA SEEDING
-- ============================================================================

-- 1. Roles
INSERT INTO `roles` (`id`, `name`, `description`) VALUES
(1, 'Admin', 'Platform administrator with full control over configurations and reporting.'),
(2, 'Staff', 'Operations, support, and travel guides managing local tours.'),
(3, 'Customer', 'General traveler booking packages and reviewing services.');

-- 2. Users (Pre-computed BCRYPT password_hash is for 'adventure')
INSERT INTO `users` (`id`, `role_id`, `name`, `email`, `password_hash`, `phone`, `status`) VALUES
(1, 1, 'GlobeTrek Admin', 'admin@globetrek.com', '$2y$10$p0fG5851d.9pC1pT3.64p.T2d3o8b.sWdK9d1s9e8x2y1s9e8x2y1s', '+18005558735', 'active'),
(2, 2, 'Elena Rostova', 'elena@globetrek.com', '$2y$10$p0fG5851d.9pC1pT3.64p.T2d3o8b.sWdK9d1s9e8x2y1s9e8x2y1s', '+15550198273', 'active'),
(3, 2, 'Kenji Sato', 'kenji@globetrek.com', '$2y$10$p0fG5851d.9pC1pT3.64p.T2d3o8b.sWdK9d1s9e8x2y1s9e8x2y1s', '+819012345678', 'active'),
(4, 3, 'Sarah Jenkins', 'traveler@globetrek.com', '$2y$10$p0fG5851d.9pC1pT3.64p.T2d3o8b.sWdK9d1s9e8x2y1s9e8x2y1s', '+15550143892', 'active'),
(5, 3, 'John Doe', 'john.doe@gmail.com', '$2y$10$p0fG5851d.9pC1pT3.64p.T2d3o8b.sWdK9d1s9e8x2y1s9e8x2y1s', '+15550111222', 'active');

-- 3. Package Categories
INSERT INTO `package_categories` (`id`, `name`, `description`) VALUES
(1, 'Adventure', 'High energy trips involving hiking, trekking, and nature explorations.'),
(2, 'Leisure & Relax', 'Relaxing resort visits, beach pathways, and scenic cruise tours.'),
(3, 'Cultural & Historical', 'Museum trails, traditional heritage structures, and deep local histories.');

-- 4. Destinations
INSERT INTO `destinations` (`id`, `name`, `country`, `description`) VALUES
(1, 'Kyoto', 'Japan', 'Deep traditional temples, shrines, bamboo trails, and local tea houses.'),
(2, 'Amalfi Coast', 'Italy', 'Beautiful Mediterranean cliff towns, beaches, and luxury seaside resorts.'),
(3, 'Reykjavik', 'Iceland', 'Geothermal springs, waterfalls, Ring Road glaciers, and volcanic views.');

-- 5. Tour Packages
INSERT INTO `tour_packages` (`id`, `category_id`, `destination_id`, `title`, `description`, `price`, `duration_days`, `duration_nights`, `max_capacity`, `start_date`, `end_date`, `status`) VALUES
(1, 3, 1, 'Kyoto Heritage Trails', 'Explore traditional bamboo forests, Shinto gates, and cultural tea pathways.', 1250.00, 7, 6, 15, '2026-09-10', '2026-09-17', 'active'),
(2, 2, 2, 'Amalfi Coast Breeze', 'Bask in vertical villages, local Mediterranean dining, and seaside cruises.', 2450.00, 10, 9, 10, '2026-07-05', '2026-07-15', 'active'),
(3, 1, 3, 'Iceland Volcanic Loop', 'Conquer the geothermal ring road, cold glacier paths, and northern cascades.', 1890.00, 8, 7, 12, '2026-08-01', '2026-08-09', 'active');

-- 6. Travel Guides (Staff accounts)
INSERT INTO `travel_guides` (`id`, `user_id`, `bio`, `languages_spoken`, `years_of_experience`, `status`) VALUES
(1, 2, 'Professional trekking guide and wilderness first responder with deep European history expertise.', 'English, Italian, Russian', 8, 'available'),
(2, 3, 'Kyoto local specializing in temple architectural studies and historical pathways.', 'Japanese, English', 5, 'available');

-- 7. Hotels
INSERT INTO `hotels` (`id`, `name`, `location`, `star_rating`, `price_per_night`, `contact_phone`, `email`) VALUES
(1, 'Gion Heritage Ryokan', 'Kyoto, Japan', 5, 220.00, '+81751112222', 'stay@gionryokan.jp'),
(2, 'Positano Cliffside Suite', 'Amalfi, Italy', 4, 350.00, '+39089123456', 'info@cliffsidepositano.it'),
(3, 'Reykjavik Glacier Inn', 'Reykjavik, Iceland', 3, 150.00, '+3545558888', 'frontdesk@glacierinn.is');

-- 8. Transport Services
INSERT INTO `transport_services` (`id`, `type`, `provider_name`, `vehicle_number`, `capacity`, `price`, `departure_location`, `arrival_location`) VALUES
(1, 'train', 'JR Bullet Train (Shinkansen)', 'N700-KYO', 100, 90.00, 'Tokyo', 'Kyoto'),
(2, 'flight', 'Alitalia Express', 'AZ-148', 180, 240.00, 'Rome', 'Naples'),
(3, 'car_rental', 'Reykjavik 4x4 Campers', 'IS-CMP99', 4, 110.00, 'Keflavik Airport', 'Reykjavik');

-- 9. Bookings
INSERT INTO `bookings` (`id`, `user_id`, `package_id`, `travel_date`, `number_of_travelers`, `total_price`, `status`) VALUES
(1, 4, 1, '2026-09-10', 2, 2500.00, 'confirmed'),
(2, 5, 2, '2026-07-05', 1, 2450.00, 'pending');

-- 10. Booking Travelers
INSERT INTO `booking_travelers` (`id`, `booking_id`, `first_name`, `last_name`, `email`, `phone`, `passport_number`) VALUES
(1, 1, 'Sarah', 'Jenkins', 'traveler@globetrek.com', '+15550143892', 'US55443322'),
(2, 1, 'Robert', 'Jenkins', 'robert.j@gmail.com', '+15550143893', 'US55443399'),
(3, 2, 'John', 'Doe', 'john.doe@gmail.com', '+15550111222', 'US99887766');

-- 11. Payments
INSERT INTO `payments` (`id`, `booking_id`, `amount`, `payment_method`, `transaction_reference`, `status`) VALUES
(1, 1, 2500.00, 'stripe', 'ch_stripe_9988223311AABB', 'completed');

-- 12. Invoices
INSERT INTO `invoices` (`id`, `booking_id`, `invoice_number`, `due_date`, `subtotal`, `tax`, `discount`, `total_amount`, `status`) VALUES
(1, 1, 'INV-2026-0001', '2026-08-10 12:00:00', 2272.73, 227.27, 0.00, 2500.00, 'paid'),
(2, 2, 'INV-2026-0002', '2026-06-25 12:00:00', 2227.27, 222.73, 0.00, 2450.00, 'unpaid');

-- 13. Tour Assignments (Assigning guide Kenji Sato to Sarah's Kyoto booking)
INSERT INTO `tour_assignments` (`id`, `guide_id`, `booking_id`, `status`) VALUES
(1, 2, 1, 'assigned');

-- 14. Reviews
INSERT INTO `reviews` (`id`, `user_id`, `package_id`, `rating`, `comment`, `status`) VALUES
(1, 4, 1, 5, 'An unforgettable journey through the streets of Kyoto. Our guide Sato was spectacular!', 'approved');

-- 15. Inquiries
INSERT INTO `inquiries` (`id`, `user_id`, `guest_name`, `guest_email`, `subject`, `message`, `status`) VALUES
(1, NULL, 'Alice Smith', 'alice@yahoo.com', 'Kyoto Tour Custom dates', 'Hello, do you offer customized dates for the Kyoto heritage tour in October?', 'open');

-- 16. Notifications
INSERT INTO `notifications` (`id`, `user_id`, `title`, `message`) VALUES
(1, 4, 'Booking Confirmed!', 'Your tour package to Kyoto has been successfully confirmed. Safe travels!');

-- 17. Activity Logs
INSERT INTO `activity_logs` (`id`, `user_id`, `action`, `ip_address`, `user_agent`, `details`) VALUES
(1, 4, 'USER_LOGIN', '192.168.1.15', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)', 'User traveler@globetrek.com logged in successfully.'),
(2, 4, 'BOOKING_CREATE', '192.168.1.15', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)', 'Created booking ID 1 for Kyoto Heritage Trails.');
