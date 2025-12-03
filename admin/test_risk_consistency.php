<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

require_once "../config/db_connect.php";
require_once "../config/functions.php";

echo "<h1>Risk Assessment Consistency Test</h1>";

// Test with specific loan amount multiple times
$test_amount = 1800;
$test_user_id = 5; // Use an existing user ID

// Get user history
$user_history = getUserLoanHistory($test_user_id, $conn);

echo "<h2>Test Parameters:</h2>";
echo "<p>Loan Amount: ₱" . number_format($test_amount, 2) . "</p>";
echo "<p>User ID: " . $test_user_id . "</p>";

echo "<h2>User Loan History:</h2>";
echo "<pre>" . print_r($user_history, true) . "</pre>";

echo "<h2>Consistency Test (10 runs):</h2>";
echo "<table border='1' cellpadding='8'>";
echo "<tr><th>Run</th><th>Risk Score</th><th>Risk Level</th></tr>";

for ($i = 1; $i <= 10; $i++) {
    $risk_score = calculateRiskScore([
        'loan_amount' => $test_amount,
        'loan_term' => 12 // Default term
    ], $user_history);
    
    $risk_level = 'low';
    if ($risk_score >= 70) $risk_level = 'high';
    elseif ($risk_score >= 40) $risk_level = 'medium';
    
    echo "<tr>";
    echo "<td>" . $i . "</td>";
    echo "<td>" . $risk_score . "</td>";
    echo "<td>" . $risk_level . "</td>";
    echo "</tr>";
}

echo "</table>";

echo "<h2>Test with Different Amounts:</h2>";
echo "<table border='1' cellpadding='8'>";
echo "<tr><th>Loan Amount</th><th>Risk Score</th><th>Risk Level</th></tr>";

$test_amounts = [1000, 5000, 10000, 25000, 50000, 75000, 100000];
foreach ($test_amounts as $amount) {
    $risk_score = calculateRiskScore([
        'loan_amount' => $amount,
        'loan_term' => 12
    ], $user_history);
    
    $risk_level = 'low';
    if ($risk_score >= 70) $risk_level = 'high';
    elseif ($risk_score >= 40) $risk_level = 'medium';
    
    echo "<tr>";
    echo "<td>₱" . number_format($amount, 2) . "</td>";
    echo "<td>" . $risk_score . "</td>";
    echo "<td>" . $risk_level . "</td>";
    echo "</tr>";
}

echo "</table>";

echo "<p><a href='credit_risk.php'>Back to Credit Risk Analysis</a></p>";
?>