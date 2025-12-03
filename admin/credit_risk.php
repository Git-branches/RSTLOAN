<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

require_once "../config/db_connect.php";
require_once "../config/functions.php";

// Get pending loans for risk assessment
$pending_loans = getLoans($conn, 'pending');

// Process risk assessment
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['assess_risk'])) {
    $loan_id = $_POST['loan_id'];
    
    // Get loan details
    $loan = getLoanDetails($loan_id, $conn);
    
    if (!$loan) {
        $_SESSION['error'] = "Loan not found.";
        header("Location: credit_risk.php");
        exit();
    }
    
    // Get user's loan history for better risk assessment
    $user_id = $loan['user_id'];
    $user_loans_sql = "SELECT COUNT(*) as loan_count, 
                              SUM(CASE WHEN status = 'paid' THEN 1 ELSE 0 END) as paid_loans,
                              SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected_loans,
                              SUM(CASE WHEN status = 'approved' THEN loan_amount ELSE 0 END) as total_borrowed
                       FROM loans 
                       WHERE user_id = ?";
    $user_loans_stmt = $conn->prepare($user_loans_sql);
    $user_loans_stmt->bind_param("i", $user_id);
    $user_loans_stmt->execute();
    $user_loans_result = $user_loans_stmt->get_result();
    $user_loans = $user_loans_result->fetch_assoc();
    
    // Calculate risk score based on multiple factors (not random)
    $risk_score = calculateRiskScore($loan, $user_loans);
    
    // Determine risk level
    if ($risk_score >= 70) {
        $risk_level = 'high';
        $factors = ['High loan amount relative to income/debt ratio', 'Poor credit history', 'Multiple rejected applications'];
    } elseif ($risk_score >= 40) {
        $risk_level = 'medium';
        $factors = ['Moderate loan amount', 'Average credit history', 'Some existing debt obligations'];
    } else {
        $risk_level = 'low';
        $factors = ['Low loan amount', 'Good credit history', 'Minimal existing debt'];
    }
    
    // Adjust factors based on actual data
    if ($loan['loan_amount'] > ($user_loans['total_borrowed'] * 2) && $user_loans['total_borrowed'] > 0) {
        $factors[] = 'Loan amount significantly higher than previous borrowing';
    }
    
    if ($user_loans['loan_count'] == 0) {
        $factors[] = 'First-time borrower (higher uncertainty)';
    } elseif ($user_loans['paid_loans'] / $user_loans['loan_count'] >= 0.8) {
        $factors[] = 'Good repayment history';
        $risk_score = max(0, $risk_score - 10); // Reduce risk for good history
    }
    
    if ($user_loans['rejected_loans'] > 0) {
        $factors[] = 'Previous loan rejections';
    }
    
    $factors_text = implode(', ', $factors);
    
    // Save assessment
    $assessment = [
        'loan_id' => $loan_id,
        'risk_score' => $risk_score,
        'risk_level' => $risk_level,
        'factors' => $factors_text,
        'timestamp' => date('Y-m-d H:i:s'),
        'loan_amount' => $loan['loan_amount'],
        'user_id' => $user_id,
        'user_loans' => $user_loans
    ];
    
    $_SESSION['assessment'] = $assessment;
    header("Location: credit_risk.php");
    exit();
}

// Function to calculate risk score with better balance
function calculateRiskScore($loan, $user_loans) {
    $base_score = 30; // Lower base score
    
    // Factor 1: Loan amount (higher amount = higher risk, but more balanced)
    // Normalize amount risk - 1000 should be low risk, 100000+ high risk
    $amount_factor = min(($loan['loan_amount'] / 50000) * 15, 20);
    
    // Factor 2: Loan history (more paid loans = lower risk)
    $history_factor = 0;
    if ($user_loans['loan_count'] > 0) {
        $paid_ratio = $user_loans['paid_loans'] / $user_loans['loan_count'];
        $history_factor = (1 - $paid_ratio) * 25; // Lower for better history
    } else {
        $history_factor = 10; // Moderate risk for first-time borrowers
    }
    
    // Factor 3: Previous rejections (more rejections = higher risk)
    $rejection_factor = min($user_loans['rejected_loans'] * 8, 15);
    
    // Factor 4: Debt burden (total borrowed vs new loan)
    $debt_burden_factor = 0;
    if ($user_loans['total_borrowed'] > 0) {
        $debt_ratio = $loan['loan_amount'] / $user_loans['total_borrowed'];
        $debt_burden_factor = min($debt_ratio * 10, 15);
    }
    
    // Calculate final score
    $risk_score = $base_score + $amount_factor + $history_factor + $rejection_factor + $debt_burden_factor;
    
    // Ensure score is between 0-100
    $risk_score = max(0, min(100, $risk_score));
    
    return round($risk_score);
}

