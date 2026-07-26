<?php
// =============================================
// FILE: manage_documents.php
// Admin - Document Requests Management
// =============================================
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

requireAdmin();

$conn = getDBConnection();
$success_message = '';
$error_message = '';

// Handle AJAX status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_document_status'])) {
    header('Content-Type: application/json');
    $doc_id = (int) $_POST['doc_id'];
    $status = sanitizeInput($_POST['status']);
    $admin_notes = sanitizeInput($_POST['admin_notes'] ?? '');

    // Fetch user email and document details
    $stmt = $conn->prepare("SELECT dr.*, u.email, u.name FROM document_requests dr JOIN users u ON dr.user_id = u.id WHERE dr.id = ?");
    $stmt->bind_param("i", $doc_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $doc = $result->fetch_assoc();
    $stmt->close();

    if (!$doc) {
        echo json_encode(['success' => false, 'error' => 'Request not found.']);
        exit;
    }

    $old_status = $doc['status'];
    $stmt = $conn->prepare("UPDATE document_requests SET status = ?, admin_notes = ? WHERE id = ?");
    $stmt->bind_param("ssi", $status, $admin_notes, $doc_id);
    if ($stmt->execute()) {
        // Send email notification if status changed
        if ($status !== $old_status) {
            $subject = "Barangay Hub - Document Request Update";
            $message = "
                <h2>Document Request Update</h2>
                <p>Dear {$doc['name']},</p>
                <p>Your request for <strong>{$doc['document_type']}</strong> has been updated.</p>
                <p><strong>New Status:</strong> $status</p>
                <p><strong>Admin Notes:</strong> " . ($admin_notes ?: 'None') . "</p>
                <p>Thank you,<br>Barangay Hub Team</p>
            ";
            sendEmail($doc['email'], $subject, $message);
        }
        echo json_encode(['success' => true, 'message' => 'Request updated successfully!']);
    } else {
        echo json_encode(['success' => false, 'error' => 'Failed to update request.']);
    }
    $stmt->close();
    $conn->close();
    exit;
}

// Fetch all document requests with resident names
$docRequests = [];
$query = "SELECT dr.*, u.name as resident_name, u.email as resident_email 
          FROM document_requests dr 
          JOIN users u ON dr.user_id = u.id 
          ORDER BY dr.requested_at DESC";
$result = $conn->query($query);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $docRequests[] = $row;
    }
}
$conn->close();

