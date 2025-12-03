<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'staff') {
    header("Location: ../auth/login.php");
    exit();
}

require_once "../config/db_connect.php";
require_once "../config/functions.php";

$error = '';
$success = '';

// Function to get total paid amount for a loan
function getTotalPaid($loan_id, $conn) {
    $sql = "SELECT SUM(amount_paid) as total_paid FROM payments WHERE loan_id = ?";
    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $stmt->bind_param("i", $loan_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        return $row['total_paid'] ? $row['total_paid'] : 0;
    } else {
        // Handle SQL error
        error_log("SQL Error in getTotalPaid: " . $conn->error);
        return 0;
    }
}

// Function to find user ID by name
function findUserIdByName($name, $conn) {
    $sql = "SELECT id FROM users WHERE full_name = ? AND role = 'employee' LIMIT 1";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $name);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        return $user['id'];
    }
    return false;
}

// Get active loans for the selected user (approved but not fully paid)
$user_loans = [];
$selected_client_name = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['client_name'])) {
    $client_name = trim($_POST['client_name']);
    $selected_client_name = $client_name;
    
    // Find user ID by name
    $user_id = findUserIdByName($client_name, $conn);
    
    if ($user_id) {
        // Get approved loans for user
        $approved_loans = getLoans($conn, 'approved', $user_id);
        
        // Filter out fully paid loans
        foreach ($approved_loans as $loan) {
            $total_paid = getTotalPaid($loan['loan_id'], $conn);
            if ($total_paid < $loan['loan_amount']) {
                $loan['total_paid'] = $total_paid;
                $loan['remaining_balance'] = $loan['loan_amount'] - $total_paid;
                $user_loans[] = $loan;
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['record_payment'])) {
    $client_name = trim($_POST['client_name']);
    $loan_id = filter_var($_POST['loan_id'], FILTER_SANITIZE_NUMBER_INT);
    $amount_paid = filter_var($_POST['amount_paid'], FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
    $payment_method = filter_var($_POST['payment_method'], FILTER_SANITIZE_STRING);
    
    // Find user ID by name
    $user_id = findUserIdByName($client_name, $conn);
    
    // Check if loan exists and belongs to user
    $loan = getLoanDetails($loan_id, $conn);
    
    if ($loan && $user_id && $loan['user_id'] == $user_id && $amount_paid > 0) {
        // Check if payment exceeds remaining balance
        $total_paid = getTotalPaid($loan_id, $conn);
        $remaining_balance = $loan['loan_amount'] - $total_paid;
        
        if ($amount_paid > $remaining_balance) {
            $error = "Payment amount (₱" . number_format($amount_paid, 2) . ") exceeds remaining balance (₱" . number_format($remaining_balance, 2) . ").";
        } else {
            if (recordPayment($loan_id, $amount_paid, $payment_method, $conn)) {
                $success = "Payment recorded successfully! Payment ID: PY-" . $conn->insert_id;
                addAuditLog($_SESSION['user_id'], "Recorded payment for loan LA-" . $loan_id . " (Client: " . $client_name . ")", $conn);
                
                // Check if loan is now fully paid
                $new_total_paid = getTotalPaid($loan_id, $conn);
                if ($new_total_paid >= $loan['loan_amount']) {
                    // Update loan status to 'paid'
                    $update_sql = "UPDATE loans SET status = 'paid', date_paid = NOW() WHERE loan_id = ?";
                    $update_stmt = $conn->prepare($update_sql);
                    if ($update_stmt) {
                        $update_stmt->bind_param("i", $loan_id);
                        $update_stmt->execute();
                        addAuditLog($_SESSION['user_id'], "Loan LA-" . $loan_id . " fully paid", $conn);
                    }
                }
                
                // Refresh user loans after payment
                $approved_loans = getLoans($conn, 'approved', $user_id);
                $user_loans = [];
                foreach ($approved_loans as $loan) {
                    $total_paid = getTotalPaid($loan['loan_id'], $conn);
                    if ($total_paid < $loan['loan_amount']) {
                        $loan['total_paid'] = $total_paid;
                        $loan['remaining_balance'] = $loan['loan_amount'] - $total_paid;
                        $user_loans[] = $loan;
                    }
                }
            } else {
                $error = "Error recording payment. Please try again.";
            }
        }
    } else {
        $error = "Invalid client name, loan ID, or payment amount.";
    }
}

// Function to get recent payments with user names
function getRecentPaymentsWithNames($conn, $limit = 10) {
    $sql = "SELECT p.*, u.full_name, u.username 
            FROM payments p 
            JOIN loans l ON p.loan_id = l.loan_id 
            JOIN users u ON l.user_id = u.id 
            ORDER BY p.payment_date DESC 
            LIMIT ?";
    
    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $stmt->bind_param("i", $limit);
        $stmt->execute();
        $result = $stmt->get_result();
        $payments = [];
        
        while ($row = $result->fetch_assoc()) {
            $payments[] = $row;
        }
        
        return $payments;
    } else {
        error_log("SQL Error in getRecentPaymentsWithNames: " . $conn->error);
        return [];
    }
}

$recent_payments = getRecentPaymentsWithNames($conn, 10);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Record Payment - RST Loan System</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <link rel="icon"  href="logo.jpg">

</head>
<body>
    <?php include '../includes/header.php'; ?>
    <?php include '../includes/sidebar.php'; ?>

    <div class="main-content">
        <div class="dashboard-header">
            <h1>Record Payment</h1>
            <p>Encode payment from clients</p>
        </div>

        <div class="dashboard-card">
            <?php if (!empty($error)): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if (!empty($success)): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <form method="post" action="">
                <div class="form-group">
                    <label for="client_name">Client Name *</label>
                    <input type="text" id="client_name" name="client_name" required 
                           placeholder="Start typing client name..." 
                           value="<?php echo htmlspecialchars($selected_client_name); ?>" 
                           autocomplete="off">
                    <div id="client-suggestions" class="autocomplete-suggestions"></div>
                    <small>Type client name and select from suggestions</small>
                </div>
                
                <div class="form-group">
                    <button type="submit" name="find_loans" class="btn btn-secondary">
                        <i class="fas fa-search"></i> Find Client's Active Loans
                    </button>
                </div>
            </form>

            <?php if (!empty($user_loans)): ?>
            <div class="loan-options">
                <h3>Select Loan to Pay:</h3>
                <form method="post" action="">
                    <input type="hidden" name="client_name" value="<?php echo htmlspecialchars($selected_client_name); ?>">
                    
                    <?php foreach ($user_loans as $loan): ?>
                    <div class="loan-option" onclick="selectLoan(<?php echo $loan['loan_id']; ?>)">
                        <input type="radio" name="loan_id" value="<?php echo $loan['loan_id']; ?>" id="loan_<?php echo $loan['loan_id']; ?>" required>
                        <label for="loan_<?php echo $loan['loan_id']; ?>" style="cursor: pointer;">
                            <strong>LA-<?php echo $loan['loan_id']; ?></strong> - 
                            ₱<?php echo number_format($loan['loan_amount'], 2); ?> - 
                            <?php echo $loan['loan_term']; ?> months
                            <div class="loan-details">
                                Paid: <span class="paid-status">₱<?php echo number_format($loan['total_paid'], 2); ?></span> | 
                                Balance: <span class="remaining-balance">₱<?php echo number_format($loan['remaining_balance'], 2); ?></span> | 
                                Requested: <?php echo date('M d, Y', strtotime($loan['date_requested'])); ?>
                            </div>
                        </label>
                    </div>
                    <?php endforeach; ?>
                    
                    <div class="payment-form">
                        <div class="form-group">
                            <label for="amount_paid">Amount Paid (₱)</label>
                            <input type="number" id="amount_paid" name="amount_paid" step="0.01" min="1" required>
                            <small>Maximum: ₱<span id="max_amount">0.00</span></small>
                        </div>
                        
                        <div class="form-group">
                            <label for="payment_method">Payment Method</label>
                            <select id="payment_method" name="payment_method" required>
                                <option value="">Select Method</option>
                                <option value="cash">Cash</option>
                                <option value="gcash">GCash</option>
                                <option value="bank">Bank Transfer</option>
                                <option value="check">Check</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <button type="submit" name="record_payment" class="btn btn-primary">Record Payment</button>
                        </div>
                    </div>
                </form>
            </div>
            <?php elseif ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['client_name'])): ?>
            <div class="alert alert-info">
                No active loans with remaining balance found for Client: <?php echo htmlspecialchars($selected_client_name); ?>.
                The client may not exist or all loans are already fully paid.
            </div>
            <?php endif; ?>
        </div>
        
        <div class="dashboard-card">
            <h2>Recent Payments</h2>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Payment ID</th>
                            <th>Borrower Name</th>
                            <th>Loan ID</th>
                            <th>Amount</th>
                            <th>Date</th>
                            <th>Method</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($recent_payments)): ?>
                            <?php foreach ($recent_payments as $payment): ?>
                            <tr>
                                <td>PY-<?php echo $payment['payment_id']; ?></td>
                                <td>
                                    <?php echo htmlspecialchars($payment['full_name']); ?>
                                    <?php if (!empty($payment['username'])): ?>
                                    <br><small>(@<?php echo htmlspecialchars($payment['username']); ?>)</small>
                                    <?php endif; ?>
                                </td>
                                <td>LA-<?php echo $payment['loan_id']; ?></td>
                                <td>₱<?php echo number_format($payment['amount_paid'], 2); ?></td>
                                <td><?php echo date('M d, Y', strtotime($payment['payment_date'])); ?></td>
                                <td><?php echo ucfirst($payment['payment_method']); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center">No payments found.</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>


    <style>

