<?php
session_start();

require_once 'db_config.php';

// 2. Security Check
if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_officer']) || !$_SESSION['is_officer']) {
    header("Location: login.php");
    exit();
}

// 3. Fetch all loans with user details
$query = "SELECT l.*, u.first_name, u.last_name, u.account_number 
          FROM loans l 
          JOIN users u ON l.user_id = u.id 
          ORDER BY l.application_date DESC";
$result = $conn->query($query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Loan Requests | Twezimbe</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background-color: #f4f7f6; font-family: 'Inter', sans-serif; }
        .sidebar { width: 250px; background: #1e293b; min-height: 100vh; position: fixed; color: white; padding: 20px 0; }
        .nav-link { color: #94a3b8; padding: 12px 25px; display: block; text-decoration: none; transition: 0.3s; }
        .nav-link:hover, .nav-link.active { background: rgba(255,255,255,0.1); color: white; }
        .main-wrapper { margin-left: 250px; padding: 40px; }
        
        .page-header { margin-bottom: 30px; }
        .request-card { 
            background: white; 
            border-radius: 15px; 
            border: none; 
            box-shadow: 0 4px 12px rgba(0,0,0,0.05); 
            margin-bottom: 15px; 
            transition: transform 0.2s;
        }
        .request-card:hover { transform: translateY(-3px); }
        
        .status-badge { padding: 6px 12px; border-radius: 8px; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; }
        .bg-pending { background: #fff7ed; color: #c2410c; }
        .bg-approved { background: #f0fdf4; color: #16a34a; }
        .bg-rejected { background: #fef2f2; color: #dc2626; }
        
        .search-bar { border-radius: 10px; border: 1px solid #e2e8f0; padding: 10px 20px; width: 300px; }
    </style>
</head>
<body>

<div class="sidebar">
    <div class="px-4 mb-4"><h3>Twezimbe</h3></div>
    <nav class="nav flex-column">
        <a class="nav-link" href="officer.php"><i class="fas fa-th-large me-2"></i> Dashboard</a>
        <a class="nav-link active" href="loan_requests.php"><i class="fas fa-file-invoice-dollar me-2"></i> Loan Requests</a>
        <a class="nav-link" href="customers.php"><i class="fas fa-users me-2"></i> Customers</a>
        <hr class="mx-3 opacity-20">
        <a class="nav-link text-danger" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i> Logout</a>
    </nav>
</div>

<div class="main-wrapper">
    <div class="container-fluid">
        <div class="d-flex justify-content-between align-items-center page-header">
            <div>
                <h2 class="fw-bold mb-1">Loan Requests</h2>
                <p class="text-muted">Manage and review all incoming loan applications</p>
            </div>
            <input type="text" class="search-bar" id="searchInput" placeholder="Search by name or account...">
        </div>

        <div class="row">
            <div class="col-12">
                <div class="table-responsive">
                    <table class="table table-hover align-middle bg-white rounded-3 overflow-hidden shadow-sm">
                        <thead class="bg-light">
                            <tr>
                                <th class="ps-4 py-3">Client Details</th>
                                <th>Account</th>
                                <th>Requested Amount</th>
                                <th>Date</th>
                                <th>Status</th>
                                <th class="text-end pe-4">Action</th>
                            </tr>
                        </thead>
                        <tbody id="requestTable">
                            <?php while($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td class="ps-4">
                                    <div class="fw-bold text-dark"><?php echo htmlspecialchars($row['first_name'] . ' ' . $row['last_name']); ?></div>
                                    <small class="text-muted">Loan ID: #LN-<?php echo $row['id']; ?></small>
                                </td>
                                <td><code class="text-primary fw-bold"><?php echo $row['account_number']; ?></code></td>
                                <td class="fw-bold">UGX <?php echo number_format($row['loan_amount']); ?></td>
                                <td class="text-muted small"><?php echo date('M d, Y', strtotime($row['application_date'])); ?></td>
                                <td>
                                    <span class="status-badge bg-<?php echo strtolower($row['status']); ?>">
                                        <?php echo $row['status']; ?>
                                    </span>
                                </td>
                                <td class="text-end pe-4">
                                    <a href="review_loan.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-bold">
                                        Review
                                    </a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Simple Search Filter
document.getElementById('searchInput').addEventListener('keyup', function() {
    let filter = this.value.toLowerCase();
    let rows = document.querySelectorAll('#requestTable tr');
    
    rows.forEach(row => {
        let text = row.textContent.toLowerCase();
        row.style.display = text.includes(filter) ? '' : 'none';
    });
});
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>