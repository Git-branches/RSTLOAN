<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

require_once "../config/db_connect.php";

echo "<h1>Debug Edit and Deactivate Functionality</h1>";

// Test database connection
echo "<h2>Database Connection Test</h2>";
if ($conn->connect_error) {
    echo "<p style='color: red;'>Database connection failed: " . $conn->connect_error . "</p>";
} else {
    echo "<p style='color: green;'>Database connection successful!</p>";
}

// Test if users table exists and has data
echo "<h2>Users Table Test</h2>";
$result = $conn->query("SELECT COUNT(*) as count FROM users");
if ($result) {
    $row = $result->fetch_assoc();
    echo "<p>Total users in database: " . $row['count'] . "</p>";
    
    // Show some sample users
    $result = $conn->query("SELECT id, username, role, status FROM users LIMIT 5");
    echo "<h3>Sample Users:</h3>";
    echo "<table border='1'>";
    echo "<tr><th>ID</th><th>Username</th><th>Role</th><th>Status</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . $row['username'] . "</td>";
        echo "<td>" . $row['role'] . "</td>";
        echo "<td>" . $row['status'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p style='color: red;'>Error querying users table: " . $conn->error . "</p>";
}

// Test toggle_status functionality
echo "<h2>Toggle Status Test</h2>";
$test_user_id = 5; // Change this to an existing user ID
$test_sql = "SELECT status FROM users WHERE id = $test_user_id";
$test_result = $conn->query($test_sql);

if ($test_result && $test_result->num_rows > 0) {
    $test_user = $test_result->fetch_assoc();
    echo "<p>Current status of user ID $test_user_id: " . $test_user['status'] . "</p>";
    
    // Test the toggle URL
    $new_status = $test_user['status'] == 'active' ? 'inactive' : 'active';
    echo "<p>Toggle URL: <a href='toggle_status.php?id=$test_user_id&status=$new_status'>toggle_status.php?id=$test_user_id&status=$new_status</a></p>";
} else {
    echo "<p style='color: red;'>Test user not found. Please change the test_user_id variable to an existing user ID.</p>";
}

// Test edit functionality
echo "<h2>Edit Test</h2>";
echo "<p>Edit staff URL: <a href='edit_staff.php?id=5'>edit_staff.php?id=5</a></p>";
echo "<p>Edit employee URL: <a href='edit_employee.php?id=5'>edit_employee.php?id=5</a></p>";

echo "<h2>Next Steps</h2>";
echo "<ol>";
echo "<li>Click on the toggle URL above to test status changing</li>";
echo "<li>Click on the edit URLs to test editing functionality</li>";
echo "<li>Check if any errors appear</li>";
echo "<li>If errors appear, check the error messages and fix accordingly</li>";
echo "</ol>";

echo "<p><a href='staff_management.php'>Back to Staff Management</a></p>";
?>