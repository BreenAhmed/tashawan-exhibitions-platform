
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
        
        // Handle main image upload
        if(isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
            $target_dir = "../uploads/";
            if (!file_exists($target_dir)) {
                mkdir($target_dir, 0777, true);
            }
            $file_name = time() . '_' . basename($_FILES['image']['name']);
            $image_path = $target_dir . $file_name;
            move_uploaded_file($_FILES['image']['tmp_name'], $image_path);
            $image_path = 'uploads/' . $file_name;
        }
        
        // Handle multiple additional photos upload
        $additional_photos = [];
        if(isset($_FILES['additional_photos']) && !empty($_FILES['additional_photos']['name'][0])) {
            $target_dir = "../uploads/";
            if (!file_exists($target_dir)) {
                mkdir($target_dir, 0777, true);
            }
            
            $file_count = count($_FILES['additional_photos']['name']);
            for($i = 0; $i < $file_count; $i++) {
                if($_FILES['additional_photos']['error'][$i] == 0) {
                    $file_name = time() . '_' . $i . '_' . basename($_FILES['additional_photos']['name'][$i]);
                    $file_path = $target_dir . $file_name;
                    
                    if(move_uploaded_file($_FILES['additional_photos']['tmp_name'][$i], $file_path)) {
                        $additional_photos[] = [
                            'file_path' => 'uploads/' . $file_name,
                            'file_name' => $_FILES['additional_photos']['name'][$i],
                            'file_type' => 'image',
                            'sort_order' => $i
                        ];
                    }
                }
            }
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
                $_POST['category'], $_POST['status'], isset($_POST['featured']) ? 1 : 0, 
                $_POST['author'], isset($_POST['link_url']) ? $_POST['link_url'] : ''
            ];
            
            if($image_path) {
                $sql .= ", image = ?";
                $params[] = $image_path;
            }
            
            $sql .= " WHERE id = ?";
            $params[] = $_POST['edit_id'];
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            
            // Handle additional photos for existing news
            if(!empty($additional_photos)) {
                $news_id = $_POST['edit_id'];
                // Delete existing additional photos for this news
                $pdo->prepare("DELETE FROM news_media WHERE news_id = ?")->execute([$news_id]);
                
                // Insert new additional photos
                $media_stmt = $pdo->prepare("INSERT INTO news_media (news_id, file_path, file_type, file_name, sort_order) VALUES (?, ?, ?, ?, ?)");
                foreach($additional_photos as $photo) {
                    $media_stmt->execute([$news_id, $photo['file_path'], $photo['file_type'], $photo['file_name'], $photo['sort_order']]);
                }
            }
            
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
                $_POST['category'], $_POST['status'], isset($_POST['featured']) ? 1 : 0, 
                $_POST['author'], $image_path, isset($_POST['link_url']) ? $_POST['link_url'] : ''
            ];
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            
            // Get the inserted news ID
            $news_id = $pdo->lastInsertId();
            
            // Insert additional photos
            if(!empty($additional_photos)) {
                $media_stmt = $pdo->prepare("INSERT INTO news_media (news_id, file_path, file_type, file_name, sort_order) VALUES (?, ?, ?, ?, ?)");
                foreach($additional_photos as $photo) {
                    $media_stmt->execute([$news_id, $photo['file_path'], $photo['file_type'], $photo['file_name'], $photo['sort_order']]);
                }
            }
        }
        
        header('Location: news_crud.php');
        exit;
        
    } catch(Exception $e) {
        $error_message = "Error: " . $e->getMessage();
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
$stmt = $pdo->query("SELECT * FROM news ORDER BY created_at DESC");
$news = $stmt->fetchAll();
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
        
        .news-image {
            width: 100%;
            height: 150px;
            object-fit: cover;
            border-radius: 10px;
        }
        
        .news-icon {
            width: 100%;
            height: 150px;
            background: linear-gradient(135deg, #e3f2fd, #bbdefb);
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
            font-size: 3rem;
            color: var(--primary-color);
        }
        
        /* Table Styling */
        .table {
            font-size: 0.9rem;
        }
        
        .table th {
            border-top: none;
            font-weight: 600;
            color: #495057;
            background-color: #f8f9fa;
        }
        
        .table td {
            vertical-align: middle;
            border-top: 1px solid #dee2e6;
        }
        
        .table-hover tbody tr:hover {
            background-color: rgba(0, 123, 255, 0.05);
        }
        
        .news-thumbnail {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
        }
        
        .btn-sm {
            padding: 5px 10px;
            font-size: 0.8rem;
            border-radius: 15px;
        }
        
        .badge {
            font-size: 0.75rem;
            padding: 4px 8px;
            border-radius: 12px;
        }
        
        .media-preview {
            display: flex;
            gap: 5px;
            flex-wrap: wrap;
        }
        
        .media-thumb {
            width: 40px;
            height: 40px;
            object-fit: cover;
            border-radius: 5px;
            border: 1px solid #dee2e6;
        }
        
        .section-header {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 20px;
            border-radius: 15px 15px 0 0;
            margin-bottom: 0;
        }
        
        .section-content {
            background: white;
            padding: 30px;
            border-radius: 0 0 15px 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .btn-light {
            background: rgba(255, 255, 255, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.3);
            color: white;
            transition: all 0.3s ease;
        }
        
        .btn-light:hover {
            background: rgba(255, 255, 255, 0.3);
            border-color: rgba(255, 255, 255, 0.5);
            color: white;
            transform: translateY(-1px);
        }
        
        @media (max-width: 768px) {
            .section-header .d-flex {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }
            
            .section-header h2 {
                font-size: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="section-header">
                        <div class="d-flex justify-content-between align-items-center">
                            <h2 class="mb-0"><i class="bi bi-newspaper me-2"></i>بەڕێوەبردنی هەواڵەکان</h2>
                            <a href="index.php" class="btn btn-light">
                                <i class="bi bi-arrow-right me-2"></i>گەڕانەوە بۆ پانێڵی سەرەکی
                            </a>
                        </div>
                    </div>
                    <div class="section-content">
                <?php if(isset($error_message)): ?>
                            <div class="alert alert-danger">
                                <i class="bi bi-exclamation-triangle me-2"></i>
                                <?= $error_message ?>
                            </div>
                <?php endif; ?>
                
                <!-- News Form -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5 class="mb-0">
                                    <i class="bi bi-<?= isset($edit_news) ? 'pencil-square' : 'plus-circle' ?> me-2"></i>
                                    <?= isset($edit_news) ? 'دەستکاری هەواڵ' : 'زیادکردنی هەواڵی نوێ' ?>
                                </h5>
                            </div>
                            <div class="card-body">
                    <form method="POST" enctype="multipart/form-data">
                        <?php if(isset($edit_news)): ?>
                            <input type="hidden" name="edit_id" value="<?= $edit_news['id'] ?>">
                        <?php endif; ?>
                        
                        <div class="row">
                            <div class="col-md-4">
                                <div class="mb-3">
                                                <label class="form-label">سەردێڕ (کوردی) *</label>
                                    <input type="text" class="form-control" name="title_ku" 
                                           value="<?= isset($edit_news) ? htmlspecialchars($edit_news['title_ku']) : '' ?>" required>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                                <label class="form-label">سەردێڕ (عەرەبی)</label>
                                    <input type="text" class="form-control" name="title_ar" 
                                           value="<?= isset($edit_news) ? htmlspecialchars($edit_news['title_ar']) : '' ?>">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                                <label class="form-label">سەردێڕ (ئینگلیزی)</label>
                                    <input type="text" class="form-control" name="title_en" 
                                           value="<?= isset($edit_news) ? htmlspecialchars($edit_news['title_en']) : '' ?>">
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-4">
                                <div class="mb-3">
                                                <label class="form-label">پوختە (کوردی)</label>
                                    <textarea class="form-control" name="summary_ku" rows="3"><?= isset($edit_news) ? htmlspecialchars($edit_news['summary_ku']) : '' ?></textarea>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                                <label class="form-label">پوختە (عەرەبی)</label>
                                    <textarea class="form-control" name="summary_ar" rows="3"><?= isset($edit_news) ? htmlspecialchars($edit_news['summary_ar']) : '' ?></textarea>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                                <label class="form-label">پوختە (ئینگلیزی)</label>
                                    <textarea class="form-control" name="summary_en" rows="3"><?= isset($edit_news) ? htmlspecialchars($edit_news['summary_en']) : '' ?></textarea>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-4">
                                <div class="mb-3">
                                                <label class="form-label">ناوەڕۆک (کوردی)</label>
                                    <textarea class="form-control" name="content_ku" rows="4"><?= isset($edit_news) ? htmlspecialchars($edit_news['content_ku']) : '' ?></textarea>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                                <label class="form-label">ناوەڕۆک (عەرەبی)</label>
                                    <textarea class="form-control" name="content_ar" rows="4"><?= isset($edit_news) ? htmlspecialchars($edit_news['content_ar']) : '' ?></textarea>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                                <label class="form-label">ناوەڕۆک (ئینگلیزی)</label>
                                    <textarea class="form-control" name="content_en" rows="4"><?= isset($edit_news) ? htmlspecialchars($edit_news['content_en']) : '' ?></textarea>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-3">
                                <div class="mb-3">
                                                <label class="form-label">بەش</label>
                                    <input type="text" class="form-control" name="category" 
                                           value="<?= isset($edit_news) ? htmlspecialchars($edit_news['category']) : '' ?>">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="mb-3">
                                                <label class="form-label">نووسەر</label>
                                    <input type="text" class="form-control" name="author" 
                                           value="<?= isset($edit_news) ? htmlspecialchars($edit_news['author']) : 'Admin' ?>">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="mb-3">
                                                <label class="form-label">دۆخ</label>
                                    <select class="form-control" name="status">
                                                    <option value="draft" <?= (isset($edit_news) && $edit_news['status'] == 'draft') ? 'selected' : '' ?>>ڕەشە</option>
                                                    <option value="published" <?= (isset($edit_news) && $edit_news['status'] == 'published') ? 'selected' : '' ?>>بڵاوکراوە</option>
                                                    <option value="archived" <?= (isset($edit_news) && $edit_news['status'] == 'archived') ? 'selected' : '' ?>>هەڵگیراوە</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="mb-3">
                                                <label class="form-label">لینکی دەرەکی</label>
                                    <input type="url" class="form-control" name="link_url" 
                                           value="<?= isset($edit_news) ? htmlspecialchars($edit_news['link_url']) : '' ?>" 
                                           placeholder="https://example.com">
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                                <label class="form-label">وێنەی سەرەکی</label>
                                    <input type="file" class="form-control" name="image" accept="image/*">
                                    <?php if(isset($edit_news) && $edit_news['image']): ?>
                                                    <small class="text-muted">ئێستا: <?= basename($edit_news['image']) ?></small>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <div class="form-check mt-4">
                                        <input class="form-check-input" type="checkbox" name="featured" 
                                               <?= (isset($edit_news) && $edit_news['featured']) ? 'checked' : '' ?>>
                                                    <label class="form-check-label">هەواڵی تایبەت</label>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-12">
                                            <div class="mb-3">
                                                <label class="form-label">وێنەکانی زیاتر (هەڵبژاردنی چەند)</label>
                                                <input type="file" class="form-control" name="additional_photos[]" accept="image/*" multiple>
                                                <small class="text-muted">دەتوانیت چەند وێنەیەک هەڵبژێریت. ئەمانە لە پەڕەی وردەکاری هەواڵەکەدا پیشان دەدرێن.</small>
                                    
                                    <?php if(isset($edit_news)): ?>
                                        <?php
                                        // Get existing additional photos for this news
                                        $existing_media_stmt = $pdo->prepare("SELECT * FROM news_media WHERE news_id = ? AND file_type = 'image' ORDER BY sort_order ASC");
                                        $existing_media_stmt->execute([$edit_news['id']]);
                                        $existing_media = $existing_media_stmt->fetchAll();
                                        ?>
                                        
                                        <?php if(!empty($existing_media)): ?>
                                            <div class="mt-3">
                                                <h6>Current Additional Photos:</h6>
                                                <div class="row">
                                                    <?php foreach($existing_media as $media): ?>
                                                        <div class="col-md-3 mb-2">
                                                            <div class="position-relative">
                                                                <img src="../<?= htmlspecialchars($media['file_path']) ?>" 
                                                                     class="img-thumbnail" style="width: 100px; height: 100px; object-fit: cover;"
                                                                     onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMTAwIiBoZWlnaHQ9IjEwMCIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48cmVjdCB3aWR0aD0iMTAwIiBoZWlnaHQ9IjEwMCIgZmlsbD0iI2RkZCIvPjx0ZXh0IHg9IjUwIiB5PSI1MCIgZm9udC1mYW1pbHk9IkFyaWFsIiBmb250LXNpemU9IjE0IiBmaWxsPSIjOTk5IiB0ZXh0LWFuY2hvcj0ibWlkZGxlIiBkeT0iLjNlbSI+SW1hZ2U8L3RleHQ+PC9zdmc+';">
                                                                <button type="button" class="btn btn-sm btn-danger position-absolute top-0 end-0" 
                                                                        onclick="deleteMedia(<?= $media['id'] ?>)">×</button>
                                                            </div>
                                                        </div>
                                                    <?php endforeach; ?>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <button type="submit" class="btn btn-primary">
                                            <?= isset($edit_news) ? 'دەستکاری هەواڵ' : 'زیادکردنی هەواڵ' ?>
                            </button>
                            <?php if(isset($edit_news)): ?>
                                            <a href="news_crud.php" class="btn btn-secondary">هەڵوەشاندنەوە</a>
                            <?php endif; ?>
                        </div>
                    </form>
                            </div>
                </div>
                
                <!-- News List -->
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="bi bi-list-ul me-2"></i>هەموو هەواڵەکان</h5>
                            </div>
                            <div class="card-body">
                        <?php if(empty($news)): ?>
                                    <div class="text-center py-5">
                                        <i class="bi bi-newspaper text-muted" style="font-size: 4rem;"></i>
                                        <h4 class="text-muted mt-3">هیچ هەواڵێک نەدۆزرایەوە</h4>
                                        <p class="text-muted">بە بەکارهێنانی فۆڕمی سەرەوە دەست بە دروستکردنی یەکەم هەواڵەکەت بکە.</p>
                                    </div>
                        <?php else: ?>
                                    <div class="table-responsive">
                                        <table class="table table-hover">
                                            <thead>
                                                <tr>
                                                    <th>وێنە</th>
                                                    <th>سەردێڕ</th>
                                                    <th>نووسەر</th>
                                                    <th>بەش</th>
                                                    <th>دۆخ</th>
                                                    <th>تایبەت</th>
                                                    <th>بڵاوکراوە</th>
                                                    <th>کردارەکان</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                            <?php foreach($news as $item): ?>
                                                    <tr>
                                                        <td>
                                                            <?php if($item['image']): ?>
                                                                <img src="../<?= htmlspecialchars($item['image']) ?>" alt="News Image" class="news-thumbnail">
                                                            <?php else: ?>
                                                                <div class="news-icon">
                                                                    <i class="bi bi-image"></i>
                                                                </div>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td>
                                                            <div>
                                                                <strong><?= htmlspecialchars($item['title_ku']) ?></strong>
                                                                <?php if($item['summary_ku']): ?>
                                                                    <br><small class="text-muted"><?= htmlspecialchars(substr($item['summary_ku'], 0, 100)) ?>...</small>
                                                <?php endif; ?>
                                                                
                                                                <!-- Additional Media Preview -->
                                                                <?php
                                                                $media_stmt = $pdo->prepare("SELECT * FROM news_media WHERE news_id = ? AND file_type = 'image' ORDER BY sort_order ASC LIMIT 3");
                                                                $media_stmt->execute([$item['id']]);
                                                                $additional_media = $media_stmt->fetchAll();
                                                                ?>
                                                                
                                                                <?php if(!empty($additional_media)): ?>
                                                                    <div class="media-preview mt-2">
                                                                        <?php foreach($additional_media as $media): ?>
                                                                            <img src="../<?= htmlspecialchars($media['file_path']) ?>" alt="Additional Media" class="media-thumb">
                                                                        <?php endforeach; ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                                        </td>
                                                        <td><?= htmlspecialchars($item['author']) ?></td>
                                                        <td><?= htmlspecialchars($item['category']) ?></td>
                                                        <td>
                                                            <span class="badge status-badge bg-<?= $item['status'] == 'published' ? 'success' : ($item['status'] == 'draft' ? 'warning' : 'secondary') ?>">
                                                                <?= $item['status'] == 'published' ? 'بڵاوکراوە' : ($item['status'] == 'draft' ? 'ڕەشە' : 'هەڵگیراوە') ?>
                                                            </span>
                                                        </td>
                                                        <td>
                                                            <?php if($item['featured']): ?>
                                                                <span class="badge featured-badge">
                                                                    <i class="bi bi-star-fill me-1"></i>تایبەت
                                                                </span>
                                                            <?php else: ?>
                                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                                        </td>
                                                        <td><?= date('Y-m-d H:i', strtotime($item['created_at'])) ?></td>
                                                        <td>
                                                            <div class="btn-group" role="group">
                                                                <a href="?edit=<?= $item['id'] ?>" class="btn btn-sm btn-outline-primary" title="دەستکاری">
                                                                    <i class="bi bi-pencil"></i>
                                                                </a>
                                                                <a href="?toggle_featured=<?= $item['id'] ?>" class="btn btn-sm btn-outline-<?= $item['featured'] ? 'warning' : 'success' ?>" title="<?= $item['featured'] ? 'لابردنی تایبەت' : 'تایبەت کردن' ?>">
                                                                    <i class="bi bi-star<?= $item['featured'] ? '-fill' : '' ?>"></i>
                                                                </a>
                                                                <a href="?toggle_status=<?= $item['id'] ?>" class="btn btn-sm btn-outline-<?= $item['status'] == 'published' ? 'warning' : 'success' ?>" title="<?= $item['status'] == 'published' ? 'لابردن' : 'بڵاوکردنەوە' ?>">
                                                                    <i class="bi bi-<?= $item['status'] == 'published' ? 'eye-slash' : 'eye' ?>"></i>
                                                                </a>
                                                                <?php if($item['link_url']): ?>
                                                                    <a href="<?= htmlspecialchars($item['link_url']) ?>" target="_blank" class="btn btn-sm btn-outline-info" title="لینک">
                                                                        <i class="bi bi-box-arrow-up-right"></i>
                                                                    </a>
                                                                <?php endif; ?>
                                            <a href="?delete=<?= $item['id'] ?>" class="btn btn-sm btn-outline-danger" 
                                                                   onclick="return confirm('دڵنیایت دەتەوێت ئەم هەواڵە بسڕیتەوە؟')" title="سڕینەوە">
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
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function deleteMedia(mediaId) {
            if(confirm('دڵنیایت دەتەوێت ئەم وێنەیە بسڕیتەوە؟')) {
                fetch('delete_media.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'media_id=' + mediaId
                })
                .then(response => response.json())
                .then(data => {
                    if(data.success) {
                        location.reload();
                    } else {
                        alert('Error: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('An error occurred while deleting the photo.');
                });
            }
        }
    </script>
</body>
</html>