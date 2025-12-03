<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'staff') {
    header("HTTP/1.1 403 Forbidden");
    exit();
}

require_once "../config/db_connect.php";
require_once "../config/functions.php";

// Check if client ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("HTTP/1.1 400 Bad Request");
    exit();
}

$client_id = filter_var($_GET['id'], FILTER_SANITIZE_NUMBER_INT);

// Get client details
$sql = "SELECT * FROM users WHERE id = ? AND role = 'employee'";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $client_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo '<div style="text-align: center; padding: 2rem; color: #dc3545;">
            <i class="fas fa-exclamation-triangle fa-2x"></i>
            <p>Client not found</p>
          </div>';
    exit();
}

$client = $result->fetch_assoc();

// Get client's loans
$loans_sql = "SELECT * FROM loans WHERE user_id = ? ORDER BY date_requested DESC";
$loans_stmt = $conn->prepare($loans_sql);
$loans_stmt->bind_param("i", $client_id);
$loans_stmt->execute();
$loans_result = $loans_stmt->get_result();
$loans = [];

while ($row = $loans_result->fetch_assoc()) {
    $loans[] = $row;
}

// Get total paid amount for each loan
function getTotalPaid($loan_id, $conn) {
    $sql = "SELECT SUM(amount_paid) as total_paid FROM payments WHERE loan_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $loan_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    return $row['total_paid'] ? $row['total_paid'] : 0;
}

// Calculate loan statistics
$total_loans = count($loans);
$approved_loans = 0;
$pending_loans = 0;
$rejected_loans = 0;
$paid_loans = 0;
$total_loan_amount = 0;
$total_paid_amount = 0;

foreach ($loans as $loan) {
    $total_loan_amount += $loan['loan_amount'];
    $total_paid = getTotalPaid($loan['loan_id'], $conn);
    $total_paid_amount += $total_paid;
    
    switch ($loan['status']) {
        case 'approved':
            $approved_loans++;
            break;
        case 'pending':
            $pending_loans++;
            break;
        case 'rejected':
            $rejected_loans++;
            break;
        case 'paid':
            $paid_loans++;
            break;
    }
}

// Add audit log
addAuditLog($_SESSION['user_id'], "Viewed client details via modal: " . $client['full_name'], $conn);
?>

<!-- Client Header -->
<div class="client-header">
    <div>
        <h2 style="margin: 0; color: #2c3e50;"><?php echo htmlspecialchars($client['full_name']); ?></h2>
        <p style="margin: 0; color: #7f8c8d;">Client ID: <?php echo $client['id']; ?></p>
    </div>
    <div>
        <a href="edit_client.php?id=<?php echo $client['id']; ?>" class="btn btn-warning btn-sm">
            <i class="fas fa-edit"></i> Edit
        </a>
        <a href="encode_loan.php" class="btn btn-primary btn-sm">
            <i class="fas fa-plus"></i> Encode Loan
        </a>
    </div>
</div>

<!-- Statistics Cards -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-number"><?php echo $total_loans; ?></div>
        <div class="stat-label">Total Loans</div>
    </div>
    <div class="stat-card">
        <div class="stat-number">₱<?php echo number_format($total_loan_amount, 2); ?></div>
        <div class="stat-label">Total Loan Amount</div>
    </div>
    <div class="stat-card">
        <div class="stat-number">₱<?php echo number_format($total_paid_amount, 2); ?></div>
        <div class="stat-label">Total Paid</div>
    </div>
    <div class="stat-card">
        <div class="stat-number"><?php echo $approved_loans; ?></div>
        <div class="stat-label">Approved</div>
    </div>
</div>

