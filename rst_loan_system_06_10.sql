-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Sep 26, 2025 at 07:18 AM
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
-- Database: `rst_loan_system`
--

-- --------------------------------------------------------

--
-- Table structure for table `audit_logs`
--

CREATE TABLE `audit_logs` (
  `log_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(255) DEFAULT NULL,
  `log_time` timestamp NOT NULL DEFAULT current_timestamp(),
  `ip_address` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `audit_logs`
--

INSERT INTO `audit_logs` (`log_id`, `user_id`, `action`, `log_time`, `ip_address`) VALUES
(1, 4, 'Accessed admin dashboard', '2025-09-26 04:30:16', '::1'),
(2, 4, 'Accessed loan monitoring', '2025-09-26 04:30:25', '::1'),
(3, 4, 'Accessed payment tracking', '2025-09-26 04:30:28', '::1'),
(4, 4, 'Accessed SMS reminders', '2025-09-26 04:30:29', '::1'),
(5, 4, 'Accessed credit risk analysis', '2025-09-26 04:30:39', '::1'),
(6, 4, 'Accessed staff management', '2025-09-26 04:30:40', '::1'),
(7, 4, 'Accessed audit logs', '2025-09-26 04:30:42', '::1'),
(8, 4, 'Accessed employee management', '2025-09-26 04:30:43', '::1'),
(9, 4, 'Accessed admin dashboard', '2025-09-26 04:30:56', '::1'),
(10, 4, 'Accessed loan monitoring', '2025-09-26 04:31:11', '::1'),
(11, NULL, 'Accessed employee dashboard', '2025-09-26 04:31:43', '::1'),
(12, NULL, 'Checked loan status', '2025-09-26 04:31:51', '::1'),
(13, NULL, 'Checked payment history', '2025-09-26 04:31:52', '::1'),
(14, NULL, 'Accessed employee dashboard', '2025-09-26 04:31:53', '::1'),
(15, NULL, 'Accessed employee dashboard', '2025-09-26 04:31:56', '::1'),
(16, NULL, 'Checked loan status', '2025-09-26 04:31:57', '::1'),
(17, NULL, 'Accessed employee dashboard', '2025-09-26 04:31:58', '::1'),
(18, NULL, 'Checked loan status', '2025-09-26 04:31:59', '::1'),
(19, NULL, 'Accessed employee dashboard', '2025-09-26 04:32:00', '::1'),
(20, NULL, 'Checked loan status', '2025-09-26 04:32:02', '::1'),
(21, NULL, 'Checked payment history', '2025-09-26 04:32:04', '::1'),
(22, NULL, 'Accessed employee dashboard', '2025-09-26 04:32:06', '::1'),
(23, NULL, 'Accessed employee dashboard', '2025-09-26 04:32:21', '::1'),
(24, NULL, 'Accessed staff dashboard', '2025-09-26 04:32:30', '::1'),
(25, NULL, 'Accessed client management', '2025-09-26 04:32:37', '::1'),
(26, NULL, 'Accessed staff dashboard', '2025-09-26 04:32:38', '::1'),
(27, NULL, 'Accessed staff dashboard', '2025-09-26 04:32:40', '::1'),
(28, NULL, 'Accessed client management', '2025-09-26 04:32:42', '::1'),
(29, NULL, 'Accessed staff dashboard', '2025-09-26 04:32:43', '::1'),
(30, NULL, 'Accessed staff dashboard', '2025-09-26 04:32:46', '::1'),
(31, NULL, 'Searched for client: maira', '2025-09-26 04:33:01', '::1'),
(32, NULL, 'Searched for client: ma', '2025-09-26 04:33:03', '::1'),
(33, NULL, 'Encoded loan for user ID: 5', '2025-09-26 04:33:23', '::1'),
(34, NULL, 'Accessed staff dashboard', '2025-09-26 04:33:30', '::1'),
(35, NULL, 'Accessed staff dashboard', '2025-09-26 04:33:36', '::1'),
(36, NULL, 'Accessed client management', '2025-09-26 04:33:36', '::1'),
(37, NULL, 'Accessed staff dashboard', '2025-09-26 04:33:42', '::1'),
(38, NULL, 'Searched for client: maria', '2025-09-26 04:33:52', '::1'),
(39, NULL, 'Accessed staff dashboard', '2025-09-26 04:33:55', '::1'),
(40, 4, 'Accessed admin dashboard', '2025-09-26 04:34:05', '::1'),
(41, 4, 'Accessed loan monitoring', '2025-09-26 04:34:54', '::1'),
(42, 4, 'Accessed payment tracking', '2025-09-26 04:34:56', '::1'),
(43, 4, 'Accessed SMS reminders', '2025-09-26 04:34:57', '::1'),
(44, 4, 'Accessed loan monitoring', '2025-09-26 04:35:02', '::1'),
(45, 4, 'Accessed payment tracking', '2025-09-26 04:35:08', '::1'),
(46, 4, 'Accessed admin dashboard', '2025-09-26 04:36:03', '192.168.254.102'),
(47, 4, 'Accessed loan monitoring', '2025-09-26 04:36:16', '192.168.254.102'),
(48, 4, 'Viewed loan details: LA-1', '2025-09-26 04:36:21', '192.168.254.102'),
(49, 4, 'Accessed loan monitoring', '2025-09-26 04:36:33', '192.168.254.102'),
(50, 4, 'Accessed admin dashboard', '2025-09-26 04:36:33', '192.168.254.102'),
(51, 4, 'Accessed admin dashboard', '2025-09-26 04:36:48', '::1'),
(52, 4, 'Viewed loan details: LA-1', '2025-09-26 04:41:35', '::1'),
(53, 4, 'Accessed credit risk analysis', '2025-09-26 04:41:41', '::1'),
(54, 4, 'Accessed credit risk analysis', '2025-09-26 04:41:43', '::1'),
(55, 4, 'Accessed admin dashboard', '2025-09-26 04:41:59', '::1'),
(56, 4, 'Accessed loan monitoring', '2025-09-26 04:42:00', '::1'),
(57, 4, 'Accessed SMS reminders', '2025-09-26 04:42:01', '::1'),
(58, 4, 'Accessed staff management', '2025-09-26 04:42:02', '::1'),
(59, 4, 'Accessed credit risk analysis', '2025-09-26 04:42:02', '::1'),
(60, 4, 'Accessed admin dashboard', '2025-09-26 04:42:03', '::1'),
(61, 4, 'Accessed admin dashboard', '2025-09-26 04:42:05', '::1'),
(62, 4, 'Accessed admin dashboard', '2025-09-26 04:42:06', '::1'),
(63, 4, 'Accessed admin dashboard', '2025-09-26 04:42:06', '::1'),
(64, 4, 'Accessed admin dashboard', '2025-09-26 04:42:06', '::1'),
(65, 4, 'Accessed admin dashboard', '2025-09-26 04:42:06', '::1'),
(66, 4, 'Accessed admin dashboard', '2025-09-26 04:42:07', '::1'),
(67, 4, 'Accessed admin dashboard', '2025-09-26 04:42:07', '::1'),
(68, 4, 'Accessed admin dashboard', '2025-09-26 04:42:07', '::1'),
(69, 4, 'Accessed admin dashboard', '2025-09-26 04:42:07', '::1'),
(70, 4, 'Accessed admin dashboard', '2025-09-26 04:42:07', '::1'),
(71, 4, 'Accessed loan monitoring', '2025-09-26 04:42:09', '::1'),
(72, 4, 'Accessed admin dashboard', '2025-09-26 04:42:10', '::1'),
(73, 4, 'Accessed payment tracking', '2025-09-26 04:42:11', '::1'),
(74, 4, 'Accessed loan monitoring', '2025-09-26 04:42:12', '::1'),
(75, 4, 'Accessed admin dashboard', '2025-09-26 04:42:12', '::1'),
(76, 4, 'Accessed admin dashboard', '2025-09-26 05:02:48', '::1'),
(77, 4, 'Accessed loan monitoring', '2025-09-26 05:02:52', '::1'),
(78, 4, 'Accessed payment tracking', '2025-09-26 05:02:53', '::1'),
(79, 4, 'Accessed admin dashboard', '2025-09-26 05:02:54', '::1'),
(80, 4, 'Accessed loan monitoring', '2025-09-26 05:02:54', '::1'),
(81, 4, 'Accessed loan monitoring', '2025-09-26 05:02:55', '::1'),
(82, 4, 'Accessed SMS reminders', '2025-09-26 05:02:55', '::1'),
(83, 4, 'Accessed admin dashboard', '2025-09-26 05:02:56', '::1'),
(84, 4, 'Accessed admin dashboard', '2025-09-26 05:02:57', '::1'),
(85, 4, 'Accessed admin dashboard', '2025-09-26 05:03:25', '::1'),
(86, 4, 'Accessed admin dashboard', '2025-09-26 05:03:34', '::1'),
(87, 1, 'Accessed admin dashboard', '2025-09-26 05:15:11', '::1'),
(88, 2, 'Accessed employee dashboard', '2025-09-26 05:15:21', '::1'),
(89, 2, 'Applied for loan: LA-2', '2025-09-26 05:15:38', '::1'),
(90, 1, 'Accessed admin dashboard', '2025-09-26 05:15:45', '::1'),
(91, 1, 'Accessed loan monitoring', '2025-09-26 05:15:49', '::1'),
(92, 1, 'Accessed payment tracking', '2025-09-26 05:15:58', '::1'),
(93, 1, 'Accessed loan monitoring', '2025-09-26 05:16:00', '::1'),
(94, 3, 'Accessed staff dashboard', '2025-09-26 05:16:10', '::1'),
(95, 3, 'Searched for client: LA-2', '2025-09-26 05:16:23', '::1'),
(96, 3, 'Searched for client: MARIA', '2025-09-26 05:16:27', '::1'),
(97, 3, 'Accessed client management', '2025-09-26 05:16:56', '::1'),
(98, 3, 'Accessed staff dashboard', '2025-09-26 05:16:57', '::1');

-- --------------------------------------------------------

--
-- Table structure for table `credit_assessments`
--

CREATE TABLE `credit_assessments` (
  `id` int(11) NOT NULL,
  `loan_id` int(11) NOT NULL,
  `risk_score` decimal(5,2) NOT NULL,
  `risk_level` enum('low','medium','high') DEFAULT 'medium',
  `factors` text NOT NULL,
  `assessment_date` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `employee_loans`
--

CREATE TABLE `employee_loans` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `id_no` varchar(50) NOT NULL,
  `department` varchar(100) NOT NULL,
  `date_of_hire` date NOT NULL,
  `account_no` varchar(50) NOT NULL,
  `sss_no` varchar(50) DEFAULT NULL,
  `pagibig_no` varchar(50) DEFAULT NULL,
  `loan_approved_date` date NOT NULL,
  `loan_amortization_start` date NOT NULL,
  `payment_terms` int(11) NOT NULL,
  `interest_rate` decimal(5,2) DEFAULT 5.00,
  `monthly_amortization` decimal(10,2) NOT NULL,
  `monthly_interest` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `loans`
--

CREATE TABLE `loans` (
  `loan_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `loan_amount` decimal(10,2) NOT NULL,
  `interest_rate` decimal(5,2) DEFAULT 5.00,
  `loan_term` int(11) NOT NULL,
  `status` enum('pending','approved','rejected','paid') DEFAULT 'pending',
  `date_requested` timestamp NOT NULL DEFAULT current_timestamp(),
  `date_approved` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `loans`
--

INSERT INTO `loans` (`loan_id`, `user_id`, `loan_amount`, `interest_rate`, `loan_term`, `status`, `date_requested`, `date_approved`) VALUES
(2, 2, 1000.00, 5.00, 6, 'pending', '2025-09-26 05:15:38', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `payment_id` int(11) NOT NULL,
  `loan_id` int(11) NOT NULL,
  `amount_paid` decimal(10,2) NOT NULL,
  `payment_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `payment_method` enum('cash','gcash','bank') DEFAULT 'cash'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payment_schedules`
--

CREATE TABLE `payment_schedules` (
  `id` int(11) NOT NULL,
  `loan_id` int(11) NOT NULL,
  `due_date` date NOT NULL,
  `amount_due` decimal(10,2) NOT NULL,
  `status` enum('pending','paid','overdue') DEFAULT 'pending',
  `paid_date` date DEFAULT NULL,
  `penalty_amount` decimal(10,2) DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `sms_reminders`
--

CREATE TABLE `sms_reminders` (
  `id` int(11) NOT NULL,
  `loan_id` int(11) NOT NULL,
  `recipient` varchar(20) NOT NULL,
  `message` text NOT NULL,
  `status` enum('pending','sent','failed') DEFAULT 'pending',
  `scheduled_date` datetime NOT NULL,
  `sent_date` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `role` enum('admin','employee','staff') DEFAULT 'employee',
  `status` enum('active','inactive') DEFAULT 'active',
  `location` varchar(150) DEFAULT NULL,
  `date_registered` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `full_name`, `email`, `role`, `status`, `location`, `date_registered`) VALUES
(1, 'admin01', '$2y$10$brqyHoYBp.1YgJ6gFxkF7OZkEqxu.Liadnm.WOKeOmsI/Gd.8e5QW', 'Juan Dela Cruz', 'admin@rst.com', 'admin', 'active', 'Quezon City', '2025-08-19 18:10:40'),
(2, 'emp01', '$2y$10$brqyHoYBp.1YgJ6gFxkF7OZkEqxu.Liadnm.WOKeOmsI/Gd.8e5QW', 'Maria Santos', 'maria@rst.com', 'employee', 'active', 'Davao City', '2025-08-19 18:10:40'),
(3, 'staff01', '$2y$10$brqyHoYBp.1YgJ6gFxkF7OZkEqxu.Liadnm.WOKeOmsI/Gd.8e5QW', 'Ana Dizon', 'ana@rst.com', 'staff', 'active', 'Cebu City', '2025-08-19 18:10:40'),
(4, 'Barrios', '$2y$10$YIlSLn4MEB.kIdofWmhOx.YXwRGnRKjt3bwP7dcUgAkvHkh/FxGvC', 'System Admin', 'barrios@rst.com', 'admin', 'active', 'General Santos City', '2025-08-19 18:26:40');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD PRIMARY KEY (`log_id`),
  ADD KEY `idx_log_user_id` (`user_id`),
  ADD KEY `idx_log_time` (`log_time`);

--
-- Indexes for table `credit_assessments`
--
ALTER TABLE `credit_assessments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_loan_id` (`loan_id`);

--
-- Indexes for table `employee_loans`
--
ALTER TABLE `employee_loans`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_id` (`user_id`);

--
-- Indexes for table `loans`
--
ALTER TABLE `loans`
  ADD PRIMARY KEY (`loan_id`),
  ADD KEY `idx_user_id` (`user_id`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`payment_id`),
  ADD KEY `idx_loan_id` (`loan_id`);

--
-- Indexes for table `payment_schedules`
--
ALTER TABLE `payment_schedules`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_loan_id` (`loan_id`);

--
-- Indexes for table `sms_reminders`
--
ALTER TABLE `sms_reminders`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_loan_id` (`loan_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `log_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=99;

--
-- AUTO_INCREMENT for table `credit_assessments`
--
ALTER TABLE `credit_assessments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `employee_loans`
--
ALTER TABLE `employee_loans`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `loans`
--
ALTER TABLE `loans`
  MODIFY `loan_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `payment_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `payment_schedules`
--
ALTER TABLE `payment_schedules`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `sms_reminders`
--
ALTER TABLE `sms_reminders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD CONSTRAINT `audit_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `credit_assessments`
--
ALTER TABLE `credit_assessments`
  ADD CONSTRAINT `credit_assessments_ibfk_1` FOREIGN KEY (`loan_id`) REFERENCES `loans` (`loan_id`) ON DELETE CASCADE;

--
-- Constraints for table `employee_loans`
--
ALTER TABLE `employee_loans`
  ADD CONSTRAINT `employee_loans_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `loans`
--
ALTER TABLE `loans`
  ADD CONSTRAINT `loans_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`loan_id`) REFERENCES `loans` (`loan_id`) ON DELETE CASCADE;

--
-- Constraints for table `payment_schedules`
--
ALTER TABLE `payment_schedules`
  ADD CONSTRAINT `payment_schedules_ibfk_1` FOREIGN KEY (`loan_id`) REFERENCES `loans` (`loan_id`) ON DELETE CASCADE;

--
-- Constraints for table `sms_reminders`
--
ALTER TABLE `sms_reminders`
  ADD CONSTRAINT `sms_reminders_ibfk_1` FOREIGN KEY (`loan_id`) REFERENCES `loans` (`loan_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
