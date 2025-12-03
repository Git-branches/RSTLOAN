<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'staff') {
    header("Location: ../auth/login.php");
    exit();
}

require_once "../config/db_connect.php";
require_once "../config/functions.php";

$search_query = '';
$clients = [];

// Check if search is submitted
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['search'])) {
    $search_query = trim($_POST['search_query']);
    
    if (!empty($search_query)) {
        // Search for clients by name, username, email, or location
        $sql = "SELECT * FROM users WHERE role = 'employee' 
                AND (full_name LIKE ? OR username LIKE ? OR email LIKE ? OR location LIKE ?) 
                ORDER BY full_name";
        $stmt = $conn->prepare($sql);
        $search_term = "%" . $search_query . "%";
        $stmt->bind_param("ssss", $search_term, $search_term, $search_term, $search_term);
        $stmt->execute();
        $result = $stmt->get_result();
        
        addAuditLog($_SESSION['user_id'], "Searched for client: " . $search_query, $conn);
    } else {
        // If search is empty, get all clients
        $sql = "SELECT * FROM users WHERE role = 'employee' ORDER BY full_name";
        $result = $conn->query($sql);
    }
} else {
    // Get all clients by default
    $sql = "SELECT * FROM users WHERE role = 'employee' ORDER BY full_name";
    $result = $conn->query($sql);
}

// Fetch clients
while ($row = $result->fetch_assoc()) {
    $clients[] = $row;
}

