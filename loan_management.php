
<?php
session_start();

// Check if user is logged in as officer
if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_officer']) || !$_SESSION['is_officer']) {
    header("Location: login.php");
    exit();
}

require_once 'db_config.php';

// Handle loan actions (approve/reject)
$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && isset($_POST['loan_id'])) {
        $loan_id = intval($_POST['loan_id']);
        $action = $_POST['action'];
        $officer_notes = trim($_POST['officer_notes'] ?? '');
        
        if (in_array($action, ['approve', 'reject'])) {
            $new_status = $action === 'approve' ? 'approved' : 'rejected';
            
            $sql = "UPDATE loans 
                    SET status = ?, officer_notes = ?, approval_date = NOW(), approved_by = ?
                    WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssii", $new_status, $officer_notes, $_SESSION['user_id'], $loan_id);
            
            if ($stmt->execute()) {
                $success_message = "Loan application " . $new_status . " successfully!";
            } else {
                $error_message = "Failed to update loan application. Please try again.";
            }
            $stmt->close();
        }
    }
}

// Get all loan applications with customer information
$loans = [];
$sql = "SELECT l.*, u.first_name, u.last_name, u.account_number, u.phone, u.email, u.account_balance,
               u.monthly_income, u.occupation
        FROM loans l 
        JOIN users u ON l.user_id = u.id 
        WHERE l.status IN ('pending', 'approved', 'rejected', 'active')
        ORDER BY 
            CASE 
                WHEN l.status = 'pending' THEN 1
                WHEN l.status = 'approved' THEN 2
                WHEN l.status = 'active' THEN 3
                ELSE 4
            END,
            l.application_date DESC";

$result = $conn->query($sql);

if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $loans[] = $row;
    }
}

// Get statistics
$stats_sql = "SELECT 
                COUNT(*) as total_loans,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_loans,
                SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved_loans,
                SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_loans,
                SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected_loans,
                SUM(loan_amount) as total_amount
              FROM loans 
              WHERE status != 'completed'";
