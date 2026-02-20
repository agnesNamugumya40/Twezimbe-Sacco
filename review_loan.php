<?php
session_start();

require_once 'db_config.php';

// 2. Security Check
if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_officer']) || !$_SESSION['is_officer']) {
    header("Location: login.php");
    exit();
}

$loan_id = isset($_GET['id']) ? intval($_GET['id']) : null;
if (!$loan_id) {
    header("Location: officer.php");
    exit();
}

$message = "";

// 3. Logic: Handle Approval or Rejection
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    $officer_id = $_SESSION['user_id']; // This ensures Admin sees who worked on the loan

    if ($action === 'approve') {
        $conn->begin_transaction();
        try {
            // Fetch loan and user account info
            $stmt = $conn->prepare("SELECT l.user_id, l.loan_amount, u.account_number 
                                   FROM loans l 
                                   JOIN users u ON l.user_id = u.id 
                                   WHERE l.id = ?");
            $stmt->bind_param("i", $loan_id);
            $stmt->execute();
            $data = $stmt->get_result()->fetch_assoc();
            
            $uid = $data['user_id'];
            $acc_no = $data['account_number'];
            $amount = $data['loan_amount'];

            // Get current balance
            $bal_res = $conn->query("SELECT balance_after FROM transactions WHERE user_id = $uid ORDER BY id DESC LIMIT 1");
            $current_bal = ($bal_res && $bal_res->num_rows > 0) ? $bal_res->fetch_assoc()['balance_after'] : 0;
            $new_bal = $current_bal + $amount;

            // UPDATED: Record officer_id and approval_date for the Admin Pipeline
            $update_stmt = $conn->prepare("UPDATE loans SET status = 'approved', approved_by = ?, approval_date = NOW() WHERE id = ?");
            $update_stmt->bind_param("ii", $officer_id, $loan_id);
            $update_stmt->execute();

            // Insert transaction
            $ref_number = "DISB-" . time();
            $insert_trans = $conn->prepare("INSERT INTO transactions 
                (user_id, account_number, transaction_type, amount, balance_before, balance_after, description, reference_number, status, initiated_by, related_loan_id) 
                VALUES (?, ?, 'loan_disbursement', ?, ?, ?, 'Approved Loan Disbursement', ?, 'completed', ?, ?)");
            
            $insert_trans->bind_param("isdddssii", $uid, $acc_no, $amount, $current_bal, $new_bal, $ref_number, $officer_id, $loan_id);
            $insert_trans->execute();

            $conn->commit();
            $message = "<div class='alert alert-success'>Loan Approved and UGX " . number_format($amount) . " Disbursed.</div>";
        } catch (Exception $e) {
            $conn->rollback();
            $message = "<div class='alert alert-danger'>Error: " . $e->getMessage() . "</div>";
        }
    } elseif ($action === 'reject') {
        // UPDATED: Use officer_notes and record the officer's ID
        $reason = isset($_POST['rejection_reason']) ? $conn->real_escape_string($_POST['rejection_reason']) : 'Rejected';
        
        $reject_stmt = $conn->prepare("UPDATE loans SET status = 'rejected', officer_notes = ?, approved_by = ? WHERE id = ?");
        $reject_stmt->bind_param("sii", $reason, $officer_id, $loan_id);
        
        if ($reject_stmt->execute()) {
            $message = "<div class='alert alert-warning'>Loan Rejected and reason recorded.</div>";
        }
    }
}

// 4. Fetch Details
$query = "SELECT l.*, u.first_name, u.last_name, u.account_number, u.profile_pic,
          (SELECT balance_after FROM transactions WHERE user_id = u.id ORDER BY id DESC LIMIT 1) as current_balance
          FROM loans l 
          JOIN users u ON l.user_id = u.id 
          WHERE l.id = ?";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $loan_id);
$stmt->execute();
$loan = $stmt->get_result()->fetch_assoc();

// Image logic
$profile_img = !empty($loan['profile_pic']) && file_exists("uploads/".$loan['profile_pic']) 
               ? "uploads/".$loan['profile_pic'] 
               : "https://ui-avatars.com/api/?name=".urlencode($loan['first_name']."+".$loan['last_name'])."&background=random&size=200";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Review Loan | Twezimbe</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background-color: #f4f7f6; font-family: 'Segoe UI', sans-serif; }
        .sidebar { width: 250px; background: #1e293b; min-height: 100vh; position: fixed; color: white; padding: 20px 0; }
        .nav-link { color: #94a3b8; padding: 12px 25px; display: block; text-decoration: none; }
        .main-wrapper { margin-left: 250px; padding: 40px; }
        .card-custom { background: white; border-radius: 15px; border: none; box-shadow: 0 5px 15px rgba(0,0,0,0.05); }
        .profile-img { width: 130px; height: 130px; border-radius: 50%; object-fit: cover; border: 4px solid #fff; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .balance-badge { background: #e0f2fe; color: #0369a1; padding: 15px; border-radius: 10px; border-left: 5px solid #0ea5e9; }
    </style>
</head>
<body>

<div class="sidebar">
    <div class="px-4 mb-4"><h3>Twezimbe</h3></div>
    <nav class="nav flex-column">
        <a class="nav-link" href="officer.php"><i class="fas fa-chevron-left me-2"></i> Dashboard</a>
    </nav>
</div>

<div class="main-wrapper">
    <div class="container-fluid">
        <?php echo $message; ?>

        <div class="row g-4">
            <div class="col-lg-4">
                <div class="card-custom p-4 text-center">
                    <img src="<?php echo $profile_img; ?>" class="profile-img mb-3">
                    <h3 class="fw-bold mb-0"><?php echo htmlspecialchars($loan['first_name'] . ' ' . $loan['last_name']); ?></h3>
                    <p class="text-muted mb-2">Account: <b><?php echo $loan['account_number']; ?></b></p>
                    <span class="badge bg-warning text-dark px-3 py-2 mb-4"><?php echo strtoupper($loan['status']); ?></span>

                    <div class="balance-badge text-start mb-4">
                        <small class="fw-bold text-uppercase" style="font-size: 0.7rem;">Current Wallet Balance</small>
                        <h4 class="fw-bold mb-0">UGX <?php echo number_format($loan['current_balance'] ?? 0); ?></h4>
                    </div>

                    <?php if($loan['status'] == 'pending'): ?>
                    <form method="POST">
                        <button type="submit" name="action" value="approve" class="btn btn-primary w-100 py-3 fw-bold mb-3 shadow-sm">Approve Loan</button>
                        <button type="button" class="btn btn-outline-danger w-100 py-2" data-bs-toggle="modal" data-bs-target="#rejectModal">Reject Request</button>
                    </form>
                    <?php endif; ?>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="card-custom p-4 h-100">
                    <h5 class="fw-bold mb-4 text-primary"><i class="fas fa-info-circle me-2"></i> Loan Application Details</h5>
                    <div class="row">
                        <div class="col-md-6 mb-4">
                            <label class="text-muted small fw-bold d-block">REQUESTED AMOUNT</label>
                            <span class="h3 fw-bold">UGX <?php echo number_format($loan['loan_amount']); ?></span>
                        </div>
                        <div class="col-md-6 mb-4">
                            <label class="text-muted small fw-bold d-block">SUBMISSION DATE</label>
                            <span class="fw-bold"><?php echo date('F d, Y', strtotime($loan['application_date'])); ?></span>
                        </div>
                        <div class="col-12">
                            <label class="text-muted small fw-bold d-block">PURPOSE OF LOAN</label>
                            <div class="p-4 bg-light rounded mt-2 border-start border-4 border-primary">
                                <h5 class="mb-0">"<?php echo htmlspecialchars($loan['purpose']); ?>"</h5>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="rejectModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0">
            <form method="POST">
                <div class="modal-body p-4">
                    <h5 class="fw-bold">Specify Rejection Reason</h5>
                    <textarea name="rejection_reason" class="form-control mt-3" rows="4" placeholder="e.g. Incomplete documentation..." required></textarea>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="action" value="reject" class="btn btn-danger px-4">Confirm Rejection</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>