// Add audit log
addAuditLog($_SESSION['user_id'], "Accessed client management", $conn);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Client Management - RST Loan System</title>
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
            <h1>Client Management</h1>
            <p>Manage client information</p>
        </div>

        <div class="dashboard-card">
            <div class="search-container">
                <form method="post" class="search-form">
                    <input type="text" name="search_query" class="search-input" 
                           placeholder="Search by name, username, email, or location..." 
                           value="<?php echo htmlspecialchars($search_query); ?>">
                    <button type="submit" name="search" class="search-btn">
                        <i class="fas fa-search"></i> Search
                    </button>
                </form>
                <?php if (!empty($search_query)): ?>
                    <a href="client_management.php" class="clear-search">
                        <i class="fas fa-times"></i> Clear Search
                    </a>
                <?php endif; ?>
            </div>

            <?php if (!empty($search_query)): ?>
                <div class="search-results-info">
                    <strong>Search Results for:</strong> "<?php echo htmlspecialchars($search_query); ?>"
                    <br>
                    <small>Found <?php echo count($clients); ?> client(s)</small>
                </div>
            <?php endif; ?>

            <h2>All Clients</h2>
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
                        <?php if (!empty($clients)): ?>
                            <?php foreach ($clients as $client): ?>
                            <tr>
                                <td><?php echo $client['id']; ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($client['full_name']); ?></strong>
                                </td>
                                <td><?php echo htmlspecialchars($client['username']); ?></td>
                                <td><?php echo htmlspecialchars($client['email']); ?></td>
                                <td><?php echo htmlspecialchars($client['location']); ?></td>
                                <td>
                                    <span class="status-badge <?php echo $client['status'] == 'active' ? 'status-approved' : 'status-rejected'; ?>">
                                        <?php echo ucfirst($client['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <button class="btn btn-sm btn-info view-client" 
                                                data-client-id="<?php echo $client['id']; ?>"
                                                data-client-name="<?php echo htmlspecialchars($client['full_name']); ?>">
                                            <i class="fas fa-eye"></i> View
                                        </button>
                                        <a href="edit_client.php?id=<?php echo $client['id']; ?>" class="btn btn-sm btn-warning">
                                            <i class="fas fa-edit"></i> Edit
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="no-results">
                                    <i class="fas fa-search"></i>
                                    <h3>No clients found</h3>
                                    <?php if (!empty($search_query)): ?>
                                        <p>No clients match your search for "<?php echo htmlspecialchars($search_query); ?>"</p>
                                        <a href="client_management.php" class="btn btn-primary">
                                            <i class="fas fa-list"></i> View All Clients
                                        </a>
                                    <?php else: ?>
                                        <p>No clients registered in the system.</p>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Client Details Modal -->
    <div id="clientModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Client Details</h2>
                <button class="close-modal">&times;</button>
            </div>
            <div class="modal-body" id="clientModalBody">
                <!-- Content will be loaded here via AJAX -->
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
        .search-container {
            margin-bottom: 2rem;
            display: flex;
            gap: 1rem;
            align-items: center;
        }
        
        .search-form {
            display: flex;
            gap: 0.5rem;
            flex: 1;
            max-width: 500px;
        }
        
        .search-input {
            flex: 1;
            padding: 0.75rem;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 1rem;
        }
        
        .search-input:focus {
            outline: none;
            border-color: #4a90e2;
            box-shadow: 0 0 0 2px rgba(74, 144, 226, 0.2);
        }
        
        .search-btn {
            padding: 0.75rem 1.5rem;
            background-color: #4a90e2;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            transition: background-color 0.3s;
        }
        
        .search-btn:hover {
            background-color: #3a7bc8;
        }
        
        .clear-search {
            padding: 0.75rem 1rem;
            background-color: #6c757d;
            color: white;
            text-decoration: none;
            border-radius: 4px;
            transition: background-color 0.3s;
        }
        
        .clear-search:hover {
            background-color: #5a6268;
            color: white;
        }
        
        .search-results-info {
            margin-bottom: 1rem;
            padding: 0.75rem;
            background-color: #e7f3ff;
            border-radius: 4px;
            border-left: 4px solid #4a90e2;
        }
        
        .no-results {
            text-align: center;
            padding: 2rem;
            color: #666;
        }
        
        .no-results i {
            font-size: 3rem;
            margin-bottom: 1rem;
            color: #ccc;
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
        }

        .modal-content {
            background-color: white;
            margin: 2% auto;
            padding: 0;
            border-radius: 8px;
            width: 90%;
            max-width: 800px;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }

        .modal-header {
            padding: 1.5rem;
            background: #f8f9fa;
            border-bottom: 1px solid #dee2e6;
            border-radius: 8px 8px 0 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-header h2 {
            margin: 0;
            color: #2c3e50;
        }

        .close-modal {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: #6c757d;
            padding: 0;
            width: 30px;
            height: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .close-modal:hover {
            color: #495057;
        }

        .modal-body {
            padding: 1.5rem;
        }

        /* Client Details Styles */
        .client-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid #eee;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: white;
            padding: 1rem;
            border-radius: 6px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            text-align: center;
            border-left: 4px solid #4a90e2;
        }
        
        .stat-number {
            font-size: 1.5rem;
            font-weight: bold;
            color: #2c3e50;
            margin-bottom: 0.5rem;
        }
        
        .stat-label {
            color: #7f8c8d;
            font-size: 0.8rem;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }
        
        .info-card {
            background: white;
            padding: 1rem;
            border-radius: 6px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .info-card h3 {
            margin-bottom: 1rem;
            color: #2c3e50;
            border-bottom: 2px solid #f8f9fa;
            padding-bottom: 0.5rem;
            font-size: 1rem;
        }
        
        .info-item {
            display: flex;
            justify-content: space-between;
            padding: 0.5rem 0;
            border-bottom: 1px solid #f8f9fa;
            font-size: 0.9rem;
        }
        
        .info-label {
            font-weight: 500;
            color: #7f8c8d;
        }
        
        .info-value {
            color: #2c3e50;
        }
        
        .loan-item {
            padding: 1rem;
            border: 1px solid #e9ecef;
            border-radius: 6px;
            margin-bottom: 1rem;
            background: white;
        }
        
        .loan-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.5rem;
        }
        
        .loan-amount {
            font-size: 1.1rem;
            font-weight: bold;
            color: #2c3e50;
        }
        
        .loan-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
            gap: 0.5rem;
            font-size: 0.8rem;
        }
        
        .detail-item {
            display: flex;
            flex-direction: column;
        }
        
        .detail-label {
            color: #7f8c8d;
            font-size: 0.7rem;
            margin-bottom: 0.2rem;
        }
        
        .detail-value {
            color: #2c3e50;
            font-weight: 500;
        }
        
        .progress-bar {
            height: 6px;
            background: #e9ecef;
            border-radius: 3px;
            margin-top: 0.5rem;
            overflow: hidden;
        }
        
        .progress-fill {
            height: 100%;
            background: #28a745;
            border-radius: 3px;
            transition: width 0.3s ease;
        }
        
        .no-loans {
            text-align: center;
            padding: 2rem;
            color: #7f8c8d;
        }
        
        .no-loans i {
            font-size: 3rem;
            margin-bottom: 1rem;
            color: #bdc3c7;
        }

        .action-buttons {
            display: flex;
            gap: 0.5rem;
        }

        .btn-sm {
            padding: 0.25rem 0.5rem;
            font-size: 0.8rem;
        }

        @media (max-width: 768px) {
            .search-container {
                flex-direction: column;
                align-items: stretch;
            }
            
            .search-form {
                max-width: none;
            }

            .modal-content {
                width: 95%;
                margin: 5% auto;
            }

            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .info-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>


    <script>
        // Modal functionality
        const modal = document.getElementById('clientModal');
        const modalBody = document.getElementById('clientModalBody');
        const closeModal = document.querySelector('.close-modal');
        
        // View client details
        document.querySelectorAll('.view-client').forEach(button => {
            button.addEventListener('click', function() {
                const clientId = this.getAttribute('data-client-id');
                const clientName = this.getAttribute('data-client-name');
                
                // Show loading
                modalBody.innerHTML = `
                    <div style="text-align: center; padding: 2rem;">
                        <i class="fas fa-spinner fa-spin fa-2x"></i>
                        <p>Loading client details...</p>
                    </div>
                `;
                
                modal.style.display = 'block';
                
                // Load client details via AJAX
                fetch(`get_client_details.php?id=${clientId}`)
                    .then(response => response.text())
                    .then(data => {
                        modalBody.innerHTML = data;
                    })
                    .catch(error => {
                        modalBody.innerHTML = `
                            <div style="text-align: center; padding: 2rem; color: #dc3545;">
                                <i class="fas fa-exclamation-triangle fa-2x"></i>
                                <p>Error loading client details</p>
                                <button onclick="loadClientDetails(${clientId})" class="btn btn-primary">Retry</button>
                            </div>
                        `;
                    });
            });
        });
        
        // Close modal
        closeModal.addEventListener('click', function() {
            modal.style.display = 'none';
        });
        
        // Close modal when clicking outside
        window.addEventListener('click', function(event) {
            if (event.target === modal) {
                modal.style.display = 'none';
            }
        });
        
        // Close modal with Escape key
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                modal.style.display = 'none';
            }
        });
        
        // Function to reload client details
        function loadClientDetails(clientId) {
            fetch(`get_client_details.php?id=${clientId}`)
                .then(response => response.text())
                .then(data => {
                    modalBody.innerHTML = data;
                });
        }

        // Add keyboard shortcut for search (Ctrl + K)
        document.addEventListener('keydown', function(e) {
            if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
                e.preventDefault();
                const searchInput = document.querySelector('.search-input');
                if (searchInput) {
                    searchInput.focus();
                }
            }
        });
    </script>
</body>
</html>