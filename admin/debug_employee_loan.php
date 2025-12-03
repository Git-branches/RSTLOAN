<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

require_once "../config/db_connect.php";

// Simple test to check if we can insert into employee_loans table
$test_data = [
    'user_id' => 5, // Make sure this user ID exists in your users table
    'id_no' => 'TEST001',
    'department' => 'Testing',
    'date_of_hire' => '2023-01-01',
    'account_no' => 'TESTACC001',
    'sss_no' => 'TESTSSS001',
    'pagibig_no' => 'TESTPAG001',
    'loan_approved_date' => '2023-08-01',
    'loan_amortization_start' => '2023-09-01',
    'payment_terms' => 12,
    'interest_rate' => 5.00,
    'monthly_amortization' => 5000.00,
    'monthly_interest' => 208.33
];

$sql = "INSERT INTO employee_loans (
            user_id, id_no, department, date_of_hire, account_no, 
            sss_no, pagibig_no, loan_approved_date, loan_amortization_start, 
            payment_terms, interest_rate, monthly_amortization, monthly_interest
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

$stmt = $conn->prepare($sql);

if ($stmt) {
    $stmt->bind_param(
        "issssssssiddd", 
        $test_data['user_id'],
        $test_data['id_no'],
        $test_data['department'],
        $test_data['date_of_hire'],
        $test_data['account_no'],
        $test_data['sss_no'],
        $test_data['pagibig_no'],
        $test_data['loan_approved_date'],
        $test_data['loan_amortization_start'],
        $test_data['payment_terms'],
        $test_data['interest_rate'],
        $test_data['monthly_amortization'],
        $test_data['monthly_interest']
    );
    
    if ($stmt->execute()) {
        echo "SUCCESS: Test record inserted successfully!";
    } else {
        echo "ERROR: " . $stmt->error;
    }
} else {
    echo "ERROR preparing statement: " . $conn->error;
}
?>