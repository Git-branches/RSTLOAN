<?php
session_start();

// Enable error reporting for debugging
ini_set('display_errors', 1);
ini_set('log_errors', 1);
error_reporting(E_ALL);

// Authentication check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

// Dependencies
require_once "../config/db_connect.php";
require_once "../config/functions.php";

// PhilSMS API Configuration
define('PHILSMS_API_URL', 'https://app.philsms.com/api/v3/sms/send');
define('PHILSMS_API_TOKEN', '2607|gn0BfeBLJ2YMb7MbDLJWUSezkBPZFhHBrHkiNu9V');
define('PHILSMS_SENDER_ID', 'PhilSMS');

// Fetch loans
$sql = "SELECT l.*, u.full_name, u.email, u.contact_number 
        FROM loans l 
        JOIN users u ON l.user_id = u.id 
        WHERE l.status = 'approved' 
        ORDER BY l.date_requested DESC";
$result = $conn->query($sql);
if ($result === false) {
    error_log("Loan query failed: " . $conn->error);
}
$loans = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];

// Function to format phone number properly
function formatPhoneNumber($phone) {
    // Remove all non-numeric characters
    $phone = preg_replace('/[^0-9]/', '', $phone);
    
    error_log("Formatting phone: original = " . $phone);
    
    // Handle different formats
    if (substr($phone, 0, 3) === '639') {
        // Already in correct format (639xxxxxxxxx)
        $formatted = $phone;
    } elseif (substr($phone, 0, 2) === '63') {
        // Starts with 63 but missing 9
        $formatted = '63' . substr($phone, 2);
    } elseif (substr($phone, 0, 1) === '0') {
        // Starts with 0 (09xxxxxxxxx)
        $formatted = '63' . substr($phone, 1);
    } elseif (substr($phone, 0, 1) === '9') {
        // Just the 9xxxxxxxxx part
        $formatted = '63' . $phone;
    } else {
        $formatted = $phone;
    }
    
    error_log("Formatted phone: " . $formatted);
    
    // Validate: should be exactly 12 digits starting with 639
    if (preg_match('/^639[0-9]{9}$/', $formatted)) {
        return $formatted;
    }
    
    error_log("Invalid phone format after formatting: " . $formatted);
    return null;
}

// Function to send SMS via PhilSMS API
function sendPhilSMSSMS($phoneNumbers, $message, $conn, $adminId) {
    $url = PHILSMS_API_URL;
    $token = PHILSMS_API_TOKEN;
    $senderId = PHILSMS_SENDER_ID;

    // Log what we're about to send
    error_log("=== PhilSMS Send Request ===");
    error_log("URL: " . $url);
    error_log("Recipients: " . implode(',', $phoneNumbers));
    error_log("Message: " . $message);
    error_log("Sender ID: " . $senderId);

    $data = [
        'recipient' => implode(',', $phoneNumbers),
        'sender_id' => $senderId,
        'type' => 'plain',
        'message' => $message
    ];

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer ' . $token,
        'Content-Type: application/json',
        'Accept: application/json'
    ]);
    
    // Add timeout settings
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    error_log("=== PhilSMS Response ===");
    error_log("HTTP Code: " . $httpCode);
    error_log("Response: " . $response);
    error_log("cURL Error: " . $curlError);

    if ($curlError) {
        error_log("cURL Error occurred: " . $curlError);
        return ['success' => false, 'message' => 'Connection error: ' . $curlError];
    }

    $result = json_decode($response, true);

    if ($httpCode === 200 && isset($result['status']) && $result['status'] === 'success') {
        addAuditLog($adminId, "Sent SMS via PhilSMS to " . count($phoneNumbers) . " numbers", $conn);
        return ['success' => true, 'data' => $result['data'] ?? 'Message sent successfully', 'uid' => $result['data']['uid'] ?? null];
    } else {
        $errorMsg = $result['message'] ?? 'Unknown error (HTTP ' . $httpCode . ')';
        addAuditLog($adminId, "Failed to send SMS via PhilSMS: " . $errorMsg, $conn);
        return ['success' => false, 'message' => $errorMsg];
    }
}

