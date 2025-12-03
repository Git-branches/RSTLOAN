<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'staff') {
    header("HTTP/1.1 403 Forbidden");
    exit();
}

require_once "../config/db_connect.php";
require_once "../config/functions.php";

// Check if loan ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("HTTP/1.1 400 Bad Request");
    exit();
}

$loan_id = filter_var($_GET['id'], FILTER_SANITIZE_NUMBER_INT);

// Get loan details with client information
$sql = "SELECT l.*, u.full_name, u.email, u.location 
        FROM loans l 
        JOIN users u ON l.user_id = u.id 
        WHERE l.loan_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $loan_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo '<div style="text-align: center; padding: 2rem; color: #dc3545;">
            <i class="fas fa-exclamation-triangle fa-2x"></i>
            <p>Loan not found</p>
          </div>';
    exit();
}

$loan = $result->fetch_assoc();

// Get payment history for this loan
$payments_sql = "SELECT * FROM payments WHERE loan_id = ? ORDER BY payment_date DESC";
$payments_stmt = $conn->prepare($payments_sql);
$payments_stmt->bind_param("i", $loan_id);
$payments_stmt->execute();
$payments_result = $payments_stmt->get_result();
$payments = [];

while ($row = $payments_result->fetch_assoc()) {
    $payments[] = $row;
}

// Calculate total paid and remaining balance
$total_paid = 0;
foreach ($payments as $payment) {
    $total_paid += $payment['amount_paid'];
}

$remaining_balance = $loan['loan_amount'] - $total_paid;
$payment_progress = $loan['loan_amount'] > 0 ? ($total_paid / $loan['loan_amount']) * 100 : 0;

// Add audit log
addAuditLog($_SESSION['user_id'], "Viewed loan details via modal: LA-" . $loan_id, $conn);
?>

<!-- Loan Header -->
<div style="margin-bottom: 2rem;">
    <h2 style="margin: 0; color: #2c3e50;">Loan Application LA-<?php echo $loan['loan_id']; ?></h2>
    <p style="margin: 0; color: #7f8c8d;">Client: <?php echo htmlspecialchars($loan['full_name']); ?></p>
</div>

<!-- Loan Details Grid -->
<div class="loan-details-grid">
    <div class="detail-card">
        <h3><i class="fas fa-info-circle"></i> Loan Information</h3>
        <div class="detail-item">
            <span class="detail-label">Loan ID:</span>
            <span class="detail-value">LA-<?php echo $loan['loan_id']; ?></span>
        </div>
        <div class="detail-item">
            <span class="detail-label">Amount:</span>
            <span class="detail-value">₱<?php echo number_format($loan['loan_amount'], 2); ?></span>
        </div>
        <div class="detail-item">
            <span class="detail-label">Term:</span>
            <span class="detail-value"><?php echo $loan['loan_term']; ?> months</span>
        </div>
        <div class="detail-item">
            <span class="detail-label">Interest Rate:</span>
            <span class="detail-value"><?php echo $loan['interest_rate']; ?>%</span>
        </div>
        <div class="detail-item">
            <span class="detail-label">Status:</span>
            <span class="detail-value">
                <span class="status-badge <?php 
                    echo $loan['status'] == 'approved' ? 'status-approved' : 
                         ($loan['status'] == 'rejected' ? 'status-rejected' : 
                         ($loan['status'] == 'paid' ? 'status-paid' : 'status-pending')); 
                ?>">
                    <?php echo ucfirst($loan['status']); ?>
                </span>
            </span>
        </div>
    </div>

    <div class="detail-card">
        <h3><i class="fas fa-user"></i> Client Information</h3>
        <div class="detail-item">
            <span class="detail-label">Client Name:</span>
            <span class="detail-value"><?php echo htmlspecialchars($loan['full_name']); ?></span>
        </div>
        <div class="detail-item">
            <span class="detail-label">Email:</span>
            <span class="detail-value"><?php echo htmlspecialchars($loan['email']); ?></span>
        </div>
        <div class="detail-item">
            <span class="detail-label">Location:</span>
            <span class="detail-value"><?php echo htmlspecialchars($loan['location']); ?></span>
        </div>
    </div>

    <div class="detail-card">
        <h3><i class="fas fa-chart-line"></i> Payment Summary</h3>
        <div class="detail-item">
            <span class="detail-label">Total Amount:</span>
            <span class="detail-value">₱<?php echo number_format($loan['loan_amount'], 2); ?></span>
        </div>
        <div class="detail-item">
            <span class="detail-label">Total Paid:</span>
            <span class="detail-value">₱<?php echo number_format($total_paid, 2); ?></span>
        </div>
        <div class="detail-item">
            <span class="detail-label">Remaining Balance:</span>
            <span class="detail-value">₱<?php echo number_format($remaining_balance, 2); ?></span>
        </div>
        <div class="detail-item">
            <span class="detail-label">Progress:</span>
            <span class="detail-value"><?php echo number_format($payment_progress, 1); ?>%</span>
        </div>
    </div>
