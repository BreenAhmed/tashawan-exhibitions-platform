<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "Direct Database Test<br>";

try {
    require_once '../includes/config.php';
    
    echo "Database: " . DB_NAME . "<br>";
    
    // Test direct insert
    $stmt = $pdo->prepare("INSERT INTO news (title_ku, title_ar, title_en, summary_ku, summary_ar, summary_en, category, status, featured, author, link_url) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    
    $result = $stmt->execute([
        'Test Title KU', 'Test Title AR', 'Test Title EN',
        'Test Summary KU', 'Test Summary AR', 'Test Summary EN',
        'Test Category', 'published', 0, 'Test Author', 'https://example.com'
    ]);
    
    if ($result) {
        echo "SUCCESS: Data inserted!<br>";
        $id = $pdo->lastInsertId();
        echo "Inserted ID: " . $id . "<br>";
        
        // Verify it was inserted
        $stmt = $pdo->query("SELECT id, title_ku FROM news WHERE id = $id");
        $row = $stmt->fetch();
        if ($row) {
            echo "Verified: " . $row['title_ku'] . "<br>";
        }
    } else {
        echo "FAILED: Could not insert<br>";
        $error = $stmt->errorInfo();
        echo "Error: " . print_r($error, true);
    }
    
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage();
}
?>
