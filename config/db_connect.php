<?php
$host = "localhost";
$user = "root";   // default user sa XAMPP
$pass = "";       // default walang password
$db   = "rst_loan_system"; // pangalan ng database mo

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}
?>
