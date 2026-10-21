<?php
session_start();
require_once '../includes/config.php';

// Enable error reporting for debugging (remove in production)
// error_reporting(E_ALL);
// ini_set('display_errors', 1);

// Check if admin is logged in
if(!isset($_SESSION['admin_logged_in'])) {
   header('Location: login.php');
   exit;
}

// Delete 3expo item
if(isset($_GET['delete'])) {
   $stmt = $pdo->prepare("DELETE FROM 3expo WHERE id = ?");
   $stmt->execute([$_GET['delete']]);
   header('Location: 3expo_crud.php');
   exit;
}

// Toggle featured status
if(isset($_GET['toggle_featured'])) {
   $stmt = $pdo->prepare("UPDATE 3expo SET featured = NOT featured WHERE id = ?");
   $stmt->execute([$_GET['toggle_featured']]);
   header('Location: 3expo_crud.php');
   exit;
}

// Toggle status
if(isset($_GET['toggle_status'])) {
   $stmt = $pdo->prepare("UPDATE 3expo SET status = CASE WHEN status = 'active' THEN 'inactive' ELSE 'active' END WHERE id = ?");
   $stmt->execute([$_GET['toggle_status']]);
   header('Location: 3expo_crud.php');
   exit;
}

// Handle form submission for adding/editing 3expo items
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Form submitted successfully
    
    // File upload variables removed
    

    
    // Form submitted successfully
    
    // Basic validation
    if (empty($_POST['title_ku'])) {
        $_SESSION['error_message'] = 'Title in Kurdish is required!';
        header('Location: 3expo_crud.php');
        exit;
    }
    
    // Validate YouTube URL if provided
    if (!empty($_POST['video_url'])) {
        $video_url = $_POST['video_url'];
        if (!preg_match('/^(https?:\/\/)?(www\.)?(youtube\.com\/watch\?v=|youtu\.be\/)[\w-]+/', $video_url)) {
            $_SESSION['error_message'] = 'Please provide a valid YouTube URL!';
            header('Location: 3expo_crud.php');
            exit;
        }
    }
    
    // Convert form values to proper types
    $featured = isset($_POST['featured']) ? 1 : 0;
    $status = $_POST['status'] ?? 'active';
    $sort_order = (int)($_POST['sort_order'] ?? 0);
    
    // Handle thumbnail upload
    $thumbnail = null;
    if (isset($_FILES['thumbnail']) && $_FILES['thumbnail']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = '../uploads/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        $file_extension = strtolower(pathinfo($_FILES['thumbnail']['name'], PATHINFO_EXTENSION));
        $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        
        if (in_array($file_extension, $allowed_extensions)) {
            $thumbnail_name = '3expo_thumbnail_' . time() . '_' . uniqid() . '.' . $file_extension;
            $thumbnail_path = $upload_dir . $thumbnail_name;
            
            if (move_uploaded_file($_FILES['thumbnail']['tmp_name'], $thumbnail_path)) {
                $thumbnail = $thumbnail_name;
            } else {
                $_SESSION['error_message'] = 'Failed to upload thumbnail!';
                header('Location: 3expo_crud.php');
                exit;
            }
        } else {
            $_SESSION['error_message'] = 'Invalid thumbnail file format! Allowed: ' . implode(', ', $allowed_extensions);
            header('Location: 3expo_crud.php');
            exit;
        }
    }
    
    // Video file upload removed - only YouTube links are supported
    

    
    if(isset($_POST['edit_id'])) {
        // Update existing 3expo item
        $sql = "UPDATE 3expo SET 
            title_ku = ?, title_ar = ?, title_en = ?,
            description_ku = ?, description_ar = ?, description_en = ?,
            video_url = ?, featured = ?, status = ?, sort_order = ?";
        
        $params = [
            $_POST['title_ku'], $_POST['title_ar'], $_POST['title_en'],
            $_POST['description_ku'], $_POST['description_ar'], $_POST['description_en'],
            $_POST['video_url'], $featured, $status, $sort_order
        ];
        
        // Add thumbnail to update if provided
        if ($thumbnail) {
            $sql .= ", thumbnail = ?";
            $params[] = $thumbnail;
        }
        


        
        $sql .= " WHERE id = ?";
        $params[] = $_POST['edit_id'];
        
        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
        } catch (Exception $e) {
            $_SESSION['error_message'] = 'Failed to update 3Expo item: ' . $e->getMessage();
            header('Location: 3expo_crud.php');
            exit;
        }
    } else {
        // Insert new 3expo item
        $stmt = $pdo->prepare("INSERT INTO 3expo (
            title_ku, title_ar, title_en,
            description_ku, description_ar, description_en,
            video_url, thumbnail, featured, status, sort_order
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        
        try {
            $stmt->execute([
                $_POST['title_ku'], $_POST['title_ar'], $_POST['title_en'],
                $_POST['description_ku'], $_POST['description_ar'], $_POST['description_en'],
                $_POST['video_url'], $thumbnail, $featured, $status, $sort_order
            ]);
        } catch (Exception $e) {
            $_SESSION['error_message'] = 'Failed to add 3Expo item: ' . $e->getMessage();
            header('Location: 3expo_crud.php');
            exit;
        }
    }
    
    // Add success message to session
    $_SESSION['success_message'] = isset($_POST['edit_id']) ? '3Expo item updated successfully!' : '3Expo item added successfully!';

    header('Location: 3expo_crud.php');
    exit;
}

