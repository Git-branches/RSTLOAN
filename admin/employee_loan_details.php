<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

require_once "../config/db_connect.php";
require_once "../config/functions.php";

// Check if loan ID is provided
if (!isset($_GET['id'])) {
    header("Location: dashboard.php");
    exit();
}

$loan_id = $_GET['id'];

// Get employee loan details
$employee_loan = getEmployeeLoanDetails($loan_id, $conn);
if (!$employee_loan) {
    $_SESSION['error'] = "Employee loan record not found.";
    header("Location: dashboard.php");
    exit();
}

// Add audit log
addAuditLog($_SESSION['user_id'], "Viewed employee loan details: ID $loan_id", $conn);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Loan Details - RST Loan System</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="icon"  href="logo.jpg">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    <?php include '../includes/sidebar.php'; ?>

    <div class="main-content">
        <div class="dashboard-header">
            <h1>Employee Loan Details</h1>
            <p>Details for Employee Loan Record</p>
        </div>

        <div class="dashboard-grid">
            <div class="dashboard-card">
                <h2>Employee Information</h2>
                <div class="loan-details">
                    <div class="detail-row">
                        <span class="detail-label">Employee ID:</span>
                        <span class="detail-value"><?php echo $employee_loan['user_id']; ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Employee Name:</span>
                        <span class="detail-value"><?php echo $employee_loan['full_name']; ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Email:</span>
                        <span class="detail-value"><?php echo $employee_loan['email']; ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Location:</span>
                        <span class="detail-value"><?php echo $employee_loan['location']; ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">ID Number:</span>
                        <span class="detail-value"><?php echo $employee_loan['id_no']; ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Department:</span>
                        <span class="detail-value"><?php echo $employee_loan['department']; ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Date of Hire:</span>
                        <span class="detail-value"><?php echo date('M d, Y', strtotime($employee_loan['date_of_hire'])); ?></span>
                    </div>
                </div>
            </div>

            <div class="dashboard-card">
                <h2>Loan Information</h2>
                <div class="loan-details">
                    <div class="detail-row">
                        <span class="detail-label">Account Number:</span>
                        <span class="detail-value"><?php echo $employee_loan['account_no']; ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">SSS Number:</span>
                        <span class="detail-value"><?php echo $employee_loan['sss_no'] ?: 'N/A'; ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Pag-IBIG Number:</span>
                        <span class="detail-value"><?php echo $employee_loan['pagibig_no'] ?: 'N/A'; ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Loan Approved Date:</span>
                        <span class="detail-value"><?php echo date('M d, Y', strtotime($employee_loan['loan_approved_date'])); ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Amortization Start Date:</span>
                        <span class="detail-value"><?php echo date('M d, Y', strtotime($employee_loan['loan_amortization_start'])); ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Payment Terms:</span>
                        <span class="detail-value"><?php echo $employee_loan['payment_terms']; ?> months</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Interest Rate:</span>
                        <span class="detail-value"><?php echo $employee_loan['interest_rate']; ?>%</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Monthly Amortization:</span>
                        <span class="detail-value">₱<?php echo number_format($employee_loan['monthly_amortization'], 2); ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Monthly Interest:</span>
                        <span class="detail-value">₱<?php echo number_format($employee_loan['monthly_interest'], 2); ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Total Loan Amount:</span>
                        <span class="detail-value">₱<?php echo number_format($employee_loan['monthly_amortization'] * $employee_loan['payment_terms'], 2); ?></span>
                    </div>
                </div>
            </div>
        </div>

        <div class="action-buttons" style="margin-top: 20px;">
            <a href="edit_employee_loan.php?id=<?php echo $employee_loan['id']; ?>" class="btn btn-warning">Edit Record</a>
            <a href="index.php" class="btn btn-secondary">Back to Dashboard</a>
        </div>
    </div>

    <script src="../assets/js/script.js"></script>
</body>
</html>