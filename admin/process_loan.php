<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

require_once "../config/db_connect.php";
require_once "../config/functions.php";

// Check if action and ID are provided
if (!isset($_GET['action']) || !isset($_GET['id'])) {
    $_SESSION['error'] = "Invalid request.";
    header("Location: loan_monitoring.php");
    exit();
}

$action = $_GET['action'];
$loan_id = $_GET['id'];

// Validate action
if (!in_array($action, ['approve', 'reject'])) {
    $_SESSION['error'] = "Invalid action.";
    header("Location: loan_monitoring.php");
    exit();
}

// Get loan details
$loan = getLoanDetails($loan_id, $conn);
if (!$loan) {
    $_SESSION['error'] = "Loan not found.";
    header("Location: loan_monitoring.php");
    exit();
}

// Check if loan is already processed
if ($loan['status'] != 'pending') {
    $_SESSION['error'] = "Loan has already been processed.";
    header("Location: loan_monitoring.php");
    exit();
}

// Process the loan
if (updateLoanStatus($loan_id, $action == 'approve' ? 'approved' : 'rejected', $conn)) {
    $action_text = $action == 'approve' ? 'approved' : 'rejected';
    $_SESSION['success'] = "Loan LA-$loan_id has been $action_text successfully.";
    
    // Add to audit log
    addAuditLog($_SESSION['user_id'], "$action_text loan: LA-$loan_id", $conn);
} else {
    $_SESSION['error'] = "Error processing loan. Please try again.";
}

header("Location: loan_monitoring.php");
exit();
?>