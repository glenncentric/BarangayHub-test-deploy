<?php
require_once __DIR__ . '/config/db.php';

$conn = getDBConnection();
$result = $conn->query("SELECT id, title, image_url FROM announcements WHERE image_url IS NOT NULL AND image_url != ''");

echo "=== Database Image URLs ===\n";
while ($row = $result->fetch_assoc()) {
    echo "ID: {$row['id']}, Title: {$row['title']}, image_url: {$row['image_url']}\n";
    
    // Check if file exists
    $filePath = __DIR__ . '/uploads/announcements/' . $row['image_url'];
    $exists = file_exists($filePath) ? 'EXISTS' : 'NOT FOUND';
    echo "  -> File: $filePath [$exists]\n";
}

echo "\n=== Files in uploads/announcements directory ===\n";
$uploadsDir = __DIR__ . '/uploads/announcements';
if (is_dir($uploadsDir)) {
    $files = scandir($uploadsDir);
    foreach ($files as $file) {
        if ($file !== '.' && $file !== '..') {
            echo "  - $file\n";
        }
    }
} else {
    echo "Directory does not exist: $uploadsDir\n";
}

echo "\n=== Directory Permissions ===\n";
$uploadsDir = __DIR__ . '/uploads';
echo "uploads/: " . (is_writable($uploadsDir) ? 'WRITABLE' : 'NOT WRITABLE') . "\n";
$announcementsDir = __DIR__ . '/uploads/announcements';
echo "uploads/announcements/: " . (is_dir($announcementsDir) ? (is_writable($announcementsDir) ? 'WRITABLE' : 'NOT WRITABLE') : 'DOES NOT EXIST') . "\n";

$conn->close();
?>
