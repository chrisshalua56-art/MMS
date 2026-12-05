-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3306
-- Generation Time: Jul 22, 2026 at 01:50 PM
-- Server version: 8.2.0
-- PHP Version: 8.3.28

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `mms_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `audit_logs`
--

DROP TABLE IF EXISTS `audit_logs`;
CREATE TABLE IF NOT EXISTS `audit_logs` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int DEFAULT NULL,
  `action` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `details` text COLLATE utf8mb4_general_ci,
  `ip_address` varchar(45) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=75 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `audit_logs`
--

INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `details`, `ip_address`, `created_at`) VALUES
(1, 1, 'User Login', 'User: admin@mms.com logged in.', '::1', '2026-05-29 08:25:48'),
(2, 1, 'User Login', 'User: admin@mms.com logged in.', '::1', '2026-05-29 08:30:45'),
(3, 1, 'Client Self-Registration', 'Client ID: 1 registered online.', '::1', '2026-05-29 11:47:58'),
(4, 1, 'User Login', 'User: admin@mms.com logged in.', '::1', '2026-06-01 11:59:06'),
(5, 1, 'Staff Created', 'New user: mashauri.juma@gmail.com with role: Loan Officer', '::1', '2026-06-01 12:02:19'),
(6, 2, 'User Login', 'User: mashauri.juma@gmail.com logged in.', '::1', '2026-06-01 12:02:35'),
(7, 1, 'User Login', 'User: admin@mms.com logged in.', '::1', '2026-06-01 12:17:09'),
(8, 1, 'User Login', 'User: admin@mms.com logged in.', '::1', '2026-06-26 07:56:00'),
(9, 1, 'User Login', 'User: admin@mms.com logged in.', '::1', '2026-06-26 08:17:45'),
(10, 1, 'User Login', 'User: admin@mms.com logged in.', '::1', '2026-06-26 09:47:39'),
(11, 2, 'User Login', 'User: mashauri.juma@gmail.com logged in.', '::1', '2026-06-26 09:48:55'),
(12, 2, 'Client Portal Login', 'Client ID: 1 logged in to portal.', '::1', '2026-06-26 10:02:14'),
(13, 1, 'User Login', 'User: admin@mms.com logged in.', '::1', '2026-06-26 10:33:54'),
(14, 1, 'System Settings Updated', 'Updated system configuration', '::1', '2026-06-26 10:36:12'),
(15, 1, 'User Login', 'User: admin@mms.com logged in.', '::1', '2026-06-26 11:09:41'),
(16, 1, 'Client Portal Login', 'Client ID: 1 logged in to portal.', '::1', '2026-06-26 11:11:08'),
(17, NULL, 'Client Portal Login', 'Client ID: 1 logged in to portal.', '::1', '2026-06-26 11:24:20'),
(18, 1, 'User Login', 'User: admin@mms.com logged in.', '::1', '2026-06-26 12:38:44'),
(19, NULL, 'Client Portal Login', 'Client ID: 1 logged in to portal.', '::1', '2026-06-26 12:39:13'),
(20, NULL, 'Client Portal Login', 'Client ID: 1 logged in to portal.', '::1', '2026-06-26 13:12:32'),
(21, NULL, 'Client Portal Login', 'Client ID: 1 logged in to portal.', '::1', '2026-06-26 13:56:40'),
(22, 1, 'User Login', 'User: admin@mms.com logged in.', '::1', '2026-06-26 13:57:03'),
(23, 1, 'Client Portal Login', 'Client ID: 1 logged in to portal.', '::1', '2026-06-26 14:22:24'),
(24, 1, 'Database Backup Created', 'Created backup file: backup_2026-06-29_11-28-41_6a4256e943e1f.sql', 'unknown', '2026-06-29 11:28:41'),
(25, 1, 'User Login', 'User: admin@mms.com logged in.', '127.0.0.1', '2026-06-29 11:57:33'),
(26, 1, 'User Login', 'User: admin@mms.com logged in.', '127.0.0.1', '2026-06-29 12:13:37'),
(27, 1, 'User Login', 'User: admin@mms.com logged in.', '::1', '2026-06-29 12:22:42'),
(28, 1, 'Client Portal Login', 'Client ID: 1 logged in to portal.', '::1', '2026-06-29 12:32:56'),
(29, NULL, 'Client Portal Login', 'Client ID: 1 logged in to portal.', '::1', '2026-06-29 12:33:49'),
(30, NULL, 'Client Portal Login', 'Client ID: 1 logged in to portal.', '::1', '2026-06-29 15:16:45'),
(31, 1, 'User Login', 'User: admin@mms.com logged in.', '::1', '2026-06-29 15:21:21'),
(32, 1, 'Database Backup Created', 'Created backup file: backup_2026-06-29_15-25-34_6a428e6e16804.sql', '::1', '2026-06-29 15:25:34'),
(33, 1, 'User Login', 'User: admin@mms.com logged in.', '::1', '2026-06-29 16:07:39'),
(34, 1, 'Client Portal Login', 'Client ID: 1 logged in to portal.', '::1', '2026-06-29 16:08:54'),
(35, NULL, 'Client Portal Login', 'Client ID: 1 logged in to portal.', '::1', '2026-06-29 16:10:31'),
(36, 1, 'User Login', 'User: admin@mms.com logged in.', '127.0.0.1', '2026-06-30 12:52:10'),
(37, 1, 'Client Portal Login', 'Client ID: 1 logged in to portal.', '127.0.0.1', '2026-06-30 12:58:57'),
(38, NULL, 'Client Portal Login', 'Client ID: 1 logged in to portal.', '127.0.0.1', '2026-07-01 06:41:43'),
(39, 1, 'User Login', 'User: admin@mms.com logged in.', '127.0.0.1', '2026-07-01 06:45:55'),
(40, 2, 'User Login', 'User: mashauri.juma@gmail.com logged in.', '127.0.0.1', '2026-07-01 06:47:38'),
(41, NULL, 'Client Portal Login', 'Client ID: 1 logged in to portal.', '127.0.0.1', '2026-07-01 09:59:29'),
(42, 1, 'User Login', 'User: admin@mms.com logged in.', '127.0.0.1', '2026-07-01 10:04:14'),
(43, NULL, 'Client Self-Registration', 'Client ID: 2 registered online.', '127.0.0.1', '2026-07-03 06:44:03'),
(44, NULL, 'Online Loan Application', 'Client ID: 2 submitted online loan application ID: 1 with KYC update', '127.0.0.1', '2026-07-03 06:47:01'),
(45, 1, 'User Login', 'User: admin@mms.com logged in.', '127.0.0.1', '2026-07-03 06:47:46'),
(46, 2, 'User Login', 'User: mashauri.juma@gmail.com logged in.', '127.0.0.1', '2026-07-03 06:48:20'),
(47, 2, 'Client Portal Login', 'Client ID: 2 logged in to portal.', '127.0.0.1', '2026-07-03 06:50:30'),
(48, 2, 'Loan Approval', 'Approved loan ID: 1', '127.0.0.1', '2026-07-03 09:08:52'),
(49, 1, 'User Login', 'User: admin@mms.com logged in.', '127.0.0.1', '2026-07-03 09:17:21'),
(50, 1, 'Staff Created', 'New user: zaituninduru@gmail.com with role: Cashier', '127.0.0.1', '2026-07-03 09:18:39'),
(51, 3, 'User Login', 'User: zaituninduru@gmail.com logged in.', '127.0.0.1', '2026-07-03 09:19:59'),
(52, 3, 'Loan Disbursement', 'Disbursed loan ID: 1', '127.0.0.1', '2026-07-03 09:24:35'),
(53, 3, 'Payment Push Initiated', 'M-Pesa STK Push sent to 0755661178. Ref: 535E670C00', '127.0.0.1', '2026-07-03 09:25:35'),
(54, 3, 'Loan Payment', 'Recorded payment of 55000 for repayment ID: 1 via M-Pesa', '127.0.0.1', '2026-07-03 09:25:35'),
(55, 3, 'Client Portal Login', 'Client ID: 2 logged in to portal.', '127.0.0.1', '2026-07-03 09:26:43'),
(56, 1, 'User Login', 'User: admin@mms.com logged in.', '127.0.0.1', '2026-07-03 10:01:02'),
(57, 1, 'System Settings Updated', 'Updated system configuration', '127.0.0.1', '2026-07-03 13:07:04'),
(58, 1, 'User Login', 'User: admin@mms.com logged in.', '127.0.0.1', '2026-07-13 05:47:48'),
(59, 1, 'Client Portal Login', 'Client ID: 2 logged in to portal.', '127.0.0.1', '2026-07-13 06:26:50'),
(60, 1, 'Client Password Change', 'Client ID: 2 changed password.', '127.0.0.1', '2026-07-13 06:28:43'),
(61, NULL, 'Client Portal Login', 'Client ID: 2 logged in to portal.', '127.0.0.1', '2026-07-13 06:29:01'),
(62, 1, 'User Login', 'User: admin@mms.com logged in.', '127.0.0.1', '2026-07-13 06:29:27'),
(63, 3, 'User Login', 'User: zaituninduru@gmail.com logged in.', '127.0.0.1', '2026-07-13 06:50:26'),
(64, 1, 'User Login', 'User: admin@mms.com logged in.', '127.0.0.1', '2026-07-13 06:50:49'),
(65, 1, 'Staff Created', 'New user: manager@mms.com with role: Manager', '127.0.0.1', '2026-07-13 06:54:08'),
(66, 4, 'User Login', 'User: manager@mms.com logged in.', '127.0.0.1', '2026-07-13 06:54:55'),
(67, 4, 'Client Portal Login', 'Client ID: 1 logged in to portal.', '127.0.0.1', '2026-07-13 07:35:42'),
(68, 1, 'User Login', 'User: admin@mms.com logged in.', '127.0.0.1', '2026-07-15 07:54:15'),
(69, 1, 'Client Portal Login', 'Client ID: 2 logged in to portal.', '127.0.0.1', '2026-07-15 08:13:19'),
(70, 1, 'Loan Application', 'Created loan application ID: 2', '127.0.0.1', '2026-07-15 14:35:52'),
(71, 1, 'User Login', 'User: admin@mms.com logged in.', '127.0.0.1', '2026-07-21 08:20:57'),
(72, 1, 'Client Portal Login', 'Client ID: 2 logged in to portal.', '127.0.0.1', '2026-07-21 08:22:56'),
(73, 1, 'Client Savings Deposit Push Initiated', 'M-Pesa STK Push sent to 0755661178. Ref: D2A4F9A5D6', '127.0.0.1', '2026-07-21 08:24:07'),
(74, 1, 'Client Self-Service Deposit', 'Deposited 6000000 into savings account ID: 2 via M-Pesa', '127.0.0.1', '2026-07-21 08:24:07');

-- --------------------------------------------------------

--
-- Table structure for table `clients`
--

DROP TABLE IF EXISTS `clients`;
CREATE TABLE IF NOT EXISTS `clients` (
  `id` int NOT NULL AUTO_INCREMENT,
  `first_name` varchar(50) COLLATE utf8mb4_general_ci NOT NULL,
  `middle_name` varchar(50) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `last_name` varchar(50) COLLATE utf8mb4_general_ci NOT NULL,
  `id_number` varchar(20) COLLATE utf8mb4_general_ci NOT NULL,
  `tin_number` varchar(20) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `phone` varchar(20) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `email` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `address` text COLLATE utf8mb4_general_ci,
  `date_of_birth` date DEFAULT NULL,
  `gender` enum('Male','Female','Other') COLLATE utf8mb4_general_ci DEFAULT NULL,
  `occupation` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `employer` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `monthly_income` decimal(15,2) DEFAULT NULL,
  `business_name` varchar(150) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `business_type` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `business_location` varchar(150) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `id_document_path` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `business_photo_path` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `kyc_status` enum('Pending','Verified','Rejected') COLLATE utf8mb4_general_ci DEFAULT 'Pending',
  `credit_score` int DEFAULT '0',
  `risk_rating` enum('Low','Medium','High') COLLATE utf8mb4_general_ci DEFAULT 'Medium',
  `status` enum('Active','Inactive','Blacklisted') COLLATE utf8mb4_general_ci DEFAULT 'Active',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `remember_token` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `reset_token` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `reset_expires` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `id_number` (`id_number`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `clients`
--

INSERT INTO `clients` (`id`, `first_name`, `middle_name`, `last_name`, `id_number`, `tin_number`, `phone`, `email`, `address`, `date_of_birth`, `gender`, `occupation`, `employer`, `monthly_income`, `business_name`, `business_type`, `business_location`, `id_document_path`, `business_photo_path`, `password`, `kyc_status`, `credit_score`, `risk_rating`, `status`, `created_at`, `updated_at`, `remember_token`, `reset_token`, `reset_expires`) VALUES
(1, 'christopher', NULL, 'yolotan', '20228848948488777472', NULL, '+255624096063', 'chrisshalua56@gmail.com', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '$2y$10$mHWrizaEDuILh2nn0qdSqeAq4nPt60upqk6LDEqmsCOGr3gHf3YKK', 'Pending', 0, 'Medium', 'Active', '2026-05-29 11:47:58', '2026-07-13 07:35:14', NULL, 'a5b734f4fc020482f1f48a1ea49f6a082b22d049769b7bf610fc35091b0867a7', '2026-07-03 10:40:30'),
(2, 'shalua', '', 'yolotan', '19990908121170000124', NULL, '0755661178', 'brizzyofficial89@gmail.com', 'nzuguni', '1999-09-08', 'Male', 'student', 'iaa', 100000.00, '', 'Other', '', NULL, NULL, '$2y$10$hQ7VrmHCWwmGBPqeirVsbuMKg3HI0Y2gre2wYKjwoUaGqnfeSLb9O', 'Pending', 0, 'Medium', 'Active', '2026-07-03 06:44:03', '2026-07-13 06:28:43', NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `client_documents`
--

DROP TABLE IF EXISTS `client_documents`;
CREATE TABLE IF NOT EXISTS `client_documents` (
  `id` int NOT NULL AUTO_INCREMENT,
  `client_id` int NOT NULL,
  `document_type` varchar(50) COLLATE utf8mb4_general_ci NOT NULL,
  `document_name` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `file_path` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `uploaded_by` int DEFAULT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `client_id` (`client_id`),
  KEY `uploaded_by` (`uploaded_by`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `client_documents`
--

INSERT INTO `client_documents` (`id`, `client_id`, `document_type`, `document_name`, `file_path`, `uploaded_by`, `uploaded_at`) VALUES
(1, 2, 'Identity Proof', 'Screenshot 2026-07-02 192227.png', '/uploads/kyc/2_1783061221_Identity Proof.png', NULL, '2026-07-03 06:47:01'),
(2, 2, 'Business Facility', 'Screenshot (6).png', '/uploads/kyc/2_1783061221_Business Facility.png', NULL, '2026-07-03 06:47:01');

-- --------------------------------------------------------

--
-- Table structure for table `client_investments`
--

DROP TABLE IF EXISTS `client_investments`;
CREATE TABLE IF NOT EXISTS `client_investments` (
  `id` int NOT NULL AUTO_INCREMENT,
  `client_id` int NOT NULL,
  `product_id` int NOT NULL,
  `investment_number` varchar(30) COLLATE utf8mb4_general_ci NOT NULL,
  `principal_amount` decimal(15,2) NOT NULL,
  `interest_rate` decimal(5,2) NOT NULL,
  `term_months` int NOT NULL,
  `maturity_date` date NOT NULL,
  `current_value` decimal(15,2) NOT NULL,
  `status` enum('Active','Matured','Withdrawn','Cancelled') COLLATE utf8mb4_general_ci DEFAULT 'Active',
  `start_date` date NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `investment_number` (`investment_number`),
  KEY `client_id` (`client_id`),
  KEY `product_id` (`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `investment_products`
