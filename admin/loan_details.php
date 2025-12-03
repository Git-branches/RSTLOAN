<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

require_once "../config/db_connect.php";
require_once "../config/functions.php";

// Check if loan ID is provided
if (!isset($_GET['id'])) {
    header("Location: loan_monitoring.php");
    exit();
}

$loan_id = $_GET['id'];

// Get loan details
$loan = getLoanDetails($loan_id, $conn);
if (!$loan) {
    $_SESSION['error'] = "Loan not found.";
    header("Location: loan_monitoring.php");
    exit();
}

// Get payments for this loan
$payments = getLoanPayments($loan_id, $conn);

// Calculate total paid
$total_paid = 0;
foreach ($payments as $payment) {
    $total_paid += $payment['amount_paid'];
}

// Calculate remaining balance
$remaining_balance = $loan['loan_amount'] - $total_paid;

// Add audit log
addAuditLog($_SESSION['user_id'], "Viewed loan details: LA-$loan_id", $conn);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Loan Details - RST Loan System</title>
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
            <h1>Loan Details</h1>
            <p>Details for Loan Application LA-<?php echo $loan_id; ?></p>
        </div>

        <div class="dashboard-grid">
            <div class="dashboard-card">
                <h2>Loan Information</h2>
                <div class="loan-details">
                    <div class="detail-row">
                        <span class="detail-label">Loan ID:</span>
                        <span class="detail-value">LA-<?php echo $loan['loan_id']; ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Borrower:</span>
                        <span class="detail-value"><?php echo $loan['full_name']; ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Email:</span>
                        <span class="detail-value"><?php echo $loan['email']; ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Contact#:</span>
                        <span class="detail-value"><?php echo $loan['contact_number']; ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Location:</span>
                        <span class="detail-value"><?php echo $loan['location']; ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Loan Amount:</span>
                        <span class="detail-value">₱<?php echo number_format($loan['loan_amount'], 2); ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Loan Term:</span>
                        <span class="detail-value"><?php echo $loan['loan_term']; ?> months</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Status:</span>
                        <span class="detail-value">
                            <?php 
                            $status_class = '';
                            switch($loan['status']) {
                                case 'approved': $status_class = 'status-approved'; break;
                                case 'rejected': $status_class = 'status-rejected'; break;
                                case 'paid': $status_class = 'status-paid'; break;
                                default: $status_class = 'status-pending';
                            }
                            ?>
                            <span class="status-badge <?php echo $status_class; ?>">
                                <?php echo ucfirst($loan['status']); ?>
                            </span>
                        </span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Application Date:</span>
                        <span class="detail-value"><?php echo date('M d, Y', strtotime($loan['date_requested'])); ?></span>
                    </div>
                    <?php if ($loan['date_approved']): ?>
                    <div class="detail-row">
                        <span class="detail-label">Approval Date:</span>
                        <span class="detail-value"><?php echo date('M d, Y', strtotime($loan['date_approved'])); ?></span>
                    </div>
                    <?php endif; ?>
                </div>

                <?php if ($loan['status'] == 'pending'): ?>
                <div class="action-buttons" style="margin-top: 20px;">
                    <a href="process_loan.php?action=approve&id=<?php echo $loan['loan_id']; ?>" class="btn btn-success" onclick="return confirm('Are you sure you want to approve this loan?')">Approve Loan</a>
                    <a href="process_loan.php?action=reject&id=<?php echo $loan['loan_id']; ?>" class="btn btn-danger" onclick="return confirm('Are you sure you want to reject this loan?')">Reject Loan</a>
                </div>
                <?php endif; ?>
            </div>

            <div class="dashboard-card">
                <h2>Payment Summary</h2>
                <div class="payment-summary">
                    <div class="summary-row">
                        <span class="summary-label">Total Loan Amount:</span>
                        <span class="summary-value">₱<?php echo number_format($loan['loan_amount'], 2); ?></span>
                    </div>
                    <div class="summary-row">
                        <span class="summary-label">Total Paid:</span>
                        <span class="summary-value">₱<?php echo number_format($total_paid, 2); ?></span>
                    </div>
                    <div class="summary-row">
                        <span class="summary-label">Remaining Balance:</span>
                        <span class="summary-value">₱<?php echo number_format($remaining_balance, 2); ?></span>
                    </div>
                </div>

                <h3 style="margin-top: 20px;">Payment History</h3>
                <?php if (!empty($payments)): ?>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Payment ID</th>
                                <th>Amount</th>
                                <th>Date</th>
                                <th>Method</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($payments as $payment): ?>
                            <tr>
                                <td>PY-<?php echo $payment['payment_id']; ?></td>
                                <td>₱<?php echo number_format($payment['amount_paid'], 2); ?></td>
                                <td><?php echo date('M d, Y', strtotime($payment['payment_date'])); ?></td>
                                <td><?php echo ucfirst($payment['payment_method']); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <p>No payments recorded for this loan.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="../assets/js/script.js"></script>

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

        .quick-actions {
    margin: 30px 0;
}

