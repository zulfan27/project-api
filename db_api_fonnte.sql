-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Aug 27, 2026 at 05:55 AM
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
-- Database: `db_api_fonnte`
--

-- --------------------------------------------------------

--
-- Table structure for table `log_whatsapp`
--

CREATE TABLE `log_whatsapp` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `no_tujuan` varchar(20) NOT NULL,
  `pesan` text NOT NULL,
  `status` varchar(20) NOT NULL,
  `response` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `log_whatsapp`
--

INSERT INTO `log_whatsapp` (`id`, `user_id`, `no_tujuan`, `pesan`, `status`, `response`, `created_at`) VALUES
(1, 2, '6285731637000', '🎉 REGISTRASI BERHASIL\r\n\r\nHalo, marvel rizky aditya! 👋\r\n\r\nSelamat, akun Anda telah berhasil dibuat.\r\n\r\n📧 Email:\r\nmarvel123@gmail.com\r\n\r\n📱 WhatsApp:\r\n6285731637000\r\n\r\nTerima kasih telah melakukan registrasi.', 'success', '{\"detail\":\"success! message in queue\",\"id\":[175420040],\"process\":\"pending\",\"quota\":{\"083174943920\":{\"details\":\"deduced from total quota\",\"quota\":1000,\"remaining\":999,\"used\":1}},\"requestid\":673475355,\"status\":true,\"target\":[\"6285731637000\"]}', '2026-08-27 03:20:29'),
(2, 3, '6282244960740', '🎉 REGISTRASI BERHASIL\r\n\r\nHalo, Marvek Rizky Aditya! 👋\r\n\r\nSelamat, akun Anda telah berhasil dibuat.\r\n\r\n📧 Email:\r\nmarvelrizkyy11@gmail.com\r\n\r\n📱 WhatsApp:\r\n6282244960740\r\n\r\nTerima kasih telah melakukan registrasi.', 'success', '{\"detail\":\"success! message in queue\",\"id\":[175421595],\"process\":\"pending\",\"quota\":{\"083174943920\":{\"details\":\"deduced from total quota\",\"quota\":999,\"remaining\":998,\"used\":1}},\"requestid\":673488457,\"status\":true,\"target\":[\"6282244960740\"]}', '2026-08-27 03:26:58');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `no_hp` varchar(20) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `nama`, `email`, `no_hp`, `password`, `created_at`) VALUES
(1, 'marvel', 'marvelrizkyy1@gmail.com', '6283174943920', '$2y$10$219Mc8KrnVzwNp1aFM8wxeDH9HvO99LrPg8f/CzxlWqmA7KdOCEn6', '2026-08-27 02:56:32'),
(2, 'marvel rizky aditya', 'marvel123@gmail.com', '6285731637000', '$2y$10$Mr6Vmgtinp9Xn2KBwCjHGeuBu9o97tV5l1OkOcfXTPl/w115My3Dm', '2026-08-27 03:20:28'),
(3, 'Marvek Rizky Aditya', 'marvelrizkyy11@gmail.com', '6282244960740', '$2y$10$cXlyLfqS1hobcnRsr4MNnO5EkNxzpovWtn29A1W0SHqTNmfHmJnP2', '2026-08-27 03:26:58');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `log_whatsapp`
--
ALTER TABLE `log_whatsapp`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_log_user` (`user_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `no_hp` (`no_hp`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `log_whatsapp`
--
ALTER TABLE `log_whatsapp`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `log_whatsapp`
--
ALTER TABLE `log_whatsapp`
  ADD CONSTRAINT `fk_log_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