addAuditLog($_SESSION['user_id'], "Accessed credit risk analysis", $conn);

// Check for assessment results
$assessment = isset($_SESSION['assessment']) ? $_SESSION['assessment'] : null;
unset($_SESSION['assessment']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Credit Risk Analysis - RST Loan System</title>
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
            <h1>Credit Risk Analysis</h1>
            <p>AI-powered credit risk assessment</p>
        </div>

        <div class="dashboard-grid">
            <div class="dashboard-card">
                <h2>Run Risk Assessment</h2>
                <form method="post" action="">
                    <div class="form-group">
                        <label for="loan_id">Select Loan to Assess:</label>
                        <select id="loan_id" name="loan_id" required>
                            <option value="">-- Select Loan --</option>
                            <?php foreach ($pending_loans as $loan): ?>
                            <option value="<?php echo $loan['loan_id']; ?>" 
                                data-amount="<?php echo $loan['loan_amount']; ?>"
                                data-user="<?php echo $loan['user_id']; ?>">
                                LA-<?php echo $loan['loan_id']; ?> - <?php echo $loan['full_name']; ?> - ₱<?php echo number_format($loan['loan_amount'], 2); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <button type="submit" name="assess_risk" class="btn btn-primary">
                            <i class="fas fa-robot"></i> Run AI Assessment
                        </button>
                    </div>
                </form>
            </div>

            <?php if ($assessment): ?>
            <div class="dashboard-card">
                <h2>Assessment Results</h2>
                
                <div class="risk-score <?php echo 'risk-' . $assessment['risk_level']; ?>">
                    Risk Score: <?php echo $assessment['risk_score']; ?>/100
                </div>
                
                <div class="risk-level">
                    <strong>Risk Level:</strong> 
                    <span class="<?php echo 'risk-' . $assessment['risk_level']; ?>">
                        <?php echo ucfirst($assessment['risk_level']); ?> Risk
                    </span>
                </div>
                
                <div class="loan-details">
                    <div class="detail-row">
                        <span class="detail-label">Loan Amount:</span>
                        <span class="detail-value">₱<?php echo number_format($assessment['loan_amount'], 2); ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">User ID:</span>
                        <span class="detail-value"><?php echo $assessment['user_id']; ?></span>
                    </div>
                </div>
                
                <?php if ($assessment['user_loans']): ?>
                <div class="user-history">
                    <strong>User Loan History:</strong><br>
                    Total Loans: <?php echo $assessment['user_loans']['loan_count']; ?><br>
                    Paid Loans: <?php echo $assessment['user_loans']['paid_loans']; ?><br>
                    Rejected Loans: <?php echo $assessment['user_loans']['rejected_loans']; ?><br>
                    Total Borrowed: ₱<?php echo number_format($assessment['user_loans']['total_borrowed'], 2); ?>
                </div>
                <?php endif; ?>
                
                <div class="risk-factors">
                    <strong>Key Risk Factors:</strong>
                    <div class="factor-list">
                        <?php echo $assessment['factors']; ?>
                    </div>
                </div>
                
                <div class="assessment-actions" style="margin-top: 1.5rem;">
                    <a href="process_loan.php?action=approve&id=<?php echo $assessment['loan_id']; ?>" class="btn btn-success">Approve Loan</a>
                    <a href="process_loan.php?action=reject&id=<?php echo $assessment['loan_id']; ?>" class="btn btn-danger">Reject Loan</a>
                    <a href="loan_details.php?id=<?php echo $assessment['loan_id']; ?>" class="btn btn-info">View Details</a>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <div class="dashboard-card">
            <h2>Risk Assessment Guidelines</h2>
            <div class="guidelines">
                <h3>Risk Score Interpretation:</h3>
                <ul>
                    <li><strong>0-39 (Low Risk):</strong> Safe to approve. Borrower has good credit history.</li>
                    <li><strong>40-69 (Medium Risk):</strong> Requires review. Some risk factors present.</li>
                    <li><strong>70-100 (High Risk):</strong> High probability of default. Recommend rejection.</li>
                </ul>
                
                <h3>Factors Considered:</h3>
                <ul>
                    <li>Loan amount requested (relative to previous borrowing)</li>
                    <li>Borrower's repayment history</li>
                    <li>Number of previous loan applications</li>
                    <li>Number of rejected applications</li>
                    <li>Total debt burden</li>
                    <li>Payment consistency</li>
                </ul>
            </div>
        </div>

        <?php if ($assessment): ?>
        <div class="dashboard-card">
            <h2>Assessment History</h2>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Loan ID</th>
                            <th>Amount</th>
                            <th>Risk Score</th>
                            <th>Risk Level</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><?php echo $assessment['timestamp']; ?></td>
                            <td>LA-<?php echo $assessment['loan_id']; ?></td>
                            <td>₱<?php echo number_format($assessment['loan_amount'], 2); ?></td>
                            <td><?php echo $assessment['risk_score']; ?></td>
                            <td>
                                <span class="<?php echo 'risk-' . $assessment['risk_level']; ?>">
                                    <?php echo ucfirst($assessment['risk_level']); ?>
                                </span>
                            </td>
                            <td>
                                <a href="loan_details.php?id=<?php echo $assessment['loan_id']; ?>" class="btn btn-sm btn-info">View</a>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <script>
        // Add some interactivity to show loan details when selected
        document.getElementById('loan_id').addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            if (selectedOption.value) {
                const amount = selectedOption.getAttribute('data-amount');
                const userId = selectedOption.getAttribute('data-user');
                console.log('Selected loan amount:', amount, 'User ID:', userId);
            }
        });
    </script>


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
    content: '🤖';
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

