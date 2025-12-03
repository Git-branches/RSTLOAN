<?php
session_start();
require_once "../config/db_connect.php";

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['query'])) {
    $query = trim($_POST['query']);
    
    // Search for clients with similar names
    $sql = "SELECT id, full_name FROM users 
            WHERE role = 'employee' 
            AND full_name LIKE ? 
            ORDER BY 
                CASE 
                    WHEN full_name = ? THEN 1
                    WHEN full_name LIKE ? THEN 2
                    ELSE 3
                END,
                full_name 
            LIMIT 8";
    
    $stmt = $conn->prepare($sql);
    $exact_match = $query;
    $starts_with = $query . '%';
    $contains = '%' . $query . '%';
    
    $stmt->bind_param("sss", $contains, $exact_match, $starts_with);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $clients = [];
    while ($row = $result->fetch_assoc()) {
        $clients[] = $row;
    }
    
    header('Content-Type: application/json');
    echo json_encode($clients);
    exit();
}
?>