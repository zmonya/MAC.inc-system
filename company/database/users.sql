-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 13, 2026 at 10:44 AM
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
-- Database: `company01`
--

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
(1, 'steven', '$2y$10$BkwbMZGoC5LcjZ9PQdMliuNthE2kglYiP5myB.kJ8XN44wx0Pnqba', 'developer', 'active', 'Caleb Steven A Lagnilla', '', '', '', NULL, '', '', '', '', '0137e2da66448ab3ec04a996341e804f.jpg', NULL, 0.00, 0.00, 0.00, 0.00, 0.00, '2026-12-13 17:01:56', 0.00),
(2, 'matcha', '$2y$10$P9DndLOgsBeaHYfIKhgs6egBYB7s8gVrZm8NcbSqqHzDDMOn6twgS', 'boss', 'active', 'Nelliya joice Tiglao', '', '', '', NULL, '', '', '', '', 'b8aad45c653363601e912bc7380e2b3d.jpg', NULL, 0.00, 0.00, 0.00, 0.00, 0.00, '2026-12-13 17:01:56', 0.00),
(3, 'jayson', '$2y$10$cnLSbdKXa5zeUKVhFiickOnKdpxxt55nciMzUBUg3m6UMz48mSux2', 'foreman', 'active', 'JAYSON', '4man', '', '', NULL, '', '', '', '', '', NULL, 0.00, 0.00, 0.00, 0.00, 0.00, '2026-12-13 17:21:07', 0.00),
(4, 'noy', '$2y$10$dT.3IeRAIjwBIBiN/jvO6OFfmsVjrW09IUhSXyeuL.nOAk6sFAjyK', 'crew', 'active', 'NOY', 'Labor', '', '', NULL, '', '', '', '', '', NULL, 0.00, 0.00, 0.00, 0.00, 0.00, '2026-12-13 17:22:34', 0.00),
(5, 'edmar', '$2y$10$gAoHz.eByB1suCYMy1TY.erd2BgKm.2xc2aEIpMeCrMolDii5amQS', 'crew', 'active', 'EDMAR', 'finishing', '', '', NULL, '', '', '', '', '', NULL, 0.00, 0.00, 0.00, 0.00, 0.00, '2026-12-13 17:23:24', 0.00);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
