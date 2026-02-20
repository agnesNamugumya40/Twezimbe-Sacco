<?php
session_start();

// 1. Security Check
if (!isset($_SESSION['user_id']) || !$_SESSION['is_admin']) {
    header("Location: login.php");
    exit();
}

require_once 'db_config.php';

// --- STATS COLLECTION ---
$queries = [
    'total_users' => "SELECT COUNT(*) FROM users WHERE is_officer=0",
    'total_liquidity' => "SELECT 
        IFNULL(SUM(CASE WHEN transaction_type IN ('deposit', 'loan_repayment') THEN amount ELSE 0 END), 0) - 
        IFNULL(SUM(CASE WHEN transaction_type IN ('withdrawal', 'loan_disbursement') THEN amount ELSE 0 END), 0) 
        FROM transactions",
    'active_loans' => "SELECT COUNT(*) FROM loans WHERE status LIKE 'active%'",
    'interest_revenue' => "SELECT IFNULL(SUM(amount), 0) FROM transactions WHERE transaction_type LIKE 'interest%'",
    'total_disbursed' => "SELECT IFNULL(SUM(loan_amount), 0) FROM loans WHERE status LIKE 'active%'",
    'avg_loan' => "SELECT IFNULL(AVG(loan_amount), 0) FROM loans WHERE status LIKE 'active%'",
    'overdue_loans' => "SELECT COUNT(*) FROM loans WHERE status LIKE 'active%' AND due_date < CURDATE()"
];

$stats = [];
foreach ($queries as $key => $sql) {
    $res = $conn->query($sql);
    $stats[$key] = ($res) ? $res->fetch_row()[0] : 0;
}

// --- GRAPH DATA ---
$loan_status_labels = []; $loan_status_counts = [];
$res_loan = $conn->query("SELECT status, COUNT(*) as total FROM loans GROUP BY status");
if ($res_loan) {
    while ($row = $res_loan->fetch_assoc()) {
        $loan_status_labels[] = ucfirst($row['status']);
        $loan_status_counts[] = $row['total'];
    }
}

