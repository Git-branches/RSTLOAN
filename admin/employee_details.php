<?php
session_start();
require_once '../config/db_connect.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

// Initialize variables
$employees = array();
$error = '';

// Get all employees with their loan details using MySQLi
// Get all employees with their loan details using MySQLi
$sql = "
    SELECT 
        u.id,
        u.username,
        u.full_name,
        u.email,
        u.contact_number,
        u.role,
        u.status,
        u.location,
        u.date_registered,
        el.id_no,
        el.department,
        el.date_of_hire,
        el.account_no,
        el.sss_no,
        el.pagibig_no,
        el.loan_approved_date,
        el.loan_amortization_start,
        el.payment_terms,
        el.interest_rate,
        el.monthly_amortization,
        el.monthly_interest,
        l.loan_id,
        l.loan_amount,
        l.loan_term,
        l.status as loan_status,
        l.date_requested,
        l.date_approved,
        COUNT(DISTINCT p.payment_id) as total_payments,
        COALESCE(SUM(p.amount_paid), 0) as total_amount_paid
    FROM users u
    LEFT JOIN employee_loans el ON u.id = el.user_id
    LEFT JOIN loans l ON u.id = l.user_id
    LEFT JOIN payments p ON l.loan_id = p.loan_id
    WHERE u.role IN ('employee', 'staff')
    GROUP BY u.id, l.loan_id
    ORDER BY u.full_name, l.date_requested DESC
";

$result = $conn->query($sql);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $employees[] = $row;
    }
} else {
    $error = "Error fetching employees: " . $conn->error;
}

// Handle employee search
$search = '';
if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search = trim($_GET['search']);
    $sql = "
        SELECT 
            u.id,
            u.username,
            u.full_name,
            u.email,
            u.contact_number,
            u.role,
            u.status,
            u.location,
            u.date_registered,
            el.id_no,
            el.department,
            el.date_of_hire,
            el.account_no,
            el.sss_no,
            el.pagibig_no,
            el.loan_approved_date,
            el.loan_amortization_start,
            el.payment_terms,
            el.interest_rate,
            el.monthly_amortization,
            el.monthly_interest,
            l.loan_id,
            l.loan_amount,
            l.loan_term,
            l.status as loan_status,
            l.date_requested,
            l.date_approved,
            COUNT(DISTINCT p.payment_id) as total_payments,
            COALESCE(SUM(p.amount_paid), 0) as total_amount_paid
        FROM users u
        LEFT JOIN employee_loans el ON u.id = el.user_id
        LEFT JOIN loans l ON u.id = l.user_id
        LEFT JOIN payments p ON l.loan_id = p.loan_id
        WHERE u.role IN ('employee', 'staff')
        AND (u.full_name LIKE ? OR u.email LIKE ? OR u.username LIKE ? OR el.id_no LIKE ?)
        GROUP BY u.id, l.loan_id
        ORDER BY u.full_name, l.date_requested DESC
    ";
    
    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $searchTerm = "%$search%";
        $stmt->bind_param("ssss", $searchTerm, $searchTerm, $searchTerm, $searchTerm);
        $stmt->execute();
        $result = $stmt->get_result();
        $employees = array();
        while ($row = $result->fetch_assoc()) {
            $employees[] = $row;
        }
        $stmt->close();
    } else {
        $error = "Error preparing search: " . $conn->error;
    }
}

