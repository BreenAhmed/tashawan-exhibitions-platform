<?php
// Simple test to check if exhibition images are working
require_once 'includes/config.php';

// Get a few exhibitions with images
$stmt = $pdo->query("SELECT id, title_ku, image FROM exhibitions WHERE image IS NOT NULL AND image != '' LIMIT 5");
$exhibitions = $stmt->fetchAll();

echo "<h1>Exhibition Images Test</h1>";
echo "<p>Testing if exhibition images are accessible:</p>";

foreach($exhibitions as $exhibition) {
    echo "<div style='border: 1px solid #ccc; margin: 10px; padding: 10px;'>";
    echo "<h3>" . htmlspecialchars($exhibition['title_ku']) . "</h3>";
    echo "<p>Image path: " . htmlspecialchars($exhibition['image']) . "</p>";
    
    // Check if file exists
    $file_path = $exhibition['image'];
    if (file_exists($file_path)) {
        echo "<p style='color: green;'>✓ File exists on server</p>";
        echo "<img src='" . htmlspecialchars($exhibition['image']) . "' style='max-width: 300px; height: auto;' alt='Test Image'>";
    } else {
        echo "<p style='color: red;'>✗ File does not exist on server</p>";
    }
    echo "</div>";
}
?>
