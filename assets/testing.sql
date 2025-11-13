-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 13, 2025 at 07:18 AM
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
-- Database: `testing`
--

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `message` text DEFAULT NULL,
  `type` varchar(50) DEFAULT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `test`
--

CREATE TABLE `test` (
  `id` int(11) NOT NULL,
  `username` text NOT NULL,
  `office` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `uploads`
--

CREATE TABLE `uploads` (
  `id` int(11) NOT NULL,
  `filename` varchar(255) NOT NULL,
  `system_filename` varchar(255) NOT NULL,
  `username` varchar(255) NOT NULL,
  `office` varchar(255) NOT NULL,
  `upload_date` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `uploads`
--

INSERT INTO `uploads` (`id`, `filename`, `system_filename`, `username`, `office`, `upload_date`) VALUES
(48, 'AR.pdf', 'Sample_1/ustan@example.com_1762935112_0b918374_AR.pdf', 'ustan@example.com', '', '2025-11-12 16:11:52'),
(49, 'SAN-JOSE-LOGO.png', 'Sample_1/ustan@example.com_1762935131_dfc96869_SAN-JOSE-LOGO.png', 'ustan@example.com', '', '2025-11-12 16:12:11'),
(50, 'Marrickville_SBBIS_Inspection_Access_Letter.png', 'Sample_1/ustan@example.com_1762935172_a668705f_Marrickville_SBBIS_Inspection_Access_Letter.png', 'ustan@example.com', '', '2025-11-12 16:12:52'),
(51, 'DTR.pdf', 'ustan@example.com_1763013527_185a2441_DTR.pdf', 'ustan@example.com', '', '2025-11-13 13:58:32'),
(52, 'Minutes_of_the_Meeting.docx', 'Sample/ustan@example.com_1763013613_69576f37_Minutes_of_the_Meeting.docx', 'ustan@example.com', '', '2025-11-13 14:00:13'),
(53, 'AR_1.pdf', 'Sample/ustan@example.com_1763013987_154842f1_AR_1.pdf', 'ustan@example.com', '', '2025-11-13 14:06:27');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(255) NOT NULL,
  `username` text NOT NULL,
  `office` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `name` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `office`, `password`, `name`) VALUES
(1, 'ustan@example.com', 'Mayor\'s Office', '$2y$10$TGDoV7WR65htqpuVsXefoOysA4knJ1U4oc7Xxla48MxfoTdjG4EVK', 'John Natsu'),
(2, 'pau@example.com', 'IT Department', '$2y$10$IiF.aylV60rQuh94sWtlWO6BSlgpUQUl.E9FSU6UMgoCyGkw5lqKy', 'John Paul John'),
(5, 'r@dzkie', 'IT Department', '$2y$10$8l6EpyEEPb7njfDtbTZ9QeLBsGylhus8SwZnQSVfuJhi7fop1N4oa', 'John Rod'),
(6, 'iv@n', 'IT Department', '$2y$10$9wF7hkzwmMPkmpQKZ2QtperXLnHrSrJrLi5EC2.855JUB6ZaiTk16', 'John Ivan'),
(8, 'j@yr', 'IT Department', '$2y$10$5zTK2mn3Ae9.shNQ5ELNlu2J35/RXTv.wMNs6YBkqFq6D47/d5gYm', 'John Jayr');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `test`
--
ALTER TABLE `test`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `uploads`
--
ALTER TABLE `uploads`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `uploads`
--
ALTER TABLE `uploads`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=54;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(255) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