// Handle Export All to Excel
if (isset($_POST['export_all_excel'])) {
    // Include PHPExcel library (simplified version)
    require_once '../assets/phpexcel/Classes/PHPExcel.php';
    
    // Create new PHPExcel object
    $objPHPExcel = new PHPExcel();
    
    // Set document properties
    $objPHPExcel->getProperties()->setCreator("RST Loan System")
                                 ->setLastModifiedBy("RST Loan System")
                                 ->setTitle("All Employees Details")
                                 ->setSubject("Employees Information")
                                 ->setDescription("Export of all employees data")
                                 ->setKeywords("employees loan data")
                                 ->setCategory("Data export");
    
    // Add header data
    $objPHPExcel->setActiveSheetIndex(0)
                ->setCellValue('A1', 'Employee ID')
                ->setCellValue('B1', 'Full Name')
                ->setCellValue('C1', 'Username')
                ->setCellValue('D1', 'Email')
                ->setCellValue('E1', 'Contact Number')  // ADD THIS COLUMN
                ->setCellValue('F1', 'Role')  // CHANGED FROM E1 TO F1
                ->setCellValue('G1', 'Status')  // CHANGED FROM F1 TO G1
                ->setCellValue('H1', 'Location')  // CHANGED FROM G1 TO H1
                ->setCellValue('H1', 'Date Registered')
                ->setCellValue('I1', 'Department')
                ->setCellValue('J1', 'Date of Hire')
                ->setCellValue('K1', 'Account No')
                ->setCellValue('L1', 'SSS No')
                ->setCellValue('M1', 'Pag-IBIG No')
                ->setCellValue('N1', 'Loan Amount')
                ->setCellValue('O1', 'Interest Rate')
                ->setCellValue('P1', 'Loan Term')
                ->setCellValue('Q1', 'Monthly Amortization')
                ->setCellValue('R1', 'Monthly Interest')
                ->setCellValue('S1', 'Payment Terms')
                ->setCellValue('T1', 'Loan Approved Date')
                ->setCellValue('U1', 'Amortization Start')
                ->setCellValue('V1', 'Loan Status')
                ->setCellValue('W1', 'Total Payments')
                ->setCellValue('X1', 'Total Amount Paid');
    
    // Add data
    // Add data
    $row = 2;
    foreach ($employees as $employee) {
        $objPHPExcel->setActiveSheetIndex(0)
                    ->setCellValue('A' . $row, isset($employee['id_no']) ? $employee['id_no'] : 'N/A')
                    ->setCellValue('B' . $row, isset($employee['full_name']) ? $employee['full_name'] : 'N/A')
                    ->setCellValue('C' . $row, isset($employee['username']) ? $employee['username'] : 'N/A')
                    ->setCellValue('D' . $row, isset($employee['email']) ? $employee['email'] : 'N/A')
                    ->setCellValue('E' . $row, isset($employee['contact_number']) ? $employee['contact_number'] : 'N/A')
                    ->setCellValue('F' . $row, ucfirst(isset($employee['role']) ? $employee['role'] : 'employee'))
                    ->setCellValue('G' . $row, ucfirst(isset($employee['status']) ? $employee['status'] : 'active'))
                    ->setCellValue('H' . $row, isset($employee['location']) ? $employee['location'] : 'N/A')
                    ->setCellValue('I' . $row, isset($employee['date_registered']) ? $employee['date_registered'] : 'N/A')
                    ->setCellValue('J' . $row, isset($employee['department']) ? $employee['department'] : 'N/A')
                    ->setCellValue('K' . $row, isset($employee['date_of_hire']) ? $employee['date_of_hire'] : 'N/A')
                    ->setCellValue('L' . $row, isset($employee['account_no']) ? $employee['account_no'] : 'N/A')
                    ->setCellValue('M' . $row, isset($employee['sss_no']) ? $employee['sss_no'] : 'N/A')
                    ->setCellValue('N' . $row, isset($employee['pagibig_no']) ? $employee['pagibig_no'] : 'N/A')
                    ->setCellValue('O' . $row, isset($employee['loan_amount']) && $employee['loan_amount'] ? '₱' . number_format($employee['loan_amount'], 2) : 'No Loan')
                    ->setCellValue('P' . $row, isset($employee['interest_rate']) && $employee['interest_rate'] ? $employee['interest_rate'] . '%' : 'N/A')
                    ->setCellValue('Q' . $row, isset($employee['loan_term']) && $employee['loan_term'] ? $employee['loan_term'] . ' months' : 'N/A')
                    ->setCellValue('R' . $row, isset($employee['monthly_amortization']) && $employee['monthly_amortization'] ? '₱' . number_format($employee['monthly_amortization'], 2) : 'N/A')
                    ->setCellValue('S' . $row, isset($employee['monthly_interest']) && $employee['monthly_interest'] ? '₱' . number_format($employee['monthly_interest'], 2) : 'N/A')
                    ->setCellValue('T' . $row, isset($employee['payment_terms']) && $employee['payment_terms'] ? $employee['payment_terms'] . ' months' : 'N/A')
                    ->setCellValue('U' . $row, isset($employee['loan_approved_date']) ? $employee['loan_approved_date'] : 'N/A')
                    ->setCellValue('V' . $row, isset($employee['loan_amortization_start']) ? $employee['loan_amortization_start'] : 'N/A')
                    ->setCellValue('W' . $row, ucfirst(isset($employee['loan_status']) ? $employee['loan_status'] : 'No Loan'))
                    ->setCellValue('X' . $row, isset($employee['total_payments']) ? $employee['total_payments'] : '0')
                    ->setCellValue('Y' . $row, isset($employee['total_amount_paid']) && $employee['total_amount_paid'] ? '₱' . number_format($employee['total_amount_paid'], 2) : '₱0.00');
        $row++;
    }
    
    // Set column widths
        // Set column widths
    $objPHPExcel->getActiveSheet()->getColumnDimension('A')->setWidth(15);
    $objPHPExcel->getActiveSheet()->getColumnDimension('B')->setWidth(25);
    $objPHPExcel->getActiveSheet()->getColumnDimension('C')->setWidth(15);
    $objPHPExcel->getActiveSheet()->getColumnDimension('D')->setWidth(25);
    $objPHPExcel->getActiveSheet()->getColumnDimension('E')->setWidth(15);
    $objPHPExcel->getActiveSheet()->getColumnDimension('F')->setWidth(12);
    $objPHPExcel->getActiveSheet()->getColumnDimension('G')->setWidth(12);
    $objPHPExcel->getActiveSheet()->getColumnDimension('H')->setWidth(20);
    $objPHPExcel->getActiveSheet()->getColumnDimension('I')->setWidth(18);
    $objPHPExcel->getActiveSheet()->getColumnDimension('J')->setWidth(20);
    $objPHPExcel->getActiveSheet()->getColumnDimension('K')->setWidth(15);
    $objPHPExcel->getActiveSheet()->getColumnDimension('L')->setWidth(15);
    $objPHPExcel->getActiveSheet()->getColumnDimension('M')->setWidth(15);
    $objPHPExcel->getActiveSheet()->getColumnDimension('N')->setWidth(15);
    $objPHPExcel->getActiveSheet()->getColumnDimension('O')->setWidth(15);
    $objPHPExcel->getActiveSheet()->getColumnDimension('P')->setWidth(15);
    $objPHPExcel->getActiveSheet()->getColumnDimension('Q')->setWidth(12);
    $objPHPExcel->getActiveSheet()->getColumnDimension('R')->setWidth(20);
    $objPHPExcel->getActiveSheet()->getColumnDimension('S')->setWidth(18);
    $objPHPExcel->getActiveSheet()->getColumnDimension('T')->setWidth(15);
    $objPHPExcel->getActiveSheet()->getColumnDimension('U')->setWidth(18);
    $objPHPExcel->getActiveSheet()->getColumnDimension('V')->setWidth(18);
    $objPHPExcel->getActiveSheet()->getColumnDimension('W')->setWidth(15);
    $objPHPExcel->getActiveSheet()->getColumnDimension('X')->setWidth(15);
    $objPHPExcel->getActiveSheet()->getColumnDimension('Y')->setWidth(18);
    
    // Style the header
    $headerStyle = array(
        'font' => array('bold' => true, 'color' => array('rgb' => 'FFFFFF')),
        'fill' => array(
            'type' => PHPExcel_Style_Fill::FILL_SOLID,
            'color' => array('rgb' => '3498db')
        ),
        'borders' => array(
            'allborders' => array(
                'style' => PHPExcel_Style_Border::BORDER_THIN
            )
        )
    );
    
    $objPHPExcel->getActiveSheet()->getStyle('A1:Y1')->applyFromArray($headerStyle);
    
    // Set auto filter
    $objPHPExcel->getActiveSheet()->setAutoFilter('A1:Y1');
    
    // Rename worksheet
    $objPHPExcel->getActiveSheet()->setTitle('Employees Data');
    
    // Set active sheet index to the first sheet, so Excel opens this as the first sheet
    $objPHPExcel->setActiveSheetIndex(0);
    
    // Redirect output to a client's web browser (Excel2007)
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment;filename="All_Employees_Details_' . date('Y-m-d') . '.xlsx"');
    header('Cache-Control: max-age=0');
    
    $objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel2007');
    $objWriter->save('php://output');
    exit();
}

