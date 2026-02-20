<?php
session_start();

require_once 'db_config.php';

// 2. Security Check (Admin Only)
if (!isset($_SESSION['is_admin']) || !$_SESSION['is_admin']) {
    header("Location: login.php");
    exit();
}

$message = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $raw_pass = $_POST['password'] ?? '';
    
    // Strict Password Validation
    $has_length = strlen($raw_pass) >= 16;
    $has_letter = preg_match('/[A-Za-z]/', $raw_pass);
    $has_num    = preg_match('/\d/', $raw_pass);
    $has_symbol = preg_match('/[^A-Za-z0-9]/', $raw_pass); 

    if (!$has_length || !$has_letter || !$has_num || !$has_symbol) {
        $message = "<div class='alert alert-danger'>Password fails security requirements (16+ chars, letter, number, symbol).</div>";
    } else {
        // Collect Form Data
        $fname    = $_POST['first_name'] ?? '';
        $lname    = $_POST['last_name'] ?? '';
        $email    = $_POST['email'] ?? '';
        $phone    = $_POST['phone'] ?? '';
        $district = $_POST['district'] ?? '';
        $city     = $_POST['city'] ?? '';
        $id_num   = $_POST['id_number'] ?? '';

        // Security
        $hashed_password = password_hash($raw_pass, PASSWORD_DEFAULT);
        $officer_acc = "OFF-" . rand(1000, 9999);

        // Profile Pic
        $profile_pic = "default-avatar.png";
        if (!empty($_FILES['profile_pic']['name'])) {
            $profile_pic = time() . "_" . $_FILES['profile_pic']['name'];
            move_uploaded_file($_FILES['profile_pic']['tmp_name'], "uploads/" . $profile_pic);
        }

        /* DATABASE SYNC: 
           Filling mandatory 'NOT NULL' fields from your SQL with placeholders for staff 
        */
        $dob      = '1990-01-01'; // Required date_of_birth
        $gender   = 'male';       // Required enum
        $address  = 'Staff Office'; // Required text
        $id_type  = 'national_id'; // Required enum
        $occ      = 'Authorized Officer'; // Required occupation
        $acc_type = 'savings';    // Required enum
        $kin_name = 'Twezimbe HR'; // Required kin_name
        $kin_rel  = 'Employer';   // Required kin_relationship
        $kin_ph   = '0000000000'; // Required kin_phone

        // SQL Statement (Matching your exact user table columns)
        $sql = "INSERT INTO users (
            account_number, first_name, last_name, email, phone, 
            date_of_birth, gender, address, city, district, 
            id_type, id_number, occupation, account_type, 
            kin_name, kin_relationship, kin_phone, password, 
            is_officer, profile_pic
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?)";
        
        $stmt = $conn->prepare($sql);
        
        // Count check: 19 's' strings for the 19 variables (is_officer is hardcoded as 1)
        $stmt->bind_param("sssssssssssssssssss", 
            $officer_acc, $fname, $lname, $email, $phone, 
            $dob, $gender, $address, $city, $district, 
            $id_type, $id_num, $occ, $acc_type, 
            $kin_name, $kin_rel, $kin_ph, $hashed_password, $profile_pic
        );

        if ($stmt->execute()) {
            $message = "<div class='alert alert-success shadow-sm'>
                Officer <b>$fname</b> onboarded successfully! Account: <b>$officer_acc</b>
            </div>";
        } else {
            $message = "<div class='alert alert-danger'>Database Error: " . $conn->error . "</div>";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Onboard Officer | Twezimbe</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body { background-color: #f4f7f6; font-family: 'Inter', sans-serif; padding-top: 50px; }
        .form-container { background: white; border-radius: 20px; box-shadow: 0 10px 40px rgba(0,0,0,0.05); overflow: hidden; }
        .preview-card { background: #1e293b; color: white; height: 100%; display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 40px; }
        .preview-img { width: 120px; height: 120px; border-radius: 50%; object-fit: cover; border: 4px solid rgba(255,255,255,0.1); margin-bottom: 20px; }
        .form-label { font-size: 0.8rem; font-weight: 700; color: #94a3b8; text-transform: uppercase; }
        .btn-primary { background: #0061ff; border: none; padding: 12px; border-radius: 12px; font-weight: 600; }
    </style>
</head>
<body>

<div class="container mb-5" style="max-width: 1000px;">
    <div class="d-flex justify-content-between mb-4">
        <a href="admin.php" class="text-decoration-none text-secondary fw-bold"><i class="fas fa-arrow-left me-2"></i> Dashboard</a>
        <h4 class="fw-bold m-0">Twezimbe<span class="text-primary">.</span></h4>
    </div>

    <?php echo $message; ?>

    <div class="row form-container g-0">
        <div class="col-lg-7 p-4 p-md-5">
            <h2 class="fw-bold mb-4">Staff Registration</h2>
            <form method="POST" enctype="multipart/form-data">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">First Name</label>
                        <input type="text" name="first_name" id="fn" class="form-control" required onkeyup="updatePreview()">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Last Name</label>
                        <input type="text" name="last_name" id="ln" class="form-control" required onkeyup="updatePreview()">
                    </div>
                    <div class="col-12">
                        <label class="form-label">Email Address</label>
                        <input type="email" name="email" id="em" class="form-control" required onkeyup="updatePreview()">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Phone Number</label>
                        <input type="text" name="phone" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">District</label>
                        <input type="text" name="district" class="form-control">
                    </div>
                    <div class="col-12">
                        <label class="form-label">Secure Access Password (16+ Chars)</label>
                        <div class="input-group">
                            <input type="text" name="password" id="pw" class="form-control bg-light" required>
                            <button class="btn btn-dark" type="button" onclick="generateStrongPassword()"><i class="fas fa-magic"></i></button>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">City/Town</label>
                        <input type="text" name="city" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">ID Number</label>
                        <input type="text" name="id_number" class="form-control">
                    </div>
                    <div class="col-12">
                        <label class="form-label">Staff Photo</label>
                        <input type="file" name="profile_pic" class="form-control" accept="image/*" onchange="previewImage(this)">
                    </div>
                    <button type="submit" class="btn btn-primary w-100 mt-4 shadow">Create Authorized Account</button>
                </div>
            </form>
        </div>

        <div class="col-lg-5 d-none d-lg-block">
            <div class="preview-card text-center">
                <img src="uploads/default-avatar.png" id="pre-img" class="preview-img">
                <h3 class="fw-bold mb-1" id="pre-name">New Officer</h3>
                <p class="text-primary fw-bold small mb-4">AUTHORIZED STAFF</p>
                <div class="bg-white/5 p-3 rounded-4 border border-white/10 w-75">
                    <span class="small opacity-75" id="pre-email">Email not set</span>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    function updatePreview() {
        const fn = document.getElementById('fn').value;
        const ln = document.getElementById('ln').value;
        const em = document.getElementById('em').value;
        document.getElementById('pre-name').innerText = (fn || ln) ? fn + " " + ln : "New Officer";
        document.getElementById('pre-email').innerText = em || "Email not set";
    }
    function previewImage(input) {
        if (input.files && input.files[0]) {
            var reader = new FileReader();
            reader.onload = function(e) { document.getElementById('pre-img').src = e.target.result; }
            reader.readAsDataURL(input.files[0]);
        }
    }
    function generateStrongPassword() {
        const chars = "abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*()_+-=[]{}|;:,.<>?";
        let pass = "";
        for (let i = 0; i < 18; i++) { pass += chars.charAt(Math.floor(Math.random() * chars.length)); }
        document.getElementById('pw').value = pass;
    }
</script>
</body>
</html>