<?php
// ===============================
// RST Loan and Payment Management System
// Main Entry Point (Router)
// ===============================

// Simulan ang session para ma-access ang session variables.
session_start();

// I-check kung may naka-login na user sa pamamagitan ng pagtingin sa session.
if (isset($_SESSION['user_id']) && isset($_SESSION['role'])) {
    
    // Kunin ang role ng user mula sa session.
    $role = $_SESSION['role'];

    // I-redirect ang user base sa kanilang role.
    switch ($role) {
        case 'admin':
            // Kung admin, i-redirect sa admin dashboard.
            header("Location: admin/index.php");
            break;
        case 'employee':
            // Kung employee, i-redirect sa employee dashboard.
            header("Location: employee/index.php");
            break;
        case 'staff':
            // Kung staff, i-redirect sa staff dashboard.
            header("Location: staff/index.php");
            break;
        default:
            // Kung may session pero hindi tugma ang role, i-redirect sa login.
            header("Location: auth/login.php");
            break;
    }
    // Itigil ang script execution pagkatapos ng redirection.
    exit();

} else {
    // Kung walang naka-login na user, i-redirect sila sa login page.
    header("Location: auth/login.php");
    exit();
}

?>
