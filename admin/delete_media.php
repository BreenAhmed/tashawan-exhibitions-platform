<?php
session_start();
require_once '../includes/config.php';

// Check if admin is logged in
if(!isset($_SESSION['admin_logged_in'])) {
    echo json_encode(['success' => false, 'message' => 'Not authorized']);
    exit;
}

// Check if media_id is provided
if(!isset($_POST['media_id'])) {
    echo json_encode(['success' => false, 'message' => 'Media ID is required']);
    exit;
}

$media_id = $_POST['media_id'];

try {
    // Get media file info before deletion
    $stmt = $pdo->prepare("SELECT * FROM news_media WHERE id = ?");
    $stmt->execute([$media_id]);
    $media = $stmt->fetch();
    
    if(!$media) {
        echo json_encode(['success' => false, 'message' => 'Media not found']);
        exit;
    }
    
    // Delete from database
    $stmt = $pdo->prepare("DELETE FROM news_media WHERE id = ?");
    $stmt->execute([$media_id]);
    
    // Delete physical file if it exists
    if($media['file_path'] && file_exists('../' . $media['file_path'])) {
        unlink('../' . $media['file_path']);
    }
    
    echo json_encode(['success' => true, 'message' => 'Media deleted successfully']);
    
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
