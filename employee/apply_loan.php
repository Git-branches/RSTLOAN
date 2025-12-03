<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'employee') {
    header("Location: ../auth/login.php");
    exit();
}

require_once "../config/db_connect.php";
require_once "../config/functions.php";

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $loan_amount = filter_var($_POST['loan_amount'], FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
    $loan_term = filter_var($_POST['loan_term'], FILTER_SANITIZE_NUMBER_INT);
    
    if ($loan_amount > 0 && $loan_term > 0) {
        $loan_id = createLoanApplication($_SESSION['user_id'], $loan_amount, $loan_term, $conn);
        
        if ($loan_id) {
            $success = "Loan application submitted successfully! Your application ID is LA-" . $loan_id;
            addAuditLog($_SESSION['user_id'], "Applied for loan: LA-" . $loan_id, $conn);
        } else {
            $error = "Error submitting loan application. Please try again.";
        }
    } else {
        $error = "Please enter valid loan amount and term.";
    }
}

// Function to generate payment schedule
function generatePaymentSchedule($loan_amount, $term_months, $interest_rate = 10) {
    $monthly_interest = $interest_rate / 100 / 12;
    $monthly_payment = $loan_amount * ($monthly_interest * pow(1 + $monthly_interest, $term_months)) / 
                       (pow(1 + $monthly_interest, $term_months) - 1);
    
    $balance = $loan_amount;
    $schedule = [];
    $current_date = new DateTime();
    
    for ($i = 1; $i <= $term_months; $i++) {
        $interest = $balance * $monthly_interest;
        $principal = $monthly_payment - $interest;
        $balance -= $principal;
        
        if ($balance < 0) $balance = 0;
        
        // Calculate due date (current date + i months)
        $due_date = clone $current_date;
        $due_date->modify("+$i months");
        
        $schedule[] = [
            'month' => $i,
            'due_date' => $due_date->format('M d, Y'),
            'payment' => round($monthly_payment, 2),
            'principal' => round($principal, 2),
            'interest' => round($interest, 2),
            'balance' => round($balance, 2)
        ];
    }
    
    return $schedule;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Apply for Loan - RST Loan System</title>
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
            <h1>Apply for Loan</h1>
            <p>Submit a new loan application</p>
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
                    <label for="loan_amount">Loan Amount (₱)</label>
                    <input type="number" id="loan_amount" name="loan_amount" step="0.01" min="1000" required>
                </div>
                
                <div class="form-group">
                    <label for="loan_term">Loan Term (months)</label>
                    <select id="loan_term" name="loan_term" required>
                        <option value="">Select Term</option>
                        <option value="6">6 months</option>
                        <option value="12">12 months</option>
                        <option value="18">18 months</option>
                        <option value="24">24 months</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <button type="submit" class="btn btn-primary">Submit Application</button>
                </div>
            </form>
            
            <div class="loan-calculator">
                <h3>Loan Calculator</h3>
                <div class="form-group">
                    <label for="calc_amount">Loan Amount (₱)</label>
                    <input type="number" id="calc_amount" step="0.01" min="1000" value="10000">
                </div>
                
                <div class="form-group">
                    <label for="calc_term">Loan Term (months)</label>
                    <select id="calc_term">
                        <option value="6">6 months</option>
                        <option value="12" selected>12 months</option>
                        <option value="18">18 months</option>
                        <option value="24">24 months</option>
                    </select>
                </div>
                
                <div class="calculation-result">
                    <p>Monthly Amortization: <strong id="monthly_amort">₱0.00</strong></p>
                    <p>Total Payable: <strong id="total_payable">₱0.00</strong></p>
                    <p>Total Interest: <strong id="total_interest">₱0.00</strong></p>
                </div>

                <div class="payment-schedule">
                    <h4>Payment Schedule <button class="toggle-schedule" onclick="toggleSchedule()">Show/Hide</button></h4>
                    <div class="schedule-container" id="scheduleContainer" style="display: none;">
                        <table class="schedule-table" id="paymentSchedule">
                            <thead>
                                <tr>
                                    <th>Month</th>
                                    <th>Due Date</th>
                                    <th>Payment (₱)</th>
                                    <th>Principal (₱)</th>
                                    <th>Interest (₱)</th>
                                    <th>Balance (₱)</th>
                                </tr>
                            </thead>
                            <tbody>
                                <!-- Schedule will be populated by JavaScript -->
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Loan calculator functionality
        function calculateLoan() {
            const amount = parseFloat(document.getElementById('calc_amount').value) || 0;
            const term = parseInt(document.getElementById('calc_term').value) || 0;
            
            if (amount > 0 && term > 0) {
                // Assuming 10% annual interest rate (0.83% monthly)
                const monthlyInterestRate = 0.0083;
                const monthlyPayment = amount * (monthlyInterestRate * Math.pow(1 + monthlyInterestRate, term)) / 
                                      (Math.pow(1 + monthlyInterestRate, term) - 1);
                const totalPayment = monthlyPayment * term;
                const totalInterest = totalPayment - amount;
                
                document.getElementById('monthly_amort').textContent = '₱' + monthlyPayment.toFixed(2);
                document.getElementById('total_payable').textContent = '₱' + totalPayment.toFixed(2);
                document.getElementById('total_interest').textContent = '₱' + totalInterest.toFixed(2);
                
                // Generate and display payment schedule
                generatePaymentSchedule(amount, term, monthlyInterestRate);
            } else {
                document.getElementById('monthly_amort').textContent = '₱0.00';
                document.getElementById('total_payable').textContent = '₱0.00';
                document.getElementById('total_interest').textContent = '₱0.00';
                document.getElementById('paymentSchedule').querySelector('tbody').innerHTML = '';
            }
        }
        
        // Generate payment schedule
        function generatePaymentSchedule(amount, term, monthlyInterestRate) {
            let balance = amount;
            const monthlyPayment = amount * (monthlyInterestRate * Math.pow(1 + monthlyInterestRate, term)) / 
                                 (Math.pow(1 + monthlyInterestRate, term) - 1);
            
            const today = new Date();
            const scheduleBody = document.getElementById('paymentSchedule').querySelector('tbody');
            scheduleBody.innerHTML = '';
            
            for (let i = 1; i <= term; i++) {
                const interest = balance * monthlyInterestRate;
                const principal = monthlyPayment - interest;
                balance -= principal;
                
                if (balance < 0) balance = 0;
                
                // Calculate due date
                const dueDate = new Date(today);
                dueDate.setMonth(today.getMonth() + i);
                
                const row = document.createElement('tr');
                row.innerHTML = `
                    <td>${i}</td>
                    <td>${dueDate.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' })}</td>
                    <td>₱${monthlyPayment.toFixed(2)}</td>
                    <td>₱${principal.toFixed(2)}</td>
                    <td>₱${interest.toFixed(2)}</td>
                    <td>₱${balance.toFixed(2)}</td>
                `;
                
                scheduleBody.appendChild(row);
            }
        }
        
        // Toggle schedule visibility
        function toggleSchedule() {
            const container = document.getElementById('scheduleContainer');
            container.style.display = container.style.display === 'none' ? 'block' : 'none';
        }
        
        // Calculate on page load
        document.addEventListener('DOMContentLoaded', function() {
            calculateLoan();
            
            // Add event listeners for calculator inputs
            document.getElementById('calc_amount').addEventListener('input', calculateLoan);
            document.getElementById('calc_term').addEventListener('change', calculateLoan);
            
            // Sync calculator with application form
            document.getElementById('loan_amount').addEventListener('input', function() {
                document.getElementById('calc_amount').value = this.value;
                calculateLoan();
            });
            
            document.getElementById('loan_term').addEventListener('change', function() {
                document.getElementById('calc_term').value = this.value;
                calculateLoan();
            });
        });
    </script>
       <style>

        .dashboard-header {
    background: 
        linear-gradient(135deg, rgba(102, 126, 234, 0.9) 0%, rgba(118, 75, 162, 0.9) 100%),
        url('RST.jpg') center/cover no-repeat;
    color: white;
    padding: 50px 40px;
    border-radius: 20px;
    margin-bottom: 30px;
    position: relative;
    overflow: hidden;
    box-shadow: 0 15px 40px rgba(0, 0, 0, 0.15);
}

.dashboard-header::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grid" width="10" height="10" patternUnits="userSpaceOnUse"><path d="M 10 0 L 0 0 0 10" fill="none" stroke="rgba(255,255,255,0.1)" stroke-width="1"/></pattern></defs><rect width="100" height="100" fill="url(%23grid)"/></svg>');
    opacity: 0.6;
}