</div>

<!-- Progress Bar -->
<?php if ($loan['status'] == 'approved' && $remaining_balance > 0): ?>
<div style="margin: 1rem 0; padding: 1rem; background: #f8f9fa; border-radius: 6px;">
    <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem;">
        <span style="font-weight: 500; color: #7f8c8d;">Payment Progress</span>
        <span style="color: #2c3e50; font-weight: 500;"><?php echo number_format($payment_progress, 1); ?>%</span>
    </div>
    <div style="height: 8px; background: #e9ecef; border-radius: 4px; overflow: hidden;">
        <div style="height: 100%; background: #28a745; border-radius: 4px; width: <?php echo $payment_progress; ?>%;"></div>
    </div>
</div>
<?php endif; ?>

<!-- Payment History -->
<div class="payment-history">
    <h3 style="margin-bottom: 1rem; color: #2c3e50;">
        <i class="fas fa-receipt"></i> Payment History
    </h3>
    
    <?php if (!empty($payments)): ?>
        <?php foreach ($payments as $payment): ?>
            <div class="payment-item">
                <div class="payment-header">
                    <div>
                        <strong class="payment-amount">₱<?php echo number_format($payment['amount_paid'], 2); ?></strong>
                    </div>
                    <div>
                        <small>PY-<?php echo $payment['payment_id']; ?></small>
                    </div>
                </div>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 1rem; font-size: 0.9rem;">
                    <div>
                        <span style="color: #7f8c8d; font-size: 0.8rem;">Date:</span><br>
                        <span style="color: #2c3e50; font-weight: 500;"><?php echo date('M d, Y', strtotime($payment['payment_date'])); ?></span>
                    </div>
                    <div>
                        <span style="color: #7f8c8d; font-size: 0.8rem;">Method:</span><br>
                        <span style="color: #2c3e50; font-weight: 500;"><?php echo ucfirst($payment['payment_method']); ?></span>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="no-payments">
            <i class="fas fa-money-bill-wave"></i>
            <h4>No Payments Yet</h4>
            <p>No payments have been recorded for this loan.</p>
            <a href="encode_payment.php" class="btn btn-primary btn-sm">
                <i class="fas fa-plus"></i> Record Payment
            </a>
        </div>
    <?php endif; ?>
</div>

<!-- Action Buttons -->
<div style="margin-top: 2rem; padding-top: 1rem; border-top: 1px solid #dee2e6; display: flex; gap: 0.5rem; justify-content: flex-end;">
    <a href="encode_payment.php" class="btn btn-primary">
        <i class="fas fa-money-bill-wave"></i> Record Payment
    </a>
    <button class="btn btn-secondary" onclick="document.getElementById('loanModal').style.display='none'">
        <i class="fas fa-times"></i> Close
    </button>
</div>