--

DROP TABLE IF EXISTS `investment_products`;
CREATE TABLE IF NOT EXISTS `investment_products` (
  `id` int NOT NULL AUTO_INCREMENT,
  `product_name` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `product_type` enum('Fixed Deposit','Recurring Deposit','Insurance','Investment Plan') COLLATE utf8mb4_general_ci NOT NULL,
  `interest_rate` decimal(5,2) NOT NULL,
  `min_amount` decimal(15,2) NOT NULL,
  `max_amount` decimal(15,2) DEFAULT NULL,
  `term_months` int NOT NULL,
  `description` text COLLATE utf8mb4_general_ci,
  `status` enum('Active','Inactive') COLLATE utf8mb4_general_ci DEFAULT 'Active',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `investment_products`
--

INSERT INTO `investment_products` (`id`, `product_name`, `product_type`, `interest_rate`, `min_amount`, `max_amount`, `term_months`, `description`, `status`, `created_at`) VALUES
(1, '6-Month Fixed Deposit', 'Fixed Deposit', 8.50, 10000.00, 1000000.00, 6, 'Fixed deposit with 8.5% annual interest for 6 months', 'Active', '2026-05-29 06:04:34'),
(2, '1-Year Fixed Deposit', 'Fixed Deposit', 10.00, 10000.00, 5000000.00, 12, 'Fixed deposit with 10% annual interest for 1 year', 'Active', '2026-05-29 06:04:34'),
(3, 'Monthly Savings Plan', 'Recurring Deposit', 7.00, 1000.00, 50000.00, 12, 'Monthly recurring deposit with 7% annual interest', 'Active', '2026-05-29 06:04:34'),
(4, 'Life Assurance Cover', 'Insurance', 5.00, 5000.00, 100000.00, 60, 'Life insurance coverage with investment component', 'Active', '2026-05-29 06:04:34');

-- --------------------------------------------------------

--
-- Table structure for table `investment_transactions`
--

DROP TABLE IF EXISTS `investment_transactions`;
CREATE TABLE IF NOT EXISTS `investment_transactions` (
  `id` int NOT NULL AUTO_INCREMENT,
  `investment_id` int NOT NULL,
  `transaction_type` enum('Investment','Interest Credit','Partial Withdrawal','Maturity Payout','Penalty') COLLATE utf8mb4_general_ci NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `balance_after` decimal(15,2) NOT NULL,
  `remarks` text COLLATE utf8mb4_general_ci,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `investment_id` (`investment_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `loans`
--

DROP TABLE IF EXISTS `loans`;
CREATE TABLE IF NOT EXISTS `loans` (
  `id` int NOT NULL AUTO_INCREMENT,
  `client_id` int NOT NULL,
  `product_id` int DEFAULT NULL,
  `loan_number` varchar(30) COLLATE utf8mb4_general_ci NOT NULL,
  `loan_type` enum('Personal','Business','Emergency','Agricultural','Education') COLLATE utf8mb4_general_ci DEFAULT 'Personal',
  `amount` decimal(15,2) NOT NULL,
  `interest_rate` decimal(5,2) NOT NULL,
  `term_months` int NOT NULL,
  `purpose` text COLLATE utf8mb4_general_ci,
  `applied_online` tinyint(1) DEFAULT '0',
  `officer_feedback` text COLLATE utf8mb4_general_ci,
  `status` enum('Requested','Appraised','Approved','Disbursed','Paid','Defaulted','Rejected','Written Off') COLLATE utf8mb4_general_ci DEFAULT 'Requested',
  `disbursement_date` date DEFAULT NULL,
  `expected_completion_date` date DEFAULT NULL,
  `appraised_by` int DEFAULT NULL,
  `approved_by` int DEFAULT NULL,
  `disbursed_by` int DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `loan_number` (`loan_number`),
  KEY `client_id` (`client_id`),
  KEY `appraised_by` (`appraised_by`),
  KEY `approved_by` (`approved_by`),
  KEY `disbursed_by` (`disbursed_by`),
  KEY `product_id` (`product_id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `loans`
--

INSERT INTO `loans` (`id`, `client_id`, `product_id`, `loan_number`, `loan_type`, `amount`, `interest_rate`, `term_months`, `purpose`, `applied_online`, `officer_feedback`, `status`, `disbursement_date`, `expected_completion_date`, `appraised_by`, `approved_by`, `disbursed_by`, `created_at`, `updated_at`) VALUES
(1, 2, 3, 'LN202687043', 'Emergency', 50000.00, 10.00, 1, 'personal use', 1, NULL, 'Paid', '2026-07-03', NULL, NULL, NULL, NULL, '2026-07-03 06:47:01', '2026-07-03 09:25:35'),
(2, 2, NULL, 'LN202614793', 'Personal', 100.00, 12.00, 12, 'idfgkhjvlkhjgfahjadfjhgdfjhg ajdgfjadfglkjdqfglkjdflkgj fgjdlfgjlkdjtpejrtre ', 0, NULL, 'Requested', NULL, NULL, NULL, NULL, NULL, '2026-07-15 14:35:52', '2026-07-15 14:35:52');

-- --------------------------------------------------------

--
-- Table structure for table `loan_collateral`
--

DROP TABLE IF EXISTS `loan_collateral`;
CREATE TABLE IF NOT EXISTS `loan_collateral` (
  `id` int NOT NULL AUTO_INCREMENT,
  `loan_id` int NOT NULL,
  `collateral_type` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `description` text COLLATE utf8mb4_general_ci,
  `estimated_value` decimal(15,2) NOT NULL,
  `document_path` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `loan_id` (`loan_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `loan_guarantors`
--

DROP TABLE IF EXISTS `loan_guarantors`;
CREATE TABLE IF NOT EXISTS `loan_guarantors` (
  `id` int NOT NULL AUTO_INCREMENT,
  `loan_id` int NOT NULL,
  `guarantor_name` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `guarantor_id_number` varchar(20) COLLATE utf8mb4_general_ci NOT NULL,
  `guarantor_phone` varchar(20) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `guarantor_address` text COLLATE utf8mb4_general_ci,
  `relationship` varchar(50) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `loan_id` (`loan_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `loan_guarantors`
--

INSERT INTO `loan_guarantors` (`id`, `loan_id`, `guarantor_name`, `guarantor_id_number`, `guarantor_phone`, `guarantor_address`, `relationship`, `created_at`) VALUES
(1, 1, 'zituni', '2002090812117000124', '0615350526', 'nduruzaituni@gmail.com | Kazi: accountant', 'Spouse', '2026-07-03 06:47:01');

-- --------------------------------------------------------

--
-- Table structure for table `loan_notes`
--

DROP TABLE IF EXISTS `loan_notes`;
CREATE TABLE IF NOT EXISTS `loan_notes` (
  `id` int NOT NULL AUTO_INCREMENT,
  `loan_id` int NOT NULL,
  `user_id` int DEFAULT NULL,
  `note_type` varchar(50) COLLATE utf8mb4_general_ci DEFAULT 'General',
  `note` text COLLATE utf8mb4_general_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `loan_id` (`loan_id`),
  KEY `user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `loan_products`
--

DROP TABLE IF EXISTS `loan_products`;
CREATE TABLE IF NOT EXISTS `loan_products` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(150) COLLATE utf8mb4_general_ci NOT NULL,
  `description` text COLLATE utf8mb4_general_ci,
  `interest_rate` decimal(5,2) NOT NULL COMMENT 'Annual interest rate %',
  `term_months` int NOT NULL COMMENT 'Default loan term in months',
  `min_amount` decimal(15,2) NOT NULL,
  `max_amount` decimal(15,2) NOT NULL,
  `repayment_frequency` enum('Daily','Weekly','Biweekly','Monthly','Quarterly') COLLATE utf8mb4_general_ci DEFAULT 'Monthly',
  `grace_period_days` int DEFAULT '0',
  `penalty_rate` decimal(5,2) DEFAULT '0.00' COMMENT 'Late payment penalty %',
  `collateral_required` text COLLATE utf8mb4_general_ci,
  `status` enum('Active','Inactive') COLLATE utf8mb4_general_ci DEFAULT 'Active',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `loan_products`
--

INSERT INTO `loan_products` (`id`, `name`, `description`, `interest_rate`, `term_months`, `min_amount`, `max_amount`, `repayment_frequency`, `grace_period_days`, `penalty_rate`, `collateral_required`, `status`, `created_at`, `updated_at`) VALUES
(1, 'Personal Loan', 'Quick personal loans for individual needs', 18.00, 12, 50000.00, 5000000.00, 'Monthly', 0, 2.00, 'National ID and two guarantors', 'Active', '2026-06-26 11:05:49', '2026-06-26 11:05:49'),
(2, 'Business Loan', 'Loans for small and medium businesses', 15.00, 24, 100000.00, 20000000.00, 'Monthly', 7, 2.50, 'Business registration and collateral', 'Active', '2026-06-26 11:05:49', '2026-06-26 11:05:49'),
(3, 'Emergency Loan', 'Fast emergency loans for urgent needs', 20.00, 6, 20000.00, 1000000.00, 'Weekly', 0, 3.00, 'National ID and one guarantor', 'Active', '2026-06-26 11:05:49', '2026-06-26 11:05:49'),
(4, 'Agricultural Loan', 'Seasonal loans for farmers', 12.00, 18, 100000.00, 10000000.00, 'Quarterly', 30, 2.00, 'Land title or farm equipment', 'Active', '2026-06-26 11:05:49', '2026-06-26 11:05:49'),
(5, 'Education Loan', 'Loans for school fees and education', 14.00, 12, 50000.00, 3000000.00, 'Monthly', 0, 1.50, 'Admission letter and guarantor', 'Active', '2026-06-26 11:05:49', '2026-06-26 11:05:49');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

DROP TABLE IF EXISTS `notifications`;
CREATE TABLE IF NOT EXISTS `notifications` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int DEFAULT NULL,
  `type` enum('info','success','warning','danger') COLLATE utf8mb4_general_ci DEFAULT 'info',
  `title` varchar(200) COLLATE utf8mb4_general_ci NOT NULL,
  `message` text COLLATE utf8mb4_general_ci NOT NULL,
  `link` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `is_read` tinyint(1) DEFAULT '0',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `type`, `title`, `message`, `link`, `is_read`, `created_at`) VALUES
(1, 1, 'info', 'Welcome to MMS', 'System setup completed successfully. You can now manage your microfinance operations.', '', 1, '2026-06-26 08:31:10'),
(2, 1, 'warning', 'Pending Loan Applications', 'You have pending loan applications that require review.', 'loans', 1, '2026-06-26 08:31:10'),
(3, 1, 'success', 'Database Backup Completed', 'Automatic database backup completed successfully at 2026-06-26 10:31:10', '', 1, '2026-06-26 08:31:10'),
(4, 1, 'info', 'System Update Available', 'A new system update is available. Check the documentation for details.', 'settings', 1, '2026-06-26 08:31:10');

-- --------------------------------------------------------

--
-- Table structure for table `payment_transactions`
--

DROP TABLE IF EXISTS `payment_transactions`;
CREATE TABLE IF NOT EXISTS `payment_transactions` (
  `id` int NOT NULL AUTO_INCREMENT,
  `repayment_id` int NOT NULL,
  `payment_method` enum('Cash','Bank Transfer','Mobile Money','Cheque') COLLATE utf8mb4_general_ci NOT NULL,
  `transaction_reference` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `amount` decimal(15,2) NOT NULL,
  `principal_portion` decimal(15,2) NOT NULL,
  `interest_portion` decimal(15,2) NOT NULL,
  `penalty_portion` decimal(15,2) DEFAULT '0.00',
  `received_by` int DEFAULT NULL,
  `payment_date` date NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `repayment_id` (`repayment_id`),
  KEY `received_by` (`received_by`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payment_transactions`
--

INSERT INTO `payment_transactions` (`id`, `repayment_id`, `payment_method`, `transaction_reference`, `amount`, `principal_portion`, `interest_portion`, `penalty_portion`, `received_by`, `payment_date`, `created_at`) VALUES
(1, 1, '', '535E670C00', 55000.00, 50000.00, 5000.00, 0.00, 3, '2026-07-03', '2026-07-03 09:25:35');

-- --------------------------------------------------------

--
-- Table structure for table `repayments`
--

DROP TABLE IF EXISTS `repayments`;
CREATE TABLE IF NOT EXISTS `repayments` (
  `id` int NOT NULL AUTO_INCREMENT,
  `loan_id` int NOT NULL,
  `installment_number` int NOT NULL,
  `principal_due` decimal(15,2) NOT NULL,
  `interest_due` decimal(15,2) NOT NULL,
  `amount_due` decimal(15,2) NOT NULL,
  `principal_paid` decimal(15,2) DEFAULT '0.00',
  `interest_paid` decimal(15,2) DEFAULT '0.00',
  `penalty_amount` decimal(15,2) DEFAULT '0.00',
  `amount_paid` decimal(15,2) DEFAULT '0.00',
  `due_date` date NOT NULL,
  `payment_date` date DEFAULT NULL,
  `days_overdue` int DEFAULT '0',
  `status` enum('Pending','Paid','Partial','Late','Defaulted') COLLATE utf8mb4_general_ci DEFAULT 'Pending',
  PRIMARY KEY (`id`),
  KEY `loan_id` (`loan_id`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `repayments`
--

INSERT INTO `repayments` (`id`, `loan_id`, `installment_number`, `principal_due`, `interest_due`, `amount_due`, `principal_paid`, `interest_paid`, `penalty_amount`, `amount_paid`, `due_date`, `payment_date`, `days_overdue`, `status`) VALUES
(1, 1, 1, 50000.00, 5000.00, 55000.00, 50000.00, 5000.00, 0.00, 55000.00, '2026-07-13', '2026-07-03', 0, 'Paid'),
(2, 2, 1, 8.33, 1.00, 9.33, 0.00, 0.00, 0.00, 0.00, '2026-07-22', NULL, 0, 'Pending'),
(3, 2, 2, 8.33, 1.00, 9.33, 0.00, 0.00, 0.00, 0.00, '2026-08-22', NULL, 0, 'Pending'),
(4, 2, 3, 8.33, 1.00, 9.33, 0.00, 0.00, 0.00, 0.00, '2026-09-22', NULL, 0, 'Pending'),
(5, 2, 4, 8.33, 1.00, 9.33, 0.00, 0.00, 0.00, 0.00, '2026-10-22', NULL, 0, 'Pending'),
(6, 2, 5, 8.33, 1.00, 9.33, 0.00, 0.00, 0.00, 0.00, '2026-11-22', NULL, 0, 'Pending'),
(7, 2, 6, 8.33, 1.00, 9.33, 0.00, 0.00, 0.00, 0.00, '2026-12-22', NULL, 0, 'Pending'),
(8, 2, 7, 8.33, 1.00, 9.33, 0.00, 0.00, 0.00, 0.00, '2027-01-22', NULL, 0, 'Pending'),
(9, 2, 8, 8.33, 1.00, 9.33, 0.00, 0.00, 0.00, 0.00, '2027-02-22', NULL, 0, 'Pending'),
(10, 2, 9, 8.33, 1.00, 9.33, 0.00, 0.00, 0.00, 0.00, '2027-03-22', NULL, 0, 'Pending'),
(11, 2, 10, 8.33, 1.00, 9.33, 0.00, 0.00, 0.00, 0.00, '2027-04-22', NULL, 0, 'Pending'),
(12, 2, 11, 8.33, 1.00, 9.33, 0.00, 0.00, 0.00, 0.00, '2027-05-22', NULL, 0, 'Pending'),
(13, 2, 12, 8.33, 1.00, 9.33, 0.00, 0.00, 0.00, 0.00, '2027-06-22', NULL, 0, 'Pending');

-- --------------------------------------------------------

--
-- Table structure for table `savings_accounts`
--

DROP TABLE IF EXISTS `savings_accounts`;
CREATE TABLE IF NOT EXISTS `savings_accounts` (
  `id` int NOT NULL AUTO_INCREMENT,
  `client_id` int NOT NULL,
  `account_number` varchar(20) COLLATE utf8mb4_general_ci NOT NULL,
  `balance` decimal(15,2) DEFAULT '0.00',
  `status` enum('Active','Dormant','Closed') COLLATE utf8mb4_general_ci DEFAULT 'Active',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `account_number` (`account_number`),
  KEY `client_id` (`client_id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `savings_accounts`
--

INSERT INTO `savings_accounts` (`id`, `client_id`, `account_number`, `balance`, `status`, `created_at`) VALUES
(1, 1, 'SA-000001', 0.00, 'Active', '2026-05-29 11:47:58'),
(2, 2, 'SA-000002', 6000000.00, 'Active', '2026-07-03 06:44:03');

-- --------------------------------------------------------

--
-- Table structure for table `savings_transactions`
--

DROP TABLE IF EXISTS `savings_transactions`;
CREATE TABLE IF NOT EXISTS `savings_transactions` (
  `id` int NOT NULL AUTO_INCREMENT,
  `account_id` int NOT NULL,
  `transaction_type` enum('Deposit','Withdrawal','Interest','Fee') COLLATE utf8mb4_general_ci NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `balance_after` decimal(15,2) NOT NULL,
  `remarks` text COLLATE utf8mb4_general_ci,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `account_id` (`account_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `savings_transactions`
--

INSERT INTO `savings_transactions` (`id`, `account_id`, `transaction_type`, `amount`, `balance_after`, `remarks`, `created_at`) VALUES
(1, 2, 'Deposit', 6000000.00, 6000000.00, 'Client self-service deposit via M-Pesa (Ref: D2A4F9A5D6)', '2026-07-21 08:24:07');

-- --------------------------------------------------------

--
-- Table structure for table `system_settings`
--

DROP TABLE IF EXISTS `system_settings`;
CREATE TABLE IF NOT EXISTS `system_settings` (
  `id` int NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `setting_value` text COLLATE utf8mb4_general_ci NOT NULL,
  `setting_type` varchar(50) COLLATE utf8mb4_general_ci DEFAULT 'text',
  `description` text COLLATE utf8mb4_general_ci,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `setting_key` (`setting_key`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `system_settings`
--

INSERT INTO `system_settings` (`id`, `setting_key`, `setting_value`, `setting_type`, `description`, `updated_at`) VALUES
(1, 'institution_name', 'MicroFinance Management System', 'text', 'Institution name', '2026-06-26 08:31:10'),
(2, 'institution_email', 'info@mms.com', 'email', 'Official email address', '2026-06-26 08:31:10'),
(3, 'institution_phone', '+255 700 000 000', 'text', 'Official phone number', '2026-06-26 08:31:10'),
(4, 'institution_address', 'Dar es Salaam, Tanzania', 'text', 'Physical address', '2026-06-26 08:31:10'),
(5, 'currency_code', 'TZS', 'text', 'Currency code', '2026-06-26 08:31:10'),
(6, 'currency_symbol', 'TZS', 'text', 'Currency symbol', '2026-06-26 08:31:10'),
(7, 'default_interest_rate', '15.00', 'number', 'Default annual interest rate (%)', '2026-06-26 08:31:10'),
(8, 'penalty_rate', '2.00', 'number', 'Late payment penalty rate (%)', '2026-06-26 08:31:10'),
(9, 'min_loan_amount', '10000', 'number', 'Minimum loan amount', '2026-06-26 08:31:10'),
(10, 'max_loan_amount', '10000000', 'number', 'Maximum loan amount', '2026-06-26 08:31:10'),
(11, 'sms_enabled', '1', 'boolean', 'Enable SMS notifications', '2026-07-03 13:07:04'),
(12, 'email_enabled', '1', 'boolean', 'Enable email notifications', '2026-06-26 08:31:10'),
(13, 'backup_enabled', '1', 'boolean', 'Enable automatic backups', '2026-06-26 08:31:10'),
(14, 'maintenance_mode', '1', 'boolean', 'System maintenance mode', '2026-06-26 10:36:12');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
CREATE TABLE IF NOT EXISTS `users` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `email` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `role` enum('Admin','Loan Officer','Manager','Cashier','Recovery Officer') COLLATE utf8mb4_general_ci DEFAULT 'Loan Officer',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `remember_token` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `reset_token` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `reset_expires` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password`, `role`, `created_at`, `remember_token`, `reset_token`, `reset_expires`) VALUES
(1, 'System Admin', 'admin@mms.com', '$2y$10$5uNjn9nMzuEsOjF3nFTn3.Z1MMYzOzl4BOuvj9LfFDuYCK2WfVwKi', 'Admin', '2026-05-29 06:04:34', NULL, NULL, NULL),
(2, 'juma mashauri', 'mashauri.juma@gmail.com', '$2y$10$nz2PFk7I1FzliPLet1i53O7sAsiz35atNMQBIe4P.hZKC07xr6lMa', 'Loan Officer', '2026-06-01 12:02:19', NULL, NULL, NULL),
(3, 'zaituni nduru', 'zaituninduru@gmail.com', '$2y$10$CdOT1sGGkGUKXLMinvtU6.PrzbFvEPnNL4ZWiApoSDEg7lU0kNqlS', 'Cashier', '2026-07-03 09:18:39', NULL, NULL, NULL),
(4, 'Riadhwa Rwambo', 'manager@mms.com', '$2y$10$VZJMs4.ujK8Ujks18wY8l.fb83DfVCCBDWFZ0/wAcqlire3.xvRFi', 'Manager', '2026-07-13 06:54:08', NULL, NULL, NULL);

--
-- Constraints for dumped tables
--

--
-- Constraints for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD CONSTRAINT `audit_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `client_documents`
--
ALTER TABLE `client_documents`
  ADD CONSTRAINT `client_documents_ibfk_1` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `client_documents_ibfk_2` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `client_investments`
--
ALTER TABLE `client_investments`
  ADD CONSTRAINT `client_investments_ibfk_1` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `client_investments_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `investment_products` (`id`);

--
-- Constraints for table `investment_transactions`
--
ALTER TABLE `investment_transactions`
  ADD CONSTRAINT `investment_transactions_ibfk_1` FOREIGN KEY (`investment_id`) REFERENCES `client_investments` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `loans`
--
ALTER TABLE `loans`
  ADD CONSTRAINT `loans_ibfk_1` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `loans_ibfk_2` FOREIGN KEY (`appraised_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `loans_ibfk_3` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `loans_ibfk_4` FOREIGN KEY (`disbursed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `loans_ibfk_5` FOREIGN KEY (`product_id`) REFERENCES `loan_products` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `loan_collateral`
--
ALTER TABLE `loan_collateral`
  ADD CONSTRAINT `loan_collateral_ibfk_1` FOREIGN KEY (`loan_id`) REFERENCES `loans` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `loan_guarantors`
--
ALTER TABLE `loan_guarantors`
  ADD CONSTRAINT `loan_guarantors_ibfk_1` FOREIGN KEY (`loan_id`) REFERENCES `loans` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `loan_notes`
--
ALTER TABLE `loan_notes`
  ADD CONSTRAINT `loan_notes_ibfk_1` FOREIGN KEY (`loan_id`) REFERENCES `loans` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `loan_notes_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `payment_transactions`
--
ALTER TABLE `payment_transactions`
  ADD CONSTRAINT `payment_transactions_ibfk_1` FOREIGN KEY (`repayment_id`) REFERENCES `repayments` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `payment_transactions_ibfk_2` FOREIGN KEY (`received_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `repayments`
--
ALTER TABLE `repayments`
  ADD CONSTRAINT `repayments_ibfk_1` FOREIGN KEY (`loan_id`) REFERENCES `loans` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `savings_accounts`
--
ALTER TABLE `savings_accounts`
  ADD CONSTRAINT `savings_accounts_ibfk_1` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `savings_transactions`
--
ALTER TABLE `savings_transactions`
  ADD CONSTRAINT `savings_transactions_ibfk_1` FOREIGN KEY (`account_id`) REFERENCES `savings_accounts` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