$current_page = 'employee_details.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Details - RST Loan System</title>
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
            <h1><i class="fas fa-id-card"></i> Employee Details</h1>
            <p>Manage and view all employee information and loan details</p>
        </div>

        <!-- Search and Action Bar -->
        <div class="search-filter-bar">
            <div class="search-box">
                <i class="fas fa-search"></i>
                <input type="text" id="searchInput" placeholder="Search by Name, Email, Username, or ID No..." 
                       value="<?php echo htmlspecialchars($search); ?>">
                <div class="search-loading" id="searchLoading">
                    <i class="fas fa-spinner fa-spin"></i>
                </div>
            </div>
            <div class="action-buttons">
                <button class="btn btn-primary" onclick="printAllEmployees()">
                    <i class="fas fa-print"></i> Print All
                </button>
                <form method="POST" style="display: inline;">
                    <button type="submit" name="export_all_excel" class="btn btn-success">
                        <i class="fas fa-file-excel"></i> Export to Excel
                    </button>
                </form>
                <?php if (!empty($search)): ?>
                    <a href="employee_details.php" class="btn btn-info">
                        <i class="fas fa-times"></i> Clear Search
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-error" style="background: #fed7d7; color: #742a2a; padding: 15px; border-radius: 12px; margin-bottom: 20px;">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <!-- Employees Table -->
        <div class="dashboard-card">
            <h2><i class="fas fa-users"></i> Employee List</h2>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Employee</th>
                            <th>Contact Info</th>
                            <th>Department</th>
                            <th>Status</th>
                            <th>Loan Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="employeesTableBody">
                        <?php 
                        $uniqueEmployees = array();
                        foreach ($employees as $employee) {
                            $uniqueEmployees[$employee['id']] = $employee;
                        }
                        ?>
                        
                        <?php if (empty($uniqueEmployees)): ?>
                            <tr>
                                <td colspan="6" class="no-data">
                                    <i class="fas fa-users"></i>
                                    <h3>No employees found</h3>
                                    <p><?php echo empty($search) ? 'No employees in the system.' : 'No employees match your search criteria.'; ?></p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($uniqueEmployees as $employee): ?>
                                <tr>
                                    <td>
                                        <div style="display: flex; align-items: center; gap: 12px;">
                                            <div class="employee-avatar">
                                                <?php 
                                                $firstName = isset($employee['full_name']) ? substr($employee['full_name'], 0, 1) : 'U';
                                                echo strtoupper($firstName); 
                                                ?>
                                            </div>
                                            <div>
                                                <div style="font-weight: 600; color: #2d3748;"><?php echo htmlspecialchars(isset($employee['full_name']) ? $employee['full_name'] : 'Unknown'); ?></div>
                                                <div style="font-size: 12px; color: #64748b;">ID: <?php echo htmlspecialchars(isset($employee['id_no']) ? $employee['id_no'] : 'N/A'); ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <div style="font-weight: 500;"><?php echo htmlspecialchars(isset($employee['email']) ? $employee['email'] : 'N/A'); ?></div>
                                        <div style="font-size: 12px; color: #64748b;"><?php echo htmlspecialchars(isset($employee['contact_number']) ? $employee['contact_number'] : 'No Contact'); ?></div>  <!-- ADD CONTACT NUMBER -->
                                        <div style="font-size: 12px; color: #64748b;"><?php echo htmlspecialchars(isset($employee['location']) ? $employee['location'] : 'N/A'); ?></div>
                                    </td>
                                    <td>
                                        <div style="font-weight: 500;"><?php echo htmlspecialchars(isset($employee['department']) ? $employee['department'] : 'No Department'); ?></div>
                                        <div style="font-size: 12px; color: #64748b;"><?php echo ucfirst(isset($employee['role']) ? $employee['role'] : 'employee'); ?></div>
                                    </td>
                                    <td>
                                        <span class="status-badge <?php echo (isset($employee['status']) && $employee['status'] === 'active') ? 'status-active' : 'status-inactive'; ?>">
                                            <?php echo ucfirst(isset($employee['status']) ? $employee['status'] : 'active'); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if (isset($employee['loan_amount']) && $employee['loan_amount']): ?>
                                            <span class="status-badge status-<?php echo isset($employee['loan_status']) ? $employee['loan_status'] : 'pending'; ?>">
                                                <?php echo ucfirst(isset($employee['loan_status']) ? $employee['loan_status'] : 'Pending'); ?>
                                            </span>
                                            <div style="font-size: 12px; color: #64748b; margin-top: 4px;">
                                                ₱<?php echo number_format($employee['loan_amount'], 2); ?>
                                            </div>
                                        <?php else: ?>
                                            <span style="color: #64748b; font-size: 12px;">No Loan</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="action-buttons-table">
                                            <button class="btn btn-sm btn-info" onclick="openEmployeeDetailsSidebar(<?php echo htmlspecialchars(json_encode($employee), ENT_QUOTES, 'UTF-8'); ?>)">
                                                <i class="fas fa-eye"></i> View
                                            </button>
                                            <button class="btn btn-sm btn-warning" onclick="editEmployee(<?php echo $employee['id']; ?>)">
                                                <i class="fas fa-edit"></i> Edit
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Employee Details Sidebar -->
    <div id="employeeDetailsSidebar" class="employee-details-sidebar">
        <div class="sidebar-header">
            <h3>👤 Employee Details</h3>
            <button class="close-btn" onclick="closeEmployeeDetailsSidebar()">&times;</button>
        </div>
        
        <div class="sidebar-content">
            <div class="employee-profile">
                <div class="profile-header">
                    <div class="avatar" id="sidebarAvatar">📷</div>
                    <h4 id="sidebarEmpName">-</h4>
                    <p id="sidebarEmpRole">-</p>
                </div>
                
                <div class="details-grid">
                    <!-- Personal Information -->
                    <div class="detail-item">
                        <label>Employee ID:</label>
                        <span id="sidebarEmpIdNo">-</span>
                    </div>
                    <div class="detail-item">
                        <label>Username:</label>
                        <span id="sidebarUsername">-</span>
                    </div>
                    <div class="detail-item">
                        <label>Email:</label>
                        <span id="sidebarEmail">-</span>
                    </div>
                    <!-- ADD CONTACT NUMBER FIELD -->
                    <div class="detail-item">
                        <label>Contact Number:</label>
                        <span id="sidebarContactNumber">-</span>
                    </div>
                    <div class="detail-item">
                        <label>Location:</label>
                        <span id="sidebarLocation">-</span>
                    </div>
                    <div class="detail-item">
                        <label>Status:</label>
                        <span id="sidebarStatus">-</span>
                    </div>
                    <div class="detail-item">
                        <label>Date Registered:</label>
                        <span id="sidebarDateRegistered">-</span>
                    </div>

                    <!-- Employment Details -->
                    <div class="detail-item">
                        <label>Department:</label>
                        <span id="sidebarDepartment">-</span>
                    </div>
                    <div class="detail-item">
                        <label>Date of Hire:</label>
                        <span id="sidebarDateOfHire">-</span>
                    </div>
                    <div class="detail-item">
                        <label>Account No:</label>
                        <span id="sidebarAccountNo">-</span>
                    </div>
                    <div class="detail-item">
                        <label>SSS No:</label>
                        <span id="sidebarSssNo">-</span>
                    </div>
                    <div class="detail-item">
                        <label>Pag-IBIG No:</label>
                        <span id="sidebarPagibigNo">-</span>
                    </div>

                    <!-- Loan Information -->
                    <div class="loan-section">
                        <h5>Loan Information</h5>
                        <div class="detail-item">
                            <label>Loan Amount:</label>
                            <span id="sidebarLoanAmount">-</span>
                        </div>
                        <div class="detail-item">
                            <label>Interest Rate:</label>
                            <span id="sidebarInterestRate">-</span>
                        </div>
                        <div class="detail-item">
                            <label>Loan Term:</label>
                            <span id="sidebarLoanTerm">-</span>
                        </div>
                        <div class="detail-item">
                            <label>Monthly Amortization:</label>
                            <span id="sidebarMonthlyAmortization">-</span>
                        </div>
                        <div class="detail-item">
                            <label>Monthly Interest:</label>
                            <span id="sidebarMonthlyInterest">-</span>
                        </div>
                        <div class="detail-item">
                            <label>Payment Terms:</label>
                            <span id="sidebarPaymentTerms">-</span>
                        </div>
                        <div class="detail-item">
                            <label>Loan Approved Date:</label>
                            <span id="sidebarLoanApprovedDate">-</span>
                        </div>
                        <div class="detail-item">
                            <label>Amortization Start:</label>
                            <span id="sidebarAmortizationStart">-</span>
                        </div>
                        <div class="detail-item">
                            <label>Loan Status:</label>
                            <span id="sidebarLoanStatus">-</span>
                        </div>
                        <div class="detail-item">
                            <label>Total Payments:</label>
                            <span id="sidebarTotalPayments">-</span>
                        </div>
                        <div class="detail-item">
                            <label>Total Amount Paid:</label>
                            <span id="sidebarTotalAmountPaid">-</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="sidebar-actions">
                <button class="btn btn-primary" onclick="printEmployeeDetails()">
                    <i class="fas fa-print"></i> Print Profile
                </button>
                <button class="btn btn-success" onclick="exportEmployeeToExcel()">
                    <i class="fas fa-file-excel"></i> Export to Excel
                </button>
            </div>
        </div>
    </div>

    <div id="sidebarOverlay" class="sidebar-overlay" onclick="closeEmployeeDetailsSidebar()"></div>

