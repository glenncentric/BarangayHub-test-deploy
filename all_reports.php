<?php
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';
requireResident();

$conn = getDBConnection();
$allReports = [];
$query = "SELECT r.*, u.name as filer_name FROM reports r JOIN users u ON r.user_id = u.id ORDER BY r.created_at DESC";
$result = $conn->query($query);
while ($row = $result->fetch_assoc()) {
    $allReports[] = $row;
}
$conn->close();

$active_page = 'all_reports';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Reports - Barangay Hub</title>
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
        .card-modern { border: none; border-radius: 1rem; box-shadow: 0 4px 12px rgba(0,0,0,0.05); background: #fff; }
        .card-modern .card-header { background: transparent; border-bottom: 1px solid #e2e8f0; padding: 1rem 1.5rem; font-weight: 700; }
        .card-modern .card-body { padding: 1.5rem; }
        .table-modern thead th { font-size: 0.7rem; text-transform: uppercase; color: #64748b; font-weight: 700; border-bottom: 2px solid #e2e8f0; }
        .table-modern td { vertical-align: middle; padding: 0.75rem 1rem; border-bottom: 1px solid #f1f5f9; }
        .status-badge { display: inline-block; padding: 0.25rem 0.75rem; border-radius: 50rem; font-weight: 600; font-size: 0.7rem; text-transform: capitalize; }
        .status-pending { background: #FEF3C7; color: #92400E; }
        .status-in-progress { background: #DBEAFE; color: #1E40AF; }
        .status-resolved { background: #D1FAE5; color: #065F46; }
        .text-primary { color: #606c38 !important; }
        .description-cell { max-width: 200px; white-space: normal; word-break: break-word; }
    </style>
</head>
<body>
    <?php include 'includes/resident_sidebar.php'; ?>
    <div class="main-content">
        <?php include 'includes/resident_topnav.php'; ?>
        <div class="content-wrapper">
            <div class="card card-modern">
                <div class="card-header"><i class="fas fa-globe text-primary me-2"></i> All Reports</div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-modern mb-0">
                            <thead>
                                <tr>
                                    <th>Filer</th>
                                    <th>Category</th>
                                    <th class="description-cell">Description</th>
                                    <th>Status</th>
                                    <th>Date Filed</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($allReports as $report): ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars($report['filer_name']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($report['category']); ?></td>
                                        <td class="description-cell"><?php echo htmlspecialchars(substr($report['description'], 0, 80)); ?>...</td>
                                        <td><span class="status-badge status-<?php echo strtolower($report['status']); ?>"><?php echo htmlspecialchars($report['status']); ?></span></td>
                                        <td><?php echo date('M d, Y', strtotime($report['created_at'])); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/script.js"></script>
</body>
</html>