<?php
// =============================================
// FILE: manage_reports.php
// Manage Reports - Card-Based List View with Color Palette
// =============================================
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

requireAdmin();

$conn = getDBConnection();
$success_message = '';
$error_message = '';

// Get filter from URL
$filter = isset($_GET['filter']) ? sanitizeInput($_GET['filter']) : 'active';
$search = isset($_GET['search']) ? sanitizeInput($_GET['search']) : '';

// Handle report status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_report'])) {
    $report_id = (int)$_POST['report_id'];
    $status = sanitizeInput($_POST['status']);
    $admin_notes = sanitizeInput($_POST['admin_notes']);

    $stmt = $conn->prepare("UPDATE reports SET status = ?, admin_notes = ? WHERE id = ?");
    $stmt->bind_param("ssi", $status, $admin_notes, $report_id);
    if ($stmt->execute()) {
        $success_message = 'Report updated successfully!';
    } else {
        $error_message = 'Failed to update report.';
    }
    $stmt->close();
}

// Get statistics
$totalReports = 0;
$pendingReports = 0;
$resolvedReports = 0;
$ignoredReports = 0;
$newReports = 0;
$inProgressReports = 0;

$result = $conn->query("SELECT COUNT(*) as count FROM reports");
if ($row = $result->fetch_assoc()) $totalReports = $row['count'];

$result = $conn->query("SELECT COUNT(*) as count FROM reports WHERE status = 'Pending'");
if ($row = $result->fetch_assoc()) $pendingReports = $row['count'];

$result = $conn->query("SELECT COUNT(*) as count FROM reports WHERE status = 'In Progress'");
if ($row = $result->fetch_assoc()) $inProgressReports = $row['count'];

$result = $conn->query("SELECT COUNT(*) as count FROM reports WHERE status = 'Resolved'");
if ($row = $result->fetch_assoc()) $resolvedReports = $row['count'];

$result = $conn->query("SELECT COUNT(*) as count FROM reports WHERE status = 'Ignored'");
if ($row = $result->fetch_assoc()) $ignoredReports = $row['count'];

