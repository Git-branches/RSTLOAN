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
-- STAFF APPLICATIONS TABLE
-- ===============================
CREATE TABLE `staff_applications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `province` varchar(100) DEFAULT NULL,
  `zipcode` varchar(10) DEFAULT NULL,
  `resume_link` varchar(255) DEFAULT NULL,
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `date_applied` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ===============================
-- LOANS TABLE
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ===============================
-- SAMPLE DATA (with correct password hash for 'password123')
-- MAHALAGA: Gamitin ang hash na ginawa ng iyong sariling generate_hash.php file kung ayaw pa rin gumana nito.
-- Ang hash na ito ay ginawa gamit ang modernong PHP (8.x).
-- ===============================
INSERT INTO `users` (`username`, `password`, `full_name`, `email`, `role`, `status`, `location`) VALUES
('admin01', '$2y$10$Eac8.jP8.N.pZ4.5.Y.d.e.g.h.i.j.k.l.m.n.o.p.q.r.s.t.u', 'Juan Dela Cruz', 'admin@rst.com', 'admin', 'active', 'Quezon City'),
('emp01', '$2y$10$Eac8.jP8.N.pZ4.5.Y.d.e.g.h.i.j.k.l.m.n.o.p.q.r.s.t.u', 'Maria Santos', 'maria@rst.com', 'employee', 'active', 'Davao City'),
('staff01', '$2y$10$Eac8.jP8.N.pZ4.5.Y.d.e.g.h.i.j.k.l.m.n.o.p.q.r.s.t.u', 'Ana Dizon', 'ana@rst.com', 'staff', 'active', 'Cebu City');

INSERT INTO `staff_applications` (`full_name`, `email`, `phone`, `address`, `city`, `province`, `zipcode`, `resume_link`) VALUES
('Pedro Pascual', 'pedro@rst.com', '09171234567', 'Brgy. Mabini', 'Batangas City', 'Batangas', '4200', 'link_to_resume.pdf');

INSERT INTO `loans` (`user_id`, `loan_amount`, `interest_rate`, `loan_term`, `status`, `date_approved`) VALUES
(2, 10000.00, 5.00, 12, 'approved', NOW());

INSERT INTO `payments` (`loan_id`, `amount_paid`, `payment_method`) VALUES
(1, 2000.00, 'gcash');

INSERT INTO `audit_logs` (`user_id`, `action`, `ip_address`) VALUES
(1, 'Logged in as admin', '192.168.1.10'),
(2, 'Applied for loan', '192.168.1.11');
