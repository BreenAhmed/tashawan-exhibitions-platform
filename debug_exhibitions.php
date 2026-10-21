<?php
require_once 'includes/config.php';

// Debug database connection
echo "<p>Database: " . DB_NAME . "</p>";
echo "<p>Host: " . DB_HOST . "</p>";

// Get a few exhibitions with images
$stmt = $pdo->query("SELECT id, title_ku, image FROM exhibitions WHERE image IS NOT NULL AND image != '' ORDER BY id DESC LIMIT 10");
$exhibitions = $stmt->fetchAll();

echo "<p>Found " . count($exhibitions) . " exhibitions</p>";

echo "<h1>Exhibition Images Debug</h1>";
echo "<p>Checking database vs display:</p>";

foreach($exhibitions as $exhibition) {
    echo "<div style='border: 1px solid #ccc; margin: 10px; padding: 10px;'>";
    echo "<h3>ID: " . $exhibition['id'] . " - " . htmlspecialchars($exhibition['title_ku']) . "</h3>";
    echo "<p><strong>Database path:</strong> " . htmlspecialchars($exhibition['image']) . "</p>";
    
    // Check if file exists with database path
    if (file_exists($exhibition['image'])) {
        echo "<p style='color: green;'>✓ File exists at database path</p>";
    } else {
        echo "<p style='color: red;'>✗ File does not exist at database path</p>";
    }
    
    // Check if file exists with ../uploads path
    $alt_path = '../' . $exhibition['image'];
    if (file_exists($alt_path)) {
        echo "<p style='color: orange;'>✓ File exists at ../ path: " . htmlspecialchars($alt_path) . "</p>";
    } else {
        echo "<p style='color: red;'>✗ File does not exist at ../ path: " . htmlspecialchars($alt_path) . "</p>";
    }
    
    echo "</div>";
}
?>
