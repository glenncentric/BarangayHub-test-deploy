<?php
// =============================================
// FILE: admin_dashboard.php
// Admin Dashboard - Announcements + Document Management
// =============================================
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

requireAdmin();

$conn = getDBConnection();
$success_message = '';
$error_message = '';

// Get current page/section from URL
$section = isset($_GET['section']) ? sanitizeInput($_GET['section']) : 'dashboard';

// ============================================
// HANDLE ANNOUNCEMENT ACTIONS (unchanged)
// ============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_announcement'])) {
    $title = sanitizeInput($_POST['title']);
    $category = sanitizeInput($_POST['category']);
    $description = sanitizeInput($_POST['description']);
    $date = sanitizeInput($_POST['date']);
    $image_url = '';

    if (isset($_FILES['announcement_image']) && $_FILES['announcement_image']['error'] !== UPLOAD_ERR_NO_FILE) {
        $uploadResult = uploadImageFile($_FILES['announcement_image']);
        if ($uploadResult['success']) {
            $image_url = $uploadResult['filename'];
        } else {
            $error_message = $uploadResult['error'];
        }
    } elseif (!empty($_POST['pasted_image_url'])) {
        $image_url = sanitizeInput($_POST['pasted_image_url']);
    }

    if (empty($title) || empty($category) || empty($description) || empty($date)) {
        $error_message = 'All fields are required.';
    } elseif (!$error_message) {
        $stmt = $conn->prepare("INSERT INTO announcements (title, category, description, image_url, date) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssss", $title, $category, $description, $image_url, $date);
        if ($stmt->execute()) {
            $success_message = 'Announcement created successfully!';
        } else {
            $error_message = 'Failed to create announcement.';
        }
        $stmt->close();
    }
}

// Toggle announcement status
if (isset($_GET['toggle']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $stmt = $conn->prepare("SELECT is_active FROM announcements WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $newStatus = $row['is_active'] ? 0 : 1;
        $stmt2 = $conn->prepare("UPDATE announcements SET is_active = ? WHERE id = ?");
        $stmt2->bind_param("ii", $newStatus, $id);
        if ($stmt2->execute()) {
            $success_message = 'Announcement status updated!';
        }
        $stmt2->close();
    }
    $stmt->close();
    header('Location: admin_dashboard.php?section=announcements');
    exit();
}

// Delete announcement
if (isset($_GET['delete']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $stmt = $conn->prepare("SELECT image_url FROM announcements WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc() && !empty($row['image_url'])) {
        $filePath = __DIR__ . '/uploads/announcements/' . $row['image_url'];
        if (file_exists($filePath)) {
            @unlink($filePath);
        }
    }
    $stmt->close();

    $stmt = $conn->prepare("DELETE FROM announcements WHERE id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        $success_message = 'Announcement deleted successfully!';
    } else {
        $error_message = 'Failed to delete announcement.';
    }
    $stmt->close();
    header('Location: admin_dashboard.php?section=announcements');
    exit();
}

// ============================================
// HANDLE DOCUMENT REQUEST ACTIONS
// ============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_document'])) {
    $doc_id = (int)$_POST['doc_id'];
    $status = sanitizeInput($_POST['status']);
    $admin_notes = sanitizeInput($_POST['admin_notes']);

    // Fetch user email and document details before updating
    $stmt = $conn->prepare("SELECT dr.*, u.email, u.name FROM document_requests dr JOIN users u ON dr.user_id = u.id WHERE dr.id = ?");
    $stmt->bind_param("i", $doc_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $doc = $result->fetch_assoc();
    $stmt->close();

    if ($doc) {
        $old_status = $doc['status'];
        $stmt = $conn->prepare("UPDATE document_requests SET status = ?, admin_notes = ? WHERE id = ?");
        $stmt->bind_param("ssi", $status, $admin_notes, $doc_id);
        if ($stmt->execute()) {
            $success_message = 'Document request updated!';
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
        } else {
            $error_message = 'Failed to update document request.';
        }
        $stmt->close();
    } else {
        $error_message = 'Document request not found.';
    }
}

// ============================================
// GET STATISTICS
// ============================================
$totalReports = 0;
$pendingReports = 0;
$totalAnnouncements = 0;
$activeAnnouncements = 0;
$inactiveAnnouncements = 0;
$totalDocRequests = 0;
$pendingDocRequests = 0;

$result = $conn->query("SELECT COUNT(*) as count FROM reports");
if ($result && $row = $result->fetch_assoc()) $totalReports = $row['count'] ?? 0;

$result = $conn->query("SELECT COUNT(*) as count FROM reports WHERE status = 'Pending'");
if ($result && $row = $result->fetch_assoc()) $pendingReports = $row['count'] ?? 0;

$result = $conn->query("SELECT COUNT(*) as count FROM announcements");
if ($result && $row = $result->fetch_assoc()) $totalAnnouncements = $row['count'] ?? 0;

$result = $conn->query("SELECT COUNT(*) as count FROM announcements WHERE is_active = 1");
if ($result && $row = $result->fetch_assoc()) $activeAnnouncements = $row['count'] ?? 0;

$result = $conn->query("SELECT COUNT(*) as count FROM announcements WHERE is_active = 0");
if ($result && $row = $result->fetch_assoc()) $inactiveAnnouncements = $row['count'] ?? 0;

$result = $conn->query("SELECT COUNT(*) as count FROM document_requests");
if ($result && $row = $result->fetch_assoc()) $totalDocRequests = $row['count'] ?? 0;

$result = $conn->query("SELECT COUNT(*) as count FROM document_requests WHERE status = 'Pending'");
if ($result && $row = $result->fetch_assoc()) $pendingDocRequests = $row['count'] ?? 0;

// Get all announcements
$announcements = [];
$result = $conn->query("SELECT * FROM announcements ORDER BY created_at DESC");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $announcements[] = $row;
    }
}