// Function to view SMS details via PhilSMS API
function viewPhilSMSSMS($uid, $conn, $adminId) {
    $url = "https://app.philsms.com/api/v3/sms/" . $uid;
    $token = PHILSMS_API_TOKEN;

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer ' . $token,
        'Content-Type: application/json',
        'Accept: application/json'
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    error_log("PhilSMS View SMS: HTTP $httpCode, Response: $response, Error: $curlError");

    $result = json_decode($response, true);

    if ($httpCode === 200 && isset($result['status']) && $result['status'] === 'success') {
        addAuditLog($adminId, "Viewed SMS details for UID: " . $uid, $conn);
        return ['success' => true, 'data' => $result['data']];
    } else {
        $errorMsg = $result['message'] ?? 'Unknown error';
        addAuditLog($adminId, "Failed to view SMS details for UID: " . $uid . ": " . $errorMsg, $conn);
        return ['success' => false, 'message' => $errorMsg];
    }
}

// Function to log SMS to sms_reminders table
function logSMSReminder($loan_id, $recipient, $message, $status, $uid, $conn) {
    $scheduled_date = date('Y-m-d H:i:s');
    $sent_date = $status === 'sent' ? $scheduled_date : null;
    $sql = "INSERT INTO sms_reminders (loan_id, recipient, message, status, scheduled_date, sent_date, uid) 
            VALUES (?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    if ($stmt === false) {
        error_log("SMS log prepare failed: " . $conn->error);
        return false;
    }
    $stmt->bind_param("issssss", $loan_id, $recipient, $message, $status, $scheduled_date, $sent_date, $uid);
    if (!$stmt->execute()) {
        error_log("SMS log execute failed: " . $stmt->error);
        $stmt->close();
        return false;
    }
    $stmt->close();
    error_log("SMS logged successfully for loan_id: $loan_id, recipient: $recipient");
    return true;
}

// Handle SMS sending
$success = '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['send_reminders'])) {
    error_log("POST request received for SMS sending");
    $selected_loans = $_POST['selected_loans'] ?? [];
    $message = "Your benefits for SSS and Pag-IBIG have already been remitted.";
    
    error_log("Selected loans: " . print_r($selected_loans, true) . ", Message: $message");
    
    if (empty($selected_loans)) {
        $error = "Please select at least one loan.";
        error_log("Error: No loans selected");
    } elseif (strlen($message) > 160) {
        $error = "Message exceeds 160 characters.";
        error_log("Error: Message exceeds 160 characters");
    } else {
        $phoneNumbers = [];
        $loanData = [];
        $invalidNumbers = [];
        
        foreach ($selected_loans as $loan_id) {
            foreach ($loans as $loan) {
                if ($loan['loan_id'] == $loan_id) {
                    if (empty($loan['contact_number'])) {
                        $invalidNumbers[] = $loan['full_name'] . " (No phone number)";
                        error_log("No phone number for loan ID $loan_id");
                        continue;
                    }
                    
                    $phone = formatPhoneNumber($loan['contact_number']);
                    error_log("Phone conversion for loan ID $loan_id: {$loan['contact_number']} -> " . ($phone ?? 'NULL'));
                    
                    if ($phone) {
                        $phoneNumbers[] = $phone;
                        $loanData[$phone] = [
                            'loan_id' => $loan['loan_id'],
                            'full_name' => $loan['full_name']
                        ];
                    } else {
                        $invalidNumbers[] = $loan['full_name'] . " ({$loan['contact_number']})";
                        error_log("Invalid phone number for loan ID $loan_id: {$loan['contact_number']}");
                    }
                }
            }
        }
        
        error_log("Phone numbers to send: " . implode(',', $phoneNumbers));
        error_log("Invalid numbers: " . implode(', ', $invalidNumbers));
        
        if (!empty($invalidNumbers)) {
            $error = "Invalid phone numbers for: " . implode(', ', $invalidNumbers);
            error_log("Error: " . $error);
        } elseif (empty($phoneNumbers)) {
            $error = "No valid phone numbers found for selected loans.";
            error_log("Error: No valid phone numbers found");
        } else {
            $result = sendPhilSMSSMS($phoneNumbers, $message, $conn, $_SESSION['user_id']);
            error_log("PhilSMS result: " . print_r($result, true));
            
            if ($result['success']) {
                foreach ($phoneNumbers as $phone) {
                    $logSuccess = logSMSReminder(
                        $loanData[$phone]['loan_id'],
                        $phone,
                        $message,
                        'sent',
                        $result['uid'],
                        $conn
                    );
                    if ($logSuccess) {
                        error_log("SMS logged for loan ID {$loanData[$phone]['loan_id']}, recipient $phone");
                        addAuditLog(
                            $_SESSION['user_id'],
                            "Sent SMS reminder for loan LA-{$loanData[$phone]['loan_id']} to {$loanData[$phone]['full_name']}",
                            $conn
                        );
                    } else {
                        error_log("Failed to log SMS for loan ID {$loanData[$phone]['loan_id']}");
                    }
                }
                $_SESSION['success'] = "SMS reminders sent to " . count($phoneNumbers) . " borrowers via PhilSMS.";
            } else {
                foreach ($phoneNumbers as $phone) {
                    logSMSReminder(
                        $loanData[$phone]['loan_id'],
                        $phone,
                        $message,
                        'failed',
                        null,
                        $conn
                    );
                }
                $_SESSION['error'] = "Failed to send SMS: " . $result['message'];
            }
        }
    }
    header("Location: sms_reminders.php");
    exit();
}

