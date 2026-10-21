<?php
session_start();
require_once '../includes/config.php';

// Check if admin is logged in
if(!isset($_SESSION['admin_logged_in'])) {
   header('Location: login.php');
   exit;
}

// Delete ticker item
if(isset($_GET['delete'])) {
   $stmt = $pdo->prepare("DELETE FROM ticker_items WHERE id = ?");
   $stmt->execute([$_GET['delete']]);
   header('Location: ticker_crud.php');
   exit;
}

// Toggle status
if(isset($_GET['toggle_status'])) {
   $stmt = $pdo->prepare("UPDATE ticker_items SET status = CASE WHEN status = 'active' THEN 'inactive' ELSE 'active' END WHERE id = ?");
   $stmt->execute([$_GET['toggle_status']]);
   header('Location: ticker_crud.php');
   exit;
}

// Handle form submission for adding/editing ticker items
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    if(isset($_POST['edit_id'])) {
        // Update existing ticker item
        $stmt = $pdo->prepare("UPDATE ticker_items SET 
            type = ?, title_ku = ?, title_ar = ?, title_en = ?, 
            icon = ?, color = ?, url = ?, sort_order = ?, status = ? 
            WHERE id = ?");
        
        $stmt->execute([
            $_POST['type'], $_POST['title_ku'], $_POST['title_ar'], $_POST['title_en'],
            $_POST['icon'], $_POST['color'], $_POST['url'], $_POST['sort_order'], $_POST['status'],
            $_POST['edit_id']
        ]);
    } else {
        // Insert new ticker item
        $stmt = $pdo->prepare("INSERT INTO ticker_items (
            type, title_ku, title_ar, title_en, icon, color, url, sort_order, status
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        
        $stmt->execute([
            $_POST['type'], $_POST['title_ku'], $_POST['title_ar'], $_POST['title_en'],
            $_POST['icon'], $_POST['color'], $_POST['url'], $_POST['sort_order'], $_POST['status']
        ]);
    }
    
    header('Location: ticker_crud.php');
    exit;
}

// Get ticker item for editing
$edit_item = null;
if(isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM ticker_items WHERE id = ?");
    $stmt->execute([$_GET['edit']]);
    $edit_item = $stmt->fetch();
}

// Get all ticker items
$ticker_list = $pdo->query("SELECT * FROM ticker_items ORDER BY sort_order ASC, created_at DESC")->fetchAll();
?>

<!DOCTYPE html>
<html dir="rtl" lang="ku">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>بەڕێوەبردنی پەیامەکانی سەرەوە - Admin Panel</title>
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
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark)) !important;
            padding: 1rem 0;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .navbar-brand {
            font-size: 1.5rem;
            font-weight: bold;
            color: white !important;
        }

        .nav-link {
            color: rgba(255,255,255,0.9) !important;
            transition: all 0.3s ease;
        }

        .nav-link:hover {
            color: white !important;
            transform: translateY(-2px);
        }

        .container {
            margin-top: 2rem;
        }

        .card {
            border: none;
            border-radius: 15px;
            box-shadow: var(--card-shadow);
            transition: all 0.3s ease;
            background: var(--card-bg);
        }

        .card:hover {
            box-shadow: var(--hover-shadow);
            transform: translateY(-2px);
        }

        .card-header {
            border-radius: 15px 15px 0 0 !important;
            border: none;
            padding: 1.5rem;
        }

        .form-control, .form-select {
            border-radius: 10px;
            border: 1px solid #ddd;
            padding: 0.75rem;
            transition: all 0.3s ease;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(8, 25, 77, 0.25);
        }

        .btn {
            border-radius: 10px;
            padding: 0.75rem 1.5rem;
            font-weight: 600;
            transition: all 0.3s ease;
            border: none;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color), #1a4b8c);
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, #1a4b8c, var(--primary-color));
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(8, 25, 77, 0.3);
        }

        .btn-success {
            background: linear-gradient(135deg, #28a745, #20c997);
        }

        .btn-danger {
            background: linear-gradient(135deg, #dc3545, #e83e8c);
        }

        .btn-warning {
            background: linear-gradient(135deg, #ffc107, #fd7e14);
        }

        .ticker-preview {
            background: rgba(8, 25, 77, 0.1);
            border: 1px solid rgba(8, 25, 77, 0.2);
            border-radius: 10px;
            padding: 10px;
            margin: 10px 0;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 50px;
            font-size: 0.875rem;
            font-weight: 600;
        }

        .status-active {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .status-inactive {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .type-badge {
            padding: 0.25rem 0.5rem;
            border-radius: 5px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .type-sponsor { background: #e3f2fd; color: #1565c0; }
        .type-contact { background: #f3e5f5; color: #7b1fa2; }
        .type-announcement { background: #fff3e0; color: #ef6c00; }
        .type-promotion { background: #e8f5e8; color: #2e7d32; }

        .icon-preview {
            width: 30px;
            height: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: rgba(255,255,255,0.1);
            border: 1px solid rgba(255,255,255,0.2);
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="bi bi-broadcast me-2"></i>
                بەڕێوەبردنی پەیامەکانی سەرەوە
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="index.php">
                    <i class="bi bi-arrow-left me-1"></i>
                    گەڕانەوە بۆ پانێڵی ئەدمین
                </a>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="row">
            <!-- Form Section -->
            <div class="col-lg-5">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">
                            <i class="bi bi-plus-circle me-2"></i>
                            <?= $edit_item ? 'دەستکاریکردنی پەیام' : 'زیادکردنی پەیامی نوێ' ?>
                        </h5>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <?php if($edit_item): ?>
                                <input type="hidden" name="edit_id" value="<?= $edit_item['id'] ?>">
                            <?php endif; ?>
                            
                            <div class="mb-3">
                                <label class="form-label">جۆری پەیام</label>
                                <select class="form-select" name="type" required>
                                    <option value="sponsor" <?= ($edit_item && $edit_item['type'] == 'sponsor') ? 'selected' : '' ?>>پاڵپشت / سپۆنسەر</option>
                                    <option value="contact" <?= ($edit_item && $edit_item['type'] == 'contact') ? 'selected' : '' ?>>زانیاری پەیوەندی</option>
                                    <option value="announcement" <?= ($edit_item && $edit_item['type'] == 'announcement') ? 'selected' : '' ?>>ڕاگەیاندن</option>
                                    <option value="promotion" <?= ($edit_item && $edit_item['type'] == 'promotion') ? 'selected' : '' ?>>پڕۆمۆشن</option>
                                </select>
                            </div>

                            <div class="row">
                                <div class="col-md-12">
                                    <div class="mb-3">
                                        <label class="form-label">ناونیشان (کوردی)</label>
                                        <input type="text" class="form-control" name="title_ku" 
                                               value="<?= $edit_item ? htmlspecialchars($edit_item['title_ku']) : '' ?>" required>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">ناونیشان (عەرەبی)</label>
                                        <input type="text" class="form-control" name="title_ar" 
                                               value="<?= $edit_item ? htmlspecialchars($edit_item['title_ar']) : '' ?>">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">ناونیشان (ئینگلیزی)</label>
                                        <input type="text" class="form-control" name="title_en" 
                                               value="<?= $edit_item ? htmlspecialchars($edit_item['title_en']) : '' ?>">
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">ئایکۆن</label>
                                        <select class="form-select" name="icon">
                                            <option value="bi-building" <?= ($edit_item && $edit_item['icon'] == 'bi-building') ? 'selected' : '' ?>>🏢 Building</option>
                                            <option value="bi-globe" <?= ($edit_item && $edit_item['icon'] == 'bi-globe') ? 'selected' : '' ?>>🌍 Globe</option>
                                            <option value="bi-lightning" <?= ($edit_item && $edit_item['icon'] == 'bi-lightning') ? 'selected' : '' ?>>⚡ Lightning</option>
                                            <option value="bi-shield-check" <?= ($edit_item && $edit_item['icon'] == 'bi-shield-check') ? 'selected' : '' ?>>🛡️ Shield</option>
                                            <option value="bi-telephone" <?= ($edit_item && $edit_item['icon'] == 'bi-telephone') ? 'selected' : '' ?>>📞 Phone</option>
                                            <option value="bi-envelope" <?= ($edit_item && $edit_item['icon'] == 'bi-envelope') ? 'selected' : '' ?>>✉️ Email</option>
                                            <option value="bi-megaphone" <?= ($edit_item && $edit_item['icon'] == 'bi-megaphone') ? 'selected' : '' ?>>📢 Announcement</option>
                                            <option value="bi-star" <?= ($edit_item && $edit_item['icon'] == 'bi-star') ? 'selected' : '' ?>>⭐ Star</option>
                                            <option value="bi-heart" <?= ($edit_item && $edit_item['icon'] == 'bi-heart') ? 'selected' : '' ?>>❤️ Heart</option>
                                            <option value="bi-fire" <?= ($edit_item && $edit_item['icon'] == 'bi-fire') ? 'selected' : '' ?>>🔥 Fire</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">ڕەنگ</label>
                                        <select class="form-select" name="color">
                                            <option value="text-primary" <?= ($edit_item && $edit_item['color'] == 'text-primary') ? 'selected' : '' ?>>🔵 Primary (Blue)</option>
                                            <option value="text-success" <?= ($edit_item && $edit_item['color'] == 'text-success') ? 'selected' : '' ?>>🟢 Success (Green)</option>
                                            <option value="text-warning" <?= ($edit_item && $edit_item['color'] == 'text-warning') ? 'selected' : '' ?>>🟡 Warning (Yellow)</option>
                                            <option value="text-danger" <?= ($edit_item && $edit_item['color'] == 'text-danger') ? 'selected' : '' ?>>🔴 Danger (Red)</option>
                                            <option value="text-info" <?= ($edit_item && $edit_item['color'] == 'text-info') ? 'selected' : '' ?>>🔷 Info (Cyan)</option>
                                            <option value="text-secondary" <?= ($edit_item && $edit_item['color'] == 'text-secondary') ? 'selected' : '' ?>>⚫ Secondary (Gray)</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">بەستەر (ئیختیاری)</label>
                                <input type="url" class="form-control" name="url" 
                                       value="<?= $edit_item ? htmlspecialchars($edit_item['url']) : '' ?>" 
                                       placeholder="https://example.com">
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">ڕیزبەندی</label>
                                        <input type="number" class="form-control" name="sort_order" 
                                               value="<?= $edit_item ? $edit_item['sort_order'] : '0' ?>" min="0">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">دۆخ</label>
                                        <select class="form-select" name="status">
                                            <option value="active" <?= ($edit_item && $edit_item['status'] == 'active') ? 'selected' : '' ?>>چالاک</option>
                                            <option value="inactive" <?= ($edit_item && $edit_item['status'] == 'inactive') ? 'selected' : '' ?>>ناچالاک</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-check-lg me-2"></i>
                                    <?= $edit_item ? 'نوێکردنەوە' : 'زیادکردن' ?>
                                </button>
                            </div>
                            
                            <?php if($edit_item): ?>
                                <div class="d-grid mt-2">
                                    <a href="ticker_crud.php" class="btn btn-secondary">
                                        <i class="bi bi-x-lg me-2"></i>
                                        هەڵوەشاندنەوە
                                    </a>
                                </div>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>
            </div>

            <!-- List Section -->
            <div class="col-lg-7">
                <div class="card">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0">
                            <i class="bi bi-list-ul me-2"></i>
                            لیستی پەیامەکان
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if(empty($ticker_list)): ?>
                            <div class="text-center py-4">
                                <i class="bi bi-broadcast" style="font-size: 3rem; color: #ccc;"></i>
                                <p class="text-muted mt-2">هیچ پەیامێک نەدۆزرایەوە</p>
                            </div>
                        <?php else: ?>
                            <div class="row">
                                <?php foreach($ticker_list as $item): ?>
                                    <div class="col-md-12 mb-3">
                                        <div class="card h-100">
                                            <div class="card-body">
                                                <div class="d-flex justify-content-between align-items-start mb-2">
                                                    <div class="d-flex align-items-center gap-2">
                                                        <span class="type-badge type-<?= $item['type'] ?>">
                                                            <?php 
                                                            $types = ['sponsor' => 'پاڵپشت', 'contact' => 'پەیوەندی', 'announcement' => 'ڕاگەیاندن', 'promotion' => 'پڕۆمۆشن'];
                                                            echo $types[$item['type']] ?? $item['type']; 
                                                            ?>
                                                        </span>
                                                        <span class="status-badge <?= $item['status'] == 'active' ? 'status-active' : 'status-inactive' ?>">
                                                            <?= $item['status'] == 'active' ? 'چالاک' : 'ناچالاک' ?>
                                                        </span>
                                                    </div>
                                                    <small class="text-muted">Order: <?= $item['sort_order'] ?></small>
                                                </div>
                                                
                                                <div class="ticker-preview">
                                                    <div class="icon-preview">
                                                        <i class="bi <?= $item['icon'] ?> <?= $item['color'] ?>"></i>
                                                    </div>
                                                    <div>
                                                        <small><strong><?= htmlspecialchars($item['title_ku']) ?></strong></small>
                                                        <?php if($item['title_en']): ?>
                                                            <br><small class="text-muted"><?= htmlspecialchars($item['title_en']) ?></small>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>

                                                <div class="d-flex gap-2 mt-3">
                                                    <a href="?edit=<?= $item['id'] ?>" class="btn btn-sm btn-warning">
                                                        <i class="bi bi-pencil"></i>
                                                    </a>
                                                    <a href="?toggle_status=<?= $item['id'] ?>" class="btn btn-sm btn-info">
                                                        <i class="bi bi-toggle-<?= $item['status'] == 'active' ? 'on' : 'off' ?>"></i>
                                                    </a>
                                                    <a href="?delete=<?= $item['id'] ?>" class="btn btn-sm btn-danger" 
                                                       onclick="return confirm('دڵنیایت لە سڕینەوەی ئەم پەیامە؟')">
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

