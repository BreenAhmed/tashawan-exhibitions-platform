<?php
session_start();
require_once '../includes/config.php';

// Check if admin is logged in
if(!isset($_SESSION['admin_logged_in'])) {
   header('Location: login.php');
   exit;
}

// Delete gallery item
if(isset($_GET['delete'])) {
   $stmt = $pdo->prepare("SELECT image_path, thumbnail_path FROM gallery WHERE id = ?");
   $stmt->execute([$_GET['delete']]);
   $item = $stmt->fetch();
   
   // Delete physical files
   if ($item && $item['image_path'] && file_exists($item['image_path'])) {
       unlink($item['image_path']);
   }
   if ($item && $item['thumbnail_path'] && file_exists($item['thumbnail_path'])) {
       unlink($item['thumbnail_path']);
   }
   
   // Delete from database
   $stmt = $pdo->prepare("DELETE FROM gallery WHERE id = ?");
   $stmt->execute([$_GET['delete']]);
   header('Location: gallery_crud.php');
   exit;
}

// Toggle featured status
if(isset($_GET['toggle_featured'])) {
   $stmt = $pdo->prepare("UPDATE gallery SET featured = NOT featured WHERE id = ?");
   $stmt->execute([$_GET['toggle_featured']]);
   header('Location: gallery_crud.php');
   exit;
}

// Toggle status
if(isset($_GET['toggle_status'])) {
   $stmt = $pdo->prepare("UPDATE gallery SET status = CASE WHEN status = 'active' THEN 'inactive' ELSE 'active' END WHERE id = ?");
   $stmt->execute([$_GET['toggle_status']]);
   header('Location: gallery_crud.php');
   exit;
}

// Handle form submission for adding/editing gallery items
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $image_path = '';
    $thumbnail_path = '';
    
    if(isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $target_dir = "../uploads/gallery/";
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        
        $file_extension = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        
        if (in_array($file_extension, $allowed_extensions)) {
            $image_path = $target_dir . time() . '_' . basename($_FILES['image']['name']);
            move_uploaded_file($_FILES['image']['tmp_name'], $image_path);
            
            // Create thumbnail
            $thumb_dir = "../uploads/gallery/thumbnails/";
            if (!file_exists($thumb_dir)) {
                mkdir($thumb_dir, 0777, true);
            }
            
            $thumbnail_path = $thumb_dir . 'thumb_' . time() . '_' . basename($_FILES['image']['name']);
            
            // Simple thumbnail creation (you can use GD or Imagick for better quality)
            $source_image = imagecreatefromstring(file_get_contents($image_path));
            if ($source_image) {
                $width = imagesx($source_image);
                $height = imagesy($source_image);
                $thumb_width = 300;
                $thumb_height = 200;
                
                $thumb_image = imagecreatetruecolor($thumb_width, $thumb_height);
                imagecopyresampled($thumb_image, $source_image, 0, 0, 0, 0, $thumb_width, $thumb_height, $width, $height);
                
                imagejpeg($thumb_image, $thumbnail_path, 80);
                imagedestroy($source_image);
                imagedestroy($thumb_image);
            }
        }
    }
    
    if(isset($_POST['edit_id'])) {
        // Update existing gallery item
        $sql = "UPDATE gallery SET 
            title_ku = ?, title_ar = ?, title_en = ?,
            description_ku = ?, description_ar = ?, description_en = ?,
            category = ?, file_type = ?, dimensions = ?,
            alt_text_ku = ?, alt_text_ar = ?, alt_text_en = ?,
            tags_ku = ?, tags_ar = ?, tags_en = ?,
            status = ?, featured = ?, sort_order = ?";
        
        $params = [
            $_POST['title_ku'], $_POST['title_ar'], $_POST['title_en'],
            $_POST['description_ku'], $_POST['description_ar'], $_POST['description_en'],
            $_POST['category'], $_POST['file_type'], $_POST['dimensions'],
            $_POST['alt_text_ku'], $_POST['alt_text_ar'], $_POST['alt_text_en'],
            $_POST['tags_ku'], $_POST['tags_ar'], $_POST['tags_en'],
            $_POST['status'], $_POST['featured'], $_POST['sort_order']
        ];
        
        if($image_path) {
            $sql .= ", image_path = ?, thumbnail_path = ?";
            $params[] = $image_path;
            $params[] = $thumbnail_path;
        }
        
        $sql .= " WHERE id = ?";
        $params[] = $_POST['edit_id'];
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
    } else {
        // Insert new gallery item
        $stmt = $pdo->prepare("INSERT INTO gallery (
            title_ku, title_ar, title_en,
            description_ku, description_ar, description_en,
            category, image_path, thumbnail_path, file_type, dimensions,
            alt_text_ku, alt_text_ar, alt_text_en,
            tags_ku, tags_ar, tags_en,
            status, featured, sort_order
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        
        $stmt->execute([
            $_POST['title_ku'], $_POST['title_ar'], $_POST['title_en'],
            $_POST['description_ku'], $_POST['description_ar'], $_POST['description_en'],
            $_POST['category'], $image_path, $thumbnail_path, $_POST['file_type'], $_POST['dimensions'],
            $_POST['alt_text_ku'], $_POST['alt_text_ar'], $_POST['alt_text_en'],
            $_POST['tags_ku'], $_POST['tags_ar'], $_POST['tags_en'],
            $_POST['status'], $_POST['featured'], $_POST['sort_order']
        ]);
    }
    
    header('Location: gallery_crud.php');
    exit;
}