.quick-actions h2 {
    font-size: 1.5rem;
    font-weight: 600;
    color: #2c3e50;
    margin-bottom: 20px;
    padding-bottom: 10px;
    border-bottom: 2px solid #f8f9fa;
    position: relative;
}


.dashboard-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 30px;
    margin: 30px 0;
}

.dashboard-card {
    background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
    border-radius: 20px;
    padding: 35px;
    box-shadow: 
        0 20px 60px rgba(0, 0, 0, 0.08),
        inset 0 1px 0 rgba(255, 255, 255, 0.8);
    border: 1px solid rgba(255, 255, 255, 0.9);
    backdrop-filter: blur(10px);
    position: relative;
    overflow: hidden;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

.dashboard-card:hover {
    transform: translateY(-5px);
    box-shadow: 
        0 25px 80px rgba(0, 0, 0, 0.12),
        inset 0 1px 0 rgba(255, 255, 255, 0.8);
}

.dashboard-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, #667eea, #764ba2, #f093fb);
    border-radius: 20px 20px 0 0;
}

.dashboard-card h2 {
    color: #2d3748;
    font-size: 1.5rem;
    font-weight: 700;
    margin-bottom: 25px;
    padding-bottom: 15px;
    border-bottom: 2px solid #f1f5f9;
    position: relative;
    display: flex;
    align-items: center;
    gap: 12px;
}

.dashboard-card h2::before {
    content: '📄';
    font-size: 1.3em;
}

