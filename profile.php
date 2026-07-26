<?php
// =============================================
// FILE: profile.php
// Resident Profile - Same layout as Resident Dashboard
// =============================================
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

// Allow both Resident and Admin
requireLogin();

$user_id = $_SESSION['user_id'];
$conn = getDBConnection();
$error_message = '';
$success_message = '';

// Fetch current user data
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

// If user not found, logout
if (!$user) {
    session_destroy();
    header('Location: login.php');
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $first_name = sanitizeInput($_POST['first_name'] ?? '');
    $middle_name = sanitizeInput($_POST['middle_name'] ?? '');
    $last_name = sanitizeInput($_POST['last_name'] ?? '');
    $date_of_birth = sanitizeInput($_POST['date_of_birth'] ?? '');
    $place_of_birth = sanitizeInput($_POST['place_of_birth'] ?? '');
    $gender = sanitizeInput($_POST['gender'] ?? '');
    $civil_status = sanitizeInput($_POST['civil_status'] ?? '');
    $nationality = sanitizeInput($_POST['nationality'] ?? '');
    $occupation = sanitizeInput($_POST['occupation'] ?? '');
    $house_no = sanitizeInput($_POST['house_no'] ?? '');
    $street = sanitizeInput($_POST['street'] ?? '');
    $subdivision = sanitizeInput($_POST['subdivision'] ?? '');
    $purok = sanitizeInput($_POST['purok'] ?? '');
    $barangay = sanitizeInput($_POST['barangay'] ?? '');
    $city = sanitizeInput($_POST['city'] ?? '');
    $province = sanitizeInput($_POST['province'] ?? '');

    $full_name = trim($first_name . ' ' . $middle_name . ' ' . $last_name);
    $full_name = preg_replace('/\s+/', ' ', $full_name);

    if (empty($first_name) || empty($last_name)) {
        $error_message = 'First name and last name are required.';
    } elseif (!empty($date_of_birth) && !strtotime($date_of_birth)) {
        $error_message = 'Invalid date of birth format.';
    } else {
        $stmt = $conn->prepare("UPDATE users SET 
            name = ?, middle_name = ?, last_name = ?, date_of_birth = ?, place_of_birth = ?,
            gender = ?, civil_status = ?, nationality = ?, occupation = ?,
            house_no = ?, street = ?, subdivision = ?, purok = ?, barangay = ?, city = ?, province = ?
            WHERE id = ?");
        $stmt->bind_param(
            "ssssssssssssssssi",
            $full_name, $middle_name, $last_name, $date_of_birth, $place_of_birth,
            $gender, $civil_status, $nationality, $occupation,
            $house_no, $street, $subdivision, $purok, $barangay, $city, $province,
            $user_id
        );

        if ($stmt->execute()) {
            $success_message = 'Profile updated successfully!';
            $_SESSION['name'] = $full_name;
            $stmt2 = $conn->prepare("SELECT * FROM users WHERE id = ?");
            $stmt2->bind_param("i", $user_id);
            $stmt2->execute();
            $result2 = $stmt2->get_result();
            $user = $result2->fetch_assoc();
            $stmt2->close();
        } else {
            $error_message = 'Failed to update profile: ' . $conn->error;
        }
        $stmt->close();
    }
}

// Handle profile picture upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_picture'])) {
    if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] !== UPLOAD_ERR_NO_FILE) {
        $uploadResult = uploadProfilePicture($_FILES['profile_picture']);
        if ($uploadResult['success']) {
            if (!empty($user['profile_picture'])) {
                $oldPath = __DIR__ . '/uploads/profile_pictures/' . $user['profile_picture'];
                if (file_exists($oldPath)) @unlink($oldPath);
            }
            $stmt = $conn->prepare("UPDATE users SET profile_picture = ? WHERE id = ?");
            $stmt->bind_param("si", $uploadResult['filename'], $user_id);
            if ($stmt->execute()) {
                $success_message = 'Profile picture updated!';
                $stmt2 = $conn->prepare("SELECT * FROM users WHERE id = ?");
                $stmt2->bind_param("i", $user_id);
                $stmt2->execute();
                $result2 = $stmt2->get_result();
                $user = $result2->fetch_assoc();
                $stmt2->close();
            } else {
                $error_message = 'Failed to save picture info.';
            }
            $stmt->close();
        } else {
            $error_message = $uploadResult['error'];
        }
    } else {
        $error_message = 'Please select a file to upload.';
    }
}

