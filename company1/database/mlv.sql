-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 13, 2026 at 05:39 AM
-- Server version: 10.11.19-MariaDB
-- PHP Version: 8.3.37

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `mlv`
--

-- --------------------------------------------------------

--
-- Table structure for table `attendance`
--

CREATE TABLE `attendance` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `work_date` date NOT NULL,
  `time_in` time DEFAULT NULL,
  `time_out` time DEFAULT NULL,
  `hours` decimal(5,2) NOT NULL,
  `ot_hours` decimal(5,2) NOT NULL,
  `daily_rate` decimal(10,2) NOT NULL,
  `ot_rate` decimal(10,2) NOT NULL,
  `std_hours` decimal(4,2) NOT NULL,
  `note` varchar(200) NOT NULL DEFAULT '',
  `updated_by` int(10) UNSIGNED NOT NULL,
  `updated_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `attendance`
--

INSERT INTO `attendance` (`id`, `user_id`, `work_date`, `time_in`, `time_out`, `hours`, `ot_hours`, `daily_rate`, `ot_rate`, `std_hours`, `note`, `updated_by`, `updated_at`) VALUES
(1, 3, '2026-12-13', NULL, NULL, 8.00, 5.00, 400.00, 0.00, 8.00, '', 2, '2026-12-13 12:24:16'),
(3, 3, '2026-12-06', NULL, NULL, 0.00, 0.00, 350.00, 38.80, 8.00, '', 2, '2026-12-13 11:59:33'),
(4, 3, '2026-12-07', NULL, NULL, 8.00, 0.00, 350.00, 38.80, 8.00, '', 2, '2026-12-13 11:59:26'),
(5, 3, '2026-12-08', NULL, NULL, 8.00, 0.00, 350.00, 38.80, 8.00, '', 2, '2026-12-13 11:59:09'),
(8, 3, '2026-12-09', NULL, NULL, 8.00, 0.00, 350.00, 38.80, 8.00, '', 2, '2026-12-13 11:59:21'),
(9, 3, '2026-12-10', NULL, NULL, 8.00, 0.00, 350.00, 38.80, 8.00, '', 2, '2026-12-13 11:59:21'),
(10, 3, '2026-12-11', NULL, NULL, 8.00, 0.00, 350.00, 38.80, 8.00, '', 2, '2026-12-13 11:59:21'),
(11, 3, '2026-12-12', NULL, NULL, 8.00, 0.00, 350.00, 38.80, 8.00, '', 2, '2026-12-13 11:59:21');

-- --------------------------------------------------------

--
-- Table structure for table `att_changes`
--

CREATE TABLE `att_changes` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `work_date` date NOT NULL,
  `time_in` time DEFAULT NULL,
  `time_out` time DEFAULT NULL,
  `ot_hours` decimal(5,2) DEFAULT NULL,
  `note` varchar(200) NOT NULL DEFAULT '',
  `requested_by` int(10) UNSIGNED NOT NULL,
  `status` varchar(10) NOT NULL,
  `decided_by` int(10) UNSIGNED DEFAULT NULL,
  `decided_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `day_value` decimal(3,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `equipment`
--

CREATE TABLE `equipment` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `site` varchar(100) NOT NULL,
  `item` varchar(150) NOT NULL,
  `qty` int(10) UNSIGNED NOT NULL,
  `needed_by` date DEFAULT NULL,
  `note` varchar(300) NOT NULL DEFAULT '',
  `status` varchar(10) NOT NULL,
  `created_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `grades`
--

CREATE TABLE `grades` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(60) NOT NULL,
  `daily_rate` decimal(10,2) NOT NULL,
  `ot_rate` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `inquiries`
--

CREATE TABLE `inquiries` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `phone` varchar(40) NOT NULL,
  `email` varchar(120) NOT NULL,
  `address` varchar(200) NOT NULL,
  `message` text NOT NULL,
  `status` varchar(10) NOT NULL,
  `created_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `inquiries`
--

INSERT INTO `inquiries` (`id`, `name`, `phone`, `email`, `address`, `message`, `status`, `created_at`) VALUES
(1, 'jeffrey bezos', '0969696969696', 'jeffreybezos69@gmail.com', 'Amazon Corporate Headquarters', 'office', 'done', '2026-12-13 12:04:53');

-- --------------------------------------------------------

--
-- Table structure for table `logs`
--

CREATE TABLE `logs` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `action` varchar(40) NOT NULL,
  `detail` varchar(300) NOT NULL,
  `created_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `logs`
--

INSERT INTO `logs` (`id`, `user_id`, `action`, `detail`, `created_at`) VALUES
(1, 2, 'login', 'Boss logged in', '2026-12-13 11:47:12'),
(2, 2, 'login', 'Boss logged in', '2026-12-13 11:48:42'),
(3, 2, 'account', 'Boss approve: elon Mask', '2026-12-13 11:48:48'),
(4, 2, 'salary', 'Boss set salary of elon Mask to 350 / day, OT 38.8, from 2026-12-13', '2026-12-13 11:58:37'),
(5, 2, 'attendance', 'Boss saved 2026-12-13 for elon Mask: 1 day, OT 2 h', '2026-12-13 11:58:49'),
(6, 2, 'attendance', 'Boss saved 2026-12-13 for elon Mask: 1 day, OT 9 h', '2026-12-13 11:58:54'),
(7, 2, 'attendance', 'Boss saved 2026-12-06 for elon Mask: 0.5 day, OT 0 h', '2026-12-13 11:59:09'),
(8, 2, 'attendance', 'Boss saved 2026-12-07 for elon Mask: 0.5 day, OT 1 h', '2026-12-13 11:59:09'),
(9, 2, 'attendance', 'Boss saved 2026-12-08 for elon Mask: 1 day, OT 0 h', '2026-12-13 11:59:09'),
(10, 2, 'attendance', 'Boss saved 2026-12-06 for elon Mask: 1 day, OT 0 h', '2026-12-13 11:59:21'),
(11, 2, 'attendance', 'Boss saved 2026-12-07 for elon Mask: 0.5 day, OT 0 h', '2026-12-13 11:59:21'),
(12, 2, 'attendance', 'Boss saved 2026-12-09 for elon Mask: 1 day, OT 0 h', '2026-12-13 11:59:21'),
(13, 2, 'attendance', 'Boss saved 2026-12-10 for elon Mask: 1 day, OT 0 h', '2026-12-13 11:59:21'),
(14, 2, 'attendance', 'Boss saved 2026-12-11 for elon Mask: 1 day, OT 0 h', '2026-12-13 11:59:21'),
(15, 2, 'attendance', 'Boss saved 2026-12-12 for elon Mask: 1 day, OT 0 h', '2026-12-13 11:59:21'),
(16, 2, 'attendance', 'Boss saved 2026-12-07 for elon Mask: 1 day, OT 0 h', '2026-12-13 11:59:26'),
(17, 2, 'attendance', 'Boss saved 2026-12-06 for elon Mask: 0 day, OT 0 h', '2026-12-13 11:59:33'),
(18, 2, 'name', 'Boss changed own name to Nelliya joice Tigloa', '2026-12-13 12:00:40'),
(19, 2, 'salary', 'Nelliya joice Tigloa set salary of elon Mask to 400 / day, OT 0, from 2026-12-13', '2026-12-13 12:01:28'),
(20, 3, 'login', 'elon Mask logged in', '2026-12-13 12:06:40'),
(21, 2, 'login', 'Nelliya joice Tigloa logged in', '2026-12-13 12:11:25'),
(22, 1, 'login', 'Developer logged in', '2026-12-13 12:21:56'),
(23, 1, 'system', 'Developer changed system settings', '2026-12-13 12:22:31'),
(24, 3, 'login', 'elon Mask logged in', '2026-12-13 12:22:45'),
(25, 3, 'request', 'elon Mask sent a ot request', '2026-12-13 12:23:14'),
(26, 2, 'login', 'Nelliya joice Tigloa logged in', '2026-12-13 12:23:49'),
(27, 2, 'request', 'Nelliya joice Tigloa approved ot request of elon Mask', '2026-12-13 12:24:16'),
(28, 1, 'login', 'Developer logged in', '2026-12-13 12:26:13'),
(29, 1, 'system', 'Developer changed system settings', '2026-12-13 12:26:29'),
(30, 1, 'system', 'Developer changed system settings', '2026-12-13 12:26:47'),
(31, 1, 'system', 'Developer changed system settings', '2026-12-13 12:27:14'),
(32, 1, 'system', 'Developer changed system settings (system locked)', '2026-12-13 12:27:28'),
(33, 1, 'system', 'Developer changed system settings', '2026-12-13 12:27:34'),
(34, 1, 'system', 'Developer changed system settings (system locked)', '2026-12-13 12:28:05'),
(35, 1, 'system', 'Developer changed system settings', '2026-12-13 12:29:42'),
(36, 1, 'system', 'Developer changed system settings (system locked)', '2026-12-13 12:30:10'),
(37, 1, 'system', 'Developer changed system settings', '2026-12-13 12:30:23'),
(38, 1, 'login', 'Developer logged in', '2026-12-13 12:30:45'),
(39, 1, 'system', 'Developer changed system settings (system locked)', '2026-12-13 12:30:50'),
(40, 1, 'system', 'Developer changed system settings', '2026-12-13 12:31:04'),
(41, 2, 'login', 'Nelliya joice Tigloa logged in', '2026-12-13 12:31:15'),
(42, 2, 'login', 'Nelliya joice Tigloa logged in', '2026-12-13 12:32:29');

-- --------------------------------------------------------

--
-- Table structure for table `messages`
--

CREATE TABLE `messages` (
  `id` int(10) UNSIGNED NOT NULL,
  `from_id` int(10) UNSIGNED NOT NULL,
  `to_id` int(10) UNSIGNED DEFAULT NULL,
  `audience` varchar(10) NOT NULL,
  `body` text NOT NULL,
  `created_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `news`
--

CREATE TABLE `news` (
  `id` int(10) UNSIGNED NOT NULL,
  `title` varchar(150) NOT NULL,
  `body` text NOT NULL,
  `image` varchar(80) NOT NULL DEFAULT '',
  `created_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `news`
--

INSERT INTO `news` (`id`, `title`, `body`, `image`, `created_at`) VALUES
(1, 'good job guys', 'doiing a good job', 'd10b0528896a93bd7a25e77b6724ffed.jpg', '2026-12-13 12:33:15'),
(2, 'long day for new', 'hackathon\r\n\r\nhttps://www.facebook.com/mac.lagunilla', 'a072b30147ca5d6b6caea3a55f79c30c.jpg', '2026-12-13 12:34:53'),
(3, 'green and red', 'green and red like chrismas', '9ed98463590d8193f975c17d8e961471.jpg', '2026-12-13 12:37:38'),
(4, 'champion', 'hackathon 2025', 'a97cf29673875698376623440eb65eab.jpg', '2026-12-13 12:38:22');

-- --------------------------------------------------------

--
-- Table structure for table `payslips`
--

CREATE TABLE `payslips` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `week_start` date NOT NULL,
  `days` decimal(5,2) NOT NULL,
  `hours` decimal(7,2) NOT NULL,
  `ot_hours` decimal(7,2) NOT NULL,
  `basic` decimal(12,2) NOT NULL,
  `ot_pay` decimal(12,2) NOT NULL,
  `gross` decimal(12,2) NOT NULL,
  `ded_sss` decimal(10,2) NOT NULL,
  `ded_philhealth` decimal(10,2) NOT NULL,
  `ded_pagibig` decimal(10,2) NOT NULL,
  `ded_tax` decimal(10,2) NOT NULL,
  `ded_other` decimal(10,2) NOT NULL,
  `total_ded` decimal(12,2) NOT NULL,
  `net` decimal(12,2) NOT NULL,
  `released_by` int(10) UNSIGNED NOT NULL,
  `released_at` datetime NOT NULL,
  `plus_pay` decimal(12,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `projects`
--

CREATE TABLE `projects` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `location` varchar(100) NOT NULL,
  `stage` varchar(60) NOT NULL,
  `progress` int(11) NOT NULL,
  `materials` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `requests`
--

CREATE TABLE `requests` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `type` varchar(10) NOT NULL,
  `work_date` date DEFAULT NULL,
  `amount` decimal(10,2) DEFAULT NULL,
  `hours` decimal(5,2) DEFAULT NULL,
  `reason` varchar(500) NOT NULL,
  `status` varchar(10) NOT NULL,
  `decided_by` int(10) UNSIGNED DEFAULT NULL,
  `decision_note` varchar(200) NOT NULL DEFAULT '',
  `decided_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `new_name` varchar(100) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `requests`
--

INSERT INTO `requests` (`id`, `user_id`, `type`, `work_date`, `amount`, `hours`, `reason`, `status`, `decided_by`, `decision_note`, `decided_at`, `created_at`, `new_name`) VALUES
(1, 3, 'ot', '2026-12-13', NULL, 5.00, '1', 'approved', 2, '', '2026-12-13 12:24:16', '2026-12-13 12:23:14', '');

-- --------------------------------------------------------

--
-- Table structure for table `salary_history`
--

CREATE TABLE `salary_history` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `daily_rate` decimal(10,2) NOT NULL,
  `ot_rate` decimal(10,2) NOT NULL,
  `effective` date NOT NULL,
  `by_id` int(10) UNSIGNED NOT NULL,
  `reason` varchar(200) NOT NULL DEFAULT '',
  `created_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `salary_history`
--

INSERT INTO `salary_history` (`id`, `user_id`, `daily_rate`, `ot_rate`, `effective`, `by_id`, `reason`, `created_at`) VALUES
(1, 3, 350.00, 38.80, '2026-12-13', 2, '', '2026-12-13 11:58:37'),
(2, 3, 400.00, 0.00, '2026-12-13', 2, '', '2026-12-13 12:01:28');

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

CREATE TABLE `settings` (
  `k` varchar(50) NOT NULL,
  `v` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `settings`
--

INSERT INTO `settings` (`k`, `v`) VALUES
('accent', '#c40f1b'),
('day_bg', '#d9dadd'),
('f_equipment', '1'),
('f_foreman_attendance', '1'),
('f_inquiries', '1'),
('f_messaging', '1'),
('f_news', '1'),
('f_ot_requests', '1'),
('f_payslips', '1'),
('f_pdf', '1'),
('f_photos', '1'),
('f_projects', '1'),
('f_recheck_requests', '1'),
('f_registration', '1'),
('f_salary_requests', '1'),
('locked', '0'),
('night_bg', '#0b0b0c'),
('schema', '2');

-- --------------------------------------------------------

--
-- Table structure for table `teams`
--

CREATE TABLE `teams` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(80) NOT NULL,
  `site` varchar(100) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `team_members`
--

CREATE TABLE `team_members` (
  `team_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `throttle`
--

CREATE TABLE `throttle` (
  `k` varchar(100) NOT NULL,
  `at` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `throttle`
--

INSERT INTO `throttle` (`k`, `at`) VALUES
('inquiry:::1', 1797134693),
('login-all:::1', 1797133632),
('login-all:::1', 1797133710),
('login-all:::1', 1797133721),
('login-all:::1', 1797134800),
('login-all:::1', 1797135034),
('login-all:::1', 1797135070),
('login-all:::1', 1797135085),
('login-all:::1', 1797135716),
('login-all:::1', 1797135765),
('login-all:::1', 1797135829),
('login-all:::1', 1797135973),
('login-all:::1', 1797136245),
('login-all:::1', 1797136275),
('login-all:::1', 1797136338),
('login-all:::1', 1797136349),
('login-liya:::1', 1797135034),
('register:::1', 1797133699);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(10) UNSIGNED NOT NULL,
  `username` varchar(30) NOT NULL,
  `pass` varchar(255) NOT NULL,
  `role` varchar(10) NOT NULL,
  `status` varchar(10) NOT NULL,
  `name` varchar(100) NOT NULL,
  `position` varchar(80) NOT NULL DEFAULT '',
  `phone` varchar(40) NOT NULL DEFAULT '',
  `address` varchar(200) NOT NULL DEFAULT '',
  `date_hired` date DEFAULT NULL,
  `sss` varchar(255) NOT NULL DEFAULT '',
  `pagibig` varchar(255) NOT NULL DEFAULT '',
  `tin` varchar(255) NOT NULL DEFAULT '',
  `philhealth` varchar(255) NOT NULL DEFAULT '',
  `photo` varchar(80) NOT NULL DEFAULT '',
  `grade_id` int(10) UNSIGNED DEFAULT NULL,
  `ded_sss` decimal(10,2) NOT NULL DEFAULT 0.00,
  `ded_philhealth` decimal(10,2) NOT NULL DEFAULT 0.00,
  `ded_pagibig` decimal(10,2) NOT NULL DEFAULT 0.00,
  `ded_tax` decimal(10,2) NOT NULL DEFAULT 0.00,
  `ded_other` decimal(10,2) NOT NULL DEFAULT 0.00,
  `created_at` datetime NOT NULL,
  `plus_day` decimal(10,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `pass`, `role`, `status`, `name`, `position`, `phone`, `address`, `date_hired`, `sss`, `pagibig`, `tin`, `philhealth`, `photo`, `grade_id`, `ded_sss`, `ded_philhealth`, `ded_pagibig`, `ded_tax`, `ded_other`, `created_at`, `plus_day`) VALUES
(1, 'steven', '$2y$10$18mS82B5Y7C0DrdgKzSNUuox/r2DQYNsxpJqQr8llKumszw23OEVm', 'developer', 'active', 'Developer', '', '', '', NULL, '', '', '', '', '', NULL, 0.00, 0.00, 0.00, 0.00, 0.00, '2026-12-13 11:46:56', 0.00),
(2, 'joice', '$2y$10$O19TEGCnK2VKOXxufHQWReGiJ8TqR1.IlgFLTE5NiWNp57O2rn6wG', 'boss', 'active', 'Nelliya joice Tigloa', '', '', '', NULL, '', '', '', '', '29db15b26161d18e3cee2a8a439e9399.jpg', NULL, 0.00, 0.00, 0.00, 0.00, 0.00, '2026-12-13 11:46:56', 0.00),
(3, 'elon', '$2y$10$ZdS/mtZuP7vQ9IgN9WtnKuCdPy31GE4SkYgGSnOVPS2rI1Ld4yNc6', 'crew', 'active', 'elon Mask', 'Labor', '09123456789', '', NULL, '', '', '', '', '4375d74c0783b3ae8c40b32ac8855518.jpg', NULL, 0.00, 0.00, 0.00, 0.00, 0.00, '2026-12-13 11:48:19', 0.00);

-- --------------------------------------------------------

--
-- Table structure for table `week_extras`
--

CREATE TABLE `week_extras` (
  `user_id` int(10) UNSIGNED NOT NULL,
  `week_start` date NOT NULL,
  `plus_pay` decimal(10,2) DEFAULT NULL,
  `deduction` decimal(10,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `attendance`
--
ALTER TABLE `attendance`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `one_day` (`user_id`,`work_date`);

--
-- Indexes for table `att_changes`
--
ALTER TABLE `att_changes`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `equipment`
--
ALTER TABLE `equipment`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `grades`
--
ALTER TABLE `grades`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `inquiries`
--
ALTER TABLE `inquiries`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `logs`
--
ALTER TABLE `logs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `news`
--
ALTER TABLE `news`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `payslips`
--
ALTER TABLE `payslips`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `one_week` (`user_id`,`week_start`);

--
-- Indexes for table `projects`
--
ALTER TABLE `projects`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `requests`
--
ALTER TABLE `requests`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `salary_history`
--
ALTER TABLE `salary_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`,`effective`);

--
-- Indexes for table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`k`);

--
-- Indexes for table `teams`
--
ALTER TABLE `teams`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `team_members`
--
ALTER TABLE `team_members`
  ADD PRIMARY KEY (`team_id`,`user_id`);

--
-- Indexes for table `throttle`
--
ALTER TABLE `throttle`
  ADD KEY `k` (`k`,`at`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `week_extras`
--
ALTER TABLE `week_extras`
  ADD PRIMARY KEY (`user_id`,`week_start`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `attendance`
--
ALTER TABLE `attendance`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `att_changes`
--
ALTER TABLE `att_changes`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `equipment`
--
ALTER TABLE `equipment`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `grades`
--
ALTER TABLE `grades`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `inquiries`
--
ALTER TABLE `inquiries`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `logs`
--
ALTER TABLE `logs`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=43;

--
-- AUTO_INCREMENT for table `messages`
--
ALTER TABLE `messages`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `news`
--
ALTER TABLE `news`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `payslips`
--
ALTER TABLE `payslips`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `projects`
--
ALTER TABLE `projects`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `requests`
--
ALTER TABLE `requests`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `salary_history`
--
ALTER TABLE `salary_history`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `teams`
--
ALTER TABLE `teams`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
