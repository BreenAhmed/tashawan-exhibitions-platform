<?php
session_start();
require_once '../includes/config.php';

// Check if admin is logged in
if(!isset($_SESSION['admin_logged_in'])) {
   header('Location: login.php');
   exit;
}

$upload_dir = "../uploads/";
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

$error = '';
$success = '';

// Handle form submission
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title_ku = $_POST['title_ku'] ?? '';
    $title_ar = $_POST['title_ar'] ?? '';
    $title_en = $_POST['title_en'] ?? '';
    $description_ku = $_POST['description_ku'] ?? '';
    $description_ar = $_POST['description_ar'] ?? '';
    $description_en = $_POST['description_en'] ?? '';
    $category = $_POST['category'] ?? '';
    $status = $_POST['status'] ?? 'draft';
    $featured = isset($_POST['featured']) ? 1 : 0;
    $sort_order = $_POST['sort_order'] ?? 0;
    
    $image_path = '';
    
    // Handle main image upload
    if(isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        if(in_array($_FILES['image']['type'], $allowed_types)) {
            $file_extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            $image_path = $upload_dir . time() . '_' . uniqid() . '.' . $file_extension;
            
            if(!move_uploaded_file($_FILES['image']['tmp_name'], $image_path)) {
                $error = 'Failed to upload image';
            }
        } else {
            $error = 'Invalid file type. Only JPEG, PNG, GIF, and WebP are allowed.';
        }
    }
    
    // Handle sub-photos upload
    $sub_photos_paths = [];
    if(isset($_FILES['sub_photos']) && !empty($_FILES['sub_photos']['name'][0])) {
        $sub_photos_count = count($_FILES['sub_photos']['name']);
        for($i = 0; $i < $sub_photos_count; $i++) {
            if($_FILES['sub_photos']['error'][$i] == 0) {
                $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
                if(in_array($_FILES['sub_photos']['type'][$i], $allowed_types)) {
                    $file_extension = pathinfo($_FILES['sub_photos']['name'][$i], PATHINFO_EXTENSION);
                    $sub_photo_path = $upload_dir . time() . '_sub_' . $i . '_' . uniqid() . '.' . $file_extension;
                    
                    if(move_uploaded_file($_FILES['sub_photos']['tmp_name'][$i], $sub_photo_path)) {
                        $sub_photos_paths[] = $sub_photo_path;
                    }
                }
            }
        }
    }
    
    if(empty($error)) {
        try {
            if(isset($_POST['edit_id'])) {
                // Update existing photo
                $edit_id = $_POST['edit_id'];
                $update_query = "UPDATE photos SET 
                                title_ku = ?, title_ar = ?, title_en = ?,
                                description_ku = ?, description_ar = ?, description_en = ?,
                                category = ?, status = ?, featured = ?, sort_order = ?";
                
                $params = [$title_ku, $title_ar, $title_en, $description_ku, $description_ar, $description_en, 
                          $category, $status, $featured, $sort_order];
                
                if(!empty($image_path)) {
                    // Get old image path to delete it
                    $old_stmt = $pdo->prepare("SELECT image_path FROM photos WHERE id = ?");
                    $old_stmt->execute([$edit_id]);
                    $old_photo = $old_stmt->fetch();
                    
                    $update_query .= ", image_path = ?";
                    $params[] = $image_path;
                    $params[] = $edit_id;
                    
                    // Delete old image
                    if($old_photo && $old_photo['image_path'] && file_exists($old_photo['image_path'])) {
                        unlink($old_photo['image_path']);
                    }
                } else {
                    $params[] = $edit_id;
                }
                
                $update_query .= " WHERE id = ?";
                $stmt = $pdo->prepare($update_query);
                $stmt->execute($params);
                
                // Handle sub-photos for update
                if(!empty($sub_photos_paths)) {
                    // Delete existing sub-photos
                    $delete_sub_photos = $pdo->prepare("DELETE FROM sub_photos WHERE photo_id = ?");
                    $delete_sub_photos->execute([$edit_id]);
                    
                    // Insert new sub-photos
                    $insert_sub_photo = $pdo->prepare("INSERT INTO sub_photos (photo_id, image_path, sort_order) VALUES (?, ?, ?)");
                    foreach($sub_photos_paths as $index => $sub_photo_path) {
                        $insert_sub_photo->execute([$edit_id, $sub_photo_path, $index]);
                    }
                }
                
                $success = 'Photo updated successfully';
            } else {
                // Insert new photo
                $stmt = $pdo->prepare("INSERT INTO photos (title_ku, title_ar, title_en, description_ku, description_ar, description_en, image_path, category, status, featured, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$title_ku, $title_ar, $title_en, $description_ku, $description_ar, $description_en, $image_path, $category, $status, $featured, $sort_order]);
                
                $photo_id = $pdo->lastInsertId();
                
                // Insert sub-photos
                if(!empty($sub_photos_paths)) {
                    $insert_sub_photo = $pdo->prepare("INSERT INTO sub_photos (photo_id, image_path, sort_order) VALUES (?, ?, ?)");
                    foreach($sub_photos_paths as $index => $sub_photo_path) {
                        $insert_sub_photo->execute([$photo_id, $sub_photo_path, $index]);
                    }
                }
                
                $success = 'Photo added successfully';
            }
        } catch(PDOException $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    }
}

// Handle delete
if(isset($_GET['delete'])) {
    try {
        $stmt = $pdo->prepare("SELECT image_path FROM photos WHERE id = ?");
        $stmt->execute([$_GET['delete']]);
        $photo = $stmt->fetch();
        
        if($photo && $photo['image_path'] && file_exists($photo['image_path'])) {
            unlink($photo['image_path']);
        }
        
        $stmt = $pdo->prepare("DELETE FROM photos WHERE id = ?");
        $stmt->execute([$_GET['delete']]);
        $success = 'Photo deleted successfully';
    } catch(PDOException $e) {
        $error = 'Database error: ' . $e->getMessage();
    }
}

// Handle edit
$edit_photo = null;
if(isset($_GET['edit'])) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM photos WHERE id = ?");
        $stmt->execute([$_GET['edit']]);
        $edit_photo = $stmt->fetch();
    } catch(PDOException $e) {
        $error = 'Database error: ' . $e->getMessage();
    }
}

