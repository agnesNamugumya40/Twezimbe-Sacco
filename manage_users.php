<?php
session_start();

// 1. Security Check
if (!isset($_SESSION['is_admin']) || !$_SESSION['is_admin']) {
    header("Location: login.php");
    exit();
}

require_once 'db_config.php';

// 3. Robust Delete Handler
if (isset($_GET['delete_id'])) {
    $id = intval($_GET['delete_id']);
    
    // Safety Check 1: Check for APPROVED/ACTIVE loans (We never delete these)
    $loan_check = $conn->prepare("SELECT id FROM loans WHERE user_id = ? AND status = 'approved'");
    $loan_check->bind_param("i", $id);
    $loan_check->execute();
    if ($loan_check->get_result()->num_rows > 0) {
        header("Location: manage_users.php?status=has_loans");
        exit();
    }

    // Step A: Delete related records first to satisfy Foreign Key constraints
    // (Adjust table names if your savings/transactions tables differ)
    $conn->query("DELETE FROM transactions WHERE user_id = $id");
    $conn->query("DELETE FROM loans WHERE user_id = $id AND status != 'approved'");

    // Step B: Finally delete the user
    $stmt = $conn->prepare("DELETE FROM users WHERE id = ? AND is_officer = 0");
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        header("Location: manage_users.php?status=deleted");
    } else {
        // Log the actual error for debugging
        $error = urlencode($conn->error);
        header("Location: manage_users.php?status=error&msg=$error");
    }
    exit();
}

// 4. Fetch ONLY Clients (is_officer = 0)
$search = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';
$whereClause = "WHERE is_officer = 0"; 
if (!empty($search)) {
    $whereClause .= " AND (first_name LIKE '%$search%' OR last_name LIKE '%$search%' OR email LIKE '%$search%' OR account_number LIKE '%$search%')";
}

$sql = "SELECT * FROM users $whereClause ORDER BY registration_date DESC";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Clients - Twezimbe Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --twezimbe-blue: #0061ff; --twezimbe-navy: #1e293b; --twezimbe-light-blue: #f0f7ff; --text-main: #334155; --border-color: #e2e8f0; }
        body { font-family: 'Inter', sans-serif; background-color: #f8fafc; color: var(--text-main); padding: 30px 0; }
        .admin-card { background: #ffffff; border: 1px solid var(--border-color); border-radius: 16px; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05); overflow: hidden; }
        .table thead { background-color: var(--twezimbe-light-blue); }
        .table thead th { color: var(--twezimbe-navy); font-weight: 700; text-transform: uppercase; font-size: 0.75rem; padding: 15px; border: none; }
        .user-avatar { width: 38px; height: 38px; border-radius: 10px; background: var(--twezimbe-blue); color: white; display: flex; align-items: center; justify-content: center; font-weight: bold; text-transform: uppercase; }
        .badge-client { background: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd; font-size: 11px; }
        .btn-action { padding: 5px 10px; border-radius: 8px; font-size: 0.85rem; transition: all 0.2s; border: 1px solid transparent; text-decoration: none; }
        .btn-action:hover { border-color: #cbd5e1; background: #f8fafc; }
        .search-box { border-radius: 10px; border: 1.5px solid var(--border-color); padding-left: 40px; height: 45px; }
        .search-container { position: relative; }
        .search-container i { position: absolute; left: 15px; top: 14px; color: #94a3b8; }
        .back-btn { color: var(--twezimbe-navy); text-decoration: none; font-weight: 600; display: inline-flex; align-items: center; gap: 8px; margin-bottom: 20px; }
    </style>
</head>
<body>

<div class="container">
    <a href="admin.php" class="back-btn"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>

    <?php if (isset($_GET['status'])): ?>
        <?php if ($_GET['status'] == 'deleted'): ?>
            <div class="alert alert-success border-0 shadow-sm rounded-4 mb-4"><i class="fas fa-check-circle me-2"></i> Client record deleted successfully.</div>
        <?php elseif ($_GET['status'] == 'has_loans'): ?>
            <div class="alert alert-warning border-0 shadow-sm rounded-4 mb-4"><i class="fas fa-exclamation-triangle me-2"></i> <strong>Cannot Delete:</strong> This client has an active loan.</div>
        <?php elseif ($_GET['status'] == 'error'): ?>
            <div class="alert alert-danger border-0 shadow-sm rounded-4 mb-4"><i class="fas fa-times-circle me-2"></i> Error: <?php echo htmlspecialchars($_GET['msg'] ?? 'Database constraint violation'); ?></div>
        <?php endif; ?>
    <?php endif; ?>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold" style="color: var(--twezimbe-navy);">Client Management</h2>
            <p class="text-muted">Viewing <?php echo $result->num_rows; ?> active system clients</p>
        </div>
        <a href="add_customer.php" class="btn btn-primary px-4 py-2" style="border-radius: 10px; background: var(--twezimbe-blue); border: none;"><i class="fas fa-plus me-2"></i> Register New Client</a>
    </div>

    <div class="admin-card mb-4 p-3">
        <form method="GET" action="manage_users.php">
            <div class="search-container">
                <i class="fas fa-search"></i>
                <input type="text" name="search" class="form-control search-box" placeholder="Filter by name, email or account number..." value="<?php echo htmlspecialchars($search); ?>">
            </div>
        </form>
    </div>

    <div class="admin-card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Client Identity</th>
                        <th>Type</th>
                        <th>Account #</th>
                        <th>Joined Date</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if($result && $result->num_rows > 0): ?>
                        <?php while($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="user-avatar me-3"><?php echo substr($row['first_name'] ?? 'U', 0, 1) . substr($row['last_name'] ?? 'N', 0, 1); ?></div>
                                        <div>
                                            <div class="fw-bold text-dark"><?php echo htmlspecialchars(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? '')); ?></div>
                                            <div class="small text-muted"><?php echo htmlspecialchars($row['email'] ?? ''); ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td><span class="badge badge-client px-2 py-1 rounded">MEMBER</span></td>
                                <td><code class="fw-bold text-primary"><?php echo $row['account_number'] ?? 'N/A'; ?></code></td>
                                <td><small class="text-muted"><?php echo isset($row['registration_date']) ? date('M d, Y', strtotime($row['registration_date'])) : 'N/A'; ?></small></td>
                                <td class="text-end">
                                    <a href="edit_user.php?id=<?php echo $row['id']; ?>" class="btn btn-action text-primary"><i class="fas fa-edit"></i></a>
                                    <a href="manage_users.php?delete_id=<?php echo $row['id']; ?>" class="btn btn-action text-danger" onclick="return confirm('Confirm permanent deletion? This clears history for this user.');"><i class="fas fa-trash"></i></a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="5" class="text-center py-5 text-muted"><i class="fas fa-user-slash fa-3x mb-3 d-block"></i>No clients found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</body>
</html>