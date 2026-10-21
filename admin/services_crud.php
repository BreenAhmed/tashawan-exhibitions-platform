<?php
session_start();
require_once '../includes/config.php';

// Check if admin is logged in
if(!isset($_SESSION['admin_logged_in'])) {
   header('Location: login.php');
   exit;
}

// Delete service
if(isset($_GET['delete'])) {
   $stmt = $pdo->prepare("DELETE FROM services WHERE id = ?");
   $stmt->execute([$_GET['delete']]);
   header('Location: services_crud.php');
   exit;
}

// Toggle featured status
if(isset($_GET['toggle_featured'])) {
   $stmt = $pdo->prepare("UPDATE services SET featured = NOT featured WHERE id = ?");
   $stmt->execute([$_GET['toggle_featured']]);
   header('Location: services_crud.php');
   exit;
}

// Toggle status
if(isset($_GET['toggle_status'])) {
   $stmt = $pdo->prepare("UPDATE services SET status = CASE WHEN status = 'active' THEN 'inactive' ELSE 'active' END WHERE id = ?");
   $stmt->execute([$_GET['toggle_status']]);
   header('Location: services_crud.php');
   exit;
}

// Handle form submission for adding/editing services
if($_SERVER['REQUEST_METHOD'] == 'POST') {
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
        // Update existing service
        $sql = "UPDATE services SET 
            title_ku = ?, title_ar = ?, title_en = ?,
            description_ku = ?, description_ar = ?, description_en = ?,
            short_description_ku = ?, short_description_ar = ?, short_description_en = ?,
            icon = ?, features_ku = ?, features_ar = ?, features_en = ?,
            price_range = ?, duration = ?, status = ?, featured = ?, sort_order = ?";
        
        $params = [
            $_POST['title_ku'], $_POST['title_ar'], $_POST['title_en'],
            $_POST['description_ku'], $_POST['description_ar'], $_POST['description_en'],
            $_POST['short_description_ku'], $_POST['short_description_ar'], $_POST['short_description_en'],
            $_POST['icon'], $_POST['features_ku'], $_POST['features_ar'], $_POST['features_en'],
            $_POST['price_range'], $_POST['duration'], $_POST['status'], $_POST['featured'], $_POST['sort_order']
        ];
        
        if($image_path) {
            $sql .= ", image = ?";
            $params[] = $image_path;
        }
        
        $sql .= " WHERE id = ?";
        $params[] = $_POST['edit_id'];
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
    } else {
        // Insert new service
        $stmt = $pdo->prepare("INSERT INTO services (
            title_ku, title_ar, title_en,
            description_ku, description_ar, description_en,
            short_description_ku, short_description_ar, short_description_en,
            icon, features_ku, features_ar, features_en,
            price_range, duration, status, featured, sort_order, image
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        
        $stmt->execute([
            $_POST['title_ku'], $_POST['title_ar'], $_POST['title_en'],
            $_POST['description_ku'], $_POST['description_ar'], $_POST['description_en'],
            $_POST['short_description_ku'], $_POST['short_description_ar'], $_POST['short_description_en'],
            $_POST['icon'], $_POST['features_ku'], $_POST['features_ar'], $_POST['features_en'],
            $_POST['price_range'], $_POST['duration'], $_POST['status'], $_POST['featured'], $_POST['sort_order'], $image_path
        ]);
    }
    
    header('Location: services_crud.php');
    exit;
}

// Get service for editing
$edit_service = null;
if(isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM services WHERE id = ?");
    $stmt->execute([$_GET['edit']]);
    $edit_service = $stmt->fetch();
}

// Get all services
$sql = "SELECT * FROM services ORDER BY sort_order ASC, created_at DESC";
$services_list = $pdo->query($sql)->fetchAll();

// Get unique categories
$categories = $pdo->query("SELECT DISTINCT category FROM services WHERE category IS NOT NULL ORDER BY category")->fetchAll();

