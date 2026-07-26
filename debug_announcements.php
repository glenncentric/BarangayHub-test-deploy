<?php
require_once __DIR__ . '/config/db.php';

$conn = getDBConnection();

echo "=== ALL ANNOUNCEMENTS IN DATABASE ===\n";
$result = $conn->query("SELECT id, title, image_url, is_active FROM announcements ORDER BY id DESC");
while ($row = $result->fetch_assoc()) {
    $activeStatus = $row['is_active'] ? 'ACTIVE' : 'INACTIVE';
    echo "ID: {$row['id']}, Title: {$row['title']}, image_url: '{$row['image_url']}', Status: $activeStatus\n";
}

echo "\n=== ANNOUNCEMENTS THAT WILL DISPLAY (is_active = TRUE) ===\n";
$result = $conn->query("SELECT id, title, image_url, is_active FROM announcements WHERE is_active = TRUE ORDER BY date DESC");
while ($row = $result->fetch_assoc()) {
    echo "ID: {$row['id']}, Title: {$row['title']}, image_url: '{$row['image_url']}'\n";
    if (!empty($row['image_url'])) {
        $filePath = __DIR__ . '/uploads/announcements/' . $row['image_url'];
        echo "  -> Expected file: $filePath\n";
        echo "  -> File exists: " . (file_exists($filePath) ? 'YES' : 'NO') . "\n";
    }
}

$conn->close();
?>
