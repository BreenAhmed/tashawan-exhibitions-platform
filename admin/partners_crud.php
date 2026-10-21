<?php
session_start();
require_once '../includes/config.php';

// Check if admin is logged in
if(!isset($_SESSION['admin_logged_in'])) {
   header('Location: login.php');
   exit;
}

// Delete partner
if(isset($_GET['delete'])) {
   $stmt = $pdo->prepare("SELECT logo_path FROM partners WHERE id = ?");
   $stmt->execute([$_GET['delete']]);
   $partner = $stmt->fetch();
   
   // Delete physical logo file
   if ($partner && $partner['logo_path'] && file_exists('../' . $partner['logo_path'])) {
       unlink('../' . $partner['logo_path']);
   }
   
   // Delete from database
   $stmt = $pdo->prepare("DELETE FROM partners WHERE id = ?");
   $stmt->execute([$_GET['delete']]);
   header('Location: partners_crud.php');
   exit;
}

// Toggle featured status
if(isset($_GET['toggle_featured'])) {
   $stmt = $pdo->prepare("UPDATE partners SET featured = NOT featured WHERE id = ?");
   $stmt->execute([$_GET['toggle_featured']]);
   header('Location: partners_crud.php');
   exit;
}

// Toggle status
if(isset($_GET['toggle_status'])) {
   $stmt = $pdo->prepare("UPDATE partners SET status = CASE WHEN status = 'active' THEN 'inactive' ELSE 'active' END WHERE id = ?");
   $stmt->execute([$_GET['toggle_status']]);
   header('Location: partners_crud.php');
   exit;
}

