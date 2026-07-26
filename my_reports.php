<?php
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';
requireResident();

$user_id = $_SESSION['user_id'];
$conn = getDBConnection();
$myDocRequests = [];
$stmt = $conn->prepare("SELECT * FROM document_requests WHERE user_id = ? ORDER BY requested_at DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $myDocRequests[] = $row;
}
$stmt->close();
$conn->close();

$active_page = 'my_reports';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Requests - Barangay Hub</title>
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
        .status-pending { background: #fef3c7; color: #92400e; }
        .status-approved { background: #d1fae5; color: #065f46; }
        .status-denied { background: #fee2e2; color: #991b1b; }
        .text-primary { color: #606c38 !important; }
        .btn-pdf {
            background: #dc3545;
            color: #fff;
            border-radius: 50px;
            padding: 0.25rem 0.9rem;
            font-size: 0.75rem;
            border: none;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            text-decoration: none;
        }
        .btn-pdf:hover {
            background: #b02a37;
            color: #fff;
            transform: translateY(-1px);
            box-shadow: 0 2px 8px rgba(220, 53, 69, 0.3);
        }
        .action-disabled {
            color: #94a3b8;
            font-size: 0.75rem;
        }
    </style>
</head>
<body>
    <?php include 'includes/resident_sidebar.php'; ?>
    <div class="main-content">
        <?php include 'includes/resident_topnav.php'; ?>
        <div class="content-wrapper">
            <div class="card card-modern">
                <div class="card-header"><i class="fas fa-folder-open text-primary me-2"></i> My Document Requests</div>
                <div class="card-body p-0">
                    <?php if (empty($myDocRequests)): ?>
                        <p class="text-muted text-center py-3">You haven't requested any documents yet.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-modern mb-0">
                                <thead>
                                    <tr>
                                        <th>Document Type</th>
                                        <th>Purpose</th>
                                        <th>Status</th>
                                        <th>Admin Notes</th>
                                        <th>Requested</th>
                                        <th style="width: 100px;">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($myDocRequests as $doc): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($doc['document_type']); ?></td>
                                            <td><?php echo htmlspecialchars($doc['purpose'] ?? '—'); ?></td>
                                            <td>
                                                <span class="status-badge status-<?php echo strtolower($doc['status']); ?>">
                                                    <?php echo htmlspecialchars($doc['status']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo htmlspecialchars($doc['admin_notes'] ?? 'No notes yet'); ?></td>
                                            <td><?php echo date('M d, Y', strtotime($doc['requested_at'])); ?></td>
                                            <td>
                                                <?php if ($doc['status'] === 'Approved'): ?>
                                                    <button class="btn-pdf" onclick="viewDocument(<?php echo $doc['id']; ?>)">
                                                        <i class="fas fa-file-pdf"></i> PDF
                                                    </button>
                                                <?php else: ?>
                                                    <span class="action-disabled">—</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
        function viewDocument(id) {
            window.open(`view_document.php?id=${id}`, '_blank');
        }
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/script.js"></script>
</body>
</html>