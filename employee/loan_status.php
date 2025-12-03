<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'employee') {
    header("Location: ../auth/login.php");
    exit();
}

require_once "../config/db_connect.php";
require_once "../config/functions.php";

$user_id = $_SESSION['user_id'];

// Get employee's loan information
$user_loans = getLoans($conn, null, $user_id);

// Add audit log
addAuditLog($_SESSION['user_id'], "Checked loan status", $conn);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Loan Status - RST Loan System</title>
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
            <h1>Loan Status</h1>
            <p>Check the status of your loan applications</p>
        </div>

        <div class="dashboard-card">
            <h2>My Loan Applications</h2>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Loan ID</th>
                            <th>Amount</th>
                            <th>Term</th>
                            <th>Application Date</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($user_loans)): ?>
                            <?php foreach ($user_loans as $loan): ?>
                            <tr>
                                <td>LA-<?php echo $loan['loan_id']; ?></td>
                                <td>₱<?php echo number_format($loan['loan_amount'], 2); ?></td>
                                <td><?php echo $loan['loan_term']; ?> months</td>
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
                                <td>
                                    <a href="loan_details.php?id=<?php echo $loan['loan_id']; ?>" class="btn btn-sm btn-info">View Details</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="text-center">You haven't applied for any loans yet.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script src="../assets/js/script.js"></script>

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
    </style>
</body>
</html>