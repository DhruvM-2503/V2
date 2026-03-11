-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Mar 10, 2026 at 11:55 AM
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
-- Database: `cashbook`
--

-- --------------------------------------------------------

--
-- Table structure for table `backup_logs`
--

CREATE TABLE `backup_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `file_name` varchar(255) DEFAULT NULL,
  `status` enum('success','failed') NOT NULL,
  `created` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `backup_logs`
--

INSERT INTO `backup_logs` (`id`, `user_id`, `file_name`, `status`, `created`) VALUES
(15, 5, 'cashbook_backup_2026_01_19_17_15_08.json', 'success', '2026-01-19 17:15:08'),
(16, 1, 'cashbook_backup_2026_01_20_09_20_57.json', 'success', '2026-01-20 09:20:57'),
(17, 1, 'cashbook_backup_2026_01_20_17_05_37.json', 'success', '2026-01-20 17:05:37'),
(18, 1, 'cashbook_backup_2026_01_23_10_29_25.json', 'success', '2026-01-23 10:29:25'),
(19, 1, 'cashbook_backup_2026_01_27_18_01_02.json', 'success', '2026-01-27 18:01:02'),
(20, 1, 'cashbook_backup_2026_01_28_15_00_41.json', 'success', '2026-01-28 15:00:41'),
(21, 4, 'cashbook_backup_2026_01_31_12_37_03.json', 'success', '2026-01-31 12:37:03'),
(27, 1, 'cashbook_backup_2026_02_19_14_10_31.json', 'success', '2026-02-19 14:10:31'),
(28, 1, 'cashbook_backup_2026_02_19_14_45_17.json', 'success', '2026-02-19 14:45:17'),
(29, 1, 'cashbook_backup_2026_02_19_15_20_12.json', 'success', '2026-02-19 15:20:12'),
(30, 1, 'cashbook_backup_2026_02_20_11_45_44.json', 'success', '2026-02-20 11:45:44');

-- --------------------------------------------------------

--
-- Table structure for table `cashbooks`
--

CREATE TABLE `cashbooks` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `is_archived` tinyint(1) NOT NULL DEFAULT 0,
  `name` varchar(100) NOT NULL,
  `created` datetime DEFAULT current_timestamp(),
  `modified` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `cashbooks`
--

INSERT INTO `cashbooks` (`id`, `user_id`, `is_archived`, `name`, `created`, `modified`) VALUES
(53, 4, 0, 'Testing', '2026-01-19 12:30:31', '2026-02-16 12:37:54'),
(60, 5, 0, 'Monthly', '2026-01-02 09:41:54', '2026-02-16 12:37:49'),
(61, 5, 0, 'Festival', '2026-01-02 09:44:10', '2026-01-02 09:44:10'),
(98, 5, 0, 'Jaydeep', '2026-01-28 17:52:06', '2026-01-28 17:52:06'),
(128, 1, 0, 'Trip', '2026-02-19 15:20:40', '2026-03-07 09:04:56'),
(130, 1, 0, 'Java', '2026-02-19 15:20:40', '2026-03-06 16:46:18');

-- --------------------------------------------------------

--
-- Table structure for table `cashbook_members`
--

CREATE TABLE `cashbook_members` (
  `id` int(11) NOT NULL,
  `cashbook_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `role_id` int(11) DEFAULT NULL,
  `status` varchar(50) DEFAULT 'pending',
  `invited_by` int(11) DEFAULT NULL,
  `invited_at` datetime DEFAULT NULL,
  `joined_at` datetime DEFAULT NULL,
  `removed_at` datetime DEFAULT NULL,
  `created` datetime DEFAULT NULL,
  `modified` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `cashbook_members`
--

