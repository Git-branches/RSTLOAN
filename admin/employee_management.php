<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

require_once "../config/db_connect.php";
require_once "../config/functions.php";

// Get all employees
$sql = "SELECT * FROM users WHERE role = 'employee' ORDER BY date_registered DESC";
$result = $conn->query($sql);
$employees = [];

while ($row = $result->fetch_assoc()) {
    $employees[] = $row;
}

// Add audit log
addAuditLog($_SESSION['user_id'], "Accessed employee management", $conn);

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
    <title>Employee Management - RST Loan System</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <link rel="icon"  href="logo.jpg">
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
    /* Modal Styles */
    .modal {
        display: none;
        position: fixed;
        z-index: 1000;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0,0,0,0.5);
        padding: 20px;
        box-sizing: border-box;
    }

    .modal-content {
        background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
        margin: 0 auto;
        padding: 0;
        border-radius: 16px;
        width: 100%;
        max-width: 500px;
        box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        animation: modalSlideIn 0.3s ease;
        position: relative;
        overflow: hidden;
        max-height: 90vh;
        display: flex;
        flex-direction: column;
    }

    @keyframes modalSlideIn {
        from {
            opacity: 0;
            transform: translateY(-50px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .modal-header {
        background: linear-gradient(135deg, #667eea, #764ba2);
        color: white;
        padding: 20px;
        border-radius: 16px 16px 0 0;
        flex-shrink: 0;
    }

    .modal-header h3 {
        margin: 0;
        font-size: 20px;
        font-weight: 600;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .close-modal {
        position: absolute;
        right: 15px;
        top: 15px;
        font-size: 24px;
        font-weight: bold;
        color: white;
        cursor: pointer;
        background: none;
        border: none;
        width: 36px;
        height: 36px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: all 0.3s ease;
        z-index: 1;
    }

    .close-modal:hover {
        background: rgba(255,255,255,0.2);
    }

    .modal-body {
        padding: 20px;
        overflow-y: auto;
        flex: 1;
    }

    .form-group {
        margin-bottom: 20px;
    }

    .form-group label {
        display: block;
        margin-bottom: 8px;
        font-weight: 600;
        color: #2d3748;
        font-size: 14px;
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
        box-sizing: border-box;
    }

    .form-group input:focus,
    .form-group select:focus {
        outline: none;
        border-color: #667eea;
        box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
    }

    .modal-footer {
        padding: 20px;
        border-top: 1px solid #e2e8f0;
        display: flex;
        gap: 12px;
        justify-content: flex-end;
        background: #f7fafc;
        border-radius: 0 0 16px 16px;
        flex-shrink: 0;
        flex-wrap: wrap;
    }

    .btn {
        padding: 12px 20px;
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
        flex: 1;
        min-width: 120px;
        justify-content: center;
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

    .btn-sm {
        padding: 8px 16px;
        font-size: 12px;
        border-radius: 8px;
        min-width: auto;
        flex: none;
    }

    .btn-warning {
        background: linear-gradient(135deg, #ed8936, #dd6b20);
        color: white;
        border: none;
    }

    .btn-danger {
        background: linear-gradient(135deg, #f56565, #e53e3e);
        color: white;
        border: none;
    }

    .btn-success {
        background: linear-gradient(135deg, #48bb78, #38a169);
        color: white;
        border: none;
    }

    .action-buttons-table {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
    }

    /* Password Section Styles */
    .password-section {
        border-top: 2px solid #e2e8f0;
        padding-top: 20px;
        margin-top: 20px;
    }

    .password-section h4 {
        color: #667eea;
        margin-bottom: 15px;
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 16px;
    }

    .password-toggle {
        position: absolute;
        right: 12px;
        top: 50%;
        transform: translateY(-50%);
        background: none;
        border: none;
        color: #64748b;
        cursor: pointer;
        padding: 4px;
        border-radius: 4px;
        transition: all 0.3s ease;
    }

    .password-toggle:hover {
        background: #f7fafc;
    }

    /* Password Strength Indicator */
    #passwordStrength {
        margin-top: 10px;
        display: none;
    }

    #passwordStrength .strength-label {
        font-size: 12px;
        color: #64748b;
        margin-bottom: 5px;
    }

    #passwordStrength .strength-bar {
        height: 4px;
        background: #e2e8f0;
        border-radius: 2px;
        overflow: hidden;
        margin-bottom: 5px;
    }

    #passwordStrength .strength-bar-inner {
        height: 100%;
        width: 0%;
        transition: all 0.3s ease;
    }

    #passwordStrength .strength-text {
        font-size: 11px;
    }

    /* Loading State */
    .loading {
        opacity: 0.6;
        pointer-events: none;
    }

    /* Alert Styles */
    .alert {
        padding: 15px 20px;
        border-radius: 12px;
        margin-bottom: 20px;
        font-weight: 500;
    }

    .alert-success {
        background: linear-gradient(135deg, #c6f6d5, #9ae6b4);
        color: #22543d;
        border: 1px solid #9ae6b4;
    }

    .alert-error {
        background: linear-gradient(135deg, #fed7d7, #feb2b2);
        color: #742a2a;
        border: 1px solid #feb2b2;
    }

    /* Responsive Design for Mobile */
    @media (max-width: 768px) {
        .modal {
            padding: 10px;
        }

        .modal-content {
            max-height: 95vh;
            border-radius: 12px;
        }

        .modal-header {
            padding: 15px;
        }

        .modal-header h3 {
            font-size: 18px;
            padding-right: 40px; /* Space for close button */
        }

        .close-modal {
            right: 10px;
            top: 10px;
            width: 32px;
            height: 32px;
            font-size: 20px;
        }

        .modal-body {
            padding: 15px;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group input,
        .form-group select {
            padding: 10px 14px;
            font-size: 16px; /* Larger font for mobile */
        }

        .modal-footer {
            padding: 15px;
            flex-direction: column;
            gap: 10px;
        }

        .btn {
            padding: 14px 20px; /* Larger touch targets */
            font-size: 16px;
            min-width: auto;
            flex: none;
        }

        .password-section h4 {
            font-size: 15px;
        }

        /* Make action buttons stack on mobile */
        .action-buttons-table {
            flex-direction: column;
            gap: 5px;
        }

        .btn-sm {
            padding: 10px 14px;
            font-size: 14px;
            justify-content: center;
        }
    }

    @media (max-width: 480px) {
        .modal {
            padding: 5px;
        }

        .modal-content {
            border-radius: 10px;
        }

        .modal-header {
            padding: 12px 15px;
        }

        .modal-header h3 {
            font-size: 16px;
        }

        .modal-body {
            padding: 12px 15px;
        }

        .password-section {
            padding-top: 15px;
            margin-top: 15px;
        }

        /* Adjust form spacing for very small screens */
        .form-group input,
        .form-group select {
            padding: 12px 14px; /* Even larger for mobile */
        }
    }

    /* For very small screens (iPhone SE etc.) */
    @media (max-width: 320px) {
        .modal-header h3 {
            font-size: 15px;
        }
        
        .btn {
            padding: 12px 16px;
            font-size: 14px;
        }
        
        .modal-body {
            padding: 10px 12px;
        }
    }

    /* Prevent body scroll when modal is open */
    body.modal-open {
        overflow: hidden;
    }
</style>

</head>
<body>
    <?php include '../includes/header.php'; ?>
    <?php include '../includes/sidebar.php'; ?>

    <div class="main-content">
        <div class="dashboard-header">
            <h1>Employee Management</h1>
            <p>Manage employee accounts</p>
        </div>

        <?php if (!empty($success)): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <?php if (!empty($error)): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>

        <div class="action-buttons" style="margin-bottom: 20px;">
            <a href="create_account.php?role=employee" class="btn btn-success">
                <i class="fas fa-user-plus"></i> Add New Employee
            </a>
        </div>

        <div class="dashboard-card">
            <h2>Employee Accounts</h2>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Full Name</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Contact #</th>
                            <th>Location</th>
                            <th>Status</th>
                            <th>Date Registered</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($employees)): ?>
                            <?php foreach ($employees as $employee): ?>
                            <tr>
                                <td><?php echo $employee['id']; ?></td>
                                <td><?php echo $employee['full_name']; ?></td>
                                <td><?php echo $employee['username']; ?></td>
                                <td><?php echo $employee['email']; ?></td>
                                <td><?php echo !empty($employee['contact_number']) ? $employee['contact_number'] : 'N/A'; ?></td>
                                <td><?php echo $employee['location']; ?></td>
                                <td>
                                    <span class="status-badge <?php echo $employee['status'] == 'active' ? 'status-approved' : 'status-rejected'; ?>">
                                        <?php echo ucfirst($employee['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($employee['date_registered'])); ?></td>
                                <td>
                                    <div class="action-buttons-table">
                                        <button class="btn btn-sm btn-warning" onclick="openEditModal(<?php echo $employee['id']; ?>)">
                                            <i class="fas fa-edit"></i> Edit
                                        </button>
                                        <?php if ($employee['status'] == 'active'): ?>
                                            <a href="toggle_status.php?id=<?php echo $employee['id']; ?>&status=inactive" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to deactivate this account?')">
                                                <i class="fas fa-ban"></i> Deactivate
                                            </a>
                                        <?php else: ?>
                                            <a href="toggle_status.php?id=<?php echo $employee['id']; ?>&status=active" class="btn btn-sm btn-success" onclick="return confirm('Are you sure you want to activate this account?')">
                                                <i class="fas fa-check"></i> Activate
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" class="text-center">No employee accounts found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

<!-- Edit Employee Modal -->
<div id="editEmployeeModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-edit"></i> Edit Employee</h3>
            <button class="close-modal" onclick="closeEditModal()">&times;</button>
        </div>
        <div class="modal-body">
            <form id="editEmployeeForm">
                <input type="hidden" id="edit_employee_id" name="employee_id">
                
                <div class="form-group">
                    <label for="edit_full_name">Full Name *</label>
                    <input type="text" id="edit_full_name" name="full_name" required>
                </div>
                
                <div class="form-group">
                    <label for="edit_username">Username *</label>
                    <input type="text" id="edit_username" name="username" required>
                </div>
                
                <div class="form-group">
                    <label for="edit_email">Email *</label>
                    <input type="email" id="edit_email" name="email" required>
                </div>

                <div class="form-group">
                    <label for="edit_contact_number">Contact Number</label>
                    <input type="tel" id="edit_contact_number" name="contact_number" 
                           placeholder="+639123456789" 
                           pattern="^(\+63|0)9\d{9}$">
                    <small>Format: +639123456789 or 09123456789</small>
                </div>
                
                <div class="form-group">
                    <label for="edit_location">Location</label>
                    <input type="text" id="edit_location" name="location">
                </div>
                
                <div class="form-group">
                    <label for="edit_status">Status *</label>
                    <select id="edit_status" name="status" required>
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>

                <!-- Password Update Section -->
                <div class="password-section" style="border-top: 2px solid #e2e8f0; padding-top: 20px; margin-top: 20px;">
                    <h4 style="color: #667eea; margin-bottom: 15px; display: flex; align-items: center; gap: 8px;">
                        <i class="fas fa-key"></i> Password Update
                    </h4>
                    
                    <div class="form-group">
                        <label for="edit_password">New Password</label>
                        <div style="position: relative;">
                            <input type="password" id="edit_password" name="password" placeholder="Leave blank to keep current password">
                            <button type="button" class="password-toggle" onclick="togglePasswordVisibility('edit_password')" style="position: absolute; right: 12px; top: 50%; transform: translateY(-50%); background: none; border: none; color: #64748b; cursor: pointer;">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                        <small style="color: #64748b; font-size: 12px;">Minimum 6 characters. Leave empty if you don't want to change password.</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_confirm_password">Confirm New Password</label>
                        <div style="position: relative;">
                            <input type="password" id="edit_confirm_password" name="confirm_password" placeholder="Confirm new password">
                            <button type="button" class="password-toggle" onclick="togglePasswordVisibility('edit_confirm_password')" style="position: absolute; right: 12px; top: 50%; transform: translateY(-50%); background: none; border: none; color: #64748b; cursor: pointer;">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Password Strength Indicator -->
                    <div id="passwordStrength" style="margin-top: 10px; display: none;">
                        <div style="font-size: 12px; color: #64748b; margin-bottom: 5px;">Password Strength:</div>
                        <div style="height: 4px; background: #e2e8f0; border-radius: 2px; overflow: hidden;">
                            <div id="passwordStrengthBar" style="height: 100%; width: 0%; transition: all 0.3s ease;"></div>
                        </div>
                        <div id="passwordStrengthText" style="font-size: 11px; margin-top: 5px;"></div>
                    </div>
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" onclick="closeEditModal()">
                <i class="fas fa-times"></i> Cancel
            </button>
            <button type="button" class="btn btn-primary" onclick="updateEmployee()">
                <i class="fas fa-save"></i> Update Employee
            </button>
        </div>
    </div>
</div>

<script>
// Password visibility toggle
function togglePasswordVisibility(inputId) {
    const input = document.getElementById(inputId);
    const icon = input.parentNode.querySelector('i');
    
    if (input.type === 'password') {
        input.type = 'text';
        icon.className = 'fas fa-eye-slash';
    } else {
        input.type = 'password';
        icon.className = 'fas fa-eye';
    }
}

// Password strength checker
function checkPasswordStrength(password) {
    let strength = 0;
    let feedback = '';

    if (password.length >= 6) strength += 1;
    if (password.match(/[a-z]+/)) strength += 1;
    if (password.match(/[A-Z]+/)) strength += 1;
    if (password.match(/[0-9]+/)) strength += 1;
    if (password.match(/[!@#$%^&*(),.?":{}|<>]+/)) strength += 1;

    const strengthBar = document.getElementById('passwordStrengthBar');
    const strengthText = document.getElementById('passwordStrengthText');
    const strengthContainer = document.getElementById('passwordStrength');

    if (password.length > 0) {
        strengthContainer.style.display = 'block';
        
        switch(strength) {
            case 0:
            case 1:
                strengthBar.style.background = '#f56565';
                strengthBar.style.width = '20%';
                strengthText.textContent = 'Very Weak';
                strengthText.style.color = '#f56565';
                break;
            case 2:
                strengthBar.style.background = '#ed8936';
                strengthBar.style.width = '40%';
                strengthText.textContent = 'Weak';
                strengthText.style.color = '#ed8936';
                break;
            case 3:
                strengthBar.style.background = '#ecc94b';
                strengthBar.style.width = '60%';
                strengthText.textContent = 'Good';
                strengthText.style.color = '#ecc94b';
                break;
            case 4:
                strengthBar.style.background = '#48bb78';
                strengthBar.style.width = '80%';
                strengthText.textContent = 'Strong';
                strengthText.style.color = '#48bb78';
                break;
            case 5:
                strengthBar.style.background = '#38a169';
                strengthBar.style.width = '100%';
                strengthText.textContent = 'Very Strong';
                strengthText.style.color = '#38a169';
                break;
        }
    } else {
        strengthContainer.style.display = 'none';
    }
}

// Open Edit Modal
function openEditModal(employeeId) {
    // Prevent body scroll
    document.body.classList.add('modal-open');
    
    // Show loading state
    document.getElementById('editEmployeeModal').classList.add('loading');
    document.getElementById('editEmployeeModal').style.display = 'flex';
    document.getElementById('editEmployeeModal').style.alignItems = 'center';
    document.getElementById('editEmployeeModal').style.justifyContent = 'center';

    // Reset password fields
    document.getElementById('edit_password').value = '';
    document.getElementById('edit_confirm_password').value = '';
    document.getElementById('passwordStrength').style.display = 'none';

    // Fetch employee data via AJAX
    const xhr = new XMLHttpRequest();
    xhr.open('GET', `get_employee_data.php?id=${employeeId}`, true);
    
    xhr.onload = function() {
        document.getElementById('editEmployeeModal').classList.remove('loading');
        
        if (xhr.status === 200) {
            try {
                const employee = JSON.parse(xhr.responseText);
                
                // Populate form fields
                document.getElementById('edit_employee_id').value = employee.id;
                document.getElementById('edit_full_name').value = employee.full_name;
                document.getElementById('edit_username').value = employee.username;
                document.getElementById('edit_email').value = employee.email;
                document.getElementById('edit_contact_number').value = employee.contact_number || '';
                document.getElementById('edit_location').value = employee.location || '';
                document.getElementById('edit_status').value = employee.status;
                
            } catch (e) {
                console.error('Error parsing employee data:', e);
                alert('Error loading employee data. Please try again.');
                closeEditModal();
            }
        } else {
            alert('Error loading employee data. Please try again.');
            closeEditModal();
        }
    };
    
    xhr.onerror = function() {
        document.getElementById('editEmployeeModal').classList.remove('loading');
        alert('Error loading employee data. Please try again.');
        closeEditModal();
    };
    
    xhr.send();
}

// Close Edit Modal
function closeEditModal() {
    document.getElementById('editEmployeeModal').style.display = 'none';
    document.getElementById('editEmployeeForm').reset();
    document.getElementById('passwordStrength').style.display = 'none';
    document.body.classList.remove('modal-open');
}

// Update Employee
function updateEmployee() {
    const form = document.getElementById('editEmployeeForm');
    const formData = new FormData(form);
    
    const password = document.getElementById('edit_password').value;
    const confirmPassword = document.getElementById('edit_confirm_password').value;
    
    // Validate passwords if provided
    if (password !== '') {
        if (password.length < 6) {
            alert('Password must be at least 6 characters long.');
            return;
        }
        
        if (password !== confirmPassword) {
            alert('Passwords do not match. Please confirm your new password.');
            return;
        }
    }
    
    // Show loading state
    const updateBtn = document.querySelector('.modal-footer .btn-primary');
    const originalText = updateBtn.innerHTML;
    updateBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Updating...';
    updateBtn.disabled = true;

    // Send update request via AJAX
    const xhr = new XMLHttpRequest();
    xhr.open('POST', 'update_employee.php', true);
    
    xhr.onload = function() {
        updateBtn.innerHTML = originalText;
        updateBtn.disabled = false;
        
        if (xhr.status === 200) {
            try {
                const response = JSON.parse(xhr.responseText);
                
                if (response.success) {
                    // Show success message and reload page
                    alert('Employee updated successfully!');
                    window.location.reload();
                } else {
                    alert('Error: ' + response.message);
                }
            } catch (e) {
                console.error('Error parsing response:', e);
                alert('Error updating employee. Please try again.');
            }
        } else {
            alert('Error updating employee. Please try again.');
        }
    };
    
    xhr.onerror = function() {
        updateBtn.innerHTML = originalText;
        updateBtn.disabled = false;
        alert('Error updating employee. Please try again.');
    };
    
    xhr.send(formData);
}

// Add event listener for password strength checking
document.getElementById('edit_password').addEventListener('input', function() {
    checkPasswordStrength(this.value);
});

// Close modal when clicking outside
window.onclick = function(event) {
    const modal = document.getElementById('editEmployeeModal');
    if (event.target === modal) {
        closeEditModal();
    }
}

// Close modal with ESC key
document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
        closeEditModal();
    }
});

// Prevent modal content click from closing modal
document.querySelector('.modal-content').addEventListener('click', function(event) {
    event.stopPropagation();
});
</script>
</body>
</html>