// Handle form submission for adding/editing partners
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Debug: Log submitted data
    error_log("Partner form submitted: " . json_encode($_POST));
    
    $logo_path = '';
    
    if(isset($_FILES['logo']) && $_FILES['logo']['error'] == 0) {
        $target_dir = "../uploads/partners/logos/";
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        
        $file_extension = strtolower(pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION));
        $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'];
        
        if (in_array($file_extension, $allowed_extensions)) {
            $logo_path = $target_dir . time() . '_' . basename($_FILES['logo']['name']);
            move_uploaded_file($_FILES['logo']['tmp_name'], $logo_path);
        }
    }
    
    if(isset($_POST['edit_id'])) {
        // Update existing partner
        $sql = "UPDATE partners SET 
            name_ku = ?, name_ar = ?, name_en = ?,
            description_ku = ?, description_ar = ?, description_en = ?,
            category = ?, website_url = ?, contact_email = ?, contact_phone = ?,
            country = ?, city = ?, partnership_type = ?, status = ?, featured = ?, sort_order = ?,
            established_date = ?, partnership_start_date = ?, partnership_end_date = ?,
            tags_ku = ?, tags_ar = ?, tags_en = ?,
            achievements_ku = ?, achievements_ar = ?, achievements_en = ?";
        
        // Handle featured checkbox properly
        $featured = isset($_POST['featured']) ? 1 : 0;
        
        // Handle empty date fields - convert empty strings to NULL
        $established_date = !empty($_POST['established_date']) ? $_POST['established_date'] : null;
        $partnership_start_date = !empty($_POST['partnership_start_date']) ? $_POST['partnership_start_date'] : null;
        $partnership_end_date = !empty($_POST['partnership_end_date']) ? $_POST['partnership_end_date'] : null;
        
        $params = [
            $_POST['name_ku'], $_POST['name_ar'], $_POST['name_en'],
            $_POST['description_ku'], $_POST['description_ar'], $_POST['description_en'],
            $_POST['category'], $_POST['website_url'], $_POST['contact_email'], $_POST['contact_phone'],
            $_POST['country'], $_POST['city'], $_POST['partnership_type'], $_POST['status'], $featured, $_POST['sort_order'],
            $established_date, $partnership_start_date, $partnership_end_date,
            $_POST['tags_ku'], $_POST['tags_ar'], $_POST['tags_en'],
            $_POST['achievements_ku'], $_POST['achievements_ar'], $_POST['achievements_en']
        ];
        
        if($logo_path) {
            $sql .= ", logo_path = ?";
            $params[] = $logo_path;
        }
        
        $sql .= " WHERE id = ?";
        $params[] = $_POST['edit_id'];
        
        try {
            $stmt = $pdo->prepare($sql);
            if (!$stmt->execute($params)) {
                error_log("Partner update failed: " . implode(", ", $stmt->errorInfo()));
                throw new Exception("Database update failed");
            } else {
                error_log("Partner updated successfully: ID " . $_POST['edit_id']);
            }
        } catch (Exception $e) {
            error_log("Partner update exception: " . $e->getMessage());
            // Don't redirect on error, let the page show the error
            $error_message = "Failed to update partner: " . $e->getMessage();
        }
    } else {
        // Insert new partner
        $stmt = $pdo->prepare("INSERT INTO partners (
            name_ku, name_ar, name_en,
            description_ku, description_ar, description_en,
            category, logo_path, website_url, contact_email, contact_phone,
            country, city, partnership_type, status, featured, sort_order,
            established_date, partnership_start_date, partnership_end_date,
            tags_ku, tags_ar, tags_en,
            achievements_ku, achievements_ar, achievements_en
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        
        // Handle featured checkbox properly
        $featured = isset($_POST['featured']) ? 1 : 0;
        
        // Handle empty date fields - convert empty strings to NULL
        $established_date = !empty($_POST['established_date']) ? $_POST['established_date'] : null;
        $partnership_start_date = !empty($_POST['partnership_start_date']) ? $_POST['partnership_start_date'] : null;
        $partnership_end_date = !empty($_POST['partnership_end_date']) ? $_POST['partnership_end_date'] : null;
        
        try {
            if (!$stmt->execute([
                $_POST['name_ku'], $_POST['name_ar'], $_POST['name_en'],
                $_POST['description_ku'], $_POST['description_ar'], $_POST['description_en'],
                $_POST['category'], $logo_path, $_POST['website_url'], $_POST['contact_email'], $_POST['contact_phone'],
                $_POST['country'], $_POST['city'], $_POST['partnership_type'], $_POST['status'], $featured, $_POST['sort_order'],
                $established_date, $partnership_start_date, $partnership_end_date,
                $_POST['tags_ku'], $_POST['tags_ar'], $_POST['tags_en'],
                $_POST['achievements_ku'], $_POST['achievements_ar'], $_POST['achievements_en']
            ])) {
                error_log("Partner insert failed: " . implode(", ", $stmt->errorInfo()));
                throw new Exception("Database insert failed");
            } else {
                error_log("Partner inserted successfully");
            }
        } catch (Exception $e) {
            error_log("Partner insert exception: " . $e->getMessage());
            // Don't redirect on error, let the page show the error
            $error_message = "Failed to insert partner: " . $e->getMessage();
        }
    }
    
    // Only redirect if there are no errors
    if (!isset($error_message)) {
        // Debug: Log redirect attempt
        error_log("Redirecting to: partners_crud.php");
        
        header('Location: partners_crud.php');
        exit;
    }
}

// Get partner for editing
$edit_partner = null;
if(isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM partners WHERE id = ?");
    $stmt->execute([$_GET['edit']]);
    $edit_partner = $stmt->fetch();
}

// Get all partners
$sql = "SELECT * FROM partners ORDER BY sort_order ASC, created_at DESC";
$partners_list = $pdo->query($sql)->fetchAll();

// Get unique categories
$categories = $pdo->query("SELECT DISTINCT category FROM partners WHERE category IS NOT NULL ORDER BY category")->fetchAll();
?>

