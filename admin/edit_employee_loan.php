<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

require_once "../config/db_connect.php";
require_once "../config/functions.php";

// Check if ID is provided
if (!isset($_GET['id'])) {
    $_SESSION['error'] = "Invalid request.";
    header("Location: employee_management.php");
    exit();
}

$user_id = $_GET['id'];
$error = '';
$success = '';

// Get user details
$sql = "SELECT * FROM users WHERE id = ? AND role = 'employee'";
$stmt = $conn->prepare($sql);

if ($stmt) {
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    if (!$user) {
        $_SESSION['error'] = "Employee not found.";
        header("Location: employee_management.php");
        exit();
    }
} else {
    $_SESSION['error'] = "Error preparing statement. Please try again.";
    header("Location: employee_management.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $location = trim($_POST['location']);
    
    if (!empty($full_name) && !empty($email)) {
        $sql = "UPDATE users SET full_name = ?, email = ?, location = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        
        if ($stmt) {
            $stmt->bind_param("sssi", $full_name, $email, $location, $user_id);
            
            if ($stmt->execute()) {
                $success = "Employee information updated successfully!";
                addAuditLog($_SESSION['user_id'], "Updated employee information: " . $user['username'], $conn);
                
                // Refresh user data
                $sql = "SELECT * FROM users WHERE id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("i", $user_id);
                $stmt->execute();
                $result = $stmt->get_result();
                $user = $result->fetch_assoc();
            } else {
                $error = "Error updating employee information. Please try again. Error: " . $stmt->error;
            }
        } else {
            $error = "Error preparing statement. Please try again. Error: " . $conn->error;
        }
    } else {
        $error = "Please fill in all required fields.";
    }
}

addAuditLog($_SESSION['user_id'], "Accessed edit employee page for: " . $user['username'], $conn);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Employee - RST Loan System</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="icon"  href="logo.jpg">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    <?php include '../includes/sidebar.php'; ?>

    <div class="main-content">
        <div class="dashboard-header">
            <h1>Edit Employee Information</h1>
            <p>Edit employee account details</p>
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
                    <label for="username">Username</label>
                    <input type="text" id="username" value="<?php echo htmlspecialchars($user['username']); ?>" disabled class="disabled-input">
                    <small>Username cannot be changed</small>
                </div>
                
                <div class="form-group">
                    <label for="full_name">Full Name *</label>
                    <input type="text" id="full_name" name="full_name" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="email">Email Address *</label>
                    <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="location">Location</label>
                    <input type="text" id="location" name="location" value="<?php echo htmlspecialchars($user['location']); ?>">
                </div>
                
                <div class="form-group">
                    <label for="role">Role</label>
                    <input type="text" id="role" value="<?php echo ucfirst($user['role']); ?>" disabled class="disabled-input">
                    <small>Role cannot be changed</small>
                </div>
                
                <div class="form-group">
                    <label for="status">Status</label>
                    <input type="text" id="status" value="<?php echo ucfirst($user['status']); ?>" disabled class="disabled-input">
                    <small>Use activate/deactivate buttons to change status</small>
                </div>
                
                <div class="form-group">
                    <button type="submit" class="btn btn-primary">Update Information</button>
                    <a href="employee_management.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>

    <script src="../assets/js/script.js"></script>
</body>
</html>