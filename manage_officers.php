<?php
session_start();

// 1. Security Check
if (!isset($_SESSION['is_admin']) || !$_SESSION['is_admin']) {
    header("Location: login.php");
    exit();
}

require_once 'db_config.php';

// 3. Handle Delete Request
if (isset($_GET['delete_id'])) {
    $id = intval($_GET['delete_id']);
    $conn->query("DELETE FROM users WHERE id = $id AND is_officer = 1");
    header("Location: manage_officers.php?msg=Officer Access Revoked");
    exit();
}

// 4. Handle Sorting Logic
$sort = $_GET['sort'] ?? 'approvals';
$order_by = "total_approvals DESC"; 

if ($sort == 'name') $order_by = "u.first_name ASC";
if ($sort == 'recent') $order_by = "u.registration_date DESC";
if ($sort == 'rejected') $order_by = "total_rejections DESC";

// 5. Fetch Officers
$sql = "SELECT u.id, u.first_name, u.last_name, u.account_number, u.email, u.registration_date,
        SUM(CASE WHEN l.status = 'approved' THEN 1 ELSE 0 END) as total_approvals,
        SUM(CASE WHEN l.status = 'rejected' THEN 1 ELSE 0 END) as total_rejections
        FROM users u
        LEFT JOIN loans l ON u.id = l.approved_by
        WHERE u.is_officer = 1 AND u.account_number != 'AD000001'
        GROUP BY u.id
        ORDER BY $order_by";