// Get gallery item for editing
$edit_item = null;
if(isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM gallery WHERE id = ?");
    $stmt->execute([$_GET['edit']]);
    $edit_item = $stmt->fetch();
}

// Check if this is for photos or videos
$page_type = $_GET['type'] ?? 'photos'; // default to photos
$is_photo_page = ($page_type === 'photos');
$is_video_page = ($page_type === 'videos');

// Get gallery items based on type
if ($is_photo_page) {
    $sql = "SELECT * FROM gallery WHERE file_type = 'image' ORDER BY sort_order ASC, created_at DESC";
    $gallery_list = $pdo->query($sql)->fetchAll();
} elseif ($is_video_page) {
    $sql = "SELECT * FROM gallery WHERE file_type = 'video' ORDER BY sort_order ASC, created_at DESC";
    $gallery_list = $pdo->query($sql)->fetchAll();
} else {
    $sql = "SELECT * FROM gallery ORDER BY sort_order ASC, created_at DESC";
    $gallery_list = $pdo->query($sql)->fetchAll();
}

// Get unique categories
$categories = $pdo->query("SELECT DISTINCT category FROM gallery WHERE category IS NOT NULL ORDER BY category")->fetchAll();
?>

<!DOCTYPE html>
<html dir="rtl" lang="ku">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $is_photo_page ? 'بەڕێوەبردنی وێنەکان' : 'بەڕێوەبردنی ڤیدیۆکان' ?> - Admin Panel</title>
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
        
        .gallery-item-card {
            transition: transform 0.3s ease;
        }
        
        .gallery-item-card:hover {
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
        
        .gallery-preview {
            max-width: 200px;
            max-height: 150px;
            object-fit: cover;
            border-radius: 8px;
            border: 2px solid #e9ecef;
        }
        
        .gallery-thumbnail {
            max-width: 100px;
            max-height: 75px;
            object-fit: cover;
            border-radius: 4px;
            border: 1px solid #dee2e6;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="<?= $is_photo_page ? 'bi bi-image' : 'bi bi-play-circle' ?> me-2"></i>
                <?= $is_photo_page ? 'بەڕێوەبردنی وێنەکان' : 'بەڕێوەبردنی ڤیدیۆکان' ?>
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
            <!-- Add/Edit Gallery Item Form -->
            <div class="col-lg-5">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">
                            <i class="bi bi-plus-circle me-2"></i>
                            <?= $edit_item ? 
                                ($is_photo_page ? 'دەستکاریکردنی وێنە' : 'دەستکاریکردنی ڤیدیۆ') : 
                                ($is_photo_page ? 'زیادکردنی وێنەی نوێ' : 'زیادکردنی ڤیدیۆی نوێ') ?>
                        </h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" enctype="multipart/form-data">
                            <?php if($edit_item): ?>
                                <input type="hidden" name="edit_id" value="<?= $edit_item['id'] ?>">
                            <?php endif; ?>
                            
                            <!-- Title Fields -->
                            <div class="mb-3">
                                <label class="form-label">ناونیشان (کوردی) *</label>
                                <input type="text" class="form-control" name="title_ku" 
                                       value="<?= $edit_item ? htmlspecialchars($edit_item['title_ku']) : '' ?>" required>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">ناونیشان (عەرەبی)</label>
                                <input type="text" class="form-control" name="title_ar" 
                                       value="<?= $edit_item ? htmlspecialchars($edit_item['title_ar']) : '' ?>">
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">ناونیشان (ئینگلیزی)</label>
                                <input type="text" class="form-control" name="title_en" 
                                       value="<?= $edit_item ? htmlspecialchars($edit_item['title_en']) : '' ?>">
                            </div>
                            
                            <!-- Description Fields -->
                            <div class="mb-3">
                                <label class="form-label">وەسف (کوردی)</label>
                                <textarea class="form-control" name="description_ku" rows="3"><?= $edit_item ? htmlspecialchars($edit_item['description_ku']) : '' ?></textarea>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">وەسف (عەرەبی)</label>
                                <textarea class="form-control" name="description_ar" rows="3"><?= $edit_item ? htmlspecialchars($edit_item['description_ar']) : '' ?></textarea>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">وەسف (ئینگلیزی)</label>
                                <textarea class="form-control" name="description_en" rows="3"><?= $edit_item ? htmlspecialchars($edit_item['description_en']) : '' ?></textarea>
                            </div>
                            
                            <!-- Alt Text Fields -->
                            <div class="mb-3">
                                <label class="form-label">دەقی جێگرەوە (کوردی)</label>
                                <input type="text" class="form-control" name="alt_text_ku" 
                                       value="<?= $edit_item ? htmlspecialchars($edit_item['alt_text_ku']) : '' ?>">
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">دەقی جێگرەوە (عەرەبی)</label>
                                <input type="text" class="form-control" name="alt_text_ar" 
                                       value="<?= $edit_item ? htmlspecialchars($edit_item['alt_text_ar']) : '' ?>">
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">دەقی جێگرەوە (ئینگلیزی)</label>
                                <input type="text" class="form-control" name="alt_text_en" 
                                       value="<?= $edit_item ? htmlspecialchars($edit_item['alt_text_en']) : '' ?>">
                            </div>
                            
                            <!-- Tags Fields -->
                            <div class="mb-3">
                                <label class="form-label">تاگەکان (کوردی) - جیاکردنەوە بە ,</label>
                                <input type="text" class="form-control" name="tags_ku" 
                                       value="<?= $edit_item ? htmlspecialchars($edit_item['tags_ku']) : '' ?>" 
                                       placeholder="تاگ1,تاگ2,تاگ3">
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">تاگەکان (عەرەبی) - جیاکردنەوە بە ,</label>
                                <input type="text" class="form-control" name="tags_ar" 
                                       value="<?= $edit_item ? htmlspecialchars($edit_item['tags_ar']) : '' ?>" 
                                       placeholder="وسم1,وسم2,وسم3">
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">تاگەکان (ئینگلیزی) - جیاکردنەوە بە ,</label>
                                <input type="text" class="form-control" name="tags_en" 
                                       value="<?= $edit_item ? htmlspecialchars($edit_item['tags_en']) : '' ?>" 
                                       placeholder="tag1,tag2,tag3">
                            </div>
                            
                            <!-- Other Fields -->
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">کاتیگۆری</label>
                                        <select class="form-select" name="category">
                                            <option value="events" <?= ($edit_item && $edit_item['category'] == 'events') ? 'selected' : '' ?>>Events</option>
                                            <option value="office" <?= ($edit_item && $edit_item['category'] == 'office') ? 'selected' : '' ?>>Office</option>
                                            <option value="team" <?= ($edit_item && $edit_item['category'] == 'team') ? 'selected' : '' ?>>Team</option>
                                            <option value="projects" <?= ($edit_item && $edit_item['category'] == 'projects') ? 'selected' : '' ?>>Projects</option>
                                            <option value="exhibitions" <?= ($edit_item && $edit_item['category'] == 'exhibitions') ? 'selected' : '' ?>>Exhibitions</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <!-- File type is automatically set based on page type -->
                                    <input type="hidden" name="file_type" value="<?= $is_photo_page ? 'image' : 'video' ?>">
                                    <div class="mb-3">
                                        <label class="form-label">جۆری فایل</label>
                                        <input type="text" class="form-control" value="<?= $is_photo_page ? 'Photo' : 'Video' ?>" readonly style="background-color: #f8f9fa;">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">دۆخ</label>
                                        <select class="form-select" name="status">
                                            <option value="active" <?= ($edit_item && $edit_item['status'] == 'active') ? 'selected' : '' ?>>Active</option>
                                            <option value="inactive" <?= ($edit_item && $edit_item['status'] == 'inactive') ? 'selected' : '' ?>>Inactive</option>
                                            <option value="featured" <?= ($edit_item && $edit_item['status'] == 'featured') ? 'selected' : '' ?>>Featured</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">جێگەی نیشاندان</label>
                                        <input type="number" class="form-control" name="sort_order" 
                                               value="<?= $edit_item ? $edit_item['sort_order'] : '0' ?>" min="0">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">قەبارەی وێنە</label>
                                        <input type="text" class="form-control" name="dimensions" 
                                               value="<?= $edit_item ? htmlspecialchars($edit_item['dimensions']) : '' ?>" 
                                               placeholder="1920x1080">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <div class="form-check mt-4">
                                            <input class="form-check-input" type="checkbox" name="featured" value="1" 
                                                   <?= ($edit_item && $edit_item['featured']) ? 'checked' : '' ?>>
                                            <label class="form-check-label">ئایتمی تایبەت</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label"><?= $is_photo_page ? 'وێنە' : 'ڤیدیۆ' ?></label>
                                <input type="file" class="form-control" name="image" accept="<?= $is_photo_page ? 'image/*' : 'video/*' ?>">
                                <?php if($edit_item && $edit_item['image_path']): ?>
                                    <div class="mt-2">
                                        <small class="text-muted">Current <?= $is_photo_page ? 'Image' : 'Video' ?>:</small><br>
                                        <img src="../<?= htmlspecialchars($edit_item['image_path']) ?>" class="gallery-preview mt-1">
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-save me-2"></i>
                                    <?= $edit_item ? 'نوێکردنەوە' : 'زیادکردن' ?>
                                </button>
                                
                                <?php if($edit_item): ?>
                                    <a href="gallery_crud.php" class="btn btn-secondary">
                                        <i class="bi bi-x-circle me-2"></i>
                                        هەڵوەشاندنەوە
                                    </a>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            
            <!-- Gallery Items List -->
            <div class="col-lg-7">
                <div class="card">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0">
                            <i class="bi bi-list-ul me-2"></i>
                            <?= $is_photo_page ? 'لیستی وێنەکان' : 'لیستی ڤیدیۆکان' ?>
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if(empty($gallery_list)): ?>
                            <div class="text-center py-4">
                                <i class="<?= $is_photo_page ? 'bi bi-image' : 'bi bi-play-circle' ?>" style="font-size: 3rem; color: #ccc;"></i>
                                <p class="text-muted mt-2"><?= $is_photo_page ? 'هیچ وێنەیەک نەدۆزرایەوە' : 'هیچ ڤیدیۆیەک نەدۆزرایەوە' ?></p>
                            </div>
                        <?php else: ?>
                            <div class="row">
                                <?php foreach($gallery_list as $item): ?>
                                    <div class="col-md-6 mb-3">
                                        <div class="card gallery-item-card h-100">
                                            <div class="card-body">
                                                <div class="d-flex justify-content-between align-items-start mb-2">
                                                    <span class="status-badge badge bg-<?= $item['status'] == 'active' ? 'success' : ($item['status'] == 'inactive' ? 'warning' : 'info') ?>">
                                                        <?= ucfirst($item['status']) ?>
                                                    </span>
                                                    <?php if($item['featured']): ?>
                                                        <span class="featured-badge badge">⭐ Featured</span>
                                                    <?php endif; ?>
                                                </div>
                                                
                                                <div class="text-center mb-2">
                                                    <?php if($item['image_path'] && file_exists('../' . $item['image_path'])): ?>
                                                        <img src="../<?= htmlspecialchars($item['image_path']) ?>" 
                                                             alt="<?= htmlspecialchars($item['title_ku']) ?>" 
                                                             class="gallery-thumbnail">
                                                    <?php else: ?>
                                                        <i class="bi bi-image" style="font-size: 2rem; color: var(--primary-color);"></i>
                                                    <?php endif; ?>
                                                </div>
                                                
                                                <h6 class="card-title"><?= htmlspecialchars($item['title_ku']) ?></h6>
                                                
                                                <?php if($item['description_ku']): ?>
                                                    <p class="card-text small text-muted">
                                                        <?= htmlspecialchars(substr($item['description_ku'], 0, 80)) ?>...
                                                    </p>
                                                <?php endif; ?>
                                                
                                                <div class="mb-2">
                                                    <small class="text-muted">
                                                        <i class="bi bi-tag me-1"></i>
                                                        <?= htmlspecialchars($item['category']) ?>
                                                    </small>
                                                    <br>
                                                    <small class="text-muted">
                                                        <i class="bi bi-file-earmark me-1"></i>
                                                        <?= ucfirst($item['file_type']) ?>
                                                    </small>
                                                    <br>
                                                    <?php if($item['dimensions']): ?>
                                                        <small class="text-muted">
                                                            <i class="bi bi-arrows-angle-expand me-1"></i>
                                                            <?= htmlspecialchars($item['dimensions']) ?>
                                                        </small>
                                                        <br>
                                                    <?php endif; ?>
                                                    <small class="text-muted">
                                                        <i class="bi bi-sort-numeric-up me-1"></i>
                                                        <?= $item['sort_order'] ?>
                                                    </small>
                                                </div>
                                                
                                                <div class="btn-group w-100" role="group">
                                                    <a href="?edit=<?= $item['id'] ?>" class="btn btn-sm btn-outline-primary">
                                                        <i class="bi bi-pencil"></i>
                                                    </a>
                                                    <a href="?toggle_featured=<?= $item['id'] ?>" class="btn btn-sm btn-outline-warning">
                                                        <i class="bi bi-star<?= $item['featured'] ? '-fill' : '' ?>"></i>
                                                    </a>
                                                    <a href="?toggle_status=<?= $item['id'] ?>" class="btn btn-sm btn-outline-info">
                                                        <i class="bi bi-toggle-<?= $item['status'] == 'active' ? 'on' : 'off' ?>"></i>
                                                    </a>
                                                    <a href="?delete=<?= $item['id'] ?>" class="btn btn-sm btn-outline-danger" 
                                                       onclick="return confirm('دڵنیای لە سڕینەوەی ئەم ئایتمە؟')">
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
</body>
</html>
