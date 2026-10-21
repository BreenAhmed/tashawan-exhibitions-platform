<?php
header('Content-Type: application/json');
require_once 'includes/config.php';

if (!isset($_GET['photo_id']) || !is_numeric($_GET['photo_id'])) {
    echo json_encode([]);
    exit;
}

$photo_id = (int)$_GET['photo_id'];

try {
    $stmt = $pdo->prepare("SELECT * FROM sub_photos WHERE photo_id = ? ORDER BY sort_order ASC");
    $stmt->execute([$photo_id]);
    $sub_photos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode($sub_photos);
} catch (PDOException $e) {
    echo json_encode([]);
}
?>