.dashboard-header {
    background: 
        linear-gradient(135deg, rgba(74, 85, 104, 0.9) 0%, rgba(45, 55, 72, 0.9) 100%),
        url('RST.jpg') center/cover no-repeat;
    color: white;
    padding: 50px 40px;
    border-radius: 20px;
    margin-bottom: 30px;
    position: relative;
    overflow: hidden;
    box-shadow: 0 15px 40px rgba(0, 0, 0, 0.2);
}

.dashboard-header::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="circuit" width="20" height="20" patternUnits="userSpaceOnUse"><path d="M0 10h20M10 0v20" fill="none" stroke="rgba(255,255,255,0.1)" stroke-width="1"/></pattern></defs><rect width="100" height="100" fill="url(%23circuit)"/></svg>');
    opacity: 0.6;
}

.dashboard-header h1 {
    font-size: 2.5rem;
    font-weight: 800;
    margin-bottom: 10px;
    position: relative;
    text-shadow: 0 2px 10px rgba(0, 0, 0, 0.3);
    display: flex;
    align-items: center;
    gap: 15px;
}

.dashboard-header h1::before {
    content: '👨‍💼';
    font-size: 2rem;
}

.dashboard-header p {
    font-size: 1.2rem;
    opacity: 0.9;
    font-weight: 500;
    position: relative;
    text-shadow: 0 1px 5px rgba(0, 0, 0, 0.3);
    margin-left: 55px;
}

