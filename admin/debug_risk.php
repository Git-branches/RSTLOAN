<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

require_once "../config/db_connect.php";
require_once "../config/functions.php";

echo "<h1>Risk Calculation Debug</h1>";

// Test with different loan amounts
$test_amounts = [1000, 5000, 10000, 25000, 50000, 75000, 100000];
$test_user_id = 5; // Use an existing user ID

// Get user history
$user_history = getUserLoanHistory($test_user_id, $conn);

echo "<h2>User Loan History for User ID: $test_user_id</h2>";
echo "<pre>" . print_r($user_history, true) . "</pre>";

echo "<h2>Risk Score Calculation for Different Loan Amounts</h2>";
echo "<table border='1' cellpadding='8'>";
echo "<tr>
        <th>Loan Amount</th>
        <th>Amount Score</th>
        <th>History Score</th>
        <th>Rejection Score</th>
        <th>Frequency Score</th>
        <th>Comparison Score</th>
        <th>Total Score</th>
        <th>Risk Level</th>
      </tr>";

foreach ($test_amounts as $amount) {
    $risk_data = debugRiskScore([
        'loan_amount' => $amount,
        'loan_term' => 12
    ], $user_history);
    
    echo "<tr>";
    echo "<td>₱" . number_format($amount, 2) . "</td>";
    echo "<td>" . $risk_data['amount_score'] . "</td>";
    echo "<td>" . $risk_data['history_score'] . "</td>";
    echo "<td>" . $risk_data['rejection_score'] . "</td>";
    echo "<td>" . $risk_data['frequency_score'] . "</td>";
    echo "<td>" . $risk_data['comparison_score'] . "</td>";
    echo "<td>" . $risk_data['total_score'] . "</td>";
    echo "<td>" . $risk_data['risk_level'] . "</td>";
    echo "</tr>";
}

echo "</table>";

// Debug function to see individual scores
function debugRiskScore($loan_data, $user_history) {
    $base_score = 50;
    
    // Factor 1: Loan Amount
    $amount_score = min(($loan_data['loan_amount'] / 10000) * 5, 25);
    
    // Factor 2: Payment History
    $history_score = 0;
    if ($user_history['total_loans'] > 0) {
        $paid_ratio = $user_history['paid_loans'] / $user_history['total_loans'];
        $history_score = (1 - $paid_ratio) * 25;
    } else {
        $history_score = 12.5;
    }
    
    // Factor 3: Rejection History
    $rejection_score = 0;
    if ($user_history['total_loans'] > 0) {
        $rejection_ratio = $user_history['rejected_loans'] / $user_history['total_loans'];
        $rejection_score = $rejection_ratio * 20;
    }
    
    // Factor 4: Loan Frequency
    $frequency_score = min($user_history['total_loans'] * 3, 15);
    
    // Factor 5: Amount vs History
    $comparison_score = 0;
    if ($user_history['avg_loan_amount'] > 0) {
        $amount_ratio = $loan_data['loan_amount'] / $user_history['avg_loan_amount'];
        $comparison_score = min(max($amount_ratio - 1, 0) * 15, 15);
    }
    
    // Calculate total score
    $total_score = $base_score + $amount_score + $history_score + 
                  $rejection_score + $frequency_score + $comparison_score;
    
    // Ensure score is between 0-100
    $total_score = max(0, min(100, round($total_score)));
    
    // Determine risk level
    if ($total_score >= 70) {
        $risk_level = 'high';
    } elseif ($total_score >= 40) {
        $risk_level = 'medium';
    } else {
        $risk_level = 'low';
    }
    
    return [
        'amount_score' => $amount_score,
        'history_score' => $history_score,
        'rejection_score' => $rejection_score,
        'frequency_score' => $frequency_score,
        'comparison_score' => $comparison_score,
        'total_score' => $total_score,
        'risk_level' => $risk_level
    ];
}

echo "<p><a href='credit_risk.php'>Back to Credit Risk Analysis</a></p>";
?>