<?php
session_start();

// 1. Security Check (Admin Only)
if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_admin']) || !$_SESSION['is_admin']) {
    header("Location: login.php");
    exit();
}

require_once 'db_config.php';

$success_message = '';
$error_message = '';

// 2. Fetch Existing Data
if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $stmt = $conn->prepare("SELECT * FROM users WHERE id = ? AND is_officer = 1");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $officer = $result->fetch_assoc();

    if (!$officer) {
        header("Location: manage_officers.php?msg=Officer not found");
        exit();
    }
} else {
    header("Location: manage_officers.php");
    exit();
}

// 3. Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $account_number = trim($_POST['account_number']);
    $phone = trim($_POST['phone']);
    $email = trim($_POST['email']);
    $new_password = $_POST['new_password'];

    // Basic Validation
    if (empty($first_name) || empty($last_name) || empty($account_number) || empty($phone)) {
        $error_message = "All required fields must be filled.";
    } else {
        // Update basic info
        $update_sql = "UPDATE users SET first_name=?, last_name=?, account_number=?, phone=?, email=? WHERE id=?";
        $update_stmt = $conn->prepare($update_sql);
        $update_stmt->bind_param("sssssi", $first_name, $last_name, $account_number, $phone, $email, $id);
        
        if ($update_stmt->execute()) {
            $success_message = "Officer profile updated successfully!";
            
            // Handle Password Update if provided
            if (!empty($new_password)) {
                if (strlen($new_password) < 8 || !preg_match('/[A-Z]/', $new_password) || !preg_match('/[0-9]/', $new_password)) {
                    $error_message = "Profile updated, but password failed requirements (8+ chars, Uppercase, Number).";
                } else {
                    $hashed_pw = password_hash($new_password, PASSWORD_DEFAULT);
                    $pw_stmt = $conn->prepare("UPDATE users SET password=? WHERE id=?");
                    $pw_stmt->bind_param("si", $hashed_pw, $id);
                    $pw_stmt->execute();
                    $success_message .= " Password also updated.";
                }
            }
        } else {
            $error_message = "Update failed: " . $conn->error;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Officer - Twezimbe</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --primary: #2c3e50; --secondary: #3498db; }
        body { background-color: #f8f9fa; font-family: 'Segoe UI', sans-serif; }
        .card { border: none; border-radius: 15px; box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
        .card-header { background: linear-gradient(135deg, var(--secondary) 0%, var(--primary) 100%); color: white; border-radius: 15px 15px 0 0 !important; padding: 20px; }
        .form-control { border-radius: 8px; padding: 10px 15px; border: 2px solid #e9ecef; }
        .password-note { font-size: 0.85rem; color: #7f8c8d; background: #eef2f3; padding: 10px; border-radius: 8px; }
    </style>
</head>
<body>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-7">
            <div class="mb-3">
                <a href="manage_officers.php" class="text-decoration-none text-muted fw-bold">
                    <i class="fas fa-arrow-left me-1"></i> Back to List
                </a>
            </div>

            <div class="card">
                <div class="card-header text-center">
                    <h3 class="mb-0"><i class="fas fa-user-edit me-2"></i>Edit Officer Account</h3>
                </div>
                <div class="card-body p-4">
                    
                    <?php if ($success_message): ?>
                        <div class="alert alert-success"><i class="fas fa-check-circle me-2"></i><?php echo $success_message; ?></div>
                    <?php endif; ?>
                    
                    <?php if ($error_message): ?>
                        <div class="alert alert-danger"><i class="fas fa-exclamation-circle me-2"></i><?php echo $error_message; ?></div>
                    <?php endif; ?>

                    <form method="POST">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold small">First Name</label>
                                <input type="text" class="form-control" name="first_name" value="<?php echo htmlspecialchars($officer['first_name']); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold small">Last Name</label>
                                <input type="text" class="form-control" name="last_name" value="<?php echo htmlspecialchars($officer['last_name']); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold small">Account Number</label>
                                <input type="text" class="form-control" name="account_number" value="<?php echo htmlspecialchars($officer['account_number']); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold small">Phone (Contact)</label>
                                <input type="tel" class="form-control" name="phone" value="<?php echo htmlspecialchars($officer['phone']); ?>" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-bold small">Email Address</label>
                                <input type="email" class="form-control" name="email" value="<?php echo htmlspecialchars($officer['email']); ?>">
                            </div>

                            <div class="col-12 mt-4">
                                <div class="password-note">
                                    <i class="fas fa-key me-1"></i> <strong>Reset Password:</strong> Leave the field below blank if you do not want to change the officer's current password.
                                </div>
                                <label class="form-label fw-bold small mt-2">New Password (Optional)</label>
                                <input type="password" class="form-control" name="new_password" placeholder="Enter only if changing">
                            </div>

                            <div class="col-12 mt-4 d-grid">
                                <button type="submit" class="btn btn-primary btn-lg shadow-sm">
                                    <i class="fas fa-save me-2"></i>Update Officer Profile
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

</body>
</html>