<!DOCTYPE html>
<html dir="rtl" lang="ku">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>بەڕێوەبردنی ھاوکارەکان - Admin Panel</title>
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
        
        .partner-item-card {
            transition: transform 0.3s ease;
        }
        
        .partner-item-card:hover {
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
        
        .partnership-type-badge {
            font-size: 0.75rem;
            padding: 4px 8px;
            border-radius: 12px;
            font-weight: 500;
        }
        
        .form-control, .form-select {
            border-radius: 10px;
            border: 2px solid #e9ecef;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: var(--accent-color);
            box-shadow: 0 0 0 0.2rem rgba(0, 212, 255, 0.25);
        }
        
        .logo-preview {
            max-width: 200px;
            max-height: 150px;
            object-fit: contain;
            border-radius: 8px;
            border: 2px solid #e9ecef;
        }
        
        .partner-logo {
            max-width: 80px;
            max-height: 60px;
            object-fit: contain;
            border-radius: 4px;
            border: 1px solid #dee2e6;
        }
        
        .achievements-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        
        .achievements-list li {
            background: rgba(0, 212, 255, 0.1);
            color: var(--accent-color);
            padding: 0.25rem 0.5rem;
            border-radius: 8px;
            font-size: 0.8rem;
            margin-bottom: 0.25rem;
            border: 1px solid rgba(0, 212, 255, 0.2);
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="bi bi-building me-2"></i>
                بەڕێوەبردنی ھاوکارەکان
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
            <!-- Add/Edit Partner Form -->
            <div class="col-lg-5">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">
                            <i class="bi bi-plus-circle me-2"></i>
                            <?= $edit_partner ? 'دەستکاریکردنی ھاوکار' : 'زیادکردنی ھاوکاری نوێ' ?>
                        </h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" enctype="multipart/form-data">
                            <?php if(isset($error_message)): ?>
                                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                    <i class="bi bi-exclamation-triangle me-2"></i>
                                    <?= htmlspecialchars($error_message) ?>
                                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                </div>
                            <?php endif; ?>
                            
                            <?php if($edit_partner): ?>
                                <input type="hidden" name="edit_id" value="<?= $edit_partner['id'] ?>">
                            <?php endif; ?>
                            
                            <!-- Name Fields -->
                            <div class="mb-3">
                                <label class="form-label">ناو (کوردی) *</label>
                                <input type="text" class="form-control" name="name_ku" 
                                       value="<?= $edit_partner ? htmlspecialchars($edit_partner['name_ku']) : '' ?>" required>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">ناو (عەرەبی)</label>
                                <input type="text" class="form-control" name="name_ar" 
                                       value="<?= $edit_partner ? htmlspecialchars($edit_partner['name_ar']) : '' ?>">
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">ناو (ئینگلیزی)</label>
                                <input type="text" class="form-control" name="name_en" 
                                       value="<?= $edit_partner ? htmlspecialchars($edit_partner['name_en']) : '' ?>">
                            </div>
                            
                            <!-- Description Fields -->
                            <div class="mb-3">
                                <label class="form-label">وەسف (کوردی)</label>
                                <textarea class="form-control" name="description_ku" rows="3"><?= $edit_partner ? htmlspecialchars($edit_partner['description_ku']) : '' ?></textarea>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">وەسف (عەرەبی)</label>
                                <textarea class="form-control" name="description_ar" rows="3"><?= $edit_partner ? htmlspecialchars($edit_partner['description_ar']) : '' ?></textarea>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">وەسف (ئینگلیزی)</label>
                                <textarea class="form-control" name="description_en" rows="3"><?= $edit_partner ? htmlspecialchars($edit_partner['description_en']) : '' ?></textarea>
                            </div>
                            
                            <!-- Contact Information -->
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">ئیمەیڵ</label>
                                        <input type="email" class="form-control" name="contact_email" 
                                               value="<?= $edit_partner ? htmlspecialchars($edit_partner['contact_email']) : '' ?>">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">ژمارەی مۆبایل</label>
                                        <input type="text" class="form-control" name="contact_phone" 
                                               value="<?= $edit_partner ? htmlspecialchars($edit_partner['contact_phone']) : '' ?>">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">وڵات</label>
                                        <input type="text" class="form-control" name="country" 
                                               value="<?= $edit_partner ? htmlspecialchars($edit_partner['country']) : '' ?>">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">شار</label>
                                        <input type="text" class="form-control" name="city" 
                                               value="<?= $edit_partner ? htmlspecialchars($edit_partner['city']) : '' ?>">
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Other Fields -->
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">کاتیگۆری</label>
                                        <input type="text" class="form-control" name="category" 
                                               value="<?= $edit_partner ? htmlspecialchars($edit_partner['category']) : '' ?>" 
                                               placeholder="Technology Solutions">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">جۆری ھاوکاری</label>
                                        <select class="form-select" name="partnership_type">
                                            <option value="strategic" <?= ($edit_partner && $edit_partner['partnership_type'] == 'strategic') ? 'selected' : '' ?>>Strategic</option>
                                            <option value="gold" <?= ($edit_partner && $edit_partner['partnership_type'] == 'gold') ? 'selected' : '' ?>>Gold</option>
                                            <option value="silver" <?= ($edit_partner && $edit_partner['partnership_type'] == 'silver') ? 'selected' : '' ?>>Silver</option>
                                            <option value="bronze" <?= ($edit_partner && $edit_partner['partnership_type'] == 'bronze') ? 'selected' : '' ?>>Bronze</option>
                                            <option value="associate" <?= ($edit_partner && $edit_partner['partnership_type'] == 'associate') ? 'selected' : '' ?>>Associate</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">دۆخ</label>
                                        <select class="form-select" name="status">
                                            <option value="active" <?= ($edit_partner && $edit_partner['status'] == 'active') ? 'selected' : '' ?>>Active</option>
                                            <option value="inactive" <?= ($edit_partner && $edit_partner['status'] == 'inactive') ? 'selected' : '' ?>>Inactive</option>
                                            <option value="pending" <?= ($edit_partner && $edit_partner['status'] == 'pending') ? 'selected' : '' ?>>Pending</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">جێگەی نیشاندان</label>
                                        <input type="number" class="form-control" name="sort_order" 
                                               value="<?= $edit_partner ? $edit_partner['sort_order'] : '0' ?>" min="0">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">بەرواری دامەزراندن</label>
                                        <input type="date" class="form-control" name="established_date" 
                                               value="<?= $edit_partner ? $edit_partner['established_date'] : '' ?>">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">بەرواری دەستپێکردنی ھاوکاری</label>
                                        <input type="date" class="form-control" name="partnership_start_date" 
                                               value="<?= $edit_partner ? $edit_partner['partnership_start_date'] : '' ?>">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">بەرواری کۆتایی ھاوکاری</label>
                                <input type="date" class="form-control" name="partnership_end_date" 
                                       value="<?= $edit_partner ? $edit_partner['partnership_end_date'] : '' ?>">
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">لینکی وێبسایت</label>
                                <input type="url" class="form-control" name="website_url" 
                                       value="<?= $edit_partner ? htmlspecialchars($edit_partner['website_url']) : '' ?>" 
                                       placeholder="https://example.com">
                            </div>
                            
                            <!-- Tags Fields -->
                            <div class="mb-3">
                                <label class="form-label">تاگەکان (کوردی) - جیاکردنەوە بە ,</label>
                                <input type="text" class="form-control" name="tags_ku" 
                                       value="<?= $edit_partner ? htmlspecialchars($edit_partner['tags_ku']) : '' ?>" 
                                       placeholder="تاگ1,تاگ2,تاگ3">
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">تاگەکان (عەرەبی) - جیاکردنەوە بە ,</label>
                                <input type="text" class="form-control" name="tags_ar" 
                                       value="<?= $edit_partner ? htmlspecialchars($edit_partner['tags_ar']) : '' ?>" 
                                       placeholder="وسم1,وسم2,وسم3">
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">تاگەکان (ئینگلیزی) - جیاکردنەوە بە ,</label>
                                <input type="text" class="form-control" name="tags_en" 
                                       value="<?= $edit_partner ? htmlspecialchars($edit_partner['tags_en']) : '' ?>" 
                                       placeholder="tag1,tag2,tag3">
                            </div>
                            
                            <!-- Achievements Fields -->
                            <div class="mb-3">
                                <label class="form-label">دەستکەوتەکان (کوردی) - جیاکردنەوە بە ,</label>
                                <textarea class="form-control" name="achievements_ku" rows="2" 
                                          placeholder="دەستکەوت1,دەستکەوت2,دەستکەوت3"><?= $edit_partner ? htmlspecialchars($edit_partner['achievements_ku']) : '' ?></textarea>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">دەستکەوتەکان (عەرەبی) - جیاکردنەوە بە ,</label>
                                <textarea class="form-control" name="achievements_ar" rows="2" 
                                          placeholder="إنجاز1,إنجاز2,إنجاز3"><?= $edit_partner ? htmlspecialchars($edit_partner['achievements_ar']) : '' ?></textarea>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">دەستکەوتەکان (ئینگلیزی) - جیاکردنەوە بە ,</label>
                                <textarea class="form-control" name="achievements_en" rows="2" 
                                          placeholder="achievement1,achievement2,achievement3"><?= $edit_partner ? htmlspecialchars($edit_partner['achievements_en']) : '' ?></textarea>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <div class="form-check mt-4">
                                            <input class="form-check-input" type="checkbox" name="featured" value="1" 
                                                   <?= ($edit_partner && $edit_partner['featured']) ? 'checked' : '' ?>>
                                            <label class="form-check-label">ھاوکاری تایبەت</label>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">لۆگۆ</label>
                                        <input type="file" class="form-control" name="logo" accept="image/*">
                                    </div>
                                </div>
                            </div>
                            
                            <?php if($edit_partner && $edit_partner['logo_path']): ?>
                                <div class="mb-3">
                                    <small class="text-muted">Current Logo:</small><br>
                                    <img src="../<?= htmlspecialchars($edit_partner['logo_path']) ?>" class="logo-preview mt-1">
                                </div>
                            <?php endif; ?>
                            
                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-save me-2"></i>
                                    <?= $edit_partner ? 'نوێکردنەوە' : 'زیادکردن' ?>
                                </button>
                                
                                <?php if($edit_partner): ?>
                                    <a href="partners_crud.php" class="btn btn-secondary">
                                        <i class="bi bi-x-circle me-2"></i>
                                        هەڵوەشاندنەوە
                                    </a>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            
            <!-- Partners List -->
            <div class="col-lg-7">
                <div class="card">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0">
                            <i class="bi bi-list-ul me-2"></i>
                            لیستی ھاوکارەکان
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if(empty($partners_list)): ?>
                            <div class="text-center py-4">
                                <i class="bi bi-building" style="font-size: 3rem; color: #ccc;"></i>
                                <p class="text-muted mt-2">هیچ ھاوکارێک نەدۆزرایەوە</p>
                            </div>
                        <?php else: ?>
                            <div class="row">
                                <?php foreach($partners_list as $partner): ?>
                                    <div class="col-md-6 mb-3">
                                        <div class="card partner-item-card h-100">
                                            <div class="card-body">
                                                <div class="d-flex justify-content-between align-items-start mb-2">
                                                    <span class="status-badge badge bg-<?= $partner['status'] == 'active' ? 'success' : ($partner['status'] == 'inactive' ? 'warning' : 'info') ?>">
                                                        <?= ucfirst($partner['status']) ?>
                                                    </span>
                                                    <?php if($partner['featured']): ?>
                                                        <span class="featured-badge badge">⭐ Featured</span>
                                                    <?php endif; ?>
                                                </div>
                                                
                                                <div class="text-center mb-2">
                                                    <?php if($partner['logo_path'] && file_exists('../' . $partner['logo_path'])): ?>
                                                        <img src="../<?= htmlspecialchars($partner['logo_path']) ?>" 
                                                             alt="<?= htmlspecialchars($partner['name_ku']) ?>" 
                                                             class="partner-logo">
                                                    <?php else: ?>
                                                        <i class="bi bi-building" style="font-size: 2rem; color: var(--primary-color);"></i>
                                                    <?php endif; ?>
                                                </div>
                                                
                                                <h6 class="card-title"><?= htmlspecialchars($partner['name_ku']) ?></h6>
                                                
                                                <?php if($partner['description_ku']): ?>
                                                    <p class="card-text small text-muted">
                                                        <?= htmlspecialchars(substr($partner['description_ku'], 0, 80)) ?>...
                                                    </p>
                                                <?php endif; ?>
                                                
                                                <div class="mb-2">
                                                    <span class="partnership-type-badge badge bg-<?= 
                                                        $partner['partnership_type'] == 'strategic' ? 'danger' : 
                                                        ($partner['partnership_type'] == 'gold' ? 'warning' : 
                                                        ($partner['partnership_type'] == 'silver' ? 'secondary' : 
                                                        ($partner['partnership_type'] == 'bronze' ? 'dark' : 'info'))) ?>">
                                                        <?= ucfirst($partner['partnership_type']) ?>
                                                    </span>
                                                    <br>
                                                    <small class="text-muted">
                                                        <i class="bi bi-tag me-1"></i>
                                                        <?= htmlspecialchars($partner['category']) ?>
                                                    </small>
                                                    <br>
                                                    <?php if($partner['country']): ?>
                                                        <small class="text-muted">
                                                            <i class="bi bi-geo-alt me-1"></i>
                                                            <?= htmlspecialchars($partner['city']) ?>, <?= htmlspecialchars($partner['country']) ?>
                                                        </small>
                                                        <br>
                                                    <?php endif; ?>
                                                    <small class="text-muted">
                                                        <i class="bi bi-sort-numeric-up me-1"></i>
                                                        <?= $partner['sort_order'] ?>
                                                    </small>
                                                </div>
                                                
                                                <?php 
                                                $achievements = explode(',', $partner['achievements_ku']);
                                                if (!empty($achievements) && $achievements[0]): 
                                                ?>
                                                <div class="mb-2">
                                                    <small class="text-muted mb-1 d-block">دەستکەوتەکان:</small>
                                                    <ul class="achievements-list">
                                                        <?php foreach (array_slice($achievements, 0, 2) as $achievement): ?>
                                                            <li><?= htmlspecialchars(trim($achievement)) ?></li>
                                                        <?php endforeach; ?>
                                                    </ul>
                                                </div>
                                                <?php endif; ?>
                                                
                                                <div class="btn-group w-100" role="group">
                                                    <a href="?edit=<?= $partner['id'] ?>" class="btn btn-sm btn-outline-primary">
                                                        <i class="bi bi-pencil"></i>
                                                    </a>
                                                    <a href="?toggle_featured=<?= $partner['id'] ?>" class="btn btn-sm btn-outline-warning">
                                                        <i class="bi bi-star<?= $partner['featured'] ? '-fill' : '' ?>"></i>
                                                    </a>
                                                    <a href="?toggle_status=<?= $partner['id'] ?>" class="btn btn-sm btn-outline-info">
                                                        <i class="bi bi-toggle-<?= $partner['status'] == 'active' ? 'on' : 'off' ?>"></i>
                                                    </a>
                                                    <a href="?delete=<?= $partner['id'] ?>" class="btn btn-sm btn-outline-danger" 
                                                       onclick="return confirm('دڵنیای لە سڕینەوەی ئەم ھاوکارە؟')">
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

