<?php
session_start();

// 1. Security Check
if (!isset($_SESSION['is_admin']) || !$_SESSION['is_admin']) {
    header("Location: login.php");
    exit();
}

require_once 'db_config.php';

$message = "";
$user_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// 3. Handle Update Submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_customer'])) {
    // Collect all fields from the form
    $firstName = $conn->real_escape_string($_POST['firstName']);
    $lastName = $conn->real_escape_string($_POST['lastName']);
    $email = $conn->real_escape_string($_POST['email']);
    $phone = $conn->real_escape_string($_POST['phone']);
    $dob = $_POST['dateOfBirth'];
    $gender = $_POST['gender'];
    $address = $conn->real_escape_string($_POST['address']);
    $city = $conn->real_escape_string($_POST['city']);
    $district = $conn->real_escape_string($_POST['district']);
    $village = $conn->real_escape_string($_POST['village']);
    $idType = $_POST['idType'];
    $idNumber = strtoupper($conn->real_escape_string($_POST['idNumber']));
    $occupation = $conn->real_escape_string($_POST['occupation']);
    $monthlyIncome = $_POST['monthlyIncome'];
    $kinName = $conn->real_escape_string($_POST['kinName']);
    $kinRelationship = $_POST['kinRelationship'];
    $kinPhone = $conn->real_escape_string($_POST['kinPhone']);
    $kinAddress = $conn->real_escape_string($_POST['kinAddress']);

    // Handle Profile Picture Update (Optional)
    $profilePicSQL = "";
    if (!empty($_FILES['profilePic']['name'])) {
        $targetDir = "uploads/profiles/";
        if (!file_exists($targetDir)) mkdir($targetDir, 0777, true);
        $fileName = time() . "_" . basename($_FILES["profilePic"]["name"]);
        $targetPath = $targetDir . $fileName;
        if (move_uploaded_file($_FILES["profilePic"]["tmp_name"], $targetPath)) {
            $profilePicSQL = ", profile_pic = '$targetPath'";
        }
    }

    $update_sql = "UPDATE users SET 
        first_name = ?, last_name = ?, email = ?, phone = ?, date_of_birth = ?, gender = ?, 
        address = ?, city = ?, district = ?, village = ?, id_type = ?, id_number = ?, 
        occupation = ?, monthly_income = ?, kin_name = ?, kin_relationship = ?, 
        kin_phone = ?, kin_address = ? $profilePicSQL 
        WHERE id = ? AND is_officer = 0";

    $stmt = $conn->prepare($update_sql);
    $stmt->bind_param("sssssssssssssdssssi", 
        $firstName, $lastName, $email, $phone, $dob, $gender, 
        $address, $city, $district, $village, $idType, $idNumber, 
        $occupation, $monthlyIncome, $kinName, $kinRelationship, 
        $kinPhone, $kinAddress, $user_id
    );

    if ($stmt->execute()) {
        $message = "<div class='alert alert-success border-0 shadow-sm rounded-4'><i class='fas fa-check-circle me-2'></i>Client record updated successfully!</div>";
    } else {
        $message = "<div class='alert alert-danger border-0 shadow-sm rounded-4'>Error: " . $conn->error . "</div>";
    }
}