// Handle SMS details view
if (isset($_GET['view_sms']) && !empty($_GET['uid'])) {
    $smsDetails = viewPhilSMSSMS($_GET['uid'], $conn, $_SESSION['user_id']);
    if ($smsDetails['success']) {
        $_SESSION['success'] = "SMS Details: " . json_encode($smsDetails['data']);
    } else {
        $_SESSION['error'] = "Failed to retrieve SMS details: " . $smsDetails['message'];
    }
    header("Location: sms_reminders.php");
    exit();
}

// Log access
addAuditLog($_SESSION['user_id'], "Accessed SMS reminders", $conn);

// Handle messages
$success = $_SESSION['success'] ?? '';
$error = $error ?: ($_SESSION['error'] ?? '');
unset($_SESSION['success'], $_SESSION['error']);

// Fetch SMS history
$sql = "SELECT sr.*, u.full_name 
        FROM sms_reminders sr 
        JOIN loans l ON sr.loan_id = l.loan_id 
        JOIN users u ON l.user_id = u.id 
        ORDER BY sr.scheduled_date DESC";
$result = $conn->query($sql);
if ($result === false) {
    error_log("SMS history query failed: " . $conn->error);
}
$sms_history = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SMS Reminders - RST Loan System</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="icon" href="logo.jpg">
    <style>
        :root {
            --primary-gradient: linear-gradient(135deg, #667eea, #764ba2);
            --card-bg: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
            --header-bg: linear-gradient(135deg, rgba(74, 85, 104, 0.9) 0%, rgba(45, 55, 72, 0.9) 100%);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        .main-content {
            margin: 2rem;
        }

        .dashboard-header {
            background: var(--header-bg), url('RST.jpg') center/cover no-repeat;
            color: white;
            padding: 50px 40px;
            border-radius: 20px;
            margin-bottom: 30px;
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.2);
            position: relative;
            overflow: hidden;
            animation: slideInDown 0.8s ease-out;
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
            text-shadow: 0 1px 5px rgba(0, 0, 0, 0.3);
            margin-left: 55px;
        }

        .dashboard-header:hover {
            transform: translateY(-5px);
            transition: transform 0.3s ease;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.3);
        }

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

        @keyframes slideInDown {
            from { opacity: 0; transform: translateY(-30px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes shine {
            0% { transform: rotate(45deg) translateX(-100%); }
            100% { transform: rotate(45deg) translateX(100%); }
        }

        .alert {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            font-weight: 500;
        }

        .alert-success {
            background: #10B981;
            color: white;
        }

        .alert-error {
            background: #EF4444;
            color: white;
        }

        .dashboard-card {
            background: var(--card-bg);
            border-radius: 20px;
            padding: 35px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.08), inset 0 1px 0 rgba(255, 255, 255, 0.8);
            border: 1px solid rgba(255, 255, 255, 0.9);
            position: relative;
            overflow: hidden;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            margin-bottom: 30px;
        }

        .dashboard-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--primary-gradient);
            border-radius: 20px 20px 0 0;
        }

        .dashboard-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 25px 80px rgba(0, 0, 0, 0.12);
        }

        .dashboard-card h2 {
            color: #2d3748;
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f1f5f9;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .dashboard-card h2::before {
            content: '📱';
            font-size: 1.3em;
        }

        .form-group {
            margin-bottom: 30px;
        }

        .form-group label {
            display: block;
            margin-bottom: 12px;
            font-weight: 600;
            color: #2d3748;
            font-size: 0.95rem;
            text-transform: uppercase;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .form-group label::before {
            content: '💬';
            font-size: 1.1rem;
        }

        .table-responsive {
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.08);
            background: white;
            max-height: 300px;
            overflow-y: auto;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.8rem;
            table-layout: fixed;
        }

        .data-table th,
        .data-table td {
            padding: 10px 12px;
            border-bottom: 1px solid #f1f5f9;
            color: #4a5568;
            font-weight: 500;
            text-align: left;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .data-table th {
            background: linear-gradient(135deg, #4a5568 0%, #2d3748 100%);
            color: white;
            font-size: 0.75rem;
            text-transform: uppercase;
            position: sticky;
            top: 0;
            z-index: 10;
        }

        .data-table th:nth-child(1) { width: 40px; }
        .data-table th:nth-child(2) { width: 80px; }
        .data-table th:nth-child(3) { width: 150px; }
        .data-table th:nth-child(4) { width: 120px; }
        .data-table th:nth-child(5) { width: 80px; }
        .data-table th:nth-child(6) { width: 80px; }

        .data-table tr:hover td {
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.05) 0%, rgba(118, 75, 162, 0.05) 100%);
        }

        .status-badge {
            padding: 4px 8px;
            border-radius: 16px;
            font-size: 0.7rem;
            font-weight: 700;
            text-transform: uppercase;
            color: white;
        }

        .status-badge.status-approved { background: linear-gradient(135deg, #10b981, #059669); }
        .status-badge.status-sent { background: linear-gradient(135deg, #10b981, #059669); }
        .status-badge.status-failed { background: linear-gradient(135deg, #ef4444, #b91c1c); }
        .status-badge.status-pending { background: linear-gradient(135deg, #f59e0b, #d97706); }

        .btn-primary {
            background: var(--primary-gradient);
            color: white;
            border: none;
            padding: 18px 35px;
            border-radius: 14px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.3);
            display: inline-flex;
            align-items: center;
            gap: 12px;
            width: 100%;
            justify-content: center;
        }

        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 35px rgba(102, 126, 234, 0.4);
        }

        .btn-details {
            background: linear-gradient(135deg, #3b82f6, #1e40af);
            color: white;
            border: none;
            padding: 6px 12px;
            border-radius: 8px;
            font-size: 0.8rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .btn-details:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
        }

        input[type="checkbox"] {
            width: 16px;
            height: 16px;
            border: 2px solid #cbd5e0;
            border-radius: 4px;
            appearance: none;
            background: white;
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative;
        }

        input[type="checkbox"]:checked {
            background: var(--primary-gradient);
            border-color: #667eea;
        }

        input[type="checkbox"]:checked::before {
            content: '✓';
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            color: white;
            font-weight: bold;
            font-size: 10px;
        }

        .text-center {
            text-align: center;
            padding: 30px 20px;
            color: #718096;
            font-style: italic;
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
        }

        .sms-credit {
            font-size: 0.9rem;
            color: #4a5568;
            margin-top: 10px;
            padding: 10px;
            background: rgba(102, 126, 234, 0.05);
            border-radius: 8px;
            border-left: 3px solid #667eea;
        }

        @media (max-width: 768px) {
            .dashboard-header { padding: 40px 30px; border-radius: 16px; }
            .dashboard-header h1 { font-size: 2rem; }
            .dashboard-card { padding: 25px; }
            .data-table th, .data-table td { padding: 8px 10px; font-size: 0.75rem; }
            .status-badge { padding: 3px 6px; font-size: 0.65rem; }
            .btn-details { padding: 4px 8px; font-size: 0.7rem; }
        }

        @media (max-width: 480px) {
            .dashboard-header { padding: 30px 20px; border-radius: 12px; }
            .dashboard-header h1 { font-size: 1.8rem; }
            .data-table th, .data-table td { padding: 6px 8px; font-size: 0.7rem; }
            .status-badge { padding: 2px 5px; font-size: 0.6rem; }
            .btn-details { padding: 3px 6px; font-size: 0.6rem; }
        }
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>
    <?php include '../includes/sidebar.php'; ?>

    <div class="main-content">
        <div class="dashboard-header">
            <h1>SMS Reminders</h1>
            <p>Send SMS reminders for due payments via PhilSMS</p>
            <div class="sms-credit">Contact: Ej Romero for SMS credits</div>
        </div>

        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <div class="dashboard-card">
            <h2>Send SMS Reminders</h2>
            <form method="post" action="">
                <div class="form-group">
                    <label>Select Loans to Notify:</label>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th><input type="checkbox" id="select_all"></th>
                                    <th>Loan ID</th>
                                    <th>Borrower</th>
                                    <th>Contact Number</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($loans): ?>
                                    <?php foreach ($loans as $loan): ?>
                                        <tr>
                                            <td><input type="checkbox" name="selected_loans[]" value="<?php echo htmlspecialchars($loan['loan_id']); ?>" class="loan-checkbox"></td>
                                            <td>LA-<?php echo htmlspecialchars($loan['loan_id']); ?></td>
                                            <td><?php echo htmlspecialchars($loan['full_name']); ?></td>
                                            <td><?php echo htmlspecialchars($loan['contact_number'] ?? 'N/A'); ?></td>
                                            <td>₱<?php echo number_format($loan['loan_amount'], 2); ?></td>
                                            <td><span class="status-badge status-approved">Approved</span></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="6" class="text-center">No approved loans found.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="form-group">
                    <button type="submit" name="send_reminders" class="btn-primary">
                        <i class="fas fa-paper-plane"></i> Send SMS Reminders via PhilSMS
                    </button>
                </div>
            </form>
        </div>

        <div class="dashboard-card">
            <h2>SMS History</h2>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Recipient</th>
                            <th>Message</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($sms_history): ?>
                            <?php foreach ($sms_history as $sms): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars(date('Y-m-d H:i:s', strtotime($sms['scheduled_date']))); ?></td>
                                    <td><?php echo htmlspecialchars($sms['full_name'] . ' (' . $sms['recipient'] . ')'); ?></td>
                                    <td><?php echo htmlspecialchars($sms['message']); ?></td>
                                    <td><span class="status-badge status-<?php echo strtolower($sms['status']); ?>"><?php echo ucfirst(htmlspecialchars($sms['status'])); ?></span></td>
                                    <td>
                                        <?php if ($sms['uid'] && $sms['status'] === 'sent'): ?>
                                            <a href="?view_sms=1&uid=<?php echo urlencode($sms['uid']); ?>" class="btn-details">View Details</a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="5" class="text-center">No SMS history yet.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const selectAll = document.getElementById('select_all');
            const loanCheckboxes = document.querySelectorAll('.loan-checkbox');

            if (selectAll) {
                selectAll.addEventListener('change', () => {
                    loanCheckboxes.forEach(checkbox => checkbox.checked = selectAll.checked);
                });
            }
        });
    </script>
</body>
</html>