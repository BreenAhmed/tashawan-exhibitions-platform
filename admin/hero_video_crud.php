<?php
session_start();
require_once '../includes/config.php';

// Check if admin is logged in
if(!isset($_SESSION['admin_logged_in'])) {
   header('Location: login.php');
   exit;
}

// Create hero_videos table if it doesn't exist
try {
    $create_table = "CREATE TABLE IF NOT EXISTS hero_videos (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title_ku VARCHAR(255) NOT NULL,
        title_ar VARCHAR(255),
        title_en VARCHAR(255),
        subtitle_ku VARCHAR(255),
        subtitle_ar VARCHAR(255),
        subtitle_en VARCHAR(255),
        description_ku TEXT,
        description_ar TEXT,
        description_en TEXT,
        video_file VARCHAR(255),
        link_url VARCHAR(500),
        video_url VARCHAR(500),
        status ENUM('active', 'inactive') DEFAULT 'active',
        sort_order INT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    $pdo->exec($create_table);
    
    // Insert default hero video if table is empty
    $check_empty = $pdo->query("SELECT COUNT(*) FROM hero_videos")->fetchColumn();
    if ($check_empty == 0) {
        $default_video = "INSERT INTO hero_videos (
            title_ku, title_ar, title_en, 
            subtitle_ku, subtitle_ar, subtitle_en,
            link_url, video_file
        ) VALUES (
            'Tashwan Group', 'مجموعة تاشوان', 'Tashwan Group',
            'پێشکەوتووترین چارەسەری پیشەیی', 'أحدث الحلول المهنية', 'Leading Innovation in Business Solutions',
            '', 'video.MP4'
        )";
        $pdo->exec($default_video);
    }
} catch(PDOException $e) {
    error_log("Error creating hero_videos table: " . $e->getMessage());
}

// Delete hero video
if(isset($_GET['delete'])) {
    try {
        // Get the video info first
        $stmt = $pdo->prepare("SELECT video_file FROM hero_videos WHERE id = ?");
        $stmt->execute([$_GET['delete']]);
        $video = $stmt->fetch();
        
        // Delete associated files (except the default video.MP4)
        if($video && $video['video_file'] && $video['video_file'] != 'video.MP4') {
            if(file_exists('../uploads/' . $video['video_file'])) {
                unlink('../uploads/' . $video['video_file']);
            }
        }
        
        $stmt = $pdo->prepare("DELETE FROM hero_videos WHERE id = ?");
        $stmt->execute([$_GET['delete']]);
        $_SESSION['success'] = 'ڤیدیۆی سەرەکی بە سەرکەوتوویی سڕایەوە';
    } catch(PDOException $e) {
        $_SESSION['error'] = 'هەڵەیەک ڕوویدا لە سڕینەوەی ڤیدیۆی سەرەکی';
    }
    header('Location: hero_video_crud.php');
    exit;
}



