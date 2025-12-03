<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

require_once "../config/db_connect.php";
require_once "../config/functions.php";

// Check if ID and status are provided
if (!isset($_GET['id']) || !isset($_GET['status'])) {
    $_SESSION['error'] = "Invalid request.";
    header("Location: staff_management.php");
    exit();
}

$user_id = $_GET['id'];
$status = $_GET['status'];

// Validate status
if (!in_array($status, ['active', 'inactive'])) {
    $_SESSION['error'] = "Invalid status specified.";
    header("Location: staff_management.php");
    exit();
}

// Get user details to determine redirect
$user_sql = "SELECT role FROM users WHERE id = ?";
$user_stmt = $conn->prepare($user_sql);
$user_stmt->bind_param("i", $user_id);
$user_stmt->execute();
$user_result = $user_stmt->get_result();

if ($user_result->num_rows === 0) {
    $_SESSION['error'] = "User not found.";
    header("Location: staff_management.php");
    exit();
}

$user = $user_result->fetch_assoc();
$redirect_page = $user['role'] == 'employee' ? 'employee_management.php' : 'staff_management.php';

// Update user status
$sql = "UPDATE users SET status = ? WHERE id = ?";
$stmt = $conn->prepare($sql);

if ($stmt) {
    $stmt->bind_param("si", $status, $user_id);
    
    if ($stmt->execute()) {
        $action = $status == 'active' ? 'activated' : 'deactivated';
        $_SESSION['success'] = "Account $action successfully.";
        
        // Add audit log
        addAuditLog($_SESSION['user_id'], "$action user account ID: $user_id", $conn);
    } else {
        $_SESSION['error'] = "Error updating account status. Please try again. Error: " . $stmt->error;
    }
} else {
    $_SESSION['error'] = "Error preparing statement. Please try again. Error: " . $conn->error;
}

header("Location: $redirect_page");
exit();
?>