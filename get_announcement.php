<?php
// =============================================
// FILE: get_announcement.php
// AJAX endpoint for fetching announcement details
// =============================================
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $conn = getDBConnection();
    
    $stmt = $conn->prepare("SELECT id, title, category, description, date FROM announcements WHERE id = ? AND is_active = TRUE");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($announcement = $result->fetch_assoc()) {
        header('Content-Type: application/json');
        echo json_encode($announcement);
    } else {
        http_response_code(404);
        echo json_encode(['error' => 'Announcement not found']);
    }
    
    $stmt->close();
    $conn->close();
} else {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid request']);
}
?>