/* Alternative background patterns - choose one */
/* Option 1: Office Pattern */
.dashboard-header.office {
    background: 
        linear-gradient(135deg, rgba(74, 85, 104, 0.9) 0%, rgba(45, 55, 72, 0.9) 100%),
        url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" width="60" height="60" viewBox="0 0 60 60"><g fill="none" fill-rule="evenodd"><g fill="%23ffffff" fill-opacity="0.1"><rect width="20" height="20" x="10" y="10"/><rect width="20" height="20" x="30" y="10"/><rect width="20" height="20" x="10" y="30"/><rect width="20" height="20" x="30" y="30"/></g></g></svg>');
}

/* Option 2: Professional Dots */
.dashboard-header.professional {
    background: 
        linear-gradient(135deg, rgba(74, 85, 104, 0.9) 0%, rgba(45, 55, 72, 0.9) 100%),
        radial-gradient(circle at 20% 80%, rgba(255,255,255,0.15) 2px, transparent 2px),
        radial-gradient(circle at 80% 20%, rgba(255,255,255,0.1) 1px, transparent 1px);
    background-size: cover, 50px 50px, 30px 30px;
}

/* Option 3: Grid Pattern */
.dashboard-header.grid {
    background: 
        linear-gradient(135deg, rgba(74, 85, 104, 0.9) 0%, rgba(45, 55, 72, 0.9) 100%),
        linear-gradient(90deg, rgba(255,255,255,0.1) 1px, transparent 1px),
        linear-gradient(180deg, rgba(255,255,255,0.1) 1px, transparent 1px);
    background-size: cover, 20px 20px, 20px 20px;
}