$monthly_labels = []; $monthly_deposits = []; $monthly_repayments = [];
$res_trans = $conn->query("SELECT DATE_FORMAT(transaction_date, '%b %Y') as month, 
           SUM(CASE WHEN transaction_type='deposit' THEN amount ELSE 0 END) as dep,
           SUM(CASE WHEN transaction_type='loan_repayment' THEN amount ELSE 0 END) as rep
    FROM transactions GROUP BY month ORDER BY MIN(transaction_date) ASC LIMIT 12");
if ($res_trans) {
    while ($row = $res_trans->fetch_assoc()) {
        $monthly_labels[] = $row['month'];
        $monthly_deposits[] = $row['dep'];
        $monthly_repayments[] = $row['rep'];
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Twezimbe Financial Export</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root { --navy: #1e293b; --primary: #0061ff; --bg: #f8fafc; }
        body { background: var(--bg); font-family: 'Inter', sans-serif; }
        
        /* UI Elements */
        .sidebar { width: 260px; background: var(--navy); min-height: 100vh; position: fixed; color: white; padding: 20px 0; }
        .main-wrapper { margin-left: 260px; padding: 40px; }
        .nav-link { color: #94a3b8; padding: 12px 25px; text-decoration: none; display: block; }
        .nav-link.active { background: rgba(255,255,255,0.1); color: white; border-right: 4px solid var(--primary); }
        
        /* Report Cards */
        .report-card { background: white; border-radius: 12px; border: none; box-shadow: 0 2px 4px rgba(0,0,0,0.05); margin-bottom: 20px; }
        .stat-label { font-size: 0.75rem; text-transform: uppercase; font-weight: 700; color: #64748b; }
        .stat-value { font-size: 1.4rem; font-weight: 800; color: var(--navy); }

        /* Print-Specific Styles */
        @media print {
            .sidebar, .btn-export, .no-print { display: none !important; }
            .main-wrapper { margin-left: 0 !important; padding: 0 !important; width: 100% !important; }
            body { background: white !important; }
            .report-card { border: 1px solid #dee2e6 !important; box-shadow: none !important; break-inside: avoid; }
            canvas { max-width: 100% !important; height: auto !important; }
            .print-header { display: block !important; }
        }
        .print-header { display: none; margin-bottom: 30px; border-bottom: 2px solid var(--navy); padding-bottom: 10px; }
    </style>
</head>
<body>

<aside class="sidebar">
    <div class="px-4 mb-5"><h4>Twezimbe<span class="text-primary">.</span></h4></div>
    <nav class="nav flex-column">
        <a href="admin.php" class="nav-link">Dashboard</a>
        <a href="reports.php" class="nav-link active">Financials</a>
        <a href="logout.php" class="nav-link text-danger">Logout</a>
    </nav>
</aside>

<main class="main-wrapper">
    <div class="d-flex justify-content-between align-items-center mb-5 no-print">
        <div>
            <h2 class="fw-bold m-0">System Reports</h2>
            <p class="text-muted small">Generated on: <?= date('d M Y, H:i') ?></p>
        </div>
        <button onclick="window.print()" class="btn btn-primary rounded-pill px-4 fw-bold shadow-sm btn-export">
            <i class="fas fa-file-pdf me-2"></i> PRINT REPORTS
        </button>
    </div>

    <div class="print-header">
        <h1 class="fw-bold">TWEZIMBE MICROFINANCE - FINANCIAL STATEMENT</h1>
        <p>Report Date: <?= date('d F Y') ?></p>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="report-card p-4 border-start border-primary border-4">
                <p class="stat-label mb-1">Total Liquidity</p>
                <p class="stat-value mb-0">UGX <?= number_format($stats['total_liquidity']) ?></p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="report-card p-4 border-start border-success border-4">
                <p class="stat-label mb-1">Interest Revenue</p>
                <p class="stat-value mb-0">UGX <?= number_format($stats['interest_revenue']) ?></p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="report-card p-4 border-start border-info border-4">
                <p class="stat-label mb-1">Total Disbursed</p>
                <p class="stat-value mb-0">UGX <?= number_format($stats['total_disbursed']) ?></p>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-5">
        <div class="col-md-4">
            <div class="report-card p-4 border-top border-warning border-4">
                <p class="stat-label mb-1">Portfolio Risk (PAR)</p>
                <?php $par = ($stats['active_loans'] > 0) ? ($stats['overdue_loans'] / $stats['active_loans']) * 100 : 0; ?>
                <p class="stat-value mb-0 text-warning"><?= round($par, 1) ?>%</p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="report-card p-4 border-top border-secondary border-4">
                <p class="stat-label mb-1">Avg Loan Size</p>
                <p class="stat-value mb-0">UGX <?= number_format($stats['avg_loan']) ?></p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="report-card p-4 border-top border-primary border-4">
                <p class="stat-label mb-1">Active Client Count</p>
                <p class="stat-value mb-0"><?= $stats['total_users'] ?></p>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-lg-7">
            <div class="report-card p-4 h-100">
                <h6 class="fw-bold mb-3">Revenue vs Deposits Trend</h6>
                <canvas id="trendChart" height="180"></canvas>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="report-card p-4 h-100">
                <h6 class="fw-bold mb-3">Loan Portfolio Status</h6>
                <canvas id="statusChart"></canvas>
            </div>
        </div>
    </div>
</main>

<script>
    // Initialize Charts
    const trendCtx = document.getElementById('trendChart').getContext('2d');
    new Chart(trendCtx, {
        type: 'bar',
        data: {
            labels: <?= json_encode($monthly_labels) ?>,
            datasets: [
                { label: 'Deposits', data: <?= json_encode($monthly_deposits) ?>, backgroundColor: '#0061ff', borderRadius: 4 },
                { label: 'Repayments', data: <?= json_encode($monthly_repayments) ?>, backgroundColor: '#10b981', borderRadius: 4 }
            ]
        },
        options: { responsive: true, plugins: { legend: { position: 'bottom' } } }
    });

    const statusCtx = document.getElementById('statusChart').getContext('2d');
    new Chart(statusCtx, {
        type: 'doughnut',
        data: {
            labels: <?= json_encode($loan_status_labels) ?>,
            datasets: [{ 
                data: <?= json_encode($loan_status_counts) ?>, 
                backgroundColor: ['#f59e0b', '#10b981', '#ef4444', '#0061ff'],
                borderWidth: 0 
            }]
        },
        options: { cutout: '70%', plugins: { legend: { position: 'bottom' } } }
    });
</script>

</body>
</html>