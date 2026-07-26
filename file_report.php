<?php
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';
requireResident();

$user_id = $_SESSION['user_id'];
$conn = getDBConnection();
$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_report'])) {
    $category = sanitizeInput($_POST['category'] ?? '');
    $description = sanitizeInput($_POST['description'] ?? '');
    $file_url = '';
    $file_type = '';

    if (empty($category) || empty($description)) {
        $error_message = 'Category and description are required.';
    } else {
        if (isset($_FILES['file_upload']) && $_FILES['file_upload']['error'] !== UPLOAD_ERR_NO_FILE) {
            $uploadResult = uploadFile($_FILES['file_upload']);
            if ($uploadResult['success']) {
                $file_url = $uploadResult['filename'];
                $file_type = $_FILES['file_upload']['type'];
            } else {
                $error_message = $uploadResult['error'];
            }
        }

        if (empty($error_message)) {
            $stmt = $conn->prepare("INSERT INTO reports (user_id, category, description, file_url, file_type, status) VALUES (?, ?, ?, ?, ?, 'Pending')");
            $stmt->bind_param("issss", $user_id, $category, $description, $file_url, $file_type);
            if ($stmt->execute()) {
                $success_message = 'Your report has been filed successfully!';
                // send email...
            } else {
                $error_message = 'Failed to file report.';
            }
            $stmt->close();
        }
    }
}
$conn->close();

$active_page = 'file_report';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>File Report - Barangay Hub</title>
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
        .btn-primary { background-color: #606c38; border-color: #606c38; }
        .btn-primary:hover { background-color: #283618; border-color: #283618; }
        .text-primary { color: #606c38 !important; }
        .card-modern { border: none; border-radius: 1rem; box-shadow: 0 4px 12px rgba(0,0,0,0.05); background: #fff; }
        .card-modern .card-header { background: transparent; border-bottom: 1px solid #e2e8f0; padding: 1rem 1.5rem; font-weight: 700; }
        .card-modern .card-body { padding: 1.5rem; }
        .form-label { font-weight: 600; }
        .form-control, .form-select { border-radius: 0.75rem; border: 2px solid #e2e8f0; padding: 0.6rem 1rem; }
        .form-control:focus, .form-select:focus { border-color: #606c38; box-shadow: 0 0 0 3px rgba(96,108,56,0.1); }
    </style>
</head>
<body>
    <?php include 'includes/resident_sidebar.php'; ?>
    <div class="main-content">
        <?php include 'includes/resident_topnav.php'; ?>
        <div class="content-wrapper">
            <?php if ($success_message): ?>
                <div class="alert alert-success alert-dismissible fade show"><i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($success_message); ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
            <?php endif; ?>
            <?php if ($error_message): ?>
                <div class="alert alert-danger alert-dismissible fade show"><i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($error_message); ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
            <?php endif; ?>
            <div class="card card-modern">
                <div class="card-header"><i class="fas fa-file-alt text-primary me-2"></i> File a Report or Complaint</div>
                <div class="card-body">
                    <form method="POST" action="file_report.php" enctype="multipart/form-data">
                        <input type="hidden" name="submit_report" value="1">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="category" class="form-label fw-semibold">Category</label>
                                <select class="form-select" id="category" name="category" required>
                                    <option value="">Select a category</option>
                                    <option value="Infrastructure">Infrastructure</option>
                                    <option value="Waste Management">Waste Management</option>
                                    <option value="Peace and Order">Peace and Order</option>
                                    <option value="Health">Health</option>
                                    <option value="Neighbor Disagreement">Neighbor Disagreement</option>
                                    <option value="Education">Education</option>
                                    <option value="Financial Assistance">Financial Assistance</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="file_upload" class="form-label fw-semibold">Attach File (optional)</label>
                                <input type="file" class="form-control" id="file_upload" name="file_upload" accept=".jpg,.jpeg,.png,.gif,.pdf,.doc,.docx">
                                <div class="form-text">JPG, PNG, GIF, PDF, DOC, DOCX up to 10MB</div>
                            </div>
                            <div class="col-12">
                                <label for="description" class="form-label fw-semibold">Description</label>
                                <textarea class="form-control" id="description" name="description" rows="5" required placeholder="Please describe your report or complaint in detail..."></textarea>
                            </div>
                            <div class="col-12">
                                <button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane me-2"></i>Submit Report</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/script.js"></script>
</body>
</html>