-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 06, 2025 at 09:24 AM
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
-- Table structure for table `uploads`
--

CREATE TABLE `uploads` (
  `id` int(11) NOT NULL,
  `filename` varchar(255) NOT NULL,
  `username` varchar(100) NOT NULL,
  `upload_date` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `uploads`
--

INSERT INTO `uploads` (`id`, `filename`, `username`, `upload_date`) VALUES
(23, 'natsu@example.com_1762406349_17f15ab3_natsu.jpg', 'natsu@example.com', '2025-11-06 13:19:09'),
(24, 'ivan@example.com_1762406903_942babe1_engot.jpg', 'ivan@example.com', '2025-11-06 13:28:23'),
(25, 'ivan@example.com_1762406919_f357337f_ustan.jpg', 'ivan@example.com', '2025-11-06 13:28:39'),
(26, 'ivan@example.com_1762408669_9b29511b_dog.jpg', 'ivan@example.com', '2025-11-06 13:57:49'),
(27, 'ivan@example.com_1762408704_176beb66_dog.jpg', 'ivan@example.com', '2025-11-06 13:58:24');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` text NOT NULL,
  `office` text NOT NULL,
  `password` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `office`, `password`, `name`) VALUES
(1, 'ivan@example.com', 'IT Department', '$2y$10$xTmuFoy9ayJ..r./o96RrOfZTiH4H6XuE689hSPJ4qtW7Us0.141y', 'John Ivan'),
(2, 'Jayr@example.com', 'IT Department', '$2y$10$pZoAOZ0zo81Eqn/b3fjgouDzOu9XNMGks.XYuXmgeV8VlQt6tZdaK', 'John Jay-r'),
(3, 'jpj@example.com', 'Mayor\'s Office', '$2y$10$h.Pd/NvImiHm9n05Se/OQeQkjAhgi.dqp2h7OI07722h0xSN5amj.', 'John Paul John'),
(4, 'natsu@example.com', 'IT Department', '$2y$10$U7RdP/eawEYVTET3vigZ9u1gZQ6nnNPY3RzjFZnTblqHTIkFC23a.', 'John Nathaniel');

--
-- Indexes for dumped tables
--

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
-- AUTO_INCREMENT for table `uploads`
--
ALTER TABLE `uploads`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=28;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