<script>
// Search functionality
let searchTimeout;
const searchInput = document.getElementById('searchInput');
const searchLoading = document.getElementById('searchLoading');

searchInput.addEventListener('input', function() {
    clearTimeout(searchTimeout);
    const searchTerm = this.value.trim();
    
    searchLoading.style.display = 'block';
    
    searchTimeout = setTimeout(() => {
        performSearch(searchTerm);
    }, 500);
});

function performSearch(searchTerm) {
    const xhr = new XMLHttpRequest();
    xhr.open('GET', `employee_details.php?search=${encodeURIComponent(searchTerm)}`, true);
    
    xhr.onload = function() {
        searchLoading.style.display = 'none';
        
        if (xhr.status === 200) {
            const tempDiv = document.createElement('div');
            tempDiv.innerHTML = xhr.responseText;
            const newTableBody = tempDiv.querySelector('#employeesTableBody');
            if (newTableBody) {
                document.getElementById('employeesTableBody').innerHTML = newTableBody.innerHTML;
            }
        }
    };
    
    xhr.onerror = function() {
        searchLoading.style.display = 'none';
    };
    
    xhr.send();
}

// Employee Details Sidebar Functions
function openEmployeeDetailsSidebar(employeeData) {
    // Populate data
    document.getElementById('sidebarEmpName').textContent = employeeData.full_name || '-';
    document.getElementById('sidebarEmpRole').textContent = (employeeData.role || 'employee').toUpperCase();
    document.getElementById('sidebarEmpIdNo').textContent = employeeData.id_no || '-';
    document.getElementById('sidebarUsername').textContent = employeeData.username || '-';
    document.getElementById('sidebarEmail').textContent = employeeData.email || '-';
    document.getElementById('sidebarContactNumber').textContent = employeeData.contact_number || 'No Contact';
    document.getElementById('sidebarLocation').textContent = employeeData.location || '-';
    document.getElementById('sidebarStatus').textContent = (employeeData.status || 'active').toUpperCase();
    document.getElementById('sidebarDateRegistered').textContent = formatDate(employeeData.date_registered) || '-';
    document.getElementById('sidebarDepartment').textContent = employeeData.department || '-';
    document.getElementById('sidebarDateOfHire').textContent = formatDate(employeeData.date_of_hire) || '-';
    document.getElementById('sidebarAccountNo').textContent = employeeData.account_no || '-';
    document.getElementById('sidebarSssNo').textContent = employeeData.sss_no || '-';
    document.getElementById('sidebarPagibigNo').textContent = employeeData.pagibig_no || '-';

    // Loan Information
    document.getElementById('sidebarLoanAmount').textContent = employeeData.loan_amount ? '₱' + Number(employeeData.loan_amount).toLocaleString() : 'No Loan';
    document.getElementById('sidebarInterestRate').textContent = employeeData.interest_rate ? employeeData.interest_rate + '%' : '-';
    document.getElementById('sidebarLoanTerm').textContent = employeeData.loan_term ? employeeData.loan_term + ' months' : '-';
    document.getElementById('sidebarMonthlyAmortization').textContent = employeeData.monthly_amortization ? '₱' + Number(employeeData.monthly_amortization).toLocaleString() : '-';
    document.getElementById('sidebarMonthlyInterest').textContent = employeeData.monthly_interest ? '₱' + Number(employeeData.monthly_interest).toLocaleString() : '-';
    document.getElementById('sidebarPaymentTerms').textContent = employeeData.payment_terms ? employeeData.payment_terms + ' months' : '-';
    document.getElementById('sidebarLoanApprovedDate').textContent = formatDate(employeeData.loan_approved_date) || '-';
    document.getElementById('sidebarAmortizationStart').textContent = formatDate(employeeData.loan_amortization_start) || '-';
    document.getElementById('sidebarLoanStatus').textContent = (employeeData.loan_status || 'No Loan').toUpperCase();
    document.getElementById('sidebarTotalPayments').textContent = employeeData.total_payments || '0';
    document.getElementById('sidebarTotalAmountPaid').textContent = employeeData.total_amount_paid ? '₱' + Number(employeeData.total_amount_paid).toLocaleString() : '₱0';

    // Set avatar
    const avatar = document.getElementById('sidebarAvatar');
    const firstName = (employeeData.full_name || 'U').charAt(0).toUpperCase();
    avatar.textContent = firstName;
    
    // Show sidebar
    document.getElementById('employeeDetailsSidebar').classList.add('active');
    document.getElementById('sidebarOverlay').classList.add('active');
}