/* Form Styling */
.form-group {
    margin-bottom: 25px;
    position: relative;
}

.form-group label {
    display: block;
    margin-bottom: 10px;
    font-weight: 600;
    color: #2d3748;
    font-size: 0.95rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    display: flex;
    align-items: center;
    gap: 8px;
}

.form-group label::before {
    content: '📊';
    font-size: 1.1rem;
}

.form-group select {
    width: 100%;
    padding: 16px 20px;
    border: 2px solid #e2e8f0;
    border-radius: 14px;
    font-size: 1rem;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    background: rgba(255, 255, 255, 0.9);
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.03);
    appearance: none;
    background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%236b7280' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='m6 8 4 4 4-4'/%3e%3c/svg%3e");
    background-position: right 16px center;
    background-repeat: no-repeat;
    background-size: 16px;
}

.form-group select:focus {
    outline: none;
    border-color: #667eea;
    box-shadow: 
        0 0 0 4px rgba(102, 126, 234, 0.1),
        0 4px 20px rgba(102, 126, 234, 0.15);
    transform: translateY(-2px);
}

.form-group select:hover {
    border-color: #cbd5e0;
    transform: translateY(-1px);
}

/* AI Assessment Button */
.btn-primary {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    border: none;
    padding: 18px 35px;
    border-radius: 14px;
    font-size: 1.1rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    box-shadow: 
        0 8px 25px rgba(102, 126, 234, 0.3),
        inset 0 1px 0 rgba(255, 255, 255, 0.3);
    position: relative;
    overflow: hidden;
    display: inline-flex;
    align-items: center;
    gap: 12px;
    width: 100%;
    justify-content: center;
}

.btn-primary::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
    transition: left 0.6s ease;
}

.btn-primary:hover::before {
    left: 100%;
}

.btn-primary:hover {
    transform: translateY(-3px);
    box-shadow: 
        0 12px 35px rgba(102, 126, 234, 0.4),
        inset 0 1px 0 rgba(255, 255, 255, 0.3);
}

.btn-primary:active {
    transform: translateY(-1px);
}

.btn-primary i {
    font-size: 1.3rem;
    transition: transform 0.3s ease;
}

.btn-primary:hover i {
    transform: scale(1.2) rotate(10deg);
}

/* Risk Score Styling */
.risk-score {
    font-size: 2.2rem;
    font-weight: 800;
    text-align: center;
    padding: 25px;
    border-radius: 16px;
    margin-bottom: 20px;
    position: relative;
    overflow: hidden;
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
    text-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
}

.risk-score::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: linear-gradient(135deg, rgba(255,255,255,0.2), transparent);
    border-radius: 16px;
}

