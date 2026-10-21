<?php
session_start();
require_once '../includes/config.php';

// Check if admin is logged in
if(!isset($_SESSION['admin_logged_in'])) {
   header('Location: login.php');
   exit;
}

// Create videos table if it doesn't exist
try {
    $create_table = "CREATE TABLE IF NOT EXISTS videos (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title_ku VARCHAR(255) NOT NULL,
        title_ar VARCHAR(255),
        title_en VARCHAR(255),
        description_ku TEXT,
        description_ar TEXT,
        description_en TEXT,
        video_url VARCHAR(500),
        video_file VARCHAR(255),
        thumbnail VARCHAR(255),
        category VARCHAR(100),
        status ENUM('published', 'draft', 'archived') DEFAULT 'draft',
        featured TINYINT(1) DEFAULT 0,
        sort_order INT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    $pdo->exec($create_table);
} catch(PDOException $e) {
    error_log("Error creating videos table: " . $e->getMessage());
}

// Delete video
if(isset($_GET['delete'])) {
    try {
        // Get the video info first
        $stmt = $pdo->prepare("SELECT video_file, thumbnail FROM videos WHERE id = ?");
        $stmt->execute([$_GET['delete']]);
        $video = $stmt->fetch();
        
        // Delete associated files
        if($video) {
            if($video['video_file'] && file_exists('../uploads/' . $video['video_file'])) {
                unlink('../uploads/' . $video['video_file']);
            }
            if($video['thumbnail'] && file_exists('../uploads/' . $video['thumbnail'])) {
                unlink('../uploads/' . $video['thumbnail']);
            }
        }
        
        $stmt = $pdo->prepare("DELETE FROM videos WHERE id = ?");
        $stmt->execute([$_GET['delete']]);
        $_SESSION['success'] = 'ڤیدیۆ بە سەرکەوتوویی سڕایەوە';
    } catch(PDOException $e) {
        $_SESSION['error'] = 'هەڵەیەک ڕوویدا لە سڕینەوەی ڤیدیۆ';
    }
    header('Location: video_crud.php');
    exit;
}

// Toggle featured status
if(isset($_GET['toggle_featured'])) {
    try {
        $stmt = $pdo->prepare("UPDATE videos SET featured = CASE WHEN featured = 1 THEN 0 ELSE 1 END WHERE id = ?");
        $stmt->execute([$_GET['toggle_featured']]);
        $_SESSION['success'] = 'دۆخی تایبەت گۆڕدرا';
    } catch(PDOException $e) {
        $_SESSION['error'] = 'هەڵەیەک ڕوویدا';
    }
    header('Location: video_crud.php');
    exit;
}