$result = $conn->query("SELECT COUNT(*) as count FROM reports WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
if ($row = $result->fetch_assoc()) $newReports = $row['count'];

// Build query with filters
$query = "SELECT r.*, u.name as filer_name, u.email as filer_email, u.contact as filer_contact 
          FROM reports r 
          JOIN users u ON r.user_id = u.id 
          WHERE 1=1";

$params = [];
$types = "";

// Filter logic
if ($filter === 'new') {
    $query .= " AND r.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
} elseif ($filter === 'pending') {
    $query .= " AND r.status = 'Pending'";
} elseif ($filter === 'in_progress') {
    $query .= " AND r.status = 'In Progress'";
} elseif ($filter === 'resolved') {
    $query .= " AND r.status = 'Resolved'";
} elseif ($filter === 'ignored') {
    $query .= " AND r.status = 'Ignored'";
} elseif ($filter === 'active') {
    $query .= " AND r.status IN ('Pending', 'In Progress')";
}

// Search filter
if (!empty($search)) {
    $query .= " AND (u.name LIKE ? OR r.category LIKE ? OR r.description LIKE ?)";
    $searchTerm = "%$search%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $types .= "sss";
}

$query .= " ORDER BY r.created_at DESC";

// Prepare and execute
$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

$reports = [];
while ($row = $result->fetch_assoc()) {
    $reports[] = $row;
}
$stmt->close();
$conn->close();

$current_page = basename($_SERVER['PHP_SELF']);

// Helper to check if filter is active
function isFilterActive($filterName, $currentFilter) {
    return $filterName === $currentFilter ? 'active' : '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Barangay Hub - Manage Reports</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        /* ============================================
           COLOR PALETTE
           ============================================ */
       :root {
    --primary: #606c38;
    --primary-dark: #283618;
    --primary-light: #e8eddd;
    --primary-ultra-light: #f4f7ef;
    --pending: #dda15e;
    --pending-light: #fef3c7;
    --pending-dark: #bc6c25;
    --in-progress: #9CA3AF;
    --in-progress-light: #F3F4F6;
    --in-progress-dark: #6B7280;
    --resolved: #606c38;
    --resolved-light: #e8eddd;
    --resolved-dark: #3e4a26;
    --ignored: #6B7280;
    --ignored-light: #F3F4F6;
    --ignored-dark: #4B5563;
    --new-color: #dda15e;
    --new-light: #fef3c7;
    --sidebar-bg: #283618;
    --body-bg: #fefae0;
    --card-shadow: 0 4px 12px rgba(0,0,0,0.05);
}

body {
    font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
    background: var(--body-bg);
}

.sidebar {
    position: fixed;
    top: 0;
    left: 0;
    bottom: 0;
    width: 260px;
    background: var(--sidebar-bg);
    z-index: 1030;
    overflow-y: auto;
    padding: 1.5rem 0;
    transition: transform 0.3s ease;
}
.sidebar-brand {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    padding: 0 1.5rem 1.5rem 1.5rem;
    border-bottom: 1px solid rgba(255,255,255,0.06);
    margin-bottom: 1rem;
    color: #fff;
    font-weight: 800;
    font-size: 1.25rem;
    text-decoration: none;
}
.sidebar-brand i { font-size: 1.6rem; color: #dda15e; }
.sidebar-brand:hover { color: #fff; }

.sidebar .nav-link {
    color: #94a3b8;
    padding: 0.65rem 1.25rem;
    margin: 0.2rem 0.75rem;
    border-radius: 50px;
    font-weight: 500;
    transition: all 0.2s;
    display: flex;
    align-items: center;
    gap: 12px;
}
.sidebar .nav-link i { width: 1.25rem; text-align: center; }
.sidebar .nav-link:hover {
    background: rgba(255,255,255,0.06);
    color: #fff;
}
.sidebar .nav-link.active {
    background: var(--primary);
    color: #fff;
    box-shadow: 0 4px 12px rgba(96, 108, 56, 0.4);
}
.sidebar .nav-link.logout {
    color: #f87171;
    border-top: 1px solid rgba(255,255,255,0.06);
    padding-top: 1rem;
    margin-top: auto;
}
.sidebar .nav-link.logout:hover {
    background: rgba(248, 113, 113, 0.12);
    color: #fca5a5;
}

.sidebar-user {
    padding: 1rem 1.5rem;
    border-top: 1px solid rgba(255,255,255,0.06);
    color: #cbd5e1;
    margin-top: auto;
}
.sidebar-user .name { font-weight: 600; font-size: 0.9rem; }
.sidebar-user .role { font-size: 0.75rem; color: #94a3b8; }
.sidebar-user .profile-link {
    color: #cbd5e1;
    text-decoration: none;
    display: block;
    transition: background 0.2s;
    border-radius: 0.5rem;
    padding: 0.25rem 0.5rem;
    margin: -0.25rem -0.5rem;
}
.sidebar-user .profile-link:hover {
    background: rgba(255,255,255,0.06);
    color: #fff;
}
.sidebar-user .profile-link .name { color: #fff; }

.main-content {
    margin-left: 260px;
    min-height: 100vh;
    background: var(--body-bg);
}

.top-navbar {
    background: rgba(255,255,255,0.9);
    backdrop-filter: blur(12px);
    -webkit-backdrop-filter: blur(12px);
    border-bottom: 1px solid #e2e8f0;
    padding: 0.75rem 2rem;
    position: sticky;
    top: 0;
    z-index: 1020;
}

.stat-card {
    border: none;
    border-radius: 1rem;
    padding: 1.25rem 1.5rem;
    color: #fff;
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
    min-height: 100px;
}
.stat-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 12px 24px rgba(0,0,0,0.12);
}
.stat-card .stat-icon {
    font-size: 2.2rem;
    opacity: 0.25;
    position: absolute;
    right: 1rem;
    bottom: 1rem;
}
.stat-card h6 {
    font-size: 0.7rem;
    text-transform: uppercase;
    letter-spacing: 0.8px;
    opacity: 0.9;
    font-weight: 600;
    margin: 0;
}
.stat-card h2 {
    font-weight: 800;
    font-size: 1.75rem;
    margin: 0.25rem 0 0;
    position: relative;
    z-index: 1;
}
.stat-total { background: linear-gradient(135deg, #606c38, #283618); }
.stat-pending { background: linear-gradient(135deg, #dda15e, #bc6c25); }
.stat-in-progress { background: linear-gradient(135deg, #9CA3AF, #6B7280); }
.stat-resolved { background: linear-gradient(135deg, #606c38, #3e4a26); }
.stat-ignored { background: linear-gradient(135deg, #6B7280, #4B5563); }
.stat-new { background: linear-gradient(135deg, #dda15e, #bc6c25); }

.filter-group {
    display: flex;
    flex-wrap: wrap;
    gap: 0.4rem;
    margin-bottom: 1.25rem;
}
.filter-btn {
    padding: 0.35rem 0.9rem;
    border-radius: 50px;
    font-weight: 600;
    font-size: 0.75rem;
    border: 2px solid #e2e8f0;
    background: #fff;
    color: #6b5e4a;
    transition: all 0.2s ease;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 0.3rem;
}
.filter-btn:hover {
    border-color: #94a3b8;
    color: #283618;
    transform: translateY(-1px);
}
.filter-btn .badge {
    font-size: 0.6rem;
    padding: 0.1rem 0.4rem;
}
.filter-btn.active {
    border-color: var(--primary);
    background: var(--primary);
    color: #fff;
}
.filter-btn.active .badge {
    background: rgba(255,255,255,0.25);
    color: #fff;
}

.card-modern {
    border: none;
    border-radius: 1rem;
    box-shadow: var(--card-shadow);
    transition: box-shadow 0.3s ease;
    background: #fff;
}
.card-modern:hover {
    box-shadow: 0 8px 24px rgba(0,0,0,0.08);
}
.card-modern .card-header {
    background: transparent;
    border-bottom: 1px solid #e2e8f0;
    padding: 1rem 1.5rem;
    font-weight: 700;
}
.card-modern .card-body { padding: 1.5rem; }

.report-card {
    border: none;
    border-radius: 1rem;
    box-shadow: 0 2px 8px rgba(0,0,0,0.06);
    transition: all 0.3s ease;
    height: 100%;
    background: #fff;
    border-left: 4px solid #e2e8f0;
    display: flex;
    flex-direction: column;
}
.report-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 12px 24px rgba(0,0,0,0.10);
}
.report-card.status-pending { border-left-color: var(--pending); }
.report-card.status-in-progress { border-left-color: var(--in-progress); }
.report-card.status-resolved { border-left-color: var(--resolved); }
.report-card.status-ignored { border-left-color: var(--ignored); }

.report-card .card-header {
    background: transparent;
    border-bottom: 1px solid #f1f5f9;
    padding: 0.75rem 1.25rem;
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.report-card .card-body {
    padding: 1rem 1.25rem;
    flex: 1;
}
.report-card .card-footer {
    background: transparent;
    border-top: 1px solid #f1f5f9;
    padding: 0.75rem 1.25rem;
}
.report-filer {
    display: flex;
    align-items: center;
    gap: 0.75rem;
}
.report-filer .avatar {
    width: 36px;
    height: 36px;
    border-radius: 50%;
    background: var(--primary-ultra-light);
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--primary);
    font-weight: 700;
    font-size: 0.85rem;
    flex-shrink: 0;
}
.report-filer .filer-name {
    font-weight: 600;
    font-size: 0.9rem;
    color: #283618;
}
.report-filer .filer-email {
    font-size: 0.7rem;
    color: #94a3b8;
}
.report-category {
    font-size: 0.65rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    color: #6b5e4a;
    background: #f4f7ef;
    display: inline-block;
    padding: 0.15rem 0.6rem;
    border-radius: 50px;
}
.report-description {
    font-size: 0.85rem;
    color: #334155;
    margin-top: 0.5rem;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
    line-height: 1.5;
}
.report-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 0.75rem;
    font-size: 0.7rem;
    color: #94a3b8;
    margin-top: 0.5rem;
}
.report-meta span i { margin-right: 0.2rem; width: 0.9rem; }
.report-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 0.4rem;
    align-items: center;
}
.report-actions .form-select-sm {
    width: 120px;
    border-radius: 50px;
    font-size: 0.75rem;
    padding: 0.2rem 0.6rem;
}
.report-actions .form-control-sm {
    width: 120px;
    border-radius: 50px;
    font-size: 0.75rem;
    padding: 0.2rem 0.6rem;
}
.report-actions .btn-sm {
    border-radius: 50px;
    padding: 0.2rem 0.8rem;
    font-weight: 600;
    font-size: 0.75rem;
}

.status-badge {
    display: inline-block;
    padding: 0.2rem 0.6rem;
    border-radius: 50rem;
    font-weight: 700;
    font-size: 0.65rem;
    text-transform: uppercase;
    letter-spacing: 0.3px;
}
.status-pending { background: var(--pending-light); color: var(--pending-dark); }
.status-in-progress { background: var(--in-progress-light); color: var(--in-progress-dark); }
.status-resolved { background: var(--resolved-light); color: var(--resolved-dark); }
.status-ignored { background: var(--ignored-light); color: var(--ignored-dark); }

.search-form {
    display: flex;
    gap: 0.5rem;
    margin-bottom: 1rem;
}
.search-form .form-control {
    border-radius: 50px;
    border: 2px solid #e2e8f0;
    padding: 0.4rem 1rem;
    font-size: 0.85rem;
}
.search-form .form-control:focus {
    border-color: var(--primary);
    box-shadow: 0 0 0 3px rgba(96, 108, 56, 0.1);
}
.search-form .btn {
    border-radius: 50px;
    padding: 0.4rem 1.2rem;
    font-size: 0.85rem;
}

.empty-state {
    padding: 3rem 1rem;
}
.empty-state i {
    font-size: 3rem;
    color: #cbd5e1;
    margin-bottom: 1rem;
}
.empty-state h5 {
    color: #475569;
    font-weight: 600;
}
.empty-state p {
    color: #94a3b8;
    font-size: 0.9rem;
}

.sidebar-backdrop {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0,0,0,0.4);
    z-index: 1020;
}
.sidebar-backdrop.show { display: block; }

@media (max-width: 991.98px) {
    .sidebar { transform: translateX(-100%); }
    .sidebar.show { transform: translateX(0); }
    .main-content { margin-left: 0; }
    .top-navbar { padding: 0.75rem 1rem; }
    .stat-card h2 { font-size: 1.25rem; }
    .stat-card { min-height: 80px; padding: 1rem 1.25rem; }
    .report-actions .form-select-sm,
    .report-actions .form-control-sm { width: 100%; }
    .report-actions { flex-direction: column; width: 100%; }
    .report-actions .btn { width: 100%; }
    .filter-group { gap: 0.3rem; }
    .filter-btn { font-size: 0.7rem; padding: 0.25rem 0.7rem; }
    .filter-btn .badge { display: none; }
}

.content-wrapper { padding: 1.5rem 2rem; }
@media (max-width: 768px) { .content-wrapper { padding: 1rem; } }

.sidebar-toggle {
    background: none;
    border: none;
    font-size: 1.5rem;
    color: #283618;
    padding: 0.25rem 0.5rem;
    cursor: pointer;
    display: none;
}
@media (max-width: 991.98px) { .sidebar-toggle { display: block; } }
    </style>
</head>
<body>

    <!-- ===== SIDEBAR BACKDROP ===== -->
    <div class="sidebar-backdrop" id="sidebarBackdrop" onclick="toggleSidebar()"></div>

    <!-- ===== SIDEBAR ===== -->
    <nav class="sidebar d-flex flex-column" id="sidebar">
        <a href="admin_dashboard.php" class="sidebar-brand">
            <i class="fas fa-landmark"></i> Barangay Hub
        </a>
        <ul class="nav flex-column flex-grow-1">
            <li class="nav-item">
                <a href="admin_dashboard.php" class="nav-link">
                    <i class="fas fa-tachometer-alt"></i> Dashboard
                </a>
            </li>
            <li class="nav-item">
                <a href="admin_dashboard.php?section=announcements" class="nav-link">
                    <i class="fas fa-bullhorn"></i> Announcements
                </a>
            </li>
            <li class="nav-item">
                <a href="manage_reports.php" class="nav-link active">
                    <i class="fas fa-clipboard-list"></i> Manage Reports
                </a>
            </li>
            <li class="nav-item">
                <a href="admin_dashboard.php?section=documents" class="nav-link">
                    <i class="fas fa-file-signature"></i> Manage Documents
                </a>
            </li>
        </ul>
        <div class="sidebar-user">
            <a href="profile.php" class="profile-link">
                <div class="d-flex align-items-center gap-2">
                    <i class="fas fa-user-circle fs-3"></i>
                    <div>
                        <div class="name"><?php echo htmlspecialchars($_SESSION['name']); ?></div>
                        <div class="role">Barangay Admin</div>
                    </div>
                </div>
            </a>
            <a href="logout.php" class="nav-link logout mt-2" onclick="return confirm('Are you sure you want to logout?')">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>
    </nav>

    <!-- ===== MAIN CONTENT ===== -->
    <div class="main-content">
        <!-- Top Navbar -->
        <nav class="top-navbar d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center gap-3">
                <button class="sidebar-toggle" onclick="toggleSidebar()">
                    <i class="fas fa-bars"></i>
                </button>
                <div>
                    <h5 class="mb-0 fw-bold">Manage Reports</h5>
                    <small class="text-muted">View and update resident reports</small>
                </div>
            </div>
            <span class="badge bg-primary bg-opacity-10 text-primary d-none d-sm-inline-block">
                <i class="fas fa-key me-1"></i> Barangay Admin
            </span>
        </nav>

        <div class="content-wrapper">
            <!-- Alerts -->
            <?php if ($success_message): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($success_message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            <?php if ($error_message): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($error_message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- ===== STATS CARDS - 4 Columns ===== -->
            <div class="row g-3 mb-4">
                <div class="col-lg-3 col-6">
                    <div class="stat-card stat-total">
                        <h6>Total Reports</h6>
                        <h2><?= $totalReports ?></h2>
                        <i class="fas fa-clipboard-list stat-icon"></i>
                    </div>
                </div>
                <div class="col-lg-3 col-6">
                    <div class="stat-card stat-pending">
                        <h6>Pending</h6>
                        <h2><?= $pendingReports ?></h2>
                        <i class="fas fa-clock stat-icon"></i>
                    </div>
                </div>
                <div class="col-lg-3 col-6">
                    <div class="stat-card stat-in-progress">
                        <h6>In Progress</h6>
                        <h2><?= $inProgressReports ?></h2>
                        <i class="fas fa-spinner stat-icon"></i>
                    </div>
                </div>
                <div class="col-lg-3 col-6">
                    <div class="stat-card stat-resolved">
                        <h6>Resolved</h6>
                        <h2><?= $resolvedReports ?></h2>
                        <i class="fas fa-check-circle stat-icon"></i>
                    </div>
                </div>
            </div>

            <!-- ===== REPORTS LIST ===== -->
            <div class="card card-modern">
                <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div>
                        <i class="fas fa-list text-primary me-2"></i> All Reports
                        <span class="badge bg-primary bg-opacity-10 text-primary ms-2"><?php echo count($reports); ?> showing</span>
                    </div>
                    <div class="d-flex gap-1">
                        <span class="badge" style="background:var(--pending-light); color:var(--pending-dark);"><?php echo $pendingReports; ?> pending</span>
                        <span class="badge" style="background:var(--in-progress-light); color:var(--in-progress-dark);"><?php echo $inProgressReports; ?> in progress</span>
                        <span class="badge" style="background:var(--resolved-light); color:var(--resolved-dark);"><?php echo $resolvedReports; ?> resolved</span>
                        <span class="badge" style="background:var(--ignored-light); color:var(--ignored-dark);"><?php echo $ignoredReports; ?> ignored</span>
                    </div>
                </div>
                <div class="card-body">
                    <!-- Search Bar -->
                    <form method="GET" action="manage_reports.php" class="search-form">
                        <input type="hidden" name="filter" value="<?php echo htmlspecialchars($filter); ?>">
                        <input type="text" name="search" class="form-control" placeholder="Search by name, category, or description..." value="<?php echo htmlspecialchars($search); ?>">
                        <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i></button>
                        <?php if (!empty($search)): ?>
                            <a href="manage_reports.php?filter=<?php echo htmlspecialchars($filter); ?>" class="btn btn-outline-secondary">Clear</a>
                        <?php endif; ?>
                    </form>

                    <!-- Filter Buttons -->
                    <div class="filter-group">
                        <a href="manage_reports.php?filter=active" class="filter-btn <?php echo isFilterActive('active', $filter); ?>">
                            <i class="fas fa-eye"></i> Active
                            <span class="badge bg-secondary bg-opacity-25"><?php echo $pendingReports + $inProgressReports; ?></span>
                        </a>
                        <a href="manage_reports.php?filter=new" class="filter-btn <?php echo isFilterActive('new', $filter); ?>">
                            <i class="fas fa-star"></i> New
                            <span class="badge bg-secondary bg-opacity-25"><?php echo $newReports; ?></span>
                        </a>
                        <a href="manage_reports.php?filter=pending" class="filter-btn <?php echo isFilterActive('pending', $filter); ?>">
                            <i class="fas fa-clock"></i> Pending
                            <span class="badge bg-secondary bg-opacity-25"><?php echo $pendingReports; ?></span>
                        </a>
                        <a href="manage_reports.php?filter=in_progress" class="filter-btn <?php echo isFilterActive('in_progress', $filter); ?>">
                            <i class="fas fa-spinner"></i> In Progress
                            <span class="badge bg-secondary bg-opacity-25"><?php echo $inProgressReports; ?></span>
                        </a>
                        <a href="manage_reports.php?filter=resolved" class="filter-btn <?php echo isFilterActive('resolved', $filter); ?>">
                            <i class="fas fa-check-circle"></i> Resolved
                            <span class="badge bg-secondary bg-opacity-25"><?php echo $resolvedReports; ?></span>
                        </a>
                        <a href="manage_reports.php?filter=ignored" class="filter-btn <?php echo isFilterActive('ignored', $filter); ?>">
                            <i class="fas fa-eye-slash"></i> Ignored
                            <span class="badge bg-secondary bg-opacity-25"><?php echo $ignoredReports; ?></span>
                        </a>
                        <a href="manage_reports.php?filter=all" class="filter-btn <?php echo isFilterActive('all', $filter); ?>">
                            <i class="fas fa-list"></i> All
                            <span class="badge bg-secondary bg-opacity-25"><?php echo $totalReports; ?></span>
                        </a>
                    </div>

                    <?php if (empty($reports)): ?>
                        <div class="empty-state text-center">
                            <i class="fas fa-inbox"></i>
                            <h5>No Reports Found</h5>
                            <p>No reports match your current filter. Try changing the filter or search term.</p>
                            <a href="manage_reports.php?filter=active" class="btn btn-primary btn-sm">View Active Reports</a>
                        </div>
                    <?php else: ?>
                        <div class="row g-3">
                            <?php foreach ($reports as $report): ?>
                                <?php 
                                    $statusClass = 'status-' . strtolower($report['status']);
                                ?>
                                <div class="col-lg-6 col-xl-4">
                                    <div class="report-card <?php echo $statusClass; ?>">
                                        <!-- Card Header -->
                                        <div class="card-header">
                                            <div class="report-filer">
                                                <div class="avatar">
                                                    <?php echo strtoupper(substr($report['filer_name'], 0, 1)); ?>
                                                </div>
                                                <div>
                                                    <div class="filer-name"><?php echo htmlspecialchars($report['filer_name']); ?></div>
                                                    <div class="filer-email"><?php echo htmlspecialchars($report['filer_email']); ?></div>
                                                </div>
                                            </div>
                                            <span class="status-badge <?php echo $statusClass; ?>">
                                                <?php echo htmlspecialchars($report['status']); ?>
                                            </span>
                                        </div>
                                        
                                        <!-- Card Body -->
                                        <div class="card-body">
                                            <div class="report-category">
                                                <i class="fas fa-tag me-1"></i> <?php echo htmlspecialchars($report['category']); ?>
                                            </div>
                                            <div class="report-description">
                                                <?php echo htmlspecialchars($report['description']); ?>
                                            </div>
                                            <div class="report-meta">
                                                <span><i class="far fa-calendar-alt"></i> <?php echo date('M d, Y', strtotime($report['created_at'])); ?></span>
                                                <?php if ($report['file_url']): ?>
                                                    <span>
                                                        <i class="fas fa-paperclip"></i>
                                                        <a href="uploads/reports/<?php echo htmlspecialchars($report['file_url']); ?>" target="_blank" class="text-primary">File</a>
                                                    </span>
                                                <?php endif; ?>
                                                <?php if (!empty($report['admin_notes'])): ?>
                                                    <span class="text-muted" title="<?php echo htmlspecialchars($report['admin_notes']); ?>">
                                                        <i class="fas fa-sticky-note"></i> <?php echo htmlspecialchars(substr($report['admin_notes'], 0, 15)); ?>...
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        
                                        <!-- Card Footer - Actions -->
                                        <div class="card-footer">
                                            <form method="POST" action="manage_reports.php?filter=<?php echo htmlspecialchars($filter); ?><?php echo !empty($search) ? '&search=' . htmlspecialchars($search) : ''; ?>" class="report-actions">
                                                <input type="hidden" name="update_report" value="1">
                                                <input type="hidden" name="report_id" value="<?php echo $report['id']; ?>">
                                                
                                                <select name="status" class="form-select form-select-sm">
                                                    <option value="Pending" <?php echo $report['status'] === 'Pending' ? 'selected' : ''; ?>>Pending</option>
                                                    <option value="In Progress" <?php echo $report['status'] === 'In Progress' ? 'selected' : ''; ?>>In Progress</option>
                                                    <option value="Resolved" <?php echo $report['status'] === 'Resolved' ? 'selected' : ''; ?>>Resolved</option>
                                                    <option value="Ignored" <?php echo $report['status'] === 'Ignored' ? 'selected' : ''; ?>>Ignored</option>
                                                </select>
                                                
                                                <input type="text" name="admin_notes" class="form-control form-control-sm" placeholder="Note..." value="<?php echo htmlspecialchars($report['admin_notes'] ?? ''); ?>">
                                                
                                                <button type="submit" class="btn btn-primary btn-sm">
                                                    <i class="fas fa-save"></i> Update
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const backdrop = document.getElementById('sidebarBackdrop');
            sidebar.classList.toggle('show');
            backdrop.classList.toggle('show');
        }
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                document.getElementById('sidebar').classList.remove('show');
                document.getElementById('sidebarBackdrop').classList.remove('show');
            }
        });
        document.querySelectorAll('.sidebar .nav-link').forEach(link => {
            link.addEventListener('click', function() {
                if (window.innerWidth < 992) {
                    document.getElementById('sidebar').classList.remove('show');
                    document.getElementById('sidebarBackdrop').classList.remove('show');
                }
            });
        });
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/script.js"></script>
</body>
</html>