function closeEmployeeDetailsSidebar() {
    document.getElementById('employeeDetailsSidebar').classList.remove('active');
    document.getElementById('sidebarOverlay').classList.remove('active');
}

// Utility Functions
function formatDate(dateString) {
    if (!dateString) return '-';
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'long',
        day: 'numeric'
    });
}

function printEmployeeDetails() {
    window.print();
}

function printAllEmployees() {
    window.print();
}

function editEmployee(employeeId) {
    // Implement edit functionality
    window.location.href = `edit_employee.php?id=${employeeId}`;
}

function exportEmployeeToExcel() {
    // Simple CSV export
    const employeeData = [
        ['Employee Details', ''],
        ['Employee Name', document.getElementById('sidebarEmpName').textContent],
        ['Role', document.getElementById('sidebarEmpRole').textContent],
        ['Employee ID', document.getElementById('sidebarEmpIdNo').textContent],
        ['Username', document.getElementById('sidebarUsername').textContent],
        ['Email', document.getElementById('sidebarEmail').textContent],
        ['Contact Number', document.getElementById('sidebarContactNumber').textContent],
        ['Location', document.getElementById('sidebarLocation').textContent],
        ['Status', document.getElementById('sidebarStatus').textContent],
        ['Date Registered', document.getElementById('sidebarDateRegistered').textContent],
        ['Department', document.getElementById('sidebarDepartment').textContent],
        ['Date of Hire', document.getElementById('sidebarDateOfHire').textContent],
        ['Account No', document.getElementById('sidebarAccountNo').textContent],
        ['SSS No', document.getElementById('sidebarSssNo').textContent],
        ['Pag-IBIG No', document.getElementById('sidebarPagibigNo').textContent],
        ['', ''],
        ['Loan Information', ''],
        ['Loan Amount', document.getElementById('sidebarLoanAmount').textContent],
        ['Interest Rate', document.getElementById('sidebarInterestRate').textContent],
        ['Loan Term', document.getElementById('sidebarLoanTerm').textContent],
        ['Monthly Amortization', document.getElementById('sidebarMonthlyAmortization').textContent],
        ['Monthly Interest', document.getElementById('sidebarMonthlyInterest').textContent],
        ['Payment Terms', document.getElementById('sidebarPaymentTerms').textContent],
        ['Loan Approved Date', document.getElementById('sidebarLoanApprovedDate').textContent],
        ['Amortization Start', document.getElementById('sidebarAmortizationStart').textContent],
        ['Loan Status', document.getElementById('sidebarLoanStatus').textContent],
        ['Total Payments', document.getElementById('sidebarTotalPayments').textContent],
        ['Total Amount Paid', document.getElementById('sidebarTotalAmountPaid').textContent]
    ];
    
    let csvContent = "data:text/csv;charset=utf-8,";
    employeeData.forEach(row => {
        csvContent += row.join(",") + "\r\n";
    });
    
    const encodedUri = encodeURI(csvContent);
    const link = document.createElement("a");
    link.setAttribute("href", encodedUri);
    link.setAttribute("download", "Employee_Details.csv");
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}