.dashboard-header h1 {
    font-size: 2.5rem;
    font-weight: 800;
    margin-bottom: 10px;
    position: relative;
    text-shadow: 0 2px 10px rgba(0, 0, 0, 0.3);
}

.dashboard-header p {
    font-size: 1.2rem;
    opacity: 0.9;
    font-weight: 500;
    position: relative;
    text-shadow: 0 1px 5px rgba(0, 0, 0, 0.3);
}

/* Alternative background patterns - choose one */
/* Option 1: Geometric Pattern */
.dashboard-header.geometric {
    background: 
        linear-gradient(135deg, rgba(102, 126, 234, 0.9) 0%, rgba(118, 75, 162, 0.9) 100%),
        url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" width="60" height="60" viewBox="0 0 60 60"><g fill="none" fill-rule="evenodd"><g fill="%23ffffff" fill-opacity="0.1"><path d="M30 0L60 30 30 60 0 30z"/></g></g></svg>');
}

/* Option 2: Dots Pattern */
.dashboard-header.dots {
    background: 
        linear-gradient(135deg, rgba(102, 126, 234, 0.9) 0%, rgba(118, 75, 162, 0.9) 100%),
        radial-gradient(circle at 25% 25%, rgba(255,255,255,0.2) 2px, transparent 2px),
        radial-gradient(circle at 75% 75%, rgba(255,255,255,0.15) 1px, transparent 1px);
    background-size: cover, 40px 40px, 20px 20px;
}

