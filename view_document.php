<?php
// =============================================
// FILE: view_document.php
// Print-friendly document view (no dompdf required)
// =============================================

require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

// Check if user is logged in
if (!isLoggedIn()) {
    die('You must be logged in to access this.');
}

// Get request ID
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$id) {
    die('Invalid request.');
}

// Fetch request data – ensure it belongs to the logged-in user and is Approved
$conn = getDBConnection();
$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT dr.*, u.name, u.address, u.contact, u.email 
                        FROM document_requests dr 
                        JOIN users u ON dr.user_id = u.id 
                        WHERE dr.id = ? AND dr.user_id = ? AND dr.status = 'Approved'");
$stmt->bind_param("ii", $id, $user_id);
$stmt->execute();
$result = $stmt->get_result();
$doc = $result->fetch_assoc();
$stmt->close();
$conn->close();

if (!$doc) {
    die('Request not found, not approved, or does not belong to you.');
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Document - <?php echo htmlspecialchars($doc['document_type']); ?></title>
    <style>
        /* Print-friendly styles */
        body {
            font-family: Arial, sans-serif;
            margin: 40px;
            background: #fff;
            color: #000;
        }
        @media print {
            body { margin: 20px; }
            .no-print { display: none; }
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #283618;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }
        .header h1 {
            color: #283618;
            font-size: 24px;
            margin: 0;
        }
        .header h2 {
            color: #606c38;
            font-size: 18px;
            margin: 5px 0 0;
        }
        .content {
            margin: 20px 0;
        }
        .content p {
            line-height: 1.6;
        }
        .details {
            margin: 20px 0;
            padding: 20px;
            background: #f4f7ef;
            border-radius: 8px;
        }
        .details table {
            width: 100%;
            border-collapse: collapse;
        }
        .details td {
            padding: 6px 10px;
        }
        .details .label {
            font-weight: bold;
            width: 30%;
        }
        .footer {
            margin-top: 40px;
            border-top: 1px solid #e8eddd;
            padding-top: 20px;
            text-align: center;
            font-size: 12px;
            color: #6b5e4a;
        }
        .signature {
            margin-top: 40px;
            display: flex;
            justify-content: space-between;
        }
        .signature .block {
            width: 45%;
        }
        .signature .line {
            border-top: 1px solid #283618;
            margin-top: 40px;
            padding-top: 10px;
            font-size: 14px;
        }
        .toolbar {
            text-align: center;
            margin-bottom: 20px;
        }
        .toolbar button {
            padding: 8px 20px;
            background: #606c38;
            color: #fff;
            border: none;
            border-radius: 50px;
            cursor: pointer;
            font-size: 14px;
        }
        .toolbar button:hover {
            background: #283618;
        }
    </style>
</head>
<body>
    <div class="toolbar no-print">
        <button onclick="window.print()"><i class="fas fa-print"></i> Print / Save as PDF</button>
    </div>

    <div class="header">
        <h1>Barangay Hub</h1>
        <h2>OFFICIAL DOCUMENT</h2>
    </div>
    <div class="content">
        <p>This is to certify that the document request for <strong><?php echo htmlspecialchars($doc['document_type']); ?></strong> has been approved.</p>
        <div class="details">
            <table>
                <tr><td class="label">Request ID:</td><td><?php echo $doc['id']; ?></td></tr>
                <tr><td class="label">Resident Name:</td><td><?php echo htmlspecialchars($doc['name']); ?></td></tr>
                <tr><td class="label">Address:</td><td><?php echo htmlspecialchars($doc['address']); ?></td></tr>
                <tr><td class="label">Contact:</td><td><?php echo htmlspecialchars($doc['contact']); ?></td></tr>
                <tr><td class="label">Email:</td><td><?php echo htmlspecialchars($doc['email']); ?></td></tr>
                <tr><td class="label">Document Type:</td><td><?php echo htmlspecialchars($doc['document_type']); ?></td></tr>
                <tr><td class="label">Purpose:</td><td><?php echo htmlspecialchars($doc['purpose'] ?: 'Not specified'); ?></td></tr>
                <tr><td class="label">Date Requested:</td><td><?php echo date('F d, Y', strtotime($doc['requested_at'])); ?></td></tr>
                <tr><td class="label">Date Approved:</td><td><?php echo date('F d, Y', strtotime($doc['updated_at'])); ?></td></tr>
            </table>
        </div>
        <p>This document serves as official confirmation of the resident's request and approval. Please present this document when required.</p>
    </div>
    <div class="signature">
        <div class="block">
            <div class="line">Barangay Captain</div>
        </div>
        <div class="block">
            <div class="line">Resident</div>
        </div>
    </div>
    <div class="footer">
        This is a computer-generated document. No signature is required.<br>
        Barangay Hub System &copy; <?php echo date('Y'); ?>
    </div>

    <script>
        // Automatically trigger print dialog when page loads? (optional)
        // window.onload = function() { window.print(); };
    </script>
</body>
</html>