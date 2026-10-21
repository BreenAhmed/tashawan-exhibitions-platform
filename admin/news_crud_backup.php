<?php
session_start();
require_once '../includes/config.php';

// Check if admin is logged in
if(!isset($_SESSION['admin_logged_in'])) {
   header('Location: login.php');
   exit;
}

// Delete news
if(isset($_GET['delete'])) {
   $stmt = $pdo->prepare("DELETE FROM news WHERE id = ?");
   $stmt->execute([$_GET['delete']]);
   header('Location: news_crud.php');
   exit;
}

// Toggle featured status
if(isset($_GET['toggle_featured'])) {
   $stmt = $pdo->prepare("UPDATE news SET featured = NOT featured WHERE id = ?");
   $stmt->execute([$_GET['toggle_featured']]);
   header('Location: news_crud.php');
   exit;
}

// Toggle status
if(isset($_GET['toggle_status'])) {
   $stmt = $pdo->prepare("UPDATE news SET status = CASE WHEN status = 'published' THEN 'draft' ELSE 'published' END WHERE id = ?");
   $stmt->execute([$_GET['toggle_status']]);
   header('Location: news_crud.php');
   exit;
}

// Handle form submission for adding/editing news
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    try {
        $image_path = '';
        if(isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
            $target_dir = "../uploads/";
            if (!file_exists($target_dir)) {
                mkdir($target_dir, 0777, true);
            }
            $image_path = $target_dir . time() . '_' . basename($_FILES['image']['name']);
            move_uploaded_file($_FILES['image']['tmp_name'], $image_path);
        }
    
    if(isset($_POST['edit_id'])) {
        // Update existing news
        $sql = "UPDATE news SET 
            title_ku = ?, title_ar = ?, title_en = ?,
            content_ku = ?, content_ar = ?, content_en = ?,
            summary_ku = ?, summary_ar = ?, summary_en = ?,
            category = ?, status = ?, featured = ?, author = ?, link_url = ?";
        
        $params = [
            $_POST['title_ku'], $_POST['title_ar'], $_POST['title_en'],
            $_POST['content_ku'], $_POST['content_ar'], $_POST['content_en'],
            $_POST['summary_ku'], $_POST['summary_ar'], $_POST['summary_en'],
            $_POST['category'], $_POST['status'], isset($_POST['featured']) ? 1 : 0, $_POST['author'], $_POST['link_url']
        ];
        
        if($image_path) {
            $sql .= ", image = ?";
            $params[] = $image_path;
        }
        
        $sql .= " WHERE id = ?";
        $params[] = $_POST['edit_id'];
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        
        $news_id = $_POST['edit_id'];
    } else {
        // Insert new news
        $sql = "INSERT INTO news (
            title_ku, title_ar, title_en,
            content_ku, content_ar, content_en,
            summary_ku, summary_ar, summary_en,
            category, status, featured, author, image, link_url
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $params = [
            $_POST['title_ku'], $_POST['title_ar'], $_POST['title_en'],
            $_POST['content_ku'], $_POST['content_ar'], $_POST['content_en'],
            $_POST['summary_ku'], $_POST['summary_ar'], $_POST['summary_en'],
            $_POST['category'], $_POST['status'], isset($_POST['featured']) ? 1 : 0, $_POST['author'], $image_path, $_POST['link_url']
        ];
        
        $stmt = $pdo->prepare($sql);
        $result = $stmt->execute($params);
        
        $news_id = $pdo->lastInsertId();
    }
    
    // Handle additional media files
    if(isset($_FILES['media_files']) && !empty($_FILES['media_files']['name'][0])) {
        $target_dir = "../uploads/";
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        
        // Debug: Log the media files
        error_log("Media files received: " . print_r($_FILES['media_files'], true));
        
        foreach($_FILES['media_files']['tmp_name'] as $key => $tmp_name) {
            if($_FILES['media_files']['error'][$key] == 0) {
                $file_name = $_FILES['media_files']['name'][$key];
                $file_size = $_FILES['media_files']['size'][$key];
                
                // Check file size (50MB limit for videos, 10MB for images)
                $file_extension = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                $is_video = in_array($file_extension, ['mp4', 'avi', 'mov', 'wmv', 'flv', 'webm', 'mkv', '3gp', 'm4v']);
                $max_size = $is_video ? 50 * 1024 * 1024 : 10 * 1024 * 1024; // 50MB for videos, 10MB for images
                
                if ($file_size > $max_size) {
                    error_log("File too large: $file_name ($file_size bytes), max allowed: $max_size bytes");
                    continue;
                }
                
                $file_path = $target_dir . time() . '_' . $key . '_' . $file_name;
                
                error_log("Processing file: $file_name, size: $file_size bytes, tmp: $tmp_name, target: $file_path");
                
                if(move_uploaded_file($tmp_name, $file_path)) {
                    // Determine file type - only images allowed
                    $file_extension = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                    $image_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                    
                    if (!in_array($file_extension, $image_extensions)) {
                        error_log("Unsupported file extension: $file_extension - only images allowed");
                        continue; // Skip non-image files
                    }
                    
                    $file_type = 'image';
                    
                    // Store relative path for frontend display
                    $relative_path = 'uploads/' . basename($file_path);
                    
                    error_log("Image file uploaded successfully. Extension: $file_extension, Path: $relative_path");
                    
                    // Insert into news_media table
                    $stmt = $pdo->prepare("INSERT INTO news_media (news_id, file_path, file_type, file_name, sort_order) VALUES (?, ?, ?, ?, ?)");
                    $result = $stmt->execute([
                        $news_id,
                        $relative_path,
                        $file_type,
                        $file_name,
                        0
                    ]);
                    
                    if($result) {
                        error_log("Media inserted into database successfully. ID: " . $pdo->lastInsertId());
                    } else {
                        error_log("Failed to insert media into database: " . print_r($stmt->errorInfo(), true));
                    }
                } else {
                    error_log("Failed to move uploaded file: $tmp_name to $file_path");
                }
            } else {
                error_log("File upload error for key $key: " . $_FILES['media_files']['error'][$key]);
            }
        }
    } else {
        error_log("No media files received or media_files array is empty");
        if(isset($_FILES['media_files'])) {
            error_log("Media files array: " . print_r($_FILES['media_files'], true));
        }
    }
    
        // Set success message in session
        $_SESSION['upload_success'] = true;
        $_SESSION['upload_message'] = 'هەواڵ و فایلەکان بە سەرکەوتوویی زیادکران';
        
        header('Location: news_crud.php');
        exit;
    } catch (Exception $e) {
        $_SESSION['upload_error'] = true;
        $_SESSION['upload_message'] = 'هەڵەیەک ڕوویدا: ' . $e->getMessage();
        header('Location: news_crud.php');
        exit;
    }
}

