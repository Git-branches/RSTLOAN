<?php
// ===============================
// RST Loan System - Common Functions
// ===============================

// Function to get user details
function getUserDetails($user_id, $conn) {
    $sql = "SELECT * FROM users WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}

// Function to get all loans with filters
function getLoans($conn, $status = null, $user_id = null, $limit = null) {
    $sql = "SELECT l.*, u.full_name, u.username 
            FROM loans l 
            JOIN users u ON l.user_id = u.id";
    
    $conditions = [];
    $params = [];
    $types = "";
    
    if ($status) {
        $conditions[] = "l.status = ?";
        $params[] = $status;
        $types .= "s";
    }
    
    if ($user_id) {
        $conditions[] = "l.user_id = ?";
        $params[] = $user_id;
        $types .= "i";
    }
    
    if (!empty($conditions)) {
        $sql .= " WHERE " . implode(" AND ", $conditions);
    }
    
    $sql .= " ORDER BY l.date_requested DESC";
    
    if ($limit) {
        $sql .= " LIMIT ?";
        $params[] = $limit;
        $types .= "i";
    }
    
    $stmt = $conn->prepare($sql);
    
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    $loans = [];
    
    while ($row = $result->fetch_assoc()) {
        $loans[] = $row;
    }
    
    return $loans;
}

// Function to get loan details by ID
function getLoanDetails($loan_id, $conn) {
    $sql = "SELECT l.*, u.full_name, u.username, u.email, u.contact_number, u.location 
            FROM loans l 
            JOIN users u ON l.user_id = u.id 
            WHERE l.loan_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $loan_id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}

// Function to get payments for a loan
function getLoanPayments($loan_id, $conn) {
    $sql = "SELECT * FROM payments WHERE loan_id = ? ORDER BY payment_date DESC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $loan_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $payments = [];
    
    while ($row = $result->fetch_assoc()) {
        $payments[] = $row;
    }
    
    return $payments;
}

// Function to get all payments
function getPayments($conn, $limit = null) {
    $sql = "SELECT p.*, l.loan_id, l.loan_amount, u.full_name 
            FROM payments p 
            JOIN loans l ON p.loan_id = l.loan_id 
            JOIN users u ON l.user_id = u.id 
            ORDER BY p.payment_date DESC";
    
    if ($limit) {
        $sql .= " LIMIT ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $limit);
    } else {
        $stmt = $conn->prepare($sql);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    $payments = [];
    
    while ($row = $result->fetch_assoc()) {
        $payments[] = $row;
    }
    
    return $payments;
}

// Function to create a new loan application
function createLoanApplication($user_id, $loan_amount, $loan_term, $conn) {
    $sql = "INSERT INTO loans (user_id, loan_amount, loan_term, status) VALUES (?, ?, ?, 'pending')";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("idi", $user_id, $loan_amount, $loan_term);
    
    if ($stmt->execute()) {
        return $conn->insert_id;
    } else {
        return false;
    }
}

// Function to update loan status
function updateLoanStatus($loan_id, $status, $conn) {
    $sql = "UPDATE loans SET status = ?, date_approved = NOW() WHERE loan_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("si", $status, $loan_id);
    return $stmt->execute();
}

// Function to record a payment
function recordPayment($loan_id, $amount_paid, $payment_method, $conn) {
    $sql = "INSERT INTO payments (loan_id, amount_paid, payment_method) VALUES (?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ids", $loan_id, $amount_paid, $payment_method);
    return $stmt->execute();
}

// Function to get dashboard statistics
function getDashboardStats($conn, $user_id = null, $role = null) {
    $stats = array(
        'total_loans' => 0,
        'pending_loans' => 0,
        'approved_loans' => 0,
        'total_payments' => 0,
        'active_borrowers' => 0
    );
    
    // Total loans
    $sql = "SELECT COUNT(*) as count FROM loans";
    if ($user_id && $role == 'employee') {
        $sql .= " WHERE user_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $user_id);
    } else {
        $stmt = $conn->prepare($sql);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stats['total_loans'] = $row['count'];
    
    // Pending loans
    $sql = "SELECT COUNT(*) as count FROM loans WHERE status = 'pending'";
    if ($user_id && $role == 'employee') {
        $sql .= " AND user_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $user_id);
    } else {
        $stmt = $conn->prepare($sql);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stats['pending_loans'] = $row['count'];
    
    // Approved loans
    $sql = "SELECT COUNT(*) as count FROM loans WHERE status = 'approved'";
    if ($user_id && $role == 'employee') {
        $sql .= " AND user_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $user_id);
    } else {
        $stmt = $conn->prepare($sql);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stats['approved_loans'] = $row['count'];
    
    // Total payments
    $sql = "SELECT SUM(amount_paid) as total FROM payments";
    if ($user_id && $role == 'employee') {
        $sql = "SELECT SUM(p.amount_paid) as total 
                FROM payments p 
                JOIN loans l ON p.loan_id = l.loan_id 
                WHERE l.user_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $user_id);
    } else {
        $stmt = $conn->prepare($sql);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stats['total_payments'] = isset($row['total']) ? $row['total'] : 0;
    
    // Active borrowers (only for admin/staff)
    if (!$user_id || $role != 'employee') {
        $sql = "SELECT COUNT(DISTINCT user_id) as count FROM loans WHERE status = 'approved'";
        $stmt = $conn->prepare($sql);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $stats['active_borrowers'] = $row['count'];
    }
    
    return $stats;
}

// Function to add audit log
function addAuditLog($user_id, $action, $conn) {
    $ip_address = $_SERVER['REMOTE_ADDR'];
    $sql = "INSERT INTO audit_logs (user_id, action, ip_address) VALUES (?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iss", $user_id, $action, $ip_address);
    return $stmt->execute();
}

// Function to calculate monthly amortization
function calculateAmortization($loan_amount, $interest_rate, $term_months) {
    $monthly_interest = $interest_rate / 100 / 12;
    $amortization = $loan_amount * $monthly_interest * pow(1 + $monthly_interest, $term_months) / (pow(1 + $monthly_interest, $term_months) - 1);
    return round($amortization, 2);
}

// Function to check if user has access to resource
function hasAccess($required_role, $user_role) {
    if ($required_role == 'admin' && $user_role != 'admin') {
        return false;
    }
    
    if ($required_role == 'staff' && !in_array($user_role, array('admin', 'staff'))) {
        return false;
    }
    
    return true;
}

// Function to get employee loans
// Function to get employee loans
function getEmployeeLoans($conn, $limit = null) {
    $sql = "SELECT el.*, u.full_name, u.email 
            FROM employee_loans el 
            JOIN users u ON el.user_id = u.id 
            ORDER BY el.loan_approved_date DESC";
    
    if ($limit) {
        $sql .= " LIMIT ?";
        $stmt = $conn->prepare($sql);
        if ($stmt) {
            $stmt->bind_param("i", $limit);
            $stmt->execute();
            $result = $stmt->get_result();
        } else {
            error_log("Error preparing statement: " . $conn->error);
            return [];
        }
    } else {
        $stmt = $conn->prepare($sql);
        if ($stmt) {
            $stmt->execute();
            $result = $stmt->get_result();
        } else {
            error_log("Error preparing statement: " . $conn->error);
            return [];
        }
    }
    
    $employee_loans = [];
    
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $employee_loans[] = $row;
        }
    } else {
        error_log("Error getting result: " . $conn->error);
    }
    
    return $employee_loans;
}

// Function to get employee loan details by ID
function getEmployeeLoanDetails($loan_id, $conn) {
    $sql = "SELECT el.*, u.full_name, u.email, u.location 
            FROM employee_loans el 
            JOIN users u ON el.user_id = u.id 
            WHERE el.id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $loan_id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}

// Function to create employee loan record
// Function to create employee loan record
function createEmployeeLoan($user_id, $loan_data, $conn) {
    $sql = "INSERT INTO employee_loans (
                user_id, id_no, department, date_of_hire, account_no, 
                sss_no, pagibig_no, loan_approved_date, loan_amortization_start, 
                payment_terms, interest_rate, monthly_amortization, monthly_interest
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        error_log("Error preparing statement: " . $conn->error);
        return false;
    }
    
    $stmt->bind_param(
        "issssssssiddd", 
        $user_id,
        $loan_data['id_no'],
        $loan_data['department'],
        $loan_data['date_of_hire'],
        $loan_data['account_no'],
        $loan_data['sss_no'],
        $loan_data['pagibig_no'],
        $loan_data['loan_approved_date'],
        $loan_data['loan_amortization_start'],
        $loan_data['payment_terms'],
        $loan_data['interest_rate'],
        $loan_data['monthly_amortization'],
        $loan_data['monthly_interest']
    );
    
    if ($stmt->execute()) {
        return $conn->insert_id;
    } else {
        error_log("Error executing statement: " . $stmt->error);
        return false;
    }
}

// Function to update employee loan record
function updateEmployeeLoan($loan_id, $loan_data, $conn) {
    $sql = "UPDATE employee_loans SET 
                id_no = ?, department = ?, date_of_hire = ?, account_no = ?, 
                sss_no = ?, pagibig_no = ?, loan_approved_date = ?, loan_amortization_start = ?, 
                payment_terms = ?, interest_rate = ?, monthly_amortization = ?, monthly_interest = ?
            WHERE id = ?";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param(
        "ssssssssiiddi", 
        $loan_data['id_no'],
        $loan_data['department'],
        $loan_data['date_of_hire'],
        $loan_data['account_no'],
        $loan_data['sss_no'],
        $loan_data['pagibig_no'],
        $loan_data['loan_approved_date'],
        $loan_data['loan_amortization_start'],
        $loan_data['payment_terms'],
        $loan_data['interest_rate'],
        $loan_data['monthly_amortization'],
        $loan_data['monthly_interest'],
        $loan_id
    );
    
    return $stmt->execute();
}



?>