INSERT INTO `cashbook_members` (`id`, `cashbook_id`, `user_id`, `role_id`, `status`, `invited_by`, `invited_at`, `joined_at`, `removed_at`, `created`, `modified`) VALUES
(27, 130, 5, 2, 'removed', 1, '2026-03-10 10:48:03', '2026-03-10 10:48:59', '2026-03-10 10:54:58', '2026-03-10 10:48:03', '2026-03-10 10:54:58'),
(28, 130, 5, 2, 'accepted', 1, '2026-03-10 10:55:53', '2026-03-10 10:56:06', NULL, '2026-03-10 10:55:53', '2026-03-10 10:56:06'),
(29, 61, 1, 2, 'removed', 5, '2026-03-10 11:07:51', '2026-03-10 11:08:00', '2026-03-10 11:15:01', '2026-03-10 11:07:51', '2026-03-10 11:15:01');

-- --------------------------------------------------------

--
-- Table structure for table `cashbook_roles`
--

CREATE TABLE `cashbook_roles` (
  `id` int(11) NOT NULL,
  `role_name` varchar(50) NOT NULL,
  `permissions` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`permissions`)),
  `created` datetime NOT NULL,
  `modified` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `cashbook_roles`
--

INSERT INTO `cashbook_roles` (`id`, `role_name`, `permissions`, `created`, `modified`) VALUES
(1, 'owner', '{\n        \"can_view\": true,\n        \"can_add\": true,\n        \"can_edit\": true,\n        \"can_delete\": true,\n        \"can_import\": true,\n        \"can_export\": true,\n        \"can_view_trash\": true,\n        \"can_restore\": true,\n        \"can_delete_permanently\": true\n    }', '2026-03-10 09:44:22', '2026-03-10 09:44:22'),
(2, 'member', '{\n        \"can_view\": true,\n        \"can_add\": true,\n        \"can_edit\": true,\n        \"can_delete\": true,\n        \"can_import\": true,\n        \"can_export\": true,\n        \"can_view_trash\": true,\n        \"can_restore\": true,\n        \"can_delete_permanently\": false\n    }', '2026-03-10 09:44:33', '2026-03-10 09:44:33');

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `type` enum('cashin','cashout') NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created` datetime DEFAULT current_timestamp(),
  `modified` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`, `type`, `is_active`, `created`, `modified`) VALUES
