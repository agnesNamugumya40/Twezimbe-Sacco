<?php
// 1. Session and Security
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

require_once 'db_config.php';
$user_id = $_SESSION['user_id'];

// 2. Fetch Detailed User Info
$user_sql = "SELECT first_name, last_name, email, phone, address, profile_pic, 
                    registration_date, occupation, monthly_income, id_type, id_number,
                    kin_name, kin_relationship, kin_phone, KIN_ADDRESS, account_number 
             FROM users WHERE id = ?";
$user_query = $conn->prepare($user_sql);
$user_query->bind_param("i", $user_id);
$user_query->execute();
$user_data = $user_query->get_result()->fetch_assoc();
$user_query->close(); // Safe to close because we used fetch_assoc() already

$profile_pic = !empty($user_data['profile_pic']) ? $user_data['profile_pic'] : 'assets/default-avatar.png';
$full_name = $user_data['first_name'] . " " . $user_data['last_name'];

// 3. Fetch Recent Loan
$loan_sql = "SELECT * FROM loans WHERE user_id = ? ORDER BY application_date DESC LIMIT 1";
$stmt = $conn->prepare($loan_sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$loan_res = $stmt->get_result();
$existing_loan = ($loan_res->num_rows > 0) ? $loan_res->fetch_assoc() : null;
$stmt->close(); // Safe to close because we used fetch_assoc() already

// 4. Fetch Transactions
$trans_sql = "SELECT transaction_type, amount, balance_after, status, transaction_date 
              FROM transactions WHERE user_id = ? ORDER BY transaction_date DESC LIMIT 5";
$t_stmt = $conn->prepare($trans_sql);
$t_stmt->bind_param("i", $user_id);
$t_stmt->execute();
$transactions = $t_stmt->get_result(); 

// IMPORTANT: Do NOT close $t_stmt here. 
// It must stay open because the HTML loop below needs it.
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?php echo $full_name; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --primary: #2c3e50; --secondary: #3498db; --accent: #1abc9c; }
        body { background-color: #f4f7f6; font-family: 'Segoe UI', sans-serif; overflow-x: hidden; }
        .sidebar { width: 280px; background: var(--primary); color: white; min-height: 100vh; position: fixed; transition: all 0.3s ease; z-index: 1000; }
        .main-content { margin-left: 280px; padding: 20px; transition: all 0.3s ease; }
        #sidebar-overlay { display: none; position: fixed; width: 100vw; height: 100vh; background: rgba(0,0,0,0.5); z-index: 999; }
        @media (max-width: 991.98px) {
            .sidebar { margin-left: -280px; }
            .sidebar.active { margin-left: 0; }
            .main-content { margin-left: 0; }
            #sidebar-overlay.active { display: block; }
        }
        .profile-section { padding: 30px 20px; text-align: center; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .profile-img { width: 80px; height: 80px; border-radius: 50%; object-fit: cover; border: 3px solid var(--secondary); margin-bottom: 10px; }
        .nav-link { color: #bdc3c7; padding: 12px 25px; transition: 0.3s; border-radius: 5px; margin: 5px 15px; cursor: pointer; text-decoration: none; display: block; }
        .nav-link:hover, .nav-link.active { color: white; background: rgba(255,255,255,0.1); }
        .card { border: none; border-radius: 15px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
        .mobile-nav { display: none; background: white; padding: 10px 20px; border-bottom: 1px solid #ddd; }
        @media (max-width: 991.98px) { .mobile-nav { display: flex; justify-content: space-between; align-items: center; position: sticky; top: 0; z-index: 998; } }
        .info-label { color: #7f8c8d; font-size: 0.75rem; text-transform: uppercase; font-weight: bold; margin-bottom: 2px; }
        .info-value { color: #2c3e50; font-weight: 600; margin-bottom: 12px; font-size: 0.95rem; }
    </style>
</head>
<body>

<div id="sidebar-overlay" onclick="toggleSidebar()"></div>

<div class="mobile-nav">
    <button class="btn btn-dark" onclick="toggleSidebar()"><i class="fas fa-bars"></i></button>
    <h6 class="mb-0 fw-bold">Twezimbe MF</h6>
    <img src="<?php echo $profile_pic; ?>" class="rounded-circle" width="35" height="35" style="object-fit: cover;">
</div>

<div class="sidebar" id="sidebar">
    <div class="profile-section">
        <img src="<?php echo $profile_pic; ?>" class="profile-img">
        <h6 class="mb-0 fw-bold"><?php echo $full_name; ?></h6>
        <small class="opacity-75">ID: #<?php echo $user_id; ?></small>
    </div>
    <nav class="nav flex-column mt-3">
        <a class="nav-link active" href="client.php"><i class="fas fa-home me-2"></i> Dashboard</a>
        <a class="nav-link" data-bs-toggle="modal" data-bs-target="#profileModal"><i class="fas fa-user-circle me-2"></i> My Profile</a>
        <a class="nav-link" href="application.php"><i class="fas fa-hand-holding-dollar me-2"></i> Apply for Loan</a>
        <a class="nav-link text-danger mt-5" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i> Logout</a>
    </nav>
</div>

<div class="main-content">
    <div class="container-fluid">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
            <h2 class="fw-bold h4 mb-0">Dashboard Overview</h2>
            <span class="badge bg-dark px-3 py-2 rounded-pill align-self-start">Acc: <?php echo $user_data['account_number']; ?></span>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-12 col-md-5">
                <div class="card p-4 h-100">
                    <h6 class="text-muted small fw-bold mb-4">CURRENT LOAN</h6>
                    <?php if ($existing_loan): ?>
                        <h3 class="fw-bold">UGX <?php echo number_format($existing_loan['loan_amount']); ?></h3>
                        <span class="badge bg-success py-2 px-3 align-self-start"><?php echo strtoupper($existing_loan['status']); ?></span>
                    <?php else: ?>
                        <p class="text-muted">No active loans.</p>
                        <a href="application.php" class="btn btn-outline-primary btn-sm rounded-pill w-50">Apply Now</a>
                    <?php endif; ?>
                </div>
            </div>

            <div class="col-12 col-md-7">
                <div class="card p-4 h-100 border-start border-primary border-4">
                    <h6 class="text-muted small fw-bold mb-3">LOAN CALCULATOR (10% INT)</h6>
                    <div class="row g-2">
                        <div class="col-12 col-sm-6">
                            <input type="number" id="c_amt" class="form-control" placeholder="Amount (UGX)" oninput="recalc()">
                        </div>
                        <div class="col-12 col-sm-6">
                            <select id="c_mos" class="form-select" onchange="recalc()">
                                <option value="1">1 Month</option>
                                <option value="6" selected>6 Months</option>
                                <option value="12">12 Months</option>
                            </select>
                        </div>
                    </div>
                    <div class="mt-3 p-3 bg-light rounded text-center">
                        <span class="text-muted small">Est. Monthly Repayment:</span>
                        <h4 class="text-primary fw-bold mb-0" id="c_res">UGX 0</h4>
                    </div>
                </div>
            </div>
        </div>

        <div class="card p-3 p-md-4">
            <h5 class="fw-bold mb-4">Recent Transactions</h5>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr class="small text-uppercase"><th>Date</th><th>Type</th><th>Amount</th><th>Status</th></tr>
                    </thead>
                    <tbody class="small">
                        <?php if ($transactions && $transactions->num_rows > 0): ?>
                            <?php while($t = $transactions->fetch_assoc()): ?>
                                <tr>
                                    <td class="text-nowrap"><?php echo date('M d, Y', strtotime($t['transaction_date'])); ?></td>
                                    <td class="fw-bold"><?php echo ucwords(str_replace('_', ' ', $t['transaction_type'])); ?></td>
                                    <td class="text-nowrap">UGX <?php echo number_format($t['amount']); ?></td>
                                    <td><span class="badge bg-info"><?php echo $t['status']; ?></span></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="4" class="text-center text-muted">No transactions found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="profileModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-fullscreen-md-down modal-dialog-centered">
        <div class="modal-content border-0">
            <div class="modal-header bg-primary text-white py-3">
                <h5 class="modal-title fw-bold">Full Member Profile</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row g-4">
                    <div class="col-12 col-md-4 text-center border-md-end">
                        <img src="<?php echo $profile_pic; ?>" class="rounded-circle shadow-sm mb-3" style="width:120px; height:120px; object-fit:cover; border: 5px solid #f8f9fa;">
                        <h5 class="fw-bold mb-0"><?php echo $full_name; ?></h5>
                        <p class="text-muted small">Member since <?php echo date('Y', strtotime($user_data['registration_date'])); ?></p>
                        <div class="badge bg-success rounded-pill px-3">Active Account</div>
                    </div>
                    <div class="col-12 col-md-8 px-md-4">
                        <div class="row g-2">
                            <div class="col-6">
                                <p class="info-label">Email</p>
                                <p class="info-value text-truncate"><?php echo $user_data['email']; ?></p>
                            </div>
                            <div class="col-6">
                                <p class="info-label">Phone</p>
                                <p class="info-value"><?php echo $user_data['phone']; ?></p>
                            </div>
                            <div class="col-6">
                                <p class="info-label">Income</p>
                                <p class="info-value">UGX <?php echo number_format($user_data['monthly_income']); ?></p>
                            </div>
                            <div class="col-6">
                                <p class="info-label">ID Number</p>
                                <p class="info-value"><?php echo $user_data['id_number']; ?></p>
                            </div>
                            <div class="col-12">
                                <p class="info-label">Address</p>
                                <p class="info-value"><?php echo $user_data['address'] ?? 'N/A'; ?></p>
                            </div>
                        </div>
                        <hr>
                        <h6 class="fw-bold text-muted mb-3 small"><i class="fas fa-users me-2"></i>NEXT OF KIN</h6>
                        <div class="row g-2">
                            <div class="col-6">
                                <p class="info-label">Name</p>
                                <p class="info-value small"><?php echo $user_data['kin_name']; ?></p>
                            </div>
                            <div class="col-6">
                                <p class="info-label">Phone</p>
                                <p class="info-value small"><?php echo $user_data['kin_phone']; ?></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('active');
    document.getElementById('sidebar-overlay').classList.toggle('active');
}
function recalc() {
    let a = document.getElementById('c_amt').value;
    let m = document.getElementById('c_mos').value;
    if(a > 0) {
        let total = parseFloat(a) + (a * 0.10);
        let monthly = total / m;
        document.getElementById('c_res').innerText = 'UGX ' + Math.round(monthly).toLocaleString();
    } else {
        document.getElementById('c_res').innerText = 'UGX 0';
    }
}
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>