<?php
require_once 'includes/config.php';

echo "<h1>Direct SQL Debug - " . date('Y-m-d H:i:s') . "</h1>";

// Clear any potential caching
$pdo = null;
require_once 'includes/config.php';

// Run the exact same query as MySQL command line
$stmt = $pdo->query("SELECT id, title_ku, image FROM exhibitions WHERE id > 220 AND image IS NOT NULL ORDER BY id DESC LIMIT 5");
$results = $stmt->fetchAll();

echo "<p>Found " . count($results) . " results</p>";

foreach($results as $row) {
    echo "<div style='border: 1px solid #ccc; margin: 10px; padding: 10px;'>";
    echo "<p><strong>ID:</strong> " . $row['id'] . "</p>";
    echo "<p><strong>Title:</strong> " . htmlspecialchars($row['title_ku']) . "</p>";
    echo "<p><strong>Image (raw):</strong> '" . $row['image'] . "'</p>";
    echo "<p><strong>Image (escaped):</strong> '" . htmlspecialchars($row['image']) . "'</p>";
    echo "<p><strong>Image length:</strong> " . strlen($row['image']) . "</p>";
    echo "<p><strong>Image starts with '../':</strong> " . (strpos($row['image'], '../') === 0 ? 'YES' : 'NO') . "</p>";
    echo "</div>";
}
?>
