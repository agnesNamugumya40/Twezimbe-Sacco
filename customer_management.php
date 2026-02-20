<?php
session_start();

// Check if user is logged in as officer
if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_officer']) || !$_SESSION['is_officer']) {
    header("Location: login.php");
    exit();
}

require_once 'db_config.php';

// Create necessary tables if they don't exist
createRequiredTables($conn);

// Handle actions (delete, update status)
$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && isset($_POST['customer_id'])) {
        $customer_id = intval($_POST['customer_id']);
        $action = $_POST['action'];
        $officer_id = $_SESSION['user_id'];
        
        if ($action === 'delete') {
            // Soft delete customer
            $sql = "UPDATE users SET is_active = 0, deleted_at = NOW(), deleted_by = ? WHERE id = ? AND is_officer = 0";
            $stmt = $conn->prepare($sql);
            if ($stmt) {
                $stmt->bind_param("ii", $officer_id, $customer_id);
                
                if ($stmt->execute()) {
                    $success_message = "Customer deleted successfully!";
                    
                    // Log the action
                    logAction($conn, $officer_id, 'delete_customer', "Deleted customer ID: $customer_id");
                } else {
                    $error_message = "Failed to delete customer. Please try again.";
                }
                $stmt->close();
            } else {
                $error_message = "Database error: " . $conn->error;
            }
            
        } elseif ($action === 'toggle_status') {
            $new_status = $_POST['new_status'];
            $sql = "UPDATE users SET account_status = ?, updated_at = NOW(), updated_by = ? WHERE id = ?";
            $stmt = $conn->prepare($sql);
            if ($stmt) {
                $stmt->bind_param("sii", $new_status, $officer_id, $customer_id);
                
                if ($stmt->execute()) {
                    $status_text = $new_status === 'active' ? 'activated' : 'deactivated';
                    $success_message = "Customer account {$status_text} successfully!";
                    
                    // Log the action
                    logAction($conn, $officer_id, 'update_status', "{$status_text} customer ID: $customer_id");
                } else {
                    $error_message = "Failed to update customer status. Please try again.";
                }
                $stmt->close();
            } else {
                $error_message = "Database error: " . $conn->error;
            }
        }
    }
}

// Get search and filter parameters
$search = $_GET['search'] ?? '';
$status_filter = $_GET['status'] ?? 'all';
$sort_by = $_GET['sort'] ?? 'created_at';
$sort_order = $_GET['order'] ?? 'desc';

// Build WHERE clause for filtering
$where_conditions = ["is_officer = 0"];
$params = [];
$types = '';

if (!empty($search)) {
    $where_conditions[] = "(first_name LIKE ? OR last_name LIKE ? OR email LIKE ? OR phone LIKE ? OR account_number LIKE ?)";
    $search_term = "%{$search}%";
    $params = array_merge($params, [$search_term, $search_term, $search_term, $search_term, $search_term]);
    $types .= str_repeat('s', 5);
}

if ($status_filter !== 'all') {
    $where_conditions[] = "account_status = ?";
    $params[] = $status_filter;
    $types .= 's';
}

$where_clause = implode(' AND ', $where_conditions);

// Build ORDER BY clause
$allowed_sorts = ['first_name', 'last_name', 'email', 'created_at', 'account_balance'];
$allowed_orders = ['asc', 'desc'];
$sort_by = in_array($sort_by, $allowed_sorts) ? $sort_by : 'created_at';
$sort_order = in_array($sort_order, $allowed_orders) ? $sort_order : 'desc';

// Get all customers with filtering
$customers = [];
$sql = "SELECT u.*, 
               creator.first_name as created_by_firstname, 
               creator.last_name as created_by_lastname,
               updater.first_name as updated_by_firstname, 
               updater.last_name as updated_by_lastname
        FROM users u 
        LEFT JOIN users creator ON u.created_by = creator.id
        LEFT JOIN users updater ON u.updated_by = updater.id
        WHERE {$where_clause}
        ORDER BY {$sort_by} {$sort_order}";

$stmt = $conn->prepare($sql);

if ($stmt) {
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $customers[] = $row;
        }
    }
    $stmt->close();
} else {
    $error_message = "Database query error: " . $conn->error;
}

