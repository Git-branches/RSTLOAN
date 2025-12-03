<?php
// ===============================
// RST Loan and Payment Management System
// Logout Script
// ===============================

// Simulan ang session para ma-access ito.
session_start();

// Alisin lahat ng session variables.
$_SESSION = array();

// Wasakin ang session.
session_destroy();

// I-redirect ang user pabalik sa login page.
// Siguraduhing tama ang path papunta sa iyong login.php.
header("Location: login.php");

// Itigil ang script execution pagkatapos ng redirection.
exit();
?>