// Handle form submission for adding/editing videos
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $upload_dir = '../uploads/';
    $video_file = '';
    $thumbnail = '';
    
    // Handle video file upload
    if(isset($_FILES['video']) && $_FILES['video']['error'] == 0) {
        $allowed = ['mp4', 'avi', 'mov', 'wmv', 'flv', 'webm'];
        $filename = $_FILES['video']['name'];
        $filetype = pathinfo($filename, PATHINFO_EXTENSION);
        
        if(in_array(strtolower($filetype), $allowed)) {
            $new_filename = time() . '_video_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $filename);
            $target_file = $upload_dir . $new_filename;
            
            // Check if upload directory exists and is writable
            if(!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            if(move_uploaded_file($_FILES['video']['tmp_name'], $target_file)) {
                $video_file = $new_filename;
                $_SESSION['success'] = 'ڤیدیۆ بە سەرکەوتوویی بارکرا';
            } else {
                $_SESSION['error'] = 'هەڵە لە بارکردنی ڤیدیۆ: ' . error_get_last()['message'];
                error_log("Video upload failed: " . print_r($_FILES['video'], true));
                error_log("Target file: " . $target_file);
                error_log("Upload directory writable: " . (is_writable($upload_dir) ? 'Yes' : 'No'));
            }
        } else {
            $_SESSION['error'] = 'جۆری ڤیدیۆ پەسەندنەکراوە. تەنها: ' . implode(', ', $allowed);
        }
    } elseif(isset($_FILES['video']) && $_FILES['video']['error'] != UPLOAD_ERR_NO_FILE) {
        $_SESSION['error'] = 'هەڵەی بارکردنی ڤیدیۆ: ' . $_FILES['video']['error'];
        error_log("Video upload error: " . $_FILES['video']['error']);
    }
    
    // Handle thumbnail upload
    if(isset($_FILES['thumbnail']) && $_FILES['thumbnail']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $filename = $_FILES['thumbnail']['name'];
        $filetype = pathinfo($filename, PATHINFO_EXTENSION);
        
        if(in_array(strtolower($filetype), $allowed)) {
            $new_filename = time() . '_thumb_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $filename);
            $target_file = $upload_dir . $new_filename;
            
            if(move_uploaded_file($_FILES['thumbnail']['tmp_name'], $target_file)) {
                $thumbnail = $new_filename;
                $_SESSION['success'] = 'وێنەی بچووک بە سەرکەوتوویی بارکرا';
            } else {
                $_SESSION['error'] = 'هەڵە لە بارکردنی وێنەی بچووک';
                error_log("Thumbnail upload failed: " . print_r($_FILES['thumbnail'], true));
            }
        } else {
            $_SESSION['error'] = 'جۆری وێنە پەسەندنەکراوە. تەنها: ' . implode(', ', $allowed);
        }
    } elseif(isset($_FILES['thumbnail']) && $_FILES['thumbnail']['error'] != UPLOAD_ERR_NO_FILE) {
        $_SESSION['error'] = 'هەڵەی بارکردنی وێنە: ' . $_FILES['thumbnail']['error'];
        error_log("Thumbnail upload error: " . $_FILES['thumbnail']['error']);
    }
    
    try {
        if(isset($_POST['edit_id'])) {
            // Update existing video
            $query = "UPDATE videos SET 
                title_ku = ?, title_ar = ?, title_en = ?, 
                description_ku = ?, description_ar = ?, description_en = ?,
                video_url = ?, category = ?, status = ?, featured = ?, sort_order = ?";
            $params = [
                $_POST['title_ku'], $_POST['title_ar'], $_POST['title_en'],
                $_POST['description_ku'], $_POST['description_ar'], $_POST['description_en'],
                $_POST['video_url'], $_POST['category'], $_POST['status'], 
                isset($_POST['featured']) ? 1 : 0, $_POST['sort_order']
            ];
            
            if($video_file) {
                $query .= ", video_file = ?";
                $params[] = $video_file;
            }
            
            if($thumbnail) {
                $query .= ", thumbnail = ?";
                $params[] = $thumbnail;
            }
            
            $query .= " WHERE id = ?";
            $params[] = $_POST['edit_id'];
            
            $stmt = $pdo->prepare($query);
            $stmt->execute($params);
            $_SESSION['success'] = 'ڤیدیۆ بە سەرکەوتوویی نوێکرایەوە';
        } else {
            // Insert new video
            $stmt = $pdo->prepare("INSERT INTO videos (
                title_ku, title_ar, title_en, description_ku, description_ar, description_en,
                video_url, video_file, thumbnail, category, status, featured, sort_order
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            
            $stmt->execute([
                $_POST['title_ku'], $_POST['title_ar'], $_POST['title_en'],
                $_POST['description_ku'], $_POST['description_ar'], $_POST['description_en'],
                $_POST['video_url'], $video_file, $thumbnail, $_POST['category'], $_POST['status'], 
                isset($_POST['featured']) ? 1 : 0, $_POST['sort_order']
            ]);
            $_SESSION['success'] = 'ڤیدیۆ بە سەرکەوتوویی زیادکرا';
        }
    } catch(PDOException $e) {
        $_SESSION['error'] = 'هەڵەیەک ڕوویدا: ' . $e->getMessage();
    }
    
    header('Location: video_crud.php');
    exit;
}

// Get video for editing
$edit_video = null;
if(isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM videos WHERE id = ?");
    $stmt->execute([$_GET['edit']]);
    $edit_video = $stmt->fetch();
}

// Fetch all videos
$videos = $pdo->query("SELECT * FROM videos ORDER BY sort_order ASC, created_at DESC")->fetchAll();
?>

<!DOCTYPE html>
<html dir="rtl" lang="ku">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>بەڕێوەبردنی ڤیدیۆکان</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href='https://mstafanahro.github.io/kurddoblazh/rabar.css' rel='stylesheet'/>
    <style>
        body {
            font-family: 'Rabar', sans-serif;
            background-color: #f8f9fa;
        }
        .card {
            border-radius: 15px;
            border: none;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
        }
        .btn {
            border-radius: 8px;
        }
        .video-preview {
            max-width: 100px;
            max-height: 60px;
            object-fit: cover;
            border-radius: 8px;
        }
    </style>
</head>
<body>

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>
            <i class="bi bi-play-circle me-2"></i>
            بەڕێوەبردنی ڤیدیۆکان
        </h2>
        <a href="index.php" class="btn btn-secondary">
            <i class="bi bi-arrow-left me-1"></i>
            گەڕانەوە
        </a>
    </div>

    <?php if(isset($_SESSION['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <?= $_SESSION['success'] ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php unset($_SESSION['success']); ?>
    <?php endif; ?>

    <?php if(isset($_SESSION['error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <?= $_SESSION['error'] ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php unset($_SESSION['error']); ?>
    <?php endif; ?>

    <div class="row">
        <!-- Form Column -->
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h5><?= $edit_video ? 'دەستکاریکردنی ڤیدیۆ' : 'زیادکردنی ڤیدیۆی نوێ' ?></h5>
                </div>
                <div class="card-body">
                    <form method="POST" enctype="multipart/form-data">
                        <?php if($edit_video): ?>
                            <input type="hidden" name="edit_id" value="<?= $edit_video['id'] ?>">
                        <?php endif; ?>
                        
                        <div class="mb-3">
                            <label class="form-label">ناونیشان کوردی *</label>
                            <input type="text" name="title_ku" class="form-control" required 
                                   value="<?= $edit_video['title_ku'] ?? '' ?>">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">ناونیشان عەرەبی</label>
                            <input type="text" name="title_ar" class="form-control" 
                                   value="<?= $edit_video['title_ar'] ?? '' ?>">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">ناونیشان ئینگلیزی</label>
                            <input type="text" name="title_en" class="form-control" 
                                   value="<?= $edit_video['title_en'] ?? '' ?>">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">وەسف کوردی</label>
                            <textarea name="description_ku" class="form-control" rows="3"><?= $edit_video['description_ku'] ?? '' ?></textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">وەسف عەرەبی</label>
                            <textarea name="description_ar" class="form-control" rows="3"><?= $edit_video['description_ar'] ?? '' ?></textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">وەسف ئینگلیزی</label>
                            <textarea name="description_en" class="form-control" rows="3"><?= $edit_video['description_en'] ?? '' ?></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">لینکی ڤیدیۆ (YouTube, Vimeo, etc.)</label>
                            <input type="url" name="video_url" class="form-control" placeholder="https://..."
                                   value="<?= $edit_video['video_url'] ?? '' ?>">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">فایلی ڤیدیۆ</label>
                            <input type="file" name="video" class="form-control" accept="video/*">
                            <small class="text-muted">فۆرماتی پشتگیری کراو: MP4, AVI, MOV, WMV, FLV, WebM</small>
                            <?php if($edit_video && $edit_video['video_file']): ?>
                                <br><small class="text-success">فایل ئێستا: <?= $edit_video['video_file'] ?></small>
                            <?php endif; ?>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">وێنەی پێشبینی</label>
                            <input type="file" name="thumbnail" class="form-control" accept="image/*">
                            <?php if($edit_video && $edit_video['thumbnail']): ?>
                                <small class="text-muted">وێنەی ئێستا:</small><br>
                                <img src="../uploads/<?= $edit_video['thumbnail'] ?>" class="video-preview mt-1">
                            <?php endif; ?>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">بوار</label>
                            <select name="category" class="form-control">
                                <option value="">هەڵبژاردنی بوار</option>
                                <option value="company" <?= ($edit_video['category'] ?? '') == 'company' ? 'selected' : '' ?>>کۆمپانیا</option>
                                <option value="products" <?= ($edit_video['category'] ?? '') == 'products' ? 'selected' : '' ?>>بەرهەمەکان</option>
                                <option value="testimonials" <?= ($edit_video['category'] ?? '') == 'testimonials' ? 'selected' : '' ?>>شایەتیەکان</option>
                                <option value="tutorials" <?= ($edit_video['category'] ?? '') == 'tutorials' ? 'selected' : '' ?>>ڕێنمایی</option>
                                <option value="events" <?= ($edit_video['category'] ?? '') == 'events' ? 'selected' : '' ?>>ڕووداوەکان</option>
                                <option value="other" <?= ($edit_video['category'] ?? '') == 'other' ? 'selected' : '' ?>>هیتر</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">ڕیزبەندی</label>
                            <input type="number" name="sort_order" class="form-control" 
                                   value="<?= $edit_video['sort_order'] ?? 0 ?>">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">دۆخ</label>
                            <select name="status" class="form-control">
                                <option value="draft" <?= ($edit_video['status'] ?? '') == 'draft' ? 'selected' : '' ?>>ڕەشنووس</option>
                                <option value="published" <?= ($edit_video['status'] ?? '') == 'published' ? 'selected' : '' ?>>بڵاوکراوەتەوە</option>
                                <option value="archived" <?= ($edit_video['status'] ?? '') == 'archived' ? 'selected' : '' ?>>ئەرشیڤکراو</option>
                            </select>
                        </div>
                        
                        <div class="mb-3 form-check">
                            <input type="checkbox" name="featured" class="form-check-input" 
                                   <?= ($edit_video['featured'] ?? 0) ? 'checked' : '' ?>>
                            <label class="form-check-label">ڤیدیۆی تایبەت</label>
                        </div>
                        
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-save me-1"></i>
                            <?= $edit_video ? 'نوێکردنەوە' : 'زیادکردن' ?>
                        </button>
                        
                        <?php if($edit_video): ?>
                            <a href="video_crud.php" class="btn btn-secondary w-100 mt-2">
                                <i class="bi bi-x-circle me-1"></i>
                                هەڵوەشاندنەوە
                            </a>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
        </div>

        <!-- List Column -->
        <div class="col-md-8">
            <div class="card">
                <div class="card-header d-flex justify-content-between">
                    <h5>لیستی ڤیدیۆکان</h5>
                    <span class="badge bg-primary"><?= count($videos) ?> ڤیدیۆ</span>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>پێشبینی</th>
                                    <th>ناونیشان</th>
                                    <th>بوار</th>
                                    <th>جۆر</th>
                                    <th>دۆخ</th>
                                    <th>تایبەت</th>
                                    <th>کردارەکان</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($videos as $video): ?>
                                <tr>
                                    <td>
                                        <?php if($video['thumbnail']): ?>
                                            <img src="../uploads/<?= $video['thumbnail'] ?>" class="video-preview">
                                        <?php else: ?>
                                            <div class="bg-light d-flex align-items-center justify-content-center" 
                                                 style="width: 60px; height: 40px; border-radius: 8px;">
                                                <i class="bi bi-play-circle text-muted"></i>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <strong><?= htmlspecialchars($video['title_ku']) ?></strong>
                                        <?php if($video['description_ku']): ?>
                                            <br><small class="text-muted"><?= substr($video['description_ku'], 0, 50) ?>...</small>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= $video['category'] ?: '-' ?></td>
                                    <td>
                                        <?php if($video['video_url']): ?>
                                            <span class="badge bg-info">لینک</span>
                                        <?php endif; ?>
                                        <?php if($video['video_file']): ?>
                                            <span class="badge bg-success">فایل</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?= $video['status'] == 'published' ? 'success' : ($video['status'] == 'draft' ? 'warning' : 'secondary') ?>">
                                            <?= $video['status'] == 'published' ? 'بڵاوکراوەتەوە' : ($video['status'] == 'draft' ? 'ڕەشنووس' : 'ئەرشیڤکراو') ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="?toggle_featured=<?= $video['id'] ?>" class="btn btn-sm <?= $video['featured'] ? 'btn-warning' : 'btn-outline-warning' ?>">
                                            <i class="bi bi-star<?= $video['featured'] ? '-fill' : '' ?>"></i>
                                        </a>
                                    </td>
                                    <td>
                                        <a href="?edit=<?= $video['id'] ?>" class="btn btn-sm btn-primary">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <a href="?delete=<?= $video['id'] ?>" class="btn btn-sm btn-danger" 
                                           onclick="return confirm('ئایا دڵنیایت کە دەتەوێت ئەم ڤیدیۆیە بسڕیتەوە؟')">
                                            <i class="bi bi-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                
                                <?php if(empty($videos)): ?>
                                <tr>
                                    <td colspan="7" class="text-center py-4">
                                        <i class="bi bi-play-circle text-muted" style="font-size: 2rem;"></i>
                                        <p class="text-muted mt-2">هیچ ڤیدیۆیەک نییە</p>
                                    </td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
