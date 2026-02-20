<?php
session_start();

require_once 'db_config.php';

// 2. Enhanced Security & Session Fix
if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_officer']) || !$_SESSION['is_officer']) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$officer_name = "Officer"; // Default fallback

// Fetch the officer's name to fix the "Undefined index" error on line 102
$name_query = $conn->prepare("SELECT first_name FROM users WHERE id = ?");
$name_query->bind_param("i", $user_id);
$name_query->execute();
$name_result = $name_query->get_result();
if ($user = $name_result->fetch_assoc()) {
    $officer_name = $user['first_name'];
}

// 3. Data Retrieval Logic
$stats = ['total_customers' => 0, 'total_loans' => 0, 'pending_loans' => 0, 'active_loans' => 0, 'total_portfolio' => 0];
$recent_loans = [];
$loan_status_data = ['pending' => 0, 'approved' => 0, 'active' => 0, 'rejected' => 0, 'completed' => 0];

try {
    // Consolidated Statistics Query
    $res = $conn->query("SELECT 
        (SELECT COUNT(*) FROM users WHERE is_officer = 0) as customers,
        (SELECT COUNT(*) FROM loans) as loans,
        (SELECT COUNT(*) FROM loans WHERE status = 'pending') as pending,
        (SELECT COUNT(*) FROM loans WHERE status = 'active') as active,
        (SELECT SUM(loan_amount) FROM loans WHERE status IN ('approved', 'active')) as portfolio");
    
    $row = $res->fetch_assoc();
    $stats['total_customers'] = $row['customers'] ?? 0;
    $stats['total_loans'] = $row['loans'] ?? 0;
    $stats['pending_loans'] = $row['pending'] ?? 0;
    $stats['active_loans'] = $row['active'] ?? 0;
    $stats['total_portfolio'] = $row['portfolio'] ?? 0;

    // Recent Loans with User Names (Matches your table layout)
    $loans_res = $conn->query("SELECT l.*, u.first_name, u.last_name FROM loans l 
                               JOIN users u ON l.user_id = u.id 
                               ORDER BY l.application_date DESC LIMIT 5");
    while($row = $loans_res->fetch_assoc()) { 
        $recent_loans[] = $row; 
    }

    // Chart Data
    $chart_res = $conn->query("SELECT status, COUNT(*) as count FROM loans GROUP BY status");
    while($row = $chart_res->fetch_assoc()) { 
        $loan_status_data[$row['status']] = $row['count']; 
    }

} catch (Exception $e) { 
    error_log($e->getMessage()); 
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Officer Dashboard | Twezimbe</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root { 
            --sidebar-bg: #1e293b; 
            --accent: #3b82f6; 
            --bg-light: #f8fafc;
        }
        
        body { 
            background-color: var(--bg-light); 
            font-family: 'Inter', sans-serif; 
            margin: 0;
        }
        
        /* Sidebar Styling based on your screenshot */
        .sidebar { 
            width: 260px; 
            background: var(--sidebar-bg); 
            min-height: 100vh; 
            position: fixed; 
            color: white;
            padding-top: 20px;
        }

        .sidebar-brand {
            padding: 0 25px 30px;
            font-size: 1.5rem;
            font-weight: 700;
            display: flex;
            align-items: center;
        }

        .nav-link { 
            color: #94a3b8; 
            padding: 12px 25px; 
            margin: 4px 15px; 
            border-radius: 10px; 
            transition: 0.3s;
            display: flex;
            align-items: center;
        }

        .nav-link i { width: 25px; }

        .nav-link:hover, .nav-link.active { 
            background: var(--accent); 
            color: white; 
        }

        .nav-link.text-danger:hover {
            background: #ef4444;
        }
        
        /* Main Layout */
        .main-wrapper { 
            margin-left: 260px; 
            padding: 40px; 
        }
        
        /* Card Styling */
        .stat-card { 
            border: none; 
            border-radius: 20px; 
            padding: 25px;
            background: white; 
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
            transition: 0.3s;
        }

        .stat-card:hover { transform: translateY(-5px); }
        
        .table-card { 
            background: white; 
            border-radius: 20px; 
            padding: 30px;
            border: none; 
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
        }

        /* Status Pills */
        .status-pill { 
            padding: 6px 14px; 
            border-radius: 8px; 
            font-size: 0.85rem; 
            font-weight: 600; 
        }
        
        .bg-pending { background: #fff7ed; color: #c2410c; }
        .bg-approved { background: #f0fdf4; color: #15803d; }
        .bg-active { background: #eff6ff; color: #1d4ed8; }

        .btn-review {
            border: 1px solid #e2e8f0;
            background: white;
            color: #3b82f6;
            padding: 5px 15px;
            border-radius: 8px;
            font-size: 0.9rem;
            text-decoration: none;
            transition: 0.2s;
        }

        .btn-review:hover {
            background: #3b82f6;
            color: white;
        }
    </style>
</head>
<body>

<div class="sidebar">
    <div class="sidebar-brand">
        <i class="fas fa-university me-2"></i> Twezimbe
    </div>
    <nav class="nav flex-column">
        <a class="nav-link active" href="officer.php"><i class="fas fa-th-large"></i> Overview</a>
        <a class="nav-link" href="loan_requests.php"><i class="fas fa-list-ul"></i> Loan Requests</a>
        <a class="nav-link" href="customers_officer.php"><i class="fas fa-users"></i> Customers</a>
        <a class="nav-link text-danger" style="margin-top: 50px;" href="logout.php">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </nav>
</div>

<div class="main-wrapper">
    <div class="d-flex justify-content-between align-items-start mb-5">
        <div>
            <h1 class="fw-bold text-dark mb-1">Portfolio Insights</h1>
            <p class="text-muted">Welcome back, Officer <?php echo htmlspecialchars($officer_name); ?></p>
        </div>
        <div class="bg-white border rounded-3 px-3 py-2 shadow-sm">
            <i class="far fa-calendar-alt me-2 text-primary"></i>
            <span class="fw-bold"><?php echo date('D, M d Y'); ?></span>
        </div>
    </div>

    <div class="row g-4 mb-5">
        <div class="col-md-3">
            <div class="stat-card">
                <small class="text-muted fw-bold text-uppercase">Active Loans</small>
                <h2 class="fw-bold my-2"><?php echo $stats['active_loans']; ?></h2>
                <div class="text-success small"><i class="fas fa-arrow-up"></i> Running portfolio</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card">
                <small class="text-muted fw-bold text-uppercase">Total Portfolio</small>
                <h2 class="fw-bold my-2">UGX <?php echo number_format($stats['total_portfolio'] / 1000000, 1); ?>M</h2>
                <div class="text-primary small">Capital Outlay</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card">
                <small class="text-muted fw-bold text-uppercase">Pending Approval</small>
                <h2 class="fw-bold my-2 text-warning"><?php echo $stats['pending_loans']; ?></h2>
                <div class="text-muted small">Needs review</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card">
                <small class="text-muted fw-bold text-uppercase">Total Clients</small>
                <h2 class="fw-bold my-2"><?php echo $stats['total_customers']; ?></h2>
                <div class="text-muted small">Registered users</div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="table-card h-100">
                <h5 class="fw-bold mb-4">Loan Distribution</h5>
                <div style="height: 280px;">
                    <canvas id="loanChart"></canvas>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="table-card h-100">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h5 class="fw-bold mb-0">Recent Loan Applications</h5>
                    <a href="loan_requests.php" class="btn btn-sm btn-light px-3">View All</a>
                </div>
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr class="text-muted">
                                <th>Client Name</th>
                                <th>Amount</th>
                                <th>Status</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(empty($recent_loans)): ?>
                                <tr><td colspan="4" class="text-center py-4">No recent applications found.</td></tr>
                            <?php else: ?>
                                <?php foreach($recent_loans as $loan): ?>
                                <tr>
                                    <td>
                                        <div class="fw-bold"><?php echo htmlspecialchars($loan['first_name'] . ' ' . $loan['last_name']); ?></div>
                                        <small class="text-muted"><?php echo date('M d, Y', strtotime($loan['application_date'])); ?></small>
                                    </td>
                                    <td class="fw-bold">UGX <?php echo number_format($loan['loan_amount']); ?></td>
                                    <td>
                                        <span class="status-pill bg-<?php echo strtolower($loan['status']); ?>">
                                            <?php echo ucfirst($loan['status']); ?>
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        <a href="review_loan.php?id=<?php echo $loan['id']; ?>" class="btn-review">Review</a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
const ctx = document.getElementById('loanChart').getContext('2d');
new Chart(ctx, {
    type: 'doughnut',
    data: {
        labels: ['Pending', 'Approved', 'Active', 'Rejected'],
        datasets: [{
            data: [
                <?php echo $loan_status_data['pending']; ?>,
                <?php echo $loan_status_data['approved']; ?>,
                <?php echo $loan_status_data['active']; ?>,
                <?php echo $loan_status_data['rejected']; ?>
            ],
            backgroundColor: ['#f59e0b', '#10b981', '#3b82f6', '#ef4444'],
            hoverOffset: 15,
            borderWidth: 0
        }]
    },
    options: {
        maintainAspectRatio: false,
        cutout: '75%',
        plugins: {
            legend: { 
                position: 'bottom',
                labels: { usePointStyle: true, padding: 25, font: { size: 12 } }
            }
        }
    }
});
</script>

</body>
</html>