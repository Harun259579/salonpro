-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Sep 30, 2025 at 01:06 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.1.25

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `salonpro_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `appointments`
--

CREATE TABLE `appointments` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `service_id` int(11) DEFAULT NULL,
  `package_id` int(11) DEFAULT NULL,
  `date` date NOT NULL,
  `time` time NOT NULL,
  `status` enum('pending','confirmed','done') NOT NULL DEFAULT 'pending',
  `amount` decimal(10,2) DEFAULT NULL,
  `order_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `item_type` enum('service','package') NOT NULL DEFAULT 'service'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `appointments`
--

INSERT INTO `appointments` (`id`, `user_id`, `service_id`, `package_id`, `date`, `time`, `status`, `amount`, `order_id`, `created_at`, `item_type`) VALUES
(1, 4, 1, NULL, '2025-09-10', '09:00:00', 'done', NULL, NULL, '2025-09-09 11:34:09', 'service'),
(3, 5, 10, NULL, '2025-09-18', '12:40:00', 'done', NULL, NULL, '2025-09-12 16:40:39', 'service'),
(6, 3, NULL, 1, '2025-09-19', '13:06:00', 'confirmed', NULL, NULL, '2025-09-18 04:03:49', 'package'),
(9, 4, NULL, 1, '2025-09-22', '18:40:00', 'done', NULL, NULL, '2025-09-21 08:39:22', 'package'),
(10, 6, NULL, 4, '2025-09-23', '18:10:00', 'confirmed', NULL, NULL, '2025-09-21 09:05:41', 'package'),
(12, 7, NULL, 1, '2025-09-30', '13:06:00', 'done', 15000.00, 33, '2025-09-26 19:06:06', 'package'),
(14, 8, 17, NULL, '2025-09-29', '14:00:00', 'done', 700.00, 32, '2025-09-27 06:56:40', 'service'),
(16, 9, NULL, 5, '2025-09-29', '12:15:00', 'done', 4000.00, 29, '2025-09-29 06:15:59', 'package'),
(17, 9, 3, NULL, '2025-09-29', '16:30:00', 'done', 1200.00, 30, '2025-09-29 10:31:37', 'service'),
(18, 10, NULL, 6, '2025-09-30', '17:50:00', 'confirmed', NULL, NULL, '2025-09-29 11:50:08', 'package'),
(19, 12, 2, NULL, '2025-09-30', '15:30:00', 'confirmed', NULL, NULL, '2025-09-30 09:36:21', 'service');

-- --------------------------------------------------------

--
-- Table structure for table `cart`
--

CREATE TABLE `cart` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `cart`
--

INSERT INTO `cart` (`id`, `user_id`, `product_id`, `quantity`, `created_at`) VALUES
(1, 4, 12, 1, '2025-09-23 04:07:08'),
(2, 12, 1, 1, '2025-09-30 09:40:09'),
(3, 12, 3, 1, '2025-09-30 09:40:09'),
(4, 12, 10, 1, '2025-09-30 09:40:09');

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(120) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`) VALUES
(4, 'Fragrance'),
(2, 'Hair Care'),
(3, 'Makeup'),
(1, 'Skincare'),
(5, 'Tools');

-- --------------------------------------------------------

--
-- Table structure for table `comments`
--

CREATE TABLE `comments` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `content` text NOT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `admin_reply` text DEFAULT NULL,
  `replied_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `contacts`
--

CREATE TABLE `contacts` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `message` text NOT NULL,
  `reply` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `replied_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `coupons`
--

CREATE TABLE `coupons` (
  `id` int(11) NOT NULL,
  `code` varchar(40) NOT NULL,
  `type` enum('percent','fixed') NOT NULL DEFAULT 'percent',
  `amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `min_order` decimal(10,2) NOT NULL DEFAULT 0.00,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `expires_at` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `coupons`
--

INSERT INTO `coupons` (`id`, `code`, `type`, `amount`, `min_order`, `active`, `expires_at`) VALUES
(1, 'WELCOME10', 'percent', 20.00, 200.00, 1, NULL),
(2, 'SAVE5', 'fixed', 50.00, 1000.00, 1, '2025-12-02');

-- --------------------------------------------------------

--
-- Table structure for table `delivery_men`
--

CREATE TABLE `delivery_men` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `delivery_men`
--