(1, 'Opening Balance', 'cashin', 1, '2025-12-30 10:40:10', '2025-12-30 10:40:10'),
(2, 'Salary', 'cashin', 1, '2025-12-30 10:40:10', '2025-12-30 10:40:10'),
(3, 'Business Income', 'cashin', 1, '2025-12-30 10:40:10', '2025-12-30 10:40:10'),
(4, 'Sales', 'cashin', 1, '2025-12-30 10:40:10', '2025-12-30 10:40:10'),
(5, 'Loan Received', 'cashin', 1, '2025-12-30 10:40:10', '2025-12-30 10:40:10'),
(6, 'Other Income', 'cashin', 1, '2025-12-30 10:40:10', '2025-12-30 10:40:10'),
(7, 'Food', 'cashout', 1, '2025-12-30 10:40:52', '2025-12-30 10:40:52'),
(8, 'Rent', 'cashout', 1, '2025-12-30 10:40:52', '2025-12-30 10:40:52'),
(9, 'Transport', 'cashout', 1, '2025-12-30 10:40:52', '2025-12-30 10:40:52'),
(10, 'Bills', 'cashout', 1, '2025-12-30 10:40:52', '2025-12-30 10:40:52'),
(11, 'Shopping', 'cashout', 1, '2025-12-30 10:40:52', '2025-12-30 10:40:52'),
(12, 'Medical', 'cashout', 1, '2025-12-30 10:40:52', '2025-12-30 10:40:52'),
(13, 'Entertainment', 'cashout', 1, '2025-12-30 10:40:52', '2025-12-30 10:40:52'),
(14, 'Other Expense', 'cashout', 1, '2025-12-30 10:40:52', '2025-12-30 10:40:52');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `type` varchar(50) NOT NULL,
  `message` text NOT NULL,
  `link` varchar(255) DEFAULT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created` datetime DEFAULT NULL,
  `modified` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `type`, `message`, `link`, `is_read`, `created`, `modified`) VALUES
(1, 14, 'invitation', 'admin invited you to join cashbook: Shared', '{\"controller\":\"Collaboration\",\"action\":\"invitations\"}', 1, '2026-02-25 12:30:45', '2026-02-25 12:30:45'),
(2, 1, 'invitation_accepted', 'User3 accepted your invitation to join: Shared', '{\"controller\":\"Collaboration\",\"action\":\"members\",\"0\":154}', 1, '2026-02-25 12:31:14', '2026-02-25 12:31:14'),
(3, 14, 'invitation', 'admin invited you to join cashbook: Shared', '{\"controller\":\"Collaboration\",\"action\":\"invitations\"}', 1, '2026-02-25 13:00:10', '2026-02-25 13:00:10'),
(4, 1, 'invitation_accepted', 'User3 accepted your invitation to join: Shared', '{\"controller\":\"Collaboration\",\"action\":\"members\",\"0\":155}', 1, '2026-02-25 13:00:22', '2026-02-25 13:00:22'),
(5, 12, 'invitation', 'admin invited you to join cashbook: Shared', '{\"controller\":\"Collaboration\",\"action\":\"invitations\"}', 1, '2026-03-02 11:23:12', '2026-03-02 11:23:12'),
(6, 1, 'invitation_accepted', 'User4 accepted your invitation to join: Shared', '{\"controller\":\"Collaboration\",\"action\":\"members\",\"0\":155}', 1, '2026-03-02 11:23:25', '2026-03-02 11:23:25'),
(7, 1, 'invitation', 'User6 invited you to join cashbook: First', '{\"controller\":\"Collaboration\",\"action\":\"invitations\"}', 1, '2026-03-06 11:53:35', '2026-03-06 11:53:35'),
(8, 15, 'invitation_accepted', 'admin accepted your invitation to join: First', '{\"controller\":\"Collaboration\",\"action\":\"members\",\"0\":156}', 1, '2026-03-06 11:55:13', '2026-03-06 11:55:13'),
(9, 15, 'invitation', 'admin invited you to join cashbook: Excel', '{\"controller\":\"Collaboration\",\"action\":\"invitations\"}', 1, '2026-03-06 12:12:14', '2026-03-06 12:12:14'),
(10, 15, 'invitation', 'admin invited you to join cashbook: Excel', '{\"controller\":\"Collaboration\",\"action\":\"invitations\"}', 1, '2026-03-06 12:15:50', '2026-03-06 12:15:50'),
(11, 5, 'invitation', 'admin invited you to join cashbook: Java', '{\"controller\":\"Collaboration\",\"action\":\"index\"}', 1, '2026-03-10 10:48:03', '2026-03-10 10:48:03'),
(12, 1, 'invitation_accepted', 'User2 accepted your invitation to join: Java', '{\"controller\":\"Collaboration\",\"action\":\"index\"}', 1, '2026-03-10 10:48:59', '2026-03-10 10:48:59'),
(13, 5, 'invitation', 'admin invited you to join cashbook: Java', '{\"controller\":\"Collaboration\",\"action\":\"index\"}', 1, '2026-03-10 10:55:53', '2026-03-10 10:55:53'),
(14, 1, 'invitation_accepted', 'User2 accepted your invitation to join: Java', '{\"controller\":\"Collaboration\",\"action\":\"index\"}', 1, '2026-03-10 10:56:06', '2026-03-10 10:56:06'),
(15, 1, 'invitation', 'User2 invited you to join cashbook: Festival', '{\"controller\":\"Collaboration\",\"action\":\"index\"}', 1, '2026-03-10 11:07:51', '2026-03-10 11:07:51'),
(16, 5, 'invitation_accepted', 'admin accepted your invitation to join: Festival', '{\"controller\":\"Collaboration\",\"action\":\"index\"}', 1, '2026-03-10 11:08:00', '2026-03-10 11:08:00');

-- --------------------------------------------------------

--
-- Table structure for table `remember_me_tokens`
--

CREATE TABLE `remember_me_tokens` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `selector` varchar(255) NOT NULL,
  `hashed_validator` varchar(255) NOT NULL,
  `expires_at` datetime NOT NULL,
  `created` datetime DEFAULT current_timestamp(),
  `modified` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `remember_me_tokens`
--

INSERT INTO `remember_me_tokens` (`id`, `user_id`, `selector`, `hashed_validator`, `expires_at`, `created`, `modified`) VALUES
(131, 1, '155d3f2ad328c724', '$2y$10$PuIOZ8Z/X2dnpnT4AmAvWu0ms5WGoDbBMwb/Hxe3igGN3j7dLqFW2', '2026-04-08 14:22:40', '2026-03-09 14:22:40', '2026-03-09 14:22:40'),
(132, 5, '6453a1b50a98d8a2', '$2y$10$OWnOVuYnZMU/M0mBGjrPBOh2Z8E5fr/V6bBsiEKOX7VYns33a3bye', '2026-04-09 10:48:43', '2026-03-10 10:48:43', '2026-03-10 10:48:43');

-- --------------------------------------------------------

--
-- Table structure for table `transactions`
--

CREATE TABLE `transactions` (
  `id` int(11) NOT NULL,
  `type` varchar(50) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `balance` decimal(10,2) NOT NULL DEFAULT 0.00,
  `transaction_date` date NOT NULL,
  `transaction_time` time DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `cashbook_id` int(11) NOT NULL,
  `category_id` int(11) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `modified_by` int(11) DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `created` datetime DEFAULT current_timestamp(),
  `modified` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `transactions`
--

INSERT INTO `transactions` (`id`, `type`, `amount`, `balance`, `transaction_date`, `transaction_time`, `remarks`, `cashbook_id`, `category_id`, `created_by`, `modified_by`, `deleted_at`, `created`, `modified`) VALUES
(206, 'cashin', 1200.00, 1200.00, '2026-01-13', '00:00:00', 'Office deposit', 53, 1, 4, NULL, NULL, '2026-01-19 12:36:37', '2026-02-17 18:18:14'),
(207, 'cashout', 300.00, 900.00, '2026-01-14', '00:00:00', 'Stationery      ', 53, 2, 4, NULL, NULL, '2026-01-19 12:36:38', '2026-02-17 18:18:14'),
(208, 'cashin', 800.00, 1700.00, '2026-01-15', '00:00:00', 'Client advance', 53, 3, 4, NULL, NULL, '2026-01-19 12:36:38', '2026-02-17 18:18:14'),
(209, 'cashout', 100.00, 1600.00, '2026-01-16', '00:00:00', 'Taxi fare', 53, 4, 4, NULL, NULL, '2026-01-19 12:36:38', '2026-02-17 18:18:14'),
(210, 'cashin', 1500.00, 3100.00, '2026-01-17', '00:00:00', 'Project bonus', 53, 1, 4, NULL, NULL, '2026-01-19 12:36:38', '2026-02-17 18:18:14'),
(211, 'cashout', 450.00, 2650.00, '2026-01-18', '00:00:00', 'Internet bill', 53, 2, 4, NULL, NULL, '2026-01-19 12:36:38', '2026-02-17 18:18:14'),
(212, 'cashin', 2500.00, 5150.00, '2026-01-19', '00:00:00', 'Balance', 53, 1, 4, NULL, NULL, '2026-01-19 12:31:10', '2026-02-17 18:18:14'),
(213, 'cashin', 700.00, 5850.00, '2026-01-19', '00:00:00', 'Refund received', 53, 3, 4, NULL, NULL, '2026-01-19 12:36:38', '2026-02-17 18:18:14'),
(214, 'cashout', 200.00, 5650.00, '2026-01-20', '00:00:00', 'Lunch expenses', 53, 4, 4, NULL, NULL, '2026-01-19 12:36:38', '2026-02-17 18:18:14'),
(233, 'cashin', 5000.00, 5000.00, '2026-01-01', '00:00:00', 'Current Balance', 60, 1, 5, NULL, NULL, '2026-01-02 09:42:40', '2026-02-09 10:41:03'),
(234, 'cashout', 1800.00, 3200.00, '2026-01-01', '00:00:00', 'Monthly food cost', 60, 7, 5, NULL, NULL, '2026-01-02 09:45:00', '2026-02-09 10:41:03'),
(235, 'cashout', 1200.00, 2000.00, '2026-01-02', '00:00:00', 'Petrol Cost ', 60, 14, 5, NULL, NULL, '2026-01-02 09:45:39', '2026-02-09 10:41:03'),
(236, 'cashout', 250.00, 1750.00, '2026-01-02', '00:00:00', 'Movies', 60, 13, 5, NULL, NULL, '2026-01-02 09:45:59', '2026-02-09 10:41:03'),
(237, 'cashout', 500.00, 1250.00, '2026-01-02', '00:00:00', 'Random Shopping', 60, 11, 5, NULL, NULL, '2026-01-02 09:46:27', '2026-02-09 10:41:03'),
(238, 'cashout', 380.00, 870.00, '2026-01-02', '00:00:00', 'Phone recharge bill', 60, 10, 5, NULL, NULL, '2026-01-02 09:47:34', '2026-02-09 10:41:03'),
(239, 'cashin', 1200.00, 2070.00, '2026-01-13', '00:00:00', 'Office deposit', 60, 1, 5, NULL, NULL, '2026-01-19 17:40:51', '2026-02-09 10:41:03'),
(240, 'cashout', 300.00, 1770.00, '2026-01-14', '00:00:00', 'Stationery      ', 60, 2, 5, NULL, NULL, '2026-01-19 17:40:51', '2026-02-09 10:41:03'),
(241, 'cashin', 800.00, 2570.00, '2026-01-15', '00:00:00', 'Client advance', 60, 3, 5, NULL, NULL, '2026-01-19 17:40:51', '2026-02-09 10:41:03'),
(242, 'cashout', 100.00, 2470.00, '2026-01-16', '00:00:00', 'Taxi fare', 60, 4, 5, NULL, NULL, '2026-01-19 17:40:51', '2026-02-09 10:41:03'),
(243, 'cashin', 1500.00, 3970.00, '2026-01-17', '00:00:00', 'Project bonus', 60, 1, 5, NULL, NULL, '2026-01-19 17:40:51', '2026-02-09 10:41:03'),
(244, 'cashout', 450.00, 3520.00, '2026-01-18', '00:00:00', 'Internet bill', 60, 2, 5, NULL, NULL, '2026-01-19 17:40:51', '2026-02-09 10:41:03'),
(245, 'cashin', 700.00, 4220.00, '2026-01-19', '00:00:00', 'Refund received', 60, 3, 5, NULL, NULL, '2026-01-19 17:40:51', '2026-02-09 10:41:03'),
(246, 'cashout', 200.00, 4020.00, '2026-01-20', '00:00:00', 'Lunch expenses', 60, 4, 5, NULL, NULL, '2026-01-19 17:40:52', '2026-02-09 10:41:03'),
(528, 'cashin', 1500.00, 1500.00, '2026-01-01', '00:00:00', 'Salary', 61, 2, 5, NULL, NULL, '2026-01-28 16:07:53', '2026-02-09 10:41:03'),
(529, 'cashout', 200.00, 1300.00, '2026-01-02', '00:00:00', 'Grocery', 61, 11, 5, NULL, NULL, '2026-01-28 16:07:53', '2026-02-09 10:41:03'),
(530, 'cashin', 500.00, 1800.00, '2026-01-03', '00:00:00', 'Freelance Work', 61, 6, 5, NULL, NULL, '2026-01-28 16:07:53', '2026-02-09 10:41:03'),
(531, 'cashout', 100.00, 1700.00, '2026-01-04', '00:00:00', 'Transport', 61, 9, 5, NULL, NULL, '2026-01-28 16:07:53', '2026-02-09 10:41:03'),
(532, 'cashin', 300.00, 2000.00, '2026-01-05', '00:00:00', 'Gift', 61, 6, 5, NULL, NULL, '2026-01-28 16:07:53', '2026-02-09 10:41:03'),
(533, 'cashout', 50.00, 1950.00, '2026-01-06', '00:00:00', 'Coffee', 61, 10, 5, NULL, NULL, '2026-01-28 16:07:53', '2026-02-09 10:41:03'),
(590, 'cashin', 5000.00, 5000.00, '2026-01-13', '00:00:00', 'Office deposit', 98, 1, 5, NULL, NULL, '2026-01-28 17:52:35', '2026-02-09 10:41:03'),
(591, 'cashout', 550.00, 4450.00, '2026-01-14', '00:00:00', 'Stationery      ', 98, 10, 5, NULL, NULL, '2026-01-28 17:52:35', '2026-02-09 10:41:03'),
(592, 'cashin', 400.00, 4850.00, '2026-01-15', '00:00:00', 'Income received', 98, 3, 5, NULL, NULL, '2026-01-28 17:52:35', '2026-02-09 10:41:03'),
(593, 'cashout', 300.00, 4550.00, '2026-01-16', '00:00:00', 'Taxi fare', 98, 9, 5, NULL, NULL, '2026-01-28 17:52:35', '2026-02-09 10:41:03'),
(594, 'cashin', 1000.00, 5550.00, '2026-01-17', '00:00:00', 'Project bonus', 98, 1, 5, NULL, NULL, '2026-01-28 17:52:35', '2026-02-09 10:41:03'),
(595, 'cashout', 750.00, 4800.00, '2026-01-18', '00:00:00', 'Internet bill', 98, 10, 5, NULL, NULL, '2026-01-28 17:52:35', '2026-02-09 10:41:03'),
(596, 'cashin', 1000.00, 5800.00, '2026-01-19', '00:00:00', 'Refund received', 98, 3, 5, NULL, NULL, '2026-01-28 17:52:35', '2026-02-09 10:41:03'),
(597, 'cashin', 250.00, 6050.00, '2026-01-19', '00:00:00', 'Refund', 98, 3, 5, NULL, NULL, '2026-01-28 17:52:35', '2026-02-09 10:41:03'),
(598, 'cashout', 5300.00, 750.00, '2026-01-20', '00:00:00', 'Nothing', 98, 14, 5, NULL, NULL, '2026-01-28 17:52:35', '2026-02-09 10:41:03'),
(884, 'cashin', 5000.00, 5000.00, '2026-01-01', '17:25:00', 'Trip Budget', 128, 1, 1, 1, NULL, '2026-02-19 15:20:40', '2026-03-09 16:01:24'),
(885, 'cashout', 410.00, 0.00, '2026-01-01', '00:00:00', 'Train ticket', 128, 9, 1, 1, '2026-03-06 14:32:32', '2026-02-19 15:20:40', '2026-03-06 09:02:32'),
(888, 'cashout', 190.00, 4810.00, '2026-01-02', '00:00:00', 'Food at Dwarka', 128, 7, 1, 1, NULL, '2026-02-19 15:20:40', '2026-03-09 16:01:24'),
(889, 'cashout', 40.00, 4770.00, '2026-01-02', '00:00:00', 'Rickshaw', 128, 9, 1, 1, NULL, '2026-02-19 15:20:40', '2026-03-09 16:01:24'),
(890, 'cashout', 250.00, 4520.00, '2026-01-02', '00:00:00', 'Train to veraval', 128, 9, 1, 1, NULL, '2026-02-19 15:20:40', '2026-03-09 16:01:24'),
(892, 'cashin', 500.00, 500.00, '2026-01-03', '00:00:00', 'Freelance Work', 130, 6, 1, 1, NULL, '2026-02-19 15:20:40', '2026-03-10 11:20:23'),
(893, 'cashout', 50.00, 4470.00, '2026-01-03', '00:00:00', 'Rickshaw', 128, 9, 1, 1, NULL, '2026-02-19 15:20:40', '2026-03-09 16:01:24'),
(894, 'cashout', 40.00, 4430.00, '2026-01-03', '00:00:00', 'Train to Sasan Gir', 128, 9, 1, 1, NULL, '2026-02-19 15:20:40', '2026-03-09 16:01:24'),
(895, 'cashout', 450.00, 3980.00, '2026-01-03', '00:00:00', 'Hotel Bill', 128, 10, 1, 1, NULL, '2026-02-19 15:20:40', '2026-03-09 16:01:24'),
(896, 'cashout', 120.00, 3860.00, '2026-01-03', '00:00:00', 'Rickshaw to Devaliya', 128, 9, 1, 1, NULL, '2026-02-19 15:20:40', '2026-03-09 16:01:24'),
(897, 'cashout', 240.00, 3620.00, '2026-01-03', '00:00:00', 'Complete food ', 128, 7, 1, 1, NULL, '2026-02-19 15:20:40', '2026-03-09 16:01:24'),
(898, 'cashout', 150.00, 3470.00, '2026-01-03', '00:00:00', 'Ticket of Devaliya', 128, 14, 1, 1, NULL, '2026-02-19 15:20:40', '2026-03-09 16:01:24'),
(900, 'cashout', 100.00, 400.00, '2026-01-04', '00:00:00', 'Transport', 130, 9, 1, 1, NULL, '2026-02-19 15:20:40', '2026-03-10 11:20:23'),
(901, 'cashout', 800.00, 2670.00, '2026-01-04', '00:00:00', 'Safari ticket', 128, 14, 1, 1, NULL, '2026-02-19 15:20:40', '2026-03-09 16:01:24'),
(902, 'cashout', 1800.00, 870.00, '2026-01-04', '00:00:00', 'Resort ', 128, 10, 1, 1, NULL, '2026-02-19 15:20:40', '2026-03-09 16:01:24'),
(903, 'cashout', 300.00, 570.00, '2026-01-04', '00:00:00', 'Taxi to junagadh ', 128, 9, 1, 1, NULL, '2026-02-19 15:20:40', '2026-03-09 16:01:24'),
(905, 'cashin', 300.00, 700.00, '2026-01-05', '15:23:00', 'Gift', 130, 6, 1, 1, NULL, '2026-02-19 15:20:40', '2026-03-10 11:20:23'),
(1299, 'cashout', 250.00, 320.00, '2026-03-01', '16:45:00', 'Testing', 128, NULL, 1, NULL, NULL, '2026-03-09 09:21:14', '2026-03-09 16:01:24'),
(1300, 'cashout', 150.00, 170.00, '2026-03-08', '18:00:00', 'Time testing', 128, NULL, 1, NULL, NULL, '2026-03-09 09:33:00', '2026-03-09 16:01:24'),
(1302, 'cashout', 550.00, 150.00, '2026-03-09', '10:32:00', 'Negative balance checking ', 130, NULL, 1, NULL, NULL, '2026-03-09 10:33:07', '2026-03-10 11:20:23'),
(1303, 'cashin', 25.00, 175.00, '2026-03-09', '12:40:00', 'dwasrdx', 130, NULL, 1, 1, NULL, '2026-03-09 10:33:33', '2026-03-10 11:20:23');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(100) NOT NULL,
  `phone_number` varchar(20) DEFAULT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','user') DEFAULT 'user',
  `status` enum('active','inactive') DEFAULT 'active',
  `created` datetime DEFAULT current_timestamp(),
  `modified` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `password_reset_token` varchar(255) DEFAULT NULL,
  `password_reset_expires` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `phone_number`, `email`, `password`, `role`, `status`, `created`, `modified`, `password_reset_token`, `password_reset_expires`) VALUES
(1, 'admin', '8855416612', 'milan.queueloop@gmail.com', '$2y$10$cqRQ.tJrpymbGyixD5sDg.Y28dVKSvWTTLcE6fMcgqK60QTHGJEkq', 'admin', 'active', '2025-12-22 17:30:33', '2026-03-02 16:32:24', NULL, NULL),
(4, 'user1', '9965741236', 'user1@gmail.com', '$2y$10$cNESbLY2L0.vzoZjFRViFuI19M5YblPKfp21qV8TcBhzVabLieS6O', 'user', 'active', '2025-12-30 14:21:14', '2026-03-06 10:54:46', NULL, NULL),
(5, 'User2', '9942358716', 'User2@gmail.com', '$2y$10$tBTmLIhfUp5ROWXXiEW24.ubtjctjQUEX8U3/cSB4bmuizOkIXLHa', 'user', 'active', '2026-01-02 09:31:06', '2026-01-08 17:52:55', NULL, NULL),
(12, 'User4', '9963123587', 'User4@gmail.com', '$2y$10$Ciq5fjqHt7TXKXLKFTgtN.KltHy8Pd8lH8AuVxM1iTJY64pwcuqfu', 'user', 'active', '2026-02-23 16:36:49', '2026-03-02 10:58:33', NULL, NULL),
(14, 'User3', '9963214525', 'User3@gmail.com', '$2y$10$peimPe6fBgbQFDM0C/SrbuUayhkvXAeFG5AbPIRNdyUBZ31YfunI2', 'user', 'active', '2026-02-24 17:54:23', '2026-03-02 17:14:12', NULL, NULL),
(15, 'User6', '9963214523', 'User6@gmail.com', '$2y$10$ssfrKPDagJZNUiSdsXR1NO4MqxeQRiC0jNl8uY9CRjOIAqDFZMZx2', 'user', 'active', '2026-02-27 09:22:59', '2026-02-27 09:22:59', NULL, NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `backup_logs`
--
ALTER TABLE `backup_logs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `cashbooks`
--
ALTER TABLE `cashbooks`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `cashbook_members`
--
ALTER TABLE `cashbook_members`
  ADD PRIMARY KEY (`id`),
  ADD KEY `role_id` (`role_id`);

--
-- Indexes for table `cashbook_roles`
--
ALTER TABLE `cashbook_roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_role_name` (`role_name`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_type` (`type`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `remember_me_tokens`
--
ALTER TABLE `remember_me_tokens`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `selector` (`selector`);

--
-- Indexes for table `transactions`
--
ALTER TABLE `transactions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_modified_by` (`modified_by`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `backup_logs`
--
ALTER TABLE `backup_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=31;

--
-- AUTO_INCREMENT for table `cashbooks`
--
ALTER TABLE `cashbooks`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=157;

--
-- AUTO_INCREMENT for table `cashbook_members`
--
ALTER TABLE `cashbook_members`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=30;

--
-- AUTO_INCREMENT for table `cashbook_roles`
--
ALTER TABLE `cashbook_roles`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `remember_me_tokens`
--
ALTER TABLE `remember_me_tokens`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=133;

--
-- AUTO_INCREMENT for table `transactions`
--
ALTER TABLE `transactions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1309;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `cashbook_members`
--
ALTER TABLE `cashbook_members`
  ADD CONSTRAINT `cashbook_members_ibfk_1` FOREIGN KEY (`role_id`) REFERENCES `cashbook_roles` (`id`);

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