// Handle form submission for adding/editing hero videos
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $upload_dir = '../uploads/';
    $video_file = '';
    
    // Handle video file upload
    if(isset($_FILES['video']) && $_FILES['video']['error'] == 0) {
        $allowed = ['mp4', 'avi', 'mov', 'wmv', 'flv', 'webm', 'MP4'];
        $filename = $_FILES['video']['name'];
        $filetype = pathinfo($filename, PATHINFO_EXTENSION);
        
        if(in_array(strtolower($filetype), $allowed)) {
            $new_filename = time() . '_hero_video_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $filename);
            $target_file = $upload_dir . $new_filename;
            
            // Check if upload directory exists and is writable
            if(!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            if(move_uploaded_file($_FILES['video']['tmp_name'], $target_file)) {
                $video_file = $new_filename;
                $_SESSION['success'] = 'ڤیدیۆی سەرەکی بە سەرکەوتوویی بارکرا';
            } else {
                $_SESSION['error'] = 'هەڵە لە بارکردنی ڤیدیۆی سەرەکی: ' . error_get_last()['message'];
                error_log("Hero video upload failed: " . print_r($_FILES['video'], true));
            }
        } else {
            $_SESSION['error'] = 'جۆری ڤیدیۆ پەسەندنەکراوە. تەنها: ' . implode(', ', $allowed);
        }
    } elseif(isset($_FILES['video']) && $_FILES['video']['error'] != UPLOAD_ERR_NO_FILE) {
        $_SESSION['error'] = 'هەڵەی بارکردنی ڤیدیۆی سەرەکی: ' . $_FILES['video']['error'];
        error_log("Hero video upload error: " . $_FILES['video']['error']);
    }
    
    try {
        if(isset($_POST['edit_id'])) {
            // Update existing hero video
            $query = "UPDATE hero_videos SET 
                title_ku = ?, title_ar = ?, title_en = ?, 
                subtitle_ku = ?, subtitle_ar = ?, subtitle_en = ?,
                link_url = ?";
            $params = [
                $_POST['title_ku'], $_POST['title_ar'], $_POST['title_en'],
                $_POST['subtitle_ku'], $_POST['subtitle_ar'], $_POST['subtitle_en'],
                $_POST['link_url'] ?? ''
            ];
            
            if($video_file) {
                $query .= ", video_file = ?";
                $params[] = $video_file;
            }
            
            $query .= " WHERE id = ?";
            $params[] = $_POST['edit_id'];
            
            $stmt = $pdo->prepare($query);
            $stmt->execute($params);
            $_SESSION['success'] = 'ڤیدیۆی سەرەکی بە سەرکەوتوویی نوێکرایەوە';
        } else {
            // Insert new hero video
            $stmt = $pdo->prepare("INSERT INTO hero_videos (
                title_ku, title_ar, title_en, 
                subtitle_ku, subtitle_ar, subtitle_en,
                link_url, video_file
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            
            $stmt->execute([
                $_POST['title_ku'], $_POST['title_ar'], $_POST['title_en'],
                $_POST['subtitle_ku'], $_POST['subtitle_ar'], $_POST['subtitle_en'],
                $_POST['link_url'] ?? '', $video_file
            ]);
            $_SESSION['success'] = 'ڤیدیۆی سەرەکی بە سەرکەوتوویی زیادکرا';
        }
    } catch(PDOException $e) {
        $_SESSION['error'] = 'هەڵەیەک ڕوویدا: ' . $e->getMessage();
    }
    
    header('Location: hero_video_crud.php');
    exit;
}

// Get hero video for editing
$edit_video = null;
if(isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM hero_videos WHERE id = ?");
    $stmt->execute([$_GET['edit']]);
    $edit_video = $stmt->fetch();
}

// Fetch all hero videos
try {
    $stmt = $pdo->prepare("SELECT * FROM hero_videos ORDER BY created_at DESC");
    $stmt->execute();
    $hero_videos = $stmt->fetchAll();
} catch(PDOException $e) {
    $hero_videos = [];
    error_log("Error fetching hero videos: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html dir="rtl" lang="ku">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>بەڕێوەبردنی ڤیدیۆی سەرەکی</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href='https://mstafanahro.github.io/kurddoblazh/rabar.css' rel='stylesheet'/>
    <style>
        :root {
            --primary-color: #08194D;
            --primary-dark: #ffffff;
            --secondary-color: #ffffff;
            --accent-color: #FF4081;
            --bg-color: #F5F5F5;
            --card-bg: #FFFFFF;
            --text-primary: #212121;
            --text-secondary: #757575;
            --card-shadow: 0 2px 4px rgba(0,0,0,0.1);
            --hover-shadow: 0 4px 8px rgba(0,0,0,0.2);
            --font-primary: 'Rabar', sans-serif;
        }

        body {
            background-color: var(--primary-color);
            font-family: var(--font-primary) !important;
            color: var(--text-primary);
        }

        .navbar {
            background: white !important;
            padding: 1rem 0;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .navbar-brand {
            font-size: 1.5rem;
            font-weight: bold;
            color: var(--primary-color) !important;
        }

        .nav-link {
            color: var(--text-primary) !important;
            transition: all 0.3s ease;
        }

        .nav-link:hover {
            color: var(--primary-color) !important;
            transform: translateY(-2px);
        }

        .table {
            background: var(--card-bg);
            border-radius: 10px;
            overflow: hidden;
            box-shadow: var(--card-shadow);
        }

        .table thead {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: white;
        }

        .table th {
            font-weight: 500;
            text-transform: uppercase;
            font-size: 0.9rem;
            padding: 1rem;
        }

        .table td {
            padding: 1rem;
            vertical-align: middle;
        }

        .table tbody tr {
            transition: all 0.3s ease;
        }

        .table tbody tr:hover {
            background-color: rgba(0,0,0,0.02);
            transform: scale(1.01);
        }

        .btn {
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: var(--hover-shadow);
        }

        .card {
            background: var(--card-bg);
            border-radius: 15px;
            box-shadow: var(--card-shadow);
            border: none;
            transition: all 0.3s ease;
        }

        .card:hover {
            transform: translateY(-5px);
            box-shadow: var(--hover-shadow);
        }

        .form-control, .form-select {
            border-radius: 8px;
            border: 2px solid #e0e0e0;
            transition: all 0.3s ease;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(8, 25, 77, 0.25);
        }

        .alert {
            border-radius: 10px;
            border: none;
        }



        .video-preview {
            max-width: 200px;
            max-height: 150px;
            border-radius: 8px;
            object-fit: cover;
        }

        .back-btn {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: white;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s ease;
        }

        .back-btn:hover {
            color: white;
            transform: translateY(-2px);
            box-shadow: var(--hover-shadow);
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-light">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="bi bi-camera-video me-2"></i>
                بەڕێوەبردنی ڤیدیۆی سەرەکی
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="index.php">
                    <i class="bi bi-house me-1"></i>
                    سەرەکی
                </a>
                <a class="nav-link" href="video_crud.php">
                    <i class="bi bi-collection-play me-1"></i>
                    ڤیدیۆکان
                </a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <!-- Back Button -->
        <div class="mb-4">
            <a href="index.php" class="back-btn">
                <i class="bi bi-arrow-right me-2"></i>
                گەڕانەوە بۆ سەرەکی
            </a>
        </div>

        <!-- Success/Error Messages -->
        <?php if(isset($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="bi bi-check-circle me-2"></i>
                <?= $_SESSION['success'] ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>

        <?php if(isset($_SESSION['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle me-2"></i>
                <?= $_SESSION['error'] ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>

        <!-- Add/Edit Form -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="bi bi-plus-circle me-2"></i>
                    <?= $edit_video ? 'دەستکاریکردنی ڤیدیۆی سەرەکی' : 'زیادکردنی ڤیدیۆی سەرەکی' ?>
                </h5>
            </div>
            <div class="card-body">
                <form method="POST" enctype="multipart/form-data">
                    <?php if($edit_video): ?>
                        <input type="hidden" name="edit_id" value="<?= $edit_video['id'] ?>">
                    <?php endif; ?>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">ناونیشان (کوردی)</label>
                            <input type="text" class="form-control" name="title_ku" 
                                   value="<?= $edit_video ? htmlspecialchars($edit_video['title_ku']) : '' ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">ناونیشان (عەرەبی)</label>
                            <input type="text" class="form-control" name="title_ar" 
                                   value="<?= $edit_video ? htmlspecialchars($edit_video['title_ar']) : '' ?>">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">ناونیشان (ئینگلیزی)</label>
                            <input type="text" class="form-control" name="title_en" 
                                   value="<?= $edit_video ? htmlspecialchars($edit_video['title_en']) : '' ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">ناونیشانی لاوەکی (کوردی)</label>
                            <input type="text" class="form-control" name="subtitle_ku" 
                                   value="<?= $edit_video ? htmlspecialchars($edit_video['subtitle_ku']) : '' ?>">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">ناونیشانی لاوەکی (عەرەبی)</label>
                            <input type="text" class="form-control" name="subtitle_ar" 
                                   value="<?= $edit_video ? htmlspecialchars($edit_video['subtitle_ar']) : '' ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">ناونیشانی لاوەکی (ئینگلیزی)</label>
                            <input type="text" class="form-control" name="subtitle_en" 
                                   value="<?= $edit_video ? htmlspecialchars($edit_video['subtitle_en']) : '' ?>">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-12 mb-3">
                            <label class="form-label">لینک (URL)</label>
                            <input type="url" class="form-control" name="link_url" 
                                   value="<?= $edit_video ? htmlspecialchars($edit_video['link_url']) : '' ?>"
                                   placeholder="https://example.com">
                            <small class="text-muted">لینکێک زیاد بکە بۆ پەڕەیەکی تر (دڵنیا بەوە بکە کە http:// یان https:// بەکاربهێنیت)</small>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-12 mb-3">
                            <label class="form-label">فایلە ڤیدیۆ</label>
                            <input type="file" class="form-control" name="video" accept="video/*" required>
                            <?php if($edit_video && $edit_video['video_file']): ?>
                                <small class="text-muted">فایلی ئێستا: <?= htmlspecialchars($edit_video['video_file']) ?></small>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check-circle me-2"></i>
                            <?= $edit_video ? 'نوێکردنەوە' : 'زیادکردن' ?>
                        </button>
                        <?php if($edit_video): ?>
                            <a href="hero_video_crud.php" class="btn btn-secondary">
                                <i class="bi bi-x-circle me-2"></i>
                                هەڵوەشاندنەوە
                            </a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>

        <!-- Hero Videos List -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="bi bi-list me-2"></i>
                    لیستی ڤیدیۆکانی سەرەکی
                </h5>
            </div>
            <div class="card-body">
                <?php if(empty($hero_videos)): ?>
                    <div class="text-center py-4">
                        <i class="bi bi-inbox" style="font-size: 3rem; color: #ccc;"></i>
                        <p class="text-muted mt-2">هیچ ڤیدیۆیەکی سەرەکی نییە</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>وێنەی بچووک</th>
                                    <th>ناونیشان</th>
                                    <th>ناونیشانی لاوەکی</th>
                                    <th>لینک</th>
                                    <th>فایل</th>
                                    <th>کردارەکان</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($hero_videos as $video): ?>
                                    <tr>
                                        <td>
                                            <?php if($video['video_file']): ?>
                                                <video class="video-preview" muted>
                                                    <source src="../uploads/<?= htmlspecialchars($video['video_file']) ?>" type="video/mp4">
                                                </video>
                                            <?php else: ?>
                                                <i class="bi bi-video" style="font-size: 2rem; color: #ccc;"></i>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <strong><?= htmlspecialchars($video['title_ku']) ?></strong><br>
                                            <small class="text-muted">
                                                <?= htmlspecialchars($video['title_ar']) ?><br>
                                                <?= htmlspecialchars($video['title_en']) ?>
                                            </small>
                                        </td>
                                        <td>
                                            <?= htmlspecialchars($video['subtitle_ku']) ?><br>
                                            <small class="text-muted">
                                                <?= htmlspecialchars($video['subtitle_ar']) ?><br>
                                                <?= htmlspecialchars($video['subtitle_en']) ?>
                                            </small>
                                        </td>
                                        <td>
                                            <?php if($video['link_url']): ?>
                                                <a href="<?= htmlspecialchars($video['link_url']) ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                                                    <i class="bi bi-link-45deg"></i> بڕۆ
                                                </a>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if($video['video_file']): ?>
                                                <code><?= htmlspecialchars($video['video_file']) ?></code>
                                            <?php else: ?>
                                                <span class="text-muted">هیچ فایلێک نییە</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="btn-group" role="group">
                                                <a href="?edit=<?= $video['id'] ?>" class="btn btn-sm btn-outline-primary">
                                                    <i class="bi bi-pencil"></i>
                                                </a>

                                                <a href="?delete=<?= $video['id'] ?>" class="btn btn-sm btn-outline-danger" 
                                                   onclick="return confirm('دڵنیای لە سڕینەوەی ئەم ڤیدیۆیە؟')">
                                                    <i class="bi bi-trash"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