/* Animation for header */
.dashboard-header {
    animation: slideInDown 0.8s ease-out;
}

@keyframes slideInDown {
    from {
        opacity: 0;
        transform: translateY(-30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

/* Hover effect */
.dashboard-header:hover {
    transform: translateY(-5px);
    transition: transform 0.3s ease;
    box-shadow: 0 20px 50px rgba(0, 0, 0, 0.3);
}

/* Responsive Design */
@media (max-width: 768px) {
    .dashboard-header {
        padding: 40px 30px;
        border-radius: 16px;
        text-align: center;
    }
    
    .dashboard-header h1 {
        font-size: 2rem;
        justify-content: center;
    }
    
    .dashboard-header p {
        font-size: 1.1rem;
        margin-left: 0;
        text-align: center;
    }
}

@media (max-width: 480px) {
    .dashboard-header {
        padding: 30px 20px;
        border-radius: 12px;
    }
    
    .dashboard-header h1 {
        font-size: 1.8rem;
        flex-direction: column;
        gap: 10px;
    }
    
    .dashboard-header h1::before {
        font-size: 1.8rem;
    }
    
    .dashboard-header p {
        font-size: 1rem;
    }
}

/* Shine effect on hover */
.dashboard-header::after {
    content: '';
    position: absolute;
    top: -50%;
    left: -50%;
    width: 200%;
    height: 200%;
    background: linear-gradient(45deg, transparent, rgba(255, 255, 255, 0.1), transparent);
    transform: rotate(45deg);
    transition: all 0.6s ease;
    opacity: 0;
}

.dashboard-header:hover::after {
    opacity: 1;
    animation: shine 1.5s ease-in-out;
}

@keyframes shine {
    0% {
        transform: rotate(45deg) translateX(-100%);
    }
    100% {
        transform: rotate(45deg) translateX(100%);
    }
}
.form-group {
    position: relative;
    margin-bottom: 30px;
}

.form-group label {
    display: block;
    margin-bottom: 12px;
    font-weight: 700;
    color: #2d3748;
    font-size: 1rem;
    text-transform: uppercase;
    letter-spacing: 1px;
    position: relative;
    padding-left: 20px;
}

.form-group label::before {
    content: '🔍';
    position: absolute;
    left: 0;
    top: 50%;
    transform: translateY(-50%);
    font-size: 14px;
}

.form-group label::after {
    content: '*';
    color: #ef4444;
    margin-left: 4px;
    font-weight: bold;
}

.form-group input {
    width: 100%;
    padding: 18px 50px 18px 20px;
    border: 2px solid #e2e8f0;
    border-radius: 15px;
    font-size: 1.1rem;
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    background: linear-gradient(135deg, #ffffff 0%, #fafbff 100%);
    box-shadow: 
        0 4px 20px rgba(0, 0, 0, 0.05),
        inset 0 1px 3px rgba(255, 255, 255, 0.8);
    position: relative;
    z-index: 2;
}

.form-group input:focus {
    outline: none;
    border-color: #667eea;
    box-shadow: 
        0 0 0 4px rgba(102, 126, 234, 0.15),
        0 8px 30px rgba(102, 126, 234, 0.2),
        inset 0 1px 3px rgba(255, 255, 255, 0.8);
    transform: translateY(-2px);
    background: linear-gradient(135deg, #ffffff 0%, #f8faff 100%);
}

.form-group input::placeholder {
    color: #a0aec0;
    font-style: italic;
    transition: all 0.3s ease;
}

.form-group input:focus::placeholder {
    color: #cbd5e0;
    transform: translateX(10px);
}

/* Search Icon Inside Input */
.form-group::after {
    content: '👤';
    position: absolute;
    right: 20px;
    top: 50%;
    transform: translateY(10px);
    font-size: 1.2rem;
    opacity: 0.6;
    transition: all 0.3s ease;
    z-index: 3;
    pointer-events: none;
}

.form-group:focus-within::after {
    transform: translateY(8px) scale(1.1);
    opacity: 1;
    color: #667eea;
}

/* Autocomplete Suggestions */
.autocomplete-suggestions {
    position: absolute;
    top: 100%;
    left: 0;
    right: 0;
    background: white;
    border: 2px solid #e2e8f0;
    border-top: none;
    border-radius: 0 0 15px 15px;
    box-shadow: 0 10px 40px rgba(0, 0, 0, 0.15);
    max-height: 200px;
    overflow-y: auto;
    z-index: 1000;
    display: none;
    backdrop-filter: blur(10px);
}

.autocomplete-suggestions.show {
    display: block;
    animation: slideDown 0.3s ease-out;
}

@keyframes slideDown {
    from {
        opacity: 0;
        transform: translateY(-10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.autocomplete-suggestions div {
    padding: 15px 20px;
    cursor: pointer;
    border-bottom: 1px solid #f1f5f9;
    transition: all 0.2s ease;
    display: flex;
    align-items: center;
    gap: 12px;
}

.autocomplete-suggestions div::before {
    content: '👤';
    font-size: 1rem;
    opacity: 0.7;
}

.autocomplete-suggestions div:hover {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    transform: translateX(5px);
}

.autocomplete-suggestions div:hover::before {
    opacity: 1;
    transform: scale(1.1);
}

.autocomplete-suggestions div:last-child {
    border-bottom: none;
}

.autocomplete-suggestions div.active {
    background: linear-gradient(135deg, #4a5568 0%, #2d3748 100%);
    color: white;
}

/* Small Text */
.form-group small {
    display: block;
    margin-top: 8px;
    color: #718096;
    font-size: 0.85rem;
    font-style: italic;
    padding-left: 20px;
    position: relative;
}

.form-group small::before {
    content: '💡';
    position: absolute;
    left: 0;
    top: 0;
}

/* Button Styling */
.btn-secondary {
    background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
    color: white;
    border: none;
    padding: 18px 35px;
    border-radius: 15px;
    font-size: 1.1rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    box-shadow: 
        0 6px 20px rgba(245, 87, 108, 0.3),
        inset 0 1px 0 rgba(255, 255, 255, 0.3);
    position: relative;
    overflow: hidden;
    display: inline-flex;
    align-items: center;
    gap: 12px;
}

.btn-secondary::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
    transition: left 0.6s ease;
}

.btn-secondary:hover::before {
    left: 100%;
}

.btn-secondary:hover {
    transform: translateY(-3px) scale(1.02);
    box-shadow: 
        0 10px 30px rgba(245, 87, 108, 0.4),
        inset 0 1px 0 rgba(255, 255, 255, 0.3);
}

.btn-secondary:active {
    transform: translateY(-1px) scale(1.01);
}

.btn-secondary i {
    font-size: 1.2rem;
    transition: transform 0.3s ease;
}

.btn-secondary:hover i {
    transform: scale(1.2) rotate(5deg);
}

/* Form Container Enhancement */
form {
    background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
    padding: 40px;
    border-radius: 20px;
    border: 1px solid rgba(255, 255, 255, 0.8);
    box-shadow: 
        0 10px 40px rgba(0, 0, 0, 0.08),
        inset 0 1px 0 rgba(255, 255, 255, 0.6);
    backdrop-filter: blur(10px);
    position: relative;
    overflow: hidden;
}

form::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, #667eea, #f093fb, #f5576c);
    border-radius: 20px 20px 0 0;
}

/* Loading Animation */
.btn-secondary.loading {
    pointer-events: none;
    opacity: 0.8;
}

.btn-secondary.loading::after {
    content: '';
    position: absolute;
    top: 50%;
    left: 50%;
    width: 20px;
    height: 20px;
    margin: -10px 0 0 -10px;
    border: 2px solid transparent;
    border-top: 2px solid white;
    border-radius: 50%;
    animation: spin 1s linear infinite;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

/* Responsive Design */
@media (max-width: 768px) {
    form {
        padding: 30px;
    }
    
    .form-group input {
        padding: 16px 45px 16px 16px;
        font-size: 1rem;
    }
    
    .btn-secondary {
        padding: 16px 25px;
        font-size: 1rem;
        width: 100%;
        justify-content: center;
    }
    
    .autocomplete-suggestions div {
        padding: 12px 16px;
    }
}

@media (max-width: 480px) {
    form {
        padding: 25px;
        border-radius: 15px;
    }
    
    .form-group label {
        font-size: 0.9rem;
    }
    
    .form-group input {
        padding: 14px 40px 14px 14px;
    }
    
    .btn-secondary {
        padding: 14px 20px;
    }
}

/* Focus States for Accessibility */
.form-group input:focus,
.btn-secondary:focus {
    outline: 2px solid #667eea;
    outline-offset: 2px;
}

/* Custom Scrollbar for Suggestions */
.autocomplete-suggestions::-webkit-scrollbar {
    width: 6px;
}

.autocomplete-suggestions::-webkit-scrollbar-track {
    background: #f1f5f9;
    border-radius: 3px;
}

.autocomplete-suggestions::-webkit-scrollbar-thumb {
    background: linear-gradient(135deg, #667eea, #764ba2);
    border-radius: 3px;
}

.autocomplete-suggestions::-webkit-scrollbar-thumb:hover {
    background: linear-gradient(135deg, #5a6fd8, #6b46c1);
}


        .loan-options {
            margin-top: 15px;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 5px;
        }
        .loan-option {
            padding: 10px;
            margin: 5px 0;
            border: 1px solid #ddd;
            border-radius: 4px;
            cursor: pointer;
            transition: background 0.3s;
        }
        .loan-option:hover {
            background: #e9ecef;
        }
        .loan-option.selected {
            background: #007bff;
            color: white;
            border-color: #0056b3;
        }
        .payment-form {
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #eee;
        }
        .loan-details {
            font-size: 0.9em;
            color: #666;
            margin-top: 5px;
        }
        .paid-status {
            color: #28a745;
            font-weight: bold;
        }
        .remaining-balance {
            color: #dc3545;
            font-weight: bold;
        }
        
        /* Autocomplete styles */
        .form-group {
            position: relative;
        }
        
        .autocomplete-suggestions {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: white;
            border: 1px solid #4a90e2;
            border-top: none;
            border-radius: 0 0 4px 4px;
            max-height: 200px;
            overflow-y: auto;
            z-index: 1000;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            display: none;
        }
        
        .autocomplete-suggestion {
            padding: 0.75rem;
            cursor: pointer;
            border-bottom: 1px solid #eee;
            transition: background-color 0.2s;
        }
        
        .autocomplete-suggestion:hover {
            background-color: #e3f2fd;
        }
        
        .autocomplete-suggestion:last-child {
            border-bottom: none;
        }
        
        .autocomplete-suggestion.highlighted {
            background-color: #4a90e2;
            color: white;
        }
        
        .loading-suggestion {
            padding: 0.75rem;
            color: #666;
            text-align: center;
            font-style: italic;
        }
        
        .no-suggestions {
            padding: 0.75rem;
            color: #999;
            text-align: center;
            font-style: italic;
        }
    </style>

    <script>
        // Autocomplete functionality
        document.addEventListener('DOMContentLoaded', function() {
            const clientNameInput = document.getElementById('client_name');
            const suggestionsContainer = document.getElementById('client-suggestions');
            let currentFocus = -1;
            let debounceTimer;

            clientNameInput.addEventListener('input', function() {
                clearTimeout(debounceTimer);
                const query = this.value.trim();
                
                if (query.length === 0) {
                    suggestionsContainer.style.display = 'none';
                    return;
                }

                // Show loading
                suggestionsContainer.innerHTML = '<div class="loading-suggestion">Searching clients...</div>';
                suggestionsContainer.style.display = 'block';

                debounceTimer = setTimeout(() => {
                    searchClients(query);
                }, 300); // 300ms debounce
            });

            clientNameInput.addEventListener('keydown', function(e) {
                const suggestions = suggestionsContainer.getElementsByClassName('autocomplete-suggestion');
                
                if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    currentFocus++;
                    addActive(suggestions);
                } else if (e.key === 'ArrowUp') {
                    e.preventDefault();
                    currentFocus--;
                    addActive(suggestions);
                } else if (e.key === 'Enter' && currentFocus > -1) {
                    e.preventDefault();
                    if (suggestions[currentFocus]) {
                        suggestions[currentFocus].click();
                    }
                }
            });

            function addActive(suggestions) {
                if (!suggestions) return false;
                removeActive(suggestions);
                if (currentFocus >= suggestions.length) currentFocus = 0;
                if (currentFocus < 0) currentFocus = suggestions.length - 1;
                suggestions[currentFocus].classList.add('highlighted');
            }

            function removeActive(suggestions) {
                for (let i = 0; i < suggestions.length; i++) {
                    suggestions[i].classList.remove('highlighted');
                }
            }

            function searchClients(query) {
                const xhr = new XMLHttpRequest();
                xhr.open('POST', 'search_clients.php', true);
                xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
                
                xhr.onreadystatechange = function() {
                    if (xhr.readyState === 4 && xhr.status === 200) {
                        const clients = JSON.parse(xhr.responseText);
                        displaySuggestions(clients);
                    }
                };
                
                xhr.send('query=' + encodeURIComponent(query));
            }
            
            function displaySuggestions(clients) {
                suggestionsContainer.innerHTML = '';
                currentFocus = -1;
                
                if (clients.length === 0) {
                    suggestionsContainer.innerHTML = '<div class="no-suggestions">No clients found</div>';
                    suggestionsContainer.style.display = 'block';
                    return;
                }
                
                clients.forEach(client => {
                    const suggestion = document.createElement('div');
                    suggestion.className = 'autocomplete-suggestion';
                    suggestion.innerHTML = `
                        <div style="font-weight: 500;">${client.full_name}</div>
                        <div style="font-size: 0.8rem; color: #666;">ID: ${client.id}</div>
                    `;
                    suggestion.addEventListener('click', function() {
                        clientNameInput.value = client.full_name;
                        suggestionsContainer.style.display = 'none';
                        currentFocus = -1;
                    });
                    suggestionsContainer.appendChild(suggestion);
                });
                
                suggestionsContainer.style.display = 'block';
            }
            
            // Hide suggestions when clicking outside
            document.addEventListener('click', function(e) {
                if (!clientNameInput.contains(e.target) && !suggestionsContainer.contains(e.target)) {
                    suggestionsContainer.style.display = 'none';
                    currentFocus = -1;
                }
            });

            // Show suggestions when focusing on input if there's text
            clientNameInput.addEventListener('focus', function() {
                if (this.value.trim().length > 0) {
                    searchClients(this.value.trim());
                }
            });
        });

        // Loan selection functionality
        function selectLoan(loanId) {
            document.getElementById('loan_' + loanId).checked = true;
            
            // Add visual selection
            const options = document.querySelectorAll('.loan-option');
            options.forEach(option => {
                option.classList.remove('selected');
            });
            document.querySelector(`.loan-option input[value="${loanId}"]`).parentElement.classList.add('selected');
            
            // Update max amount based on selected loan's remaining balance
            const selectedOption = document.querySelector(`.loan-option input[value="${loanId}"]`).parentElement;
            const balanceText = selectedOption.querySelector('.remaining-balance').textContent;
            const balance = parseFloat(balanceText.replace('₱', '').replace(',', ''));
            document.getElementById('max_amount').textContent = balance.toFixed(2);
            
            // Set max attribute on amount input
            document.getElementById('amount_paid').max = balance;
        }
        
        // Initialize max amount when page loads
        document.addEventListener('DOMContentLoaded', function() {
            const firstLoan = document.querySelector('.loan-option');
            if (firstLoan) {
                const balanceText = firstLoan.querySelector('.remaining-balance').textContent;
                const balance = parseFloat(balanceText.replace('₱', '').replace(',', ''));
                document.getElementById('max_amount').textContent = balance.toFixed(2);
                document.getElementById('amount_paid').max = balance;
            }
        });
    </script>
</body>
</html>