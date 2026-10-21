    <?php
    session_start();
    require_once '../includes/config.php';

    // Check if admin is logged in
    if(!isset($_SESSION['admin_logged_in'])) {
    header('Location: login.php');
    exit;
    }

    // Delete exhibition
    if(isset($_GET['delete'])) {
    $stmt = $pdo->prepare("DELETE FROM exhibitions WHERE id = ?");
    $stmt->execute([$_GET['delete']]);
    header('Location: exhibitions_crud.php');
    exit;
    }

    // Toggle featured status
    if(isset($_GET['toggle_featured'])) {
    $stmt = $pdo->prepare("UPDATE exhibitions SET featured = NOT featured WHERE id = ?");
    $stmt->execute([$_GET['toggle_featured']]);
    header('Location: exhibitions_crud.php');
    exit;
    }

    // Toggle status
    if(isset($_GET['toggle_status'])) {
    $stmt = $pdo->prepare("UPDATE exhibitions SET status = CASE WHEN status = 'active' THEN 'inactive' ELSE 'active' END WHERE id = ?");
    $stmt->execute([$_GET['toggle_status']]);
    header('Location: exhibitions_crud.php');
    exit;
    }

    // Handle form submission for adding/editing exhibitions
    if($_SERVER['REQUEST_METHOD'] == 'POST') {
        // Debug: Log form data
        error_log("Form submitted: " . print_r($_POST, true));
        
        $image_path = '';
        if(isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
            $target_dir = "../uploads/";
            if (!file_exists($target_dir)) {
                mkdir($target_dir, 0777, true);
            }
            $image_path = $target_dir . time() . '_' . basename($_FILES['image']['name']);
            move_uploaded_file($_FILES['image']['tmp_name'], $image_path);
            // Store the path without the ../ prefix for web access
            $image_path = 'uploads/' . time() . '_' . basename($_FILES['image']['name']);
        }
        
        if(isset($_POST['edit_id'])) {
            // Update existing exhibition
            $sql = "UPDATE exhibitions SET 
                title_ku = ?, title_ar = ?, title_en = ?,
                description_ku = ?, description_ar = ?, description_en = ?,
                country_id = ?, category_id = ?, 
                start_date = ?, end_date = ?, venue = ?, website = ?, status = ?, featured = ?";
            
            // Handle featured checkbox properly
            $featured = isset($_POST['featured']) ? 1 : 0;
            
            $params = [
                $_POST['title_ku'], $_POST['title_ar'], $_POST['title_en'],
                $_POST['description_ku'], $_POST['description_ar'], $_POST['description_en'],
                $_POST['country_id'], $_POST['category_id'],
                $_POST['start_date'], $_POST['end_date'], $_POST['venue'], $_POST['website'],
                $_POST['status'], $featured
            ];
            
            if($image_path) {
                $sql .= ", image = ?";
                $params[] = $image_path;
            }
            
            $sql .= " WHERE id = ?";
            $params[] = $_POST['edit_id'];
            
            $stmt = $pdo->prepare($sql);
            if (!$stmt->execute($params)) {
                error_log("Exhibition update failed: " . implode(", ", $stmt->errorInfo()));
            } else {
                error_log("Exhibition updated successfully: ID " . $_POST['edit_id']);
            }
        } else {
            // Insert new exhibition
            $stmt = $pdo->prepare("INSERT INTO exhibitions (
                title_ku, title_ar, title_en,
                description_ku, description_ar, description_en,
                country_id, category_id, 
                start_date, end_date, venue, website, image, status, featured
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            
            // Handle featured checkbox properly
            $featured = isset($_POST['featured']) ? 1 : 0;
            
            if (!$stmt->execute([
                $_POST['title_ku'], $_POST['title_ar'], $_POST['title_en'],
                $_POST['description_ku'], $_POST['description_ar'], $_POST['description_en'],
                $_POST['country_id'], $_POST['category_id'],
                $_POST['start_date'], $_POST['end_date'], $_POST['venue'], $_POST['website'],
                $image_path, $_POST['status'], $featured
            ])) {
                error_log("Exhibition insert failed: " . implode(", ", $stmt->errorInfo()));
            } else {
                error_log("Exhibition inserted successfully");
            }
        }
        
        header('Location: exhibitions_crud.php');
        exit;
    }

    // Get exhibition for editing
    $edit_exhibition = null;
    if(isset($_GET['edit'])) {
        $stmt = $pdo->prepare("SELECT * FROM exhibitions WHERE id = ?");
        $stmt->execute([$_GET['edit']]);
        $edit_exhibition = $stmt->fetch();
    }

    // Get search parameter
    $search = $_GET['search'] ?? '';

    // Get all exhibitions with search functionality
    $sql = "SELECT e.*, c.name as country_name, cat.name as category_name 
            FROM exhibitions e 
            LEFT JOIN countries c ON e.country_id = c.id 
            LEFT JOIN categories cat ON e.category_id = cat.id";

    $params = [];

    if (!empty($search)) {
        $sql .= " WHERE (e.title_ku LIKE ? OR e.title_ar LIKE ? OR e.title_en LIKE ? 
                        OR e.description_ku LIKE ? OR e.description_ar LIKE ? OR e.description_en LIKE ?
                        OR c.name LIKE ? OR cat.name LIKE ? OR e.venue LIKE ?)";
        $searchTerm = "%$search%";
        $params = array_fill(0, 9, $searchTerm);
    }

    $sql .= " ORDER BY e.featured DESC, e.start_date DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $exhibitions_list = $stmt->fetchAll();

    // Get countries and categories
    $countries = $pdo->query("SELECT * FROM countries ORDER BY name")->fetchAll();
    $categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();
    ?>

    <!DOCTYPE html>
    <html dir="rtl" lang="ku">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
        <meta http-equiv="Pragma" content="no-cache">
        <meta http-equiv="Expires" content="0">
        <title>بەڕێوەبردنی پێشانگاکان - Admin Panel</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css?v=<?= time() ?>" rel="stylesheet">
        <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css?v=<?= time() ?>" rel="stylesheet">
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
            
            .exhibition-card {
                transition: transform 0.3s ease;
            }
            
            .exhibition-card:hover {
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
            
            .exhibition-image {
                width: 100%;
                height: 150px;
                object-fit: cover;
                border-radius: 10px;
            }
            
            .exhibition-icon {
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
            
            .exhibition-thumbnail {
                border: 2px solid #e9ecef;
            }
            
            .exhibition-placeholder {
                border: 2px solid #e9ecef;
            }
            
            /* Search Bar Styling */
            .search-container {
                background: #f8f9fa;
                border: 1px solid #e9ecef;
                border-radius: 8px;
                padding: 1rem;
                margin-bottom: 1rem;
            }
            
            .search-container .input-group {
                box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            }
            
            .search-container .form-control:focus {
                border-color: #28a745;
                box-shadow: 0 0 0 0.2rem rgba(40, 167, 69, 0.25);
            }
            
            .search-results-info {
                background: #e7f3ff;
                border: 1px solid #b3d9ff;
                border-radius: 6px;
                padding: 0.5rem 0.75rem;
            }
            
            .exhibition-title strong {
                color: #212529;
                font-size: 0.95rem;
            }
            
            .badge {
                font-size: 0.75rem;
                padding: 0.35em 0.65em;
            }
            
            .btn-group .btn {
                border-radius: 6px;
                margin-right: 2px;
            }
            
            .btn-group .btn:last-child {
                margin-right: 0;
            }
            
            /* Responsive adjustments */
            @media (max-width: 768px) {
                .table-responsive {
                    font-size: 0.8rem;
                }
                
                .btn-group .btn {
                    padding: 0.25rem 0.5rem;
                    font-size: 0.75rem;
                }
            }
        </style>
    </head>
    <body>
        <!-- Navigation -->
        <nav class="navbar navbar-expand-lg navbar-dark">
            <div class="container">
                <a class="navbar-brand" href="index.php">
                    <i class="bi bi-calendar-event me-2"></i>
                    بەڕێوەبردنی پێشانگاکان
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
                <!-- Add/Edit Exhibition Form -->
                <div class="col-lg-4">
                    <div class="card">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0">
                                <i class="bi bi-plus-circle me-2"></i>
                                <?= $edit_exhibition ? 'دەستکاریکردنی پێشانگا' : 'زیادکردنی پێشانگای نوێ' ?>
                            </h5>
                        </div>
                        <div class="card-body">
                            <form method="POST" enctype="multipart/form-data">
                                <?php if($edit_exhibition): ?>
                                    <input type="hidden" name="edit_id" value="<?= $edit_exhibition['id'] ?>">
                                <?php endif; ?>
                                
                                <!-- Title Fields -->
                                <div class="mb-3">
                                    <label class="form-label">ناونیشان (کوردی) *</label>
                                    <input type="text" class="form-control" name="title_ku" 
                                        value="<?= $edit_exhibition ? htmlspecialchars($edit_exhibition['title_ku']) : '' ?>" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">ناونیشان (عەرەبی)</label>
                                    <input type="text" class="form-control" name="title_ar" 
                                        value="<?= $edit_exhibition ? htmlspecialchars($edit_exhibition['title_ar']) : '' ?>">
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">ناونیشان (ئینگلیزی)</label>
                                    <input type="text" class="form-control" name="title_en" 
                                        value="<?= $edit_exhibition ? htmlspecialchars($edit_exhibition['title_en']) : '' ?>">
                                </div>
                                
                                <!-- Description Fields -->
                                <div class="mb-3">
                                    <label class="form-label">وەسف (کوردی)</label>
                                    <textarea class="form-control" name="description_ku" rows="3"><?= $edit_exhibition ? htmlspecialchars($edit_exhibition['description_ku']) : '' ?></textarea>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">وەسف (عەرەبی)</label>
                                    <textarea class="form-control" name="description_ar" rows="3"><?= $edit_exhibition ? htmlspecialchars($edit_exhibition['description_ar']) : '' ?></textarea>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">وەسف (ئینگلیزی)</label>
                                    <textarea class="form-control" name="description_en" rows="3"><?= $edit_exhibition ? htmlspecialchars($edit_exhibition['description_en']) : '' ?></textarea>
                                </div>
                                
                                <!-- Other Fields -->
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">وڵات</label>
                                            <select class="form-select" name="country_id">
                                                <option value="">هەڵبژاردنی وڵات</option>
                                                <?php foreach($countries as $country): ?>
                                                    <option value="<?= $country['id'] ?>" <?= ($edit_exhibition && $edit_exhibition['country_id'] == $country['id']) ? 'selected' : '' ?>>
                                                        <?= htmlspecialchars($country['name']) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">کاتیگۆری</label>
                                            <select class="form-select" name="category_id">
                                                <option value="">هەڵبژاردنی کاتیگۆری</option>
                                                <?php foreach($categories as $category): ?>
                                                    <option value="<?= $category['id'] ?>" <?= ($edit_exhibition && $edit_exhibition['category_id'] == $category['id']) ? 'selected' : '' ?>>
                                                        <?= htmlspecialchars($category['name']) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">بەرواری دەستپێک</label>
                                            <input type="date" class="form-control" name="start_date" 
                                                value="<?= $edit_exhibition ? $edit_exhibition['start_date'] : '' ?>">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">بەرواری کۆتایی</label>
                                            <input type="date" class="form-control" name="end_date" 
                                                value="<?= $edit_exhibition ? $edit_exhibition['end_date'] : '' ?>">
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">شوێن</label>
                                            <input type="text" class="form-control" name="venue" 
                                                value="<?= $edit_exhibition ? htmlspecialchars($edit_exhibition['venue']) : '' ?>">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">ماڵپەڕ</label>
                                            <input type="url" class="form-control" name="website" 
                                                value="<?= $edit_exhibition ? htmlspecialchars($edit_exhibition['website']) : '' ?>">
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">دۆخ</label>
                                            <select class="form-select" name="status">
                                                <option value="active" <?= ($edit_exhibition && $edit_exhibition['status'] == 'active') ? 'selected' : '' ?>>Active</option>
                                                <option value="inactive" <?= ($edit_exhibition && $edit_exhibition['status'] == 'inactive') ? 'selected' : '' ?>>Inactive</option>
                                                <option value="pending" <?= ($edit_exhibition && $edit_exhibition['status'] == 'pending') ? 'selected' : '' ?>>Pending</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <div class="form-check mt-4">
                                                <input class="form-check-input" type="checkbox" name="featured" value="1" 
                                                    <?= ($edit_exhibition && $edit_exhibition['featured']) ? 'checked' : '' ?>>
                                                <label class="form-check-label">پێشانگای تایبەت</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">وێنە</label>
                                    <input type="file" class="form-control" name="image" accept="image/*">
                                    <?php if($edit_exhibition && $edit_exhibition['image']): ?>
                                        <small class="text-muted">Current: <?= basename($edit_exhibition['image']) ?></small>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="d-grid gap-2">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="bi bi-save me-2"></i>
                                        <?= $edit_exhibition ? 'نوێکردنەوە' : 'زیادکردن' ?>
                                    </button>
                                    
                                    <?php if($edit_exhibition): ?>
                                        <a href="exhibitions_crud.php" class="btn btn-secondary">
                                            <i class="bi bi-x-circle me-2"></i>
                                            هەڵوەشاندنەوە
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                
                <!-- Exhibitions List -->
                <div class="col-lg-8">
                    <div class="card">
                        <div class="card-header bg-success text-white d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">
                                <i class="bi bi-list-ul me-2"></i>
                                لیستی پێشانگاکان (<?= count($exhibitions_list) ?>)
                            </h5>
                            <div class="d-flex gap-2">
                                <button class="btn btn-light btn-sm" onclick="exportTable()">
                                    <i class="bi bi-download me-1"></i> Export
                                </button>
                            </div>
                        </div>
                        <div class="card-body p-0">
                            <!-- Search Bar - Always visible -->
                            <div class="search-container">
                                <form method="GET" class="d-flex gap-2">
                                    <div class="input-group flex-grow-1">
                                        <span class="input-group-text bg-white">
                                            <i class="bi bi-search text-muted"></i>
                                        </span>
                                    <input type="text" 
                                           class="form-control" 
                                           name="search" 
                                           value="<?= htmlspecialchars($search) ?>" 
                                           placeholder="گەڕان بۆ پێشانگاکان بە ناونیشان، وەسف، وڵات، پۆل، یان شوێن..."
                                           autocomplete="off">
                                        <?php if (!empty($search)): ?>
                                            <a href="exhibitions_crud.php" class="btn btn-outline-secondary" title="گەڕانەکە پاک بکەرەوە">
                                                <i class="bi bi-x"></i>
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                <button type="submit" class="btn btn-success">
                                    <i class="bi bi-search me-1"></i>گەڕان
                                </button>
                                </form>
                                <?php if (!empty($search)): ?>
                                    <div class="search-results-info mt-2">
                                        <small class="text-primary">
                                            <i class="bi bi-info-circle me-1"></i>
                                            ئەنجامەکان بۆ: "<strong><?= htmlspecialchars($search) ?></strong>" 
                                            (<?= count($exhibitions_list) ?> ئەنجام)
                                        </small>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <?php if(empty($exhibitions_list)): ?>
                                <div class="text-center py-5">
                                    <i class="bi bi-calendar-event" style="font-size: 4rem; color: #ccc;"></i>
                                <?php if (!empty($search)): ?>
                                    <p class="text-muted mt-3">هیچ پێشانگایەک نەدۆزرایەوە بەپێی گەڕانەکەت</p>
                                    <small class="text-muted">تاقی بکەرەوە بە وشەی جیاواز یان <a href="exhibitions_crud.php">گەڕانەکە پاک بکەرەوە</a></small>
                                <?php else: ?>
                                        <p class="text-muted mt-3">هیچ پێشانگایەک نەدۆزرایەوە</p>
                                        <small class="text-muted">Add your first exhibition using the form on the left</small>
                                    <?php endif; ?>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-hover mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th style="width: 50px;">#</th>
                                                <th style="width: 80px;">Image</th>
                                                <th>Title</th>
                                                <th style="width: 100px;">Country</th>
                                                <th style="width: 100px;">Category</th>
                                                <th style="width: 100px;">Status</th>
                                                <th style="width: 100px;">Featured</th>
                                                <th style="width: 120px;">Start Date</th>
                                                <th style="width: 150px;">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach($exhibitions_list as $index => $exhibition): ?>
                                                <tr>
                                                    <td class="text-muted"><?= $index + 1 ?></td>
                                                    <td>
                                                        <?php if($exhibition['image']): ?>
                                                            <img src="../<?= htmlspecialchars($exhibition['image']) ?>" 
                                                                alt="Exhibition Image" 
                                                                class="exhibition-thumbnail"
                                                                style="width: 50px; height: 50px; object-fit: cover; border-radius: 8px;">
                                                        <?php else: ?>
                                                            <div class="exhibition-placeholder" 
                                                                style="width: 50px; height: 50px; background: linear-gradient(135deg, #e3f2fd, #bbdefb); border-radius: 8px; display: flex; align-items: center; justify-content: center;">
                                                                <i class="bi bi-image text-muted"></i>
                                                            </div>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <div class="exhibition-title">
                                                            <strong class="d-block"><?= htmlspecialchars($exhibition['title_ku'] ?: $exhibition['title_en'] ?: $exhibition['title_ar']) ?></strong>
                                                            <?php if($exhibition['venue']): ?>
                                                                <small class="text-muted d-block">
                                                                    <i class="bi bi-geo-alt me-1"></i>
                                                                    <?= htmlspecialchars($exhibition['venue']) ?>
                                                                </small>
                                                            <?php endif; ?>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <?php if($exhibition['country_name']): ?>
                                                            <span class="badge bg-light text-dark">
                                                                <i class="bi bi-flag me-1"></i>
                                                                <?= htmlspecialchars($exhibition['country_name']) ?>
                                                            </span>
                                                        <?php else: ?>
                                                            <span class="text-muted">-</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <?php if($exhibition['category_name']): ?>
                                                            <span class="badge bg-info text-white">
                                                                <i class="bi bi-tag me-1"></i>
                                                                <?= htmlspecialchars($exhibition['category_name']) ?>
                                                            </span>
                                                        <?php else: ?>
                                                            <span class="text-muted">-</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <span class="badge bg-<?= $exhibition['status'] == 'active' ? 'success' : ($exhibition['status'] == 'pending' ? 'warning' : 'secondary') ?>">
                                                            <?= ucfirst($exhibition['status']) ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <?php if($exhibition['featured']): ?>
                                                            <span class="badge featured-badge">
                                                                <i class="bi bi-star-fill me-1"></i> Featured
                                                            </span>
                                                        <?php else: ?>
                                                            <span class="badge bg-light text-muted">-</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <?php if($exhibition['start_date']): ?>
                                                            <span class="text-muted">
                                                                <?= date('M d, Y', strtotime($exhibition['start_date'])) ?>
                                                            </span>
                                                        <?php else: ?>
                                                            <span class="text-muted">-</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <div class="btn-group" role="group">
                                                            <a href="?edit=<?= $exhibition['id'] ?>" 
                                                            class="btn btn-sm btn-outline-primary" 
                                                            title="Edit">
                                                                <i class="bi bi-pencil"></i>
                                                            </a>
                                                            <a href="?toggle_featured=<?= $exhibition['id'] ?>" 
                                                            class="btn btn-sm btn-outline-warning" 
                                                            title="<?= $exhibition['featured'] ? 'Remove from Featured' : 'Mark as Featured' ?>">
                                                                <i class="bi bi-star<?= $exhibition['featured'] ? '-fill' : '' ?>"></i>
                                                            </a>
                                                            <a href="?toggle_status=<?= $exhibition['id'] ?>" 
                                                            class="btn btn-sm btn-outline-info" 
                                                            title="Toggle Status">
                                                                <i class="bi bi-toggle-<?= $exhibition['status'] == 'active' ? 'on' : 'off' ?>"></i>
                                                            </a>
                                                            <a href="?delete=<?= $exhibition['id'] ?>" 
                                                            class="btn btn-sm btn-outline-danger" 
                                                            onclick="return confirm('دڵنیای لە سڕینەوەی ئەم پێشانگایە؟')"
                                                            title="Delete">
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

        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
        
        <script>
            // Export table functionality
            function exportTable() {
                const table = document.querySelector('table');
                const rows = Array.from(table.querySelectorAll('tr'));
                
                let csv = [];
                rows.forEach(row => {
                    const cols = Array.from(row.querySelectorAll('td, th'));
                    const rowData = cols.map(col => {
                        // Clean text content and remove HTML
                        let text = col.textContent || col.innerText || '';
                        text = text.replace(/"/g, '""'); // Escape quotes
                        return `"${text.trim()}"`;
                    });
                    csv.push(rowData.join(','));
                });
                
                const csvContent = csv.join('\n');
                const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
                const link = document.createElement('a');
                
                if (link.download !== undefined) {
                    const url = URL.createObjectURL(blob);
                    link.setAttribute('href', url);
                    link.setAttribute('download', 'exhibitions_list.csv');
                    link.style.visibility = 'hidden';
                    document.body.appendChild(link);
                    link.click();
                    document.body.removeChild(link);
                }
            }
            
            // Add tooltips to action buttons
            document.addEventListener('DOMContentLoaded', function() {
                const tooltipTriggerList = [].slice.call(document.querySelectorAll('[title]'));
                tooltipTriggerList.map(function (tooltipTriggerEl) {
                    return new bootstrap.Tooltip(tooltipTriggerEl);
                });
            });
        </script>
    </body>
    </html>