INSERT INTO `delivery_men` (`id`, `name`, `email`, `phone`, `status`, `created_at`) VALUES
(3, 'Redwaan', 'red78@gmail.com', '09876543235', 'active', '2025-09-23 05:40:21'),
(4, 'Fayjan', 'fayj564@gmail.com', '8765432567', 'active', '2025-09-23 05:40:58'),
(5, 'Jaber', 'jaber45@gmail.com', '8765456876', 'inactive', '2025-09-23 05:41:21');

-- --------------------------------------------------------

--
-- Table structure for table `footer`
--

CREATE TABLE `footer` (
  `id` int(11) NOT NULL,
  `type` enum('about','link','contact','social','newsletter') NOT NULL,
  `title` varchar(255) DEFAULT NULL,
  `label` varchar(255) DEFAULT NULL,
  `value` text DEFAULT NULL,
  `url` varchar(255) DEFAULT NULL,
  `icon_class` varchar(255) DEFAULT NULL,
  `order_num` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `footer`
--

INSERT INTO `footer` (`id`, `type`, `title`, `label`, `value`, `url`, `icon_class`, `order_num`) VALUES
(1, 'about', 'jhthf', 'tyfngbf', 'fyfxvd', 'fbvdcx', 'fvdcxz', 0);

-- --------------------------------------------------------

--
-- Table structure for table `messages`
--

CREATE TABLE `messages` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `message` text NOT NULL,
  `reply` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `replied_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `type` varchar(50) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp(),
  `reply` text DEFAULT NULL,
  `replied_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `type`, `message`, `is_read`, `created_at`, `reply`, `replied_at`) VALUES