// Get all photos
try {
    $photos = $pdo->query("SELECT * FROM photos ORDER BY sort_order ASC, created_at DESC")->fetchAll();
} catch(PDOException $e) {
    $photos = [];
    $error = 'Database error: ' . $e->getMessage();
}
?>

<!DOCTYPE html>
<html dir="rtl" lang="ku">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>بەڕێوەبردنی وێنەکان - Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href='https://mstafanahro.github.io/kurddoblazh/rabar.css' rel='stylesheet'/>
    <style>
        :root {
            --primary-color: #08194D;
            --secondary-color: #ffffff;
            --bg-color: #f8f9fa;
            --card-radius: 12px;
            --card-shadow: 0 2px 4px rgba(0,0,0,0.1);
            --font-primary: 'Rabar', sans-serif;
        }

        body {
            background-color: var(--primary-color);
            font-family: var(--font-primary) !important;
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

        .main-content {
            padding: 2rem 0;
            min-height: 80vh;
        }

        .card {
            border: none;
            border-radius: var(--card-radius);
            box-shadow: var(--card-shadow);
            margin-bottom: 2rem;
        }

        .card-header {
            background: linear-gradient(135deg, var(--primary-color), #1a4b8c);
            color: white;
            border-radius: var(--card-radius) var(--card-radius) 0 0 !important;
            padding: 1.5rem;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color), #1a4b8c);
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(8,25,77,0.3);
        }

        .table {
            background: white;
            border-radius: var(--card-radius);
            overflow: hidden;
        }

        .table th {
            background: #f8f9fa;
            border: none;
            font-weight: 600;
            color: var(--primary-color);
            padding: 1rem;
        }

        .table td {
            border: none;
            padding: 1rem;
            vertical-align: middle;
        }

        .photo-preview {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
        }

        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
        }

        .status-published { background: #d4edda; color: #155724; }
        .status-draft { background: #fff3cd; color: #856404; }
        .status-archived { background: #f8d7da; color: #721c24; }

        .featured-badge {
            background: linear-gradient(135deg, #ffd700, #ffed4e);
            color: #8b6914;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
        }

        .form-control, .form-select {
            border: 2px solid #e9ecef;
            border-radius: 8px;
            padding: 0.75rem;
            transition: all 0.3s ease;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(8,25,77,0.25);
        }

        .alert {
            border: none;
            border-radius: 8px;
            padding: 1rem 1.5rem;
        }

        .btn-sm {
            padding: 0.5rem 1rem;
            font-size: 0.875rem;
        }

        .action-buttons {
            display: flex;
            gap: 0.5rem;
        }

        .btn-outline-primary {
            border-color: var(--primary-color);
            color: var(--primary-color);
        }

        .btn-outline-primary:hover {
            background: var(--primary-color);
            border-color: var(--primary-color);
        }

        .btn-outline-danger {
            border-color: #dc3545;
            color: #dc3545;
        }

        .btn-outline-danger:hover {
            background: #dc3545;
            border-color: #dc3545;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="bi bi-camera me-2"></i>
                بەڕێوەبردنی وێنەکان
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="index.php">
                    <i class="bi bi-house me-1"></i>
                    گەڕانەوە بۆ دەشبۆرد
                </a>
                <a class="nav-link" href="logout.php">
                    <i class="bi bi-box-arrow-right me-1"></i>
                    دەرچوون
                </a>
            </div>
        </div>
    </nav>

    <div class="main-content">
        <div class="container">
            <!-- Alerts -->
            <?php if($error): ?>
                <div class="alert alert-danger">
                    <i class="bi bi-exclamation-triangle me-2"></i>
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <?php if($success): ?>
                <div class="alert alert-success">
                    <i class="bi bi-check-circle me-2"></i>
                    <?= htmlspecialchars($success) ?>
                </div>
            <?php endif; ?>

            <!-- Add/Edit Form -->
            <div class="card">
                <div class="card-header">
                    <h4 class="mb-0">
                        <i class="bi bi-plus-circle me-2"></i>
                        <?= $edit_photo ? 'دەستکاریکردنی وێنە' : 'زیادکردنی وێنەی نوێ' ?>
                    </h4>
                </div>
                <div class="card-body">
                    <form method="post" enctype="multipart/form-data">
                        <?php if($edit_photo): ?>
                            <input type="hidden" name="edit_id" value="<?= $edit_photo['id'] ?>">
                        <?php endif; ?>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">ناونیشان (کوردی) *</label>
                                <input type="text" name="title_ku" class="form-control" 
                                       value="<?= htmlspecialchars($edit_photo['title_ku'] ?? '') ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">ناونیشان (عەرەبی)</label>
                                <input type="text" name="title_ar" class="form-control" 
                                       value="<?= htmlspecialchars($edit_photo['title_ar'] ?? '') ?>">
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">ناونیشان (ئینگلیزی)</label>
                                <input type="text" name="title_en" class="form-control" 
                                       value="<?= htmlspecialchars($edit_photo['title_en'] ?? '') ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">بوار</label>
                                <input type="text" name="category" class="form-control" 
                                       value="<?= htmlspecialchars($edit_photo['category'] ?? '') ?>">
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label">ناوەڕۆک (کوردی)</label>
                                <textarea name="description_ku" class="form-control" rows="3"><?= htmlspecialchars($edit_photo['description_ku'] ?? '') ?></textarea>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">ناوەڕۆک (عەرەبی)</label>
                                <textarea name="description_ar" class="form-control" rows="3"><?= htmlspecialchars($edit_photo['description_ar'] ?? '') ?></textarea>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">ناوەڕۆک (ئینگلیزی)</label>
                                <textarea name="description_en" class="form-control" rows="3"><?= htmlspecialchars($edit_photo['description_en'] ?? '') ?></textarea>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">وێنەی سەرەکی <?= $edit_photo ? '(بۆ گۆڕینی وێنە)' : '*' ?></label>
                                <input type="file" name="image" class="form-control" accept="image/*" <?= $edit_photo ? '' : 'required' ?>>
                                <?php if($edit_photo && $edit_photo['image_path']): ?>
                                    <small class="text-muted">وێنەی ئێستا:</small><br>
                                    <img src="../<?= $edit_photo['image_path'] ?>" class="photo-preview mt-1">
                                <?php endif; ?>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">وێنەکانی تری (زۆر هەڵبژاردن)</label>
                                <input type="file" name="sub_photos[]" class="form-control" accept="image/*" multiple>
                                <small class="text-muted">چەند وێنەیەک هەڵبژێرە بۆ زیادکردنی وەک وێنەکانی تری</small>
                                <?php if($edit_photo): ?>
                                    <?php
                                    // Get existing sub-photos
                                    $sub_photos_stmt = $pdo->prepare("SELECT * FROM sub_photos WHERE photo_id = ? ORDER BY sort_order ASC");
                                    $sub_photos_stmt->execute([$edit_photo['id']]);
                                    $existing_sub_photos = $sub_photos_stmt->fetchAll(PDO::FETCH_ASSOC);
                                    ?>
                                    <?php if(!empty($existing_sub_photos)): ?>
                                        <div class="mt-2">
                                            <small class="text-muted">وێنەکانی تری ئێستا:</small><br>
                                            <div class="row mt-1">
                                                <?php foreach($existing_sub_photos as $sub_photo): ?>
                                                    <div class="col-3 mb-2">
                                                        <img src="../<?= $sub_photo['image_path'] ?>" class="img-thumbnail" style="width: 100%; height: 80px; object-fit: cover;">
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">دۆخ</label>
                                <select name="status" class="form-select">
                                    <option value="draft" <?= ($edit_photo['status'] ?? '') == 'draft' ? 'selected' : '' ?>>پیشە</option>
                                    <option value="published" <?= ($edit_photo['status'] ?? '') == 'published' ? 'selected' : '' ?>>بڵاوکراوە</option>
                                    <option value="archived" <?= ($edit_photo['status'] ?? '') == 'archived' ? 'selected' : '' ?>>ئارکایڤ</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">ڕیزکردن</label>
                                <input type="number" name="sort_order" class="form-control" 
                                       value="<?= $edit_photo['sort_order'] ?? 0 ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <div class="form-check mt-4">
                                    <input type="checkbox" name="featured" class="form-check-input" 
                                           <?= ($edit_photo['featured'] ?? 0) ? 'checked' : '' ?>>
                                    <label class="form-check-label">تایبەت</label>
                                </div>
                            </div>
                        </div>
                        
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-check-lg me-1"></i>
                                <?= $edit_photo ? 'نوێکردنەوە' : 'زیادکردن' ?>
                            </button>
                            <?php if($edit_photo): ?>
                                <a href="photo_crud.php" class="btn btn-outline-secondary">
                                    <i class="bi bi-x-lg me-1"></i>
                                    هەڵوەشاندنەوە
                                </a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Photos List -->
            <div class="card">
                <div class="card-header">
                    <h4 class="mb-0">
                        <i class="bi bi-list me-2"></i>
                        لیستی وێنەکان
                    </h4>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>وێنە</th>
                                    <th>ناونیشان</th>
                                    <th>بوار</th>
                                    <th>دۆخ</th>
                                    <th>تایبەت</th>
                                    <th>ڕیزکردن</th>
                                    <th>کردارەکان</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($photos as $photo): ?>
                                <tr>
                                    <td>
                                        <?php if($photo['image_path']): ?>
                                            <img src="../<?= htmlspecialchars($photo['image_path']) ?>" 
                                                 alt="<?= htmlspecialchars($photo['title_ku']) ?>" 
                                                 class="photo-preview">
                                        <?php else: ?>
                                            <div class="photo-preview bg-light d-flex align-items-center justify-content-center">
                                                <i class="bi bi-image text-muted"></i>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div>
                                            <strong><?= htmlspecialchars($photo['title_ku']) ?></strong>
                                            <?php if($photo['title_ar']): ?>
                                                <br><small class="text-muted"><?= htmlspecialchars($photo['title_ar']) ?></small>
                                            <?php endif; ?>
                                            <?php if($photo['title_en']): ?>
                                                <br><small class="text-muted"><?= htmlspecialchars($photo['title_en']) ?></small>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td><?= htmlspecialchars($photo['category'] ?? '-') ?></td>
                                    <td>
                                        <span class="status-badge status-<?= $photo['status'] ?>">
                                            <?= $photo['status'] == 'published' ? 'بڵاوکراوە' : ($photo['status'] == 'draft' ? 'پیشە' : 'ئارکایڤ') ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if($photo['featured']): ?>
                                            <span class="featured-badge">
                                                <i class="bi bi-star-fill me-1"></i>
                                                تایبەت
                                            </span>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= $photo['sort_order'] ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="?edit=<?= $photo['id'] ?>" class="btn btn-outline-primary btn-sm">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <a href="?delete=<?= $photo['id'] ?>" 
                                               class="btn btn-outline-danger btn-sm"
                                               onclick="return confirm('ئایا دڵنیایت کە دەتەوێت ئەم وێنەیە بسڕیتەوە؟')">
                                                <i class="bi bi-trash"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                
                                <?php if(empty($photos)): ?>
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-4">
                                        <i class="bi bi-image me-2"></i>
                                        هیچ وێنەیەک نەدۆزرایەوە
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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