/* Option 3: Lines Pattern */
.dashboard-header.lines {
    background: 
        linear-gradient(135deg, rgba(102, 126, 234, 0.9) 0%, rgba(118, 75, 162, 0.9) 100%),
        repeating-linear-gradient(45deg, transparent, transparent 10px, rgba(255,255,255,0.1) 10px, rgba(255,255,255,0.1) 20px);
}

/* Responsive Design */
@media (max-width: 768px) {
    .dashboard-header {
        padding: 40px 30px;
        border-radius: 16px;
    }
    
    .dashboard-header h1 {
        font-size: 2rem;
    }
    
    .dashboard-header p {
        font-size: 1.1rem;
    }
}

@media (max-width: 480px) {
    .dashboard-header {
        padding: 30px 20px;
        border-radius: 12px;
        text-align: center;
    }
    
    .dashboard-header h1 {
        font-size: 1.8rem;
    }
    
    .dashboard-header p {
        font-size: 1rem;
    }
}

/* Animation for header */
.dashboard-header {
    animation: fadeInUp 0.8s ease-out;
}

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

/* Hover effect */
.dashboard-header:hover {
    transform: translateY(-5px);
    transition: transform 0.3s ease;
    box-shadow: 0 20px 50px rgba(0, 0, 0, 0.2);
}


.dashboard-card {
    background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
    border-radius: 24px;
    padding: 40px;
    box-shadow: 
        0 20px 60px rgba(0, 0, 0, 0.08),
        inset 0 1px 0 rgba(255, 255, 255, 0.8);
    border: 1px solid rgba(255, 255, 255, 0.9);
    backdrop-filter: blur(10px);
    position: relative;
    overflow: hidden;
}

.dashboard-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, #667eea, #764ba2, #f093fb);
    border-radius: 24px 24px 0 0;
}

.alert {
    padding: 20px 25px;
    border-radius: 16px;
    margin-bottom: 30px;
    border: none;
    position: relative;
    overflow: hidden;
    font-weight: 500;
}

.alert::before {
    content: '';
    position: absolute;
    left: 0;
    top: 0;
    bottom: 0;
    width: 5px;
    border-radius: 16px 0 0 16px;
}