// Handle remove picture
if (isset($_GET['remove_picture'])) {
    if (!empty($user['profile_picture'])) {
        $oldPath = __DIR__ . '/uploads/profile_pictures/' . $user['profile_picture'];
        if (file_exists($oldPath)) @unlink($oldPath);
        $stmt = $conn->prepare("UPDATE users SET profile_picture = NULL WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $stmt->close();
        $success_message = 'Profile picture removed.';
        $stmt2 = $conn->prepare("SELECT * FROM users WHERE id = ?");
        $stmt2->bind_param("i", $user_id);
        $stmt2->execute();
        $result2 = $stmt2->get_result();
        $user = $result2->fetch_assoc();
        $stmt2->close();
    }
}

$conn->close();

function uploadProfilePicture($file) {
    $targetDir = __DIR__ . '/uploads/profile_pictures/';
    if (!file_exists($targetDir)) @mkdir($targetDir, 0777, true);
    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
    $maxSize = 2 * 1024 * 1024;
    $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif'];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'error' => 'Upload failed with code: ' . $file['error']];
    }
    if ($file['size'] > $maxSize) {
        return ['success' => false, 'error' => 'File size exceeds 2MB limit.'];
    }
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    if (!in_array($mime, $allowedTypes)) {
        return ['success' => false, 'error' => 'Invalid image type. Allowed: JPG, PNG, GIF.'];
    }
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExtensions)) {
        return ['success' => false, 'error' => 'Invalid file extension.'];
    }
    $filename = uniqid() . '.' . $ext;
    $targetPath = $targetDir . $filename;
    if (move_uploaded_file($file['tmp_name'], $targetPath)) {
        return ['success' => true, 'filename' => $filename];
    }
    return ['success' => false, 'error' => 'Failed to move uploaded file.'];
}

// Split full name into parts
$firstName = '';
$middleName = $user['middle_name'] ?? '';
$lastName = $user['last_name'] ?? '';

if (!empty($user['middle_name']) || !empty($user['last_name'])) {
    $fullName = $user['name'] ?? '';
    $middle = $user['middle_name'] ?? '';
    $last = $user['last_name'] ?? '';
    if (!empty($middle)) $fullName = str_replace($middle, '', $fullName);
    if (!empty($last)) $fullName = str_replace($last, '', $fullName);
    $firstName = trim($fullName);
} else {
    $nameParts = explode(' ', trim($user['name'] ?? ''));
    if (count($nameParts) >= 2) {
        $lastName = array_pop($nameParts);
        $firstName = implode(' ', $nameParts);
    } else {
        $firstName = $user['name'] ?? '';
    }
}

