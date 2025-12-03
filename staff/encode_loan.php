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

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $client_name = trim($_POST['client_name']);
    $loan_amount = filter_var($_POST['loan_amount'], FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
    $loan_term = filter_var($_POST['loan_term'], FILTER_SANITIZE_NUMBER_INT);
    
    // Find user by name
    $user_id = findUserIdByName($client_name, $conn);
    
    if ($user_id && $loan_amount > 0 && $loan_term > 0) {
        $loan_id = createLoanApplication($user_id, $loan_amount, $loan_term, $conn);
        
        if ($loan_id) {
            $success = "Loan application encoded successfully! Application ID: LA-" . $loan_id;
            addAuditLog($_SESSION['user_id'], "Encoded loan for user: $client_name", $conn);
        } else {
            $error = "Error encoding loan application. Please try again.";
        }
    } else {
        $error = "Invalid client name or loan details. Please check and try again.";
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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Encode Loan - RST Loan System</title>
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
            <h1>Encode Loan</h1>
            <p>Encode loan application for clients</p>
        </div>

        <div class="dashboard-card">
            <?php if (!empty($error)): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if (!empty($success)): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <form method="post" action="">
                <div class="form-container">
                    <div class="form-group">
                        <label for="client_name">Client Name *</label>
                        <input type="text" id="client_name" name="client_name" required 
                               placeholder="Start typing client name..." autocomplete="off">
                        <div id="client-suggestions" class="autocomplete-suggestions"></div>
                        <small>Type client name and select from suggestions</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="loan_amount">Loan Amount (₱) *</label>
                        <input type="number" id="loan_amount" name="loan_amount" step="0.01" min="1000" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="loan_term">Loan Term (months) *</label>
                        <select id="loan_term" name="loan_term" required>
                            <option value="">Select Term</option>
                            <option value="6">6 months</option>
                            <option value="12">12 months</option>
                            <option value="18">18 months</option>
                            <option value="24">24 months</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <button type="submit" class="btn btn-primary">Encode Loan Application</button>
                    </div>
                </div>
            </form>
        </div>
        
        <div class="dashboard-card">
            <h2>Recent Loan Applications</h2>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Loan ID</th>
                            <th>Client Name</th>
                            <th>Amount</th>
                            <th>Date</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $recent_loans = getLoans($conn, null, null, 5);
                        if (!empty($recent_loans)):
                            foreach ($recent_loans as $loan):
                        ?>
                        <tr>
                            <td>LA-<?php echo $loan['loan_id']; ?></td>
                            <td><?php echo $loan['full_name']; ?></td>
                            <td>₱<?php echo number_format($loan['loan_amount'], 2); ?></td>
                            <td><?php echo date('M d, Y', strtotime($loan['date_requested'])); ?></td>
                            <td>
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
                            </td>
                        </tr>
                        <?php endforeach; else: ?>
                        <tr>
                            <td colspan="5" class="text-center">No loan applications found.</td>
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
    content: '📋';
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

/* Table Container */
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

/* Table Styling */
.data-table {
    width: 100%;
    border-collapse: collapse;
    background: white;
    font-size: 0.95rem;
}

.data-table thead {
    background: linear-gradient(135deg, #4a5568 0%, #2d3748 100%);
    position: relative;
}

.data-table thead::after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    height: 2px;
    background: linear-gradient(90deg, #667eea, #764ba2);
}

.data-table th {
    color: red;
    padding: 20px 16px;
    text-align: left;
    font-weight: 700;
    font-size: 0.9rem;
    text-transform: uppercase;
    letter-spacing: 0.8px;
    position: relative;
    transition: all 0.3s ease;
}

.data-table th:hover {
    background: rgba(255, 255, 255, 0.1);
}

.data-table th::before {
    content: '▸';
    position: absolute;
    left: -15px;
    color: #667eea;
    opacity: 0;
    transition: all 0.3s ease;
}

.data-table th:hover::before {
    opacity: 1;
    left: -10px;
}

.data-table td {
    padding: 18px 16px;
    border-bottom: 1px solid #f1f5f9;
    color: #4a5568;
    font-weight: 500;
    transition: all 0.3s ease;
    position: relative;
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
    box-shadow: 
        0 2px 12px rgba(0, 0, 0, 0.1),
        inset 0 1px 0 rgba(255, 255, 255, 0.8);
}

.data-table tr:nth-child(even) {
    background: #fafbfc;
}

.data-table tr:nth-child(even):hover td {
    background: linear-gradient(135deg, rgba(102, 126, 234, 0.08) 0%, rgba(118, 75, 162, 0.08) 100%);
}

/* Status Badges */
.status-badge {
    padding: 8px 16px;
    border-radius: 20px;
    font-size: 0.8rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
    position: relative;
    overflow: hidden;
    display: inline-block;
    min-width: 80px;
    text-align: center;
    transition: all 0.3s ease;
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

.status-badge:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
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

/* No Data State */
.text-center {
    text-align: center;
    padding: 50px 20px;
    color: #718096;
    font-style: italic;
    background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
    position: relative;
}

.text-center::before {
    content: '📄';
    font-size: 3rem;
    display: block;
    margin-bottom: 15px;
    opacity: 0.5;
}

.text-center::after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 50%;
    transform: translateX(-50%);
    width: 100px;
    height: 2px;
    background: linear-gradient(90deg, transparent, #cbd5e0, transparent);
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
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.dashboard-card {
    animation: fadeInUp 0.6s ease-out;
}

.data-table tr {
    animation: fadeInUp 0.4s ease-out;
}

.data-table tr:nth-child(1) { animation-delay: 0.1s; }
.data-table tr:nth-child(2) { animation-delay: 0.2s; }
.data-table tr:nth-child(3) { animation-delay: 0.3s; }
.data-table tr:nth-child(4) { animation-delay: 0.4s; }
.data-table tr:nth-child(5) { animation-delay: 0.5s; }

/* Responsive Design */
@media (max-width: 768px) {
    .dashboard-card {
        padding: 25px;
        border-radius: 16px;
    }
    
    .dashboard-card h2 {
        font-size: 1.3rem;
        margin-bottom: 20px;
    }
    
    .data-table {
        font-size: 0.85rem;
    }
    
    .data-table th,
    .data-table td {
        padding: 14px 12px;
    }
    
    .status-badge {
        padding: 6px 12px;
        font-size: 0.75rem;
        min-width: 70px;
    }
}

@media (max-width: 480px) {
    .dashboard-card {
        padding: 20px;
    }
    
    .dashboard-card h2 {
        font-size: 1.2rem;
    }
    
    .data-table th,
    .data-table td {
        padding: 12px 8px;
        font-size: 0.8rem;
    }
    
    .status-badge {
        padding: 5px 10px;
        font-size: 0.7rem;
        min-width: 60px;
    }
    
    .table-responsive {
        max-height: 300px;
    }
}

/* Focus States for Accessibility */
.data-table th:focus,
.data-table td:focus {
    outline: 2px solid #667eea;
    outline-offset: 2px;
}

/* Loading State */
.dashboard-card.loading {
    opacity: 0.7;
    pointer-events: none;
}

.dashboard-card.loading::after {
    content: '';
    position: absolute;
    top: 50%;
    left: 50%;
    width: 30px;
    height: 30px;
    margin: -15px 0 0 -15px;
    border: 3px solid transparent;
    border-top: 3px solid #667eea;
    border-radius: 50%;
    animation: spin 1s linear infinite;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

/* Print Styles */
@media print {
    .dashboard-card {
        background: white;
        box-shadow: none;
        border: 2px solid #333;
    }
    
    .status-badge {
        background: #f0f0f0 !important;
        color: #333 !important;
        box-shadow: none;
    }
}



        /* Responsive styles for the form */
        .form-container {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
            position: relative;
        }
        
        .form-group label {
            font-weight: 500;
            color: #333;
        }
        
        .form-group input, 
        .form-group select {
            padding: 0.75rem;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 1rem;
            transition: border-color 0.3s;
        }
        
        .form-group input:focus, 
        .form-group select:focus {
            outline: none;
            border-color: #4a90e2;
            box-shadow: 0 0 0 2px rgba(74, 144, 226, 0.2);
        }
        
        .form-group small {
            color: #666;
            font-size: 0.85rem;
        }
        
        .btn {
            padding: 0.75rem 1.5rem;
            background-color: #4a90e2;
            color: white;
            border: none;
            border-radius: 4px;
            font-size: 1rem;
            cursor: pointer;
            transition: background-color 0.3s;
            align-self: flex-start;
        }
        
        .btn:hover {
            background-color: #3a7bc8;
        }
        
        /* Autocomplete suggestions */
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

        /* Responsive table */
        .table-responsive {
            overflow-x: auto;
        }
        
        .data-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .data-table th,
        .data-table td {
            padding: 0.75rem;
            text-align: left;
            border-bottom: 1px solid #eee;
        }
        
        .data-table th {
            background-color: #f8f9fa;
            font-weight: 600;
        }
        
        /* Status badges */
        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
        }
        
        .status-pending {
            background-color: #fff3cd;
            color: #856404;
        }
        
        .status-approved {
            background-color: #d1edff;
            color: #0c5460;
        }
        
        .status-rejected {
            background-color: #f8d7da;
            color: #721c24;
        }
        
        .status-paid {
            background-color: #d4edda;
            color: #155724;
        }
        
        /* Alerts */
        .alert {
            padding: 0.75rem 1rem;
            border-radius: 4px;
            margin-bottom: 1rem;
        }
        
        .alert-error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        /* Responsive layout */
        @media (min-width: 768px) {
            .form-container {
                display: grid;
                grid-template-columns: 1fr 1fr;
                gap: 1.5rem;
            }
            
            .form-group:last-child {
                grid-column: 1 / -1;
            }
        }
        
        @media (max-width: 767px) {
            .dashboard-card {
                padding: 1rem;
            }
            
            .data-table th,
            .data-table td {
                padding: 0.5rem;
                font-size: 0.9rem;
            }
        }
    </style>

    <script>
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
    </script>
</body>
</html>