$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Barangay Hub - Manage Documents</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        /* ===== GLOBAL ===== */
        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #fefae0;
        }

        /* ===== SIDEBAR ===== */
        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            bottom: 0;
            width: 260px;
            background: #283618;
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
            background: #606c38;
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

        /* ===== MAIN CONTENT ===== */
        .main-content {
            margin-left: 260px;
            min-height: 100vh;
            background: #fefae0;
        }

        /* ===== TOP NAVBAR ===== */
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

        /* ===== TABLE STYLING ===== */
        .table-modern {
            border-collapse: collapse;
            width: 100%;
            background: #fff;
            border-radius: 0.75rem;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
        }
        .table-modern thead {
            background: #283618;
            color: #fff;
        }
        .table-modern thead th {
            padding: 0.75rem 1rem;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.7rem;
            letter-spacing: 0.5px;
            border-bottom: none;
        }
        .table-modern tbody tr {
            border-bottom: 1px solid #f1f5f9;
            transition: background 0.15s;
        }
        .table-modern tbody tr:nth-child(even) {
            background: #f8fafc;
        }
        .table-modern tbody tr:hover {
            background: #f4f7ef;
        }
        .table-modern tbody td {
            padding: 0.75rem 1rem;
            vertical-align: middle;
            color: #283618;
            font-size: 0.9rem;
        }

        /* ===== STATUS BADGES ===== */
        .status-badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 50rem;
            font-weight: 600;
            font-size: 0.7rem;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }
        .status-pending {
            background: #fef3c7;
            color: #92400e;
        }
        .status-approved {
            background: #d1fae5;
            color: #065f46;
        }
        .status-denied {
            background: #fee2e2;
            color: #991b1b;
        }

        /* ===== MODAL ===== */
        .modal-content {
            border-radius: 1.25rem;
            border: none;
            box-shadow: 0 40px 80px rgba(0,0,0,0.15);
        }
        .modal-header {
            border-bottom: 1px solid #f1f5f9;
            padding: 1.25rem 1.5rem;
            background: #f4f7ef;
            border-radius: 1.25rem 1.25rem 0 0;
        }
        .modal-header .modal-title {
            font-weight: 700;
            color: #283618;
        }
        .modal-header .modal-title i { color: #606c38; }
        .modal-body { padding: 1.5rem; }
        .modal-footer {
            border-top: 1px solid #f1f5f9;
            padding: 1rem 1.5rem;
        }

        /* Avatar in modal */
        .avatar-lg {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: #e8eddd;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.5rem;
            font-weight: 700;
            color: #606c38;
            margin: 0 auto 0.5rem;
        }

        /* Detail grid */
        .detail-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0.5rem 1.5rem;
        }
        .detail-grid .label {
            font-weight: 600;
            color: #6b5e4a;
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }
        .detail-grid .value {
            color: #283618;
            font-weight: 500;
            word-break: break-word;
        }

        /* ===== SUCCESS MODAL ===== */
        .success-check {
            display: flex;
            justify-content: center;
            align-items: center;
            margin-bottom: 1rem;
        }
        .success-check .circle {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: #d1fae5;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .success-check .circle i {
            font-size: 3rem;
            color: #065f46;
        }
        .success-text {
            font-size: 1.3rem;
            font-weight: 700;
            color: #283618;
            text-align: center;
        }
        .success-sub {
            color: #6b5e4a;
            text-align: center;
        }

        /* ===== MOBILE ===== */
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

        /* Override Bootstrap primary */
        .btn-primary {
            background-color: #606c38;
            border-color: #606c38;
        }
        .btn-primary:hover {
            background-color: #283618;
            border-color: #283618;
        }
        .btn-success {
            background-color: #198754;
            border-color: #198754;
        }
        .btn-success:hover {
            background-color: #157347;
            border-color: #157347;
        }
        .text-primary { color: #606c38 !important; }
        .badge.bg-primary { background-color: #606c38 !important; }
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
                <a href="manage_reports.php" class="nav-link">
                    <i class="fas fa-clipboard-list"></i> Manage Reports
                </a>
            </li>
            <li class="nav-item">
                <a href="manage_documents.php" class="nav-link active">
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
        <nav class="top-navbar d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center gap-3">
                <button class="sidebar-toggle" onclick="toggleSidebar()">
                    <i class="fas fa-bars"></i>
                </button>
                <div>
                    <h5 class="mb-0 fw-bold">Manage Documents</h5>
                    <small class="text-muted">Review and process resident document requests</small>
                </div>
            </div>
            <span class="badge bg-primary bg-opacity-10 text-primary d-none d-sm-inline-block">
                <i class="fas fa-key me-1"></i> Barangay Admin
            </span>
        </nav>

        <div class="content-wrapper">
            <!-- Alert placeholder -->
            <div id="alertContainer"></div>

            <!-- Table -->
            <div class="table-responsive">
                <table class="table-modern">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Resident Name</th>
                            <th>Document Type</th>
                            <th>Purpose</th>
                            <th>Status</th>
                            <th>Date Requested</th>
                            <th style="width: 120px;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($docRequests)): ?>
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">No document requests yet.</td>
                            </tr>
                        <?php else: ?>
                            <?php $i = 1; foreach ($docRequests as $doc): ?>
                                <tr id="row-<?php echo $doc['id']; ?>">
                                    <td><?php echo $i++; ?></td>
                                    <td><strong><?php echo htmlspecialchars($doc['resident_name']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($doc['document_type']); ?></td>
                                    <td><?php echo htmlspecialchars($doc['purpose'] ?: '—'); ?></td>
                                    <td>
                                        <span class="status-badge status-<?php echo strtolower($doc['status']); ?>">
                                            <?php echo htmlspecialchars($doc['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('M d, Y', strtotime($doc['requested_at'])); ?></td>
                                    <td>
                                        <button class="btn btn-sm btn-outline-primary view-btn" 
                                                data-id="<?php echo $doc['id']; ?>"
                                                data-name="<?php echo htmlspecialchars($doc['resident_name']); ?>"
                                                data-type="<?php echo htmlspecialchars($doc['document_type']); ?>"
                                                data-purpose="<?php echo htmlspecialchars($doc['purpose'] ?: '—'); ?>"
                                                data-status="<?php echo htmlspecialchars($doc['status']); ?>"
                                                data-date="<?php echo date('M d, Y', strtotime($doc['requested_at'])); ?>"
                                                data-notes="<?php echo htmlspecialchars($doc['admin_notes'] ?? ''); ?>"
                                                data-email="<?php echo htmlspecialchars($doc['resident_email']); ?>"
                                                onclick="openDetailModal(this)">
                                            <i class="fas fa-eye"></i> View
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- ===== DETAIL MODAL ===== -->
    <div class="modal fade" id="detailModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-user-check me-2"></i>Request Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="text-center">
                        <div class="avatar-lg" id="modalAvatar">JD</div>
                        <h5 id="modalResidentName" class="fw-bold">Juan Dela Cruz</h5>
                        <p class="text-muted" id="modalResidentEmail">juan@example.com</p>
                    </div>
                    <hr>
                    <div class="detail-grid">
                        <div><span class="label">Document Type</span><br><span class="value" id="modalDocType">—</span></div>
                        <div><span class="label">Purpose</span><br><span class="value" id="modalPurpose">—</span></div>
                        <div><span class="label">Status</span><br><span class="value" id="modalStatus">—</span></div>
                        <div><span class="label">Date Requested</span><br><span class="value" id="modalDate">—</span></div>
                        <div style="grid-column: span 2;">
                            <span class="label">Admin Notes</span><br>
                            <textarea class="form-control" id="modalAdminNotes" rows="2" placeholder="Add notes..."></textarea>
                        </div>
                    </div>
                    <input type="hidden" id="modalDocId" value="">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-success" id="approveBtn"><i class="fas fa-check me-1"></i>Approve</button>
                    <button type="button" class="btn btn-danger" id="denyBtn"><i class="fas fa-times me-1"></i>Deny</button>
                </div>
            </div>
        </div>
    </div>

    <!-- ===== SUCCESS MODAL ===== -->
    <div class="modal fade" id="successModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content">
                <div class="modal-body text-center py-4">
                    <div class="success-check">
                        <div class="circle"><i class="fas fa-check"></i></div>
                    </div>
                    <div class="success-text" id="successText">Request approved successfully.</div>
                    <p class="success-sub" id="successSub">The resident will be notified.</p>
                </div>
                <div class="modal-footer border-0 justify-content-center">
                    <button type="button" class="btn btn-primary" data-bs-dismiss="modal">OK</button>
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

        // ---- Open Detail Modal ----
        function openDetailModal(btn) {
            const id = btn.dataset.id;
            const name = btn.dataset.name;
            const type = btn.dataset.type;
            const purpose = btn.dataset.purpose;
            const status = btn.dataset.status;
            const date = btn.dataset.date;
            const notes = btn.dataset.notes;
            const email = btn.dataset.email;

            document.getElementById('modalDocId').value = id;
            document.getElementById('modalResidentName').textContent = name;
            document.getElementById('modalResidentEmail').textContent = email;
            document.getElementById('modalDocType').textContent = type;
            document.getElementById('modalPurpose').textContent = purpose;
            document.getElementById('modalStatus').textContent = status;
            document.getElementById('modalDate').textContent = date;
            document.getElementById('modalAdminNotes').value = notes;

            // Avatar initials
            const initials = name.split(' ').map(w => w[0]).join('').substring(0, 2).toUpperCase();
            document.getElementById('modalAvatar').textContent = initials;

            // Show appropriate buttons based on status
            const approveBtn = document.getElementById('approveBtn');
            const denyBtn = document.getElementById('denyBtn');
            if (status === 'Approved' || status === 'Denied') {
                approveBtn.disabled = true;
                denyBtn.disabled = true;
                approveBtn.style.opacity = '0.6';
                denyBtn.style.opacity = '0.6';
            } else {
                approveBtn.disabled = false;
                denyBtn.disabled = false;
                approveBtn.style.opacity = '1';
                denyBtn.style.opacity = '1';
            }

            const modal = new bootstrap.Modal(document.getElementById('detailModal'));
            modal.show();
        }

        // ---- Approve & Deny ----
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('approveBtn').addEventListener('click', function() {
                updateStatus('Approved');
            });

            document.getElementById('denyBtn').addEventListener('click', function() {
                updateStatus('Denied');
            });
        });

        function updateStatus(newStatus) {
            const docId = document.getElementById('modalDocId').value;
            const adminNotes = document.getElementById('modalAdminNotes').value;

            // Show loading state on buttons
            const approveBtn = document.getElementById('approveBtn');
            const denyBtn = document.getElementById('denyBtn');
            approveBtn.disabled = true;
            denyBtn.disabled = true;
            approveBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
            denyBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';

            fetch('manage_documents.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({
                    'update_document_status': 1,
                    'doc_id': docId,
                    'status': newStatus,
                    'admin_notes': adminNotes
                })
            })
            .then(response => response.json())
            .then(data => {
                // Restore buttons
                approveBtn.innerHTML = '<i class="fas fa-check me-1"></i>Approve';
                denyBtn.innerHTML = '<i class="fas fa-times me-1"></i>Deny';
                approveBtn.disabled = false;
                denyBtn.disabled = false;

                if (data.success) {
                    // Close detail modal
                    bootstrap.Modal.getInstance(document.getElementById('detailModal')).hide();
                    // Show success modal
                    const docType = document.getElementById('modalDocType').textContent;
                    document.getElementById('successText').textContent = `${docType} request ${newStatus.toLowerCase()} successfully.`;
                    document.getElementById('successSub').textContent = 'The resident will be notified.';
                    const successModal = new bootstrap.Modal(document.getElementById('successModal'));
                    successModal.show();
                    // Update table row status
                    const row = document.getElementById('row-' + docId);
                    if (row) {
                        const statusCell = row.querySelector('td:nth-child(5)');
                        const badge = statusCell.querySelector('.status-badge');
                        badge.className = 'status-badge status-' + newStatus.toLowerCase();
                        badge.textContent = newStatus;
                    }
                } else {
                    alert(data.error || 'Update failed.');
                }
            })
            .catch(err => {
                approveBtn.innerHTML = '<i class="fas fa-check me-1"></i>Approve';
                denyBtn.innerHTML = '<i class="fas fa-times me-1"></i>Deny';
                approveBtn.disabled = false;
                denyBtn.disabled = false;
                alert('Network error. Please try again.');
            });
        }
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/script.js"></script>
</body>
</html>