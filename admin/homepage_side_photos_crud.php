<?php
session_start();
require_once '../includes/config.php';

if(!isset($_SESSION['admin_logged_in'])) {
    header('Location: login.php');
    exit;
}

$errors = [];
$success = null;

// Handle add/update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    $link_url = trim($_POST['link_url'] ?? '');
    $position = (int)($_POST['position'] ?? 1);
    $active = isset($_POST['active']) ? 1 : 0;

    // Validate
    if ($position < 1) { $position = 1; }
    if ($position > 99) { $position = 99; }

    // File upload handling
    $image_path = null;
    if (!empty($_FILES['image']['name'])) {
        $allowed = ['image/jpeg','image/png','image/webp','image/gif'];
        if (!in_array($_FILES['image']['type'], $allowed)) {
            $errors[] = 'Unsupported image type.';
        } else if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'Upload failed.';
        } else {
            $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            $filename = 'sidephoto_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            $dest = '../uploads/' . $filename;
            if (move_uploaded_file($_FILES['image']['tmp_name'], $dest)) {
                $image_path = 'uploads/' . $filename; // store relative path for frontend
            } else {
                $errors[] = 'Failed to save uploaded file.';
            }
        }
    }

    if (empty($errors)) {
        try {
            if ($id > 0) {
                if ($image_path) {
                    $stmt = $pdo->prepare("UPDATE homepage_side_photos SET image_path = ?, link_url = ?, position = ?, active = ? WHERE id = ?");
                    $stmt->execute([$image_path, $link_url, $position, $active, $id]);
                } else {
                    $stmt = $pdo->prepare("UPDATE homepage_side_photos SET link_url = ?, position = ?, active = ? WHERE id = ?");
                    $stmt->execute([$link_url, $position, $active, $id]);
                }
                $success = 'Updated successfully.';
            } else {
                $stmt = $pdo->prepare("INSERT INTO homepage_side_photos (image_path, link_url, position, active) VALUES (?, ?, ?, ?)");
                $stmt->execute([$image_path ?? 'image/placeholder.jpg', $link_url, $position, $active]);
                $success = 'Added successfully.';
            }
        } catch (PDOException $e) {
            $errors[] = 'Database error: ' . $e->getMessage();
        }
    }
}

// Handle delete
if (isset($_GET['delete'])) {
    $delId = (int)$_GET['delete'];
    try {
        $stmt = $pdo->prepare("DELETE FROM homepage_side_photos WHERE id = ?");
        $stmt->execute([$delId]);
        $success = 'Deleted successfully.';
    } catch (PDOException $e) {
        $errors[] = 'Delete failed: ' . $e->getMessage();
    }
}

// Fetch items
try {
    $items = $pdo->query("SELECT * FROM homepage_side_photos ORDER BY position ASC, id ASC")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $items = [];
    $errors[] = 'Load failed: ' . $e->getMessage();
}
?>
<!DOCTYPE html>
<html dir="rtl" lang="ku">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>بەڕێوەبردنی وێنەکانی لاوەکی ڤیدیۆ</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container py-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h3 class="m-0">بەڕێوەبردنی وێنەکانی لاوەکی ڤیدیۆ</h3>
            <a href="index.php" class="btn btn-secondary"><i class="bi bi-arrow-right"></i> گەڕانەوە بۆ داشبۆرد</a>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger"><?= implode('<br>', array_map('htmlspecialchars', $errors)) ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <div class="card mb-4">
            <div class="card-header">زیادکردن/دەستکاریکردن</div>
            <div class="card-body">
                <form method="post" enctype="multipart/form-data" class="row g-3">
                    <input type="hidden" name="id" id="form-id" value="0">
                    <div class="col-md-4">
                        <label class="form-label">وێنە (jpg/png/webp)</label>
                        <input type="file" name="image" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">بەستەر (URL)</label>
                        <input type="url" name="link_url" id="form-link" class="form-control" placeholder="https://...">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">شوێن (position)</label>
                        <input type="number" name="position" id="form-position" class="form-control" value="1" min="1" max="99">
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="active" id="form-active" checked>
                            <label class="form-check-label" for="form-active">چالاک</label>
                        </div>
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> پاشەکەوت</button>
                        <button type="button" id="btn-reset" class="btn btn-outline-secondary"><i class="bi bi-x-circle me-1"></i> سڕینەوەی فۆرم</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-header">لیست</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-striped table-hover m-0 align-middle">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>پیشاندان</th>
                                <th>بەستەر</th>
                                <th>شوێن</th>
                                <th>چالاک</th>
                                <th>کردار</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($items)): ?>
                                <tr><td colspan="6" class="text-center py-4">هیچ داتایەک نییە</td></tr>
                            <?php else: foreach ($items as $it): ?>
                                <tr>
                                    <td><?= (int)$it['id'] ?></td>
                                    <td>
                                        <img src="../<?= htmlspecialchars($it['image_path']) ?>" alt="" style="height:60px; width:auto; border-radius:8px; object-fit:cover;">
                                    </td>
                                    <td style="max-width:280px;">
                                        <a href="<?= htmlspecialchars($it['link_url']) ?>" target="_blank" rel="noopener"><?= htmlspecialchars($it['link_url']) ?></a>
                                    </td>
                                    <td><?= (int)$it['position'] ?></td>
                                    <td>
                                        <?php if ($it['active']): ?>
                                            <span class="badge bg-success">چالاک</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">ناچالاک</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-outline-primary me-1" onclick='fillForm(<?= json_encode([
                                            'id' => (int)$it['id'],
                                            'link_url' => $it['link_url'],
                                            'position' => (int)$it['position'],
                                            'active' => (int)$it['active'],
                                        ], JSON_UNESCAPED_SLASHES) ?>)'><i class="bi bi-pencil"></i></button>
                                        <a class="btn btn-sm btn-outline-danger" href="?delete=<?= (int)$it['id'] ?>" onclick="return confirm('دڵنیایت لە سڕینەوە؟');"><i class="bi bi-trash"></i></a>
                                    </td>
                                </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>
    <script>
        function fillForm(data) {
            document.getElementById('form-id').value = data.id;
            document.getElementById('form-link').value = data.link_url || '';
            document.getElementById('form-position').value = data.position || 1;
            document.getElementById('form-active').checked = !!Number(data.active);
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }
        document.getElementById('btn-reset').addEventListener('click', function(){
            document.getElementById('form-id').value = 0;
            document.getElementById('form-link').value = '';
            document.getElementById('form-position').value = 1;
            document.getElementById('form-active').checked = true;
        });
    </script>
</body>
</html>


