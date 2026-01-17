-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jan 16, 2026 at 01:48 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `samadhan_erp_db_2026`
--

-- --------------------------------------------------------

--
-- Table structure for table `designation_listing`
--

CREATE TABLE `designation_listing` (
  `designation_id` int(11) NOT NULL,
  `designation_name` varchar(50) NOT NULL,
  `designation_slug` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `designation_listing`
--

INSERT INTO `designation_listing` (`designation_id`, `designation_name`, `designation_slug`) VALUES
(1, 'Accountant', 'accountant'),
(2, 'App Developer', 'app-developer'),
(3, 'Web Developer', 'web-developer'),
(4, 'Programmer', 'programmer'),
(5, 'Frontend Developer', 'frontend-developer');

-- --------------------------------------------------------

--
-- Table structure for table `employees`
--

CREATE TABLE `employees` (
  `employee_id` bigint(20) NOT NULL,
  `role_id` int(11) NOT NULL,
  `designation_id` int(11) NOT NULL,
  `employee_code` varchar(50) NOT NULL,
  `salutation` varchar(10) NOT NULL,
  `first_name` varchar(100) DEFAULT NULL,
  `last_name` varchar(100) NOT NULL,
  `gender` enum('Male','Female','Other') DEFAULT NULL,
  `primary_email` varchar(150) DEFAULT NULL,
  `alternate_email` varchar(150) DEFAULT NULL,
  `primary_phone` varchar(20) DEFAULT NULL,
  `alternate_phone` varchar(20) DEFAULT NULL,
  `date_of_birth` date DEFAULT NULL,
  `joined_on` date DEFAULT NULL,
  `pan` varchar(20) DEFAULT NULL,
  `aadhar` varchar(20) DEFAULT NULL,
  `voter_id` varchar(20) DEFAULT NULL,
  `father_name` varchar(150) DEFAULT NULL,
  `mother_name` varchar(150) DEFAULT NULL,
  `emergency_contact_name` varchar(150) DEFAULT NULL,
  `emergency_contact_phone` varchar(20) DEFAULT NULL,
  `enrollment_type` enum('Intern','Trainee','Probational','Permanent','Associate') NOT NULL,
  `employment_status` varchar(50) DEFAULT 'Joined',
  `notes` text DEFAULT NULL,
  `employee_image` varchar(255) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `password_view` varchar(50) NOT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `redirect_url` varchar(255) DEFAULT 'dashboard'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `employees`
--

INSERT INTO `employees` (`employee_id`, `role_id`, `designation_id`, `employee_code`, `salutation`, `first_name`, `last_name`, `gender`, `primary_email`, `alternate_email`, `primary_phone`, `alternate_phone`, `date_of_birth`, `joined_on`, `pan`, `aadhar`, `voter_id`, `father_name`, `mother_name`, `emergency_contact_name`, `emergency_contact_phone`, `enrollment_type`, `employment_status`, `notes`, `employee_image`, `password`, `password_view`, `remember_token`, `is_active`, `created_at`, `updated_at`, `redirect_url`) VALUES
(1, 2, 3, 'EMP-0001', 'Mr.', 'Soumodeep', 'Mondal', 'Male', 'soumo@gmail.com', 'skc@gmail.com', '785988474', '785988474', '2019-01-28', '2026-01-12', 'AADCS7369C', '3434343466', '23323233', 'Michael Doe', 'JANE DOE', '232244', '545454545', 'Permanent', 'Hired', 'yrdgdgddffefsef', '1768388816_Screenshot 2026-01-14 163642.jpg', '$2y$10$YrFrne5TDP7lbddkESbce.ruEESxY52xFV9PZ1tcWtj48QYcKP5i6', 'superadmin', NULL, 1, '2026-01-12 07:01:36', '2026-01-15 13:29:30', 'dashboard'),
(2, 5, 2, 'EMP-0002', 'Mr.', 'Prabir Kumar', 'Jana', 'Male', 'prabir@gmail.com', 'prabir_alt@gmail.com', '785988474', '34456666', '2026-01-12', '2026-01-13', 'AADCS7369C', '3434343466', '23323233', 'MICHAEL DOE', 'JANE DOE', '232244', '5454545666', 'Intern', 'Hired', 'yrthfhbfbnf', '1768389933_Screenshot 2026-01-14 163332.jpg', '$2y$10$sG/LNXzV5IajRz4hVQFm0.SAnRL2lFb.S/qmFlxwfqtMAUUn3qFvi', 'admin', NULL, 1, '2026-01-12 08:59:05', '2026-01-15 09:53:41', 'vendors'),
(3, 4, 2, 'EMP-0003', 'Mr.', 'Soumojit', 'Khan', 'Male', 'soumojit@gmail.com', 'soumojit_alt@gmail.com', '785988474', '5454677888', '2026-01-14', '2026-01-14', 'AADCS7369C', '3434343466', '23323233', 'MICHAEL DOE', ' Rita Kumar Shaw', '2322445555', '77656454545', 'Permanent', 'Hired', '', '1768388762_Screenshot 2026-01-14 163426.jpg', '$2y$10$qMyEP0Tv7KHOafJePUO3j.K0cGvfiunZ144g4bwrgKcsTqWfHXZPu', 'admin', NULL, 1, '2026-01-14 11:06:02', '2026-01-15 09:58:03', 'dashboard'),
(4, 3, 4, 'EMP-0004', 'Mr.', 'Sandip', 'Dalui', 'Male', 'sandip@gmail.com', '', '785988474', '785988474', NULL, NULL, '', '', '', '', '', '', '', 'Permanent', 'Hired', '', '1768390100_490013889_1007024677640838_6004930652252681317_n.jpg', '$2y$10$Bb2onZhal8R7bjiNZ9AO5OpKSc8yRLuPSEAircDgRAtP8zX/08qgC', 'admin', NULL, 1, '2026-01-14 11:28:20', '2026-01-15 09:57:48', 'dashboard'),
(13, 2, 2, 'EMP-0010', 'Mr.', 'Manish', 'Gupta', '', 'manishsbpl.ods@gmail.com', '', '09999999999', '', '2026-01-16', NULL, '', '', '', '', '', '', '', '', 'Hired', '', '1768539299_1768396008_IMG_20260112_100707_576.webp', '$2y$10$sNUJd38NDZykOV5oN6cfkO/DgrKZn3PRDORjzQX0CkeeVb5XtRvu6', '16012026', NULL, 1, '2026-01-16 04:54:59', '2026-01-16 04:55:15', 'dashboard'),
(16, 5, 2, 'EMP-0011', 'Mr.', 'SKC', 'INFOTECH', 'Male', 'skc@gmail.com', 'skc@gmail.com', '32324555', '34456666', '2026-01-16', '2026-01-16', 'AADCS7369C', '3434343466', '23323233', 'MICHAEL DOE', 'Jane Doe', '232244', '5454545666', 'Permanent', 'Hired', 'rgrdgrd', '', '$2y$10$HC34k0BsiEmRPeiednny7OEsHxhnCzNjGN23mBSkGN6Pq2eY8EDhS', '16012026', NULL, 1, '2026-01-16 06:06:27', '2026-01-16 06:18:15', 'dashboard');

-- --------------------------------------------------------

--
-- Table structure for table `employee_addresses`
--

CREATE TABLE `employee_addresses` (
  `employee_addresses_id` bigint(20) NOT NULL,
  `employee_id` bigint(20) NOT NULL,
  `current_street` text DEFAULT NULL,
  `current_city` varchar(100) DEFAULT NULL,
  `current_district` varchar(100) DEFAULT NULL,
  `current_state` varchar(100) DEFAULT NULL,
  `current_country` varchar(100) DEFAULT NULL,
  `current_pincode` varchar(10) DEFAULT NULL,
  `permanent_street` text DEFAULT NULL,
  `permanent_city` varchar(100) DEFAULT NULL,
  `permanent_district` varchar(100) DEFAULT NULL,
  `permanent_state` varchar(100) DEFAULT NULL,
  `permanent_country` varchar(100) DEFAULT NULL,
  `permanent_pincode` varchar(10) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `employee_addresses`
--

INSERT INTO `employee_addresses` (`employee_addresses_id`, `employee_id`, `current_street`, `current_city`, `current_district`, `current_state`, `current_country`, `current_pincode`, `permanent_street`, `permanent_city`, `permanent_district`, `permanent_state`, `permanent_country`, `permanent_pincode`) VALUES
(1, 1, 'Chapadali', 'Barasat', 'S4P', 'WB', 'India', '700124', 'Chapadali', 'Barasat', 'S4P', 'WB', 'India', '700124'),
(2, 2, 'Chapadali', 'Barasat', 'S4P', 'WB', 'India', '700124', 'Chapadali', 'Barasat', 'S4P', 'WB', 'India', '700124'),
(3, 4, '', '', '', '', 'India', '', '', '', '', '', 'India', ''),
(4, 3, '', '', '', '', 'India', '', '', '', '', '', 'India', ''),
(7, 10, 'Chapadali', 'Barasat', 'S4P', 'WB', 'India', '700124', 'Chapadali', 'Barasat', 'S4P', 'WB', 'India', '700124'),
(9, 13, '', '', '', '', 'India', '', '', '', '', '', 'India', ''),
(10, 16, 'Chapadali', 'Barasat', 'S4P', 'WB', 'India', '700124', 'Chapadali', 'Barasat', 'S4P', 'WB', 'India', '700124');

-- --------------------------------------------------------

--
-- Table structure for table `employee_bank_details`
--

CREATE TABLE `employee_bank_details` (
  `id` bigint(20) NOT NULL,
  `employee_id` bigint(20) NOT NULL,
  `bank_name` varchar(150) DEFAULT NULL,
  `branch_name` varchar(150) DEFAULT NULL,
  `ifsc_code` varchar(20) DEFAULT NULL,
  `account_number` varchar(50) DEFAULT NULL,
  `account_type` enum('Savings','Current') DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `employee_bank_details`
--

INSERT INTO `employee_bank_details` (`id`, `employee_id`, `bank_name`, `branch_name`, `ifsc_code`, `account_number`, `account_type`) VALUES
(1, 1, 'STATE BANK OF INDIA', 'DURGAPUR', 'SBIN56589', '149895623233', 'Savings'),
(2, 2, 'BANK OF BARODA', 'Salt Lake Sector 1 Branch', 'SBIN56589', '1234567890', 'Savings'),
(3, 4, '', '', '', '', 'Savings'),
(4, 3, '', '', '', '', 'Savings'),
(7, 10, 'STATE BANK OF INDIA', 'Salt Lake Sector 1 Branch', 'SBIN56589', '12365690', 'Savings'),
(9, 13, '', '', '', '', 'Savings'),
(10, 16, 'STATE BANK OF INDIA', 'Salt Lake Sector 1 Branch', 'UTIB0000301', '12365690', 'Current');

-- --------------------------------------------------------

--
-- Table structure for table `employee_permissions`
--

CREATE TABLE `employee_permissions` (
  `permission_id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `module_slug` varchar(255) NOT NULL,
  `can_view` tinyint(1) DEFAULT 0,
  `can_add` tinyint(1) DEFAULT 0,
  `can_edit` tinyint(1) DEFAULT 0,
  `can_delete` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `goods_received_notes`
--

CREATE TABLE `goods_received_notes` (
  `grn_id` bigint(20) NOT NULL,
  `po_id` bigint(20) NOT NULL,
  `vendor_id` bigint(20) NOT NULL,
  `grn_number` varchar(50) NOT NULL,
  `grn_date` date NOT NULL,
  `challan_no` varchar(100) DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `goods_received_notes`
--

INSERT INTO `goods_received_notes` (`grn_id`, `po_id`, `vendor_id`, `grn_number`, `grn_date`, `challan_no`, `remarks`, `created_at`) VALUES
(2, 6, 2, 'GRN-20260115-003', '2026-01-15', 'GGE54NN55', 'RECEIVED OK', '2026-01-15 05:39:04'),
(3, 5, 2, 'GRN-20260115-589', '2026-01-15', '', '', '2026-01-15 05:42:26'),
(4, 5, 2, 'GRN-20260115-232', '2026-01-15', '', '', '2026-01-15 13:15:52'),
(5, 7, 4, 'GRN-20260116-650', '2026-01-16', 'GGE54NN55', 'hgg', '2026-01-16 06:24:34');

-- --------------------------------------------------------

--
-- Table structure for table `goods_received_note_items`
--

CREATE TABLE `goods_received_note_items` (
  `grn_item_id` bigint(20) NOT NULL,
  `grn_id` bigint(20) NOT NULL,
  `po_item_id` bigint(20) NOT NULL COMMENT 'FK to purchase_order_items.id',
  `item_id` bigint(20) DEFAULT NULL,
  `ordered_qty` decimal(10,2) DEFAULT 0.00,
  `received_qty` decimal(10,2) DEFAULT 0.00,
  `condition_status` varchar(50) DEFAULT 'Good',
  `remarks` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `goods_received_note_items`
--

INSERT INTO `goods_received_note_items` (`grn_item_id`, `grn_id`, `po_item_id`, `item_id`, `ordered_qty`, `received_qty`, `condition_status`, `remarks`) VALUES
(9, 2, 42, 1, 1.00, 1.00, 'Good', 'OK'),
(10, 2, 43, 2, 1.00, 1.00, 'Good', 'OK'),
(11, 2, 44, 3, 1.00, 1.00, 'Good', 'OK'),
(12, 2, 45, 4, 1.00, 1.00, 'Good', 'OK'),
(13, 2, 46, 5, 1.00, 1.00, 'Good', 'OK'),
(14, 2, 47, 6, 1.00, 1.00, 'Good', 'OK'),
(15, 2, 48, 7, 1.00, 1.00, 'Good', 'OK'),
(16, 2, 49, 8, 1.00, 1.00, 'Good', 'OK'),
(17, 3, 24, 1, 1.00, 1.00, 'Damaged', ''),
(18, 4, 24, 1, 1.00, 2.00, 'Good', ''),
(19, 5, 51, 2, 50.00, 40.00, 'Good', '');

-- --------------------------------------------------------

--
-- Table structure for table `items_listing`
--

CREATE TABLE `items_listing` (
  `item_id` int(11) NOT NULL,
  `item_name` varchar(200) DEFAULT NULL,
  `brand` varchar(100) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `stock_keeping_unit` varchar(100) DEFAULT NULL,
  `unit_id` int(11) DEFAULT NULL,
  `mrp` decimal(10,2) DEFAULT NULL,
  `selling_price` decimal(10,2) DEFAULT NULL,
  `create_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `update_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `current_stock` decimal(15,2) DEFAULT 0.00,
  `opening_stock` decimal(15,2) DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `items_listing`
--

INSERT INTO `items_listing` (`item_id`, `item_name`, `brand`, `description`, `stock_keeping_unit`, `unit_id`, `mrp`, `selling_price`, `create_at`, `update_at`, `current_stock`, `opening_stock`) VALUES
(1, 'Commercial Plywood 19mm', 'Greenply', '19mm commercial plywood sheet 8x4', 'PLY-GP-19-001', 1, 3200.00, 2950.00, '2026-01-15 05:26:47', '2026-01-15 05:26:47', 0.00, 0.00),
(2, 'BWP Marine Plywood 18mm', 'Century Ply', 'Waterproof marine plywood 8x4', 'PLY-CP-18-002', 1, 4800.00, 4500.00, '2026-01-15 05:26:47', '2026-01-16 06:24:34', 40.00, 0.00),
(3, 'Flush Door 30mm', 'Greenpanel', '30mm flush door waterproof', 'DOOR-GP-30-003', 1, 5200.00, 4900.00, '2026-01-15 05:26:47', '2026-01-15 05:26:47', 0.00, 0.00),
(4, 'Decorative Laminate Sheet', 'Sunmica', '1mm decorative laminate glossy finish', 'LAM-SUN-01', 1, 1350.00, 1250.00, '2026-01-15 05:26:47', '2026-01-15 05:26:47', 0.00, 0.00),
(5, 'Acrylic Laminate Sheet', 'Merino', 'High gloss acrylic laminate', 'LAM-MER-02', 1, 4200.00, 3950.00, '2026-01-15 05:26:47', '2026-01-15 05:26:47', 0.00, 0.00),
(6, 'Block Board 19mm', 'Kitply', '19mm block board sheet 8x4', 'BB-KIT-19-004', 1, 3600.00, 3350.00, '2026-01-15 05:26:47', '2026-01-16 06:28:45', 0.00, 50.00),
(7, 'PVC Laminate Sheet', 'Royal Touch', 'PVC laminate waterproof sheet', 'LAM-PVC-05', 1, 2200.00, 2050.00, '2026-01-15 05:26:47', '2026-01-15 05:26:47', 0.00, 0.00),
(8, 'Wooden Louver Panel', 'Local', 'Decorative wooden louver panel', 'LOU-WOOD-01', 1, 2800.00, 2600.00, '2026-01-15 05:26:47', '2026-01-15 05:26:47', 0.00, 0.00),
(9, 'Aluminium Louver', 'Euro', 'Exterior aluminium louver panel', 'LOU-ALU-02', 1, 3500.00, 3300.00, '2026-01-15 05:26:47', '2026-01-15 05:26:47', 0.00, 0.00),
(11, 'Edge Band Tape 22mm', 'Local', 'Decorative wooden louver panel', 'LOU-WOOD-01', 1, 2800.00, 2600.00, '2026-01-16 06:30:10', '2026-01-16 06:36:48', -30.00, 50.00);

-- --------------------------------------------------------

--
-- Table structure for table `organizations`
--

CREATE TABLE `organizations` (
  `organization_id` bigint(20) NOT NULL,
  `organization_name` varchar(255) NOT NULL,
  `organization_logo` varchar(255) NOT NULL,
  `industry` varchar(150) DEFAULT NULL,
  `country` varchar(100) NOT NULL,
  `state` varchar(100) DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `pincode` varchar(10) DEFAULT NULL,
  `currency_code` varchar(10) NOT NULL DEFAULT 'INR',
  `language` varchar(50) NOT NULL DEFAULT 'English',
  `timezone` varchar(100) NOT NULL DEFAULT 'Asia/Kolkata',
  `gst_registered` tinyint(1) DEFAULT 0,
  `gst_number` varchar(20) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `organizations`
--

INSERT INTO `organizations` (`organization_id`, `organization_name`, `organization_logo`, `industry`, `country`, `state`, `city`, `address`, `pincode`, `currency_code`, `language`, `timezone`, `gst_registered`, `gst_number`, `created_at`, `updated_at`) VALUES
(1, 'SAMADHAN', 'samadhan_logo.png', 'Plywood Trading & Distribution', 'India', 'West Bengal', 'Kolkata', 'Salt Lake Sector V, IT Hub', '700091', 'INR', 'English', 'Asia/Kolkata', 0, NULL, '2026-01-14 10:28:07', '2026-01-14 10:55:56');

-- --------------------------------------------------------

--
-- Table structure for table `purchase_orders`
--

CREATE TABLE `purchase_orders` (
  `purchase_orders_id` bigint(20) NOT NULL,
  `vendor_id` bigint(20) NOT NULL,
  `delivery_address_type` enum('organization','customer') DEFAULT 'organization',
  `delivery_address_text` text DEFAULT NULL,
  `po_number` varchar(50) NOT NULL,
  `reference_no` varchar(100) DEFAULT NULL,
  `order_date` date NOT NULL,
  `delivery_date` date DEFAULT NULL,
  `payment_terms` varchar(50) DEFAULT NULL,
  `shipment_preference` varchar(50) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `terms_conditions` text DEFAULT NULL,
  `sub_total` decimal(15,2) DEFAULT 0.00,
  `discount_type` enum('percentage','amount') DEFAULT 'percentage',
  `discount_value` decimal(10,2) DEFAULT 0.00,
  `adjustment` decimal(10,2) DEFAULT 0.00,
  `gst_type` varchar(50) DEFAULT NULL,
  `gst_rate` decimal(10,2) DEFAULT 0.00,
  `cgst_amount` decimal(10,2) DEFAULT 0.00,
  `sgst_amount` decimal(10,2) DEFAULT 0.00,
  `igst_amount` decimal(10,2) DEFAULT 0.00,
  `total_amount` decimal(15,2) NOT NULL,
  `status` enum('draft','sent','confirmed','cancelled','partially_received','received') DEFAULT 'draft',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `purchase_orders`
--

INSERT INTO `purchase_orders` (`purchase_orders_id`, `vendor_id`, `delivery_address_type`, `delivery_address_text`, `po_number`, `reference_no`, `order_date`, `delivery_date`, `payment_terms`, `shipment_preference`, `notes`, `terms_conditions`, `sub_total`, `discount_type`, `discount_value`, `adjustment`, `gst_type`, `gst_rate`, `cgst_amount`, `sgst_amount`, `igst_amount`, `total_amount`, `status`, `created_at`, `updated_at`) VALUES
(2, 2, 'organization', NULL, 'PO-0002', 'REFERENCE NO. & DATE', '2026-01-09', '2026-01-05', 'Net 30', NULL, '4efdf', ' vb cb ', 600.00, 'amount', 545.00, 66.00, '', 0.00, 0.00, 0.00, 0.00, 121.00, 'confirmed', '2026-01-09 13:05:08', '2026-01-14 07:27:13'),
(4, 2, 'organization', NULL, 'PO-0003', 'REFERENCE NO. & DATE', '2026-01-09', '2026-01-09', 'Net 30', NULL, 'YHNTFHNTFH', 'FNDHNH', 600.00, 'amount', 22.00, 58.00, 'IGST', 5.00, 0.00, 0.00, 28.90, 664.90, 'confirmed', '2026-01-09 13:10:10', '2026-01-13 13:07:41'),
(5, 2, 'organization', NULL, 'PO-0004', 'REFERENCE NO. & DATE', '2026-01-14', '2026-01-15', 'Net 15', NULL, 'gdfgdg', 'gddgdg', 600.00, 'amount', 32.00, 43.00, 'IGST', 34.00, 0.00, 0.00, 193.12, 804.12, 'received', '2026-01-14 05:33:56', '2026-01-15 13:15:52'),
(6, 2, 'organization', NULL, 'PO-0005', '458772', '2026-01-15', '2026-01-17', 'Due on Receipt', NULL, 'fcbfcbfb', 'bfbdfbdbdfb', 25550.00, 'percentage', 5.00, 10.00, 'CGST_SGST', 18.00, 2184.53, 2184.53, 0.00, 28651.55, 'received', '2026-01-15 05:28:45', '2026-01-15 05:39:04'),
(7, 4, 'organization', NULL, 'PO-0006', 'REFERENCE NO. & DATE', '2026-01-16', '2026-01-17', 'Due on Receipt', NULL, '', '', 213750.00, 'amount', 0.00, 0.00, '', 0.00, 0.00, 0.00, 0.00, 213750.00, 'partially_received', '2026-01-16 06:23:48', '2026-01-16 06:24:34'),
(8, 4, 'organization', NULL, 'PO-0007', '25885', '2026-01-16', '2026-01-17', 'Due on Receipt', NULL, '', '', 2950.00, 'amount', 0.00, 0.00, '', 0.00, 0.00, 0.00, 0.00, 2950.00, 'draft', '2026-01-16 08:55:31', '2026-01-16 09:01:49');

-- --------------------------------------------------------

--
-- Table structure for table `purchase_order_activity_logs`
--

CREATE TABLE `purchase_order_activity_logs` (
  `po_logs_id` bigint(20) NOT NULL,
  `purchase_order_id` bigint(20) NOT NULL,
  `action` varchar(100) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `performed_by` bigint(20) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `purchase_order_activity_logs`
--

INSERT INTO `purchase_order_activity_logs` (`po_logs_id`, `purchase_order_id`, `action`, `description`, `performed_by`, `created_at`) VALUES
(2, 2, 'created', 'Purchase Order Created', 1, '2026-01-09 13:05:08'),
(4, 2, 'updated', 'Purchase Order Updated', 1, '2026-01-09 13:09:41'),
(5, 4, 'created', 'Purchase Order Created', 1, '2026-01-09 13:10:10'),
(6, 4, 'updated', 'Purchase Order Updated', 1, '2026-01-09 13:10:15'),
(7, 4, 'status_update', 'Status updated to Sent', 1, '2026-01-09 13:11:39'),
(8, 4, 'updated', 'Purchase Order Updated', 1, '2026-01-12 04:57:08'),
(9, 4, 'updated', 'Purchase Order Updated', 1, '2026-01-12 04:59:09'),
(10, 2, 'updated', 'Purchase Order Updated', 1, '2026-01-12 04:59:21'),
(11, 4, 'updated', 'Purchase Order Updated', 1, '2026-01-12 06:01:21'),
(12, 2, 'status_update', 'Status updated to Sent', 1, '2026-01-13 11:32:32'),
(13, 4, 'status_update', 'Status updated to Sent', 1, '2026-01-13 12:02:27'),
(14, 4, 'updated', 'Purchase Order Updated', 1, '2026-01-13 12:17:25'),
(15, 4, 'status_update', 'Status updated to Confirmed', 1, '2026-01-13 13:07:41'),
(16, 4, 'updated', 'Purchase Order Updated', 1, '2026-01-13 13:07:46'),
(17, 2, 'status_update', 'Status updated to Cancelled', 1, '2026-01-13 13:08:46'),
(18, 2, 'updated', 'Purchase Order Updated', 1, '2026-01-13 13:08:46'),
(19, 2, 'updated', 'Purchase Order Updated', 1, '2026-01-13 13:17:26'),
(20, 5, 'created', 'Purchase Order Created', 1, '2026-01-14 05:33:56'),
(21, 5, 'updated', 'Purchase Order Updated', 1, '2026-01-14 05:34:11'),
(22, 5, 'status_update', 'Status updated to Sent', 1, '2026-01-14 05:34:15'),
(23, 5, 'status_update', 'Status updated to Confirmed', 1, '2026-01-14 05:44:37'),
(24, 5, 'updated', 'Purchase Order Updated', 1, '2026-01-14 05:44:43'),
(25, 2, 'updated', 'Purchase Order Updated', 1, '2026-01-14 06:08:35'),
(26, 2, 'updated', 'Purchase Order Updated', 1, '2026-01-14 06:08:56'),
(27, 2, 'updated', 'Purchase Order Updated', 1, '2026-01-14 06:09:19'),
(28, 2, 'updated', 'Purchase Order Updated', 1, '2026-01-14 06:09:24'),
(29, 2, 'status_update', 'Status updated to Draft', 1, '2026-01-14 07:26:31'),
(30, 2, 'updated', 'Purchase Order Updated', 1, '2026-01-14 07:26:31'),
(31, 2, 'status_update', 'Status updated to Sent', 1, '2026-01-14 07:26:57'),
(32, 2, 'status_update', 'Status updated to Confirmed', 1, '2026-01-14 07:27:13'),
(33, 2, 'updated', 'Purchase Order Updated', 1, '2026-01-14 07:27:19'),
(34, 6, 'created', 'Purchase Order Created', 1, '2026-01-15 05:28:45'),
(35, 6, 'status_update', 'Status updated to Sent', 1, '2026-01-15 05:29:43'),
(36, 6, 'status_update', 'Status updated to Confirmed', 1, '2026-01-15 05:31:42'),
(37, 6, 'updated', 'Purchase Order Updated', 1, '2026-01-15 05:31:48'),
(38, 7, 'created', 'Purchase Order Created', 1, '2026-01-16 06:23:48'),
(39, 7, 'status_update', 'Status updated to Confirmed', 1, '2026-01-16 06:24:00'),
(40, 7, 'updated', 'Purchase Order Updated', 1, '2026-01-16 06:24:06'),
(41, 8, 'created', 'Purchase Order Created', 1, '2026-01-16 08:55:31'),
(42, 8, 'updated', 'Purchase Order Updated', 1, '2026-01-16 09:01:49');

-- --------------------------------------------------------

--
-- Table structure for table `purchase_order_files`
--

CREATE TABLE `purchase_order_files` (
  `files_id` bigint(20) NOT NULL,
  `purchase_order_id` bigint(20) NOT NULL,
  `file_name` varchar(255) DEFAULT NULL,
  `file_path` varchar(500) DEFAULT NULL,
  `file_size` int(11) DEFAULT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `purchase_order_files`
--

INSERT INTO `purchase_order_files` (`files_id`, `purchase_order_id`, `file_name`, `file_path`, `file_size`, `uploaded_at`) VALUES
(2, 6, 'NEED Configuration.pdf', 'uploads/purchase_orders/PO_6_69687b0db17a5.pdf', 96240, '2026-01-15 05:28:45');

-- --------------------------------------------------------

--
-- Table structure for table `purchase_order_items`
--

CREATE TABLE `purchase_order_items` (
  `id` bigint(20) NOT NULL,
  `purchase_order_id` bigint(20) NOT NULL,
  `item_id` bigint(20) DEFAULT NULL,
  `item_name` varchar(255) DEFAULT NULL,
  `quantity` decimal(10,2) DEFAULT 1.00,
  `unit_id` varchar(20) DEFAULT NULL,
  `rate` decimal(10,2) DEFAULT 0.00,
  `discount` decimal(10,2) NOT NULL,
  `discount_type` varchar(20) DEFAULT 'amount',
  `amount` decimal(15,2) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `purchase_order_items`
--

INSERT INTO `purchase_order_items` (`id`, `purchase_order_id`, `item_id`, `item_name`, `quantity`, `unit_id`, `rate`, `discount`, `discount_type`, `amount`, `created_at`) VALUES
(15, 4, 1, 'CEMENT', 1.00, '1', 600.00, 50.00, 'percentage', 600.00, '2026-01-13 13:07:46'),
(24, 5, 1, 'CEMENT', 1.00, '1', 600.00, 12.00, 'amount', 600.00, '2026-01-14 05:44:43'),
(33, 2, 1, 'CEMENT', 1.00, '1', 600.00, 10.00, 'amount', 600.00, '2026-01-14 07:27:19'),
(42, 6, 1, 'Commercial Plywood 19mm', 1.00, '1', 2950.00, 2.00, 'amount', 2950.00, '2026-01-15 05:31:48'),
(43, 6, 2, 'BWP Marine Plywood 18mm', 1.00, '1', 4500.00, 2.00, 'amount', 4500.00, '2026-01-15 05:31:48'),
(44, 6, 3, 'Flush Door 30mm', 1.00, '1', 4900.00, 2.00, 'amount', 4900.00, '2026-01-15 05:31:48'),
(45, 6, 4, 'Decorative Laminate Sheet', 1.00, '1', 1250.00, 2.00, 'amount', 1250.00, '2026-01-15 05:31:48'),
(46, 6, 5, 'Acrylic Laminate Sheet', 1.00, '1', 3950.00, 2.00, 'amount', 3950.00, '2026-01-15 05:31:48'),
(47, 6, 6, 'Block Board 19mm', 1.00, '1', 3350.00, 2.00, 'amount', 3350.00, '2026-01-15 05:31:48'),
(48, 6, 7, 'PVC Laminate Sheet', 1.00, '1', 2050.00, 2.00, 'amount', 2050.00, '2026-01-15 05:31:48'),
(49, 6, 8, 'Wooden Louver Panel', 1.00, '1', 2600.00, 2.00, 'amount', 2600.00, '2026-01-15 05:31:48'),
(51, 7, 2, 'BWP Marine Plywood 18mm', 50.00, '1', 4500.00, 5.00, 'percentage', NULL, '2026-01-16 06:24:06'),
(53, 8, 1, 'Commercial Plywood 19mm', 1.00, '1', 2950.00, 0.00, 'amount', NULL, '2026-01-16 09:01:49');

-- --------------------------------------------------------

--
-- Table structure for table `roles_listing`
--

CREATE TABLE `roles_listing` (
  `role_id` int(11) NOT NULL,
  `role_name` varchar(50) NOT NULL,
  `role_slug` varchar(50) NOT NULL,
  `is_active` int(11) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `roles_listing`
--

INSERT INTO `roles_listing` (`role_id`, `role_name`, `role_slug`, `is_active`, `created_at`, `updated_at`) VALUES
(2, 'SUPER ADMIN', 'super-admin', 1, '2026-01-08 09:29:23', '2026-01-12 09:45:34'),
(3, 'ADMIN', 'admin', 1, '2026-01-08 09:29:27', '2026-01-08 09:30:49'),
(4, 'MANAGER', 'manager', 1, '2026-01-08 09:29:33', NULL),
(5, 'EMPLOYEE', 'employee', 1, '2026-01-08 09:30:05', '2026-01-12 09:18:15');

-- --------------------------------------------------------

--
-- Table structure for table `units_listing`
--

CREATE TABLE `units_listing` (
  `unit_id` int(11) NOT NULL,
  `unit_name` varchar(100) NOT NULL,
  `unit_slug` varchar(100) NOT NULL,
  `create_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `update_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `units_listing`
--

INSERT INTO `units_listing` (`unit_id`, `unit_name`, `unit_slug`, `create_date`, `update_at`) VALUES
(1, 'PCS', 'pcs', '2026-01-08 09:56:01', '2026-01-08 09:56:01'),
(2, 'PANEL', 'panel', '2026-01-08 10:05:06', '2026-01-08 10:05:06');

-- --------------------------------------------------------

--
-- Table structure for table `vendors_addresses`
--

CREATE TABLE `vendors_addresses` (
  `vendor_addresses_id` bigint(20) NOT NULL,
  `vendor_id` bigint(20) NOT NULL,
  `address_type` enum('billing','shipping') NOT NULL,
  `attention` varchar(255) DEFAULT NULL,
  `country` varchar(100) DEFAULT NULL,
  `address_line1` varchar(255) DEFAULT NULL,
  `address_line2` varchar(255) DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `state` varchar(100) DEFAULT NULL,
  `pin_code` varchar(20) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `fax` varchar(20) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `vendors_addresses`
--

INSERT INTO `vendors_addresses` (`vendor_addresses_id`, `vendor_id`, `address_type`, `attention`, `country`, `address_line1`, `address_line2`, `city`, `state`, `pin_code`, `phone`, `fax`, `created_at`, `updated_at`) VALUES
(35, 2, 'billing', 'Bill', 'India', 'Barasat', 'Chapaali', 'Kolkata', 'West Bengal', '700125', '7059411929', '5556781929', '2026-01-14 12:02:52', '2026-01-14 12:02:52'),
(36, 2, 'shipping', 'Delivered', 'India', 'Barasat', 'Chapaali', 'Kolkata', 'West Bengal', '700125', '7059411929', '5556781929', '2026-01-14 12:02:52', '2026-01-14 12:02:52'),
(37, 4, 'billing', 'Bill', 'India', 'Barasat', 'Chapaali', 'Kolkata', 'West Bengal', '700125', '7059411929', '5556781929', '2026-01-15 08:00:36', '2026-01-15 08:00:36'),
(38, 4, 'shipping', 'Bill', 'India', 'Barasat', 'Chapaali', 'Kolkata', 'West Bengal', '700125', '7059411929', '5556781929', '2026-01-15 08:00:36', '2026-01-15 08:00:36');

-- --------------------------------------------------------

--
-- Table structure for table `vendors_bank_accounts`
--

CREATE TABLE `vendors_bank_accounts` (
  `vendor_bank_accounts_id` bigint(20) NOT NULL,
  `vendor_id` bigint(20) NOT NULL,
  `account_holder_name` varchar(255) DEFAULT NULL,
  `bank_name` varchar(255) DEFAULT NULL,
  `account_number` varchar(50) DEFAULT NULL,
  `ifsc_code` varchar(20) DEFAULT NULL,
  `is_default` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `vendors_bank_accounts`
--

INSERT INTO `vendors_bank_accounts` (`vendor_bank_accounts_id`, `vendor_id`, `account_holder_name`, `bank_name`, `account_number`, `ifsc_code`, `is_default`, `created_at`, `updated_at`) VALUES
(16, 2, 'Prabir Kumar Ganwala', 'ANDHRA BANK', '4364643333', '455GFKE323', 1, '2026-01-14 12:02:52', '2026-01-14 12:02:52');

-- --------------------------------------------------------

--
-- Table structure for table `vendors_contacts`
--

CREATE TABLE `vendors_contacts` (
  `vendor_contacts_id` bigint(20) NOT NULL,
  `vendor_id` bigint(20) NOT NULL,
  `salutation` varchar(10) DEFAULT NULL,
  `first_name` varchar(100) DEFAULT NULL,
  `last_name` varchar(100) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `work_phone` varchar(20) DEFAULT NULL,
  `mobile` varchar(20) DEFAULT NULL,
  `role` varchar(100) DEFAULT NULL,
  `is_primary` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `vendors_contacts`
--

INSERT INTO `vendors_contacts` (`vendor_contacts_id`, `vendor_id`, `salutation`, `first_name`, `last_name`, `email`, `work_phone`, `mobile`, `role`, `is_primary`, `created_at`, `updated_at`) VALUES
(30, 2, 'Mr.', 'Prabir', 'Kumar', 'prabir@gmail.com', NULL, '975842156', 'App Developer', 0, '2026-01-14 12:02:52', '2026-01-14 12:02:52'),
(31, 2, 'Dr.', 'Subasis', 'Jana', 'subasis@gmail.com', NULL, '975845555', 'Web Developer', 0, '2026-01-14 12:02:52', '2026-01-14 12:02:52');

-- --------------------------------------------------------

--
-- Table structure for table `vendors_listing`
--

CREATE TABLE `vendors_listing` (
  `vendor_id` bigint(20) NOT NULL,
  `salutation` varchar(10) DEFAULT NULL,
  `first_name` varchar(100) DEFAULT NULL,
  `last_name` varchar(100) DEFAULT NULL,
  `company_name` varchar(255) DEFAULT NULL,
  `display_name` varchar(255) NOT NULL,
  `vendor_type` varchar(100) NOT NULL,
  `vendor_account_type` varchar(50) NOT NULL,
  `email` varchar(255) DEFAULT NULL,
  `work_phone` varchar(20) DEFAULT NULL,
  `mobile` varchar(20) DEFAULT NULL,
  `vendor_language` varchar(50) DEFAULT 'English',
  `pan` varchar(20) DEFAULT NULL,
  `gst_no` varchar(50) NOT NULL,
  `currency` varchar(10) DEFAULT 'INR',
  `opening_balance` decimal(15,2) DEFAULT 0.00,
  `opening_balance_type` enum('DR','CR') DEFAULT 'CR',
  `payment_terms` varchar(100) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `vendors_listing`
--

INSERT INTO `vendors_listing` (`vendor_id`, `salutation`, `first_name`, `last_name`, `company_name`, `display_name`, `vendor_type`, `vendor_account_type`, `email`, `work_phone`, `mobile`, `vendor_language`, `pan`, `gst_no`, `currency`, `opening_balance`, `opening_balance_type`, `payment_terms`, `status`, `created_at`, `updated_at`) VALUES
(1, 'Mr.', 'Amit', 'Sharma', 'Amit Traders', 'Amit Traders', 'Supplier', 'Credit', 'amit@example.com', '033-45678901', '9876543210', 'English', 'ABCDE1234F', '19ABCDE1234F1Z5', 'INR', 15000.00, '', 'Net 30', 'active', '2026-01-16 09:15:31', '2026-01-16 09:15:31'),
(2, 'Mr.', 'SKC', 'INFOTECH', 'GEO SCIENCE', 'GEO SCIENCE', 'Goods Supplier', 'Sundry Creditors', 'soumodeep.official20@gmail.com', '3334534343', '214545645', 'en', 'AADCS7369C', '21AABCA4455D1ZC', 'INR', 7778.00, '', 'Net 30', 'active', '2026-01-09 07:09:55', '2026-01-14 12:02:52'),
(3, 'Mrs.', 'Priya', 'Sen', 'Sen Distributors', 'Priya Sen', 'Wholesaler', 'Cash', 'priya@example.com', '033-76234901', '9123456780', 'English', 'FGHIJ5678K', '19FGHIJ5678K2Z7', 'INR', 5000.00, '', 'Net 15', 'active', '2026-01-16 09:15:31', '2026-01-16 09:15:31'),
(4, 'Mr.', 'Prabir Kumar', 'Jana', 'WYD', 'WYD', 'Service Provider', 'Advance to Vendor', 'admin@example.com', '3334534343', '214545645645415', 'en', 'AADCS7369C', '19AAICA0984C1ZQ1', '0', 54545.00, '', 'Due on Receipt', 'active', '2026-01-15 08:00:36', '2026-01-15 08:00:36'),
(5, 'Mr.', 'Raj', 'Patel', 'Patel & Sons', 'Raj Patel', 'Manufacturer', 'Credit', 'rajpatel@example.com', '079-23456789', '9988776655', 'English', 'KLMNO9876P', '24KLMNO9876P1Z2', 'INR', 25000.00, '', 'Net 45', 'active', '2026-01-16 09:15:31', '2026-01-16 09:26:40'),
(6, 'Ms.', 'Sonal', 'Gupta', 'Gupta Enterprises', 'Gupta Enterprises', 'Retailer', 'Cash', 'sonal@example.com', '022-34567890', '9090909090', 'Hindi', 'PQRSX1234Y', '27PQRSX1234Y1Z9', 'INR', 0.00, '', 'Immediate', 'active', '2026-01-16 09:15:31', '2026-01-16 09:15:31'),
(7, 'Mr.', 'Arun', 'Das', 'Das Hardware', 'Das Hardware', 'Supplier', 'Credit', 'arun@example.com', '033-12345678', '7000123456', 'English', 'ZXCVB6789L', '19ZXCVB6789L8Z4', 'INR', 12000.00, '', 'Net 60', 'active', '2026-01-16 09:15:31', '2026-01-16 09:15:31'),
(8, 'Mrs.', 'Kavita', 'Mehra', 'Mehra Packaging', 'Kavita Mehra', 'Manufacturer', 'Credit', 'kavita@example.com', '011-22446688', '9811223344', 'English', 'MEHRK9876P', '07MEHRK9876P3Z1', 'INR', 43000.00, '', 'Net 45', 'inactive', '2026-01-16 09:27:17', '2026-01-16 09:27:17'),
(9, 'Ms.', 'Anita', 'Rao', 'Rao Stationery Store', 'Anita Rao', 'Retailer', 'Credit', 'anita@example.com', '080-33445566', '9900221133', 'English', 'RAOAQ1122K', '29RAOAQ1122K1Z9', 'INR', 2500.00, '', 'Net 10', 'active', '2026-01-16 09:27:17', '2026-01-16 09:27:17'),
(10, 'Mr.', 'Harish', 'Goyal', 'Goyal Timber Mart', 'Harish Goyal', 'Wholesaler', 'Credit', 'harish@example.com', '0141-44332211', '8877665544', 'Hindi', 'GOYLH2233L', '08GOYLH2233L2Z7', 'INR', 18000.00, '', 'Net 30', 'active', '2026-01-16 09:27:17', '2026-01-16 09:27:17'),
(11, 'Mr.', 'Deepak', 'Shah', 'Shah Ceramics', 'Deepak Shah', 'Supplier', 'Cash', 'deepak@example.com', '0261-22113344', '9723344556', 'English', 'SHAHD3344M', '24SHAHD3344M1Z8', 'INR', 0.00, '', 'Immediate', 'active', '2026-01-16 09:27:17', '2026-01-16 09:27:17'),
(12, 'Mrs.', 'Renu', 'Verma', 'Verma Agro Products', 'Renu Verma', 'Manufacturer', 'Credit', 'renu@example.com', '0755-22441166', '9099554433', 'Hindi', 'VERMR5566T', '23VERMR5566T3Z4', 'INR', 52000.00, '', 'Net 60', 'active', '2026-01-16 09:27:17', '2026-01-16 09:27:17'),
(13, 'Mr.', 'Tarun', 'Chopra', 'Chopra Metal Works', 'Tarun Chopra', 'Wholesaler', 'Credit', 'tarun@example.com', '011-33112255', '8822776611', 'English', 'CHOPT7788R', '06CHOPT7788R4Z2', 'INR', 9000.00, '', 'Net 15', 'inactive', '2026-01-16 09:27:17', '2026-01-16 09:27:17'),
(14, 'Ms.', 'Pooja', 'Khan', 'Khan Plastics', 'Pooja Khan', 'Supplier', 'Cash', 'pooja@example.com', '022-55667788', '9099887766', 'English', 'KHANP8899E', '27KHANP8899E2Z6', 'INR', 1500.00, '', 'Immediate', 'active', '2026-01-16 09:27:17', '2026-01-16 09:27:17'),
(15, 'Mr.', 'Ritesh', 'Mondal', 'Mondal Hardware House', 'Mondal Hardware', 'Retailer', 'Credit', 'ritesh@example.com', '033-66778899', '9123450099', 'Bengali', 'MONDR9900B', '19MONDR9900B5Z3', 'INR', 7000.00, '', 'Net 20', 'active', '2026-01-16 09:27:17', '2026-01-16 09:27:17');

-- --------------------------------------------------------

--
-- Table structure for table `vendors_remarks`
--

CREATE TABLE `vendors_remarks` (
  `vendor_remarks_id` bigint(20) NOT NULL,
  `vendor_id` bigint(20) NOT NULL,
  `remarks` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `vendors_remarks`
--

INSERT INTO `vendors_remarks` (`vendor_remarks_id`, `vendor_id`, `remarks`, `created_at`, `updated_at`) VALUES
(16, 2, 'Lorem ipsum dolor sit amet consectetur, adipisicing elit. Temporibus soluta quae ullam possimus veritatis eum accusamus illo ut assumenda error, repudiandae placeat iste ipsa harum, atque sed aperiam tempora reprehenderit?\r\n', '2026-01-14 12:02:52', '2026-01-14 12:02:52');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `designation_listing`
--
ALTER TABLE `designation_listing`
  ADD PRIMARY KEY (`designation_id`);

--
-- Indexes for table `employees`
--
ALTER TABLE `employees`
  ADD PRIMARY KEY (`employee_id`),
  ADD UNIQUE KEY `employee_code` (`employee_code`);

--
-- Indexes for table `employee_addresses`
--
ALTER TABLE `employee_addresses`
  ADD PRIMARY KEY (`employee_addresses_id`);

--
-- Indexes for table `employee_bank_details`
--
ALTER TABLE `employee_bank_details`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `employee_permissions`
--
ALTER TABLE `employee_permissions`
  ADD PRIMARY KEY (`permission_id`),
  ADD KEY `employee_id` (`employee_id`);

--
-- Indexes for table `goods_received_notes`
--
ALTER TABLE `goods_received_notes`
  ADD PRIMARY KEY (`grn_id`),
  ADD UNIQUE KEY `grn_number` (`grn_number`),
  ADD KEY `po_id` (`po_id`),
  ADD KEY `vendor_id` (`vendor_id`);

--
-- Indexes for table `goods_received_note_items`
--
ALTER TABLE `goods_received_note_items`
  ADD PRIMARY KEY (`grn_item_id`),
  ADD KEY `grn_id` (`grn_id`),
  ADD KEY `po_item_id` (`po_item_id`);

--
-- Indexes for table `items_listing`
--
ALTER TABLE `items_listing`
  ADD PRIMARY KEY (`item_id`);

--
-- Indexes for table `organizations`
--
ALTER TABLE `organizations`
  ADD PRIMARY KEY (`organization_id`);

--
-- Indexes for table `purchase_orders`
--
ALTER TABLE `purchase_orders`
  ADD PRIMARY KEY (`purchase_orders_id`),
  ADD UNIQUE KEY `po_number` (`po_number`);

--
-- Indexes for table `purchase_order_activity_logs`
--
ALTER TABLE `purchase_order_activity_logs`
  ADD PRIMARY KEY (`po_logs_id`),
  ADD KEY `purchase_order_id` (`purchase_order_id`);

--
-- Indexes for table `purchase_order_files`
--
ALTER TABLE `purchase_order_files`
  ADD PRIMARY KEY (`files_id`),
  ADD KEY `purchase_order_id` (`purchase_order_id`);

--
-- Indexes for table `purchase_order_items`
--
ALTER TABLE `purchase_order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `purchase_order_id` (`purchase_order_id`);

--
-- Indexes for table `roles_listing`
--
ALTER TABLE `roles_listing`
  ADD PRIMARY KEY (`role_id`),
  ADD UNIQUE KEY `role_name` (`role_name`);

--
-- Indexes for table `units_listing`
--
ALTER TABLE `units_listing`
  ADD PRIMARY KEY (`unit_id`);

--
-- Indexes for table `vendors_addresses`
--
ALTER TABLE `vendors_addresses`
  ADD PRIMARY KEY (`vendor_addresses_id`);

--
-- Indexes for table `vendors_bank_accounts`
--
ALTER TABLE `vendors_bank_accounts`
  ADD PRIMARY KEY (`vendor_bank_accounts_id`);

--
-- Indexes for table `vendors_contacts`
--
ALTER TABLE `vendors_contacts`
  ADD PRIMARY KEY (`vendor_contacts_id`);

--
-- Indexes for table `vendors_listing`
--
ALTER TABLE `vendors_listing`
  ADD PRIMARY KEY (`vendor_id`);

--
-- Indexes for table `vendors_remarks`
--
ALTER TABLE `vendors_remarks`
  ADD PRIMARY KEY (`vendor_remarks_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `designation_listing`
--
ALTER TABLE `designation_listing`
  MODIFY `designation_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `employees`
--
ALTER TABLE `employees`
  MODIFY `employee_id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `employee_addresses`
--
ALTER TABLE `employee_addresses`
  MODIFY `employee_addresses_id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `employee_bank_details`
--
ALTER TABLE `employee_bank_details`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `employee_permissions`
--
ALTER TABLE `employee_permissions`
  MODIFY `permission_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=177;

--
-- AUTO_INCREMENT for table `goods_received_notes`
--
ALTER TABLE `goods_received_notes`
  MODIFY `grn_id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `goods_received_note_items`
--
ALTER TABLE `goods_received_note_items`
  MODIFY `grn_item_id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `items_listing`
--
ALTER TABLE `items_listing`
  MODIFY `item_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `organizations`
--
ALTER TABLE `organizations`
  MODIFY `organization_id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `purchase_orders`
--
ALTER TABLE `purchase_orders`
  MODIFY `purchase_orders_id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `purchase_order_activity_logs`
--
ALTER TABLE `purchase_order_activity_logs`
  MODIFY `po_logs_id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=43;

--
-- AUTO_INCREMENT for table `purchase_order_files`
--
ALTER TABLE `purchase_order_files`
  MODIFY `files_id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `purchase_order_items`
--
ALTER TABLE `purchase_order_items`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=54;

--
-- AUTO_INCREMENT for table `roles_listing`
--
ALTER TABLE `roles_listing`
  MODIFY `role_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `units_listing`
--
ALTER TABLE `units_listing`
  MODIFY `unit_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `vendors_addresses`
--
ALTER TABLE `vendors_addresses`
  MODIFY `vendor_addresses_id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=39;

--
-- AUTO_INCREMENT for table `vendors_bank_accounts`
--
ALTER TABLE `vendors_bank_accounts`
  MODIFY `vendor_bank_accounts_id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `vendors_contacts`
--
ALTER TABLE `vendors_contacts`
  MODIFY `vendor_contacts_id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=32;

--
-- AUTO_INCREMENT for table `vendors_listing`
--
ALTER TABLE `vendors_listing`
  MODIFY `vendor_id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `vendors_remarks`
--
ALTER TABLE `vendors_remarks`
  MODIFY `vendor_remarks_id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `purchase_order_activity_logs`
--
ALTER TABLE `purchase_order_activity_logs`
  ADD CONSTRAINT `purchase_order_activity_logs_ibfk_1` FOREIGN KEY (`purchase_order_id`) REFERENCES `purchase_orders` (`purchase_orders_id`) ON DELETE CASCADE;

--
-- Constraints for table `purchase_order_files`
--
ALTER TABLE `purchase_order_files`
  ADD CONSTRAINT `purchase_order_files_ibfk_1` FOREIGN KEY (`purchase_order_id`) REFERENCES `purchase_orders` (`purchase_orders_id`) ON DELETE CASCADE;

--
-- Constraints for table `purchase_order_items`
--
ALTER TABLE `purchase_order_items`
  ADD CONSTRAINT `purchase_order_items_ibfk_1` FOREIGN KEY (`purchase_order_id`) REFERENCES `purchase_orders` (`purchase_orders_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