// Get statistics
$stats = [
    'total_customers' => 0,
    'active_customers' => 0,
    'inactive_customers' => 0,
    'deleted_customers' => 0,
    'total_balance' => 0
];

$stats_sql = "SELECT 
                COUNT(*) as total_customers,
                SUM(CASE WHEN account_status = 'active' THEN 1 ELSE 0 END) as active_customers,
                SUM(CASE WHEN account_status = 'inactive' THEN 1 ELSE 0 END) as inactive_customers,
                SUM(CASE WHEN is_active = 0 THEN 1 ELSE 0 END) as deleted_customers,
                COALESCE(SUM(account_balance), 0) as total_balance
              FROM users 
              WHERE is_officer = 0";
$stats_result = $conn->query($stats_sql);
if ($stats_result) {
    $stats = $stats_result->fetch_assoc();
}

$conn->close();

// Function to create required tables
function createRequiredTables($conn) {
    // Create audit_logs table if it doesn't exist
    $audit_table_sql = "CREATE TABLE IF NOT EXISTS audit_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        action VARCHAR(100) NOT NULL,
        description TEXT,
        ip_address VARCHAR(45),
        user_agent TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id)
    )";
    
    if (!$conn->query($audit_table_sql)) {
        error_log("Error creating audit_logs table: " . $conn->error);
    }
    
    // Add missing columns to users table if they don't exist
    $columns_to_check = [
        'is_active' => "ALTER TABLE users ADD COLUMN is_active TINYINT DEFAULT 1",
        'account_status' => "ALTER TABLE users ADD COLUMN account_status VARCHAR(20) DEFAULT 'active'",
        'deleted_at' => "ALTER TABLE users ADD COLUMN deleted_at TIMESTAMP NULL",
        'deleted_by' => "ALTER TABLE users ADD COLUMN deleted_by INT NULL",
        'created_by' => "ALTER TABLE users ADD COLUMN created_by INT NULL",
        'updated_by' => "ALTER TABLE users ADD COLUMN updated_by INT NULL",
        'updated_at' => "ALTER TABLE users ADD COLUMN updated_at TIMESTAMP NULL ON UPDATE CURRENT_TIMESTAMP"
    ];
    
    foreach ($columns_to_check as $column => $alter_sql) {
        $check_sql = "SHOW COLUMNS FROM users LIKE '$column'";
        $result = $conn->query($check_sql);
        if ($result->num_rows == 0) {
            if (!$conn->query($alter_sql)) {
                error_log("Error adding column $column: " . $conn->error);
            }
        }
    }
}

