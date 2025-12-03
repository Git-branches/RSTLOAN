<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('HTTP/1.1 403 Forbidden');
    exit();
}

require_once "../config/db_connect.php";

if (isset($_GET['id'])) {
    $employee_id = filter_var($_GET['id'], FILTER_SANITIZE_NUMBER_INT);
    
    $sql = "SELECT id, full_name, username, email, contact_numbe, location, status FROM users WHERE id = ? AND role = 'employee'";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $employee_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $employee = $result->fetch_assoc();
        header('Content-Type: application/json');
        echo json_encode($employee);
    } else {
        header('HTTP/1.1 404 Not Found');
        echo json_encode(['error' => 'Employee not found']);
    }
} else {
    header('HTTP/1.1 400 Bad Request');
    echo json_encode(['error' => 'Employee ID is required']);
}
?>