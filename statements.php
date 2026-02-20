<?php
session_start();

// 1. Redirect to login if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

require_once 'db_config.php';

// 3. Ensure Schema Exists (Auto-fix for 'status' column)
$check_table_sql = "SHOW COLUMNS FROM loans LIKE 'status'";
$result = $conn->query($check_table_sql);
if ($result->num_rows == 0) {
    $alter_sql = "ALTER TABLE loans ADD COLUMN status ENUM('pending', 'approved', 'rejected', 'active', 'completed') DEFAULT 'pending'";
    $conn->query($alter_sql);
}

// 4. Check Loan Status for the logged-in user
$has_any_loan = false;
$has_active_loan = false;
$loan_status = '';
$existing_loan = null;

$sql = "SELECT * FROM loans WHERE user_id = ? ORDER BY application_date DESC LIMIT 1";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $existing_loan = $result->fetch_assoc();
    $has_any_loan = true;
    $loan_status = $existing_loan['status'];
    // Block new apps if loan is approved or active
    $has_active_loan = in_array($loan_status, ['approved', 'active']);
}
$stmt->close();

// 5. Handle Form Submission
$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_loan_app'])) {
    if ($has_active_loan) {
        $error_message = "You cannot apply for a new loan while you have an active or approved loan.";
    } else {
        $loan_amount = floatval($_POST['loan_amount']);
        $loan_type = $_POST['loan_type'];
        $purpose = trim($_POST['purpose']);
        $term_years = intval($_POST['term_years']);
        
        // Server-side Validation
        if ($loan_amount < 10000 || $loan_amount > 10000000) {
            $error_message = "Loan amount must be between UGX 10,000 and 10,000,000.";
        } elseif (empty($purpose)) {
            $error_message = "Please describe the purpose of the loan.";
        } else {
            $ins_sql = "INSERT INTO loans (user_id, account_number, loan_amount, loan_type, purpose, term_years, status, application_date) 
                        VALUES (?, ?, ?, ?, ?, ?, 'pending', NOW())";
            $ins_stmt = $conn->prepare($ins_sql);
            // Note: Ensure $_SESSION['account_number'] is set during your login process
            $acc_num = $_SESSION['account_number'] ?? 'N/A'; 
            $ins_stmt->bind_param("isdssi", $_SESSION['user_id'], $acc_num, $loan_amount, $loan_type, $purpose, $term_years);
            
            if ($ins_stmt->execute()) {
                $success_message = "Loan application submitted successfully! It is now pending review.";
                $has_any_loan = true;
                $loan_status = 'pending';
            } else {
                $error_message = "Database error: Failed to submit application.";
            }
            $ins_stmt->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Client Dashboard - Twezimbe Microfinance</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --primary: #2c3e50; --secondary: #3498db; --success: #27ae60; }
        body { background-color: #f8f9fa; font-family: 'Segoe UI', sans-serif; }
        .sidebar { min-height: 100vh; background: #212529; color: white; }
        .sidebar .nav-link { color: rgba(255,255,255,0.7); margin-bottom: 10px; border-radius: 5px; }
        .sidebar .nav-link:hover, .sidebar .nav-link.active { background: var(--secondary); color: white; }
        .stat-card { border: none; border-radius: 12px; transition: transform 0.2s; }
        .status-badge { padding: 5px 12px; border-radius: 20px; font-size: 0.85rem; font-weight: 600; }
        .status-pending { background: #fff3cd; color: #856404; }
        .status-active { background: #d4edda; color: #155724; }
        .amount-preview { background: #e9ecef; border-radius: 8px; padding: 15px; }
    </style>
</head>
<body>

<div class="container-fluid">
    <div class="row">
        <div class="col-md-2 d-none d-md-block sidebar py-4">
            <h5 class="text-center mb-4 text-info">Twezimbe MF</h5>
            <ul class="nav flex-column px-2">
                <li class="nav-item">
                    <a class="nav-link active" href="#" onclick="showSection('dashboard')">
                        <i class="fas fa-home me-2"></i> Dashboard
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="#" onclick="showSection('loan-app')">
                        <i class="fas fa-file-invoice-dollar me-2"></i> Apply for Loan
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="#" onclick="showSection('transactions')">
                        <i class="fas fa-history me-2"></i> History
                    </a>
                </li>
                <li class="nav-item mt-4">
                    <a class="nav-link text-danger" href="logout.php">
                        <i class="fas fa-sign-out-alt me-2"></i> Logout
                    </a>
                </li>
            </ul>
        </div>

        <main class="col-md-10 p-4">
            
            <div id="dashboard-section" class="content-section">
                <h2 class="fw-bold mb-4">Welcome, <?php echo htmlspecialchars($_SESSION['first_name'] ?? 'Client'); ?></h2>
                <div class="row g-3">
                    <div class="col-md-4">
                        <div class="card stat-card shadow-sm p-4">
                            <h6 class="text-muted">Account Number</h6>
                            <h4><?php echo htmlspecialchars($_SESSION['account_number'] ?? 'N/A'); ?></h4>
                        </div>
                    </div>
                </div>
            </div>

            <div id="loan-app-section" class="content-section" style="display:none;">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h1><i class="fas fa-file-alt me-2 text-primary"></i>Loan Application</h1>
                </div>

                <?php if ($success_message): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        <i class="fas fa-check-circle me-2"></i><?php echo $success_message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <?php if ($error_message): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle me-2"></i><?php echo $error_message; ?>
                    </div>
                <?php endif; ?>

                <?php if ($has_active_loan): ?>
                    <div class="card p-5 text-center shadow-sm">
                        <i class="fas fa-lock fa-4x text-warning mb-3"></i>
                        <h3>Active Loan Restriction</h3>
                        <p class="text-muted">You currently have a loan with status: <span class="status-badge status-active"><?php echo ucfirst($loan_status); ?></span></p>
                        <p>You must complete your current repayment before applying for another.</p>
                        <button class="btn btn-outline-primary mt-3" onclick="showSection('dashboard')">Return to Dashboard</button>
                    </div>

                <?php elseif ($has_any_loan && $loan_status === 'pending'): ?>
                    <div class="card p-5 text-center shadow-sm">
                        <i class="fas fa-clock fa-4x text-info mb-3"></i>
                        <h3>Application Under Review</h3>
                        <p>Your application for <strong>UGX <?php echo number_format($existing_loan['loan_amount']); ?></strong> is being processed.</p>
                        <div class="status-badge status-pending d-inline-block">Pending Review</div>
                    </div>

                <?php else: ?>
                    <div class="row">
                        <div class="col-lg-8">
                            <div class="card p-4 shadow-sm">
                                <form method="POST">
                                    <div class="mb-4">
                                        <label class="form-label fw-bold">Loan Amount (UGX)</label>
                                        <input type="number" class="form-control" id="loan_amount" name="loan_amount" min="10000" max="10000000" placeholder="Min: 10,000" required oninput="updateLoanPreview()">
                                    </div>
                                    <div class="mb-4">
                                        <label class="form-label fw-bold">Loan Type</label>
                                        <select class="form-select" id="loan_type" name="loan_type" required onchange="updateLoanPreview()">
                                            <option value="">Select Type</option>
                                            <option value="personal">Personal Loan</option>
                                            <option value="business">Business Loan</option>
                                            <option value="education">Education Loan</option>
                                            <option value="emergency">Emergency Loan</option>
                                        </select>
                                    </div>
                                    <div class="mb-4">
                                        <label class="form-label fw-bold">Term (Years)</label>
                                        <select class="form-select" id="term_years" name="term_years" required onchange="updateLoanPreview()">
                                            <option value="1">1 Year</option>
                                            <option value="2">2 Years</option>
                                            <option value="3">3 Years</option>
                                        </select>
                                    </div>
                                    <div class="mb-4">
                                        <label class="form-label fw-bold">Purpose of Loan</label>
                                        <textarea class="form-control" name="purpose" rows="3" placeholder="Explain your need..." required></textarea>
                                    </div>
                                    <button type="submit" name="submit_loan_app" class="btn btn-primary btn-lg w-100">Submit Application</button>
                                </form>
                            </div>
                        </div>
                        <div class="col-lg-4">
                            <div class="card p-4 bg-white shadow-sm border-0">
                                <h5 class="fw-bold mb-3">Application Summary</h5>
                                <div class="amount-preview">
                                    <p class="mb-1 text-muted">Amount:</p>
                                    <h4 id="previewAmount">UGX 0</h4>
                                    <p class="mb-1 text-muted mt-3">Category:</p>
                                    <h6 id="previewType">-</h6>
                                    <p class="mb-1 text-muted mt-3">Repayment Term:</p>
                                    <h6 id="previewTerm">-</h6>
                                </div>
                                <div class="mt-4 small text-muted">
                                    <i class="fas fa-info-circle me-1"></i> Review takes 2-3 business days.
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <div id="transactions-section" class="content-section" style="display:none;">
                <h2 class="fw-bold mb-4">Transaction History</h2>
                <div class="card p-4 shadow-sm text-center text-muted">No recent transactions found.</div>
            </div>

        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Navigation Logic
    function showSection(sectionId) {
        // Hide all
        document.querySelectorAll('.content-section').forEach(section => {
            section.style.display = 'none';
        });
        // Show target
        document.getElementById(sectionId + '-section').style.display = 'block';
        
        // Update Sidebar UI
        document.querySelectorAll('.sidebar .nav-link').forEach(link => {
            link.classList.remove('active');
        });
        event.currentTarget.classList.add('active');
    }

    // Loan Preview Logic
    function updateLoanPreview() {
        const amount = document.getElementById('loan_amount').value;
        const type = document.getElementById('loan_type').value;
        const term = document.getElementById('term_years').value;

        document.getElementById('previewAmount').textContent = amount ? 'UGX ' + parseInt(amount).toLocaleString() : 'UGX 0';
        document.getElementById('previewType').textContent = type ? type.charAt(0).toUpperCase() + type.slice(1) : '-';
        document.getElementById('previewTerm').textContent = term ? term + ' Year(s)' : '-';
    }
</script>
</body>
</html>