// Event Listeners
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeEmployeeDetailsSidebar();
    }
});

document.getElementById('sidebarOverlay').addEventListener('click', closeEmployeeDetailsSidebar);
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

.search-filter-bar {
    background: white;
    padding: 20px;
    border-radius: 12px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
    margin-bottom: 25px;
    display: flex;
    gap: 15px;
    align-items: center;
    flex-wrap: wrap;
}

.search-box {
    position: relative;
    flex: 1;
    min-width: 300px;
}

.search-box i {
    position: absolute;
    left: 15px;
    top: 50%;
    transform: translateY(-50%);
    color: #64748b;
}

.search-box input {
    width: 50%;
    padding: 12px 15px 12px 45px;
    border: 2px solid #e2e8f0;
    border-radius: 10px;
    font-size: 14px;
    transition: all 0.3s ease;
}

.search-box input:focus {
    outline: none;
    border-color: #667eea;
    box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
}

.search-loading {
    display: none;
    position: absolute;
    right: 15px;
    top: 50%;
    transform: translateY(-50%);
    color: #667eea;
}

.action-buttons {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

.btn {
    padding: 10px 20px;
    border: none;
    border-radius: 8px;
    font-weight: 600;
    font-size: 14px;
    cursor: pointer;
    transition: all 0.3s ease;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    text-decoration: none;
}

.btn-primary {
    background: #667eea;
    color: white;
}

.btn-success {
    background: #10b981;
    color: white;
}

.btn-info {
    background: #06b6d4;
    color: white;
}

.btn-warning {
    background: #f59e0b;
    color: white;
}

.btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
}