$stats_result = $conn->query($stats_sql);
$stats = $stats_result->fetch_assoc();

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Loan Management - Twezimbe Microfinance</title>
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
            font-size: 0.9rem;
        }
        
        .loan-status-pending { color: var(--warning); font-weight: 600; }
        .loan-status-approved { color: var(--success); font-weight: 600; }
        .loan-status-active { color: var(--secondary); font-weight: 600; }
        .loan-status-rejected { color: var(--danger); font-weight: 600; }
        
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
        
        .loan-details {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
        }
        
        .detail-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
            padding-bottom: 8px;
            border-bottom: 1px solid #eee;
        }
        
        .detail-label {
            font-weight: 500;
            color: var(--primary);
        }
        
        .detail-value {
            font-weight: 600;
            color: var(--secondary);
        }
        
        .filter-buttons {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        
        .filter-btn {
            padding: 8px 16px;
            border: 2px solid #dee2e6;
            background: white;
            border-radius: 20px;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .filter-btn.active {
            border-color: var(--secondary);
            background: var(--secondary);
            color: white;
        }
        
        .modal-content {
            border-radius: 10px;
            border: none;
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
                        <li><a class="dropdown-item" href="officer.php">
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
                    <h1><i class="fas fa-file-invoice-dollar me-2"></i>Loan Management</h1>
                    <div class="text-muted">
                        <i class="fas fa-user-shield me-1"></i>Officer Portal
                    </div>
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

                <!-- Statistics Cards -->
                <div class="row mb-4">
                    <div class="col-xl-2 col-md-4 col-6">
                        <div class="card stat-card">
                            <div class="card-body text-center">
                                <div class="stat-number"><?php echo $stats['total_loans']; ?></div>
                                <div class="stat-label">Total Loans</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-4 col-6">
                        <div class="card stat-card">
                            <div class="card-body text-center">
                                <div class="stat-number text-warning"><?php echo $stats['pending_loans']; ?></div>
                                <div class="stat-label">Pending Review</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-4 col-6">
                        <div class="card stat-card">
                            <div class="card-body text-center">
                                <div class="stat-number text-success"><?php echo $stats['approved_loans']; ?></div>
                                <div class="stat-label">Approved</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-4 col-6">
                        <div class="card stat-card">
                            <div class="card-body text-center">
                                <div class="stat-number text-primary"><?php echo $stats['active_loans']; ?></div>
                                <div class="stat-label">Active</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-4 col-6">
                        <div class="card stat-card">
                            <div class="card-body text-center">
                                <div class="stat-number text-danger"><?php echo $stats['rejected_loans']; ?></div>
                                <div class="stat-label">Rejected</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-4 col-6">
                        <div class="card stat-card">
                            <div class="card-body text-center">
                                <div class="stat-number">UGX <?php echo number_format($stats['total_amount']); ?></div>
                                <div class="stat-label">Total Amount</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Loan Applications -->
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span><i class="fas fa-list me-2"></i>Loan Applications</span>
                        <div class="filter-buttons">
                            <button class="filter-btn active" onclick="filterLoans('all')">All</button>
                            <button class="filter-btn" onclick="filterLoans('pending')">Pending</button>
                            <button class="filter-btn" onclick="filterLoans('approved')">Approved</button>
                            <button class="filter-btn" onclick="filterLoans('active')">Active</button>
                            <button class="filter-btn" onclick="filterLoans('rejected')">Rejected</button>
                        </div>
                    </div>
                    <div class="card-body">
                        <?php if (empty($loans)): ?>
                            <div class="text-center py-5">
                                <i class="fas fa-file-invoice-dollar fa-3x text-muted mb-3"></i>
                                <h4>No Loan Applications</h4>
                                <p class="text-muted">There are no loan applications to review at this time.</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Application ID</th>
                                            <th>Customer</th>
                                            <th>Loan Amount</th>
                                            <th>Type</th>
                                            <th>Term</th>
                                            <th>Applied Date</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($loans as $loan): ?>
                                            <tr class="loan-row" data-status="<?php echo $loan['status']; ?>">
                                                <td>#<?php echo $loan['id']; ?></td>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($loan['first_name'] . ' ' . $loan['last_name']); ?></strong><br>
                                                    <small class="text-muted"><?php echo htmlspecialchars($loan['account_number']); ?></small>
                                                </td>
                                                <td>UGX <?php echo number_format($loan['loan_amount'], 2); ?></td>
                                                <td><?php echo ucfirst(str_replace('_', ' ', $loan['loan_type'])); ?></td>
                                                <td><?php echo $loan['term_years']; ?> years</td>
                                                <td><?php echo date('M j, Y', strtotime($loan['application_date'])); ?></td>
                                                <td>
                                                    <span class="loan-status-<?php echo $loan['status']; ?>">
                                                        <?php echo ucfirst($loan['status']); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <div class="btn-group">
                                                        <button class="btn btn-sm btn-outline-primary" 
                                                                data-bs-toggle="modal" 
                                                                data-bs-target="#loanModal"
                                                                onclick="viewLoanDetails(<?php echo htmlspecialchars(json_encode($loan)); ?>)">
                                                            <i class="fas fa-eye"></i>
                                                        </button>
                                                        <?php if ($loan['status'] === 'pending'): ?>
                                                            <button class="btn btn-sm btn-outline-success" 
                                                                    data-bs-toggle="modal" 
                                                                    data-bs-target="#actionModal"
                                                                    onclick="prepareAction(<?php echo $loan['id']; ?>, 'approve')">
                                                                <i class="fas fa-check"></i>
                                                            </button>
                                                            <button class="btn btn-sm btn-outline-danger"
                                                                    data-bs-toggle="modal" 
                                                                    data-bs-target="#actionModal"
                                                                    onclick="prepareAction(<?php echo $loan['id']; ?>, 'reject')">
                                                                <i class="fas fa-times"></i>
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

    <!-- Loan Details Modal -->
    <div class="modal fade" id="loanModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Loan Application Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="loanDetailsContent">
                    <!-- Content will be loaded by JavaScript -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Action Modal -->
    <div class="modal fade" id="actionModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" id="actionForm">
                    <div class="modal-header">
                        <h5 class="modal-title" id="actionModalTitle">Process Loan Application</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="loan_id" id="actionLoanId">
                        <input type="hidden" name="action" id="actionType">
                        
                        <div class="mb-3">
                            <label for="officer_notes" class="form-label">Officer Notes</label>
                            <textarea class="form-control" id="officer_notes" name="officer_notes" 
                                      rows="4" placeholder="Add notes about your decision..."></textarea>
                        </div>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            <span id="actionMessage">This action cannot be undone.</span>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn" id="actionSubmitBtn">
                            <i class="fas fa-check me-2"></i>Confirm
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Filter loans by status
        function filterLoans(status) {
            const rows = document.querySelectorAll('.loan-row');
            const filterBtns = document.querySelectorAll('.filter-btn');
            
            // Update active filter button
            filterBtns.forEach(btn => {
                btn.classList.remove('active');
                if (btn.textContent.toLowerCase().includes(status)) {
                    btn.classList.add('active');
                }
            });
            
            // Show/hide rows
            rows.forEach(row => {
                if (status === 'all' || row.getAttribute('data-status') === status) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        }
        
        // View loan details
        function viewLoanDetails(loan) {
            const content = `
                <div class="loan-details">
                    <h6>Customer Information</h6>
                    <div class="detail-item">
                        <span class="detail-label">Full Name:</span>
                        <span class="detail-value">${loan.first_name} ${loan.last_name}</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Account Number:</span>
                        <span class="detail-value">${loan.account_number}</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Phone:</span>
                        <span class="detail-value">${loan.phone}</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Email:</span>
                        <span class="detail-value">${loan.email}</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Occupation:</span>
                        <span class="detail-value">${loan.occupation}</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Monthly Income:</span>
                        <span class="detail-value">UGX ${Number(loan.monthly_income).toLocaleString()}</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Account Balance:</span>
                        <span class="detail-value">UGX ${Number(loan.account_balance).toLocaleString()}</span>
                    </div>
                </div>
                
                <div class="loan-details">
                    <h6>Loan Information</h6>
                    <div class="detail-item">
                        <span class="detail-label">Loan Amount:</span>
                        <span class="detail-value">UGX ${Number(loan.loan_amount).toLocaleString()}</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Loan Type:</span>
                        <span class="detail-value">${loan.loan_type.charAt(0).toUpperCase() + loan.loan_type.slice(1).replace('_', ' ')}</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Repayment Term:</span>
                        <span class="detail-value">${loan.term_years} years</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Purpose:</span>
                        <span class="detail-value">${loan.purpose}</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Applied Date:</span>
                        <span class="detail-value">${new Date(loan.application_date).toLocaleDateString()}</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Status:</span>
                        <span class="detail-value loan-status-${loan.status}">${loan.status.charAt(0).toUpperCase() + loan.status.slice(1)}</span>
                    </div>
                </div>
            `;
            
            document.getElementById('loanDetailsContent').innerHTML = content;
        }
        
        // Prepare action modal
        function prepareAction(loanId, action) {
            document.getElementById('actionLoanId').value = loanId;
            document.getElementById('actionType').value = action;
            
            const actionTitle = action === 'approve' ? 'Approve Loan Application' : 'Reject Loan Application';
            const actionMessage = action === 'approve' 
                ? 'Approving this loan will make it available for disbursement.' 
                : 'Rejecting this loan will notify the customer and close the application.';
            const btnClass = action === 'approve' ? 'btn-success' : 'btn-danger';
            const btnText = action === 'approve' ? 'Approve Loan' : 'Reject Loan';
            
            document.getElementById('actionModalTitle').textContent = actionTitle;
            document.getElementById('actionMessage').textContent = actionMessage;
            document.getElementById('actionSubmitBtn').className = `btn ${btnClass}`;
            document.getElementById('actionSubmitBtn').innerHTML = `<i class="fas fa-${action === 'approve' ? 'check' : 'times'} me-2"></i>${btnText}`;
        }
    </script>
</body>
</html>


