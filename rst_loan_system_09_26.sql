CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `role` enum('admin','employee','staff') DEFAULT 'employee',
  `status` enum('active','inactive') DEFAULT 'active',
  `location` varchar(150) DEFAULT NULL,
  `date_registered` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ===============================
-- EMPLOYEE LOAN DETAILS TABLE
-- (Profile + Loan Contract Info)
-- ===============================
CREATE TABLE `employee_loans` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL, -- link to users.id
  `id_no` varchar(50) NOT NULL,
  `department` varchar(100) NOT NULL,
  `date_of_hire` date NOT NULL,
  `account_no` varchar(50) NOT NULL,
  `sss_no` varchar(50) DEFAULT NULL,
  `pagibig_no` varchar(50) DEFAULT NULL,
  `loan_approved_date` date NOT NULL,
  `loan_amortization_start` date NOT NULL,
  `payment_terms` int(11) NOT NULL, -- months
  `interest_rate` decimal(5,2) DEFAULT 5.00,
  `monthly_amortization` decimal(10,2) NOT NULL,
  `monthly_interest` decimal(10,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_user_id` (`user_id`),
  CONSTRAINT `employee_loans_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ===============================
-- LOANS TABLE (Tracking Status)
-- ===============================
CREATE TABLE `loans` (
  `loan_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `loan_amount` decimal(10,2) NOT NULL,
  `interest_rate` decimal(5,2) DEFAULT 5.00,
  `loan_term` int(11) NOT NULL,
  `status` enum('pending','approved','rejected','paid') DEFAULT 'pending',
  `date_requested` timestamp NOT NULL DEFAULT current_timestamp(),
  `date_approved` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`loan_id`),
  KEY `idx_user_id` (`user_id`),
  CONSTRAINT `loans_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ===============================
-- PAYMENTS TABLE
-- ===============================
CREATE TABLE `payments` (
  `payment_id` int(11) NOT NULL AUTO_INCREMENT,
  `loan_id` int(11) NOT NULL,
  `amount_paid` decimal(10,2) NOT NULL,
  `payment_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `payment_method` enum('cash','gcash','bank') DEFAULT 'cash',
  PRIMARY KEY (`payment_id`),
  KEY `idx_loan_id` (`loan_id`),
  CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`loan_id`) REFERENCES `loans` (`loan_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ===============================
-- AUDIT LOGS TABLE
-- ===============================
CREATE TABLE `audit_logs` (
  `log_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(255) DEFAULT NULL,
  `log_time` timestamp NOT NULL DEFAULT current_timestamp(),
  `ip_address` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`log_id`),
  KEY `idx_log_user_id` (`user_id`),
  KEY `idx_log_time` (`log_time`),
  CONSTRAINT `audit_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table for SMS reminders
CREATE TABLE `sms_reminders` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `loan_id` int(11) NOT NULL,
  `recipient` varchar(20) NOT NULL,
  `message` text NOT NULL,
  `status` enum('pending','sent','failed') DEFAULT 'pending',
  `scheduled_date` datetime NOT NULL,
  `sent_date` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_loan_id` (`loan_id`),
  CONSTRAINT `sms_reminders_ibfk_1` FOREIGN KEY (`loan_id`) REFERENCES `loans` (`loan_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table for credit risk assessments
CREATE TABLE `credit_assessments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `loan_id` int(11) NOT NULL,
  `risk_score` decimal(5,2) NOT NULL,
  `risk_level` enum('low','medium','high') DEFAULT 'medium',
  `factors` text NOT NULL,
  `assessment_date` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_loan_id` (`loan_id`),
  CONSTRAINT `credit_assessments_ibfk_1` FOREIGN KEY (`loan_id`) REFERENCES `loans` (`loan_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table for payment schedules
CREATE TABLE `payment_schedules` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `loan_id` int(11) NOT NULL,
  `due_date` date NOT NULL,
  `amount_due` decimal(10,2) NOT NULL,
  `status` enum('pending','paid','overdue') DEFAULT 'pending',
  `paid_date` date DEFAULT NULL,
  `penalty_amount` decimal(10,2) DEFAULT 0.00,
  PRIMARY KEY (`id`),
  KEY `idx_loan_id` (`loan_id`),
  CONSTRAINT `payment_schedules_ibfk_1` FOREIGN KEY (`loan_id`) REFERENCES `loans` (`loan_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


INSERT INTO `users` (`id`, `username`, `password`, `full_name`, `email`, `role`, `status`, `location`, `date_registered`) VALUES
(4, 'admin01', '$2y$10$brqyHoYBp.1YgJ6gFxkF7OZkEqxu.Liadnm.WOKeOmsI/Gd.8e5QW', 'Juan Dela Cruz', 'admin@rst.com', 'admin', 'active', 'Quezon City', '2025-08-19 14:10:40'),
(5, 'emp01', '$2y$10$brqyHoYBp.1YgJ6gFxkF7OZkEqxu.Liadnm.WOKeOmsI/Gd.8e5QW', 'Maria Santos', 'maria@rst.com', 'employee', 'active', 'Davao City', '2025-08-19 14:10:40'),
(6, 'staff01', '$2y$10$brqyHoYBp.1YgJ6gFxkF7OZkEqxu.Liadnm.WOKeOmsI/Gd.8e5QW', 'Ana Dizon', 'ana@rst.com', 'staff', 'active', 'Cebu City', '2025-08-19 14:10:40'),
(10, 'Barrios', '$2y$10$YIlSLn4MEB.kIdofWmhOx.YXwRGnRKjt3bwP7dcUgAkvHkh/FxGvC', 'System Admin', 'barrios@rst.com', 'admin', 'active', 'General Santos City', '2025-08-19 14:26:40');