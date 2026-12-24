-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3306
-- Generation Time: Jun 29, 2026 at 10:39 AM
-- Server version: 8.4.7
-- PHP Version: 8.3.28

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `globetrek_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `activity_logs`
--

DROP TABLE IF EXISTS `activity_logs`;
CREATE TABLE IF NOT EXISTS `activity_logs` (
  `id` bigint NOT NULL AUTO_INCREMENT,
  `user_id` int DEFAULT NULL,
  `user_role` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `action` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `details` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_activity_users` (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `activity_logs`
--

INSERT INTO `activity_logs` (`id`, `user_id`, `user_role`, `action`, `ip_address`, `user_agent`, `details`, `created_at`) VALUES
(1, 4, NULL, 'USER_LOGIN', '192.168.1.15', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)', 'User traveler@globetrek.com logged in successfully.', '2026-06-14 15:53:52'),
(2, 4, NULL, 'BOOKING_CREATE', '192.168.1.15', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)', 'Created booking ID 1 for Kyoto Heritage Trails.', '2026-06-14 15:53:52'),
(3, 6, NULL, 'BOOKING_CREATE', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36 Edg/149.0.0.0', 'Created Booking ID 3 for Package ID 2 (Invoice: INV-2026-9773003).', '2026-06-14 17:20:44'),
(4, 7, NULL, 'BOOKING_CREATE', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36 Edg/149.0.0.0', 'Created Booking ID 4 for Package ID 2 (Invoice: INV-2026-7670004).', '2026-06-14 18:44:25'),
(5, 7, NULL, 'PAYMENT_CONFIRM', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36 Edg/149.0.0.0', 'Payment ID 2 of $2450 completed for Booking ID 4. Invoice paid, booking confirmed.', '2026-06-14 18:45:10'),
(6, 8, NULL, 'BOOKING_CREATE', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36 Edg/149.0.0.0', 'Created Booking ID 5 for Package ID 3 (Invoice: INV-2026-4554005).', '2026-06-18 12:36:32'),
(7, 14, NULL, 'BOOKING_STATUS_UPDATE', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36 Edg/149.0.0.0', 'Updated Booking ID 5 status to: CANCELLED.', '2026-06-18 15:49:08'),
(8, 8, NULL, 'BOOKING_CREATE', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36 Edg/149.0.0.0', 'Created Booking ID 6 for Package ID 1 (Invoice: INV-2026-8741006).', '2026-06-18 15:57:53');

-- --------------------------------------------------------

--
-- Table structure for table `bookings`
--

DROP TABLE IF EXISTS `bookings`;
CREATE TABLE IF NOT EXISTS `bookings` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `package_id` int NOT NULL,
  `booking_date` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `travel_date` date NOT NULL,
  `number_of_travelers` int NOT NULL,
  `total_price` decimal(10,2) NOT NULL,
  `status` enum('pending','confirmed','cancelled','completed') COLLATE utf8mb4_unicode_ci DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_bookings_users` (`user_id`),
  KEY `fk_bookings_packages` (`package_id`),
  KEY `idx_bookings_status` (`status`),
  KEY `idx_bookings_travel_date` (`travel_date`)
) ;

--
-- Dumping data for table `bookings`
--

INSERT INTO `bookings` (`id`, `user_id`, `package_id`, `booking_date`, `travel_date`, `number_of_travelers`, `total_price`, `status`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 4, 1, '2026-06-14 15:53:52', '2026-09-10', 2, 2500.00, 'confirmed', '2026-06-14 15:53:52', '2026-06-14 15:53:52', NULL),
(2, 5, 2, '2026-06-14 15:53:52', '2026-07-05', 1, 2450.00, 'pending', '2026-06-14 15:53:52', '2026-06-14 15:53:52', NULL),
(3, 6, 2, '2026-06-14 17:20:44', '2026-07-15', 1, 2450.00, 'pending', '2026-06-14 17:20:44', '2026-06-14 17:20:44', NULL),
(4, 7, 2, '2026-06-14 18:44:25', '2026-07-14', 1, 2450.00, 'confirmed', '2026-06-14 18:44:25', '2026-06-14 18:45:10', NULL),
(5, 8, 3, '2026-06-18 12:36:32', '2026-08-05', 1, 1890.00, 'cancelled', '2026-06-18 12:36:32', '2026-06-18 15:49:08', NULL),
(6, 8, 1, '2026-06-18 15:57:53', '2026-09-16', 1, 1250.00, 'pending', '2026-06-18 15:57:53', '2026-06-18 15:57:53', NULL),
(7, 8, 1, '2026-06-25 14:16:54', '2026-06-25', 1, 0.00, 'pending', '2026-06-25 14:16:54', '2026-06-25 14:16:54', NULL),
(8, 18, 1, '2026-06-25 15:24:12', '2026-06-25', 1, 0.00, 'pending', '2026-06-25 15:24:12', '2026-06-25 15:24:12', NULL),
(9, 18, 8, '2026-06-26 13:42:41', '2026-06-26', 1, 135.00, 'pending', '2026-06-26 13:42:41', '2026-06-26 13:42:41', NULL),
(10, 18, 4, '2026-06-26 14:25:53', '2026-06-26', 1, 120.00, 'pending', '2026-06-26 14:25:53', '2026-06-26 14:25:53', NULL),
(11, 18, 17, '2026-06-26 17:48:22', '2026-06-26', 1, 95.00, 'pending', '2026-06-26 17:48:22', '2026-06-26 17:48:22', NULL),
(12, 18, 1, '2026-06-26 17:48:51', '2026-06-26', 1, 1250.00, 'pending', '2026-06-26 17:48:51', '2026-06-26 17:48:51', NULL),
(13, 18, 18, '2026-06-26 17:50:39', '2026-06-26', 1, 55.00, 'pending', '2026-06-26 17:50:39', '2026-06-26 17:50:39', NULL),
(14, 18, 18, '2026-06-26 18:37:30', '2026-06-27', 1, 55.00, 'pending', '2026-06-26 18:37:30', '2026-06-26 18:37:30', NULL),
(15, 18, 18, '2026-06-26 18:43:17', '2026-06-27', 1, 55.00, 'pending', '2026-06-26 18:43:17', '2026-06-26 18:43:17', NULL),
(16, 18, 22, '2026-06-26 19:36:47', '2026-06-27', 1, 125.00, 'pending', '2026-06-26 19:36:47', '2026-06-26 19:36:47', NULL),
(17, 18, 1, '2026-06-26 19:37:10', '2026-06-27', 1, 1250.00, 'pending', '2026-06-26 19:37:10', '2026-06-26 19:37:10', NULL),
(18, 18, 21, '2026-06-26 19:42:29', '2026-06-27', 1, 145.00, 'pending', '2026-06-26 19:42:29', '2026-06-26 19:42:29', NULL),
(19, 18, 21, '2026-06-26 19:43:38', '2026-06-27', 1, 145.00, 'pending', '2026-06-26 19:43:38', '2026-06-26 19:43:38', NULL),
(20, 18, 22, '2026-06-26 19:44:45', '2026-06-27', 1, 125.00, 'pending', '2026-06-26 19:44:45', '2026-06-26 19:44:45', NULL),
(21, 18, 21, '2026-06-26 19:50:45', '2026-06-27', 1, 145.00, 'pending', '2026-06-26 19:50:45', '2026-06-26 19:50:45', NULL),
(22, 18, 22, '2026-06-26 19:53:32', '2026-06-27', 1, 125.00, 'pending', '2026-06-26 19:53:32', '2026-06-26 19:53:32', NULL),
(23, 18, 22, '2026-06-26 19:58:20', '2026-06-27', 1, 125.00, 'pending', '2026-06-26 19:58:20', '2026-06-26 19:58:20', NULL),
(24, 18, 23, '2026-06-26 20:11:59', '2026-06-27', 1, 195.00, 'pending', '2026-06-26 20:11:59', '2026-06-26 20:11:59', NULL),
(25, 18, 20, '2026-06-27 01:39:15', '2026-06-27', 1, 80.00, 'pending', '2026-06-27 01:39:15', '2026-06-27 01:39:15', NULL),
(26, 18, 17, '2026-06-27 12:25:20', '2026-06-27', 1, 95.00, 'pending', '2026-06-27 12:25:20', '2026-06-27 12:25:20', NULL),
(27, 17, 21, '2026-06-29 08:16:38', '2026-06-29', 1, 145.00, 'pending', '2026-06-29 08:16:38', '2026-06-29 08:16:38', NULL),
(28, 17, 21, '2026-06-29 08:47:13', '2026-06-29', 2, 290.00, 'pending', '2026-06-29 08:47:13', '2026-06-29 08:47:13', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `booking_transport`
--

DROP TABLE IF EXISTS `booking_transport`;
CREATE TABLE IF NOT EXISTS `booking_transport` (
  `id` int NOT NULL AUTO_INCREMENT,
  `booking_id` int NOT NULL,
  `transport_id` int NOT NULL,
  `quantity` int NOT NULL DEFAULT '1',
  `price_per_unit` decimal(10,2) NOT NULL,
  `total_price` decimal(10,2) NOT NULL,
  `status` enum('pending','approved','rejected','completed','cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_bt_booking` (`booking_id`),
  KEY `fk_bt_transport` (`transport_id`)
) ;

-- --------------------------------------------------------

--
-- Table structure for table `booking_travelers`
--

DROP TABLE IF EXISTS `booking_travelers`;
CREATE TABLE IF NOT EXISTS `booking_travelers` (
  `id` int NOT NULL AUTO_INCREMENT,
  `booking_id` int NOT NULL,
  `first_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `passport_number` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `special_requirements` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_travelers_bookings` (`booking_id`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `booking_travelers`
--

INSERT INTO `booking_travelers` (`id`, `booking_id`, `first_name`, `last_name`, `email`, `phone`, `passport_number`, `special_requirements`, `created_at`, `updated_at`) VALUES
(1, 1, 'Sarah', 'Jenkins', 'traveler@globetrek.com', '+15550143892', 'US55443322', NULL, '2026-06-14 15:53:52', '2026-06-14 15:53:52'),
(2, 1, 'Robert', 'Jenkins', 'robert.j@gmail.com', '+15550143893', 'US55443399', NULL, '2026-06-14 15:53:52', '2026-06-14 15:53:52'),
(3, 2, 'John', 'Doe', 'john.doe@gmail.com', '+15550111222', 'US99887766', NULL, '2026-06-14 15:53:52', '2026-06-14 15:53:52'),
(4, 3, 'Thiyni', 'Perera', 'chamindaw@n-able.biz', NULL, '123456', NULL, '2026-06-14 17:20:44', '2026-06-14 17:20:44'),
(5, 4, 'shashi', 'tiya', 'shashitiya@gmail.com', NULL, '123456', NULL, '2026-06-14 18:44:25', '2026-06-14 18:44:25'),
(6, 5, 'tiya', 'john', 'chamindaw@n-able.biz', NULL, '234566777', NULL, '2026-06-18 12:36:32', '2026-06-18 12:36:32'),
(7, 6, 'sapu', 'nimz', 'sapu@gmail.com', NULL, '1234567', NULL, '2026-06-18 15:57:53', '2026-06-18 15:57:53');

-- --------------------------------------------------------

--
-- Table structure for table `destinations`
--

DROP TABLE IF EXISTS `destinations`;
CREATE TABLE IF NOT EXISTS `destinations` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `country` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `status` enum('active','inactive') COLLATE utf8mb4_unicode_ci DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_destination_name_country` (`name`,`country`)
) ENGINE=InnoDB AUTO_INCREMENT=32 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `destinations`
--

INSERT INTO `destinations` (`id`, `name`, `country`, `description`, `status`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 'Kyoto', 'Japan', 'Deep traditional temples, shrines, bamboo trails, and local tea houses.', 'inactive', '2026-06-14 15:53:52', '2026-06-26 14:50:08', NULL),
(2, 'Amalfi Coast', 'Italy', 'Beautiful Mediterranean cliff towns, beaches, and luxury seaside resorts.', 'inactive', '2026-06-14 15:53:52', '2026-06-26 14:50:08', NULL),
(3, 'Reykjavik', 'Iceland', 'Geothermal springs, waterfalls, Ring Road glaciers, and volcanic views.', 'inactive', '2026-06-14 15:53:52', '2026-06-26 14:50:08', NULL),
(11, 'Galle', 'Sri Lanka', 'Living UNESCO World Heritage site featuring historic colonial ramparts, cobblestone paths, boutique cafes, and the iconic white lighthouse against a coastal backdrop.', 'active', '2026-06-26 11:20:42', '2026-06-26 11:20:42', NULL),
(12, 'Kandy', 'Sri Lanka', 'The sacred cultural capital nestled in lush hills, home to the golden-roofed Temple of the Tooth Relic, scenic lake walks, and rich traditional dance heritages.', 'active', '2026-06-26 11:20:42', '2026-06-26 11:20:42', NULL),
(13, 'Nuwara Eliya', 'Sri Lanka', 'Known as Little England, offering misty green tea estate valleys, colonial post office architecture, waterfalls, and cool mountain highlands.', 'active', '2026-06-26 11:20:42', '2026-06-26 11:20:42', NULL),
(14, 'Colombo', 'Sri Lanka', 'A vibrant seaside capital combining modern high-rises with historic structures, famous for street food at Galle Face Green and historic architecture.', 'active', '2026-06-26 11:20:42', '2026-06-26 11:20:42', NULL),
(15, 'Hikkaduwa', 'Sri Lanka', 'A tropical beach paradise celebrated for its shallow coral reef marine sanctuaries, surfing breaks, giant sea turtles, and vibrant coastal nightlife options.', 'active', '2026-06-26 11:20:42', '2026-06-26 11:20:42', NULL),
(16, 'Jaffna', 'Sri Lanka', 'A unique northern cultural hub showcasing majestic colorful Hindu kovils, historic libraries, vibrant local cuisine markets, and serene island ferry excursions.', 'active', '2026-06-26 11:20:42', '2026-06-26 11:20:42', NULL),
(17, 'Trincomalee', 'Sri Lanka', 'A deep-water natural harbor destination famous for whale watching cruises, shallow turquoise water swimming at Nilaveli beach, and marine life snorkeling at Pigeon Island.', 'active', '2026-06-26 11:20:42', '2026-06-26 11:20:42', NULL),
(18, 'Anuradhapura', 'Sri Lanka', 'Ancient sacred kingdom ruins spanning over two millennia, featuring massive brick stupas, ruins of monastic complexes, and the historic Jaya Sri Maha Bodhi tree.', 'active', '2026-06-26 11:20:42', '2026-06-26 11:20:42', NULL),
(19, 'Sigiriya', 'Sri Lanka', NULL, 'active', '2026-06-26 14:50:08', '2026-06-26 14:50:08', NULL),
(20, 'Nine Arch / Ella', 'Sri Lanka', NULL, 'active', '2026-06-26 14:50:08', '2026-06-26 14:50:08', NULL),
(21, 'Mirissa', 'Sri Lanka', NULL, 'active', '2026-06-26 14:50:08', '2026-06-26 14:50:08', NULL),
(22, 'Udawalawe', 'Sri Lanka', NULL, 'active', '2026-06-26 14:50:08', '2026-06-26 14:50:08', NULL),
(23, 'Yala', 'Sri Lanka', NULL, 'active', '2026-06-26 14:50:08', '2026-06-26 14:50:08', NULL),
(24, 'Ravana Falls', 'Sri Lanka', NULL, 'active', '2026-06-26 14:50:08', '2026-06-26 14:50:08', NULL),
(25, 'Polonnaruwa', 'Sri Lanka', NULL, 'active', '2026-06-26 14:50:08', '2026-06-26 14:50:08', NULL),
(26, 'Adam\'s Peak', 'Sri Lanka', NULL, 'active', '2026-06-26 14:50:08', '2026-06-26 14:50:08', NULL),
(27, 'Dambulla', 'Sri Lanka', NULL, 'active', '2026-06-26 14:50:08', '2026-06-26 14:50:08', NULL),
(28, 'Pidurangala Rock', 'Sri Lanka', NULL, 'active', '2026-06-26 14:50:08', '2026-06-26 14:50:08', NULL),
(29, 'Unawatuna', 'Sri Lanka', NULL, 'active', '2026-06-26 14:50:08', '2026-06-26 14:50:08', NULL),
(30, 'Katharagama', 'Sri Lanka', NULL, 'active', '2026-06-26 14:50:08', '2026-06-26 14:50:08', NULL),
(31, 'Nilaveli', 'Sri Lanka', NULL, 'active', '2026-06-26 14:50:08', '2026-06-26 14:50:08', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `hotels`
--

DROP TABLE IF EXISTS `hotels`;
CREATE TABLE IF NOT EXISTS `hotels` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `location` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `star_rating` tinyint DEFAULT NULL,
  `price_per_night` decimal(10,2) NOT NULL,
  `contact_phone` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `status` enum('active','inactive') COLLATE utf8mb4_unicode_ci DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ;

--
-- Dumping data for table `hotels`
--

INSERT INTO `hotels` (`id`, `name`, `location`, `star_rating`, `price_per_night`, `contact_phone`, `email`, `description`, `status`, `created_at`, `updated_at`, `deleted_at`) VALUES
(4, 'Hilton', 'Colombo, Sri Lanka', 5, 150.00, '+94123456789', 'thiyanisumethya104@gmail.com', NULL, 'active', '2026-06-27 01:33:35', '2026-06-27 01:33:35', NULL),
(5, 'Galadari', 'Colombo, Sri Lanka', 5, 160.00, '+94123456789', 'thiyanisumethya104@gmail.com', NULL, 'active', '2026-06-27 09:16:34', '2026-06-27 09:16:34', NULL),
(6, 'Kingsbury', 'Colombo, Sri Lanka', 5, 180.00, '+94123456789', 'kings@gmail.com', NULL, 'active', '2026-06-28 19:14:10', '2026-06-28 19:14:10', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `hotel_bookings`
--

DROP TABLE IF EXISTS `hotel_bookings`;
CREATE TABLE IF NOT EXISTS `hotel_bookings` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `hotel_name` varchar(255) NOT NULL,
  `price_per_night` decimal(10,2) NOT NULL,
  `booking_date` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `hotel_bookings`
--

INSERT INTO `hotel_bookings` (`id`, `user_id`, `hotel_name`, `price_per_night`, `booking_date`) VALUES
(1, 18, 'Positano Cliffside Suite', 350.00, '2026-06-27 01:59:29'),
(2, 17, 'Hilton', 150.00, '2026-06-27 07:06:44'),
(3, 17, 'Kingsbury', 180.00, '2026-06-28 19:19:50'),
(4, 17, 'Kingsbury', 180.00, '2026-06-28 19:20:01'),
(5, 17, 'Galadari', 160.00, '2026-06-28 21:42:47');

-- --------------------------------------------------------

--
-- Table structure for table `inquiries`
--

DROP TABLE IF EXISTS `inquiries`;
CREATE TABLE IF NOT EXISTS `inquiries` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int DEFAULT NULL,
  `guest_name` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `guest_email` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `subject` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `message` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `priority` enum('low','medium','high') COLLATE utf8mb4_unicode_ci DEFAULT 'medium',
  `response` text COLLATE utf8mb4_unicode_ci,
  `status` enum('open','in_progress','resolved','closed') COLLATE utf8mb4_unicode_ci DEFAULT 'open',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_inquiries_users` (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `inquiries`
--

INSERT INTO `inquiries` (`id`, `user_id`, `guest_name`, `guest_email`, `subject`, `message`, `priority`, `response`, `status`, `created_at`, `updated_at`) VALUES
(1, NULL, 'Alice Smith', 'alice@yahoo.com', 'Kyoto Tour Custom dates', 'Hello, do you offer customized dates for the Kyoto heritage tour in October?', 'medium', NULL, 'closed', '2026-06-14 15:53:52', '2026-06-28 12:48:31'),
(2, 3, NULL, NULL, 'Negombo Tour Availability', 'Is the beach escape package available during late July?', 'medium', NULL, 'closed', '2026-06-18 16:18:38', '2026-06-28 12:48:36'),
(3, 17, NULL, NULL, 'Pricing', 'dwewefwe', 'medium', NULL, 'open', '2026-06-27 08:03:33', '2026-06-27 08:03:33'),
(4, 17, NULL, NULL, 'new destination', 'dhhfwalfwcqfq', 'high', NULL, 'open', '2026-06-27 08:30:10', '2026-06-27 08:30:10'),
(5, 18, NULL, NULL, 'Pricing', 'What is the cost for one night stay at Hilton?', 'medium', NULL, 'open', '2026-06-28 12:38:42', '2026-06-28 12:38:42');

-- --------------------------------------------------------

--
-- Table structure for table `invoices`
--

DROP TABLE IF EXISTS `invoices`;
CREATE TABLE IF NOT EXISTS `invoices` (
  `id` int NOT NULL AUTO_INCREMENT,
  `booking_id` int NOT NULL,
  `invoice_number` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `issue_date` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `due_date` timestamp NOT NULL,
  `subtotal` decimal(10,2) NOT NULL,
  `tax` decimal(10,2) DEFAULT '0.00',
  `discount` decimal(10,2) DEFAULT '0.00',
  `total_amount` decimal(10,2) NOT NULL,
  `status` enum('unpaid','paid','overdue','cancelled') COLLATE utf8mb4_unicode_ci DEFAULT 'unpaid',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_invoice_number` (`invoice_number`),
  KEY `fk_invoices_bookings` (`booking_id`),
  KEY `idx_invoices_status` (`status`)
) ;

--
-- Dumping data for table `invoices`
--

INSERT INTO `invoices` (`id`, `booking_id`, `invoice_number`, `issue_date`, `due_date`, `subtotal`, `tax`, `discount`, `total_amount`, `status`, `created_at`, `updated_at`) VALUES
(1, 1, 'INV-2026-0001', '2026-06-14 15:53:52', '2026-08-10 06:30:00', 2272.73, 227.27, 0.00, 2500.00, 'paid', '2026-06-14 15:53:52', '2026-06-14 15:53:52'),
(2, 2, 'INV-2026-0002', '2026-06-14 15:53:52', '2026-06-25 06:30:00', 2227.27, 222.73, 0.00, 2450.00, 'unpaid', '2026-06-14 15:53:52', '2026-06-14 15:53:52'),
(3, 3, 'INV-2026-9773003', '2026-06-14 17:20:44', '2026-06-21 11:50:44', 2205.00, 245.00, 0.00, 2450.00, 'unpaid', '2026-06-14 17:20:44', '2026-06-14 17:20:44'),
(4, 4, 'INV-2026-7670004', '2026-06-14 18:44:25', '2026-06-21 13:14:25', 2205.00, 245.00, 0.00, 2450.00, 'paid', '2026-06-14 18:44:25', '2026-06-14 18:45:10'),
(5, 5, 'INV-2026-4554005', '2026-06-18 12:36:32', '2026-06-25 07:06:32', 1701.00, 189.00, 0.00, 1890.00, 'cancelled', '2026-06-18 12:36:32', '2026-06-18 15:49:08'),
(6, 6, 'INV-2026-8741006', '2026-06-18 15:57:53', '2026-06-25 10:27:53', 1125.00, 125.00, 0.00, 1250.00, 'unpaid', '2026-06-18 15:57:53', '2026-06-18 15:57:53');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

DROP TABLE IF EXISTS `notifications`;
CREATE TABLE IF NOT EXISTS `notifications` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `title` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `message` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_read` tinyint(1) DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_notifications_users` (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `title`, `message`, `is_read`, `created_at`, `updated_at`) VALUES
(1, 4, 'Booking Confirmed!', 'Your tour package to Kyoto has been successfully confirmed. Safe travels!', 0, '2026-06-14 15:53:52', '2026-06-14 15:53:52');

-- --------------------------------------------------------

--
-- Table structure for table `packages`
--

DROP TABLE IF EXISTS `packages`;
CREATE TABLE IF NOT EXISTS `packages` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` varchar(150) COLLATE utf8mb4_general_ci NOT NULL,
  `destination` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `duration_days` int NOT NULL,
  `budget_tier` enum('budget','mid-range','luxury') COLLATE utf8mb4_general_ci NOT NULL,
  `price_per_person` decimal(10,2) NOT NULL,
  `slots_available` int NOT NULL DEFAULT '20',
  `description` text COLLATE utf8mb4_general_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `cost` decimal(10,2) NOT NULL DEFAULT '0.00',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `packages`
--

INSERT INTO `packages` (`id`, `title`, `destination`, `duration_days`, `budget_tier`, `price_per_person`, `slots_available`, `description`, `created_at`, `cost`) VALUES
(1, 'bali suite', 'Bali', 3, 'budget', 0.00, 18, '', '2026-06-19 07:28:43', 45000.00);

-- --------------------------------------------------------

--
-- Table structure for table `package_categories`
--

DROP TABLE IF EXISTS `package_categories`;
CREATE TABLE IF NOT EXISTS `package_categories` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_category_name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `package_categories`
--

INSERT INTO `package_categories` (`id`, `name`, `description`, `created_at`, `updated_at`) VALUES
(1, 'Adventure', 'High energy trips involving hiking, trekking, and nature explorations.', '2026-06-14 15:53:52', '2026-06-14 15:53:52'),
(2, 'Leisure & Relax', 'Relaxing resort visits, beach pathways, and scenic cruise tours.', '2026-06-14 15:53:52', '2026-06-14 15:53:52'),
(3, 'Cultural & Historical', 'Museum trails, traditional heritage structures, and deep local histories.', '2026-06-14 15:53:52', '2026-06-14 15:53:52');

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

DROP TABLE IF EXISTS `payments`;
CREATE TABLE IF NOT EXISTS `payments` (
  `id` int NOT NULL AUTO_INCREMENT,
  `booking_id` int NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_method` enum('credit_card','paypal','bank_transfer','stripe') COLLATE utf8mb4_unicode_ci NOT NULL,
  `transaction_reference` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('pending','completed','failed','refunded') COLLATE utf8mb4_unicode_ci DEFAULT 'pending',
  `payment_date` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_payment_ref` (`transaction_reference`),
  KEY `fk_payments_bookings` (`booking_id`),
  KEY `idx_payments_status` (`status`)
) ;

--
-- Dumping data for table `payments`
--

INSERT INTO `payments` (`id`, `booking_id`, `amount`, `payment_method`, `transaction_reference`, `status`, `payment_date`, `created_at`, `updated_at`) VALUES
(1, 1, 2500.00, 'stripe', 'ch_stripe_9988223311AABB', 'completed', '2026-06-14 15:53:52', '2026-06-14 15:53:52', '2026-06-14 15:53:52'),
(2, 4, 2450.00, 'credit_card', 'ch_cc_9015eba3bda148e1', 'completed', '2026-06-14 18:45:10', '2026-06-14 18:45:10', '2026-06-14 18:45:10');

-- --------------------------------------------------------

--
-- Table structure for table `reviews`
--

DROP TABLE IF EXISTS `reviews`;
CREATE TABLE IF NOT EXISTS `reviews` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `package_id` int NOT NULL,
  `rating` tinyint NOT NULL,
  `comment` text COLLATE utf8mb4_unicode_ci,
  `status` enum('approved','pending_moderation','flagged') COLLATE utf8mb4_unicode_ci DEFAULT 'pending_moderation',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_reviews_users` (`user_id`),
  KEY `fk_reviews_packages` (`package_id`)
) ;

--
-- Dumping data for table `reviews`
--

INSERT INTO `reviews` (`id`, `user_id`, `package_id`, `rating`, `comment`, `status`, `created_at`, `updated_at`) VALUES
(1, 4, 1, 5, 'An unforgettable journey through the streets of Kyoto. Our guide Sato was spectacular!', 'approved', '2026-06-14 15:53:52', '2026-06-14 15:53:52');

-- --------------------------------------------------------

--
-- Table structure for table `roles`
--

DROP TABLE IF EXISTS `roles`;
CREATE TABLE IF NOT EXISTS `roles` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_role_name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `roles`
--

INSERT INTO `roles` (`id`, `name`, `description`, `created_at`, `updated_at`) VALUES
(1, 'Admin', 'Platform administrator with full control over configurations and reporting.', '2026-06-14 15:53:52', '2026-06-14 15:53:52'),
(2, 'Staff', 'Operations, support, and travel guides managing local tours.', '2026-06-14 15:53:52', '2026-06-14 15:53:52'),
(3, 'Customer', 'General traveler booking packages and reviewing services.', '2026-06-14 15:53:52', '2026-06-14 15:53:52');

-- --------------------------------------------------------

--
-- Table structure for table `tour_assignments`
--

DROP TABLE IF EXISTS `tour_assignments`;
CREATE TABLE IF NOT EXISTS `tour_assignments` (
  `id` int NOT NULL AUTO_INCREMENT,
  `guide_id` int NOT NULL,
  `booking_id` int NOT NULL,
  `status` enum('assigned','on_trip','completed','cancelled') COLLATE utf8mb4_unicode_ci DEFAULT 'assigned',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_assignments_guides` (`guide_id`),
  KEY `fk_assignments_bookings` (`booking_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `tour_assignments`
--

INSERT INTO `tour_assignments` (`id`, `guide_id`, `booking_id`, `status`, `created_at`, `updated_at`) VALUES
(1, 2, 1, 'assigned', '2026-06-14 15:53:52', '2026-06-14 15:53:52');

-- --------------------------------------------------------

--
-- Table structure for table `tour_packages`
--

DROP TABLE IF EXISTS `tour_packages`;
CREATE TABLE IF NOT EXISTS `tour_packages` (
  `id` int NOT NULL AUTO_INCREMENT,
  `category_id` int NOT NULL,
  `destination_id` int NOT NULL,
  `title` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `price` decimal(10,2) NOT NULL,
  `duration_days` int NOT NULL,
  `duration_nights` int NOT NULL,
  `max_capacity` int NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `status` enum('active','inactive','sold_out') COLLATE utf8mb4_unicode_ci DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_packages_categories` (`category_id`),
  KEY `fk_packages_destinations` (`destination_id`),
  KEY `idx_packages_dest_status` (`destination_id`,`status`),
  KEY `idx_packages_cat_status` (`category_id`,`status`)
) ;

--
-- Dumping data for table `tour_packages`
--

INSERT INTO `tour_packages` (`id`, `category_id`, `destination_id`, `title`, `description`, `price`, `duration_days`, `duration_nights`, `max_capacity`, `start_date`, `end_date`, `status`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 3, 1, 'Kyoto Heritage Trails', 'Explore traditional bamboo forests, Shinto gates, and cultural tea pathways.', 1250.00, 7, 6, 15, '2026-09-10', '2026-09-17', 'inactive', '2026-06-14 15:53:52', '2026-06-26 14:50:08', NULL),
(2, 2, 2, 'Amalfi Coast Breeze', 'Bask in vertical villages, local Mediterranean dining, and seaside cruises.', 2450.00, 10, 9, 10, '2026-07-05', '2026-07-15', 'inactive', '2026-06-14 15:53:52', '2026-06-26 14:50:08', NULL),
(3, 1, 3, 'Iceland Volcanic Loop', 'Conquer the geothermal ring road, cold glacier paths, and northern cascades.', 1890.00, 8, 7, 12, '2026-08-01', '2026-08-09', 'inactive', '2026-06-14 15:53:52', '2026-06-26 14:50:08', NULL),
(4, 3, 11, 'Galle Fort & Colonial Heritage Walk', 'Wander through the iconic living UNESCO World Heritage site. Walk the historic ramparts, view the famous Galle Lighthouse, and explore colonial streets lined with boutique cafes.', 120.00, 2, 1, 20, '2026-08-01', '2026-08-03', 'active', '2026-06-26 11:23:37', '2026-06-26 11:23:37', NULL),
(5, 3, 12, 'Sacred Temple & Hill Country Royalty Tour', 'Experience the cultural heart of Sri Lanka. Visit the golden-roofed Temple of the Sacred Tooth Relic, stroll along Kandy Lake, and see exotic flora at the Royal Botanical Gardens in Peradeniya.', 150.00, 3, 2, 15, '2026-08-05', '2026-08-08', 'active', '2026-06-26 11:23:37', '2026-06-26 11:23:37', NULL),
(6, 1, 13, 'Little England Tea Estate & Misty Highlands Escape', 'Retreat to the cool mountains. Tour a vibrant green tea plantation to see how Ceylon tea is processed, boat across Lake Gregory, and enjoy the colonial architecture of the post office and golf clubs.', 180.00, 3, 2, 12, '2026-08-10', '2026-08-13', 'active', '2026-06-26 11:23:37', '2026-06-26 11:23:37', NULL),
(7, 3, 14, 'Colombo City Rhythm & Heritage Explorer', 'Discover the dynamic capital city where modern skyscrapers meet historical landmarks. Visit Independence Square, Gangaramaya Temple, and watch the ocean sunset at Galle Face Green.', 95.00, 2, 1, 25, '2026-08-15', '2026-08-17', 'active', '2026-06-26 11:23:37', '2026-06-26 11:23:37', NULL),
(8, 2, 15, 'Hikkaduwa Coral Reef & Marine Sanctuary Safari', 'The ultimate tropical getaway. Take a glass-bottom boat ride over shallow coral reefs, spot giant sea turtles swimming near the shore, and experience the famous local beach nightlife.', 135.00, 3, 2, 18, '2026-08-20', '2026-08-23', 'active', '2026-06-26 11:23:37', '2026-06-26 11:23:37', NULL),
(9, 3, 16, 'Jaffna Peninsula Cultural Awakening Tour', 'Explore the unique cultural landscape of the North. Visit the majestic Nallur Kandaswamy Kovil, the historic Jaffna Library, and take a ferry ride to the quiet shores of Delft Island.', 240.00, 4, 3, 10, '2026-09-01', '2026-09-05', 'active', '2026-06-26 11:23:37', '2026-06-26 11:23:37', NULL),
(10, 2, 17, 'Trincomalee Whale Watching & Pigeon Island Marine Park', 'Experience one of the world\'s finest natural deep-water harbors. Snorkel among blacktip reef turtles at Pigeon Island and visit the ancient Koneswaram Temple sitting atop Swami Rock.', 210.00, 3, 2, 14, '2026-09-10', '2026-09-13', 'active', '2026-06-26 11:23:37', '2026-06-26 11:23:37', NULL),
(11, 3, 18, 'Sacred Ancient Kingdom Ruins Pilgrimage', 'Step back over 2,000 years in time. Cycle through the sprawling ruins of Sri Lanka\'s first capital, marvel at the towering Ruwanwelisaya Stupa, and pay respects at the sacred Jaya Sri Maha Bodhi tree.', 160.00, 2, 1, 15, '2026-09-18', '2026-09-20', 'active', '2026-06-26 11:23:37', '2026-06-26 11:23:37', NULL),
(12, 2, 21, 'Mirissa Golden Coast Whale Watching & Surf Safari', 'Set sail into the deep blue Indian Ocean to spot blue whales, humpbacks, and spinner dolphins, followed by a relaxing sunset beach surf session.', 130.00, 3, 2, 15, '2026-08-10', '2026-08-13', 'active', '2026-06-26 15:08:08', '2026-06-26 15:08:08', NULL),
(13, 2, 22, 'Udawalawe Elephant Sanctuary Safari & Orphanage Visit', 'Explore the open plains of Udawalawe to see giant herds of wild elephants gathering near the reservoir, and visit the Elephant Transit Home.', 140.00, 2, 1, 10, '2026-08-15', '2026-08-17', 'active', '2026-06-26 15:08:08', '2026-06-26 15:08:08', NULL),
(14, 1, 24, 'Ravana Falls Epic Waterfall & Cave Trekking', 'Hike through legendary misty mountain trails to explore the dramatic Ravana cave network and cool off by the splashing natural pools.', 85.00, 1, 0, 25, '2026-08-20', '2026-08-21', 'active', '2026-06-26 15:08:08', '2026-06-26 15:08:08', NULL),
(15, 3, 25, 'Polonnaruwa Ancient Kingdom Archaeological Cycling Tour', 'Cycle through the sprawling, well-preserved 12th-century ruins of stone palaces, giant stupas, and the magnificent Gal Vihara rock statues.', 110.00, 2, 1, 20, '2026-08-25', '2026-08-27', 'active', '2026-06-26 15:08:08', '2026-06-26 15:08:08', NULL),
(16, 1, 26, 'Sri Pada (Adam\'s Peak) Midnight Sacred Summit Climb', 'Embark on a famous midnight pilgrimage hike up 5,500 stone steps to witness a spectacular, unforgettable mountain sunrise above the clouds.', 90.00, 2, 1, 30, '2026-09-01', '2026-09-03', 'active', '2026-06-26 15:08:08', '2026-06-26 15:08:08', NULL),
(17, 3, 27, 'Dambulla Golden Cave Temple Heritage Tour', 'Step inside the historic subterranean complex to marvel at centuries-old rock murals, golden statues, and massive cave monastery shrines.', 95.00, 1, 0, 20, '2026-09-05', '2026-09-06', 'active', '2026-06-26 15:08:08', '2026-06-26 15:08:08', NULL),
(18, 1, 28, 'Pidurangala Rock Dawn Hike & Sigiriya Viewpoint', 'Scramble up the rugged path of Pidurangala in the early dawn hours to capture the best panoramic postcard views of Sigiriya Rock Fortress.', 55.00, 1, 0, 15, '2026-09-10', '2026-09-11', 'active', '2026-06-26 15:08:08', '2026-06-26 15:08:08', NULL),
(19, 2, 29, 'Unawatuna Turquoise Bay Snorkeling & Rope Swing Escape', 'Swim in calm, tropical turquoise reef bays, explore the famous Dalawella beach rope swing, and relax at vibrant seaside cafes.', 115.00, 3, 2, 18, '2026-09-15', '2026-09-18', 'active', '2026-06-26 15:08:08', '2026-06-26 15:08:08', NULL),
(20, 3, 30, 'Kataragama Multi-Religious Sacred Temple Pilgrimage', 'Experience the mystical evening pooja rituals, burning incense, and historic cultural processions at this famous multi-faith shrine.', 80.00, 2, 1, 25, '2026-09-20', '2026-09-22', 'active', '2026-06-26 15:08:08', '2026-06-26 15:08:08', NULL),
(21, 3, 19, 'Ancient Sigiriya Rock Fortress Expedition', 'Climb the iconic 5th-century citadel rising high above the jungle canopy. Marvel at the ancient frescoes and explore the royal water gardens below.', 145.00, 2, 1, 15, '2026-08-01', '2026-08-03', 'active', '2026-06-26 15:15:40', '2026-06-26 15:15:40', NULL),
(22, 1, 20, 'Scenic Ella & Nine Arch Bridge Highlands Escape', 'Wander through misty tea estates, hike up Ella Rock, and watch trains pass over the legendary Nine Arch Bridge in Sri Lanka\'s most scenic mountain village.', 125.00, 3, 2, 20, '2026-08-05', '2026-08-08', 'active', '2026-06-26 15:15:40', '2026-06-26 15:15:40', NULL),
(23, 2, 23, 'Deep Yala Jungle Safari & Wild Leopard Track', 'Embark on a thrilling 4x4 safari through Yala National Park. Track rare Sri Lankan leopards, wild elephants, and vibrant tropical birdlife.', 195.00, 2, 1, 12, '2026-08-10', '2026-08-12', 'active', '2026-06-26 15:15:40', '2026-06-26 15:15:40', NULL),
(24, 2, 31, 'Pristine Nilaveli Beach Snorkeling & Relaxing Escape', 'Relax on soft white sands and take a boat ride out to Pigeon Island National Marine Park for an unforgettable snorkeling experience over shallow coral reefs.', 175.00, 3, 2, 18, '2026-08-15', '2026-08-18', 'active', '2026-06-26 15:15:40', '2026-06-26 15:15:40', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `transport_services`
--

DROP TABLE IF EXISTS `transport_services`;
CREATE TABLE IF NOT EXISTS `transport_services` (
  `id` int NOT NULL AUTO_INCREMENT,
  `type` enum('flight','bus','train','car_rental','ferry') COLLATE utf8mb4_unicode_ci NOT NULL,
  `category` enum('Taxi','Luxury Car','Van','Mini Bus','Bike') COLLATE utf8mb4_unicode_ci NOT NULL,
  `image_url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `provider_name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `vehicle_number` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `capacity` int DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `departure_location` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `arrival_location` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('active','inactive') COLLATE utf8mb4_unicode_ci DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_transport_category` (`category`)
) ;

--
-- Dumping data for table `transport_services`
--

INSERT INTO `transport_services` (`id`, `type`, `category`, `image_url`, `provider_name`, `vehicle_number`, `capacity`, `price`, `departure_location`, `arrival_location`, `status`, `created_at`, `updated_at`, `deleted_at`) VALUES
(4, 'train', '', NULL, 'James Motors', '7899-yt656', 4, 60.00, 'Suzuki', 'Galle', 'active', '2026-06-27 04:40:08', '2026-06-27 04:40:08', NULL),
(5, 'car_rental', '', NULL, 'James Motors', '7899-yt658', 4, 100.00, 'BMW', 'Colombo', 'active', '2026-06-27 09:17:40', '2026-06-27 09:17:40', NULL),
(6, 'train', '', NULL, 'James Motors', '7899-yt658', 4, 100.00, 'BMW', 'Colombo', 'active', '2026-06-28 19:32:02', '2026-06-28 19:32:02', NULL),
(7, '', '', NULL, 'James Motors', '7899-yt6567', 2, 100.00, 'Toyota', 'Colombo', 'active', '2026-06-28 21:54:35', '2026-06-28 21:54:35', NULL),
(8, '', '', NULL, 'John', '7899-yt65677', 4, 100.00, 'Toyota', '', 'active', '2026-06-28 21:55:00', '2026-06-28 21:55:00', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `travel_guides`
--

DROP TABLE IF EXISTS `travel_guides`;
CREATE TABLE IF NOT EXISTS `travel_guides` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `bio` text COLLATE utf8mb4_unicode_ci,
  `languages_spoken` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `years_of_experience` int DEFAULT NULL,
  `status` enum('available','on_tour','inactive') COLLATE utf8mb4_unicode_ci DEFAULT 'available',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_guides_users` (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `travel_guides`
--

INSERT INTO `travel_guides` (`id`, `user_id`, `bio`, `languages_spoken`, `years_of_experience`, `status`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 2, 'Professional trekking guide and wilderness first responder with deep European history expertise.', 'English, Italian, Russian', 8, 'available', '2026-06-14 15:53:52', '2026-06-14 15:53:52', NULL),
(2, 3, 'Kyoto local specializing in temple architectural studies and historical pathways.', 'Japanese, English', 5, 'available', '2026-06-14 15:53:52', '2026-06-14 15:53:52', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
CREATE TABLE IF NOT EXISTS `users` (
  `id` int NOT NULL AUTO_INCREMENT,
  `role_id` int NOT NULL,
  `name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('customer','staff','admin') COLLATE utf8mb4_unicode_ci DEFAULT 'customer',
  `phone` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('active','inactive','suspended') COLLATE utf8mb4_unicode_ci DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_user_email` (`email`),
  KEY `fk_users_roles` (`role_id`)
) ENGINE=InnoDB AUTO_INCREMENT=21 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `role_id`, `name`, `email`, `password_hash`, `role`, `phone`, `status`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 1, 'GlobeTrek Admin', 'admin@globetrek.com', '$2y$10$WVLoBVIHjx9EeqfaHEK6keaemHMxfrq0OO565dsqPMgcMAvqBSnsu', 'customer', '+18005558735', 'active', '2026-06-14 15:53:52', '2026-06-14 17:17:21', NULL),
(2, 2, 'Elena Rostova', 'elena@globetrek.com', '$2y$10$WVLoBVIHjx9EeqfaHEK6keaemHMxfrq0OO565dsqPMgcMAvqBSnsu', 'customer', '+15550198273', 'inactive', '2026-06-14 15:53:52', '2026-06-27 02:23:16', NULL),
(3, 2, 'Kenji Sato', 'kenji@globetrek.com', '$2y$10$WVLoBVIHjx9EeqfaHEK6keaemHMxfrq0OO565dsqPMgcMAvqBSnsu', 'customer', '+819012345678', 'active', '2026-06-14 15:53:52', '2026-06-14 17:17:21', NULL),
(4, 3, 'Sarah Jenkins', 'traveler@globetrek.com', '$2y$10$WVLoBVIHjx9EeqfaHEK6keaemHMxfrq0OO565dsqPMgcMAvqBSnsu', 'customer', '+15550143892', 'active', '2026-06-14 15:53:52', '2026-06-14 17:17:21', NULL),
(5, 3, 'John Doe', 'john.doe@gmail.com', '$2y$10$WVLoBVIHjx9EeqfaHEK6keaemHMxfrq0OO565dsqPMgcMAvqBSnsu', 'customer', '+15550111222', 'active', '2026-06-14 15:53:52', '2026-06-14 17:17:21', NULL),
(6, 3, 'Shadox_a', 'chamindaw@n-able.biz', '$2y$10$4bHw5VO0TaJsFG8MfRJLSeSnGuxTDW2cASU6C9/Dudgf8xHGzMsou', 'customer', NULL, 'inactive', '2026-06-14 17:18:46', '2026-06-26 10:50:09', NULL),
(7, 3, 'Shashi', 'shashitiyaa@gmail.com', '$2y$10$vxjeZsMgmW1wS2x0xluZZOZxV7cQQp21prLWC4vuuxTbBLBnsYyde', 'customer', NULL, 'active', '2026-06-14 18:42:24', '2026-06-14 18:42:24', NULL),
(8, 3, 'thiyani', 'thiyanisumethya104@gmail.com', '$2y$10$IuAWwYig0s3n.jcRAa.K6eSwrZbHnlSy6HVcne/qZfAHJu4va3taC', 'customer', NULL, 'active', '2026-06-18 03:24:38', '2026-06-18 03:24:38', NULL),
(13, 1, 'Admin User', 'admin@globetrek.local', '$2y$10$ftFxLIXJw7wMjBV1RBJseeOvAfXJZZNref2yynPzelwf7dCTgJ8SS', 'customer', NULL, 'active', '2026-06-18 15:01:26', '2026-06-18 15:01:26', NULL),
(14, 2, 'Staff User', 'staff@globetrek.local', '$2y$10$55XM5WIS7fGwjEwoiXqBEOZR/2h7Mwqo.sADpkpkJ3jOEpgEzCyOC', 'customer', NULL, 'active', '2026-06-18 15:01:26', '2026-06-18 15:01:26', NULL),
(15, 3, 'Customer User', 'traveler@globetrek.local', '$2y$10$EkvYQtQzrDEWP84hAsewY.4Dx5wG8hqWYZrMMdPD8QJubC9/D9a6y', 'customer', NULL, 'active', '2026-06-18 15:01:26', '2026-06-18 15:01:26', NULL),
(16, 3, 'vish', 'vishkadilmin.e@gmail.com', '$2y$10$FBDs.BWu9M1vOqfEXe3IBO3mZml2HXFSxCEmBS5w5pfv6cOPJNdCa', 'customer', NULL, 'active', '2026-06-18 16:46:06', '2026-06-18 16:46:06', NULL),
(17, 3, 'susanthi', 'susa@gmail.com', '$2y$10$tzuYFAWO3wg3QHwkbmUUj.BaZw2gSHATlTaSzsqBkGZMnfQAR1ZGm', 'customer', NULL, 'active', '2026-06-25 07:34:34', '2026-06-25 07:34:34', NULL),
(18, 3, 'shanu', 'shanu@gmail.com', '$2y$10$wvM.hy5s5WKDtULFJkhVhOPYN7ZqDDhMcZlFa0eJPV4fW06NQ4fRe', 'customer', NULL, 'active', '2026-06-25 15:22:16', '2026-06-26 10:51:07', NULL),
(19, 2, 'janu', 'janu@gmail.com', '$2y$10$oQOSYSu1jzuE7hI..sD7We3/N9bPpbS3vebAPDSyiEYzKXQG4oquG', 'customer', NULL, 'active', '2026-06-27 03:18:44', '2026-06-27 03:18:44', NULL),
(20, 3, 'sapna', 'sapna@gmail.com', '$2y$10$zT8Ap5PdYvribDTe8T.z7uXHYXmglwWUn5aSPiJPss/HduYPa9w66', 'customer', NULL, 'active', '2026-06-28 20:08:13', '2026-06-28 20:08:13', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `wishlist`
--

DROP TABLE IF EXISTS `wishlist`;
CREATE TABLE IF NOT EXISTS `wishlist` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `package_id` int NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_user_package` (`user_id`,`package_id`),
  KEY `fk_wishlist_packages` (`package_id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `wishlist`
--

INSERT INTO `wishlist` (`id`, `user_id`, `package_id`, `created_at`) VALUES
(1, 17, 22, '2026-06-27 07:19:59'),
(3, 18, 21, '2026-06-28 12:40:29');

-- --------------------------------------------------------

--
-- Table structure for table `wishlists`
--

DROP TABLE IF EXISTS `wishlists`;
CREATE TABLE IF NOT EXISTS `wishlists` (
  `user_id` int NOT NULL,
  `package_id` int NOT NULL,
  PRIMARY KEY (`user_id`,`package_id`),
  KEY `package_id` (`package_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD CONSTRAINT `fk_activity_users` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `bookings`
--
ALTER TABLE `bookings`
  ADD CONSTRAINT `fk_bookings_packages` FOREIGN KEY (`package_id`) REFERENCES `tour_packages` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_bookings_users` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `booking_transport`
--
ALTER TABLE `booking_transport`
  ADD CONSTRAINT `fk_bt_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_bt_transport` FOREIGN KEY (`transport_id`) REFERENCES `transport_services` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Constraints for table `booking_travelers`
--
ALTER TABLE `booking_travelers`
  ADD CONSTRAINT `fk_travelers_bookings` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `inquiries`
--
ALTER TABLE `inquiries`
  ADD CONSTRAINT `fk_inquiries_users` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `invoices`
--
ALTER TABLE `invoices`
  ADD CONSTRAINT `fk_invoices_bookings` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `fk_notifications_users` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `fk_payments_bookings` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `reviews`
--
ALTER TABLE `reviews`
  ADD CONSTRAINT `fk_reviews_packages` FOREIGN KEY (`package_id`) REFERENCES `tour_packages` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_reviews_users` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `tour_assignments`
--
ALTER TABLE `tour_assignments`
  ADD CONSTRAINT `fk_assignments_bookings` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_assignments_guides` FOREIGN KEY (`guide_id`) REFERENCES `travel_guides` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `tour_packages`
--
ALTER TABLE `tour_packages`
  ADD CONSTRAINT `fk_packages_categories` FOREIGN KEY (`category_id`) REFERENCES `package_categories` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_packages_destinations` FOREIGN KEY (`destination_id`) REFERENCES `destinations` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Constraints for table `travel_guides`
--
ALTER TABLE `travel_guides`
  ADD CONSTRAINT `fk_guides_users` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `fk_users_roles` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Constraints for table `wishlist`
--
ALTER TABLE `wishlist`
  ADD CONSTRAINT `fk_wishlist_packages` FOREIGN KEY (`package_id`) REFERENCES `tour_packages` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_wishlist_users` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `wishlists`
--
ALTER TABLE `wishlists`
  ADD CONSTRAINT `wishlists_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `wishlists_ibfk_2` FOREIGN KEY (`package_id`) REFERENCES `packages` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
