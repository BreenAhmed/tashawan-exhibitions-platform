<?php
session_start();
require_once '../includes/config.php';

// Check if admin is logged in
if(!isset($_SESSION['admin_logged_in'])) {
   header('Location: login.php');
   exit;
}

// Handle form submission for adding/editing blog
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $image_path = '';
    if(isset($_FILES['main_image']) && $_FILES['main_image']['error'] == 0) {
        $target_dir = "../uploads/";
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        $image_path = $target_dir . time() . '_' . basename($_FILES['main_image']['name']);
        move_uploaded_file($_FILES['main_image']['tmp_name'], $image_path);
        // Store relative path without ../ for frontend display
        $image_path = str_replace('../uploads/', 'uploads/', $image_path);
    }
    
    if(isset($_POST['edit_id'])) {
        // Update existing blog
        $sql = "UPDATE blog SET 
            title_ku = ?, title_ar = ?, title_en = ?,
            subtitle_ku = ?, subtitle_ar = ?, subtitle_en = ?,
            description_ku = ?, description_ar = ?, description_en = ?,
            status = ?";
        
        $params = [
            $_POST['title_ku'], $_POST['title_ar'], $_POST['title_en'],
            $_POST['subtitle_ku'], $_POST['subtitle_ar'], $_POST['subtitle_en'],
            $_POST['description_ku'], $_POST['description_ar'], $_POST['description_en'],
            $_POST['status']
        ];
        
        if($image_path) {
            $sql .= ", main_image = ?";
            $params[] = $image_path;
        }
        
        $sql .= " WHERE id = ?";
        $params[] = $_POST['edit_id'];
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
    } else {
        // Insert new blog
        $stmt = $pdo->prepare("INSERT INTO blog (
            title_ku, title_ar, title_en,
            subtitle_ku, subtitle_ar, subtitle_en,
            description_ku, description_ar, description_en,
            main_image, status
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        
        $stmt->execute([
            $_POST['title_ku'], $_POST['title_ar'], $_POST['title_en'],
            $_POST['subtitle_ku'], $_POST['subtitle_ar'], $_POST['subtitle_en'],
            $_POST['description_ku'], $_POST['description_ar'], $_POST['description_en'],
            $image_path, $_POST['status']
        ]);
    }
    
    header('Location: blog_crud.php');
    exit;
}

// Get blog for editing
$edit_blog = null;
if(isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM blog WHERE id = ?");
    $stmt->execute([$_GET['edit']]);
    $edit_blog = $stmt->fetch();
}

// Get all blog entries
$sql = "SELECT * FROM blog ORDER BY created_at DESC";
$blog_list = $pdo->query($sql)->fetchAll();
?>