.alert-error {
    background: linear-gradient(135deg, #ffeaea 0%, #ffdada 100%);
    color: #d32f2f;
    box-shadow: 0 4px 15px rgba(244, 67, 54, 0.1);
}

.alert-error::before {
    background: linear-gradient(180deg, #f44336, #e53935);
}

.alert-success {
    background: linear-gradient(135deg, #e8f5e9 0%, #d4edda 100%);
    color: #2e7d32;
    box-shadow: 0 4px 15px rgba(76, 175, 80, 0.1);
}

.alert-success::before {
    background: linear-gradient(180deg, #4caf50, #43a047);
}

form {
    background: rgba(255, 255, 255, 0.7);
    padding: 35px;
    border-radius: 20px;
    border: 1px solid rgba(255, 255, 255, 0.8);
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.04);
    backdrop-filter: blur(10px);
    margin-bottom: 40px;
}

.form-group {
    margin-bottom: 28px;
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
}

.form-group input,
.form-group select {
    width: 100%;
    padding: 16px 20px;
    border: 2px solid #e2e8f0;
    border-radius: 14px;
    font-size: 1rem;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    background: rgba(255, 255, 255, 0.9);
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.03);
}

.form-group input:focus,
.form-group select:focus {
    outline: none;
    border-color: #667eea;
    box-shadow: 
        0 0 0 4px rgba(102, 126, 234, 0.1),
        0 4px 20px rgba(102, 126, 234, 0.15);
    transform: translateY(-2px);
}

.form-group input:hover,
.form-group select:hover {
    border-color: #cbd5e0;
    transform: translateY(-1px);
}

.btn-primary {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    border: none;
    padding: 18px 45px;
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
}

.btn-primary::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
    transition: left 0.5s;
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

.loan-calculator {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    padding: 35px;
    border-radius: 20px;
    color: white;
    position: relative;
    overflow: hidden;
    box-shadow: 0 20px 60px rgba(102, 126, 234, 0.3);
}

.loan-calculator::before {
    content: '';
    position: absolute;
    top: -50%;
    left: -50%;
    width: 200%;
    height: 200%;
    background: radial-gradient(circle, rgba(255,255,255,0.1) 1px, transparent 1px);
    background-size: 20px 20px;
    animation: float 20s linear infinite;
}

@keyframes float {
    0% { transform: translate(0, 0) rotate(0deg); }
    100% { transform: translate(-20px, -20px) rotate(360deg); }
}

.loan-calculator h3 {
    color: white;
    margin-bottom: 25px;
    font-size: 1.5rem;
    font-weight: 700;
    text-align: center;
    position: relative;
    z-index: 1;
}

.loan-calculator .form-group label {
    color: rgba(255, 255, 255, 0.9);
    text-transform: none;
    letter-spacing: normal;
}

.loan-calculator .form-group input,
.loan-calculator .form-group select {
    background: rgba(255, 255, 255, 0.95);
    border: 2px solid rgba(255, 255, 255, 0.3);
    color: #2d3748;
}

.loan-calculator .form-group input:focus,
.loan-calculator .form-group select:focus {
    border-color: rgba(255, 255, 255, 0.8);
    box-shadow: 0 0 0 4px rgba(255, 255, 255, 0.2);
}

.calculation-result {
    background: rgba(255, 255, 255, 0.15);
    backdrop-filter: blur(10px);
    padding: 25px;
    border-radius: 16px;
    margin: 30px 0;
    border: 1px solid rgba(255, 255, 255, 0.2);
    position: relative;
    z-index: 1;
}

.calculation-result p {
    margin: 0 0 15px 0;
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 1rem;
}

.calculation-result p:last-child {
    margin-bottom: 0;
}

.calculation-result strong {
    font-size: 1.2rem;
    font-weight: 700;
    background: linear-gradient(135deg, #fff, #f0f4ff);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}

.payment-schedule {
    background: rgba(255, 255, 255, 0.1);
    backdrop-filter: blur(10px);
    padding: 25px;
    border-radius: 16px;
    border: 1px solid rgba(255, 255, 255, 0.2);
    position: relative;
    z-index: 1;
}

.payment-schedule h4 {
    color: white;
    margin-bottom: 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 1.2rem;
}

.toggle-schedule {
    background: rgba(255, 255, 255, 0.2);
    color: white;
    border: 1px solid rgba(255, 255, 255, 0.3);
    padding: 8px 16px;
    border-radius: 10px;
    cursor: pointer;
    font-size: 0.9rem;
    transition: all 0.3s ease;
    backdrop-filter: blur(10px);
}

.toggle-schedule:hover {
    background: rgba(255, 255, 255, 0.3);
    transform: translateY(-2px);
}

.schedule-container {
    max-height: 400px;
    overflow-y: auto;
    margin-top: 15px;
    border-radius: 12px;
    background: rgba(255, 255, 255, 0.95);
}

.schedule-table {
    width: 100%;
    border-collapse: collapse;
    background: white;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
}

.schedule-table th {
    background: linear-gradient(135deg, #4a5568, #2d3748);
    color: white;
    padding: 18px 15px;
    text-align: center;
    font-weight: 600;
    font-size: 0.9rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.schedule-table td {
    padding: 15px;
    text-align: center;
    border-bottom: 1px solid #f1f5f9;
    font-weight: 500;
    color: #4a5568;
}

.schedule-table tr:nth-child(even) {
    background: #f8fafc;
}

.schedule-table tr:hover {
    background: #edf2f7;
    transform: scale(1.01);
    transition: all 0.2s ease;
}

/* Custom Scrollbar */
.schedule-container::-webkit-scrollbar {
    width: 8px;
}

.schedule-container::-webkit-scrollbar-track {
    background: rgba(255, 255, 255, 0.1);
    border-radius: 4px;
}

.schedule-container::-webkit-scrollbar-thumb {
    background: rgba(255, 255, 255, 0.3);
    border-radius: 4px;
}

.schedule-container::-webkit-scrollbar-thumb:hover {
    background: rgba(255, 255, 255, 0.5);
}

/* Responsive Design */
@media (max-width: 768px) {
    .dashboard-card {
        padding: 25px;
        border-radius: 20px;
    }
    
    form {
        padding: 25px;
    }
    
    .loan-calculator {
        padding: 25px;
    }
    
    .calculation-result,
    .payment-schedule {
        padding: 20px;
    }
    
    .btn-primary {
        width: 100%;
        padding: 16px;
    }
    
    .schedule-table th,
    .schedule-table td {
        padding: 12px 8px;
        font-size: 0.85rem;
    }
}

@media (max-width: 480px) {
    .dashboard-card {
        padding: 20px;
        border-radius: 16px;
    }
    
    form {
        padding: 20px;
    }
    
    .loan-calculator {
        padding: 20px;
    }
    
    .form-group input,
    .form-group select {
        padding: 14px 16px;
    }
}
</style>
</body>
</html>