// Get 3expo item for editing
$edit_item = null;
if(isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM 3expo WHERE id = ?");
    $stmt->execute([$_GET['edit']]);
    $edit_item = $stmt->fetch();
}

// Get all 3expo items
$sql = "SELECT * FROM 3expo ORDER BY sort_order ASC, created_at DESC";
$expo_list = $pdo->query($sql)->fetchAll();
?>

<!DOCTYPE html>
<html dir="rtl" lang="ku">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>بەڕێوەبردنی 3Expo - Admin Panel</title>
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
        
        .expo-item-card {
            transition: transform 0.3s ease;
        }
        
        .expo-item-card:hover {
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
        
        .thumbnail-preview {
            max-width: 200px;
            max-height: 150px;
            object-fit: cover;
            border-radius: 8px;
            border: 2px solid #e9ecef;
        }
        
        .video-thumbnail {
            max-width: 100px;
            max-height: 75px;
            object-fit: cover;
            border-radius: 4px;
            border: 1px solid #dee2e6;
        }
        
        .stats-badge {
            background: rgba(0, 212, 255, 0.1);
            color: var(--accent-color);
            padding: 0.25rem 0.5rem;
            border-radius: 8px;
            font-size: 0.8rem;
            margin-right: 0.5rem;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="bi bi-play-circle me-2"></i>
                بەڕێوەبردنی 3Expo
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
        <?php if(isset($_SESSION['success_message'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="bi bi-check-circle me-2"></i>
                <?= $_SESSION['success_message'] ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            <?php unset($_SESSION['success_message']); ?>
        <?php endif; ?>
        
        <?php if(isset($_SESSION['error_message'])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle me-2"></i>
                <?= $_SESSION['error_message'] ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            <?php unset($_SESSION['error_message']); ?>
        <?php endif; ?>
        
        <div class="row">
            <!-- Add/Edit 3expo Item Form -->
            <div class="col-lg-5">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">
                            <i class="bi bi-plus-circle me-2"></i>
                            <?= $edit_item ? 'دەستکاریکردنی ئایتمی 3Expo' : 'زیادکردنی ئایتمی 3Expo نوێ' ?>
                        </h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="3expo_crud.php" enctype="multipart/form-data">
                            <?php if($edit_item): ?>
                                <input type="hidden" name="edit_id" value="<?= $edit_item['id'] ?>">
                            <?php endif; ?>
                            
                            <!-- Title Fields -->
                            <div class="mb-3">
                                <label class="form-label">ناونیشان (کوردی) *</label>
                                <input type="text" class="form-control" name="title_ku" 
                                       value="<?= $edit_item ? htmlspecialchars($edit_item['title_ku'] ?? '') : '' ?>" required>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">ناونیشان (عەرەبی)</label>
                                <input type="text" class="form-control" name="title_ar" 
                                       value="<?= $edit_item ? htmlspecialchars($edit_item['title_ar'] ?? '') : '' ?>">
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">ناونیشان (ئینگلیزی)</label>
                                <input type="text" class="form-control" name="title_en" 
                                       value="<?= $edit_item ? htmlspecialchars($edit_item['title_en'] ?? '') : '' ?>">
                            </div>
                            
                            <!-- Description Fields -->
                            <div class="mb-3">
                                <label class="form-label">وەسف (کوردی)</label>
                                <textarea class="form-control" name="description_ku" rows="3"><?= $edit_item ? htmlspecialchars($edit_item['description_ku'] ?? '') : '' ?></textarea>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">وەسف (عەرەبی)</label>
                                <textarea class="form-control" name="description_ar" rows="3"><?= $edit_item ? htmlspecialchars($edit_item['description_ar'] ?? '') : '' ?></textarea>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">وەسف (ئینگلیزی)</label>
                                <textarea class="form-control" name="description_en" rows="3"><?= $edit_item ? htmlspecialchars($edit_item['description_en'] ?? '') : '' ?></textarea>
                            </div>
                            
                            <!-- Video Fields -->
                            <div class="alert alert-info">
                                <i class="bi bi-info-circle me-2"></i>
                                <strong>تێبینی:</strong> تەنها لینکی YouTube پشتگیری دەکرێت. لینکی ڤیدیۆکە لە YouTube کۆپی بکە و لێرە بنووسە.
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">لینکی ڤیدیۆ (YouTube)</label>
                                <input type="url" class="form-control" name="video_url" 
                                       value="<?= $edit_item ? htmlspecialchars($edit_item['video_url'] ?? '') : '' ?>" 
                                       placeholder="https://www.youtube.com/watch?v=...">
                                <small class="form-text text-muted">ئەگەر ڤیدیۆکە لە YouTube دایە، ئەمە بەکاربهێنە</small>
                            </div>
                            
                            <!-- Thumbnail Upload -->
                            <div class="mb-3">
                                <label class="form-label">وێنەی بچووک (Thumbnail)</label>
                                <input type="file" class="form-control" name="thumbnail" accept="image/*">
                                <small class="form-text text-muted">فایلەکانی پشتگیری کراو: JPG, PNG, GIF, WebP</small>
                                
                                <?php if ($edit_item && !empty($edit_item['thumbnail'])): ?>
                                    <div class="mt-2">
                                        <p class="text-muted small">وێنەی ئێستا:</p>
                                        <img src="../uploads/<?= htmlspecialchars($edit_item['thumbnail']) ?>" 
                                             class="thumbnail-preview" alt="Current thumbnail">
                                    </div>
                                <?php endif; ?>
                            </div>
                            

                            
                            <!-- Other Fields -->
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">دۆخ</label>
                                        <select class="form-select" name="status">
                                            <option value="active" <?= ($edit_item && ($edit_item['status'] ?? '') == 'active') ? 'selected' : '' ?>>Active</option>
                                            <option value="inactive" <?= ($edit_item && ($edit_item['status'] ?? '') == 'inactive') ? 'selected' : '' ?>>Inactive</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">جێگەی نیشاندان</label>
                                        <input type="number" class="form-control" name="sort_order" 
                                               value="<?= $edit_item ? ($edit_item['sort_order'] ?? '0') : '0' ?>" min="0">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="featured" value="1" 
                                           <?= ($edit_item && ($edit_item['featured'] ?? 0)) ? 'checked' : '' ?>>
                                    <label class="form-check-label">ئایتمی تایبەت</label>
                                </div>
                            </div>
                            

                            
                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-save me-2"></i>
                                    <?= $edit_item ? 'نوێکردنەوە' : 'زیادکردن' ?>
                                </button>
                                
                                <?php if($edit_item): ?>
                                    <a href="3expo_crud.php" class="btn btn-secondary">
                                        <i class="bi bi-x-circle me-2"></i>
                                        هەڵوەشاندنەوە
                                    </a>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            
            <!-- 3expo Items List -->
            <div class="col-lg-7">
                <div class="card">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0">
                            <i class="bi bi-list-ul me-2"></i>
                            لیستی ئایتمەکانی 3Expo
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if(empty($expo_list)): ?>
                            <div class="text-center py-4">
                                <i class="bi bi-play-circle" style="font-size: 3rem; color: #ccc;"></i>
                                <p class="text-muted mt-2">هیچ ئایتمێکی 3Expo نەدۆزرایەوە</p>
                            </div>
                        <?php else: ?>
                            <div class="row">
                                <?php foreach($expo_list as $item): ?>
                                    <div class="col-md-6 mb-3">
                                        <div class="card expo-item-card h-100">
                                            <div class="card-body">
                                                <div class="d-flex justify-content-between align-items-start mb-2">
                                                    <span class="status-badge badge bg-<?= $item['status'] == 'active' ? 'success' : 'warning' ?>">
                                                        <?= ucfirst($item['status']) ?>
                                                    </span>
                                                    <?php if($item['featured']): ?>
                                                        <span class="featured-badge badge">⭐ Featured</span>
                                                    <?php endif; ?>
                                                </div>
                                                
                                                <div class="text-center mb-2">
                                                    <?php if($item['thumbnail'] && file_exists('../uploads/' . $item['thumbnail'])): ?>
                                                        <img src="../uploads/<?= htmlspecialchars($item['thumbnail']) ?>" 
                                                             alt="<?= htmlspecialchars($item['title_ku']) ?>" 
                                                             class="video-thumbnail">
                                                    <?php else: ?>
                                                        <i class="bi bi-play-circle" style="font-size: 2rem; color: var(--primary-color);"></i>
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