// Determine if admin to adjust sidebar
$isAdmin = isAdmin();
$dashboardLink = $isAdmin ? 'admin_dashboard.php' : 'resident_dashboard.php';
$roleLabel = $isAdmin ? 'Barangay Admin' : 'Resident';
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - BaryoHub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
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

    /* ===== PROFILE PICTURE ===== */
    .profile-picture-wrapper {
        width: 150px;
        height: 150px;
        border-radius: 50%;
        overflow: hidden;
        background: #e9ecef;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 1rem;
        border: 4px solid #606c38;
    }
    .profile-picture-wrapper img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    .profile-picture-wrapper i {
        font-size: 4rem;
        color: #94a3b8;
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
        <a href="<?php echo $dashboardLink; ?>" class="sidebar-brand">
            <i class="fas fa-landmark"></i> Barangay Hub
        </a>
        <ul class="nav flex-column flex-grow-1">
    <li class="nav-item">
        <a href="resident_dashboard.php" class="nav-link">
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
            <i class="fas fa-file-signature"></i> Request Document
        </a>
    </li>
    <li class="nav-item">
        <a href="my_documents.php" class="nav-link">
            <i class="fas fa-folder-open"></i> My Documents
        </a>
    </li>
</ul>
        <div class="sidebar-user">
            <a href="profile.php" class="profile-link">
                <div class="d-flex align-items-center gap-2">
                    <i class="fas fa-user-circle fs-3"></i>
                    <div>
                        <div class="name"><?php echo htmlspecialchars($_SESSION['name']); ?></div>
                        <div class="role"><?php echo $roleLabel; ?></div>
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
                    <h5 class="mb-0 fw-bold">My Profile</h5>
                    <small class="text-muted">Manage your personal information</small>
                </div>
            </div>
            <span class="badge <?php echo $isAdmin ? 'bg-primary' : 'bg-success'; ?> bg-opacity-10 text-<?php echo $isAdmin ? 'primary' : 'success'; ?> d-none d-sm-inline-block">
                <i class="fas fa-<?php echo $isAdmin ? 'key' : 'home'; ?> me-1"></i> <?php echo $roleLabel; ?>
            </span>
        </nav>

        <div class="content-wrapper">
            <!-- Alerts -->
            <?php if ($success_message): ?>
                <div class="alert alert-success alert-dismissible fade show"><i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($success_message); ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
            <?php endif; ?>
            <?php if ($error_message): ?>
                <div class="alert alert-danger alert-dismissible fade show"><i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($error_message); ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
            <?php endif; ?>

            <div class="row g-4">
                <!-- Profile Picture Card -->
                <div class="col-md-4">
                    <div class="card card-modern">
                        <div class="card-body text-center">
                            <div class="profile-picture-wrapper">
                                <?php if (!empty($user['profile_picture'])): ?>
                                    <img src="uploads/profile_pictures/<?php echo htmlspecialchars($user['profile_picture']); ?>" alt="Profile Picture">
                                <?php else: ?>
                                    <i class="fas fa-user-circle"></i>
                                <?php endif; ?>
                            </div>
                            <h5 class="fw-bold"><?php echo htmlspecialchars($user['name'] ?? 'Resident'); ?></h5>
                            <p class="text-muted small"><?php echo htmlspecialchars($user['email']); ?></p>

                            <form method="POST" action="profile.php" enctype="multipart/form-data" class="mt-3">
                                <input type="hidden" name="upload_picture" value="1">
                                <div class="mb-2">
                                    <input type="file" class="form-control form-control-sm" name="profile_picture" accept="image/jpeg,image/png,image/gif" required>
                                </div>
                                <button type="submit" class="btn btn-primary btn-sm w-100"><i class="fas fa-upload me-2"></i>Upload</button>
                            </form>
                            <?php if (!empty($user['profile_picture'])): ?>
                                <a href="profile.php?remove_picture=1" class="btn btn-outline-danger btn-sm w-100 mt-2" onclick="return confirm('Remove profile picture?')"><i class="fas fa-trash me-2"></i>Remove</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Personal Information Form -->
                <div class="col-md-8">
                    <div class="card card-modern">
                        <div class="card-header bg-transparent border-0 fw-bold"><i class="fas fa-address-card me-2"></i>Personal Information</div>
                        <div class="card-body">
                            <form method="POST" action="profile.php">
                                <input type="hidden" name="update_profile" value="1">
                                <div class="row g-3">
                                    <div class="col-md-4">
                                        <label for="first_name" class="form-label fw-semibold">First Name *</label>
                                        <input type="text" class="form-control" id="first_name" name="first_name" value="<?php echo htmlspecialchars($firstName); ?>" required>
                                    </div>
                                    <div class="col-md-4">
                                        <label for="middle_name" class="form-label fw-semibold">Middle Name</label>
                                        <input type="text" class="form-control" id="middle_name" name="middle_name" value="<?php echo htmlspecialchars($user['middle_name'] ?? ''); ?>">
                                    </div>
                                    <div class="col-md-4">
                                        <label for="last_name" class="form-label fw-semibold">Last Name *</label>
                                        <input type="text" class="form-control" id="last_name" name="last_name" value="<?php echo htmlspecialchars($lastName); ?>" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="date_of_birth" class="form-label fw-semibold">Date of Birth</label>
                                        <input type="date" class="form-control" id="date_of_birth" name="date_of_birth" value="<?php echo htmlspecialchars($user['date_of_birth'] ?? ''); ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label for="place_of_birth" class="form-label fw-semibold">Place of Birth</label>
                                        <input type="text" class="form-control" id="place_of_birth" name="place_of_birth" value="<?php echo htmlspecialchars($user['place_of_birth'] ?? ''); ?>" placeholder="City, Province">
                                    </div>
                                    <div class="col-md-4">
                                        <label for="gender" class="form-label fw-semibold">Gender</label>
                                        <select class="form-select" id="gender" name="gender">
                                            <option value="">Select</option>
                                            <option value="Male" <?php echo ($user['gender'] ?? '') == 'Male' ? 'selected' : ''; ?>>Male</option>
                                            <option value="Female" <?php echo ($user['gender'] ?? '') == 'Female' ? 'selected' : ''; ?>>Female</option>
                                            <option value="Other" <?php echo ($user['gender'] ?? '') == 'Other' ? 'selected' : ''; ?>>Other</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label for="civil_status" class="form-label fw-semibold">Civil Status</label>
                                        <select class="form-select" id="civil_status" name="civil_status">
                                            <option value="">Select</option>
                                            <option value="Single" <?php echo ($user['civil_status'] ?? '') == 'Single' ? 'selected' : ''; ?>>Single</option>
                                            <option value="Married" <?php echo ($user['civil_status'] ?? '') == 'Married' ? 'selected' : ''; ?>>Married</option>
                                            <option value="Widowed" <?php echo ($user['civil_status'] ?? '') == 'Widowed' ? 'selected' : ''; ?>>Widowed</option>
                                            <option value="Divorced" <?php echo ($user['civil_status'] ?? '') == 'Divorced' ? 'selected' : ''; ?>>Divorced</option>
                                            <option value="Separated" <?php echo ($user['civil_status'] ?? '') == 'Separated' ? 'selected' : ''; ?>>Separated</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label for="nationality" class="form-label fw-semibold">Nationality</label>
                                        <input type="text" class="form-control" id="nationality" name="nationality" value="<?php echo htmlspecialchars($user['nationality'] ?? 'Filipino'); ?>">
                                    </div>
                                    <div class="col-12">
                                        <label for="occupation" class="form-label fw-semibold">Occupation</label>
                                        <input type="text" class="form-control" id="occupation" name="occupation" value="<?php echo htmlspecialchars($user['occupation'] ?? ''); ?>" placeholder="e.g. Teacher, Engineer">
                                    </div>
                                </div>
                                <hr>
                                <h6 class="fw-bold"><i class="fas fa-home me-2"></i>Address Details</h6>
                                <div class="row g-3">
                                    <div class="col-md-3">
                                        <label for="house_no" class="form-label fw-semibold">House/Unit No.</label>
                                        <input type="text" class="form-control" id="house_no" name="house_no" value="<?php echo htmlspecialchars($user['house_no'] ?? ''); ?>">
                                    </div>
                                    <div class="col-md-4">
                                        <label for="street" class="form-label fw-semibold">Street</label>
                                        <input type="text" class="form-control" id="street" name="street" value="<?php echo htmlspecialchars($user['street'] ?? ''); ?>">
                                    </div>
                                    <div class="col-md-5">
                                        <label for="subdivision" class="form-label fw-semibold">Subdivision / Village</label>
                                        <input type="text" class="form-control" id="subdivision" name="subdivision" value="<?php echo htmlspecialchars($user['subdivision'] ?? ''); ?>">
                                    </div>
                                    <div class="col-md-3">
                                        <label for="purok" class="form-label fw-semibold">Purok / Zone</label>
                                        <input type="text" class="form-control" id="purok" name="purok" value="<?php echo htmlspecialchars($user['purok'] ?? ''); ?>">
                                    </div>
                                    <div class="col-md-3">
                                        <label for="barangay" class="form-label fw-semibold">Barangay</label>
                                        <input type="text" class="form-control" id="barangay" name="barangay" value="<?php echo htmlspecialchars($user['barangay'] ?? ''); ?>" placeholder="e.g. Barangay 1">
                                    </div>
                                    <div class="col-md-3">
                                        <label for="city" class="form-label fw-semibold">City / Municipality</label>
                                        <input type="text" class="form-control" id="city" name="city" value="<?php echo htmlspecialchars($user['city'] ?? ''); ?>">
                                    </div>
                                    <div class="col-md-3">
                                        <label for="province" class="form-label fw-semibold">Province</label>
                                        <input type="text" class="form-control" id="province" name="province" value="<?php echo htmlspecialchars($user['province'] ?? ''); ?>">
                                    </div>
                                </div>
                                <div class="mt-4">
                                    <button type="submit" class="btn btn-primary"><i class="fas fa-save me-2"></i>Save Changes</button>
                                    <a href="<?php echo $dashboardLink; ?>" class="btn btn-secondary ms-2">Cancel</a>
                                </div>
                            </form>
                        </div>
                    </div>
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