<!-- Client Information -->
<div class="info-grid">
    <div class="info-card">
        <h3><i class="fas fa-user-circle"></i> Personal Information</h3>
        <div class="info-item">
            <span class="info-label">Client ID:</span>
            <span class="info-value"><?php echo $client['id']; ?></span>
        </div>
        <div class="info-item">
            <span class="info-label">Full Name:</span>
            <span class="info-value"><?php echo htmlspecialchars($client['full_name']); ?></span>
        </div>
        <div class="info-item">
            <span class="info-label">Username:</span>
            <span class="info-value"><?php echo htmlspecialchars($client['username']); ?></span>
        </div>
        <div class="info-item">
            <span class="info-label">Email:</span>
            <span class="info-value"><?php echo htmlspecialchars($client['email']); ?></span>
        </div>
        <div class="info-item">
            <span class="info-label">Location:</span>
            <span class="info-value"><?php echo htmlspecialchars($client['location']); ?></span>
        </div>
        <div class="info-item">
            <span class="info-label">Status:</span>
            <span class="info-value">
                <span class="status-badge <?php echo $client['status'] == 'active' ? 'status-approved' : 'status-rejected'; ?>">
                    <?php echo ucfirst($client['status']); ?>
                </span>
            </span>
        </div>
    </div>

    <div class="info-card">
        <h3><i class="fas fa-chart-bar"></i> Loan Statistics</h3>
        <div class="info-item">
            <span class="info-label">Total Loans:</span>
            <span class="info-value"><?php echo $total_loans; ?></span>
        </div>
        <div class="info-item">
            <span class="info-label">Approved:</span>
            <span class="info-value"><?php echo $approved_loans; ?></span>
        </div>
        <div class="info-item">
            <span class="info-label">Pending:</span>
            <span class="info-value"><?php echo $pending_loans; ?></span>
        </div>
        <div class="info-item">
            <span class="info-label">Rejected:</span>
            <span class="info-value"><?php echo $rejected_loans; ?></span>
        </div>
        <div class="info-item">
            <span class="info-label">Fully Paid:</span>
            <span class="info-value"><?php echo $paid_loans; ?></span>
        </div>
    </div>
</div>

<!-- Loan History -->
<div style="margin-top: 2rem;">
    <h3 style="margin-bottom: 1rem; color: #2c3e50;">
        <i class="fas fa-history"></i> Loan History
    </h3>
    
    <?php if (!empty($loans)): ?>
        <div class="loans-list">
            <?php foreach ($loans as $loan): ?>
                <?php 
                $total_paid = getTotalPaid($loan['loan_id'], $conn);
                $remaining_balance = $loan['loan_amount'] - $total_paid;
                $payment_progress = ($total_paid / $loan['loan_amount']) * 100;
                ?>
                <div class="loan-item">
                    <div class="loan-header">
                        <div>
                            <strong class="loan-amount">₱<?php echo number_format($loan['loan_amount'], 2); ?></strong>
                            <span class="status-badge <?php 
                                echo $loan['status'] == 'approved' ? 'status-approved' : 
                                     ($loan['status'] == 'rejected' ? 'status-rejected' : 
                                     ($loan['status'] == 'paid' ? 'status-paid' : 'status-pending')); 
                            ?>">
                                <?php echo ucfirst($loan['status']); ?>
                            </span>
                        </div>
                        <div>
                            <small>LA-<?php echo $loan['loan_id']; ?></small>
                        </div>
                    </div>
                    
                    <div class="loan-details">
                        <div class="detail-item">
                            <span class="detail-label">Term</span>
                            <span class="detail-value"><?php echo $loan['loan_term']; ?> months</span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Interest</span>
                            <span class="detail-value"><?php echo $loan['interest_rate']; ?>%</span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Requested</span>
                            <span class="detail-value"><?php echo date('M d, Y', strtotime($loan['date_requested'])); ?></span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Paid</span>
                            <span class="detail-value">₱<?php echo number_format($total_paid, 2); ?></span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Balance</span>
                            <span class="detail-value">₱<?php echo number_format($remaining_balance, 2); ?></span>
                        </div>
                    </div>
                    
                    <?php if ($loan['status'] == 'approved' && $remaining_balance > 0): ?>
                        <div style="margin-top: 0.5rem;">
                            <div class="detail-item">
                                <span class="detail-label">Progress</span>
                                <span class="detail-value"><?php echo number_format($payment_progress, 1); ?>%</span>
                            </div>
                            <div class="progress-bar">
                                <div class="progress-fill" style="width: <?php echo $payment_progress; ?>%"></div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="no-loans">
            <i class="fas fa-file-invoice-dollar"></i>
            <h4>No Loan History</h4>
            <p>This client hasn't applied for any loans yet.</p>
            <a href="encode_loan.php" class="btn btn-primary btn-sm">
                <i class="fas fa-plus"></i> Encode First Loan
            </a>
        </div>
    <?php endif; ?>
