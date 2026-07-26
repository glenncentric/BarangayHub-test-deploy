<?php
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';
requireResident();

$user_id = $_SESSION['user_id'];
$conn = getDBConnection();
$error_message = '';
$success_message = '';

// Handle AJAX request via POST (for modal submission)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_document_ajax'])) {
    header('Content-Type: application/json');
    $document_type = sanitizeInput($_POST['document_type'] ?? '');
    $purpose = sanitizeInput($_POST['purpose'] ?? '');

    if (empty($document_type)) {
        echo json_encode(['success' => false, 'error' => 'Please select a document type.']);
        exit;
    }

    $stmt = $conn->prepare("INSERT INTO document_requests (user_id, document_type, purpose, status) VALUES (?, ?, ?, 'Pending')");
    $stmt->bind_param("iss", $user_id, $document_type, $purpose);
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Request sent!']);
    } else {
        echo json_encode(['success' => false, 'error' => 'Failed to submit request.']);
    }
    $stmt->close();
    $conn->close();
    exit;
}

$conn->close();
$active_page = 'process_document';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Process Document - Barangay Hub</title>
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

        /* ---- Document Cards ---- */
        .doc-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-top: 1rem;
        }

        .doc-card {
            background: #fff;
            border-radius: 1rem;
            padding: 1.5rem 1rem;
            text-align: center;
            cursor: pointer;
            transition: all 0.25s ease;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
            border: 2px solid #e8eddd;
            position: relative;
        }
        .doc-card:hover {
            transform: translateY(-6px);
            box-shadow: 0 12px 28px rgba(0,0,0,0.08);
            border-color: #606c38;
        }
        .doc-card .icon {
            font-size: 2.5rem;
            color: #606c38;
            margin-bottom: 0.75rem;
        }
        .doc-card .title {
            font-weight: 700;
            font-size: 1.1rem;
            color: #283618;
            margin-bottom: 0.25rem;
        }
        .doc-card .desc {
            font-size: 0.8rem;
            color: #6b5e4a;
            margin-bottom: 0.75rem;
        }
        .doc-card .badge-status {
            background: #d1fae5;
            color: #065f46;
            font-weight: 600;
            font-size: 0.65rem;
            text-transform: uppercase;
            padding: 0.25rem 0.75rem;
            border-radius: 50px;
            display: inline-block;
        }

        /* ---- Modal Override ---- */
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
        .modal-header .modal-title i {
            color: #606c38;
        }
        .modal-body { padding: 1.5rem; }
        .modal-footer {
            border-top: 1px solid #f1f5f9;
            padding: 1rem 1.5rem;
        }
        .form-label { font-weight: 600; color: #283618; }
        .form-control, .form-select {
            border-radius: 0.75rem;
            border: 2px solid #e2e8f0;
            padding: 0.6rem 1rem;
        }
        .form-control:focus, .form-select:focus {
            border-color: #606c38;
            box-shadow: 0 0 0 3px rgba(96,108,56,0.1);
        }
        .btn-primary {
            background-color: #606c38;
            border-color: #606c38;
            border-radius: 50px;
            padding: 0.6rem 1.5rem;
            font-weight: 600;
        }
        .btn-primary:hover {
            background-color: #283618;
            border-color: #283618;
        }

        /* ---- Success Modal ---- */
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
            font-size: 1.5rem;
            font-weight: 700;
            color: #283618;
            text-align: center;
        }
        .success-sub {
            color: #6b5e4a;
            text-align: center;
        }
    </style>
