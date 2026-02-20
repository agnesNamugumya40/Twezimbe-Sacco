<?php
session_start();

require_once 'db_config.php';

// 1. Database Connection taken from db_config.php

// 2. Security Check
if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_officer']) || !$_SESSION['is_officer']) {
    header("Location: login.php");
    exit();
}

// 3. Handle Delete Request (Bio Data)
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    // Deletes user bio - Database constraints usually handle related records
    $conn->query("DELETE FROM users WHERE id = $delete_id");
    header("Location: customers.php?msg=deleted");
    exit();
}

// 4. Fetch All Information (Bio + Account + Aggregated Loan Data)
$query = "SELECT u.*, 
          (SELECT COUNT(*) FROM loans WHERE user_id = u.id) as loan_count,
          (SELECT SUM(loan_amount) FROM loans WHERE user_id = u.id AND status = 'approved') as total_borrowed,
          (SELECT balance_after FROM transactions WHERE user_id = u.id ORDER BY id DESC LIMIT 1) as current_balance
          FROM users u 
          WHERE u.is_officer = 0 
          ORDER BY u.id DESC";
$result = $conn->query($query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Customer Management | Twezimbe</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background-color: #f4f7f6; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .sidebar { width: 250px; background: #1e293b; min-height: 100vh; position: fixed; color: white; padding: 20px 0; }
        .nav-link { color: #94a3b8; padding: 12px 25px; display: block; text-decoration: none; }
        .nav-link:hover, .nav-link.active { background: rgba(255,255,255,0.1); color: white; }
        .main-wrapper { margin-left: 250px; padding: 40px; }
        .card-custom { background: white; border-radius: 12px; border: none; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        
        /* Fixed Image Display */
        .profile-img-table { width: 45px; height: 45px; border-radius: 50%; object-fit: cover; border: 2px solid #fff; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .avatar-placeholder { 
            width: 45px; height: 45px; border-radius: 50%; 
            display: flex; align-items: center; justify-content: center; 
            font-weight: bold; color: white; text-transform: uppercase;
        }

        .table thead th { background: #f8fafc; color: #64748b; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.5px; border-bottom: 2px solid #edf2f7; }
        .balance-text { color: #10b981; font-weight: 700; }
    </style>
</head>
<body>

<div class="sidebar">
    <div class="px-4 mb-4"><h3>Twezimbe</h3></div>
    <nav class="nav flex-column">
        <a class="nav-link" href="officer.php"><i class="fas fa-th-large me-2"></i> Dashboard</a>
        <a class="nav-link" href="loan_requests.php"><i class="fas fa-file-invoice-dollar me-2"></i> Loan Requests</a>
        <a class="nav-link active" href="customers.php"><i class="fas fa-users me-2"></i> Customers</a>
    </nav>
</div>

<div class="main-wrapper">
    <div class="container-fluid">
        <h2 class="fw-bold mb-4">Customer Management</h2>

        <?php if(isset($_GET['msg'])): ?>
            <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-4">
                <?php 
                    if($_GET['msg'] == 'deleted') echo "User profile deleted successfully.";
                    if($_GET['msg'] == 'updated') echo "User bio data updated successfully.";
                ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="card card-custom">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="ps-4">Profile & Name</th>
                            <th>Account No.</th>
                            <th>Contact Info</th>
                            <th>Bio Data</th>
                            <th>Loan Activity</th>
                            <th>Wallet</th>
                            <th class="text-end pe-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($row = $result->fetch_assoc()): 
                            // --- PROFILE PICTURE LOGIC ---
                            $db_filename = $row['profile_pic'];
                            $image_path = "uploads/" . $db_filename;
                            
                            // Check if file exists on server
                            $has_image = (!empty($db_filename) && file_exists($image_path));
                        ?>
                        <tr>
                            <td class="ps-4">
                                <div class="d-flex align-items-center">
                                    <?php if($has_image): ?>
                                        <img src="<?php echo $image_path; ?>" class="profile-img-table me-3">
                                    <?php else: ?>
                                        <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($row['first_name'].' '.$row['last_name']); ?>&background=random&color=fff" class="profile-img-table me-3">
                                    <?php endif; ?>
                                    <div>
                                        <div class="fw-bold text-dark"><?php echo htmlspecialchars($row['first_name'] . ' ' . $row['last_name']); ?></div>
                                        <small class="text-muted">ID: #<?php echo $row['id']; ?></small>
                                    </div>
                                </div>
                            </td>
                            <td><span class="badge bg-light text-primary border px-2 py-1"><?php echo $row['account_number']; ?></span></td>
                            <td>
                                <div class="small"><b>E:</b> <?php echo htmlspecialchars($row['email']); ?></div>
                                <div class="small"><b>P:</b> <?php echo htmlspecialchars($row['phone_number'] ?? 'N/A'); ?></div>
                            </td>
                            <td>
                                <div class="small text-truncate" style="max-width: 140px;"><b>Addr:</b> <?php echo htmlspecialchars($row['address'] ?? 'N/A'); ?></div>
                                <div class="small"><b>Role:</b> <?php echo htmlspecialchars($row['role'] ?? 'Member'); ?></div>
                            </td>
                            <td>
                                <div class="small">Requests: <b><?php echo $row['loan_count']; ?></b></div>
                                <div class="small">Borrowed: <b class="text-dark">UGX <?php echo number_format($row['total_borrowed'] ?? 0); ?></b></div>
                            </td>
                            <td>
                                <div class="balance-text">UGX <?php echo number_format($row['current_balance'] ?? 0); ?></div>
                            </td>
                            <td class="text-end pe-4">
                                <div class="btn-group shadow-sm">
                                    <a href="edit_user.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-white border" title="Edit Bio">
                                        <i class="fas fa-edit text-secondary"></i>
                                    </a>
                                    <a href="customers.php?delete_id=<?php echo $row['id']; ?>" 
                                       class="btn btn-sm btn-white border" 
                                       onclick="return confirm('Permanently delete this user bio?')" title="Delete">
                                        <i class="fas fa-trash text-danger"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>