</div>



<style>
/* Client Header */
.client-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    padding: 30px 40px;
    border-radius: 20px;
    margin-bottom: 30px;
    box-shadow: 0 15px 40px rgba(102, 126, 234, 0.3);
    position: relative;
    overflow: hidden;
}

.client-header::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="circuit" width="20" height="20" patternUnits="userSpaceOnUse"><path d="M0 10h20M10 0v20" fill="none" stroke="rgba(255,255,255,0.1)" stroke-width="1"/></pattern></defs><rect width="100" height="100" fill="url(%23circuit)"/></svg>');
    opacity: 0.6;
}

.client-header h2 {
    font-size: 2.2rem;
    font-weight: 800;
    color: white;
    text-shadow: 0 2px 10px rgba(0, 0, 0, 0.3);
    margin: 0 0 8px 0 !important;
    position: relative;
    z-index: 2;
}

.client-header p {
    font-size: 1.1rem;
    color: rgba(255, 255, 255, 0.9) !important;
    margin: 0 !important;
    position: relative;
    z-index: 2;
    text-shadow: 0 1px 5px rgba(0, 0, 0, 0.2);
}

.client-header > div:last-child {
    display: flex;
    gap: 15px;
    position: relative;
    z-index: 2;
}

/* Button Styles */
.btn {
    padding: 12px 25px;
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

.btn-warning {
    background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
    color: white;
    box-shadow: 0 4px 15px rgba(245, 87, 108, 0.3);
}

.btn-warning:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 25px rgba(245, 87, 108, 0.4);
}

.btn-primary {
    background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
    color: white;
    box-shadow: 0 4px 15px rgba(79, 172, 254, 0.3);
}

.btn-primary:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 25px rgba(79, 172, 254, 0.4);
}

.btn-sm {
    padding: 10px 20px;
    font-size: 0.9rem;
}

/* Statistics Grid */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.stat-card {
    background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
    padding: 25px;
    border-radius: 16px;
    text-align: center;
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.08);
    border: 1px solid rgba(255, 255, 255, 0.8);
    backdrop-filter: blur(10px);
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
}

.stat-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, #667eea, #764ba2);
    border-radius: 16px 16px 0 0;
}

.stat-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 15px 40px rgba(0, 0, 0, 0.12);
}

.stat-number {
    font-size: 2.2rem;
    font-weight: 800;
    color: #2d3748;
    margin-bottom: 8px;
    background: linear-gradient(135deg, #667eea, #764ba2);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}

.stat-label {
    font-size: 0.9rem;
    color: #718096;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

/* Info Grid */
.info-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 25px;
    margin-bottom: 30px;
}

.info-card {
    background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
    padding: 30px;
    border-radius: 18px;
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.08);
    border: 1px solid rgba(255, 255, 255, 0.8);
    backdrop-filter: blur(10px);
    position: relative;
    overflow: hidden;
}

.info-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, #667eea, #764ba2);
    border-radius: 18px 18px 0 0;
}

.info-card h3 {
    color: #2d3748;
    font-size: 1.3rem;
    font-weight: 700;
    margin-bottom: 20px;
    padding-bottom: 12px;
    border-bottom: 2px solid #f1f5f9;
    display: flex;
    align-items: center;
    gap: 10px;
}

.info-card h3 i {
    color: #667eea;
    font-size: 1.1em;
}

.info-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 12px 0;
    border-bottom: 1px solid #f1f5f9;
    transition: all 0.3s ease;
}

.info-item:hover {
    background: rgba(102, 126, 234, 0.05);
    padding-left: 10px;
    padding-right: 10px;
    border-radius: 8px;
}

.info-item:last-child {
    border-bottom: none;
}

.info-label {
    font-weight: 600;
    color: #4a5568;
    font-size: 0.95rem;
}

.info-value {
    font-weight: 600;
    color: #2d3748;
    font-size: 0.95rem;
}

