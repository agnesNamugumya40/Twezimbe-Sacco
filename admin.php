<?php
session_start();

// 1. Check if user is logged in as admin
if (!isset($_SESSION['is_admin']) || !$_SESSION['is_admin']) {
    header("Location: login.php");
    exit();
}

// 2. Database connection
require_once 'db_config.php';

// 3. Get Statistics
$stats = [];
// Total customers
$res = $conn->query("SELECT COUNT(*) as total FROM users WHERE is_officer = 0");
$stats['total_customers'] = $res->fetch_assoc()['total'];

// Total officers
$res = $conn->query("SELECT COUNT(*) as total FROM users WHERE is_officer = 1 AND account_number != 'AD000001'");
$stats['total_officers'] = $res->fetch_assoc()['total'];

// Total loans & Pending
$res = $conn->query("SELECT COUNT(*) as total, SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending FROM loans");
$row = $res->fetch_assoc();
$stats['total_loans'] = $row['total'];
$stats['pending_loans'] = $row['pending'];

// Total system liquidity (deposits)
$res = $conn->query("SELECT SUM(amount) as total FROM transactions WHERE transaction_type = 'deposit'");
$stats['total_deposits'] = $res->fetch_assoc()['total'] ?? 0;

// 4. Activity Query
$sql = "SELECT 'loan' as type, CONCAT('Loan from ', u.first_name) as msg, l.application_date as dt 
        FROM loans l JOIN users u ON l.user_id = u.id 
        UNION ALL 
        SELECT 'user' as type, CONCAT('New: ', first_name) as msg, registration_date as dt 
        FROM users WHERE is_officer = 0 
        ORDER BY dt DESC LIMIT 6";