// Function to log actions
function logAction($conn, $user_id, $action, $description) {
    $sql = "INSERT INTO audit_logs (user_id, action, description, ip_address, user_agent) 
           VALUES (?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $ip_address = $_SERVER['REMOTE_ADDR'] ?? '';
        $stmt->bind_param("issss", $user_id, $action, $description, $ip_address, $user_agent);
        $stmt->execute();
        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Management - Twezimbe Microfinance</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #2c3e50;
            --secondary: #3498db;
            --success: #27ae60;
            --warning: #f39c12;
            --danger: #e74c3c;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f8f9fa;
        }
        
        .navbar {
            background: linear-gradient(135deg, var(--secondary) 0%, var(--primary) 100%);
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }
        
        .sidebar {
            background: var(--primary);
            color: white;
            min-height: calc(100vh - 76px);
            padding: 0;
        }
        
        .sidebar-sticky {
            position: sticky;
            top: 76px;
            height: calc(100vh - 76px);
            overflow-y: auto;
        }
        
        .sidebar .nav-link {
            color: rgba(255, 255, 255, 0.8);
            padding: 12px 20px;
            border-left: 3px solid transparent;
            transition: all 0.3s;
        }
        
        .sidebar .nav-link:hover, 
        .sidebar .nav-link.active {
            color: white;
            background: rgba(255, 255, 255, 0.1);
            border-left: 3px solid var(--secondary);
        }
        
        .sidebar .nav-link i {
            margin-right: 10px;
            width: 20px;
            text-align: center;
        }
        
        .main-content {
            padding: 30px;
            background-color: #f8f9fa;
            min-height: calc(100vh - 76px);
        }
        
        .card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            margin-bottom: 30px;
        }
        
        .card-header {
            background: white;
            border-bottom: 1px solid #eee;
            padding: 15px 20px;
            font-weight: 600;
        }
        
        .stat-card {
            border-left: 4px solid var(--secondary);
        }
        
        .stat-number {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--primary);
        }
        
        .stat-label {
            color: #6c757d;
            fontSize: 0.9rem;
        }
        
        .status-active { color: var(--success); font-weight: 600; }
        .status-inactive { color: var(--warning); font-weight: 600; }
        .status-deleted { color: var(--danger); font-weight: 600; }
        
        .btn-sm {
            padding: 5px 10px;
            font-size: 0.875rem;
        }
        
        .table th {
            border-top: none;
            font-weight: 600;
            color: var(--primary);
            background: #f8f9fa;
        }
        
        .customer-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--secondary);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 1.1rem;
        }
        
        .search-box {
            position: relative;
        }
        
        .search-box .form-control {
            padding-left: 40px;
        }
        
        .search-box i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #6c757d;
        }
        
        .filter-section {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
        }
        
        .action-buttons .btn {
            margin-right: 5px;
            margin-bottom: 5px;
        }
        
        .sortable {
            cursor: pointer;
            user-select: none;
        }
        
        .sortable:hover {
            background-color: #f8f9fa;
        }
        
        .sort-icon {
            margin-left: 5px;
            opacity: 0.5;
        }
        
        .customer-details {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
        }
        
        .modal-content {
            border-radius: 10px;
            border: none;
        }
        
        .badge-status {
            font-size: 0.75rem;
            padding: 4px 8px;
            border-radius: 12px;
        }
        
        .database-error {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            color: #856404;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="officer_dashboard.php">
                <i class="fas fa-hand-holding-usd me-2"></i>Twezimbe Microfinance
            </a>
            <div class="navbar-nav ms-auto">
                <div class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" 
                       data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="fas fa-user-circle me-1"></i>
                        <?php echo htmlspecialchars($_SESSION['first_name']); ?>
                        <span class="badge bg-light text-dark ms-1">Officer</span>
                    </a>
                    <ul class="dropdown-menu" aria-labelledby="navbarDropdown">
                        <li><a class="dropdown-item" href="officer_dashboard.php">
                            <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                        </a></li>
                        <li><a class="dropdown-item" href="create_officer.php">
                            <i class="fas fa-user-plus me-2"></i>Create Officer
                        </a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="logout.php">
                            <i class="fas fa-sign-out-alt me-2"></i>Logout
                        </a></li>
                    </ul>
                </div>
            </div>
        </div>
    </nav>

    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-lg-2 col-md-3 sidebar">
                <div class="sidebar-sticky">
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link active" href="officer.php">
                                <i class="fas fa-tachometer-alt"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="loan_management.php">
                                <i class="fas fa-file-invoice-dollar"></i> Loan Management
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="add_customer.php">
                                <i class="fas fa-user-plus"></i> Create Customer
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="customer_management.php">
                                <i class="fas fa-users"></i> Customer Management
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="logout.php">
                                <i class="fas fa-sign-out-alt"></i> Logout
                            </a>
                        </li>
                    </ul>
                    
                </div>
            </div>

            <!-- Main Content -->
            <div class="col-lg-10 col-md-9 main-content">
                <!-- Page Header -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h1><i class="fas fa-users me-2"></i>Customer Management</h1>
                    <a href="add_customer.php" class="btn btn-primary">
                        <i class="fas fa-user-plus me-2"></i>Add New Customer
                    </a>
                </div>

                <!-- Display Messages -->
                <?php if ($success_message): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        <i class="fas fa-check-circle me-2"></i><?php echo $success_message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <?php if ($error_message): ?>
                    <div class="alert alert-danger alert-dismissible fade show">
                        <i class="fas fa-exclamation-circle me-2"></i><?php echo $error_message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Database Setup Notice -->
                <?php if (isset($error_message) && strpos($error_message, 'Unknown column') !== false): ?>
                    <div class="database-error">
                        <i class="fas fa-database me-2"></i>
                        <strong>Database Setup Required:</strong> Some required database columns are missing. 
                        The system will attempt to create them automatically. Please refresh the page.
                    </div>
                <?php endif; ?>

                <!-- Statistics Cards -->
                <div class="row mb-4">
                    <div class="col-xl-2 col-md-4 col-6">
                        <div class="card stat-card">
                            <div class="card-body text-center">
                                <div class="stat-number"><?php echo $stats['total_customers']; ?></div>
                                <div class="stat-label">Total Customers</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-4 col-6">
                        <div class="card stat-card">
                            <div class="card-body text-center">
                                <div class="stat-number text-success"><?php echo $stats['active_customers']; ?></div>
                                <div class="stat-label">Active</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-4 col-6">
                        <div class="card stat-card">
                            <div class="card-body text-center">
                                <div class="stat-number text-warning"><?php echo $stats['inactive_customers']; ?></div>
                                <div class="stat-label">Inactive</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-4 col-6">
                        <div class="card stat-card">
                            <div class="card-body text-center">
                                <div class="stat-number text-danger"><?php echo $stats['deleted_customers']; ?></div>
                                <div class="stat-label">Deleted</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-4 col-6">
                        <div class="card stat-card">
                            <div class="card-body text-center">
                                <div class="stat-number">UGX <?php echo number_format($stats['total_balance']); ?></div>
                                <div class="stat-label">Total Balance</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-4 col-6">
                        <div class="card stat-card">
                            <div class="card-body text-center">
                                <div class="stat-number"><?php echo count($customers); ?></div>
                                <div class="stat-label">Showing</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Search and Filter Section -->
                <div class="filter-section">
                    <form method="GET" action="customer_management.php">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <div class="search-box">
                                    <i class="fas fa-search"></i>
                                    <input type="text" class="form-control" name="search" placeholder="Search customers..." 
                                           value="<?php echo htmlspecialchars($search); ?>">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <select class="form-select" name="status">
                                    <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>All Statuses</option>
                                    <option value="active" <?php echo $status_filter === 'active' ? 'selected' : ''; ?>>Active</option>
                                    <option value="inactive" <?php echo $status_filter === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <select class="form-select" name="sort">
                                    <option value="created_at" <?php echo $sort_by === 'created_at' ? 'selected' : ''; ?>>Sort by Date</option>
                                    <option value="first_name" <?php echo $sort_by === 'first_name' ? 'selected' : ''; ?>>Sort by Name</option>
                                    <option value="account_balance" <?php echo $sort_by === 'account_balance' ? 'selected' : ''; ?>>Sort by Balance</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="fas fa-filter me-2"></i>Filter
                                </button>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- Customers Table -->
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span><i class="fas fa-list me-2"></i>Customer List</span>
                        <div class="text-muted">
                            <?php echo count($customers); ?> customer(s) found
                        </div>
                    </div>
                    <div class="card-body">
                        <?php if (empty($customers)): ?>
                            <div class="text-center py-5">
                                <i class="fas fa-users fa-3x text-muted mb-3"></i>
                                <h4>No Customers Found</h4>
                                <p class="text-muted">No customers match your search criteria.</p>
                                <a href="customer_management.php" class="btn btn-primary">Clear Filters</a>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Customer</th>
                                            <th class="sortable" onclick="sortTable('email')">
                                                Contact Info
                                                <span class="sort-icon">
                                                    <?php echo $sort_by === 'email' ? ($sort_order === 'asc' ? '↑' : '↓') : ''; ?>
                                                </span>
                                            </th>
                                            <th class="sortable" onclick="sortTable('account_balance')">
                                                Balance
                                                <span class="sort-icon">
                                                    <?php echo $sort_by === 'account_balance' ? ($sort_order === 'asc' ? '↑' : '↓') : ''; ?>
                                                </span>
                                            </th>
                                            <th>Status</th>
                                            <th>Created By</th>
                                            <th class="sortable" onclick="sortTable('created_at')">
                                                Join Date
                                                <span class="sort-icon">
                                                    <?php echo $sort_by === 'created_at' ? ($sort_order === 'asc' ? '↑' : '↓') : ''; ?>
                                                </span>
                                            </th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($customers as $customer): ?>
                                            <tr>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <div class="customer-avatar me-3">
                                                            <?php echo strtoupper(substr($customer['first_name'], 0, 1) . substr($customer['last_name'], 0, 1)); ?>
                                                        </div>
                                                        <div>
                                                            <strong><?php echo htmlspecialchars($customer['first_name'] . ' ' . $customer['last_name']); ?></strong><br>
                                                            <small class="text-muted"><?php echo htmlspecialchars($customer['account_number']); ?></small>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div><?php echo htmlspecialchars($customer['email']); ?></div>
                                                    <small class="text-muted"><?php echo htmlspecialchars($customer['phone']); ?></small>
                                                </td>
                                                <td>
                                                    <strong>UGX <?php echo number_format($customer['account_balance'], 2); ?></strong>
                                                </td>
                                                <td>
                                                    <?php if (($customer['is_active'] ?? 1) == 0): ?>
                                                        <span class="badge bg-danger badge-status">Deleted</span>
                                                    <?php else: ?>
                                                        <span class="status-<?php echo $customer['account_status'] ?? 'active'; ?>">
                                                            <?php echo ucfirst($customer['account_status'] ?? 'active'); ?>
                                                        </span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <small>
                                                        <?php if (isset($customer['created_by_firstname'])): ?>
                                                            <?php echo htmlspecialchars($customer['created_by_firstname'] . ' ' . $customer['created_by_lastname']); ?>
                                                        <?php else: ?>
                                                            <span class="text-muted">System</span>
                                                        <?php endif; ?>
                                                    </small>
                                                </td>
                                                <td>
                                                    <small><?php echo date('M j, Y', strtotime($customer['created_at'])); ?></small>
                                                </td>
                                                <td>
                                                    <div class="action-buttons">
                                                        <button class="btn btn-sm btn-outline-primary" 
                                                                data-bs-toggle="modal" 
                                                                data-bs-target="#customerModal"
                                                                onclick="viewCustomerDetails(<?php echo htmlspecialchars(json_encode($customer)); ?>)">
                                                            <i class="fas fa-eye"></i>
                                                        </button>
                                                        
                                                        <?php if (($customer['is_active'] ?? 1) == 1): ?>
                                                            <?php if (($customer['account_status'] ?? 'active') === 'active'): ?>
                                                                <button class="btn btn-sm btn-outline-warning"
                                                                        data-bs-toggle="modal" 
                                                                        data-bs-target="#statusModal"
                                                                        onclick="prepareStatusChange(<?php echo $customer['id']; ?>, 'inactive', '<?php echo htmlspecialchars($customer['first_name'] . ' ' . $customer['last_name']); ?>')">
                                                                    <i class="fas fa-pause"></i>
                                                                </button>
                                                            <?php else: ?>
                                                                <button class="btn btn-sm btn-outline-success"
                                                                        data-bs-toggle="modal" 
                                                                        data-bs-target="#statusModal"
                                                                        onclick="prepareStatusChange(<?php echo $customer['id']; ?>, 'active', '<?php echo htmlspecialchars($customer['first_name'] . ' ' . $customer['last_name']); ?>')">
                                                                    <i class="fas fa-play"></i>
                                                                </button>
                                                            <?php endif; ?>
                                                            
                                                            <button class="btn btn-sm btn-outline-danger"
                                                                    data-bs-toggle="modal" 
                                                                    data-bs-target="#deleteModal"
                                                                    onclick="prepareDelete(<?php echo $customer['id']; ?>, '<?php echo htmlspecialchars($customer['first_name'] . ' ' . $customer['last_name']); ?>')">
                                                                <i class="fas fa-trash"></i>
                                                            </button>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Customer Details Modal -->
    <div class="modal fade" id="customerModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Customer Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="customerDetailsContent">
                    <!-- Content will be loaded by JavaScript -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Status Change Modal -->
    <div class="modal fade" id="statusModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" id="statusForm">
                    <div class="modal-header">
                        <h5 class="modal-title" id="statusModalTitle">Change Customer Status</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="customer_id" id="statusCustomerId">
                        <input type="hidden" name="action" value="toggle_status">
                        <input type="hidden" name="new_status" id="newStatus">
                        
                        <p id="statusMessage">Are you sure you want to change the status of this customer?</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn" id="statusSubmitBtn">
                            <i class="fas fa-check me-2"></i>Confirm
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete Modal -->
    <div class="modal fade" id="deleteModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" id="deleteForm">
                    <div class="modal-header">
                        <h5 class="modal-title">Delete Customer</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="customer_id" id="deleteCustomerId">
                        <input type="hidden" name="action" value="delete">
                        
                        <p id="deleteMessage">Are you sure you want to delete this customer? This action cannot be undone.</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger">
                            <i class="fas fa-trash me-2"></i>Delete Customer
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Sort table function
        function sortTable(column) {
            const urlParams = new URLSearchParams(window.location.search);
            const currentSort = urlParams.get('sort');
            const currentOrder = urlParams.get('order');
            
            let newOrder = 'desc';
            if (currentSort === column && currentOrder === 'desc') {
                newOrder = 'asc';
            }
            
            urlParams.set('sort', column);
            urlParams.set('order', newOrder);
            window.location.href = 'customer_management.php?' + urlParams.toString();
        }
        
        // View customer details
        function viewCustomerDetails(customer) {
            const content = `
                <div class="customer-details">
                    <h6>Personal Information</h6>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <strong>Full Name:</strong><br>
                            ${customer.first_name} ${customer.last_name}
                        </div>
                        <div class="col-md-6">
                            <strong>Account Number:</strong><br>
                            ${customer.account_number}
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <strong>Email:</strong><br>
                            ${customer.email}
                        </div>
                        <div class="col-md-6">
                            <strong>Phone:</strong><br>
                            ${customer.phone}
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <strong>Occupation:</strong><br>
                            ${customer.occupation || 'Not specified'}
                        </div>
                        <div class="col-md-6">
                            <strong>Monthly Income:</strong><br>
                            UGX ${Number(customer.monthly_income || 0).toLocaleString()}
                        </div>
                    </div>
                </div>
                
                <div class="customer-details">
                    <h6>Account Information</h6>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <strong>Account Balance:</strong><br>
                            <span class="fw-bold">UGX ${Number(customer.account_balance || 0).toLocaleString()}</span>
                        </div>
                        <div class="col-md-6">
                            <strong>Account Status:</strong><br>
                            <span class="status-${customer.account_status || 'active'}">${(customer.account_status || 'active').charAt(0).toUpperCase() + (customer.account_status || 'active').slice(1)}</span>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <strong>Created By:</strong><br>
                            ${customer.created_by_firstname ? customer.created_by_firstname + ' ' + customer.created_by_lastname : 'System'}
                        </div>
                        <div class="col-md-6">
                            <strong>Created Date:</strong><br>
                            ${new Date(customer.created_at).toLocaleDateString()}
                        </div>
                    </div>
                    ${customer.updated_by_firstname ? `
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <strong>Last Updated By:</strong><br>
                            ${customer.updated_by_firstname} ${customer.updated_by_lastname}
                        </div>
                        <div class="col-md-6">
                            <strong>Last Updated:</strong><br>
                            ${new Date(customer.updated_at).toLocaleDateString()}
                        </div>
                    </div>
                    ` : ''}
                </div>
            `;
            
            document.getElementById('customerDetailsContent').innerHTML = content;
        }
        
        // Prepare status change
        function prepareStatusChange(customerId, newStatus, customerName) {
            document.getElementById('statusCustomerId').value = customerId;
            document.getElementById('newStatus').value = newStatus;
            
            const action = newStatus === 'active' ? 'activate' : 'deactivate';
            const btnClass = newStatus === 'active' ? 'btn-success' : 'btn-warning';
            const btnText = newStatus === 'active' ? 'Activate' : 'Deactivate';
            
            document.getElementById('statusModalTitle').textContent = ${btnText} Customer;
            document.getElementById('statusMessage').textContent = Are you sure you want to ${action} ${customerName}?;
            document.getElementById('statusSubmitBtn').className = btn ${btnClass};
            document.getElementById('statusSubmitBtn').innerHTML = <i class="fas fa-check me-2"></i>${btnText};
        }
        
        // Prepare delete
        function prepareDelete(customerId, customerName) {
            document.getElementById('deleteCustomerId').value = customerId;
            document.getElementById('deleteMessage').textContent = 
                Are you sure you want to delete ${customerName}? This action cannot be undone and the customer will be permanently removed from active lists.;
        }
    </script>
</body>
</html>