.dashboard-card {
    background: white;
    border-radius: 15px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
    overflow: hidden;
    margin-bottom: 25px;
}

.dashboard-card h2 {
    padding: 25px 25px 20px;
    margin: 0;
    font-size: 1.4rem;
    font-weight: 700;
    color: #2d3748;
    display: flex;
    align-items: center;
    gap: 10px;
    border-bottom: 2px solid #f7fafc;
}

.table-responsive {
    overflow-x: auto;
}

.data-table {
    width: 100%;
    border-collapse: collapse;
}

.data-table thead {
    background: #f8fafc;
}

.data-table th {
    padding: 15px 20px;
    text-align: left;
    font-weight: 600;
    color: #4a5568;
    font-size: 0.9rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    border-bottom: 2px solid #e2e8f0;
}

.data-table td {
    padding: 15px 20px;
    border-bottom: 1px solid #f1f5f9;
    font-size: 0.95rem;
}

.data-table tbody tr {
    transition: all 0.3s ease;
}

.data-table tbody tr:hover {
    background: #f8fafc;
    transform: translateY(-1px);
}

.employee-avatar {
    width: 45px;
    height: 45px;
    border-radius: 50%;
    background: linear-gradient(135deg, #667eea, #764ba2);
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-weight: 700;
    font-size: 1.1rem;
    box-shadow: 0 4px 10px rgba(102, 126, 234, 0.3);
}

.status-badge {
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 0.8rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    display: inline-block;
}

.status-active, .status-approved {
    background: linear-gradient(135deg, #10b981, #059669);
    color: white;
}

.status-inactive, .status-rejected {
    background: linear-gradient(135deg, #ef4444, #dc2626);
    color: white;
}

.status-pending {
    background: linear-gradient(135deg, #f59e0b, #d97706);
    color: white;
}

.action-buttons-table {
    display: flex;
    gap: 8px;
}

.btn-sm {
    padding: 8px 15px;
    font-size: 0.85rem;
}

.no-data {
    text-align: center;
    padding: 60px 20px;
    color: #64748b;
}

.no-data i {
    font-size: 3rem;
    margin-bottom: 15px;
    opacity: 0.5;
}

.no-data h3 {
    margin: 0 0 10px 0;
    color: #4a5568;
}

.no-data p {
    margin: 0;
    font-size: 0.95rem;
}

/* Employee Details Sidebar */
.employee-details-sidebar {
    position: fixed;
    top: 0;
    right: -450px;
    width: 450px;
    height: 100vh;
    background: white;
    box-shadow: -5px 0 25px rgba(0, 0, 0, 0.15);
    z-index: 1000;
    transition: right 0.3s ease-in-out;
    overflow-y: auto;
}

.employee-details-sidebar.active {
    right: 0;
}

.sidebar-header {
    background: linear-gradient(135deg, #667eea, #764ba2);
    color: white;
    padding: 25px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    position: sticky;
    top: 0;
    z-index: 10;
}

.sidebar-header h3 {
    margin: 0;
    font-size: 1.3rem;
    font-weight: 700;
}

.close-btn {
    background: rgba(255, 255, 255, 0.2);
    border: none;
    color: white;
    width: 35px;
    height: 35px;
    border-radius: 50%;
    cursor: pointer;
    font-size: 1.2rem;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.3s ease;
}

.close-btn:hover {
    background: rgba(255, 255, 255, 0.3);
    transform: rotate(90deg);
}

.sidebar-content {
    padding: 25px;
}

.employee-profile {
    margin-bottom: 25px;
}

.profile-header {
    text-align: center;
    margin-bottom: 25px;
    padding-bottom: 20px;
    border-bottom: 2px solid #f1f5f9;
}

.avatar {
    width: 80px;
    height: 80px;
    border-radius: 50%;
    background: linear-gradient(135deg, #667eea, #764ba2);
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 2rem;
    margin: 0 auto 15px;
    box-shadow: 0 8px 20px rgba(102, 126, 234, 0.3);
}

.profile-header h4 {
    margin: 0 0 5px 0;
    font-size: 1.4rem;
    color: #2d3748;
}

.profile-header p {
    margin: 0;
    color: #64748b;
    font-weight: 600;
}

.details-grid {
    display: grid;
    gap: 15px;
}

.detail-item {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    padding: 12px 0;
    border-bottom: 1px solid #f7fafc;
}

.detail-item:last-child {
    border-bottom: none;
}

.detail-item label {
    font-weight: 600;
    color: #4a5568;
    font-size: 0.9rem;
    flex: 1;
}

.detail-item span {
    color: #2d3748;
    font-weight: 500;
    text-align: right;
    flex: 1;
}

.loan-section {
    margin-top: 25px;
    padding-top: 20px;
    border-top: 2px solid #e2e8f0;
}

.loan-section h5 {
    margin: 0 0 15px 0;
    color: #2d3748;
    font-size: 1.1rem;
    display: flex;
    align-items: center;
    gap: 8px;
}

.sidebar-actions {
    display: flex;
    gap: 10px;
    margin-top: 25px;
    padding-top: 20px;
    border-top: 2px solid #e2e8f0;
}

.sidebar-actions .btn {
    flex: 1;
    justify-content: center;
}

.sidebar-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.5);
    z-index: 999;
    display: none;
    backdrop-filter: blur(5px);
}

.sidebar-overlay.active {
    display: block;
}

.alert-error {
    background: #fed7d7;
    color: #742a2a;
    padding: 15px 20px;
    border-radius: 10px;
    margin-bottom: 20px;
    border-left: 4px solid #f56565;
}

/* Responsive Design */
@media (max-width: 1024px) {
    .employee-details-sidebar {
        width: 400px;
    }
}

@media (max-width: 768px) {
    .search-filter-bar {
        flex-direction: column;
        align-items: stretch;
    }
    
    .search-box {
        min-width: auto;
    }
    
    .action-buttons {
        justify-content: center;
    }
    
    .employee-details-sidebar {
        width: 100%;
        right: -100%;
    }
    
    .action-buttons-table {
        flex-direction: column;
    }
    
    .sidebar-actions {
        flex-direction: column;
    }
}

@media (max-width: 480px) {
    .dashboard-header {
        padding: 20px;
    }
    
    .dashboard-header h1 {
        font-size: 1.5rem;
    }
    
    .search-filter-bar {
        padding: 15px;
    }
    
    .dashboard-card h2 {
        padding: 20px;
        font-size: 1.2rem;
    }
    
    .data-table th,
    .data-table td {
        padding: 12px 15px;
    }
    
    .sidebar-content {
        padding: 20px;
    }
    
    .detail-item {
        flex-direction: column;
        gap: 5px;
    }
    
    .detail-item span {
        text-align: left;
    }
}
</style>
</body>
</html>