$recent_activities = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Executive Admin | Twezimbe</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root { --primary: #0061ff; --navy: #1e293b; --bg: #f4f7f6; --emerald: #10b981; }
        body { background-color: var(--bg); font-family: 'Inter', sans-serif; color: #334155; }
        .sidebar { width: 260px; background: var(--navy); min-height: 100vh; position: fixed; color: white; padding: 20px 0; z-index: 1000; }
        .nav-link { color: #94a3b8; padding: 12px 25px; display: block; text-decoration: none; transition: 0.3s; font-size: 0.9rem; }
        .nav-link:hover, .nav-link.active { background: rgba(255,255,255,0.1); color: white; }
        .main-wrapper { margin-left: 260px; padding: 40px; }
        .stat-card { background: white; border: none; border-radius: 16px; box-shadow: 0 4px 12px rgba(0,0,0,0.03); padding: 25px; transition: 0.3s; }
        .stat-card:hover { transform: translateY(-3px); box-shadow: 0 10px 20px rgba(0,0,0,0.05); }
        .icon-box { width: 48px; height: 48px; border-radius: 12px; display: flex; align-items: center; justify-content: center; margin-bottom: 15px; }
        .activity-item { padding: 12px 0; border-bottom: 1px solid #f1f5f9; }
        .activity-item:last-child { border: none; }
        hr.opacity-10 { border-color: rgba(255,255,255,0.1); }
    </style>
</head>
<body>

<aside class="sidebar">
    <div class="px-4 mb-5 text-center">
        <h3 class="fw-bold tracking-tight">Twezimbe<span class="text-primary">.</span></h3>
        <small class="text-uppercase text-muted fw-bold" style="font-size: 10px; letter-spacing: 1px;">Admin Control</small>
    </div>
    <nav class="nav flex-column px-3">
        <a href="admin.php" class="nav-link active rounded-3 mb-1"><i class="fas fa-th-large me-2"></i> Dashboard</a>
        <a href="add_customer.php" class="nav-link rounded-3 mb-1"><i class="fas fa-user-plus me-2"></i> Create User</a>
        <a href="manage_users.php" class="nav-link rounded-3 mb-1"><i class="fas fa-users-cog me-2"></i> Manage Users</a>
        <a href="manage_officers.php" class="nav-link rounded-3 mb-1"><i class="fas fa-user-shield me-2"></i> Manage Officers</a>
        <a href="admin_loan_management.php" class="nav-link rounded-3 mb-1"><i class="fas fa-hand-holding-dollar me-2"></i> Loan Pipeline</a>
        <a href="reports.php" class="nav-link rounded-3 mb-1"><i class="fas fa-chart-line me-2"></i>Generate Reports</a>
        <hr class="opacity-10">
        <a href="logout.php" class="nav-link text-danger"><i class="fas fa-power-off me-2"></i> Logout</a>
    </nav>
</aside>

<main class="main-wrapper">
    <header class="d-flex justify-content-between align-items-center mb-5">
        <div>
            <h2 class="fw-bold m-0">System Overview</h2>
            <p class="text-muted small">Welcome back, Administrator</p>
        </div>
        <div class="d-flex align-items-center bg-white p-2 rounded-pill shadow-sm px-3">
            <div class="me-3 text-end">
                <p class="small fw-bold m-0"><?php echo isset($_SESSION['account_number']) ? $_SESSION['account_number'] : 'Admin'; ?></p>
                <span class="badge bg-success-subtle text-success border-0" style="font-size: 10px;">SYSTEM LIVE</span>
            </div>
            <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                <i class="fas fa-user-tie"></i>
            </div>
        </div>
    </header>

    <div class="row g-4 mb-5">
        <div class="col-md-3">
            <div class="stat-card">
                <div class="icon-box bg-primary-subtle text-primary"><i class="fas fa-users"></i></div>
                <p class="text-muted small fw-bold text-uppercase mb-1">Total Members</p>
                <h3 class="fw-bold mb-0"><?php echo number_format($stats['total_customers']); ?></h3>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card">
                <div class="icon-box bg-success-subtle text-success"><i class="fas fa-wallet"></i></div>
                <p class="text-muted small fw-bold text-uppercase mb-1">System Liquidity</p>
                <h3 class="fw-bold mb-0">UGX <?php echo number_format($stats['total_deposits'] / 1000000, 1); ?>M</h3>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card">
                <div class="icon-box bg-warning-subtle text-warning"><i class="fas fa-file-invoice-dollar"></i></div>
                <p class="text-muted small fw-bold text-uppercase mb-1">Pending Loans</p>
                <h3 class="fw-bold mb-0"><?php echo $stats['pending_loans']; ?></h3>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card">
                <div class="icon-box bg-info-subtle text-info"><i class="fas fa-user-shield"></i></div>
                <p class="text-muted small fw-bold text-uppercase mb-1">Staff Officers</p>
                <h3 class="fw-bold mb-0"><?php echo $stats['total_officers']; ?></h3>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="stat-card h-100">
                <h5 class="fw-bold mb-4">Transaction Activity</h5>
                <canvas id="growthChart" height="150"></canvas>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="stat-card h-100">
                <h5 class="fw-bold mb-4">Live Audit Trail</h5>
                <div class="activity-feed">
                    <?php while($act = $recent_activities->fetch_assoc()): ?>
                    <div class="activity-item d-flex align-items-center">
                        <div class="me-3 bg-light rounded-circle d-flex align-items-center justify-content-center" style="width: 35px; height: 35px; font-size: 0.8rem;">
                            <i class="fas <?php echo $act['type'] == 'loan' ? 'fa-file-invoice text-warning' : 'fa-user-plus text-primary'; ?>"></i>
                        </div>
                        <div>
                            <p class="small fw-bold m-0"><?php echo htmlspecialchars($act['msg']); ?></p>
                            <small class="text-muted" style="font-size: 10px;"><?php echo date('d M, H:i', strtotime($act['dt'])); ?></small>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
                <button class="btn btn-light w-100 mt-4 fw-bold small py-2" style="font-size: 12px;">VIEW SYSTEM LOGS</button>
            </div>
        </div>
    </div>
</main>

<script>
    const ctx = document.getElementById('growthChart').getContext('2d');
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
            datasets: [{
                label: 'Volume',
                data: [12, 19, 15, 25, 22, 30, 28],
                borderColor: '#0061ff',
                backgroundColor: 'rgba(0, 97, 255, 0.05)',
                fill: true,
                tension: 0.4,
                borderWidth: 3,
                pointRadius: 0
            }]
        },
        options: {
            plugins: { legend: { display: false } },
            scales: {
                y: { display: false },
                x: { grid: { display: false }, ticks: { color: '#94a3b8' } }
            }
        }
    });
</script>

</body>
</html>