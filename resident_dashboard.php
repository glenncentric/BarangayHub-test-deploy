<?php
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';
requireResident();

$conn = getDBConnection();
$user_id = $_SESSION['user_id'];

// stats
$totalReports = 0;
$pendingReports = 0;
$resolvedReports = 0;
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM reports WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
if ($row = $result->fetch_assoc()) $totalReports = $row['count'];
$stmt->close();

$stmt = $conn->prepare("SELECT COUNT(*) as count FROM reports WHERE user_id = ? AND status = 'Pending'");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
if ($row = $result->fetch_assoc()) $pendingReports = $row['count'];
$stmt->close();

$stmt = $conn->prepare("SELECT COUNT(*) as count FROM reports WHERE user_id = ? AND status = 'Resolved'");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
if ($row = $result->fetch_assoc()) $resolvedReports = $row['count'];
$stmt->close();

// announcements
$announcements = [];
$result = $conn->query("SELECT * FROM announcements WHERE is_active = TRUE ORDER BY date DESC LIMIT 5");
while ($row = $result->fetch_assoc()) {
    $announcements[] = $row;
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Resident Dashboard - Barangay Hub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <style>
        body { background: #fefae0; }
        .main-content { margin-left: 260px; min-height: 100vh; background: #fefae0; }
        @media (max-width: 991.98px) { .main-content { margin-left: 0; } }
        .content-wrapper { padding: 1.5rem 2rem; }
        @media (max-width: 768px) { .content-wrapper { padding: 1rem; } }
        .stat-card { border: none; border-radius: 1rem; padding: 1.5rem; color: #fff; transition: transform 0.3s ease, box-shadow 0.3s ease; }
        .stat-card:hover { transform: translateY(-4px); box-shadow: 0 12px 24px rgba(0,0,0,0.12); }
        .stat-card .stat-icon { font-size: 2.5rem; opacity: 0.3; }
        .stat-card h6 { font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.5px; opacity: 0.8; }
        .stat-card h2 { font-weight: 800; font-size: 1.75rem; margin: 0; }
        .bg-gradient-primary { background: linear-gradient(135deg, #606c38, #283618); }
        .bg-gradient-warning { background: linear-gradient(135deg, #dda15e, #bc6c25); }
        .bg-gradient-success { background: linear-gradient(135deg, #606c38, #3e4a26); }
        .card-modern { border: none; border-radius: 1rem; box-shadow: 0 4px 12px rgba(0,0,0,0.05); background: #fff; }
        .card-modern .card-header { background: transparent; border-bottom: 1px solid #e2e8f0; padding: 1rem 1.5rem; font-weight: 700; }
        .card-modern .card-body { padding: 1.5rem; }
        .quick-link { display: flex; align-items: center; gap: 1rem; padding: 1.25rem; border-radius: 1rem; background: #fefae0; border: 2px solid #e2e8f0; transition: all 0.3s ease; text-decoration: none; color: #283618; }
        .quick-link:hover { border-color: #606c38; background: #f4f7ef; transform: translateY(-2px); box-shadow: 0 8px 20px rgba(0,0,0,0.06); }
        .quick-link i { font-size: 2rem; color: #606c38; width: 3rem; text-align: center; }
        .quick-link .link-title { font-weight: 600; }
        .quick-link .link-desc { font-size: 0.8rem; color: #6b5e4a; }
        .announcement-card { border: none; border-radius: 1rem; box-shadow: 0 4px 12px rgba(0,0,0,0.05); transition: transform 0.3s ease; height: 100%; }
        .announcement-card:hover { transform: translateY(-4px); box-shadow: 0 8px 24px rgba(0,0,0,0.08); }
        .announcement-media { height: 140px; border-radius: 1rem 1rem 0 0; background-size: cover; background-position: center; background-color: #e9ecef; }
        .btn-primary { background-color: #606c38; border-color: #606c38; }
        .btn-primary:hover { background-color: #283618; border-color: #283618; }
        .text-primary { color: #606c38 !important; }
        .status-badge { display: inline-block; padding: 0.25rem 0.75rem; border-radius: 50rem; font-weight: 600; font-size: 0.7rem; text-transform: capitalize; }
        .status-pending { background: #FEF3C7; color: #92400E; }
        .status-in-progress { background: #DBEAFE; color: #1E40AF; }
        .status-resolved { background: #D1FAE5; color: #065F46; }
    </style>
</head>
<body>
    <!-- SIDEBAR -->
    <div class="sidebar-backdrop" id="sidebarBackdrop" onclick="toggleSidebar()"></div>
    <nav class="sidebar d-flex flex-column" id="sidebar">
        <a href="resident_dashboard.php" class="sidebar-brand">
            <i class="fas fa-landmark"></i> Barangay U.P
        </a>
        <ul class="nav flex-column flex-grow-1">
            <li class="nav-item">
                <a href="resident_dashboard.php" class="nav-link active">
                    <i class="fas fa-tachometer-alt"></i> Dashboard
                </a>
            </li>
            <li class="nav-item">
                <a href="file_report.php" class="nav-link">
                    <i class="fas fa-file-alt"></i> File Report
                </a>
            </li>
            <li class="nav-item">
                <a href="my_reports.php" class="nav-link">
                    <i class="fas fa-list-ul"></i> My Reports
                </a>
            </li>
            <li class="nav-item">
                <a href="all_reports.php" class="nav-link">
                    <i class="fas fa-globe"></i> All Reports
                </a>
            </li>
            <li class="nav-item">
                <a href="request_document.php" class="nav-link">
                    <i class="fas fa-file-signature"></i> Process Document
                </a>
            </li>
            <li class="nav-item">
                <a href="my_requests.php" class="nav-link">
                    <i class="fas fa-folder-open"></i> My Request
                </a>
            </li>
        </ul>
        <div class="sidebar-user">
            <a href="profile.php" class="profile-link">
                <div class="d-flex align-items-center gap-2">
                    <i class="fas fa-user-circle fs-3"></i>
                    <div>
                        <div class="name"><?php echo htmlspecialchars($_SESSION['name']); ?></div>
                        <div class="role">Resident</div>
                    </div>
                </div>
            </a>
            <a href="logout.php" class="nav-link logout mt-2" onclick="return confirm('Are you sure you want to logout?')">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>
    </nav>

    <!-- MAIN CONTENT -->
    <div class="main-content">
        <nav class="top-navbar d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center gap-3">
                <button class="sidebar-toggle" onclick="toggleSidebar()">
                    <i class="fas fa-bars"></i>
                </button>
                <div>
                    <h5 class="mb-0 fw-bold">Dashboard</h5>
                    <small class="text-muted">Overview of your activity</small>
                </div>
            </div>
            <span class="badge bg-success bg-opacity-10 text-success d-none d-sm-inline-block">
                <i class="fas fa-home me-1"></i> Resident
            </span>
        </nav>

        <div class="content-wrapper">
            <!-- Stats -->
            <div class="row g-4 mb-4">
                <div class="col-lg-4 col-md-6">
                    <div class="stat-card bg-gradient-primary">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <h6>Total Reports</h6>
                                <h2><?= $totalReports ?></h2>
                            </div>
                            <i class="fas fa-clipboard-list stat-icon"></i>
                        </div>
                        <div class="mt-2">
                            <span class="badge bg-white bg-opacity-25 text-white rounded-pill px-3 py-2">
                                <i class="fas fa-arrow-up me-1"></i> All time
                            </span>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4 col-md-6">
                    <div class="stat-card bg-gradient-warning">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <h6>Pending Reports</h6>
                                <h2><?= $pendingReports ?></h2>
                            </div>
                            <i class="fas fa-clock stat-icon"></i>
                        </div>
                        <div class="mt-2">
                            <span class="badge bg-white bg-opacity-25 text-white rounded-pill px-3 py-2">
                                <i class="fas fa-hourglass-half me-1"></i> Awaiting response
                            </span>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4 col-md-6">
                    <div class="stat-card bg-gradient-success">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <h6>Resolved Reports</h6>
                                <h2><?= $resolvedReports ?></h2>
                            </div>
                            <i class="fas fa-check-circle stat-icon"></i>
                        </div>
                        <div class="mt-2">
                            <span class="badge bg-white bg-opacity-25 text-white rounded-pill px-3 py-2">
                                <i class="fas fa-check me-1"></i> Completed
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Links -->
            <div class="row g-4 mb-4">
                <div class="col-md-4">
                    <a href="file_report.php" class="quick-link">
                        <i class="fas fa-file-alt"></i>
                        <div>
                            <div class="link-title">File Report</div>
                            <div class="link-desc">Submit a new report or complaint</div>
                        </div>
                        <i class="fas fa-chevron-right ms-auto text-muted"></i>
                    </a>
                </div>
                <div class="col-md-4">
                    <a href="my_reports.php" class="quick-link">
                        <i class="fas fa-list-ul"></i>
                        <div>
                            <div class="link-title">My Reports</div>
                            <div class="link-desc">View your submitted reports</div>
                        </div>
                        <i class="fas fa-chevron-right ms-auto text-muted"></i>
                    </a>
                </div>
                <div class="col-md-4">
                    <a href="all_reports.php" class="quick-link">
                        <i class="fas fa-globe"></i>
                        <div>
                            <div class="link-title">All Reports</div>
                            <div class="link-desc">See all public reports</div>
                        </div>
                        <i class="fas fa-chevron-right ms-auto text-muted"></i>
                    </a>
                </div>
                <div class="col-md-4">
                    <a href="request_document.php" class="quick-link">
                        <i class="fas fa-file-signature"></i>
                        <div>
                            <div class="link-title">Request Document</div>
                            <div class="link-desc">Request barangay documents</div>
                        </div>
                        <i class="fas fa-chevron-right ms-auto text-muted"></i>
                    </a>
                </div>
                <div class="col-md-4">
                    <a href="my_requests.php" class="quick-link">
                        <i class="fas fa-folder-open"></i>
                        <div>
                            <div class="link-title">My Request</div>
                            <div class="link-desc">Write your Request</div>
                        </div>
                        <i class="fas fa-chevron-right ms-auto text-muted"></i>
                    </a>
                </div>
            </div>

            <!-- Latest Announcements -->
            <div class="card card-modern">
                <div class="card-header">
                    <i class="fas fa-bullhorn text-primary me-2"></i> Latest Announcements
                </div>
                <div class="card-body">
                    <?php if (empty($announcements)): ?>
                        <p class="text-muted text-center py-3">No announcements at the moment. Check back later!</p>
                    <?php else: ?>
                        <div class="row row-cols-1 row-cols-md-2 row-cols-lg-4 g-4">
                            <?php foreach ($announcements as $announcement): ?>
                                <div class="col">
                                    <div class="card announcement-card">
                                        <div class="announcement-media category-<?php echo preg_replace('/[^a-z0-9]+/', '-', strtolower($announcement['category'])); ?>"></div>
                                        <div class="card-body">
                                            <span class="badge bg-primary bg-opacity-10 text-primary mb-2"><?php echo htmlspecialchars($announcement['category']); ?></span>
                                            <h6 class="card-title fw-bold"><?php echo htmlspecialchars($announcement['title']); ?></h6>
                                            <p class="card-text text-muted small"><i class="far fa-calendar-alt me-1"></i><?php echo date('F d, Y', strtotime($announcement['date'])); ?></p>
                                            <p class="card-text small"><?php echo htmlspecialchars(substr($announcement['description'], 0, 80)) . '...'; ?></p>
                                            <button class="btn btn-link p-0 text-primary" onclick="openModal(<?php echo $announcement['id']; ?>)">Read More <i class="fas fa-arrow-right ms-1"></i></button>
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

    <!-- MODAL (same as before) -->
    <div class="modal fade" id="announcementModal" tabindex="-1" aria-labelledby="announcementModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalTitle">Announcement</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p id="modalCategory" class="text-primary fw-semibold"></p>
                    <p id="modalDate" class="text-muted small"></p>
                    <p id="modalDescription"></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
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

        function openModal(id) {
            // same as before – fetch and display
            const modal = new bootstrap.Modal(document.getElementById('announcementModal'));
            fetch(`get_announcement.php?id=${id}`)
                .then(response => response.json())
                .then(data => {
                    if (data) {
                        document.getElementById('modalTitle').textContent = data.title;
                        document.getElementById('modalCategory').textContent = '📌 ' + data.category;
                        document.getElementById('modalDate').textContent = '📅 ' + new Date(data.date).toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric' });
                        document.getElementById('modalDescription').textContent = data.description;
                        modal.show();
                    }
                })
                .catch(() => alert('Could not load announcement details.'));
        }
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/script.js"></script>
</body>
</html>