</head>
<body>
    <?php include 'includes/resident_sidebar.php'; ?>
    <div class="main-content">
        <?php include 'includes/resident_topnav.php'; ?>
        <div class="content-wrapper">

            <!-- Document Cards Grid -->
            <div class="doc-grid">
                <?php
                $documents = [
                    ['type' => 'Barangay Clearance', 'icon' => 'fa-id-card', 'desc' => 'For employment, travel, and transactions'],
                    ['type' => 'Certificate of Residency', 'icon' => 'fa-home', 'desc' => 'Proof of residence for school or government'],
                    ['type' => 'Certificate of Indigency', 'icon' => 'fa-hand-holding-heart', 'desc' => 'For financial assistance and medical aid'],
                    ['type' => 'Cedula', 'icon' => 'fa-file-invoice', 'desc' => 'Community Tax Certificate for legal purposes'],
                    ['type' => 'Business Permit', 'icon' => 'fa-store', 'desc' => 'For business registration and renewal'],
                    ['type' => 'Barangay ID', 'icon' => 'fa-address-card', 'desc' => 'Official barangay identification card'],
                ];
                foreach ($documents as $doc):
                ?>
                <div class="doc-card" data-doc-type="<?php echo htmlspecialchars($doc['type']); ?>" onclick="openRequestModal('<?php echo htmlspecialchars($doc['type']); ?>')">
                    <div class="icon"><i class="fas <?php echo $doc['icon']; ?>"></i></div>
                    <div class="title"><?php echo htmlspecialchars($doc['type']); ?></div>
                    <div class="desc"><?php echo htmlspecialchars($doc['desc']); ?></div>
                    <span class="badge-status"><i class="fas fa-check-circle me-1"></i> Available</span>
                </div>
                <?php endforeach; ?>
            </div>

        </div>
    </div>

    <!-- ===== REQUEST MODAL ===== -->
    <div class="modal fade" id="requestModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="requestModalLabel">
                        <i class="fas fa-file-signature me-2"></i> Request Document
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p class="fw-semibold" id="selectedDocType">Barangay Clearance</p>
                    <form id="requestForm">
                        <input type="hidden" name="document_type" id="hiddenDocType">
                        <div class="mb-3">
                            <label for="purposeSelect" class="form-label">Purpose</label>
                            <select class="form-select" id="purposeSelect" name="purpose" required>
                                <option value="">Select purpose...</option>
                                <option value="Employment">Employment</option>
                                <option value="School Requirement">School Requirement</option>
                                <option value="Business">Business</option>
                                <option value="Government Transaction">Government Transaction</option>
                                <option value="Medical Assistance">Medical Assistance</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="additionalInfo" class="form-label">Additional Info (optional)</label>
                            <textarea class="form-control" id="additionalInfo" name="additional_info" rows="2" placeholder="Any extra details..."></textarea>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" id="submitRequestBtn">
                        <i class="fas fa-paper-plane me-2"></i>Submit Request
                    </button>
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
                    <div class="success-text">Request Sent!</div>
                    <p class="success-sub">Your document request has been submitted successfully.</p>
                </div>
                <div class="modal-footer border-0 justify-content-center">
                    <button type="button" class="btn btn-primary" data-bs-dismiss="modal">OK</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        function openRequestModal(docType) {
            document.getElementById('selectedDocType').textContent = docType;
            document.getElementById('hiddenDocType').value = docType;
            const modal = new bootstrap.Modal(document.getElementById('requestModal'));
            modal.show();
        }

        document.getElementById('submitRequestBtn').addEventListener('click', function() {
            const form = document.getElementById('requestForm');
            const formData = new FormData(form);
            formData.append('request_document_ajax', '1');

            // Disable button to prevent double submit
            this.disabled = true;
            this.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Submitting...';

            fetch('request_document.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                // Close the request modal
                bootstrap.Modal.getInstance(document.getElementById('requestModal')).hide();
                // Show success or error
                if (data.success) {
                    const successModal = new bootstrap.Modal(document.getElementById('successModal'));
                    successModal.show();
                } else {
                    alert(data.error || 'Something went wrong. Please try again.');
                }
            })
            .catch(error => {
                alert('Network error. Please try again.');
            })
            .finally(() => {
                // Re-enable button
                this.disabled = false;
                this.innerHTML = '<i class="fas fa-paper-plane me-2"></i>Submit Request';
            });
        });

        // Reset form when modal is closed
        document.getElementById('requestModal').addEventListener('hidden.bs.modal', function () {
            document.getElementById('requestForm').reset();
        });
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/script.js"></script>
</body>
</html>