.dashboard-card h2::after {
    content: '';
    position: absolute;
    bottom: -2px;
    left: 0;
    width: 60px;
    height: 2px;
    background: linear-gradient(90deg, #667eea, #764ba2);
    border-radius: 2px;
}

.dashboard-card h3 {
    color: #2d3748;
    font-size: 1.3rem;
    font-weight: 600;
    margin: 25px 0 20px 0;
    padding-bottom: 12px;
    border-bottom: 2px solid #f1f5f9;
    position: relative;
    display: flex;
    align-items: center;
    gap: 10px;
}

.dashboard-card h3::before {
    content: '💰';
    font-size: 1.1em;
}

.dashboard-card h3::after {
    content: '';
    position: absolute;
    bottom: -2px;
    left: 0;
    width: 40px;
    height: 2px;
    background: linear-gradient(90deg, #667eea, #764ba2);
    border-radius: 2px;
}

/* Loan Details Styling */
.loan-details {
    display: flex;
    flex-direction: column;
    gap: 16px;
}

.detail-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 16px 20px;
    background: rgba(255, 255, 255, 0.7);
    border-radius: 14px;
    border: 1px solid rgba(255, 255, 255, 0.8);
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
}

.detail-row::before {
    content: '';
    position: absolute;
    left: 0;
    top: 0;
    bottom: 0;
    width: 3px;
    background: linear-gradient(180deg, #667eea, #764ba2);
    border-radius: 3px 0 0 3px;
    opacity: 0;
    transition: opacity 0.3s ease;
}

.detail-row:hover {
    transform: translateX(5px);
    background: rgba(255, 255, 255, 0.9);
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
}

.detail-row:hover::before {
    opacity: 1;
}

.detail-label {
    font-weight: 600;
    color: #4a5568;
    font-size: 0.95rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    display: flex;
    align-items: center;
    gap: 8px;
}

.detail-label::before {
    content: '•';
    color: #667eea;
    font-size: 1.2rem;
}

.detail-value {
    font-weight: 600;
    color: #2d3748;
    font-size: 1rem;
}

/* Status Badges */
.status-badge {
    padding: 8px 16px;
    border-radius: 20px;
    font-size: 0.85rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
    position: relative;
    overflow: hidden;
    display: inline-block;
    min-width: 80px;
    text-align: center;
}

.status-badge::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: linear-gradient(135deg, rgba(255,255,255,0.2), transparent);
    border-radius: 20px;
}

.status-pending {
    background: linear-gradient(135deg, #fbbf24, #f59e0b);
    color: white;
}

.status-approved {
    background: linear-gradient(135deg, #10b981, #059669);
    color: white;
}

.status-rejected {
    background: linear-gradient(135deg, #ef4444, #dc2626);
    color: white;
}

.status-paid {
    background: linear-gradient(135deg, #3b82f6, #2563eb);
    color: white;
}

/* Payment Summary */
.payment-summary {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    padding: 25px;
    border-radius: 16px;
    margin-bottom: 25px;
    position: relative;
    overflow: hidden;
    box-shadow: 0 8px 32px rgba(102, 126, 234, 0.2);
}

.payment-summary::before {
    content: '';
    position: absolute;
    top: -50%;
    left: -50%;
    width: 200%;
    height: 200%;
    background: radial-gradient(circle, rgba(255,255,255,0.1) 1px, transparent 1px);
    background-size: 20px 20px;
    animation: float 15s linear infinite;
}

@keyframes float {
    0% { transform: translate(0, 0) rotate(0deg); }
    100% { transform: translate(-20px, -20px) rotate(360deg); }
}

.summary-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 14px 0;
    border-bottom: 1px solid rgba(255, 255, 255, 0.2);
    position: relative;
    z-index: 1;
}

.summary-row:last-child {
    border-bottom: none;
    padding-bottom: 0;
}

.summary-row:first-child {
    padding-top: 0;
}

.summary-label {
    color: rgba(255, 255, 255, 0.9);
    font-weight: 500;
    font-size: 0.95rem;
}

.summary-value {
    color: white;
    font-weight: 700;
    font-size: 1.1rem;
    background: linear-gradient(135deg, #fff, #f0f4ff);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}

/* Action Buttons */
.action-buttons {
    display: flex;
    gap: 15px;
    margin-top: 25px;
    padding-top: 20px;
    border-top: 2px solid #f1f5f9;
}

.btn {
    padding: 14px 28px;
    border-radius: 12px;
    text-decoration: none;
    font-weight: 600;
    font-size: 0.95rem;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    display: inline-flex;
    align-items: center;
    gap: 8px;
    border: none;
    cursor: pointer;
    position: relative;
    overflow: hidden;
    flex: 1;
    justify-content: center;
}

.btn::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
    transition: left 0.5s ease;
}

.btn:hover::before {
    left: 100%;
}

.btn-success {
    background: linear-gradient(135deg, #10b981, #059669);
    color: white;
    box-shadow: 0 4px 15px rgba(16, 185, 129, 0.3);
}

.btn-success:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 25px rgba(16, 185, 129, 0.4);
}

.btn-danger {
    background: linear-gradient(135deg, #ef4444, #dc2626);
    color: white;
    box-shadow: 0 4px 15px rgba(239, 68, 68, 0.3);
}

.btn-danger:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 25px rgba(239, 68, 68, 0.4);
}

/* Table Styling */
.table-responsive {
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.08);
    background: white;
    position: relative;
}

.table-responsive::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, #667eea, #764ba2);
}

.data-table {
    width: 100%;
    border-collapse: collapse;
    background: white;
    font-size: 0.9rem;
}

.data-table thead {
    background: linear-gradient(135deg, #4a5568 0%, #2d3748 100%);
}

.data-table th {
    color: white;
    padding: 18px 16px;
    text-align: left;
    font-weight: 700;
    font-size: 0.85rem;
    text-transform: uppercase;
    letter-spacing: 0.8px;
    position: relative;
}

.data-table th::after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 0;
    width: 100%;
    height: 2px;
    background: linear-gradient(90deg, #667eea, #764ba2);
}

.data-table td {
    padding: 16px;
    border-bottom: 1px solid #f1f5f9;
    color: #4a5568;
    font-weight: 500;
    transition: all 0.3s ease;
}

.data-table tr:last-child td {
    border-bottom: none;
}

.data-table tr {
    transition: all 0.3s ease;
    position: relative;
}

.data-table tr::before {
    content: '';
    position: absolute;
    left: 0;
    top: 0;
    bottom: 0;
    width: 3px;
    background: linear-gradient(180deg, #667eea, #764ba2);
    opacity: 0;
    transition: opacity 0.3s ease;
}

.data-table tr:hover::before {
    opacity: 1;
}

.data-table tr:hover td {
    background: linear-gradient(135deg, rgba(102, 126, 234, 0.05) 0%, rgba(118, 75, 162, 0.05) 100%);
    transform: scale(1.02);
    box-shadow: 0 2px 12px rgba(0, 0, 0, 0.1);
}

.data-table tr:nth-child(even) {
    background: #fafbfc;
}

.data-table tr:nth-child(even):hover td {
    background: linear-gradient(135deg, rgba(102, 126, 234, 0.08) 0%, rgba(118, 75, 162, 0.08) 100%);
}

/* No Payments Message */
.dashboard-card p {
    text-align: center;
    color: #718096;
    font-style: italic;
    padding: 40px 20px;
    background: rgba(255, 255, 255, 0.7);
    border-radius: 12px;
    border: 2px dashed #e2e8f0;
    margin: 0;
}

.dashboard-card p::before {
    content: '💸';
    font-size: 2.5rem;
    display: block;
    margin-bottom: 15px;
    opacity: 0.5;
}

/* Custom Scrollbar */
.table-responsive {
    max-height: 400px;
    overflow-y: auto;
}

.table-responsive::-webkit-scrollbar {
    width: 8px;
}

.table-responsive::-webkit-scrollbar-track {
    background: #f1f5f9;
    border-radius: 4px;
}

.table-responsive::-webkit-scrollbar-thumb {
    background: linear-gradient(135deg, #667eea, #764ba2);
    border-radius: 4px;
}

.table-responsive::-webkit-scrollbar-thumb:hover {
    background: linear-gradient(135deg, #5a6fd8, #6b46c1);
}

/* Animation */
@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.dashboard-card {
    animation: fadeInUp 0.6s ease-out;
}

.detail-row:nth-child(1) { animation-delay: 0.1s; }
.detail-row:nth-child(2) { animation-delay: 0.2s; }
.detail-row:nth-child(3) { animation-delay: 0.3s; }
.detail-row:nth-child(4) { animation-delay: 0.4s; }
.detail-row:nth-child(5) { animation-delay: 0.5s; }
.detail-row:nth-child(6) { animation-delay: 0.6s; }
.detail-row:nth-child(7) { animation-delay: 0.7s; }
.detail-row:nth-child(8) { animation-delay: 0.8s; }

/* Responsive Design */
@media (max-width: 1024px) {
    .dashboard-grid {
        grid-template-columns: 1fr;
        gap: 25px;
    }
}

@media (max-width: 768px) {
    .dashboard-card {
        padding: 25px;
        border-radius: 16px;
    }
    
    .dashboard-card h2 {
        font-size: 1.3rem;
        margin-bottom: 20px;
    }
    
    .detail-row {
        padding: 14px 16px;
        flex-direction: column;
        align-items: flex-start;
        gap: 8px;
    }
    
    .detail-row:hover {
        transform: translateX(3px);
    }
    
    .action-buttons {
        flex-direction: column;
    }
    
    .btn {
        width: 100%;
    }
    
    .data-table th,
    .data-table td {
        padding: 14px 12px;
    }
}

@media (max-width: 480px) {
    .dashboard-card {
        padding: 20px;
        border-radius: 12px;
    }
    
    .dashboard-card h2 {
        font-size: 1.2rem;
    }
    
    .dashboard-card h3 {
        font-size: 1.1rem;
    }
    
    .detail-row {
        padding: 12px 14px;
    }
    
    .payment-summary {
        padding: 20px;
    }
    
    .data-table th,
    .data-table td {
        padding: 12px 8px;
        font-size: 0.8rem;
    }
    
    .status-badge {
        padding: 6px 12px;
        font-size: 0.8rem;
    }
}

/* Focus States for Accessibility */
.btn:focus,
.detail-row:focus {
    outline: 2px solid #667eea;
    outline-offset: 2px;
}
    </style>
</body>
</html>