<!DOCTYPE html>
<html dir="rtl" lang="ku">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blog Management - Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #1a4b8c 0%, #0f3460 100%);
            min-height: 100vh;
            color: white;
        }
        .admin-card {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(20px);
            border-radius: 15px;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        .form-control, .form-select {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.3);
            color: white;
        }
        .form-control:focus, .form-select:focus {
            background: rgba(255, 255, 255, 0.15);
            border-color: #00d4ff;
            color: white;
            box-shadow: 0 0 0 0.2rem rgba(0, 212, 255, 0.25);
        }
        .form-control::placeholder {
            color: rgba(255, 255, 255, 0.7);
        }
        .btn-primary {
            background: linear-gradient(135deg, #00d4ff 0%, #1a4b8c 100%);
            border: none;
        }
        .btn-primary:hover {
            background: linear-gradient(135deg, #1a4b8c 0%, #00d4ff 100%);
        }
        .table {
            color: white;
        }
        .table th {
            border-color: rgba(255, 255, 255, 0.2);
        }
        .table td {
            border-color: rgba(255, 255, 255, 0.1);
        }
    </style>
</head>
<body>
    <div class="container-fluid py-4">
        <div class="row">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2><i class="bi bi-journal-text me-2"></i>Blog Management</h2>
                    <a href="index.php" class="btn btn-outline-light">
                        <i class="bi bi-arrow-left me-1"></i>Back to Admin
                    </a>
                </div>

                <!-- Add/Edit Form -->
                <div class="admin-card p-4 mb-4">
                    <h4 class="mb-4">
                        <i class="bi bi-<?= $edit_blog ? 'pencil' : 'plus-circle' ?> me-2"></i>
                        <?= $edit_blog ? 'Edit Blog Entry' : 'Add New Blog Entry' ?>
                    </h4>
                    
                    <form method="POST" enctype="multipart/form-data">
                        <?php if($edit_blog): ?>
                            <input type="hidden" name="edit_id" value="<?= $edit_blog['id'] ?>">
                        <?php endif; ?>
                        
                        <div class="row">
                            <!-- Kurdish -->
                            <div class="col-md-4 mb-3">
                                <h6 class="text-info">Kurdish (كوردی)</h6>
                                <div class="mb-3">
                                    <label class="form-label">Title (ناونیشان)</label>
                                    <input type="text" class="form-control" name="title_ku" 
                                           value="<?= htmlspecialchars($edit_blog['title_ku'] ?? '') ?>" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Subtitle (ناونیشانی فرعی)</label>
                                    <input type="text" class="form-control" name="subtitle_ku" 
                                           value="<?= htmlspecialchars($edit_blog['subtitle_ku'] ?? '') ?>">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Description (ناوەڕۆک)</label>
                                    <textarea class="form-control" name="description_ku" rows="4" 
                                              placeholder="Enter description in Kurdish"><?= htmlspecialchars($edit_blog['description_ku'] ?? '') ?></textarea>
                                </div>
                            </div>
                            
                            <!-- Arabic -->
                            <div class="col-md-4 mb-3">
                                <h6 class="text-warning">Arabic (العربية)</h6>
                                <div class="mb-3">
                                    <label class="form-label">Title (العنوان)</label>
                                    <input type="text" class="form-control" name="title_ar" 
                                           value="<?= htmlspecialchars($edit_blog['title_ar'] ?? '') ?>" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Subtitle (العنوان الفرعي)</label>
                                    <input type="text" class="form-control" name="subtitle_ar" 
                                           value="<?= htmlspecialchars($edit_blog['subtitle_ar'] ?? '') ?>">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Description (الوصف)</label>
                                    <textarea class="form-control" name="description_ar" rows="4" 
                                              placeholder="Enter description in Arabic"><?= htmlspecialchars($edit_blog['description_ar'] ?? '') ?></textarea>
                                </div>
                            </div>
                            
                            <!-- English -->
                            <div class="col-md-4 mb-3">
                                <h6 class="text-success">English</h6>
                                <div class="mb-3">
                                    <label class="form-label">Title</label>
                                    <input type="text" class="form-control" name="title_en" 
                                           value="<?= htmlspecialchars($edit_blog['title_en'] ?? '') ?>" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Subtitle</label>
                                    <input type="text" class="form-control" name="subtitle_en" 
                                           value="<?= htmlspecialchars($edit_blog['subtitle_en'] ?? '') ?>">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Description</label>
                                    <textarea class="form-control" name="description_en" rows="4" 
                                              placeholder="Enter description in English"><?= htmlspecialchars($edit_blog['description_en'] ?? '') ?></textarea>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Image Upload -->
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Main Image</label>
                                <input type="file" class="form-control" name="main_image" accept="image/*">
                                <?php if($edit_blog && $edit_blog['main_image']): ?>
                                    <small class="text-muted">Current: <?= basename($edit_blog['main_image']) ?></small>
                                <?php endif; ?>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Status</label>
                                <select class="form-select" name="status">
                                    <option value="active" <?= ($edit_blog['status'] ?? '') == 'active' ? 'selected' : '' ?>>Active</option>
                                    <option value="inactive" <?= ($edit_blog['status'] ?? '') == 'inactive' ? 'selected' : '' ?>>Inactive</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-<?= $edit_blog ? 'check' : 'plus' ?> me-1"></i>
                                <?= $edit_blog ? 'Update' : 'Add' ?> Blog Entry
                            </button>
                            <?php if($edit_blog): ?>
                                <a href="blog_crud.php" class="btn btn-secondary">
                                    <i class="bi bi-x me-1"></i>Cancel
                                </a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>

                <!-- Blog List -->
                <div class="admin-card p-4">
                    <h4 class="mb-4"><i class="bi bi-list me-2"></i>Blog Entries</h4>
                    
                    <?php if(empty($blog_list)): ?>
                        <div class="text-center py-4">
                            <i class="bi bi-journal-x display-1 text-muted"></i>
                            <p class="text-muted mt-3">No blog entries found.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Title (Kurdish)</th>
                                        <th>Title (Arabic)</th>
                                        <th>Title (English)</th>
                                        <th>Status</th>
                                        <th>Created</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($blog_list as $blog): ?>
                                        <tr>
                                            <td><?= $blog['id'] ?></td>
                                            <td><?= htmlspecialchars($blog['title_ku']) ?></td>
                                            <td><?= htmlspecialchars($blog['title_ar']) ?></td>
                                            <td><?= htmlspecialchars($blog['title_en']) ?></td>
                                            <td>
                                                <span class="badge bg-<?= $blog['status'] == 'active' ? 'success' : 'secondary' ?>">
                                                    <?= ucfirst($blog['status']) ?>
                                                </span>
                                            </td>
                                            <td><?= date('Y-m-d H:i', strtotime($blog['created_at'])) ?></td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <a href="?edit=<?= $blog['id'] ?>" class="btn btn-outline-primary">
                                                        <i class="bi bi-pencil"></i>
                                                    </a>
                                                    <a href="?delete=<?= $blog['id'] ?>" class="btn btn-outline-danger" 
                                                       onclick="return confirm('Are you sure you want to delete this blog entry?')">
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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php
// Handle delete
if(isset($_GET['delete'])) {
    $stmt = $pdo->prepare("DELETE FROM blog WHERE id = ?");
    $stmt->execute([$_GET['delete']]);
    header('Location: blog_crud.php');
    exit;
}
?>