// Get all document requests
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
    <title>Barangay Hub - Admin Dashboard</title>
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

        /* ===== STATS CARDS ===== */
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
        .stat-announcements { background: linear-gradient(135deg, #bc6c25, #8b4f1a); }
        .stat-active { background: linear-gradient(135deg, #606c38, #3e4a26); }
        .stat-documents { background: linear-gradient(135deg, #3B82F6, #2563EB); } /* keep blue for distinction or change? We'll use olive variant */
        .stat-documents { background: linear-gradient(135deg, #4F46E5, #7C3AED); } /* or use olive? Let's keep separate */

        /* ===== CARDS ===== */
        .card-modern {
            border: none;
            border-radius: 1rem;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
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

        /* ===== QUICK LINKS ===== */
        .quick-link {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1.25rem;
            border-radius: 1rem;
            background: #fefae0;
            border: 2px solid #e2e8f0;
            transition: all 0.3s ease;
            text-decoration: none;
            color: #283618;
        }
        .quick-link:hover {
            border-color: #606c38;
            background: #f4f7ef;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.06);
        }
        .quick-link i {
            font-size: 2rem;
            color: #606c38;
            width: 3rem;
            text-align: center;
        }
        .quick-link .link-title { font-weight: 600; }
        .quick-link .link-desc { font-size: 0.8rem; color: #6b5e4a; }

        /* ===== ANNOUNCEMENT ITEMS ===== */
        .announcement-item {
            border: none;
            border-radius: 1rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
            transition: all 0.3s ease;
            background: #fff;
            border-left: 4px solid #e2e8f0;
            margin-bottom: 1rem;
        }
        .announcement-item:hover {
            box-shadow: 0 8px 20px rgba(0,0,0,0.08);
        }
        .announcement-item.active { border-left-color: #606c38; }
        .announcement-item.inactive { border-left-color: #9CA3AF; opacity: 0.7; }

        .announcement-item .item-body {
            padding: 1rem 1.25rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 0.75rem;
        }
        .announcement-item .item-info {
            flex: 1;
            min-width: 200px;
        }
        .announcement-item .item-info .title {
            font-weight: 600;
            font-size: 1rem;
            color: #283618;
        }
        .announcement-item .item-info .category {
            font-size: 0.7rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            color: #6b5e4a;
            background: #f4f7ef;
            padding: 0.1rem 0.6rem;
            border-radius: 50px;
            display: inline-block;
        }
        .announcement-item .item-info .date {
            font-size: 0.75rem;
            color: #94a3b8;
            margin-left: 0.5rem;
        }
        .announcement-item .item-info .desc {
            font-size: 0.85rem;
            color: #6b5e4a;
            margin-top: 0.25rem;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            line-height: 1.4;
            max-height: 2.8em;
        }
        .announcement-item .item-actions {
            display: flex;
            gap: 0.4rem;
            flex-wrap: wrap;
            align-items: center;
        }
        .announcement-item .item-actions .btn-sm {
            border-radius: 50px;
            padding: 0.25rem 0.8rem;
            font-size: 0.75rem;
        }

        /* ===== STATUS BADGES ===== */
        .status-badge {
            display: inline-block;
            padding: 0.2rem 0.6rem;
            border-radius: 50rem;
            font-weight: 700;
            font-size: 0.65rem;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }
        .status-active { background: #d1fae5; color: #065f46; }
        .status-inactive { background: #f3f4f6; color: #6b7280; }
        .status-pending { background: #fef3c7; color: #92400e; }
        .status-approved { background: #d1fae5; color: #065f46; }
        .status-denied { background: #fee2e2; color: #991b1b; }

        /* ===== MODAL ===== */
        .modal-content {
            border-radius: 1rem;
            border: none;
            box-shadow: 0 20px 60px rgba(0,0,0,0.15);
        }
        .modal-header {
            border-bottom: 1px solid #f1f5f9;
            padding: 1.25rem 1.5rem;
        }
        .modal-header .modal-title { font-weight: 700; }
        .modal-body { padding: 1.5rem; }
        .modal-footer {
            border-top: 1px solid #f1f5f9;
            padding: 1rem 1.5rem;
        }
        #announcementImagePreview img {
            max-width: 100%;
            max-height: 200px;
            border-radius: 0.5rem;
            border: 1px solid #e2e8f0;
            margin-top: 0.5rem;
        }
        .form-label { font-weight: 600; font-size: 0.85rem; }
        .form-control, .form-select {
            border-radius: 0.75rem;
            border: 2px solid #e2e8f0;
            padding: 0.6rem 1rem;
            font-size: 0.9rem;
        }
        .form-control:focus, .form-select:focus {
            border-color: #606c38;
            box-shadow: 0 0 0 3px rgba(96, 108, 56, 0.1);
        }

        /* ===== DOCUMENT REQUEST CARDS (similar to report cards) ===== */
        .doc-card {
            border: none;
            border-radius: 1rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
            transition: all 0.3s ease;
            background: #fff;
            border-left: 4px solid #e2e8f0;
            margin-bottom: 1rem;
        }
        .doc-card:hover {
            box-shadow: 0 8px 20px rgba(0,0,0,0.08);
        }
        .doc-card .doc-body {
            padding: 1rem 1.25rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 0.75rem;
        }
        .doc-card .doc-info {
            flex: 1;
            min-width: 200px;
        }
        .doc-card .doc-info .resident {
            font-weight: 600;
            color: #283618;
        }
        .doc-card .doc-info .type {
            font-size: 0.85rem;
            color: #6b5e4a;
        }
        .doc-card .doc-info .purpose {
            font-size: 0.8rem;
            color: #94a3b8;
            margin-top: 0.2rem;
        }
        .doc-card .doc-actions {
            display: flex;
            gap: 0.4rem;
            flex-wrap: wrap;
            align-items: center;
        }
        .doc-card .doc-actions .form-select-sm {
            width: 120px;
            border-radius: 50px;
            font-size: 0.75rem;
            padding: 0.2rem 0.6rem;
        }
        .doc-card .doc-actions .form-control-sm {
            width: 140px;
            border-radius: 50px;
            font-size: 0.75rem;
            padding: 0.2rem 0.6rem;
        }
        .doc-card .doc-actions .btn-sm {
            border-radius: 50px;
            padding: 0.2rem 0.8rem;
            font-size: 0.75rem;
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
            .stat-card h2 { font-size: 1.25rem; }
            .stat-card { min-height: 80px; padding: 1rem 1.25rem; }
            .announcement-item .item-body {
                flex-direction: column;
                align-items: stretch;
            }
            .announcement-item .item-actions { justify-content: flex-start; }
            .doc-card .doc-body {
                flex-direction: column;
                align-items: stretch;
            }
            .doc-card .doc-actions {
                flex-direction: column;
                align-items: stretch;
            }
            .doc-card .doc-actions .form-select-sm,
            .doc-card .doc-actions .form-control-sm {
                width: 100%;
            }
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

        .section-title {
            font-weight: 700;
            font-size: 1.25rem;
        }
        .section-title i { color: #606c38; }

        /* ===== OVERRIDE BOOTSTRAP PRIMARY ===== */
        .btn-primary {
            background-color: #606c38;
            border-color: #606c38;
        }
        .btn-primary:hover {
            background-color: #283618;
            border-color: #283618;
        }
        .btn-outline-primary {
            border-color: #606c38;
            color: #606c38;
        }
        .btn-outline-primary:hover {
            background-color: #606c38;
            border-color: #606c38;
            color: #fff;
        }
        .badge.bg-primary {
            background-color: #606c38 !important;
        }
        .badge.bg-primary.bg-opacity-10 {
            background-color: rgba(96, 108, 56, 0.1) !important;
            color: #606c38 !important;
        }
        .text-primary {
            color: #606c38 !important;
        }
    </style>
</head>
<body>

    <!-- ===== SIDEBAR BACKDROP ===== -->
    <div class="sidebar-backdrop" id="sidebarBackdrop" onclick="toggleSidebar()"></div>

    <!-- ===== SIDEBAR ===== -->
    <nav class="sidebar d-flex flex-column" id="sidebar">
        <a href="admin_dashboard.php" class="sidebar-brand">
            <i class="fas fa-landmark"></i> Barangay U.P
        </a>
        <ul class="nav flex-column flex-grow-1">
            <li class="nav-item">
                <a href="admin_dashboard.php" class="nav-link <?php echo ($section == 'dashboard') ? 'active' : ''; ?>">
                    <i class="fas fa-tachometer-alt"></i> Dashboard
                </a>
            </li>
            <li class="nav-item">
                <a href="admin_dashboard.php?section=announcements" class="nav-link <?php echo ($section == 'announcements') ? 'active' : ''; ?>">
                    <i class="fas fa-bullhorn"></i> Announcements
                </a>
            </li>
            <li class="nav-item">
                <a href="manage_reports.php" class="nav-link <?php echo ($current_page == 'manage_reports.php') ? 'active' : ''; ?>">
                    <i class="fas fa-clipboard-list"></i> Manage Reports
                </a>
           <li class="nav-item">
    <a href="manage_documents.php" class="nav-link">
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
                    <h5 class="mb-0 fw-bold">
                        <?php
                        if ($section == 'announcements') echo 'Manage Announcements';
                        elseif ($section == 'documents') echo 'Manage Document Requests';
                        else echo 'Admin Dashboard';
                        ?>
                    </h5>
                    <small class="text-muted">
                        <?php
                        if ($section == 'announcements') echo 'Create, edit, and manage announcements';
                        elseif ($section == 'documents') echo 'View and process resident document requests';
                        else echo 'Overview of barangay activities';
                        ?>
                    </small>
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

            <?php if ($section == 'announcements'): ?>
                <!-- ============================================ -->
                <!-- ANNOUNCEMENTS MANAGEMENT (unchanged) -->
                <!-- ============================================ -->
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <div class="stat-card stat-announcements">
                            <h6>Total Announcements</h6>
                            <h2><?= $totalAnnouncements ?></h2>
                            <i class="fas fa-bullhorn stat-icon"></i>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-card stat-active">
                            <h6>Active</h6>
                            <h2><?= $activeAnnouncements ?></h2>
                            <i class="fas fa-check-circle stat-icon"></i>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-card stat-pending" style="background: linear-gradient(135deg, #9CA3AF, #6B7280);">
                            <h6>Inactive</h6>
                            <h2><?= $inactiveAnnouncements ?></h2>
                            <i class="fas fa-eye-slash stat-icon"></i>
                        </div>
                    </div>
                </div>

                <div class="card card-modern">
                    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div>
                            <i class="fas fa-list text-primary me-2"></i> All Announcements
                            <span class="badge bg-primary bg-opacity-10 text-primary ms-2"><?php echo count($announcements); ?></span>
                        </div>
                        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#announcementModal">
                            <i class="fas fa-plus me-1"></i> Create Announcement
                        </button>
                    </div>
                    <div class="card-body">
                        <?php if (empty($announcements)): ?>
                            <div class="text-center py-5">
                                <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">No announcements yet</h5>
                                <p class="text-muted">Click "Create Announcement" to add your first announcement.</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($announcements as $announcement): ?>
                                <div class="announcement-item <?php echo $announcement['is_active'] ? 'active' : 'inactive'; ?>">
                                    <div class="item-body">
                                        <div class="item-info">
                                            <div>
                                                <span class="title"><?php echo htmlspecialchars($announcement['title']); ?></span>
                                                <span class="category"><?php echo htmlspecialchars($announcement['category']); ?></span>
                                                <span class="date"><i class="far fa-calendar-alt me-1"></i><?php echo date('M d, Y', strtotime($announcement['date'])); ?></span>
                                            </div>
                                            <div class="desc"><?php echo htmlspecialchars(substr($announcement['description'], 0, 120)); ?><?php echo strlen($announcement['description']) > 120 ? '...' : ''; ?></div>
                                            <?php if (!empty($announcement['image_url'])): ?>
                                                <span class="text-muted small"><i class="fas fa-image me-1"></i> Has image</span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="item-actions">
                                            <span class="status-badge <?php echo $announcement['is_active'] ? 'status-active' : 'status-inactive'; ?>">
                                                <?php echo $announcement['is_active'] ? 'Active' : 'Inactive'; ?>
                                            </span>
                                            <a href="admin_dashboard.php?section=announcements&toggle=1&id=<?php echo $announcement['id']; ?>" class="btn btn-<?php echo $announcement['is_active'] ? 'outline-secondary' : 'success'; ?> btn-sm">
                                                <?php echo $announcement['is_active'] ? '<i class="fas fa-eye-slash"></i>' : '<i class="fas fa-eye"></i>'; ?>
                                            </a>
                                            <a href="admin_dashboard.php?section=announcements&delete=1&id=<?php echo $announcement['id']; ?>" class="btn btn-outline-danger btn-sm" onclick="return confirm('Delete this announcement?')">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

            <?php elseif ($section == 'documents'): ?>
                <!-- ============================================ -->
                <!-- DOCUMENT REQUESTS MANAGEMENT (NEW) -->
                <!-- ============================================ -->
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <div class="stat-card stat-documents" style="background: linear-gradient(135deg, #606c38, #283618);">
                            <h6>Total Requests</h6>
                            <h2><?= $totalDocRequests ?></h2>
                            <i class="fas fa-file-signature stat-icon"></i>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-card stat-pending">
                            <h6>Pending</h6>
                            <h2><?= $pendingDocRequests ?></h2>
                            <i class="fas fa-clock stat-icon"></i>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-card stat-active" style="background: linear-gradient(135deg, #10B981, #059669);">
                            <h6>Processed</h6>
                            <h2><?= $totalDocRequests - $pendingDocRequests ?></h2>
                            <i class="fas fa-check-circle stat-icon"></i>
                        </div>
                    </div>
                </div>

                <div class="card card-modern">
                    <div class="card-header">
                        <i class="fas fa-list text-primary me-2"></i> All Document Requests
                        <span class="badge bg-primary bg-opacity-10 text-primary ms-2"><?php echo count($docRequests); ?></span>
                    </div>
                    <div class="card-body">
                        <?php if (empty($docRequests)): ?>
                            <div class="text-center py-5">
                                <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">No document requests yet</h5>
                                <p class="text-muted">Residents will appear here when they request documents.</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($docRequests as $doc): ?>
                                <div class="doc-card">
                                    <div class="doc-body">
                                        <div class="doc-info">
                                            <div>
                                                <span class="resident"><?php echo htmlspecialchars($doc['resident_name']); ?></span>
                                                <span class="type"><i class="fas fa-file-alt me-1"></i><?php echo htmlspecialchars($doc['document_type']); ?></span>
                                                <span class="status-badge status-<?php echo strtolower($doc['status']); ?> ms-2"><?php echo htmlspecialchars($doc['status']); ?></span>
                                            </div>
                                            <div class="purpose">Purpose: <?php echo htmlspecialchars($doc['purpose'] ?: 'Not specified'); ?></div>
                                            <div class="purpose">Requested: <?php echo date('M d, Y', strtotime($doc['requested_at'])); ?></div>
                                            <?php if (!empty($doc['admin_notes'])): ?>
                                                <div class="purpose">Admin Note: <?php echo htmlspecialchars($doc['admin_notes']); ?></div>
                                            <?php endif; ?>
                                        </div>
                                        <form method="POST" action="admin_dashboard.php?section=documents" class="doc-actions">
                                            <input type="hidden" name="update_document" value="1">
                                            <input type="hidden" name="doc_id" value="<?php echo $doc['id']; ?>">
                                            <select name="status" class="form-select form-select-sm">
                                                <option value="Pending" <?php echo $doc['status'] === 'Pending' ? 'selected' : ''; ?>>Pending</option>
                                                <option value="Approved" <?php echo $doc['status'] === 'Approved' ? 'selected' : ''; ?>>Approved</option>
                                                <option value="Denied" <?php echo $doc['status'] === 'Denied' ? 'selected' : ''; ?>>Denied</option>
                                            </select>
                                            <input type="text" name="admin_notes" class="form-control form-control-sm" placeholder="Add note..." value="<?php echo htmlspecialchars($doc['admin_notes'] ?? ''); ?>">
                                            <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-save"></i> Update</button>
                                        </form>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

            <?php else: ?>
                <!-- ============================================ -->
                <!-- DASHBOARD VIEW (Default) -->
                <!-- ============================================ -->
                <div class="row g-4 mb-4">
                    <div class="col-lg-3 col-md-6">
                        <div class="stat-card stat-total">
                            <h6>Total Reports</h6>
                            <h2><?= $totalReports ?></h2>
                            <i class="fas fa-clipboard-list stat-icon"></i>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <div class="stat-card stat-pending">
                            <h6>Pending Reports</h6>
                            <h2><?= $pendingReports ?></h2>
                            <i class="fas fa-clock stat-icon"></i>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <div class="stat-card stat-announcements">
                            <h6>Total Announcements</h6>
                            <h2><?= $totalAnnouncements ?></h2>
                            <i class="fas fa-bullhorn stat-icon"></i>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <div class="stat-card stat-active">
                            <h6>Active Announcements</h6>
                            <h2><?= $activeAnnouncements ?></h2>
                            <i class="fas fa-check-circle stat-icon"></i>
                        </div>
                    </div>
                </div>

                <div class="row g-4">
                    <div class="col-md-4">
                        <a href="manage_documents.php" class="quick-link">
                            <i class="fas fa-bullhorn"></i>
                            <div>
                                <div class="link-title">Manage Announcements</div>
                                <div class="link-desc">Create, edit, and manage announcements</div>
                            </div>
                            <i class="fas fa-chevron-right ms-auto text-muted"></i>
                        </a>
                    </div>
                    <div class="col-md-4">
                        <a href="manage_reports.php" class="quick-link">
                            <i class="fas fa-clipboard-list"></i>
                            <div>
                                <div class="link-title">Manage Reports</div>
                                <div class="link-desc">View and update resident reports</div>
                            </div>
                            <i class="fas fa-chevron-right ms-auto text-muted"></i>
                        </a>
                    </div>
                    <div class="col-md-4">
                       <a href="manage_documents.php" class="quick-link">
    <i class="fas fa-file-signature"></i>
                <div>
                    <div class="link-title">Manage Documents</div>
                     <div class="link-desc">Process resident document requests</div>
                 </div>
                 <i class="fas fa-chevron-right ms-auto text-muted"></i>
                        </a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- ===== CREATE ANNOUNCEMENT MODAL (unchanged) ===== -->
    <div class="modal fade" id="announcementModal" tabindex="-1" aria-labelledby="announcementModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <form method="POST" action="admin_dashboard.php?section=announcements" enctype="multipart/form-data" id="announcementForm">
                    <div class="modal-header">
                        <h5 class="modal-title" id="announcementModalLabel">
                            <i class="fas fa-bullhorn text-primary me-2"></i> Create Announcement
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="create_announcement" value="1">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="modal_title" class="form-label">Title <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="modal_title" name="title" required placeholder="Announcement title">
                            </div>
                            <div class="col-md-6">
                                <label for="modal_category" class="form-label">Category <span class="text-danger">*</span></label>
                                <select class="form-select" id="modal_category" name="category" required>
                                    <option value="Financial Assistance">Financial Assistance</option>
                                    <option value="Bayanihan Program">Bayanihan Program</option>
                                    <option value="Upcoming Events">Upcoming Events</option>
                                    <option value="Opportunities">Opportunities</option>
                                    <option value="Community News">Community News</option>
                                    <option value="Health Advisory">Health Advisory</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <label for="modal_description" class="form-label">Description <span class="text-danger">*</span></label>
                                <textarea class="form-control" id="modal_description" name="description" rows="4" required placeholder="Announcement details..."></textarea>
                            </div>
                            <div class="col-md-6">
                                <label for="modal_date" class="form-label">Date <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" id="modal_date" name="date" required>
                            </div>
                            <div class="col-md-6">
                                <label for="modal_image" class="form-label">Image (optional)</label>
                                <input type="file" class="form-control" id="modal_image" name="announcement_image" accept="image/jpeg,image/png,image/gif">
                                <div class="form-text">JPEG, PNG, GIF up to 10MB</div>
                            </div>
                            <div class="col-12">
                                <input type="hidden" name="pasted_image_url" id="modal_pastedImageUrl" value="">
                                <div id="modal_imagePreview"></div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-plus me-2"></i>Create Announcement
                        </button>
                    </div>
                </form>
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

        // Image preview for modal (unchanged)
        document.addEventListener('DOMContentLoaded', function() {
            const imageInput = document.getElementById('modal_image');
            const previewDiv = document.getElementById('modal_imagePreview');
            if (imageInput) {
                imageInput.addEventListener('change', function() {
                    if (this.files && this.files.length > 0) {
                        const file = this.files[0];
                        if (file.type.startsWith('image/')) {
                            try {
                                const reader = new FileReader();
                                reader.onload = function(event) {
                                    if (previewDiv) {
                                        previewDiv.innerHTML = `<img src="${event.target.result}" alt="Preview">`;
                                    }
                                };
                                reader.onerror = function() {
                                    console.warn('Failed to read file');
                                    if (previewDiv) {
                                        previewDiv.innerHTML = '<p class="text-danger small">Failed to load image preview</p>';
                                    }
                                };
                                reader.readAsDataURL(file);
                            } catch (error) {
                                console.warn('FileReader error:', error);
                                if (previewDiv) {
                                    previewDiv.innerHTML = '<p class="text-danger small">Error loading image preview</p>';
                                }
                            }
                        } else {
                            if (previewDiv) {
                                previewDiv.innerHTML = '<p class="text-warning small">Please select an image file (JPG, PNG, GIF)</p>';
                            }
                            this.value = '';
                        }
                    } else {
                        if (previewDiv) {
                            previewDiv.innerHTML = '';
                        }
                    }
                });
            }

            const dateInput = document.getElementById('modal_date');
            if (dateInput) {
                try {
                    const today = new Date();
                    const year = today.getFullYear();
                    const month = String(today.getMonth() + 1).padStart(2, '0');
                    const day = String(today.getDate()).padStart(2, '0');
                    dateInput.value = year + '-' + month + '-' + day;
                } catch (error) {
                    console.warn('Date error:', error);
                    dateInput.value = '2026-01-01';
                }
            }

            // Auto-dismiss alerts
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                setTimeout(() => {
                    alert.style.transition = 'opacity 0.5s';
                    alert.style.opacity = '0';
                    setTimeout(() => {
                        alert.style.display = 'none';
                    }, 500);
                }, 5000);
            });
        });
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/script.js"></script>
</body>
</html>