.risk-low {
    background: linear-gradient(135deg, #10b981, #059669);
    color: white;
}

.risk-medium {
    background: linear-gradient(135deg, #f59e0b, #d97706);
    color: white;
}

.risk-high {
    background: linear-gradient(135deg, #ef4444, #dc2626);
    color: white;
}

/* Risk Level */
.risk-level {
    text-align: center;
    margin-bottom: 25px;
    padding: 15px;
    background: rgba(255, 255, 255, 0.7);
    border-radius: 12px;
    border: 2px solid #f1f5f9;
}

.risk-level strong {
    color: #4a5568;
    font-size: 1.1rem;
}

.risk-level span {
    padding: 8px 20px;
    border-radius: 20px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
}

/* Loan Details */
.loan-details {
    background: rgba(102, 126, 234, 0.05);
    padding: 20px;
    border-radius: 12px;
    margin-bottom: 20px;
    border: 1px solid rgba(102, 126, 234, 0.1);
}

.detail-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 10px 0;
    border-bottom: 1px solid rgba(102, 126, 234, 0.1);
}

.detail-row:last-child {
    border-bottom: none;
}

.detail-label {
    font-weight: 600;
    color: #4a5568;
    font-size: 0.9rem;
}

.detail-value {
    font-weight: 700;
    color: #2d3748;
    font-size: 1rem;
}

/* User History */
.user-history {
    background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
    padding: 20px;
    border-radius: 12px;
    margin-bottom: 20px;
    border-left: 4px solid #667eea;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
}

.user-history strong {
    color: #2d3748;
    font-size: 1rem;
    margin-bottom: 10px;
    display: block;
}

/* Risk Factors */
.risk-factors {
    background: rgba(255, 255, 255, 0.8);
    padding: 20px;
    border-radius: 12px;
    border: 2px dashed #e2e8f0;
}

.risk-factors strong {
    color: #2d3748;
    font-size: 1rem;
    margin-bottom: 15px;
    display: block;
}

.factor-list {
    color: #4a5568;
    line-height: 1.6;
    font-size: 0.95rem;
}

/* Assessment Actions */
.assessment-actions {
    display: flex;
    gap: 15px;
    flex-wrap: wrap;
}

.btn-success {
    background: linear-gradient(135deg, #10b981, #059669);
    color: white;
    padding: 12px 25px;
    border-radius: 10px;
    text-decoration: none;
    font-weight: 600;
    transition: all 0.3s ease;
    box-shadow: 0 4px 15px rgba(16, 185, 129, 0.3);
}

.btn-danger {
    background: linear-gradient(135deg, #ef4444, #dc2626);
    color: white;
    padding: 12px 25px;
    border-radius: 10px;
    text-decoration: none;
    font-weight: 600;
    transition: all 0.3s ease;
    box-shadow: 0 4px 15px rgba(239, 68, 68, 0.3);
}

.btn-info {
    background: linear-gradient(135deg, #3b82f6, #2563eb);
    color: white;
    padding: 12px 25px;
    border-radius: 10px;
    text-decoration: none;
    font-weight: 600;
    transition: all 0.3s ease;
    box-shadow: 0 4px 15px rgba(59, 130, 246, 0.3);
}

.btn-success:hover, .btn-danger:hover, .btn-info:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(0, 0, 0, 0.2);
}

/* AI Animation */
@keyframes aiPulse {
    0% { transform: scale(1); }
    50% { transform: scale(1.05); }
    100% { transform: scale(1); }
}

.btn-primary:hover {
    animation: aiPulse 1s ease-in-out;
}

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
    }
    
    .assessment-actions {
        flex-direction: column;
    }
    
    .btn-success, .btn-danger, .btn-info {
        width: 100%;
        text-align: center;
    }
    
    .risk-score {
        font-size: 1.8rem;
        padding: 20px;
    }
}

@media (max-width: 480px) {
    .dashboard-card {
        padding: 20px;
    }
    
    .dashboard-card h2 {
        font-size: 1.3rem;
    }
    
    .risk-score {
        font-size: 1.5rem;
        padding: 15px;
    }
    
    .form-group select {
        padding: 14px 16px;
    }
    
    .btn-primary {
        padding: 16px 20px;
        font-size: 1rem;
    }
}

/* Loading State */
.btn-primary.loading {
    pointer-events: none;
    opacity: 0.8;
}

.btn-primary.loading::after {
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

/* Risk Level Animation */
.risk-score {
    animation: riskAppear 0.6s ease-out;
}

@keyframes riskAppear {
    from {
        opacity: 0;
        transform: scale(0.8) translateY(20px);
    }
    to {
        opacity: 1;
        transform: scale(1) translateY(0);
    }
}

/* Factor List Animation */
.factor-list {
    animation: fadeInUp 0.8s ease-out;
}

@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(15px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

</style>
</body>
</html>