// 4. Fetch Current Data
$sql = "SELECT * FROM users WHERE id = ? AND is_officer = 0";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if (!$user) { die("Client not found."); }
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Client - Twezimbe Microfinance</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --twezimbe-blue: #0061ff; --twezimbe-navy: #1e293b; --twezimbe-light-blue: #f0f7ff; --text-main: #334155; --border-color: #e2e8f0; --danger: #ef4444; }
        body { font-family: 'Inter', sans-serif; background-color: #f8fafc; color: var(--text-main); padding: 40px 0; }
        .page-header { margin-bottom: 40px; padding-bottom: 20px; border-bottom: 2px solid var(--twezimbe-light-blue); }
        .form-section { background: #ffffff; border: 1px solid var(--border-color); border-radius: 16px; padding: 30px; margin-bottom: 28px; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05); }
        .section-title { color: var(--twezimbe-blue); font-size: 0.85rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 25px; display: flex; align-items: center; gap: 10px; }
        .form-label { font-weight: 600; font-size: 0.85rem; color: #475569; }
        .form-control, .form-select { border: 1.5px solid var(--border-color); border-radius: 10px; padding: 12px; transition: all 0.2s; }
        .form-control:focus { border-color: var(--twezimbe-blue); box-shadow: 0 0 0 4px rgba(0, 97, 255, 0.1); outline: none; }
        .profile-preview-circle { width: 110px; height: 110px; border-radius: 50%; border: 3px solid var(--twezimbe-blue); background: var(--twezimbe-light-blue); overflow: hidden; margin: 0 auto; display: flex; align-items: center; justify-content: center; }
        #profileImageDisplay { width: 100%; height: 100%; object-fit: cover; }
        .btn-twezimbe { background: linear-gradient(135deg, var(--twezimbe-blue), #004ecc); color: white; border: none; padding: 16px 35px; border-radius: 12px; font-weight: 700; transition: all 0.2s; }
        .btn-twezimbe:hover { transform: translateY(-2px); box-shadow: 0 10px 15px -3px rgba(0, 97, 255, 0.3); color: white; }
        .live-badge { background: var(--twezimbe-navy); color: white; border-radius: 20px; padding: 25px; position: sticky; top: 20px; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1); }
        .required:after { content: " *"; color: var(--danger); }
        .back-btn { background: white; border: 1px solid var(--border-color); color: var(--twezimbe-navy); padding: 8px 16px; border-radius: 8px; text-decoration: none; font-weight: 600; font-size: 0.85rem; display: inline-flex; align-items: center; }
        .back-btn:hover { background: var(--twezimbe-light-blue); border-color: var(--twezimbe-blue); }
    </style>
</head>
<body>
    <div class="container">
        <div class="page-header d-flex justify-content-between align-items-end">
            <div>
                <a href="manage_users.php" class="text-decoration-none small fw-bold text-primary mb-2 d-inline-block">
                    <i class="fas fa-arrow-left me-1"></i> Back to Client List
                </a>
                <h1 class="fw-extrabold" style="color: var(--twezimbe-navy);"><i class="fas fa-user-edit me-2 text-primary"></i>Edit Client Profile</h1>
                <p class="text-muted m-0">Account: <span class="badge bg-primary"><?php echo $user['account_number']; ?></span></p>
            </div>
            <a href="manage_users.php" class="back-btn">
                <i class="fas fa-users me-2"></i> Manage Users
            </a>
        </div>

        <?php echo $message; ?>

        <form id="customerForm" action="" method="POST" enctype="multipart/form-data" novalidate>
            <div class="row">
                <div class="col-lg-8">
                    
                    <div class="form-section">
                        <h4 class="section-title"><i class="fas fa-camera"></i>Identity Photo</h4>
                        <div class="row align-items-center">
                            <div class="col-md-3 text-center">
                                <div class="profile-preview-circle">
                                    <?php if(!empty($user['profile_pic'])): ?>
                                        <img id="profileImageDisplay" src="<?php echo $user['profile_pic']; ?>">
                                    <?php else: ?>
                                        <i class="fas fa-user fa-3x" style="color: #cbd5e1;" id="placeholderIcon"></i>
                                        <img id="profileImageDisplay" src="" style="display:none;">
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="col-md-9">
                                <label class="form-label">Update Profile Picture</label>
                                <input type="file" class="form-control" id="profilePic" name="profilePic" accept="image/*">
                                <small class="text-muted mt-2 d-block">Leave blank to keep current photo.</small>
                            </div>
                        </div>
                    </div>

                    <div class="form-section">
                        <h4 class="section-title"><i class="fas fa-user-circle"></i>Personal Information</h4>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label required">First Name</label>
                                <input type="text" class="form-control" name="firstName" value="<?php echo htmlspecialchars($user['first_name']); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label required">Last Name</label>
                                <input type="text" class="form-control" name="lastName" value="<?php echo htmlspecialchars($user['last_name']); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Email Address</label>
                                <input type="email" class="form-control" name="email" value="<?php echo htmlspecialchars($user['email']); ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label required">Phone Number</label>
                                <input type="tel" class="form-control" name="phone" value="<?php echo htmlspecialchars($user['phone']); ?>" maxlength="10" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label required">Date of Birth</label>
                                <input type="date" class="form-control" name="dateOfBirth" value="<?php echo $user['date_of_birth']; ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label required">Gender</label>
                                <select class="form-select" name="gender" required>
                                    <option value="male" <?php echo ($user['gender'] == 'male') ? 'selected' : ''; ?>>Male</option>
                                    <option value="female" <?php echo ($user['gender'] == 'female') ? 'selected' : ''; ?>>Female</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="form-section">
                        <h4 class="section-title"><i class="fas fa-map-marked-alt"></i>Residential Details</h4>
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label required">Street / Landmark</label>
                                <input type="text" class="form-control" name="address" value="<?php echo htmlspecialchars($user['address']); ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label required">City</label>
                                <input type="text" class="form-control" name="city" value="<?php echo htmlspecialchars($user['city']); ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label required">District</label>
                                <input type="text" class="form-control" name="district" value="<?php echo htmlspecialchars($user['district']); ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Village</label>
                                <input type="text" class="form-control" name="village" value="<?php echo htmlspecialchars($user['village']); ?>">
                            </div>
                        </div>
                    </div>

                    <div class="form-section">
                        <h4 class="section-title"><i class="fas fa-fingerprint"></i>Government Identification</h4>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label required">ID Type</label>
                                <select class="form-select" name="idType" required>
                                    <option value="national_id" <?php echo ($user['id_type'] == 'national_id') ? 'selected' : ''; ?>>National ID (Uganda)</option>
                                    <option value="passport" <?php echo ($user['id_type'] == 'passport') ? 'selected' : ''; ?>>East African Passport</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label required">ID Number (NIN)</label>
                                <input type="text" class="form-control" name="idNumber" value="<?php echo htmlspecialchars($user['id_number']); ?>" maxlength="14" required style="text-transform: uppercase;">
                            </div>
                        </div>
                    </div>

                    <div class="form-section">
                        <h4 class="section-title"><i class="fas fa-hand-holding-dollar"></i>Financial Profile</h4>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label required">Occupation</label>
                                <input type="text" class="form-control" name="occupation" value="<?php echo htmlspecialchars($user['occupation']); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Est. Monthly Income (UGX)</label>
                                <input type="number" class="form-control" name="monthlyIncome" value="<?php echo $user['monthly_income']; ?>">
                            </div>
                        </div>
                    </div>

                    <div class="form-section">
                        <h4 class="section-title"><i class="fas fa-shield-alt"></i>Emergency Contact (Next of Kin)</h4>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label required">Kin Full Name</label>
                                <input type="text" class="form-control" name="kinName" value="<?php echo htmlspecialchars($user['kin_name']); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label required">Relationship</label>
                                <select class="form-select" name="kinRelationship" required>
                                    <?php 
                                    $rels = ["Spouse", "Father", "Mother", "Brother", "Sister", "Son", "Daughter", "Guardian", "Other"];
                                    foreach($rels as $r) {
                                        $sel = ($user['kin_relationship'] == $r) ? 'selected' : '';
                                        echo "<option value='$r' $sel>$r</option>";
                                    }
                                    ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label required">Kin Phone Number</label>
                                <input type="tel" class="form-control" name="kinPhone" value="<?php echo htmlspecialchars($user['kin_phone']); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Kin Residential Address</label>
                                <input type="text" class="form-control" name="kinAddress" value="<?php echo htmlspecialchars($user['kin_address']); ?>">
                            </div>
                        </div>
                    </div>

                    <div class="mt-4 mb-5">
                        <button type="submit" name="update_customer" class="btn btn-twezimbe btn-lg shadow-sm w-100">
                            <i class="fas fa-save me-2"></i> Save Client Changes
                        </button>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="live-badge">
                        <h6 class="text-uppercase small fw-bold mb-4" style="color: var(--twezimbe-blue);">Summary View</h6>
                        <div class="text-center mb-4">
                            <img id="sidePreviewAvatar" src="<?php echo !empty($user['profile_pic']) ? $user['profile_pic'] : 'https://ui-avatars.com/api/?name='.$user['first_name'].'&background=0061ff&color=ffffff'; ?>" class="rounded-circle border-0" style="width: 85px; height: 85px; object-fit: cover; box-shadow: 0 4px 10px rgba(0,0,0,0.3);">
                        </div>
                        <div class="mb-3 border-bottom border-secondary pb-2">
                            <small class="text-muted d-block">Account Holder</small>
                            <span class="h6 fw-bold"><?php echo $user['first_name'] . ' ' . $user['last_name']; ?></span>
                        </div>
                        <div class="mb-3 border-bottom border-secondary pb-2">
                            <small class="text-muted d-block">Contact</small>
                            <span class="fw-bold"><?php echo $user['phone']; ?></span>
                        </div>
                        <div class="mb-0">
                            <small class="text-muted d-block">KYC Status</small>
                            <span class="badge bg-success"><i class="fas fa-check-double me-1"></i> VERIFIED MEMBER</span>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <script>
        document.getElementById('profilePic').addEventListener('change', function(e) {
            const reader = new FileReader();
            reader.onload = (ev) => {
                document.getElementById('profileImageDisplay').src = ev.target.result;
                document.getElementById('profileImageDisplay').style.display = 'block';
                if(document.getElementById('placeholderIcon')) document.getElementById('placeholderIcon').style.display = 'none';
                document.getElementById('sidePreviewAvatar').src = ev.target.result;
            };
            reader.readAsDataURL(e.target.files[0]);
        });
    </script>
</body>
</html>