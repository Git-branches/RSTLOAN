<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

require_once "../config/db_connect.php";

// Sample data for employee_loans table
$sample_data = [
    [
        'user_id' => 5, // Maria Santos
        'id_no' => 'EMP001',
        'department' => 'Sales',
        'date_of_hire' => '2022-01-15',
        'account_no' => 'ACC001',
        'sss_no' => 'SSS123456',
        'pagibig_no' => 'PAG123456',
        'loan_approved_date' => '2023-08-01',
        'loan_amortization_start' => '2023-09-01',
        'payment_terms' => 12,
        'interest_rate' => 5.00,
        'monthly_amortization' => 5000.00,
        'monthly_interest' => 208.33
    ],
    [
        'user_id' => 6, // Ana Dizon
        'id_no' => 'EMP002',
        'department' => 'Marketing',
        'date_of_hire' => '2022-03-20',
        'account_no' => 'ACC002',
        'sss_no' => 'SSS654321',
        'pagibig_no' => 'PAG654321',
        'loan_approved_date' => '2023-07-15',
        'loan_amortization_start' => '2023-08-15',
        'payment_terms' => 6,
        'interest_rate' => 5.00,
        'monthly_amortization' => 10000.00,
        'monthly_interest' => 416.67
    ]
];

$success_count = 0;
$error_count = 0;

foreach ($sample_data as $data) {
    $sql = "INSERT INTO employee_loans (
                user_id, id_no, department, date_of_hire, account_no, 
                sss_no, pagibig_no, loan_approved_date, loan_amortization_start, 
                payment_terms, interest_rate, monthly_amortization, monthly_interest
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = $conn->prepare($sql);
    
    if ($stmt) {
        $stmt->bind_param(
            "issssssssiddd", 
            $data['user_id'],
            $data['id_no'],
            $data['department'],
            $data['date_of_hire'],
            $data['account_no'],
            $data['sss_no'],
            $data['pagibig_no'],
            $data['loan_approved_date'],
            $data['loan_amortization_start'],
            $data['payment_terms'],
            $data['interest_rate'],
            $data['monthly_amortization'],
            $data['monthly_interest']
        );
        
        if ($stmt->execute()) {
            $success_count++;
        } else {
            $error_count++;
            error_log("Error inserting sample data: " . $stmt->error);
        }
    } else {
        $error_count++;
        error_log("Error preparing statement: " . $conn->error);
    }
}

echo "Sample data insertion completed.<br>";
echo "Success: $success_count<br>";
echo "Errors: $error_count<br>";
echo "<a href='dashboard.php'>Back to Dashboard</a>";
?>