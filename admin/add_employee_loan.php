<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

require_once "../config/db_connect.php";
require_once "../config/functions.php";

$error = '';
$success = '';

// Get all employees for dropdown
$sql = "SELECT id, full_name FROM users WHERE role = 'employee' AND status = 'active' ORDER BY full_name";
$result = $conn->query($sql);
$employees = [];

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $employees[] = $row;
    }
} else {
    $error = "Error fetching employees: " . $conn->error;
}

// Check if we came from create_account.php with a new user_id
$preselected_user_id = null;
if (isset($_GET['user_id'])) {
    $preselected_user_id = filter_var($_GET['user_id'], FILTER_SANITIZE_NUMBER_INT);
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user_id = filter_var($_POST['user_id'], FILTER_SANITIZE_NUMBER_INT);
    $id_no = trim($_POST['id_no']);
    $department = trim($_POST['department']);
    $date_of_hire = $_POST['date_of_hire'];
    $account_no = trim($_POST['account_no']);
    $sss_no = trim($_POST['sss_no']);
    $pagibig_no = trim($_POST['pagibig_no']);
    $loan_approved_date = $_POST['loan_approved_date'];
    $loan_amortization_start = $_POST['loan_amortization_start'];
    $payment_terms = filter_var($_POST['payment_terms'], FILTER_SANITIZE_NUMBER_INT);
    $interest_rate = filter_var($_POST['interest_rate'], FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
    $monthly_amortization = filter_var($_POST['monthly_amortization'], FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
    $monthly_interest = filter_var($_POST['monthly_interest'], FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
    
    // Validate required fields
    if (empty($user_id) || empty($id_no) || empty($department) || empty($date_of_hire) || 
        empty($account_no) || empty($loan_approved_date) || empty($loan_amortization_start) || 
        empty($payment_terms) || empty($monthly_amortization)) {
        $error = "Please fill in all required fields.";
    } else {
        $loan_data = [
            'id_no' => $id_no,
            'department' => $department,
            'date_of_hire' => $date_of_hire,
            'account_no' => $account_no,
            'sss_no' => $sss_no,
            'pagibig_no' => $pagibig_no,
            'loan_approved_date' => $loan_approved_date,
            'loan_amortization_start' => $loan_amortization_start,
            'payment_terms' => $payment_terms,
            'interest_rate' => $interest_rate ?: 5.00,
            'monthly_amortization' => $monthly_amortization,
            'monthly_interest' => $monthly_interest ?: 0
        ];
        
        $loan_id = createEmployeeLoan($user_id, $loan_data, $conn);
        
        if ($loan_id) {
            $_SESSION['success'] = "Employee loan record created successfully!";
            addAuditLog($_SESSION['user_id'], "Created employee loan record for user ID: $user_id", $conn);
            
            // Redirect to employee management with success message
            header("Location: employee_management.php");
            exit();
        } else {
            $error = "Error creating employee loan record. Please try again. Error: " . $conn->error;
        }
    }
}

addAuditLog($_SESSION['user_id'], "Accessed add employee loan page", $conn);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Employee Loan - RST Loan System</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="icon"  href="logo.jpg">
    <style>

        
        .main-content {
            margin-left: 280px;
            margin-top: 70px;
            min-height: calc(100vh - 70px);
            padding: 30px;
            background: linear-gradient(135deg, #f8fafc 0%, #e3f2fd 50%, #f1f8e9 100%);
            transition: all 0.3s ease;
            font-family: 'Poppins', sans-serif;
        }

        .dashboard-header {
            background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
            padding: 30px;
            border-radius: 20px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.5);
            position: relative;
            overflow: hidden;
        }

        .dashboard-header::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 100px;
            height: 100px;
            background: linear-gradient(45deg, #667eea, #764ba2);
            border-radius: 50%;
            transform: translate(30%, -30%);
            opacity: 0.1;
        }

        .dashboard-header h1 {
            font-size: 32px;
            font-weight: 700;
            color: #2d3748;
            margin: 0 0 8px 0;
            background: linear-gradient(135deg, #667eea, #764ba2);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .dashboard-header p {
            font-size: 16px;
            color: #64748b;
            margin: 0;
            font-weight: 400;
        }

        .dashboard-card {
            background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.5);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .dashboard-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 4px;
            background: linear-gradient(90deg, #667eea, #764ba2);
        }

        .form-group {
            margin-bottom: 25px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #2d3748;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            font-size: 14px;
            transition: all 0.3s ease;
            background: #ffffff;
        }

        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .disabled-input {
            background-color: #f7fafc !important;
            color: #64748b !important;
            cursor: not-allowed !important;
        }

        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 12px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
            font-size: 14px;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.3);
        }

        .btn-secondary {
            background: linear-gradient(135deg, #a0aec0, #718096);
            color: white;
        }

        .btn-secondary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(160, 174, 192, 0.3);
        }

        .alert {
            padding: 15px 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            font-weight: 500;
        }

        .alert-error {
            background: linear-gradient(135deg, #fed7d7, #feb2b2);
            color: #742a2a;
            border: 1px solid #feb2b2;
        }

        .alert-success {
            background: linear-gradient(135deg, #c6f6d5, #9ae6b4);
            color: #22543d;
            border: 1px solid #9ae6b4;
        }

        small {
            display: block;
            margin-top: 5px;
            color: #64748b;
            font-size: 12px;
        }

        @media (max-width: 768px) {
            .main-content {
                margin-left: 0;
                padding: 20px;
            }
        }
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>
    <?php include '../includes/sidebar.php'; ?>

    <div class="main-content">
        <div class="dashboard-header">
            <h1><i class="fas fa-file-invoice-dollar"></i> Add Employee Loan Record</h1>
            <p>Add employee loan information and contract details</p>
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
                    <label for="user_id">Employee *</label>
                    <?php if ($preselected_user_id): ?>
                        <?php 
                        // Get the preselected user details
                        $user_sql = "SELECT id, full_name FROM users WHERE id = ?";
                        $user_stmt = $conn->prepare($user_sql);
                        $user_stmt->bind_param("i", $preselected_user_id);
                        $user_stmt->execute();
                        $user_result = $user_stmt->get_result();
                        $preselected_user = $user_result->fetch_assoc();
                        ?>
                        <input type="hidden" name="user_id" value="<?php echo $preselected_user_id; ?>">
                        <input type="text" value="<?php echo htmlspecialchars($preselected_user['full_name']); ?> (ID: <?php echo $preselected_user_id; ?>)" disabled class="disabled-input">
                        <small>Employee automatically selected from account creation</small>
                    <?php else: ?>
                        <select id="user_id" name="user_id" required>
                            <option value="">Select Employee</option>
                            <?php foreach ($employees as $employee): ?>
                            <option value="<?php echo $employee['id']; ?>" <?php echo isset($_POST['user_id']) && $_POST['user_id'] == $employee['id'] ? 'selected' : ''; ?>>
                                <?php echo $employee['full_name']; ?> (ID: <?php echo $employee['id']; ?>)
                            </option>
                            <?php endforeach; ?>
                        </select>
                    <?php endif; ?>
                </div>
                
                <div class="form-group">
                    <label for="id_no">ID Number *</label>
                    <input type="text" id="id_no" name="id_no" value="<?php echo isset($_POST['id_no']) ? htmlspecialchars($_POST['id_no']) : ''; ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="department">Department *</label>
                    <input type="text" id="department" name="department" value="<?php echo isset($_POST['department']) ? htmlspecialchars($_POST['department']) : ''; ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="date_of_hire">Date of Hire *</label>
                    <input type="date" id="date_of_hire" name="date_of_hire" value="<?php echo isset($_POST['date_of_hire']) ? $_POST['date_of_hire'] : ''; ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="account_no">Account Number *</label>
                    <input type="text" id="account_no" name="account_no" value="<?php echo isset($_POST['account_no']) ? htmlspecialchars($_POST['account_no']) : ''; ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="sss_no">SSS Number</label>
                    <input type="text" id="sss_no" name="sss_no" value="<?php echo isset($_POST['sss_no']) ? htmlspecialchars($_POST['sss_no']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="pagibig_no">Pag-IBIG Number</label>
                    <input type="text" id="pagibig_no" name="pagibig_no" value="<?php echo isset($_POST['pagibig_no']) ? htmlspecialchars($_POST['pagibig_no']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="loan_approved_date">Loan Approved Date *</label>
                    <input type="date" id="loan_approved_date" name="loan_approved_date" value="<?php echo isset($_POST['loan_approved_date']) ? $_POST['loan_approved_date'] : date('Y-m-d'); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="loan_amortization_start">Amortization Start Date *</label>
                    <input type="date" id="loan_amortization_start" name="loan_amortization_start" value="<?php echo isset($_POST['loan_amortization_start']) ? $_POST['loan_amortization_start'] : date('Y-m-d', strtotime('+1 month')); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="payment_terms">Payment Terms (months) *</label>
                    <input type="number" id="payment_terms" name="payment_terms" min="1" value="<?php echo isset($_POST['payment_terms']) ? $_POST['payment_terms'] : '12'; ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="interest_rate">Interest Rate (%)</label>
                    <input type="number" id="interest_rate" name="interest_rate" step="0.01" min="0" value="<?php echo isset($_POST['interest_rate']) ? $_POST['interest_rate'] : '5.00'; ?>">
                </div>
                
                <div class="form-group">
                    <label for="monthly_amortization">Monthly Amortization (₱) *</label>
                    <input type="number" id="monthly_amortization" name="monthly_amortization" step="0.01" min="0" value="<?php echo isset($_POST['monthly_amortization']) ? $_POST['monthly_amortization'] : ''; ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="monthly_interest">Monthly Interest (₱)</label>
                    <input type="number" id="monthly_interest" name="monthly_interest" step="0.01" min="0" value="<?php echo isset($_POST['monthly_interest']) ? $_POST['monthly_interest'] : ''; ?>">
                </div>
                
                <div class="form-group" style="display: flex; gap: 15px; margin-top: 30px;">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Add Employee Loan Record
                    </button>
                    <a href="employee_management.php" class="btn btn-secondary">
                        <i class="fas fa-times"></i> Cancel
                    </a>
                </div>
            </form>
        </div>
    </div>

    <script src="../assets/js/script.js"></script>
</body>
</html>