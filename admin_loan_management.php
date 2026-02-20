<?php
session_start();

// 1. Database connection
require_once 'db_config.php';

// 2. Security Check
if (!isset($_SESSION['is_admin']) || !$_SESSION['is_admin']) {
    header("Location: login.php");
    exit();
}

// 3. Fetch Data for Pie Chart & Total Volume Counters
$chart_data = ['pending' => 0, 'approved' => 0, 'rejected' => 0, 'active' => 0];
$totals = ['approved_val' => 0, 'pending_val' => 0];

$res = $conn->query("SELECT status, COUNT(*) as count, SUM(loan_amount) as total_amt FROM loans GROUP BY status");
while($row = $res->fetch_assoc()) {
    $s = strtolower($row['status']);
    if(isset($chart_data[$s])) {
        $chart_data[$s] = $row['count'];
        if($s == 'approved' || $s == 'active') $totals['approved_val'] += ($row['total_amt'] ?? 0);
        if($s == 'pending') $totals['pending_val'] = ($row['total_amt'] ?? 0);
    }
}

// 4. Fetch All Loans
$sql = "SELECT l.*, 
               u.first_name as cust_first, u.last_name as cust_last, u.account_number,
               off.first_name as off_name,
               DATE_ADD(l.approval_date, INTERVAL l.term_years YEAR) as payment_deadline
        FROM loans l 
        JOIN users u ON l.user_id = u.id 
        LEFT JOIN users off ON l.approved_by = off.id
        ORDER BY l.application_date DESC";