// Bootstrap Icons for selection
$bootstrap_icons = [
    'bi-gear', 'bi-lightbulb', 'bi-laptop', 'bi-graph-up', 'bi-headset', 'bi-people',
    'bi-building', 'bi-cart', 'bi-phone', 'bi-envelope', 'bi-calendar', 'bi-star',
    'bi-heart', 'bi-shield', 'bi-tools', 'bi-wrench', 'bi-cog', 'bi-settings'
];
?>

<!DOCTYPE html>
<html dir="rtl" lang="ku">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>بەڕێوەبردنی خزمەتگوزارییەکان - Admin Panel</title>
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
        
        .service-card {
            transition: transform 0.3s ease;
        }
        
        .service-card:hover {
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
        
        .icon-preview {
            font-size: 2rem;
            color: var(--primary-color);
            text-align: center;
            padding: 1rem;
            background: #f8f9fa;
            border-radius: 10px;
            margin-bottom: 1rem;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="bi bi-gear-wide-connected me-2"></i>
                بەڕێوەبردنی خزمەتگوزارییەکان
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
            <!-- Add/Edit Service Form -->
            <div class="col-lg-5">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">
                            <i class="bi bi-plus-circle me-2"></i>
                            <?= $edit_service ? 'دەستکاریکردنی خزمەتگوزاری' : 'زیادکردنی خزمەتگوزاری نوێ' ?>
                        </h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" enctype="multipart/form-data">
                            <?php if($edit_service): ?>
                                <input type="hidden" name="edit_id" value="<?= $edit_service['id'] ?>">
                            <?php endif; ?>
                            
                            <!-- Title Fields -->
                            <div class="mb-3">
                                <label class="form-label">ناونیشان (کوردی) *</label>
                                <input type="text" class="form-control" name="title_ku" 
                                       value="<?= $edit_service ? htmlspecialchars($edit_service['title_ku']) : '' ?>" required>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">ناونیشان (عەرەبی)</label>
                                <input type="text" class="form-control" name="title_ar" 
                                       value="<?= $edit_service ? htmlspecialchars($edit_service['title_ar']) : '' ?>">
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">ناونیشان (ئینگلیزی)</label>
                                <input type="text" class="form-control" name="title_en" 
                                       value="<?= $edit_service ? htmlspecialchars($edit_service['title_en']) : '' ?>">
                            </div>
                            
                            <!-- Short Description Fields -->
                            <div class="mb-3">
                                <label class="form-label">کورتە وەسف (کوردی)</label>
                                <textarea class="form-control" name="short_description_ku" rows="2"><?= $edit_service ? htmlspecialchars($edit_service['short_description_ku']) : '' ?></textarea>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">کورتە وەسف (عەرەبی)</label>
                                <textarea class="form-control" name="short_description_ar" rows="2"><?= $edit_service ? htmlspecialchars($edit_service['short_description_ar']) : '' ?></textarea>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">کورتە وەسف (ئینگلیزی)</label>
                                <textarea class="form-control" name="short_description_en" rows="2"><?= $edit_service ? htmlspecialchars($edit_service['short_description_en']) : '' ?></textarea>
                            </div>
                            
                            <!-- Description Fields -->
                            <div class="mb-3">
                                <label class="form-label">وەسف (کوردی)</label>
                                <textarea class="form-control" name="description_ku" rows="3"><?= $edit_service ? htmlspecialchars($edit_service['description_ku']) : '' ?></textarea>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">وەسف (عەرەبی)</label>
                                <textarea class="form-control" name="description_ar" rows="3"><?= $edit_service ? htmlspecialchars($edit_service['description_ar']) : '' ?></textarea>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">وەسف (ئینگلیزی)</label>
                                <textarea class="form-control" name="description_en" rows="3"><?= $edit_service ? htmlspecialchars($edit_service['description_en']) : '' ?></textarea>
                            </div>
                            
                            <!-- Features Fields -->
                            <div class="mb-3">
                                <label class="form-label">تایبەتمەندییەکان (کوردی) - جیاکردنەوە بە |</label>
                                <textarea class="form-control" name="features_ku" rows="3" placeholder="تایبەتمەندی 1|تایبەتمەندی 2|تایبەتمەندی 3"><?= $edit_service ? htmlspecialchars($edit_service['features_ku']) : '' ?></textarea>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">تایبەتمەندییەکان (عەرەبی) - جیاکردنەوە بە |</label>
                                <textarea class="form-control" name="features_ar" rows="3" placeholder="الميزة 1|الميزة 2|الميزة 3"><?= $edit_service ? htmlspecialchars($edit_service['features_ar']) : '' ?></textarea>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">تایبەتمەندییەکان (ئینگلیزی) - جیاکردنەوە بە |</label>
                                <textarea class="form-control" name="features_en" rows="3" placeholder="Feature 1|Feature 2|Feature 3"><?= $edit_service ? htmlspecialchars($edit_service['features_en']) : '' ?></textarea>
                            </div>
                            
                            <!-- Other Fields -->
                            <div class="row">
                                <!-- Category field removed - no longer used -->
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">دۆخ</label>
                                        <select class="form-select" name="status">
                                            <option value="active" <?= ($edit_service && $edit_service['status'] == 'active') ? 'selected' : '' ?>>Active</option>
                                            <option value="inactive" <?= ($edit_service && $edit_service['status'] == 'inactive') ? 'selected' : '' ?>>Inactive</option>
                                            <option value="maintenance" <?= ($edit_service && $edit_service['status'] == 'maintenance') ? 'selected' : '' ?>>Maintenance</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">ئایکۆن</label>
                                        <select class="form-select" name="icon" id="iconSelect">
                                            <?php foreach ($bootstrap_icons as $icon): ?>
                                                <option value="<?= $icon ?>" <?= ($edit_service && $edit_service['icon'] == $icon) ? 'selected' : '' ?>><?= $icon ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <div class="icon-preview" id="iconPreview">
                                            <i class="<?= $edit_service ? $edit_service['icon'] : 'bi-gear' ?>"></i>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">جێگەی نیشاندان</label>
                                        <input type="number" class="form-control" name="sort_order" 
                                               value="<?= $edit_service ? $edit_service['sort_order'] : '0' ?>" min="0">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">بڕی نرخ</label>
                                        <input type="text" class="form-control" name="price_range" 
                                               value="<?= $edit_service ? htmlspecialchars($edit_service['price_range']) : '' ?>" placeholder="$100 - $1000">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">ماوەی کات</label>
                                        <input type="text" class="form-control" name="duration" 
                                               value="<?= $edit_service ? htmlspecialchars($edit_service['duration']) : '' ?>" placeholder="2-4 weeks">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <div class="form-check mt-4">
                                            <input class="form-check-input" type="checkbox" name="featured" value="1" 
                                                   <?= ($edit_service && $edit_service['featured']) ? 'checked' : '' ?>>
                                            <label class="form-check-label">خزمەتگوزاری تایبەت</label>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">وێنە</label>
                                        <input type="file" class="form-control" name="image" accept="image/*">
                                        <?php if($edit_service && $edit_service['image']): ?>
                                            <small class="text-muted">Current: <?= basename($edit_service['image']) ?></small>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-save me-2"></i>
                                    <?= $edit_service ? 'نوێکردنەوە' : 'زیادکردن' ?>
                                </button>
                                
                                <?php if($edit_service): ?>
                                    <a href="services_crud.php" class="btn btn-secondary">
                                        <i class="bi bi-x-circle me-2"></i>
                                        هەڵوەشاندنەوە
                                    </a>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            
            <!-- Services List -->
            <div class="col-lg-7">
                <div class="card">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0">
                            <i class="bi bi-list-ul me-2"></i>
                            لیستی خزمەتگوزارییەکان
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if(empty($services_list)): ?>
                            <div class="text-center py-4">
                                <i class="bi bi-gear-wide-connected" style="font-size: 3rem; color: #ccc;"></i>
                                <p class="text-muted mt-2">هیچ خزمەتگوزارییەک نەدۆزرایەوە</p>
                            </div>
                        <?php else: ?>
                            <div class="row">
                                <?php foreach($services_list as $service): ?>
                                    <div class="col-md-6 mb-3">
                                        <div class="card service-card h-100">
                                            <div class="card-body">
                                                <div class="d-flex justify-content-between align-items-start mb-2">
                                                    <span class="status-badge badge bg-<?= $service['status'] == 'active' ? 'success' : ($service['status'] == 'inactive' ? 'warning' : 'secondary') ?>">
                                                        <?= ucfirst($service['status']) ?>
                                                    </span>
                                                    <?php if($service['featured']): ?>
                                                        <span class="featured-badge badge">⭐ Featured</span>
                                                    <?php endif; ?>
                                                </div>
                                                
                                                <div class="text-center mb-2">
                                                    <i class="<?= htmlspecialchars($service['icon']) ?>" style="font-size: 2rem; color: var(--primary-color);"></i>
                                                </div>
                                                
                                                <h6 class="card-title"><?= htmlspecialchars($service['title_ku']) ?></h6>
                                                
                                                <?php if($service['short_description_ku']): ?>
                                                    <p class="card-text small text-muted">
                                                        <?= htmlspecialchars(substr($service['short_description_ku'], 0, 80)) ?>...
                                                    </p>
                                                <?php endif; ?>
                                                
                                                <div class="mb-2">
                                                    <small class="text-muted">
                                                        <i class="bi bi-tag me-1"></i>
                                                        <?= htmlspecialchars($service['category']) ?>
                                                    </small>
                                                    <br>
                                                    <?php if($service['price_range']): ?>
                                                        <small class="text-muted">
                                                            <i class="bi bi-currency-dollar me-1"></i>
                                                            <?= htmlspecialchars($service['price_range']) ?>
                                                        </small>
                                                        <br>
                                                    <?php endif; ?>
                                                    <?php if($service['duration']): ?>
                                                        <small class="text-muted">
                                                            <i class="bi bi-clock me-1"></i>
                                                            <?= htmlspecialchars($service['duration']) ?>
                                                        </small>
                                                        <br>
                                                    <?php endif; ?>
                                                    <small class="text-muted">
                                                        <i class="bi bi-sort-numeric-up me-1"></i>
                                                        <?= $service['sort_order'] ?>
                                                    </small>
                                                </div>
                                                
                                                <div class="btn-group w-100" role="group">
                                                    <a href="?edit=<?= $service['id'] ?>" class="btn btn-sm btn-outline-primary">
                                                        <i class="bi bi-pencil"></i>
                                                    </a>
                                                    <a href="?toggle_featured=<?= $service['id'] ?>" class="btn btn-sm btn-outline-warning">
                                                        <i class="bi bi-star<?= $service['featured'] ? '-fill' : '' ?>"></i>
                                                    </a>
                                                    <a href="?toggle_status=<?= $service['id'] ?>" class="btn btn-sm btn-outline-info">
                                                        <i class="bi bi-toggle-<?= $service['status'] == 'active' ? 'on' : 'off' ?>"></i>
                                                    </a>
                                                    <a href="?delete=<?= $service['id'] ?>" class="btn btn-sm btn-outline-danger" 
                                                       onclick="return confirm('دڵنیای لە سڕینەوەی ئەم خزمەتگوزارییە؟')">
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
        // Icon preview functionality
        document.getElementById('iconSelect').addEventListener('change', function() {
            const iconPreview = document.getElementById('iconPreview');
            const selectedIcon = this.value;
            iconPreview.innerHTML = `<i class="${selectedIcon}"></i>`;
        });
    </script>
</body>
</html>
