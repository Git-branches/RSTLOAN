<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

require_once "../config/db_connect.php";
require_once "../config/functions.php";

// Get all staff members
$sql = "SELECT * FROM users WHERE role IN ('staff', 'admin') ORDER BY date_registered DESC";
$result = $conn->query($sql);
$staff_members = [];

while ($row = $result->fetch_assoc()) {
    $staff_members[] = $row;
}

// Add audit log
addAuditLog($_SESSION['user_id'], "Accessed staff management", $conn);

// Check for messages
$success = isset($_SESSION['success']) ? $_SESSION['success'] : '';
$error = isset($_SESSION['error']) ? $_SESSION['error'] : '';
unset($_SESSION['success']);
unset($_SESSION['error']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Management - RST Loan System</title>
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
            <h1>Staff Management</h1>
            <p>Manage staff accounts</p>
        </div>

        <?php if (!empty($success)): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <?php if (!empty($error)): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>

        <div class="action-buttons" style="margin-bottom: 20px;">
            <a href="create_account.php?role=staff" class="btn btn-primary">
                <i class="fas fa-user-plus"></i> Add New Staff
            </a>
            <a href="create_account.php?role=employee" class="btn btn-success">
                <i class="fas fa-user-plus"></i> Add New Employee
            </a>
        </div>

        <div class="dashboard-card">
            <h2>Staff Accounts</h2>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Full Name</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Contact#</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Date Registered</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($staff_members)): ?>
                            <?php foreach ($staff_members as $staff): ?>
                            <tr>
                                <td><?php echo $staff['id']; ?></td>
                                <td><?php echo $staff['full_name']; ?></td>
                                <td><?php echo $staff['username']; ?></td>
                                <td><?php echo $staff['email']; ?></td>
                                <td><?php echo $staff['contact_number']; ?></td>
                                <td><?php echo ucfirst($staff['role']); ?></td>
                                <td>
                                    <span class="status-badge <?php echo $staff['status'] == 'active' ? 'status-approved' : 'status-rejected'; ?>">
                                        <?php echo ucfirst($staff['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($staff['date_registered'])); ?></td>
                                <td>
                                    <a href="edit_staff.php?id=<?php echo $staff['id']; ?>" class="btn btn-sm btn-warning">Edit</a>
                                    <?php if ($staff['status'] == 'active'): ?>
                                        <a href="toggle_status.php?id=<?php echo $staff['id']; ?>&status=inactive" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to deactivate this account?')">Deactivate</a>
                                    <?php else: ?>
                                        <a href="toggle_status.php?id=<?php echo $staff['id']; ?>&status=active" class="btn btn-sm btn-success" onclick="return confirm('Are you sure you want to activate this account?')">Activate</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" class="text-center">No staff accounts found.</td>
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
    </style>
</body>
</html>