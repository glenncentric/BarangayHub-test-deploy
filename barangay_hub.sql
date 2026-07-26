-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3306
-- Generation Time: Jul 11, 2026 at 12:51 PM
-- Server version: 8.0.43
-- PHP Version: 8.3.14

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `barangay_hub`
--

-- --------------------------------------------------------

--
-- Table structure for table `announcements`
--

CREATE TABLE `announcements` (
  `id` int NOT NULL,
  `title` varchar(200) COLLATE utf8mb4_general_ci NOT NULL,
  `category` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `description` text COLLATE utf8mb4_general_ci NOT NULL,
  `date` date NOT NULL,
  `is_active` tinyint(1) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `image_url` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `announcements`
--

INSERT INTO `announcements` (`id`, `title`, `category`, `description`, `date`, `is_active`, `created_at`, `image_url`) VALUES
(1, 'Ayuda Distribution 2025', 'Financial Assistance', 'The barangay will distribute financial assistance to qualified residents. Please bring your valid ID and barangay clearance. Distribution will be at the barangay hall from 8AM to 5PM.', '2025-01-15', 1, '2026-07-07 14:49:19', NULL),
(2, 'Bayanihan Clean-Up Drive', 'Bayanihan Program', 'Join us for our monthly clean-up drive. Meeting at the barangay hall at 6:00 AM. Please bring your own gloves and trash bags. Let\'s keep our community clean!', '2025-01-20', 1, '2026-07-07 14:49:19', NULL),
(3, 'Barangay Fiesta 2025', 'Upcoming Events', 'Celebrate our annual barangay fiesta with food, games, and entertainment. Everyone is invited! The event will be held at the barangay plaza.', '2025-02-10', 1, '2026-07-07 14:49:19', NULL),
(5, 'Bayanihan Clean-Up Drive', 'Bayanihan Program', 'Join us for our monthly clean-up drive. Meeting at the barangay hall at 6:00 AM. Please bring your own gloves and trash bags.', '2025-01-20', 1, '2026-07-07 15:11:43', NULL),
(6, 'Barangay Fiesta 2025', 'Upcoming Events', 'Celebrate our annual barangay fiesta with food, games, and entertainment. Everyone is invited!', '2025-02-10', 1, '2026-07-07 15:11:43', NULL),
(11, 'sadas', 'Bayanihan Program', 'asdasdasd', '2026-07-21', 1, '2026-07-11 12:40:45', '');

-- --------------------------------------------------------

--
-- Table structure for table `reports`
--

CREATE TABLE `reports` (
  `id` int NOT NULL,
  `user_id` int NOT NULL,
  `category` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `description` text COLLATE utf8mb4_general_ci NOT NULL,
  `file_url` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `file_type` varchar(50) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `status` enum('Pending','In Progress','Resolved','Ignored') COLLATE utf8mb4_general_ci DEFAULT 'Pending',
  `admin_notes` text COLLATE utf8mb4_general_ci,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `reports`
--

INSERT INTO `reports` (`id`, `user_id`, `category`, `description`, `file_url`, `file_type`, `status`, `admin_notes`, `created_at`) VALUES
(1, 2, 'Infrastructure', 'The road in front of our house needs repair. There are large potholes that are dangerous for motorists.', NULL, NULL, 'Pending', NULL, '2026-07-07 14:49:19'),
(2, 2, 'Waste Management', 'The garbage collection in our area has been irregular. We need more frequent collection.', NULL, NULL, 'Resolved', 'Already addressed. Collection schedule has been updated to 3x per week.', '2026-07-02 14:49:19'),
(3, 2, 'Infrastructure', 'The road in front of our house needs repair. There are large potholes that are dangerous for motorists.', NULL, NULL, 'Pending', NULL, '2026-07-07 15:11:43'),
(4, 2, 'Waste Management', 'The garbage collection in our area has been irregular. We need more frequent collection.', NULL, NULL, 'Resolved', 'Already addressed. Collection schedule has been updated.', '2026-07-02 15:11:43'),
(5, 6, 'Nabor Disagreement', 'gwapo kaayo siya', '6a4d2042c6a46.jpg', 'image/jpeg', 'Pending', NULL, '2026-07-07 15:50:26'),
(6, 6, 'Nabor Disagreement', 'gwapo kaayo siya', '6a4d21184046d.jpg', 'image/jpeg', 'Pending', NULL, '2026-07-07 15:54:00'),
(7, 6, 'Infrastructure', 'eyy', '', '', 'Resolved', '', '2026-07-07 15:55:00'),
(8, 6, 'Infrastructure', 'eyy', '', '', 'In Progress', '', '2026-07-07 15:58:08');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `middle_name` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `last_name` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `address` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `contact` varchar(20) COLLATE utf8mb4_general_ci NOT NULL,
  `email` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `password_hash` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `role` enum('Resident','Barangay Admin') COLLATE utf8mb4_general_ci DEFAULT 'Resident',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `date_of_birth` date DEFAULT NULL,
  `place_of_birth` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `gender` enum('Male','Female','Other') COLLATE utf8mb4_general_ci DEFAULT NULL,
  `civil_status` enum('Single','Married','Widowed','Divorced','Separated') COLLATE utf8mb4_general_ci DEFAULT NULL,
  `nationality` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `occupation` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `house_no` varchar(50) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `street` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `subdivision` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `purok` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `barangay` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `city` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `province` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `profile_picture` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `middle_name`, `last_name`, `address`, `contact`, `email`, `password_hash`, `role`, `created_at`, `date_of_birth`, `place_of_birth`, `gender`, `civil_status`, `nationality`, `occupation`, `house_no`, `street`, `subdivision`, `purok`, `barangay`, `city`, `province`, `profile_picture`) VALUES
(1, 'glenn', NULL, NULL, 'Barangay Hall', '09123456789', 'glennmarkpena@gmail.com ', '1234', 'Barangay Admin', '2026-07-07 14:49:19', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(2, 'Juan Dela Cruz', NULL, NULL, '123 Mabini St.', '09123456789', '123@gmail.com', '321', 'Resident', '2026-07-07 14:49:19', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(3, 'Barangay Admin', NULL, NULL, 'Barangay Hall', '09123456789', 'admin@barangay.gov', '$2y$10$CL2Fv3xn9PRAqPxOb/e0UeEREuWrK2N.2PAs9axt1MiQGou4YcUhy', 'Barangay Admin', '2026-07-07 15:11:43', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(6, 'RR jr', NULL, NULL, 'Upper Pulacan Labangan ZDS', '09300390390', 'gege@gmail.com', '$2y$10$oSqk2zmtHg5dUON0SiF2l.eBv6IIA01MbXVKpmYozmMcYKhtCqUnW', 'Resident', '2026-07-07 15:32:08', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `announcements`
--
ALTER TABLE `announcements`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `reports`
--
ALTER TABLE `reports`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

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
-- AUTO_INCREMENT for table `announcements`
--
ALTER TABLE `announcements`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `reports`
--
ALTER TABLE `reports`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `reports`
--
ALTER TABLE `reports`
  ADD CONSTRAINT `reports_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
