<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('HTTP/1.1 403 Forbidden');
    exit();
}

require_once "../config/db_connect.php";
require_once "../config/functions.php";

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $employee_id = filter_var($_POST['employee_id'], FILTER_SANITIZE_NUMBER_INT);
    $full_name = trim($_POST['full_name']);
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $location = trim($_POST['location']);
    $status = $_POST['status'];
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validate required fields
    if (empty($full_name) || empty($username) || empty($email) || empty($status)) {
        echo json_encode(['success' => false, 'message' => 'All required fields must be filled.']);
        exit();
    }
    
    // Check if username already exists (excluding current employee)
    $check_username = $conn->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
    $check_username->bind_param("si", $username, $employee_id);
    $check_username->execute();
    
    if ($check_username->get_result()->num_rows > 0) {
        echo json_encode(['success' => false, 'message' => 'Username already exists.']);
        exit();
    }
    
    // Check if email already exists (excluding current employee)
    $check_email = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
    $check_email->bind_param("si", $email, $employee_id);
    $check_email->execute();
    
    if ($check_email->get_result()->num_rows > 0) {
        echo json_encode(['success' => false, 'message' => 'Email already exists.']);
        exit();
    }
    
    // Validate passwords if provided
    if (!empty($password)) {
        if (strlen($password) < 6) {
            echo json_encode(['success' => false, 'message' => 'Password must be at least 6 characters long.']);
            exit();
        }
        
        if ($password !== $confirm_password) {
            echo json_encode(['success' => false, 'message' => 'Passwords do not match.']);
            exit();
        }
        
        // Hash the new password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        // Update employee with new password
        $sql = "UPDATE users SET full_name = ?, username = ?, email = ?, contact_number = ?, location = ?, status = ?, password = ? WHERE id = ? AND role = 'employee'";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssssssi", $full_name, $username, $email, $location, $status, $hashed_password, $employee_id);
    } else {
        // Update employee without changing password
        $sql = "UPDATE users SET full_name = ?, username = ?, email = ?, contact_number = ?, location = ?, status = ? WHERE id = ? AND role = 'employee'";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssssi", $full_name, $username, $email, $location, $status, $employee_id);
    }
    
    if ($stmt->execute()) {
        addAuditLog($_SESSION['user_id'], "Updated employee ID: $employee_id" . (!empty($password) ? " (password changed)" : ""), $conn);
        echo json_encode(['success' => true, 'message' => 'Employee updated successfully.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error updating employee: ' . $conn->error]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
}
?>