$loans_result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Global Loan Pipeline | Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root { --primary: #0061ff; --navy: #1e293b; --bg: #f4f7f6; }
        body { background-color: var(--bg); font-family: 'Inter', sans-serif; color: #334155; }
        .sidebar { width: 260px; background: var(--navy); min-height: 100vh; position: fixed; color: white; padding: 20px 0; z-index: 1000;}
        .main-wrapper { margin-left: 260px; padding: 40px; }
        .table-card { background: white; border-radius: 16px; box-shadow: 0 4px 12px rgba(0,0,0,0.03); overflow: hidden; }
        .status-badge { padding: 5px 12px; border-radius: 20px; font-size: 0.7rem; font-weight: 700; }
        .bg-pending { background: #fff7ed; color: #c2410c; }
        .bg-approved { background: #ecfdf5; color: #047857; }
        .bg-rejected { background: #fef2f2; color: #b91c1c; }
        .bg-active { background: #eff6ff; color: #1d4ed8; }
        .sort-box { background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 15px; margin-bottom: 20px; }
        .vol-card { background: white; padding: 15px; border-radius: 12px; border-left: 4px solid var(--primary); min-width: 180px; }
        .date-cell { font-size: 0.82rem; line-height: 1.2; }
        .label-micro { font-size: 0.6rem; text-transform: uppercase; font-weight: 800; display: block; margin-bottom: 2px; }
        
        /* New Dynamic Date Colors */
        .date-pending { color: #f59e0b !important; font-style: italic; font-weight: 600; }
        .date-approved { color: #10b981 !important; }
        .date-rejected { color: #ef4444 !important; }
    </style>
</head>
<body>

<aside class="sidebar">
    <div class="px-4 mb-5 text-center">
        <h3 class="fw-bold">Twezimbe<span class="text-primary">.</span></h3>
    </div>
    <nav class="nav flex-column px-3">
        <a href="admin.php" class="nav-link text-white-50 mb-2 text-decoration-none p-2"><i class="fas fa-th-large me-2"></i> Dashboard</a>
        <a href="admin_loan_management.php" class="nav-link text-white fw-bold bg-white bg-opacity-10 rounded-3 text-decoration-none p-3"><i class="fas fa-hand-holding-dollar me-2"></i> Loan Pipeline</a>
        <a href="logout.php" class="nav-link text-danger mt-5 text-decoration-none p-3"><i class="fas fa-power-off me-2"></i> Logout</a>
    </nav>
</aside>

<main class="main-wrapper">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold m-0">Global Loan Pipeline</h2>
        <div class="d-flex gap-3">
            <div class="vol-card shadow-sm">
                <small class="text-muted fw-bold text-uppercase" style="font-size: 10px;">Portfolio Out</small>
                <div class="fw-bold text-primary fs-5">UGX <?php echo number_format($totals['approved_val']); ?></div>
            </div>
            <div class="vol-card shadow-sm" style="border-left-color: #f59e0b;">
                <small class="text-muted fw-bold text-uppercase" style="font-size: 10px;">Pending Volume</small>
                <div class="fw-bold text-warning fs-5">UGX <?php echo number_format($totals['pending_val']); ?></div>
            </div>
        </div>
    </div>

    <div class="row mb-4">
        <div class="col-lg-4">
            <div class="bg-white p-4 rounded-4 shadow-sm h-100 text-center">
                <h6 class="fw-bold text-muted mb-3 text-uppercase" style="font-size: 11px;">Status Distribution</h6>
                <div style="max-height: 180px;"><canvas id="loanPieChart"></canvas></div>
            </div>
        </div>
        <div class="col-lg-8">
             <div class="sort-box shadow-sm d-flex flex-wrap align-items-center gap-3 h-100">
                <div class="flex-grow-1">
                    <label class="small fw-bold text-muted text-uppercase mb-1 d-block">Quick Search</label>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-white border-end-0"><i class="fas fa-search text-muted"></i></span>
                        <input type="text" id="loanSearch" class="form-control border-start-0" placeholder="Search customer, ID, or purpose...">
                    </div>
                </div>
                <div>
                    <label class="small fw-bold text-muted text-uppercase mb-1 d-block">Sort By</label>
                    <select id="loanSorter" class="form-select form-select-sm">
                        <option value="none">Newest First</option>
                        <option value="processed">Processing Date</option>
                        <option value="officer">Officer Name</option>
                    </select>
                </div>
                <div>
                    <label class="small fw-bold text-muted text-uppercase mb-1 d-block">Status Category</label>
                    <select id="categoryFilter" class="form-select form-select-sm">
                        <option value="all">All Status</option>
                        <option value="PENDING">Pending</option>
                        <option value="APPROVED">Approved</option>
                        <option value="REJECTED">Rejected</option>
                        <option value="ACTIVE">Active</option>
                    </select>
                </div>
             </div>
        </div>
    </div>

    <div class="table-card shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" id="loanTable">
                <thead class="bg-light">
                    <tr class="small text-muted text-uppercase">
                        <th class="ps-4">ID</th>
                        <th>Processed On</th>
                        <th>Customer</th>
                        <th>Amount & Purpose</th>
                        <th>Status</th>
                        <th>Officer</th>
                        <th>Deadline / Reason</th>
                    </tr>
                </thead>
                <tbody id="loanTableBody">
                    <?php while($loan = $loans_result->fetch_assoc()): ?>
                    <tr class="loan-row" 
                        data-status="<?php echo strtoupper($loan['status']); ?>" 
                        data-officer="<?php echo strtolower($loan['off_name'] ?? 'unassigned'); ?>"
                        data-processed="<?php echo $loan['approval_date'] ?? '0000-00-00'; ?>">
                        
                        <td class="ps-4 fw-bold">#<?php echo $loan['id']; ?></td>
                        
                        <td class="date-cell">
                            <?php if($loan['status'] == 'pending'): ?>
                                <span class="date-pending">In Review...</span>
                            <?php else: ?>
                                <?php 
                                    $is_rejected = ($loan['status'] == 'rejected');
                                    $date_class = $is_rejected ? 'date-rejected' : 'date-approved';
                                    $label = $is_rejected ? 'Rejected On' : 'Approved On';
                                ?>
                                <span class="label-micro <?php echo $date_class; ?>"><?php echo $label; ?></span>
                                <span class="fw-bold <?php echo $date_class; ?>"><?php echo date('d M Y', strtotime($loan['approval_date'])); ?></span>
                                <div class="text-muted" style="font-size: 0.7rem;"><?php echo date('h:i A', strtotime($loan['approval_date'])); ?></div>
                            <?php endif; ?>
                        </td>

                        <td>
                            <div class="fw-bold small"><?php echo $loan['cust_first'].' '.$loan['cust_last']; ?></div>
                            <small class="text-muted"><?php echo $loan['account_number']; ?></small>
                        </td>
                        <td>
                            <div class="small fw-bold">UGX <?php echo number_format($loan['loan_amount']); ?></div>
                            <small class="text-muted text-truncate d-block" style="max-width: 150px;"><?php echo htmlspecialchars($loan['purpose']); ?></small>
                        </td>
                        <td>
                            <span class="status-badge bg-<?php echo strtolower($loan['status']); ?>">
                                <?php echo strtoupper($loan['status']); ?>
                            </span>
                        </td>
                        <td class="small fw-bold text-navy">
                            <?php echo $loan['off_name'] ?? '<span class="text-muted fw-normal italic">Unassigned</span>'; ?>
                        </td>
                        <td>
                            <?php if($loan['status'] == 'rejected'): ?>
                                <a href="javascript:void(0)" 
                                   class="text-danger small fw-bold text-decoration-none d-flex align-items-center" 
                                   onclick="showRejectReason('<?php echo addslashes(htmlspecialchars($loan['officer_notes'])); ?>', '#<?php echo $loan['id']; ?>')">
                                    <i class="fas fa-info-circle me-1"></i> VIEW REASON
                                </a>
                            <?php elseif($loan['approval_date']): ?>
                                <div class="bg-primary bg-opacity-10 px-2 py-1 rounded border-start border-3 border-primary">
                                    <small class="text-primary fw-bold d-block" style="font-size: 10px;">REPAY BY:</small>
                                    <small class="fw-bold text-dark"><?php echo date('d M Y', strtotime($loan['payment_deadline'])); ?></small>
                                </div>
                            <?php else: ?>
                                <span class="text-muted small">---</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            <div id="noResults" class="p-5 text-center d-none">
                <i class="fas fa-search-minus fa-3x text-muted mb-3"></i>
                <h5 class="text-muted">No matching results found.</h5>
            </div>
        </div>
    </div>
</main>

<div class="modal fade" id="reasonModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow">
      <div class="modal-header bg-danger text-white">
        <h5 class="modal-title" id="modalLoanId">Rejection Detail</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body p-4">
        <p class="text-muted small mb-2 text-uppercase fw-bold">Officer's Feedback:</p>
        <div id="reasonText" class="p-3 bg-light rounded border text-dark" style="white-space: pre-wrap; min-height: 100px;"></div>
      </div>
      <div class="modal-footer border-0">
        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Dismiss</button>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Filter, Search, and Sort Logic
const searchInput = document.getElementById('loanSearch');
const categoryFilter = document.getElementById('categoryFilter');
const loanSorter = document.getElementById('loanSorter');
const tableBody = document.getElementById('loanTableBody');
const noResults = document.getElementById('noResults');
const rows = Array.from(tableBody.querySelectorAll('.loan-row'));

function updateTable() {
    const searchTerm = searchInput.value.toLowerCase();
    const catValue = categoryFilter.value;
    const sortValue = loanSorter.value;

    let filteredRows = rows.filter(row => {
        const text = row.innerText.toLowerCase();
        const status = row.dataset.status;
        return text.includes(searchTerm) && (catValue === 'all' || status === catValue);
    });

    if (sortValue === 'processed') filteredRows.sort((a, b) => b.dataset.processed.localeCompare(a.dataset.processed));
    if (sortValue === 'officer') filteredRows.sort((a, b) => a.dataset.officer.localeCompare(b.dataset.officer));

    tableBody.innerHTML = '';
    if (filteredRows.length === 0) {
        noResults.classList.remove('d-none');
    } else {
        noResults.classList.add('d-none');
        filteredRows.forEach(row => tableBody.appendChild(row));
    }
}

// Modal Logic
function showRejectReason(reason, loanId) {
    document.getElementById('reasonText').innerText = (reason && reason.trim() !== "") ? reason : "No specific remarks provided.";
    document.getElementById('modalLoanId').innerText = "Loan " + loanId + " Rejection Remarks";
    var myModal = new bootstrap.Modal(document.getElementById('reasonModal'));
    myModal.show();
}

searchInput.addEventListener('input', updateTable);
categoryFilter.addEventListener('change', updateTable);
loanSorter.addEventListener('change', updateTable);

// Analytics Chart
const ctx = document.getElementById('loanPieChart').getContext('2d');
new Chart(ctx, {
    type: 'doughnut',
    data: {
        labels: ['Pending', 'Approved', 'Rejected', 'Active'],
        datasets: [{
            data: [<?php echo $chart_data['pending']; ?>, <?php echo $chart_data['approved']; ?>, <?php echo $chart_data['rejected']; ?>, <?php echo $chart_data['active']; ?>],
            backgroundColor: ['#f59e0b', '#10b981', '#ef4444', '#3b82f6'],
            borderWidth: 0
        }]
    },
    options: { cutout: '80%', plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 10 } } } } }
});
</script>
</body>
</html>