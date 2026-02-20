<?php
session_start();

// 1. Security Check
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

require_once 'db_config.php';

$user_id = $_SESSION['user_id'];
$success_message = '';
$error_message = '';

// 2. Prevent Multiple Pending Applications
$check = $conn->prepare("SELECT status FROM loans WHERE user_id = ? AND status = 'pending' LIMIT 1");
$check->bind_param("i", $user_id);
$check->execute();
$has_pending = $check->get_result()->fetch_assoc();
$check->close();

// 3. Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$has_pending) {
    $amount = floatval($_POST['loan_amount']);
    $type = $_POST['loan_type'];
    $term = intval($_POST['term_years']);
    $purpose = htmlspecialchars(trim($_POST['purpose']));
    $acc_num = $_SESSION['account_number'];

    if ($amount < 10000) {
        $error_message = "Minimum loan amount is UGX 10,000.";
    } else {
        $stmt = $conn->prepare("INSERT INTO loans (user_id, account_number, loan_amount, loan_type, term_years, purpose, status, application_date) VALUES (?, ?, ?, ?, ?, ?, 'pending', NOW())");
        $stmt->bind_param("isdsis", $user_id, $acc_num, $amount, $type, $term, $purpose);
        
        if ($stmt->execute()) {
            $success_message = "Application submitted! Redirecting to dashboard...";
            header("Refresh:2; url=client.php");
        } else {
            $error_message = "Error: Could not process application.";
        }
        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Apply for Loan - Twezimbe</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background-color: #f4f7f6; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .app-container { max-width: 550px; margin: 60px auto; }
        .card { border: none; border-radius: 16px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); }
        .btn-back { color: #2c3e50; text-decoration: none; font-weight: 600; transition: 0.3s; }
        .btn-back:hover { color: #3498db; }
        .form-label { font-weight: 600; color: #444; }
        .form-control, .form-select { border-radius: 8px; padding: 12px; border: 1px solid #ddd; }
        .btn-primary { background-color: #2c3e50; border: none; padding: 12px; border-radius: 8px; font-weight: 600; }
        .btn-primary:hover { background-color: #1a252f; }
    </style>
</head>
<body>

<div class="container app-container">
    <div class="mb-4">
        <a href="client.php" class="btn-back">
            <i class="fas fa-chevron-left me-2"></i> Back to Dashboard
        </a>
    </div>

    <div class="card p-4 p-md-5 bg-white">
        <div class="text-center mb-4">
            <h3 class="fw-bold">Loan Application</h3>
            <p class="text-muted">Enter your loan details below</p>
        </div>

        <?php if ($success_message): ?>
            <div class="alert alert-success border-0 small"><i class="fas fa-check-circle me-2"></i><?php echo $success_message; ?></div>
        <?php endif; ?>
        
        <?php if ($error_message): ?>
            <div class="alert alert-danger border-0 small"><i class="fas fa-times-circle me-2"></i><?php echo $error_message; ?></div>
        <?php endif; ?>

        <?php if ($has_pending): ?>
            <div class="text-center py-4">
                <i class="fas fa-clock text-warning fa-3x mb-3"></i>
                <h5>Application Pending</h5>
                <p class="text-muted">You already have a loan application being reviewed. Please wait for a response before applying again.</p>
                <a href="client.php" class="btn btn-outline-secondary mt-2">Go Home</a>
            </div>
        <?php else: ?>
            <form method="POST">
                <div class="mb-3">
                    <label class="form-label">Loan Amount (UGX)</label>
                    <input type="number" name="loan_amount" class="form-control" placeholder="Min: 10,000" required>
                </div>

                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Loan Type</label>
                        <select name="loan_type" class="form-select" required>
                            <option value="Personal">Personal</option>
                            <option value="Business">Business</option>
                            <option value="Education">Education</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Term (Years)</label>
                        <select name="term_years" class="form-select" required>
                            <option value="1">1 Year</option>
                            <option value="2">2 Years</option>
                            <option value="3">3 Years</option>
                        </select>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label">Purpose</label>
                    <textarea name="purpose" class="form-control" rows="3" placeholder="What will you use this loan for?" required></textarea>
                </div>

                <button type="submit" class="btn btn-primary w-100">SUBMIT APPLICATION</button>
            </form>
        <?php endif; ?>
    </div>
</div>

</body>
</html>