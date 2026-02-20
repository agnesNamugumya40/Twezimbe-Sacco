<?php
// save_customer.php - Integrated Registration and Transaction Logic
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'db_config.php';

$success = false;
$error_message = '';
$account_number = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Handle Profile Picture
    $profile_pic_path = 'uploads/default-avatar.png';
    if (isset($_FILES['profilePic']) && $_FILES['profilePic']['error'] === 0) {
        $upload_dir = 'uploads/';
        if (!file_exists($upload_dir)) { mkdir($upload_dir, 0777, true); }

        $file_ext = strtolower(pathinfo($_FILES['profilePic']['name'], PATHINFO_EXTENSION));
        $new_file_name = "user_" . time() . "_" . uniqid() . "." . $file_ext;
        $target_path = $upload_dir . $new_file_name;

        if (in_array($file_ext, ['jpg', 'jpeg', 'png', 'webp'])) {
            if (move_uploaded_file($_FILES['profilePic']['tmp_name'], $target_path)) {
                $profile_pic_path = $target_path;
            }
        }
    }

    // 2. Capture and Sanitize Data
    $first_name = sanitize_input($_POST['firstName']);
    $last_name = sanitize_input($_POST['lastName']);
    $email = sanitize_input($_POST['email']);
    $phone = sanitize_input($_POST['phone']);
    $dob = sanitize_input($_POST['dateOfBirth']);
    $gender = sanitize_input($_POST['gender']);
    $address = sanitize_input($_POST['address']);
    $city = sanitize_input($_POST['city']);
    $district = sanitize_input($_POST['district']);
    $village = sanitize_input($_POST['village']);
    $id_type = sanitize_input($_POST['idType']);
    $id_number = sanitize_input($_POST['idNumber']);
    $occupation = sanitize_input($_POST['occupation']);
    $income = floatval($_POST['monthlyIncome']);
    $initial_deposit = floatval($_POST['initialDeposit']);
    $account_type = sanitize_input($_POST['accountType']);
    $kin_name = sanitize_input($_POST['kinName']);
    $kin_rel = sanitize_input($_POST['kinRelationship']);
    $kin_phone = sanitize_input($_POST['kinPhone']);
    $kin_addr = sanitize_input($_POST['kinAddress']);
    
    // Default Password for the 'password' column in your table
    $default_password = password_hash("Twezimbe@2026", PASSWORD_DEFAULT);

    // 3. Duplicate and Validation Checks
    if (empty($first_name) || empty($last_name) || empty($phone) || empty($id_number)) {
        $error_message = "Please fill in all required fields.";
    } elseif (id_number_exists($id_number, $conn)) {
        $error_message = "This NIN ($id_number) is already registered.";
    } else {
        // 4. Proceed to Database
        $account_number = generate_account_number($conn);
        
        // SQL matches your users table screenshot exactly
        $sql = "INSERT INTO users (
            profile_pic, account_number, first_name, last_name, email, phone, 
            date_of_birth, gender, address, city, district, village, 
            id_type, id_number, occupation, monthly_income, account_balance, 
            account_type, kin_name, kin_relationship, kin_phone, kin_address, 
            password, registration_date
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
        
        $stmt = $conn->prepare($sql);
        // "sssssssssssssssddssssss" = 23 placeholders
        $stmt->bind_param("sssssssssssssssddssssss", 
            $profile_pic_path, $account_number, $first_name, $last_name, $email, $phone,
            $dob, $gender, $address, $city, $district, $village,
            $id_type, $id_number, $occupation, $income, $initial_deposit,
            $account_type, $kin_name, $kin_rel, $kin_phone, $kin_addr, $default_password
        );
        
        if ($stmt->execute()) {
            $new_user_id = $conn->insert_id;
            if ($initial_deposit > 0) {
                record_initial_deposit($new_user_id, $account_number, $initial_deposit, $conn);
            }
            $success = true;
        } else {
            $error_message = "Database Error: " . $stmt->error;
        }
        $stmt->close();
    }
}

// --- HELPER FUNCTIONS ---

function sanitize_input($data) {
    return htmlspecialchars(stripslashes(trim($data)));
}

function id_number_exists($id_number, $conn) {
    $stmt = $conn->prepare("SELECT id FROM users WHERE id_number = ?");
    $stmt->bind_param("s", $id_number);
    $stmt->execute();
    return $stmt->get_result()->num_rows > 0;
}

function generate_account_number($conn) {
    $res = $conn->query("SELECT MAX(id) as max_id FROM users");
    $row = $res->fetch_assoc();
    $next_id = ($row['max_id']) ? $row['max_id'] + 1 : 1;
    return "CUS" . str_pad($next_id + 10000, 5, '0', STR_PAD_LEFT);
}

function record_initial_deposit($user_id, $account_number, $amount, $conn) {
    $transaction_type = 'deposit';
    $balance_before = 0.00;
    $balance_after = $amount;
    $description = 'Initial account opening deposit';
    $status = 'completed';
    $ref_number = 'REF-' . strtoupper(bin2hex(random_bytes(4)));

    // Matches your transactions table screenshot exactly
    $insert_sql = "INSERT INTO transactions (
        user_id, account_number, transaction_type, amount, 
        balance_before, balance_after, description, 
        reference_number, status, transaction_date, created_at
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())";
    
    $stmt = $conn->prepare($insert_sql);
    // "issdddsss" = 9 placeholders
    $stmt->bind_param("issdddsss", 
        $user_id, $account_number, $transaction_type, $amount, 
        $balance_before, $balance_after, $description, $ref_number, $status
    );
    $stmt->execute();
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Registration Status</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body class="bg-light d-flex align-items-center justify-content-center" style="height: 100vh;">
    <div class="card shadow p-4 text-center" style="max-width: 400px; width: 100%;">
        <?php if ($success): ?>
            <div class="text-success mb-3">
                <svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" fill="currentColor" class="bi bi-check-circle-fill" viewBox="0 0 16 16">
                    <path d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0zm-3.97-3.03a.75.75 0 0 0-1.08.022L7.477 9.417 5.384 7.323a.75.75 0 0 0-1.06 1.06L6.97 11.03a.75.75 0 0 0 1.079-.02l3.992-4.99a.75.75 0 0 0-.01-1.05z"/>
                </svg>
            </div>
            <h3>Registration Successful!</h3>
            <p>Account Number: <strong><?php echo $account_number; ?></strong></p>
            <a href="add_customer.php" class="btn btn-success w-100">Add Another Customer</a>
        <?php else: ?>
            <div class="text-danger mb-3">
                <svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" fill="currentColor" class="bi bi-exclamation-triangle-fill" viewBox="0 0 16 16">
                    <path d="M8.982 1.566a1.13 1.13 0 0 0-1.96 0L.165 13.233c-.457.778.091 1.767.98 1.767h13.713c.889 0 1.438-.99.98-1.767L8.982 1.566zM8 5c.535 0 .954.462.9.995l-.35 3.507a.552.552 0 0 1-1.1 0L7.1 5.995A.905.905 0 0 1 8 5zm.002 6a1 1 0 1 1 0 2 1 1 0 0 1 0-2z"/>
                </svg>
            </div>
            <h3>Registration Failed</h3>
            <p class="text-muted"><?php echo $error_message ?: "Unknown error occurred."; ?></p>
            <a href="javascript:history.back()" class="btn btn-outline-secondary w-100">Go Back and Fix</a>
        <?php endif; ?>
    </div>
</body>
</html>