$officers = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Officers | Twezimbe</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        :root { --navy: #1e293b; --bg: #f4f7f6; --primary: #0061ff; }
        body { background-color: var(--bg); font-family: 'Inter', sans-serif; overflow-x: hidden; }
        
        /* Sidebar Desktop */
        .sidebar { width: 260px; background: var(--navy); min-height: 100vh; position: fixed; color: white; padding: 20px 0; z-index: 1050; transition: all 0.3s; }
        .main-wrapper { margin-left: 260px; padding: 40px; transition: all 0.3s; }
        .nav-link { color: #94a3b8; padding: 12px 25px; display: block; text-decoration: none; transition: 0.3s; }
        .nav-link:hover, .nav-link.active { background: rgba(255,255,255,0.1); color: white; }
        
        /* Table & UI */
        .table-card { background: white; border-radius: 16px; border: none; box-shadow: 0 4px 12px rgba(0,0,0,0.03); overflow: hidden; }
        .badge-approve { background: #dcfce7; color: #166534; }
        .badge-reject { background: #fee2e2; color: #991b1b; }
        .btn-action { width: 35px; height: 35px; display: inline-flex; align-items: center; justify-content: center; border-radius: 10px; transition: 0.2s; text-decoration: none; }
        .sort-select { border-radius: 10px; border: 1px solid #e2e8f0; padding: 8px 12px; font-size: 0.9rem; width: 100%; }

        /* Responsive Logic */
        @media (max-width: 991.98px) {
            .sidebar { margin-left: -260px; }
            .sidebar.active { margin-left: 0; }
            .main-wrapper { margin-left: 0; padding: 20px; }
            .mobile-header { display: flex !important; background: var(--navy); }
            .header-stack { flex-direction: column; align-items: flex-start !important; gap: 20px; }
            .header-stack div, .header-stack form { width: 100%; }
            .overlay { display: none; position: fixed; width: 100vw; height: 100vh; background: rgba(0,0,0,0.5); z-index: 1040; }
            .overlay.active { display: block; }
        }
    </style>
</head>
<body>

<nav class="navbar navbar-dark sticky-top mobile-header d-none px-3 py-2 shadow-sm">
    <button class="navbar-toggler border-0" type="button" id="openMenu">
        <span class="navbar-toggler-icon"></span>
    </button>
    <a class="navbar-brand fw-bold" href="#">Twezimbe<span class="text-primary">.</span></a>
    <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 35px; height: 35px;">
        <i class="fas fa-user-shield fa-sm"></i>
    </div>
</nav>

<div class="overlay" id="overlay"></div>

<aside class="sidebar" id="sidebar">
    <div class="px-4 mb-5 text-center d-none d-lg-block">
        <h3 class="fw-bold">Twezimbe<span class="text-primary">.</span></h3>
    </div>
    <div class="d-lg-none px-4 mb-4 text-end">
        <button class="btn btn-sm text-white" id="closeMenu"><i class="fas fa-times"></i> Close</button>
    </div>
    <nav class="nav flex-column px-3">
        <a href="admin.php" class="nav-link rounded-3 mb-1"><i class="fas fa-th-large me-2"></i> Dashboard</a>
        <a href="manage_officers.php" class="nav-link active rounded-3 mb-1"><i class="fas fa-user-shield me-2"></i> Manage Officers</a>
        <a href="createofficer.php" class="nav-link rounded-3 mb-1"><i class="fas fa-plus-circle me-2"></i> Add New Officer</a>
        <hr class="opacity-10 text-white">
        <a href="logout.php" class="nav-link text-danger"><i class="fas fa-power-off me-2"></i> Logout</a>
    </nav>
</aside>

<main class="main-wrapper">
    <div class="d-flex justify-content-between align-items-end mb-4 header-stack">
        <div>
            <h2 class="fw-bold">Staff Portfolio</h2>
            <p class="text-muted mb-0">Monitor officer productivity and decision-making history.</p>
        </div>
        <div class="d-flex flex-column flex-md-row gap-3 align-items-center w-sm-100">
            <form action="" method="GET" class="d-flex align-items-center gap-2">
                <select name="sort" class="sort-select" onchange="this.form.submit()">
                    <option value="approvals" <?php if($sort == 'approvals') echo 'selected'; ?>>Sort: Most Approvals</option>
                    <option value="rejected" <?php if($sort == 'rejected') echo 'selected'; ?>>Sort: Most Rejections</option>
                    <option value="name" <?php if($sort == 'name') echo 'selected'; ?>>Sort: Name (A-Z)</option>
                </select>
            </form>
            <a href="createofficer.php" class="btn btn-primary px-4 rounded-pill w-100">
                <i class="fas fa-user-plus me-2"></i>New Officer
            </a>
        </div>
    </div>

    <?php if(isset($_GET['msg'])): ?>
        <div class="alert alert-success border-0 shadow-sm mb-4"><?php echo htmlspecialchars($_GET['msg']); ?></div>
    <?php endif; ?>

    <div class="table-card">
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead class="bg-light">
                    <tr>
                        <th class="ps-4 py-3 border-0">Officer Details</th>
                        <th class="py-3 border-0">A/C Number</th>
                        <th class="py-3 border-0">Stats</th> <th class="py-3 border-0 d-none d-md-table-cell">Joined</th>
                        <th class="py-3 border-0 text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($row = $officers->fetch_assoc()): ?>
                    <tr>
                        <td class="ps-4">
                            <div class="d-flex align-items-center">
                                <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-3 d-none d-sm-flex" style="width: 38px; height: 38px; font-weight: 600; flex-shrink: 0;">
                                    <?php echo strtoupper($row['first_name'][0].$row['last_name'][0]); ?>
                                </div>
                                <div>
                                    <div class="fw-bold"><?php echo htmlspecialchars($row['first_name'].' '.$row['last_name']); ?></div>
                                    <div class="text-muted small d-none d-md-block"><?php echo htmlspecialchars($row['email']); ?></div>
                                </div>
                            </div>
                        </td>
                        <td><span class="badge bg-light text-dark border"><?php echo $row['account_number']; ?></span></td>
                        <td>
                            <div class="d-flex flex-column gap-1">
                                <span class="badge badge-approve px-2 py-1 rounded-pill" style="width: fit-content;">
                                    <?php echo $row['total_approvals']; ?> <i class="fas fa-check ms-1"></i>
                                </span>
                                <span class="badge badge-reject px-2 py-1 rounded-pill" style="width: fit-content;">
                                    <?php echo $row['total_rejections']; ?> <i class="fas fa-times ms-1"></i>
                                </span>
                            </div>
                        </td>
                        <td class="text-muted small d-none d-md-table-cell"><?php echo date('d M Y', strtotime($row['registration_date'])); ?></td>
                        <td class="text-end pe-4">
                            <div class="d-flex justify-content-end gap-2">
                                <a href="edit_officer.php?id=<?php echo $row['id']; ?>" class="btn-action bg-primary-subtle text-primary">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="manage_officers.php?delete_id=<?php echo $row['id']; ?>" 
                                   class="btn-action bg-danger-subtle text-danger" 
                                   onclick="return confirm('Confirm revocation?')">
                                    <i class="fas fa-trash-alt"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<script>
    // Sidebar Logic
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('overlay');
    const openMenu = document.getElementById('openMenu');
    const closeMenu = document.getElementById('closeMenu');

    function toggleMenu() {
        sidebar.classList.toggle('active');
        overlay.classList.toggle('active');
    }

    openMenu.onclick = toggleMenu;
    closeMenu.onclick = toggleMenu;
    overlay.onclick = toggleMenu;
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>