/* Status Badges */
.status-badge {
    padding: 6px 14px;
    border-radius: 20px;
    font-size: 0.8rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
    position: relative;
    overflow: hidden;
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

.status-approved {
    background: linear-gradient(135deg, #10b981, #059669);
    color: white;
}

.status-rejected {
    background: linear-gradient(135deg, #ef4444, #dc2626);
    color: white;
}

.status-pending {
    background: linear-gradient(135deg, #fbbf24, #f59e0b);
    color: white;
}

.status-paid {
    background: linear-gradient(135deg, #3b82f6, #2563eb);
    color: white;
}

/* Loan History */
.loans-list {
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.loan-item {
    background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
    padding: 25px;
    border-radius: 16px;
    box-shadow: 0 6px 20px rgba(0, 0, 0, 0.08);
    border: 1px solid rgba(255, 255, 255, 0.8);
    backdrop-filter: blur(10px);
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
}

.loan-item::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, #667eea, #764ba2);
    border-radius: 16px 16px 0 0;
}

.loan-item:hover {
    transform: translateY(-3px);
    box-shadow: 0 12px 30px rgba(0, 0, 0, 0.12);
}

.loan-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 15px;
}

.loan-amount {
    font-size: 1.4rem;
    font-weight: 800;
    color: #2d3748;
    background: linear-gradient(135deg, #667eea, #764ba2);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}

.loan-details {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    gap: 15px;
    margin-bottom: 15px;
}

.detail-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 8px 12px;
    background: rgba(102, 126, 234, 0.05);
    border-radius: 8px;
    transition: all 0.3s ease;
}

.detail-item:hover {
    background: rgba(102, 126, 234, 0.1);
    transform: translateX(5px);
}

.detail-label {
    font-weight: 600;
    color: #4a5568;
    font-size: 0.85rem;
    text-transform: uppercase;
    letter-spacing: 0.3px;
}

.detail-value {
    font-weight: 700;
    color: #2d3748;
    font-size: 0.9rem;
}

/* Progress Bar */
.progress-bar {
    width: 100%;
    height: 8px;
    background: #e2e8f0;
    border-radius: 10px;
    overflow: hidden;
    margin-top: 8px;
}

.progress-fill {
    height: 100%;
    background: linear-gradient(90deg, #10b981, #34d399);
    border-radius: 10px;
    transition: width 0.8s ease;
    position: relative;
    overflow: hidden;
}

.progress-fill::after {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.4), transparent);
    animation: shimmer 2s infinite;
}

@keyframes shimmer {
    0% { left: -100%; }
    100% { left: 100%; }
}

/* No Loans State */
.no-loans {
    text-align: center;
    padding: 60px 40px;
    background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
    border-radius: 18px;
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.08);
    border: 2px dashed #e2e8f0;
}

.no-loans i {
    font-size: 4rem;
    color: #cbd5e0;
    margin-bottom: 20px;
}

.no-loans h4 {
    color: #4a5568;
    font-size: 1.5rem;
    margin-bottom: 10px;
}

.no-loans p {
    color: #718096;
    margin-bottom: 25px;
}

/* Responsive Design */
@media (max-width: 768px) {
    .client-header {
        flex-direction: column;
        gap: 20px;
        text-align: center;
        padding: 25px 30px;
    }
    
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .info-grid {
        grid-template-columns: 1fr;
    }
    
    .loan-details {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .loan-header {
        flex-direction: column;
        gap: 10px;
        align-items: flex-start;
    }
}

@media (max-width: 480px) {
    .client-header {
        padding: 20px;
    }
    
    .client-header h2 {
        font-size: 1.8rem;
    }
    
    .stats-grid {
        grid-template-columns: 1fr;
    }
    
    .loan-details {
        grid-template-columns: 1fr;
    }
    
    .btn {
        width: 100%;
        justify-content: center;
    }
    
    .client-header > div:last-child {
        flex-direction: column;
        width: 100%;
    }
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

.client-header,
.stats-grid,
.info-grid,
.loan-item {
    animation: fadeInUp 0.6s ease-out;
}

/* Stagger animation for loan items */
.loan-item:nth-child(1) { animation-delay: 0.1s; }
.loan-item:nth-child(2) { animation-delay: 0.2s; }
.loan-item:nth-child(3) { animation-delay: 0.3s; }
.loan-item:nth-child(4) { animation-delay: 0.4s; }
</style>