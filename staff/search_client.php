<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'staff') {
    header("Location: ../auth/login.php");
    exit();
}

require_once "../config/db_connect.php";
require_once "../config/functions.php";

$search_results = [];
$search_query = '';

if ($_SERVER['REQUEST_METHOD'] == 'GET' && isset($_GET['search'])) {
    $search_query = trim($_GET['search']);
    
    if (!empty($search_query)) {
        $sql = "SELECT * FROM users WHERE (full_name LIKE ? OR username LIKE ? OR email LIKE ?) AND role = 'employee'";
        $stmt = $conn->prepare($sql);
        $search_param = "%$search_query%";
        $stmt->bind_param("sss", $search_param, $search_param, $search_param);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $search_results[] = $row;
        }
        
        addAuditLog($_SESSION['user_id'], "Searched for client: $search_query", $conn);
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Search Client - RST Loan System</title>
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
            <h1>Search Client</h1>
            <p>Search for client information</p>
        </div>

        <div class="dashboard-card">
            <form method="get" action="">
                <div class="form-group">
                    <label for="search">Search Client (Name, Username, or Email)</label>
                    <div class="search-box">
                        <input type="text" id="search" name="search" value="<?php echo htmlspecialchars($search_query); ?>" placeholder="Enter client name, username, or email">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i> Search
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <?php if (!empty($search_query)): ?>
        <div class="dashboard-card">
            <h2>Search Results for "<?php echo htmlspecialchars($search_query); ?>"</h2>
            
            <?php if (!empty($search_results)): ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Full Name</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Location</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($search_results as $client): ?>
                        <tr>
                            <td><?php echo $client['id']; ?></td>
                            <td><?php echo $client['full_name']; ?></td>
                            <td><?php echo $client['username']; ?></td>
                            <td><?php echo $client['email']; ?></td>
                            <td><?php echo $client['location']; ?></td>
                            <td>
                                <span class="status-badge <?php echo $client['status'] == 'active' ? 'status-approved' : 'status-rejected'; ?>">
                                    <?php echo ucfirst($client['status']); ?>
                                </span>
                            </td>
                            <td>
                                <a href="client_details.php?id=<?php echo $client['id']; ?>" class="btn btn-sm btn-info">View Details</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <p class="text-center">No clients found matching your search.</p>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>

    <script src="../assets/js/script.js"></script>
</body>
</html>