// Get news for editing
$edit_news = null;
if(isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM news WHERE id = ?");
    $stmt->execute([$_GET['edit']]);
    $edit_news = $stmt->fetch();
}

// Get all news
$sql = "SELECT * FROM news ORDER BY created_at DESC";
$news_list = $pdo->query($sql)->fetchAll();

// Get unique categories
$categories = $pdo->query("SELECT DISTINCT category FROM news WHERE category IS NOT NULL ORDER BY category")->fetchAll();
?>

<!DOCTYPE html>
<html dir="rtl" lang="ku">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>بەڕێوەبردنی هەواڵەکان - Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href='https://mstafanahro.github.io/kurddoblazh/rabar.css' rel='stylesheet'/>
    <style>
        :root {
            --primary-color: #08194D;
            --secondary-color: #1a4b8c;
            --accent-color: #00d4ff;
            --success-color: #28a745;
            --warning-color: #ffc107;
            --danger-color: #dc3545;
        }
        
        body {
            background-color: #f8f9fa;
            font-family: 'Rabar', sans-serif;
        }
        
        .navbar {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color)) !important;
        }
        
        .card {
            border: none;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            border-radius: 15px;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            border: none;
            border-radius: 25px;
            padding: 10px 25px;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(8, 25, 77, 0.3);
        }
        
        .news-card {
            transition: transform 0.3s ease;
        }
        
        .news-card:hover {
            transform: translateY(-5px);
        }
        
        .status-badge {
            font-size: 0.8rem;
            padding: 5px 10px;
            border-radius: 15px;
        }
        
        .featured-badge {
            background: linear-gradient(135deg, #ffd700, #ffed4e);
            color: #000;
            font-weight: bold;
        }
        
        .form-control, .form-select {
            border-radius: 10px;
            border: 2px solid #e9ecef;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: var(--accent-color);
            box-shadow: 0 0 0 0.2rem rgba(0, 212, 255, 0.25);
        }
        
        /* Main Image Section Styling */
        .main-image-section {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border: 2px solid #dee2e6;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
        }
        
        .main-image-section .form-label {
            color: #495057;
            font-weight: 600;
        }
        
        .main-image-section .form-label i {
            font-size: 1.2rem;
        }
        
        /* Additional Media Section Styling */
        .additional-media-section {
            background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%);
            border: 2px solid #90caf9;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
        }
        
        .existing-media-section {
            background: linear-gradient(135deg, #f3e5f5 0%, #e1bee7 100%);
            border: 2px solid #ce93d8;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
        }
        
        .section-header {
            margin-bottom: 1.5rem;
        }
        
        .section-title {
            color: #1976d2;
            font-weight: 600;
            margin-bottom: 0.5rem;
            font-size: 1.1rem;
        }
        
        .section-description {
            color: #666;
            margin-bottom: 0;
            font-size: 0.9rem;
        }
        
        .upload-section {
            background: rgba(255, 255, 255, 0.3);
            padding: 1rem;
            border-radius: 8px;
            border: 1px solid rgba(144, 202, 249, 0.3);
        }
        
        .upload-section .form-label {
            color: #1976d2;
            font-weight: 600;
        }
        
        .upload-section .form-label i {
            font-size: 1.2rem;
        }
        
        .media-list-container {
            background: rgba(255, 255, 255, 0.3);
            border-radius: 8px;
            padding: 1rem;
            border: 1px solid rgba(206, 147, 216, 0.3);
        }
        
        .media-grid {
            display: grid;
            gap: 0.75rem;
        }
        
        .media-item {
            display: flex;
            align-items: center;
            background: white;
            padding: 0.75rem;
            border-radius: 8px;
            border: 1px solid #e0e0e0;
            transition: all 0.3s ease;
        }
        
        .media-item:hover {
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            transform: translateY(-1px);
        }
        
        .media-content {
            flex: 1;
            display: flex;
            justify-content: center;
            align-items: center;
            margin-right: 0.75rem;
        }
        
        .media-thumbnail {
            width: 80px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
            border: 2px solid #e0e0e0;
            transition: all 0.3s ease;
        }
        
        .media-thumbnail:hover {
            transform: scale(1.05);
            border-color: #007bff;
            box-shadow: 0 4px 12px rgba(0, 123, 255, 0.2);
        }
        
        /* Image-specific styling */
        .media-content {
            position: relative;
        }
        
        /* Image hover effects */
        .media-item:hover img.media-thumbnail {
            border-color: #28a745;
            box-shadow: 0 4px 12px rgba(40, 167, 69, 0.3);
        }
        
        .media-actions {
            margin-left: 0.75rem;
        }
        
        .empty-media-state {
            text-align: center;
            padding: 2rem 1rem;
            color: #666;
        }
        
        .empty-media-state i {
            font-size: 3rem;
            margin-bottom: 1rem;
            display: block;
        }
        
        .empty-media-state p {
            margin-bottom: 0.5rem;
            font-weight: 500;
        }
        
        .empty-media-state small {
            color: #999;
        }
        
        /* Ensure file names are completely hidden */
        .media-item *[data-file-name],
        .media-item .file-name,
        .media-item .filename {
            display: none !important;
        }
        
        /* Visual Separator */
        .section-divider {
            border: 3px solid #e9ecef;
            border-radius: 3px;
            margin: 2rem 0;
            opacity: 0.7;
        }
        
        /* Current Image Preview */
        .current-image-preview {
            border: 3px solid #28a745;
            border-radius: 12px;
            padding: 1rem;
            background: #f8fff9;
            margin-top: 1rem;
        }
        
        .current-image-preview img {
            box-shadow: 0 4px 12px rgba(40, 167, 69, 0.2);
        }
        
        /* Info Alert Styling */
        .alert-info {
            background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%);
            border: 2px solid #90caf9;
            color: #1976d2;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="bi bi-newspaper me-2"></i>
                بەڕێوەبردنی هەواڵەکان
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="index.php">
                    <i class="bi bi-arrow-left me-1"></i>
                    گەڕانەوە بۆ پانێڵی ئەدمین
                </a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="row">
            <!-- Add/Edit News Form -->
            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">
                            <i class="bi bi-plus-circle me-2"></i>
                            <?= $edit_news ? 'دەستکاریکردنی هەواڵ' : 'زیادکردنی هەواڵی نوێ' ?>
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if(isset($_SESSION['upload_success']) && $_SESSION['upload_success']): ?>
                            <div class="alert alert-success alert-dismissible fade show" role="alert">
                                <i class="bi bi-check-circle me-2"></i>
                                <?= $_SESSION['upload_message'] ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                            <?php 
                            unset($_SESSION['upload_success']);
                            unset($_SESSION['upload_message']);
                            ?>
                        <?php endif; ?>
                        
                        <form method="POST" enctype="multipart/form-data">
                            <?php if($edit_news): ?>
                                <input type="hidden" name="edit_id" value="<?= $edit_news['id'] ?>">
                            <?php endif; ?>
                            
                            <!-- Title Fields -->
                            <div class="mb-3">
                                <label class="form-label">ناونیشان (کوردی) *</label>
                                <input type="text" class="form-control" name="title_ku" 
                                       value="<?= $edit_news ? htmlspecialchars($edit_news['title_ku']) : '' ?>" required>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">ناونیشان (عەرەبی)</label>
                                <input type="text" class="form-control" name="title_ar" 
                                       value="<?= $edit_news ? htmlspecialchars($edit_news['title_ar']) : '' ?>">
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">ناونیشان (ئینگلیزی)</label>
                                <input type="text" class="form-control" name="title_en" 
                                       value="<?= $edit_news ? htmlspecialchars($edit_news['title_en']) : '' ?>">
                            </div>
                            
                            <!-- Summary Fields -->
                            <div class="mb-3">
                                <label class="form-label">کورتە (کوردی)</label>
                                <textarea class="form-control" name="summary_ku" rows="3"><?= $edit_news ? htmlspecialchars($edit_news['summary_ku']) : '' ?></textarea>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">کورتە (عەرەبی)</label>
                                <textarea class="form-control" name="summary_ar" rows="3"><?= $edit_news ? htmlspecialchars($edit_news['summary_ar']) : '' ?></textarea>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">کورتە (ئینگلیزی)</label>
                                <textarea class="form-control" name="summary_en" rows="3"><?= $edit_news ? htmlspecialchars($edit_news['summary_en']) : '' ?></textarea>
                            </div>
                            
                            <!-- Content Fields -->
                            <div class="mb-3">
                                <label class="form-label">ناوەڕۆک (کوردی)</label>
                                <textarea class="form-control" name="content_ku" rows="4"><?= $edit_news ? htmlspecialchars($edit_news['content_ku']) : '' ?></textarea>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">ناوەڕۆک (عەرەبی)</label>
                                <textarea class="form-control" name="content_ar" rows="4"><?= $edit_news ? htmlspecialchars($edit_news['content_ar']) : '' ?></textarea>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">ناوەڕۆک (ئینگلیزی)</label>
                                <textarea class="form-control" name="content_en" rows="4"><?= $edit_news ? htmlspecialchars($edit_news['content_en']) : '' ?></textarea>
                            </div>
                            
                            <!-- Other Fields -->
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">کاتیگۆری</label>
                                        <select class="form-select" name="category">
                                            <option value="Company News" <?= ($edit_news && $edit_news['category'] == 'Company News') ? 'selected' : '' ?>>Company News</option>
                                            <option value="Events" <?= ($edit_news && $edit_news['category'] == 'Events') ? 'selected' : '' ?>>Events</option>
                                            <option value="Awards" <?= ($edit_news && $edit_news['category'] == 'Awards') ? 'selected' : '' ?>>Awards</option>
                                            <option value="Technology" <?= ($edit_news && $edit_news['category'] == 'Technology') ? 'selected' : '' ?>>Technology</option>
                                            <option value="Business" <?= ($edit_news && $edit_news['category'] == 'Business') ? 'selected' : '' ?>>Business</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">دۆخ</label>
                                        <select class="form-select" name="status">
                                            <option value="draft" <?= ($edit_news && $edit_news['status'] == 'draft') ? 'selected' : '' ?>>Draft</option>
                                            <option value="published" <?= ($edit_news && $edit_news['status'] == 'published') ? 'selected' : '' ?>>Published</option>
                                            <option value="archived" <?= ($edit_news && $edit_news['status'] == 'archived') ? 'selected' : '' ?>>Archived</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">نووسەر</label>
                                        <input type="text" class="form-control" name="author" 
                                               value="<?= $edit_news ? htmlspecialchars($edit_news['author']) : 'Admin' ?>">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <div class="form-check mt-4">
                                            <input class="form-check-input" type="checkbox" name="featured" value="1" 
                                                   <?= ($edit_news && $edit_news['featured']) ? 'checked' : '' ?>>
                                            <label class="form-check-label">هەواڵی تایبەت</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Main Featured Image (Displayed in News List) -->
                            <div class="main-image-section">
                                <label class="form-label">
                                    <i class="bi bi-image text-primary me-2"></i>
                                    <strong><?= $t['main_featured_image'] ?? 'وێنەی سەرەکی' ?></strong>
                                    <br><small class="text-muted">(لە لیستی هەواڵەکان دەردەکەوێت)</small>
                                </label>
                                <?php if($edit_news && $edit_news['image']): ?>
                                    <div class="current-image-preview">
                                        <small class="text-success"><?= $t['current_main_image'] ?? 'Current main image' ?></small>
                                        <div class="mt-1">
                                            <img src="../<?= $edit_news['image'] ?>" alt="Current main image" 
                                                 style="max-width: 150px; max-height: 100px; object-fit: cover; border-radius: 8px;">
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <input type="file" class="form-control" name="image" accept="image/*" required>
                                    <small class="text-muted"><?= $t['main_image_description'] ?? 'This is the main image that appears in the news list and overview' ?></small>
                                <?php endif; ?>
                            </div>
                            
                            <!-- Link URL Field -->
                            <div class="mb-3">
                                <label class="form-label">لینک (ئەپشکە)</label>
                                <input type="url" class="form-control" name="link_url" 
                                       value="<?= $edit_news ? htmlspecialchars($edit_news['link_url']) : '' ?>" 
                                       placeholder="https://example.com">
                                <small class="text-muted">لینکێک بۆ زانیاری زیاتر (ئەپشکە)</small>
                            </div>
                            
                            <!-- Visual Separator -->
                            <hr class="my-4" style="border: 2px solid #e9ecef; border-radius: 2px;">
                            
                            <!-- Additional Media Files (Only Visible After Clicking Read More) -->
                            <div class="additional-media-section">
                                <div class="section-header">
                                    <h6 class="section-title">
                                        <i class="bi bi-collection text-success me-2"></i>
                                        <?= $t['additional_media_files'] ?? 'فایلەکانی میدیای زیادە' ?>
                                    </h6>
                                    <p class="section-description">
                                        <?= $t['additional_media_description'] ?? 'ئەم فایلانە تەنها دوای کلیککردنی "زیاتر بخوێنەوە" لە پەڕەی هەواڵ دەردەکەون' ?>
                                    </p>
                                </div>
                                
                                <div class="upload-section">
                                    <label class="form-label">
                                        <i class="bi bi-upload text-primary me-2"></i>
                                        <strong>هەڵبژاردنی فایلەکان</strong>
                                    </label>
                                    <input type="file" class="form-control" name="media_files[]" 
                                           accept="image/*" 
                                           multiple>
                                    <small class="text-muted">
                                        <i class="bi bi-info-circle me-1"></i>
                                        پشتگیریکردن لە: JPG, PNG, GIF, WebP
                                    </small>
                                    <div class="mt-1">
                                        <small class="text-warning">
                                            <i class="bi bi-exclamation-triangle me-1"></i>
                                            سنووری قەبارە: وێنە 10MB
                                        </small>
                                    </div>
                                </div>
                            </div>
                            
                            <?php if($edit_news): ?>
                                <!-- Display existing additional media files -->
                                <div class="existing-media-section">
                                    <div class="section-header">
                                        <h6 class="section-title">
                                            <i class="bi bi-files text-info me-2"></i>
                                            <?= $t['additional_media_files'] ?? 'فایلەکانی میدیای زیادە' ?>
                                        </h6>
                                        <p class="section-description">
                                            <?= $t['additional_media_explanation'] ?? 'تەنها لە پەڕەی هەواڵ دەردەکەون' ?>
                                        </p>
                                    </div>
                                    
                                    <div id="existing-media" class="media-list-container">
                                        <?php
                                        // Select only image files for display
                                        $media_stmt = $pdo->prepare("SELECT id, file_path FROM news_media WHERE news_id = ? AND file_type = 'image' ORDER BY sort_order ASC");
                                        $media_stmt->execute([$edit_news['id']]);
                                        $existing_media = $media_stmt->fetchAll();
                                        
                                        // Debug: Check what we're getting
                                        if ($existing_media) {
                                            error_log("Image data for news " . $edit_news['id'] . ": " . print_r($existing_media, true));
                                        }
                                        ?>
                                        <?php if($existing_media): ?>
                                            <div class="media-grid">
                                                <?php foreach($existing_media as $media): ?>
                                                    <div class="media-item" data-media-id="<?= $media['id'] ?>">
                                                        <div class="media-content">
                                                            <?php 
                                                            // Fix file path for display
                                                            $display_path = $media['file_path'];
                                                            if (strpos($display_path, 'uploads/') === 0) {
                                                                $display_path = '../' . $display_path;
                                                            }
                                                            ?>
                                                            <img src="<?= htmlspecialchars($display_path) ?>" alt="Media" class="media-thumbnail" onerror="this.style.display='none'">
                                                            <div class="media-fallback" style="display: none;">
                                                                <i class="bi bi-image text-primary" style="font-size: 2rem;"></i>
                                                            </div>
                                                        </div>
                                                        <div class="media-actions">
                                                            <button type="button" class="btn btn-sm btn-outline-danger" onclick="deleteMedia(<?= $media['id'] ?>)">
                                                                <i class="bi bi-trash"></i>
                                                            </button>
                                                        </div>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php else: ?>
                                            <div class="empty-media-state">
                                                <i class="bi bi-folder-open text-muted"></i>
                                                <p><?= $t['no_additional_media'] ?? 'هیچ فایلێکی میدیای زیادە نییە' ?></p>
                                                <small><?= $t['additional_media_explanation'] ?? 'فایلەکان تەنها دوای کلیککردنی "زیاتر بخوێنەوە" دەردەکەون' ?></small>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                            

                            
                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-save me-2"></i>
                                    <?= $edit_news ? 'نوێکردنەوە' : 'زیادکردن' ?>
                                </button>
                                
                                <?php if($edit_news): ?>
                                    <a href="news_crud.php" class="btn btn-secondary">
                                        <i class="bi bi-x-circle me-2"></i>
                                        هەڵوەشاندنەوە
                                    </a>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            
            <!-- News List -->
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0">
                            <i class="bi bi-list-ul me-2"></i>
                            لیستی هەواڵەکان
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if(empty($news_list)): ?>
                            <div class="text-center py-4">
                                <i class="bi bi-newspaper" style="font-size: 3rem; color: #ccc;"></i>
                                <p class="text-muted mt-2">هیچ هەواڵێک نەدۆزرایەوە</p>
                            </div>
                        <?php else: ?>
                            <div class="row">
                                <?php foreach($news_list as $news): ?>
                                    <div class="col-md-6 mb-3">
                                        <div class="card news-card h-100">
                                            <div class="card-body">
                                                <div class="d-flex justify-content-between align-items-start mb-2">
                                                    <span class="status-badge badge bg-<?= $news['status'] == 'published' ? 'success' : ($news['status'] == 'draft' ? 'warning' : 'secondary') ?>">
                                                        <?= ucfirst($news['status']) ?>
                                                    </span>
                                                    <?php if($news['featured']): ?>
                                                        <span class="featured-badge badge">⭐ Featured</span>
                                                    <?php endif; ?>
                                                </div>
                                                
                                                <h6 class="card-title"><?= htmlspecialchars($news['title_ku']) ?></h6>
                                                
                                                <?php if($news['summary_ku']): ?>
                                                    <p class="card-text small text-muted">
                                                        <?= htmlspecialchars(substr($news['summary_ku'], 0, 100)) ?>...
                                                    </p>
                                                <?php endif; ?>
                                                
                                                <div class="mb-2">
                                                    <small class="text-muted">
                                                        <i class="bi bi-tag me-1"></i>
                                                        <?= htmlspecialchars($news['category']) ?>
                                                    </small>
                                                    <br>
                                                    <small class="text-muted">
                                                        <i class="bi bi-person me-1"></i>
                                                        <?= htmlspecialchars($news['author']) ?>
                                                    </small>
                                                    <br>
                                                    <small class="text-muted">
                                                        <i class="bi bi-calendar me-1"></i>
                                                        <?= date('Y-m-d', strtotime($news['created_at'])) ?>
                                                    </small>
                                                </div>
                                                
                                                <div class="btn-group w-100" role="group">
                                                    <a href="?edit=<?= $news['id'] ?>" class="btn btn-sm btn-outline-primary">
                                                        <i class="bi bi-pencil"></i>
                                                    </a>
                                                    <a href="?toggle_featured=<?= $news['id'] ?>" class="btn btn-sm btn-outline-warning">
                                                        <i class="bi bi-star<?= $news['featured'] ? '-fill' : '' ?>"></i>
                                                    </a>
                                                    <a href="?toggle_status=<?= $news['id'] ?>" class="btn btn-sm btn-outline-info">
                                                        <i class="bi bi-toggle-<?= $news['status'] == 'published' ? 'on' : 'off' ?>"></i>
                                                    </a>
                                                    <a href="?delete=<?= $news['id'] ?>" class="btn btn-sm btn-outline-danger" 
                                                       onclick="return confirm('دڵنیای لە سڕینەوەی ئەم هەواڵە؟')">
                                                        <i class="bi bi-trash"></i>
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        function deleteMedia(mediaId) {
            if (confirm('دڵنیای لە سڕینەوەی ئەم فایلە؟')) {
                fetch('delete_media.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'media_id=' + mediaId
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Remove the media item from the DOM using data attribute
                        const mediaItem = document.querySelector(`[data-media-id="${mediaId}"]`);
                        if (mediaItem) {
                            mediaItem.remove();
                        }
                        
                        // Show success message
                        alert('فایل بە سەرکەوتوویی سڕایەوە');
                    } else {
                        alert('هەڵە لە سڕینەوەی فایل: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('هەڵە لە سڕینەوەی فایل');
                });
            }
        }
        
        // Handle media loading errors and show fallbacks
        document.addEventListener('DOMContentLoaded', function() {
            const mediaItems = document.querySelectorAll('.media-item');
            mediaItems.forEach(function(item) {
                const img = item.querySelector('img');
                const fallback = item.querySelector('.media-fallback');
                
                if (img && fallback) {
                    img.addEventListener('error', function() {
                        img.style.display = 'none';
                        fallback.style.display = 'block';
                    });
                }
            });
        });
    </script>
</body>
</html>