(1, NULL, 'contact', 'i want to know can i come after 10:00 pm?', 1, '2025-09-12 22:07:07', 'no , we close it at 10:00', '2025-09-12 22:09:41'),
(4, NULL, 'contact', 'i want to come friday', 0, '2025-09-18 10:12:03', NULL, NULL),
(7, NULL, 'contact', 'i am satisfied with ur services..', 0, '2025-09-18 10:14:21', NULL, NULL),
(8, 10, 'contact', 'Great service.', 0, '2025-09-29 16:13:19', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `discount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `method` enum('cod','pickup') NOT NULL DEFAULT 'cod',
  `status` enum('placed','processing','shipped','completed','cancelled') DEFAULT 'placed',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `delivery_type` enum('home','pickup') NOT NULL DEFAULT 'pickup',
  `delivery_charge` decimal(10,2) NOT NULL DEFAULT 0.00,
  `address` text DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `total` decimal(10,2) NOT NULL DEFAULT 0.00,
  `coupon_code` varchar(50) DEFAULT NULL,
  `delivery_man_id` int(10) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `user_id`, `total_amount`, `discount`, `method`, `status`, `created_at`, `delivery_type`, `delivery_charge`, `address`, `phone`, `total`, `coupon_code`, `delivery_man_id`) VALUES
(14, 5, 3700.00, 900.00, 'cod', 'completed', '2025-09-17 22:15:07', '', 100.00, 'mirpur', '0897865734232', 4500.00, 'WELCOME10', NULL),
(20, 3, 1750.00, 50.00, 'cod', 'placed', '2025-09-18 04:09:09', '', 100.00, 'gulshan', '98654321`', 1700.00, 'SAVE5', NULL),
(21, 4, 4420.00, 1080.00, 'cod', 'completed', '2025-09-20 11:15:10', '', 100.00, 'ht', '978757558', 5400.00, 'WELCOME10', 4),
(22, 6, 5400.00, 0.00, 'cod', 'completed', '2025-09-20 11:26:54', 'pickup', 0.00, '', '', 5400.00, '', NULL),
(24, 4, 9380.00, 2320.00, 'cod', 'completed', '2025-09-23 04:09:37', '', 100.00, 'DOHS', '09875643321', 11600.00, 'WELCOME10', NULL),
(25, 7, 4980.00, 1220.00, 'cod', '', '2025-09-26 19:51:52', '', 100.00, 'keraniganj', '09857655', 6100.00, 'WELCOME10', NULL),
(27, 8, 2950.00, 50.00, 'cod', 'completed', '2025-09-27 06:56:14', 'pickup', 0.00, '', '', 3000.00, 'SAVE5', NULL),
(28, 9, 4000.00, 0.00, 'cod', 'placed', '2025-09-29 05:30:00', 'pickup', 0.00, NULL, NULL, 0.00, NULL, NULL),
(29, 9, 4000.00, 0.00, 'cod', 'completed', '2025-09-29 06:15:00', 'pickup', 0.00, NULL, NULL, 0.00, NULL, NULL),
(30, 9, 1200.00, 0.00, 'cod', 'completed', '2025-09-29 10:30:00', 'pickup', 0.00, NULL, NULL, 0.00, NULL, NULL),
(31, 10, 7380.00, 1820.00, 'cod', 'completed', '2025-09-29 11:37:11', '', 100.00, 'gulshan', '974554456', 9100.00, 'WELCOME10', NULL),
(32, 8, 700.00, 0.00, 'cod', 'placed', '2025-09-29 08:00:00', 'pickup', 0.00, NULL, NULL, 0.00, NULL, NULL),
(33, 7, 15000.00, 0.00, 'cod', 'placed', '2025-09-30 07:06:00', 'pickup', 0.00, NULL, NULL, 0.00, NULL, NULL),
(34, 12, 3150.00, 50.00, 'cod', 'completed', '2025-09-30 09:40:59', '', 100.00, 'gulshan', '974554456', 3100.00, 'SAVE5', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `subtotal` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `product_id`, `quantity`, `price`, `subtotal`) VALUES
(1, 5, 8, 1, 3500.00, 3500.00),
(2, 6, 8, 1, 3500.00, 3500.00),
(3, 7, 6, 2, 4500.00, 0.00),
(4, 8, 6, 1, 4500.00, 0.00),
(5, 9, 7, 1, 1900.00, 0.00),
(6, 10, 7, 1, 1900.00, 0.00),
(7, 11, 8, 1, 3500.00, 0.00),
(8, 12, 8, 1, 3500.00, 0.00),
(9, 13, 5, 1, 1700.00, 0.00),
(10, 14, 6, 1, 4500.00, 0.00),
(11, 15, 6, 1, 4500.00, 0.00),
(12, 16, 6, 1, 4500.00, 0.00),
(13, 17, 7, 1, 1900.00, 0.00),
(14, 18, 8, 1, 3500.00, 0.00),
(15, 19, 3, 1, 3500.00, 0.00),
(16, 20, 5, 1, 1700.00, 0.00),
(17, 21, 8, 1, 3500.00, 0.00),
(18, 21, 7, 1, 1900.00, 0.00),
(19, 22, 8, 1, 3500.00, 0.00),
(20, 22, 7, 1, 1900.00, 0.00),
(21, 23, 8, 1, 3500.00, 0.00),
(22, 24, 13, 1, 600.00, 0.00),
(23, 24, 12, 3, 2500.00, 0.00),
(24, 24, 8, 1, 3500.00, 0.00),
(25, 25, 13, 1, 600.00, 0.00),
(26, 25, 12, 1, 2500.00, 0.00),
(27, 25, 11, 1, 3000.00, 0.00),
(28, 26, 8, 1, 3500.00, 0.00),
(29, 27, 11, 1, 3000.00, 0.00),
(30, 31, 13, 1, 600.00, 0.00),
(31, 31, 12, 1, 2500.00, 0.00),
(32, 31, 11, 2, 3000.00, 0.00),
(33, 34, 13, 1, 600.00, 0.00),
(34, 34, 12, 1, 2500.00, 0.00);

-- --------------------------------------------------------

--
-- Table structure for table `packages`
--

CREATE TABLE `packages` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `duration` varchar(100) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `packages`
--

INSERT INTO `packages` (`id`, `name`, `description`, `price`, `duration`, `image`, `status`, `created_at`) VALUES
(1, 'Bridal Glow Package', 'A complete bridal care package including facial, hair spa, manicure, and pedicure.', 15000.00, '4 hours', '1757486396_68c11d3cc99a2.jpg', 'active', '2025-09-04 04:18:14'),
(3, 'Relax & Rejuvenate', 'Includes full body massage, aromatherapy, and detox facial for complete relaxation.', 7000.00, '3 hours', '1757486693_68c11e65aea70.jpg', 'active', '2025-09-04 04:18:14'),
(4, 'Party Ready Package', 'Quick makeover with hairstyle, makeup, and nail art to get you party-ready.', 15000.00, '3.5 hours', '1757486631_68c11e27ce916.jpg', 'active', '2025-09-04 04:18:14'),
(5, 'Royal Hair Care', 'Deep conditioning, scalp treatment, haircut, and styling with premium products.', 4000.00, '2 hours', '1757486478_68c11d8e4d055.jpg', 'active', '2025-09-04 04:18:14'),
(6, 'Skin Revitalizer', 'Anti-aging facial, exfoliation, and gold mask treatment for radiant skin.', 3000.00, '2 hours', '1757486266_68c11cbae7425.jpg', 'active', '2025-09-04 04:18:14'),
(8, 'Bridal Makeup Package ', 'Whole bridal package', 20000.00, '4 hours', '1758455800_images (1).jpg', 'active', '2025-09-21 11:56:40');

-- --------------------------------------------------------

--
-- Table structure for table `package_appointments`
--

CREATE TABLE `package_appointments` (
  `id` int(11) NOT NULL,
  `package_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `appointment_date` date NOT NULL,
  `note` text DEFAULT NULL,
  `created_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `package_appointments`
--

INSERT INTO `package_appointments` (`id`, `package_id`, `name`, `phone`, `appointment_date`, `note`, `created_at`) VALUES
(1, 8, 'Jenny Khan', '6250589692559*2', '2025-09-29', 'mkooijokmmp,o,', '2025-09-29 17:52:33');

-- --------------------------------------------------------

--
-- Table structure for table `package_bookings`
--

CREATE TABLE `package_bookings` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `package_id` int(11) NOT NULL,
  `booking_date` date NOT NULL,
  `booking_time` time NOT NULL,
  `status` enum('pending','confirmed','completed','cancelled') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `name` varchar(150) NOT NULL,
  `category_id` int(11) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `image` varchar(255) DEFAULT NULL,
  `stock` int(10) UNSIGNED DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `name`, `category_id`, `price`, `created_at`, `image`, `stock`) VALUES
(1, 'Hydrating Cleanser', 1, 2400.00, '2025-09-02 18:05:48', '68c11f1e86f0c.jpg', 59),
(2, 'Vitamin C Serum', 1, 2300.00, '2025-09-02 18:05:48', '68c11f4016efd.jpg', 58),
(3, 'Nourishing Shampoo', 2, 3500.00, '2025-09-02 18:05:48', '68c11f5471cac.jpg', 63),
(4, 'SunScreen', 1, 1700.00, '2025-09-02 18:05:48', '68c44b390a4f3.jpg', 40),
(5, 'Matte Lipstick', 3, 1700.00, '2025-09-02 18:05:48', '68c11f663220a.jpg', 120),
(6, 'Liquid Foundation', 3, 4500.00, '2025-09-02 18:05:48', '68c11f75ae39c.jpg', 30),
(7, 'Cleaning Gel', 4, 1900.00, '2025-09-02 18:05:48', '68c11f93b747e.jpg', 59),
(8, 'Facial Roller', 5, 3500.00, '2025-09-02 18:05:48', '68c11f04070e5.jpg', 44),
(10, 'Hair Massager', 2, 1000.00, '2025-09-21 12:31:38', '68cff02a20681.jpeg', 70),
(11, 'Black heads remover', 5, 3000.00, '2025-09-21 12:32:15', '68cff04fe33ef.jpg', 66),
(12, 'Dark circle removal cream', 1, 2500.00, '2025-09-21 12:32:46', '68cff0a7ddbaa.jpg', 35),
(13, 'Face mask ', 1, 600.00, '2025-09-21 12:35:11', '68cff0ffaed4f.jpg', 73);

-- --------------------------------------------------------

--
-- Table structure for table `services`
--

CREATE TABLE `services` (
  `id` int(11) NOT NULL,
  `name` varchar(120) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `image` varchar(255) DEFAULT NULL,
  `currency` varchar(10) NOT NULL DEFAULT 'BDT'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `services`
--

INSERT INTO `services` (`id`, `name`, `description`, `price`, `image`, `currency`) VALUES
(1, 'Basic Facial', 'Cleansing, exfoliation, and hydration', 1200.00, '1757483075_d04c577ba600.jpg', 'BDT'),
(2, 'Haircut & Style', 'Cut, wash & blow-dry', 2500.00, '1757483050_c72d65408623.jpg', 'BDT'),
(3, 'Manicure', 'Classic manicure with polish', 1200.00, '1757483026_ad43c69b34bb.jpg', 'BDT'),
(4, 'Pedicure', 'Relaxing pedicure', 1200.00, '1757482917_9db3648ecbf5.jpg', 'BDT'),
(7, 'Bengali Bride Makeover', 'Occasion makeup', 10000.00, '1757482823_68c10f4724e90.jpg', 'BDT'),
(8, 'Modern Bride Makeover', 'Occasion makeup', 8000.00, '1757483113_68c11069cf32e.jpg', 'BDT'),
(9, 'Pakistani Bride Makeover', 'Occasion makeup', 10000.00, '1757483158_68c11096bea7b.jpg', 'BDT'),
(10, 'Hair Style for Occasion', 'Great in Look', 800.00, '1757483194_68c110bae4807.jpg', 'BDT'),
(11, 'Regular Hair Cut', 'Depends on hair, starts with 250', 300.00, '1758454484_68cfe2d471f8e.jpg', 'BDT'),
(12, 'Pearl Facial', 'Mainly good for acne prone skin', 1600.00, '1758454554_68cfe31ad367a.jpg', 'BDT'),
(13, 'Gold Facial', 'For glowy bright skin', 1500.00, '1758454672_68cfe3906b191.jpg', 'BDT'),
(14, 'Hydra Facial', 'Good for dry skin', 1850.00, '1758454735_68cfe3cf383a2.webp', 'BDT'),
(15, 'Hair straightening', 'Depends on hair length,starts with 4500', 5500.00, '1758454829_68cfe42d3fb40.webp', 'BDT'),
(16, 'Hair Curl', 'Depends on hair,starts with 5000', 6000.00, '1758455023_68cfe4ef533ba.jpg', 'BDT'),
(17, 'Face and neck Massage', 'You can add your hand or foot massage for that each massage 300 will increase', 700.00, '1758455283_68cfe5f371acc.avif', 'BDT'),
(18, 'Hair Style for occasion like Wedding', 'Looks Good in long hair', 1300.00, '1758455457_68cfe6a165067.jpg', 'BDT'),
(19, 'Hair style for Party', 'Good for reception look and other party', 1200.00, '1758455621_68cfe74557609.jpg', 'BDT');

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

CREATE TABLE `settings` (
  `key` varchar(100) NOT NULL,
  `value` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `settings`
--

INSERT INTO `settings` (`key`, `value`) VALUES
('address', 'Road-3, Gulshan-1 , Dhaka'),
('currency', 'TK'),
('currency_position', 'before'),
('email', 'blossom_yum23@gmail.com'),
('facebook', 'https://facebook.com/blossom'),
('favicon', 'favicon.png'),
('footer_text', 'Sanctuary of style & relaxation.'),
('instagram', 'https://instagram.com/blossom'),
('map_enabled', '1'),
('map_zoom', '18'),
('phone', '01703990173'),
('primary_color', '#8f1eae'),
('salon_name', 'Blossom'),
('secondary_color', '#000000'),
('tax_percent', '0'),
('theme', 'light'),
('twitter', 'https://twitter.com/blossom'),
('working_hours', '');

-- --------------------------------------------------------

--
-- Table structure for table `staff`
--

CREATE TABLE `staff` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `role` varchar(100) NOT NULL,
  `image` varchar(255) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `staff`
--

INSERT INTO `staff` (`id`, `name`, `email`, `phone`, `role`, `image`, `created_at`) VALUES
(2, 'Sabina', 'sabina34@gmail.com', '0124367586', 'jr. Hair styler ', '68c44e71bcd98.jpg', '2025-09-12 22:46:41'),
(4, 'habiba', 'habiba45@gmail.com', '025758899', 'Sr. Makeup Artist', '68c44f4f87385.jpeg', '2025-09-12 22:50:23'),
(5, 'Jamila', 'jam34@gmail.com', '098765432', 'Makeup Artist', '68d77ca4b99f6.jpg', '2025-09-27 11:56:52'),
(6, 'Renu', 'renu453@gmail.com', '9876523456', 'Sr. Hair Stylter', '68d77cf30f90d.jpeg', '2025-09-27 11:58:11'),
(7, 'Anjuman', 'anj873$@gmail.com', '0654388439', 'Receptionist', NULL, '2025-09-27 12:00:37');

-- --------------------------------------------------------

--
-- Table structure for table `stock_history`
--

CREATE TABLE `stock_history` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `type` enum('manual_add','manual_subtract','order') NOT NULL,
  `note` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `change_quantity` int(11) NOT NULL DEFAULT 0,
  `action_type` varchar(50) NOT NULL DEFAULT 'manual'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `stock_history`
--

INSERT INTO `stock_history` (`id`, `product_id`, `quantity`, `type`, `note`, `created_at`, `change_quantity`, `action_type`) VALUES
(2, 13, 0, 'manual_add', NULL, '2025-09-23 04:50:00', 70, 'add'),
(3, 12, 0, 'manual_add', NULL, '2025-09-23 04:50:11', 35, 'add'),
(4, 8, 0, 'manual_add', NULL, '2025-09-23 04:50:20', 45, 'add'),
(5, 5, 0, 'manual_add', NULL, '2025-09-23 04:50:27', 130, 'add'),
(6, 4, 0, 'manual_add', NULL, '2025-09-23 04:50:36', 40, 'add'),
(7, 7, 0, 'manual_add', NULL, '2025-09-23 04:51:00', 60, 'add'),
(8, 6, 0, 'manual_add', NULL, '2025-09-23 04:51:09', 30, 'add'),
(9, 2, 0, 'manual_add', NULL, '2025-09-23 04:51:17', 58, 'add'),
(10, 1, 0, 'manual_add', NULL, '2025-09-23 04:51:26', 59, 'add'),
(11, 10, 0, 'manual_add', NULL, '2025-09-23 04:52:19', 70, 'add'),
(12, 3, 0, 'manual_add', NULL, '2025-09-23 04:52:28', 65, 'add'),
(14, 11, 0, 'manual_add', NULL, '2025-09-23 05:54:07', -2, 'manual_sale'),
(15, 13, 0, 'manual_add', NULL, '2025-09-23 05:54:42', -2, 'manual_sale'),
(16, 13, 0, 'manual_add', NULL, '2025-09-23 05:59:23', 5, 'added'),
(17, 5, 0, 'manual_add', NULL, '2025-09-30 07:32:16', -10, 'manual_sale'),
(18, 3, 0, 'manual_add', NULL, '2025-09-30 07:33:22', -2, 'manual_sale');

-- --------------------------------------------------------

--
-- Table structure for table `ticker_messages`
--

CREATE TABLE `ticker_messages` (
  `id` int(11) NOT NULL,
  `message` varchar(255) NOT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('customer','admin') DEFAULT 'customer',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `phone`, `password_hash`, `role`, `created_at`) VALUES
(1, 'Admin', 'admin@salonpro.local', NULL, '$2b$12$b0Eem8iPiIcPMID9M.21TeUoKiAAOFDIIbDOFUBBGontrF1N8g0w.', 'admin', '2025-09-02 18:05:48'),
(3, 'juhi', 'juhi123@gmail.com', NULL, '$2y$10$kaLg2VeGbQt46WQu1sTFc.Zrs3zqfv4mD3UfIFI8keZX0KCjgGnZe', 'customer', '2025-09-09 06:07:03'),
(4, 'awai', 'awai346@gmail.com', NULL, '$2y$10$zprlC0kO9bUyWwMCtff2AuIz3/p.7EemXCC9nLaqhTwRq2T1m0yN2', 'customer', '2025-09-09 07:12:22'),
(5, 'koli', 'koli43@gmai.com', NULL, '$2y$10$zv3h1U5HHYr/1M2MmshsXeeAr1leWmxWz.Yo.jUuOMo8YaAI8VnQK', 'customer', '2025-09-12 16:39:52'),
(6, 'mira pato', 'mira234@gmail.com', NULL, '$2y$10$60jW7jsJCoQ1uOIaBg/LqejgkuXvSGliPH7HnEUWTfWc0F.ltn9BS', 'customer', '2025-09-20 11:26:20'),
(7, 'anu', 'anu12@gmail.com', NULL, '$2y$10$UzT2iNVtykoEi2QzRPXar.iRJ1Hu/vsfRh4irRvusChs3ohJRw5ny', 'customer', '2025-09-26 19:05:13'),
(8, 'jubira', 'jubira23@gmail.com', NULL, '$2y$10$AduCL.ooofhuCc28vImjo.cSPiJxstqLGA767ShKeXQTiKmcYmQH.', 'customer', '2025-09-27 06:55:44'),
(9, 'Walk-in Customer', 'walkin@local', NULL, '', 'customer', '2025-09-29 06:14:56'),
(10, 'Jenny Khan', 'jk67hu@gmail.com', NULL, '$2y$10$OFxKzftLhrMTkhzoNZ0M6ORJ.gPwhz8VxR0grosRS1wnKmKNUcwxm', 'customer', '2025-09-29 10:07:15'),
(11, 'huma', 'huma32@gmail.com', NULL, '$2y$10$siNGSTZHhv8wIDOaPy418O8DqB54c8f5PhCoTgGwPLnw6mM0Z855C', 'customer', '2025-09-29 11:55:24'),
(12, 'gimmy', 'gimmy234@gmail.com', NULL, '$2y$10$vwnIenlvOsiV7tKkn0DET.Q1h5n0fABjkScK8eb52NRRDWWQKHLeS', 'customer', '2025-09-30 09:22:15');

-- --------------------------------------------------------

--
-- Table structure for table `wishlist`
--

CREATE TABLE `wishlist` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `wishlist`
--

INSERT INTO `wishlist` (`id`, `user_id`, `product_id`, `created_at`) VALUES
(1, 4, 13, '2025-09-23 03:52:52'),
(3, 7, 13, '2025-09-26 19:05:34'),
(4, 1, 13, '2025-09-26 20:06:02'),
(5, 8, 11, '2025-09-27 06:55:54'),
(6, 12, 13, '2025-09-30 09:39:40');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `appointments`
--
ALTER TABLE `appointments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `service_id` (`service_id`);

--
-- Indexes for table `cart`
--
ALTER TABLE `cart`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_product_unique` (`user_id`,`product_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `comments`
--
ALTER TABLE `comments`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `contacts`
--
ALTER TABLE `contacts`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `coupons`
--
ALTER TABLE `coupons`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code` (`code`);

--
-- Indexes for table `delivery_men`
--
ALTER TABLE `delivery_men`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `footer`
--
ALTER TABLE `footer`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `packages`
--
ALTER TABLE `packages`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `package_appointments`
--
ALTER TABLE `package_appointments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `package_id` (`package_id`);

--
-- Indexes for table `package_bookings`
--
ALTER TABLE `package_bookings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `package_id` (`package_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD KEY `category_id` (`category_id`);

--
-- Indexes for table `services`
--
ALTER TABLE `services`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`key`);

--
-- Indexes for table `staff`
--
ALTER TABLE `staff`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `stock_history`
--
ALTER TABLE `stock_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `ticker_messages`
--
ALTER TABLE `ticker_messages`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `wishlist`
--
ALTER TABLE `wishlist`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`,`product_id`),
  ADD KEY `product_id` (`product_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `appointments`
--
ALTER TABLE `appointments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `cart`
--
ALTER TABLE `cart`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `comments`
--
ALTER TABLE `comments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `contacts`
--
ALTER TABLE `contacts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `coupons`
--
ALTER TABLE `coupons`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `delivery_men`
--
ALTER TABLE `delivery_men`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `footer`
--
ALTER TABLE `footer`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `messages`
--
ALTER TABLE `messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=35;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=35;

--
-- AUTO_INCREMENT for table `packages`
--
ALTER TABLE `packages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `package_appointments`
--
ALTER TABLE `package_appointments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `package_bookings`
--
ALTER TABLE `package_bookings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `services`
--
ALTER TABLE `services`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `staff`
--
ALTER TABLE `staff`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `stock_history`
--
ALTER TABLE `stock_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `ticker_messages`
--
ALTER TABLE `ticker_messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `wishlist`
--
ALTER TABLE `wishlist`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `appointments`
--
ALTER TABLE `appointments`
  ADD CONSTRAINT `appointments_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `appointments_ibfk_2` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`);

--
-- Constraints for table `cart`
--
ALTER TABLE `cart`
  ADD CONSTRAINT `cart_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `cart_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `messages`
--
ALTER TABLE `messages`
  ADD CONSTRAINT `messages_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `package_appointments`
--
ALTER TABLE `package_appointments`
  ADD CONSTRAINT `package_appointments_ibfk_1` FOREIGN KEY (`package_id`) REFERENCES `packages` (`id`);

--
-- Constraints for table `package_bookings`
--
ALTER TABLE `package_bookings`
  ADD CONSTRAINT `package_bookings_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `package_bookings_ibfk_2` FOREIGN KEY (`package_id`) REFERENCES `packages` (`id`);

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `products_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`);

--
-- Constraints for table `stock_history`
--
ALTER TABLE `stock_history`
  ADD CONSTRAINT `stock_history_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `wishlist`
--
ALTER TABLE `wishlist`
  ADD CONSTRAINT `wishlist_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `wishlist_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
