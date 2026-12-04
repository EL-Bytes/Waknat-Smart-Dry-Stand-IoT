-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Jan 06, 2026 at 08:35 AM
-- Server version: 8.0.19
-- PHP Version: 7.4.19

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `smart_dry_iot`
--

-- --------------------------------------------------------

--
-- Table structure for table `sensor_data`
--

CREATE TABLE `sensor_data` (
  `id` int NOT NULL,
  `temperature` float DEFAULT NULL,
  `humidity` float DEFAULT NULL,
  `rain_status` tinyint DEFAULT NULL,
  `stand_status` varchar(10) DEFAULT NULL,
  `esp32_status` varchar(10) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

--
-- Dumping data for table `sensor_data`
--

INSERT INTO `sensor_data` (`id`, `temperature`, `humidity`, `rain_status`, `stand_status`, `esp32_status`, `created_at`) VALUES
(956, 31.2, 62, 0, 'OPEN', 'ONLINE', '2026-01-05 18:49:04'),
(957, 31.2, 62, 0, 'OPEN', 'ONLINE', '2026-01-05 18:49:05'),
(958, 32.4, 60, 0, 'OPEN', 'ONLINE', '2026-01-05 18:49:07'),
(959, 32.4, 60, 0, 'OPEN', 'ONLINE', '2026-01-05 18:49:08'),
(960, 32.2, 60, 0, 'OPEN', 'ONLINE', '2026-01-05 18:49:09'),
(961, 32.2, 60, 0, 'OPEN', 'ONLINE', '2026-01-05 18:49:10'),
(962, 32.5, 60, 0, 'OPEN', 'ONLINE', '2026-01-05 18:49:11'),
(963, 32.5, 60, 0, 'OPEN', 'ONLINE', '2026-01-05 18:49:13'),
(964, 32.9, 60, 0, 'OPEN', 'ONLINE', '2026-01-05 18:49:14'),
(965, 32.9, 60, 0, 'OPEN', 'ONLINE', '2026-01-05 18:49:15'),
(966, 32.5, 60, 0, 'OPEN', 'ONLINE', '2026-01-05 18:49:16'),
(967, 32.5, 60, 0, 'OPEN', 'ONLINE', '2026-01-05 18:49:17'),
(968, 32.6, 61, 0, 'OPEN', 'ONLINE', '2026-01-05 18:49:18'),
(969, 32.6, 61, 0, 'OPEN', 'ONLINE', '2026-01-05 18:49:19'),
(970, 32, 64, 0, 'OPEN', 'ONLINE', '2026-01-05 18:49:21'),
(971, 32, 64, 0, 'OPEN', 'ONLINE', '2026-01-05 18:49:22'),
(972, 32.4, 61, 0, 'OPEN', 'ONLINE', '2026-01-05 18:49:23'),
(973, 32.4, 61, 0, 'OPEN', 'ONLINE', '2026-01-05 18:49:24'),
(974, 34.7, 48, 0, 'OPEN', 'ONLINE', '2026-01-05 18:49:25'),
(975, 34.7, 48, 0, 'OPEN', 'ONLINE', '2026-01-05 18:49:26'),
(976, 37.8, 38, 0, 'OPEN', 'ONLINE', '2026-01-05 18:49:28'),
(977, 37.8, 38, 0, 'OPEN', 'ONLINE', '2026-01-05 18:49:29'),
(978, 40.6, 30, 0, 'OPEN', 'ONLINE', '2026-01-05 18:49:30'),
(979, 40.6, 30, 0, 'OPEN', 'ONLINE', '2026-01-05 18:49:31'),
(980, 40.8, 25, 0, 'OPEN', 'ONLINE', '2026-01-05 18:49:32'),
(981, 40.8, 25, 0, 'OPEN', 'ONLINE', '2026-01-05 18:49:33'),
(982, 40.4, 20, 0, 'OPEN', 'ONLINE', '2026-01-05 18:49:34'),
(983, 40.4, 20, 0, 'OPEN', 'ONLINE', '2026-01-05 18:49:35'),
(984, 40.4, 15, 0, 'OPEN', 'ONLINE', '2026-01-05 18:49:37'),
(985, 40.4, 15, 0, 'OPEN', 'ONLINE', '2026-01-05 18:49:38'),
(986, 40.2, 11, 0, 'OPEN', 'ONLINE', '2026-01-05 18:49:39'),
(987, 40.2, 11, 0, 'OPEN', 'ONLINE', '2026-01-05 18:49:40'),
(988, 40.9, 9, 0, 'OPEN', 'ONLINE', '2026-01-05 18:49:41'),
(989, 40.9, 9, 0, 'OPEN', 'ONLINE', '2026-01-05 18:49:42'),
(990, 40.5, 7, 0, 'OPEN', 'ONLINE', '2026-01-05 18:49:43'),
(991, 40.5, 7, 0, 'OPEN', 'ONLINE', '2026-01-05 18:49:45'),
(992, 40.7, 7, 0, 'OPEN', 'ONLINE', '2026-01-05 18:49:46'),
(993, 40.7, 7, 0, 'OPEN', 'ONLINE', '2026-01-05 18:49:47'),
(994, 40.8, 6, 0, 'OPEN', 'ONLINE', '2026-01-05 18:49:48'),
(995, 40.8, 6, 0, 'OPEN', 'ONLINE', '2026-01-05 18:49:49'),
(996, 40.7, 6, 0, 'OPEN', 'ONLINE', '2026-01-05 18:49:50'),
(997, 40.7, 6, 0, 'OPEN', 'ONLINE', '2026-01-05 18:49:51'),
(998, 40.8, 5, 0, 'OPEN', 'ONLINE', '2026-01-05 18:49:53'),
(999, 40.8, 5, 0, 'OPEN', 'ONLINE', '2026-01-05 18:49:54'),
(1000, 40.4, 6, 0, 'OPEN', 'ONLINE', '2026-01-05 18:49:55'),
(1001, 40.4, 6, 0, 'OPEN', 'ONLINE', '2026-01-05 18:49:56'),
(1002, 40.4, 5, 0, 'OPEN', 'ONLINE', '2026-01-05 18:49:57'),
(1003, 40.4, 5, 0, 'OPEN', 'ONLINE', '2026-01-05 18:49:58'),
(1004, 40.9, 5, 0, 'OPEN', 'ONLINE', '2026-01-05 18:49:59'),
(1005, 40.9, 5, 0, 'OPEN', 'ONLINE', '2026-01-05 18:50:00'),
(1006, 40.6, 5, 0, 'OPEN', 'ONLINE', '2026-01-05 18:50:02'),
(1007, 40.6, 5, 0, 'OPEN', 'ONLINE', '2026-01-05 18:50:03'),
(1008, 40, 5, 0, 'OPEN', 'ONLINE', '2026-01-05 18:50:04'),
(1009, 40, 5, 0, 'OPEN', 'ONLINE', '2026-01-05 18:50:05'),
(1010, 40.9, 5, 0, 'OPEN', 'ONLINE', '2026-01-05 18:50:06'),
(1011, 40.1, 5, 0, 'OPEN', 'ONLINE', '2026-01-05 18:53:55'),
(1012, 40.1, 5, 0, 'OPEN', 'ONLINE', '2026-01-05 18:53:56'),
(1013, 32.2, 56, 0, 'OPEN', 'ONLINE', '2026-01-05 18:53:57'),
(1014, 32.2, 56, 0, 'OPEN', 'ONLINE', '2026-01-05 18:53:58'),
(1015, 32.5, 56, 1, 'CLOSED', 'ONLINE', '2026-01-05 18:54:01'),
(1016, 32.5, 56, 0, 'OPEN', 'ONLINE', '2026-01-05 18:54:03'),
(1017, 32.3, 56, 0, 'OPEN', 'ONLINE', '2026-01-05 18:54:05'),
(1018, 32.3, 56, 0, 'OPEN', 'ONLINE', '2026-01-05 18:54:06'),
(1019, 32.7, 56, 0, 'OPEN', 'ONLINE', '2026-01-05 18:54:07'),
(1020, 32.7, 56, 0, 'OPEN', 'ONLINE', '2026-01-05 18:54:08'),
(1021, 32.2, 57, 0, 'OPEN', 'ONLINE', '2026-01-05 18:54:09'),
(1022, 32.2, 57, 0, 'OPEN', 'ONLINE', '2026-01-05 18:54:10'),
(1023, 32.1, 57, 0, 'OPEN', 'ONLINE', '2026-01-05 18:54:11'),
(1024, 32.1, 57, 0, 'OPEN', 'ONLINE', '2026-01-05 18:54:13'),
(1025, 32.6, 57, 0, 'OPEN', 'ONLINE', '2026-01-05 18:54:14'),
(1026, 32.6, 57, 0, 'OPEN', 'ONLINE', '2026-01-05 18:54:15'),
(1027, 32.3, 91, 0, 'CLOSED', 'ONLINE', '2026-01-05 18:54:18'),
(1028, 33.6, 92, 0, 'CLOSED', 'ONLINE', '2026-01-05 18:54:19'),
(1029, 33.6, 92, 0, 'CLOSED', 'ONLINE', '2026-01-05 18:54:20'),
(1030, 33.9, 92, 0, 'CLOSED', 'ONLINE', '2026-01-05 18:54:21'),
(1031, 33.9, 92, 0, 'CLOSED', 'ONLINE', '2026-01-05 18:54:22'),
(1032, 33.3, 92, 0, 'CLOSED', 'ONLINE', '2026-01-05 18:54:23'),
(1033, 33.3, 92, 0, 'CLOSED', 'ONLINE', '2026-01-05 18:54:24'),
(1034, 33.9, 86, 0, 'CLOSED', 'ONLINE', '2026-01-05 18:54:26'),
(1035, 33.9, 86, 0, 'CLOSED', 'ONLINE', '2026-01-05 18:54:27'),
(1036, 33.5, 65, 0, 'OPEN', 'ONLINE', '2026-01-05 18:54:29'),
(1037, 35.7, 47, 0, 'OPEN', 'ONLINE', '2026-01-05 18:54:31'),
(1038, 35.7, 47, 0, 'OPEN', 'ONLINE', '2026-01-05 18:54:32'),
(1039, 36.2, 47, 0, 'OPEN', 'ONLINE', '2026-01-05 18:54:33'),
(1040, 36.2, 47, 0, 'OPEN', 'ONLINE', '2026-01-05 18:54:34'),
(1041, 36.8, 46, 0, 'OPEN', 'ONLINE', '2026-01-05 18:54:35'),
(1042, 36.8, 46, 0, 'OPEN', 'ONLINE', '2026-01-05 18:54:36'),
(1043, 36.3, 45, 0, 'OPEN', 'ONLINE', '2026-01-05 18:54:38'),
(1044, 36.3, 45, 0, 'OPEN', 'ONLINE', '2026-01-05 18:54:39'),
(1045, 36.8, 44, 0, 'OPEN', 'ONLINE', '2026-01-05 18:54:40'),
(1046, 36.8, 44, 0, 'OPEN', 'ONLINE', '2026-01-05 18:54:41'),
(1047, 36.3, 44, 0, 'OPEN', 'ONLINE', '2026-01-05 18:54:42'),
(1048, 36.3, 44, 0, 'OPEN', 'ONLINE', '2026-01-05 18:54:43'),
(1049, 36.6, 43, 0, 'OPEN', 'ONLINE', '2026-01-05 18:54:45'),
(1050, 36.6, 43, 1, 'CLOSED', 'ONLINE', '2026-01-05 18:54:46'),
(1051, 36, 43, 1, 'CLOSED', 'ONLINE', '2026-01-05 18:54:47'),
(1052, 36, 43, 1, 'CLOSED', 'ONLINE', '2026-01-05 18:54:48'),
(1053, 36.1, 43, 1, 'CLOSED', 'ONLINE', '2026-01-05 18:54:49'),
(1054, 36.1, 43, 0, 'OPEN', 'ONLINE', '2026-01-05 18:54:50'),
(1055, 36, 43, 0, 'OPEN', 'ONLINE', '2026-01-05 18:54:51'),
(1056, 36, 43, 0, 'OPEN', 'ONLINE', '2026-01-05 18:54:53'),
(1057, 36.1, 43, 0, 'OPEN', 'ONLINE', '2026-01-05 18:54:54'),
(1058, 36.1, 43, 0, 'OPEN', 'ONLINE', '2026-01-05 18:54:55'),
(1059, 36.2, 44, 0, 'OPEN', 'ONLINE', '2026-01-05 18:54:56'),
(1060, 36.2, 44, 0, 'OPEN', 'ONLINE', '2026-01-05 18:54:57'),
(1061, 36.6, 44, 0, 'OPEN', 'ONLINE', '2026-01-05 18:54:58'),
(1062, 36.6, 44, 0, 'OPEN', 'ONLINE', '2026-01-05 18:54:59'),
(1063, 36.9, 44, 0, 'OPEN', 'ONLINE', '2026-01-05 18:55:00');

-- --------------------------------------------------------

--
-- Table structure for table `system_settings`
--

CREATE TABLE `system_settings` (
  `id` int NOT NULL,
  `buzzer_enabled` tinyint(1) NOT NULL DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

--
-- Dumping data for table `system_settings`
--

INSERT INTO `system_settings` (`id`, `buzzer_enabled`) VALUES
(1, 1);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `sensor_data`
--
ALTER TABLE `sensor_data`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `system_settings`
--
ALTER TABLE `system_settings`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `sensor_data`
--
ALTER TABLE `sensor_data`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1064;

--
-- AUTO_INCREMENT for table `system_settings`
--
ALTER TABLE `system_settings`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
