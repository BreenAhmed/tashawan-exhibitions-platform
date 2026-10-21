<?php
session_start();
require_once '../includes/config.php';

// دڵنیابوون لە لۆگین
if(!isset($_SESSION['admin_logged_in'])) {
    header('Location: login.php');
    exit;
}

// وەرگرتنی زانیاری پێشانگا
if(isset($_GET['id'])) {
    $stmt = $pdo->prepare("SELECT * FROM exhibitions WHERE id = ?");
    $stmt->execute([$_GET['id']]);
    $exhibition = $stmt->fetch();
    
    if(!$exhibition) {
        header('Location: index.php');
        exit;
    }
} else {
    header('Location: index.php');
    exit;
}

// نوێکردنەوەی زانیاریەکان
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $image_path = $exhibition['image'];

    if(isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $target_dir = "../uploads/";
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        $image_path = $target_dir . time() . '_' . basename($_FILES['image']['name']);
        move_uploaded_file($_FILES['image']['tmp_name'], $image_path);

        if($exhibition['image'] && file_exists($exhibition['image'])) {
            unlink($exhibition['image']);
        }
    }

    $stmt = $pdo->prepare("UPDATE exhibitions SET 
                          title_ku = ?, 
                          title_ar = ?,
                          title_en = ?,
                          description_ku = ?, 
                          description_ar = ?,
                          description_en = ?,
                          country_id = ?, 
                          category_id = ?, 
                          start_date = ?, 
                          end_date = ?, 
                          venue = ?, 
                          image = ?, 
                          website = ? 
                          WHERE id = ?");
    
    $stmt->execute([
        $_POST['title_ku'],
        $_POST['title_ar'],
        $_POST['title_en'],
        $_POST['description_ku'],
        $_POST['description_ar'],
        $_POST['description_en'],
        $_POST['country_id'],
        $_POST['category_id'],
        $_POST['start_date'],
        $_POST['end_date'],
        $_POST['venue'],
        $image_path,
        $_POST['website'],
        $_GET['id']
    ]);

    header('Location: index.php');
    exit;
}

$countries = $pdo->query("SELECT * FROM countries ORDER BY sort_order ASC")->fetchAll();
$categories = $pdo->query("SELECT * FROM categories ORDER BY sort_order ASC")->fetchAll();
?>

<!DOCTYPE html>
<html dir="rtl" lang="ku">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>دەستکاریکردنی پێشانگا</title>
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
            --font-primary: 'Rabar_021', 'Rabar_022', 'Rabar_023', sans-serif;
        }

        body {
            background-color: var(--primary-color);
            font-family: var(--font-primary) !important;
            color: var(--text-primary);
        }

        .navbar {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark)) !important;
            box-shadow: var(--card-shadow);
        }

        .card {
            border: none;
            border-radius: 15px;
            box-shadow: var(--card-shadow);
            transition: all 0.3s ease;
        }

        .card:hover {
            box-shadow: var(--hover-shadow);
        }

        .form-control, .form-select {
            border-radius: 8px;
            padding: 0.8rem;
            border: 1px solid #ddd;
            transition: all 0.3s ease;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(33, 150, 243, 0.25);
        }

        .btn {
            border-radius: 8px;
            padding: 0.8rem 1.5rem;
            transition: all 0.3s ease;
            font-weight: 500;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            border: none;
            box-shadow: var(--card-shadow);
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, var(--primary-dark), var(--primary-color));
            transform: translateY(-2px);
            box-shadow: var(--hover-shadow);
        }

        .loading {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 3px;
            background: linear-gradient(90deg, transparent, var(--primary-color), transparent);
            animation: loading 1.5s infinite;
            z-index: 9999;
        }

        @keyframes loading {
            0% { transform: translateX(-100%); }
            100% { transform: translateX(100%); }
        }

        .preview-image {
            max-width: 200px;
            border-radius: 8px;
            box-shadow: var(--card-shadow);
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .card {
            animation: fadeIn 0.6s ease-out;
        }
        
        .language-section {
    border: 1px solid #eee;
    padding: 20px;
    border-radius: 10px;
    margin-bottom: 20px;
    background: #f8f9fa;
}

.language-title {
    font-size: 1.2rem;
    color: #666;
    margin-bottom: 15px;
    padding-bottom: 10px;
    border-bottom: 2px solid #e9ecef;
}
    </style>
</head>
<body>
    <div class="loading"></div>

    <nav class="navbar navbar-expand-lg navbar-dark mb-4">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="bi bi-arrow-left me-2"></i>
                گەڕانەوە
            </a>
        </div>
    </nav>

    <div class="container">
        <div class="card">
            <div class="card-body p-4">
                <h2 class="mb-4">
                    <i class="bi bi-pencil-square me-2"></i>
                    دەستکاریکردنی پێشانگا
                </h2>
                <form method="post" enctype="multipart/form-data">
                    <!-- ناونیشان بە کوردی -->
                    <div class="col-md-12 mb-3">
                        <label class="form-label">
                            <i class="bi bi-type-h1 me-1"></i>
                            ناونیشان (کوردی)
                            </label>
                            <input type="text" name="title_ku" class="form-control" 
                            value="<?= htmlspecialchars($exhibition['title_ku']) ?>" required>
                            </div>
                            <!-- ناونیشان بە عەرەبی -->
                            <div class="col-md-12 mb-3">
                                <label class="form-label">
                                    <i class="bi bi-type-h1 me-1"></i>
                                    العنوان (عربي)
                                    </label>
                                    <input type="text" name="title_ar" class="form-control" 
                                    value="<?= htmlspecialchars($exhibition['title_ar']) ?>" required>
                                    </div>
                                    <!-- ناونیشان بە ئینگلیزی -->
                                    <div class="col-md-12 mb-3">
                                        <label class="form-label">
                                            <i class="bi bi-type-h1 me-1"></i>
                                            Title (English)
                                            </label>
                                            <input type="text" name="title_en" class="form-control" 
                                            value="<?= htmlspecialchars($exhibition['title_en']) ?>" required>
                                            </div>
                                            <!-- وەسف بە کوردی -->
                                            <div class="mb-3">
                                                <label class="form-label">
                                                    <i class="bi bi-text-paragraph me-1"></i>
                                                    وەسف (کوردی)
                                                    </label>
                                                    <textarea name="description_ku" class="form-control" 
                                                    rows="3"><?= htmlspecialchars($exhibition['description_ku']) ?></textarea>
                                                    </div>
                                                    <!-- وەسف بە عەرەبی -->
                                                    <div class="mb-3">
                                                        <label class="form-label">
                                                            <i class="bi bi-text-paragraph me-1"></i>
                                                            الوصف (عربي)
                                                            </label>
                                                            <textarea name="description_ar" class="form-control" 
                                                            rows="3"><?= htmlspecialchars($exhibition['description_ar']) ?></textarea>
                                                            </div>
                                                            <!-- وەسف بە ئینگلیزی -->
                                                            <div class="mb-3">
                                                                <label class="form-label">
                                                                    <i class="bi bi-text-paragraph me-1"></i>
                                                                    Description (English)
                                                                    </label>
                                                                    <textarea name="description_en" class="form-control" 
                                                                    rows="3"><?= htmlspecialchars($exhibition['description_en']) ?></textarea>
                                                                    </div>
                                                                    <div class="col-md-6 mb-3">
                                                                        <label class="form-label">
                                                                            <i class="bi bi-geo-alt me-1"></i>
                                                                            شوێن
                                                                            </label>
                                                                            <input type="text" name="venue" class="form-control" 
                                                                            value="<?= htmlspecialchars($exhibition['venue']) ?>" required>
                                                                            </div>
                                                                            </div>
                                                                            <div class="row">
                                                                                <div class="col-md-6 mb-3">
                                                                                    <label class="form-label">
                                                                                        <i class="bi bi-globe me-1"></i>
                                                                                        وڵات
                                                                                        </label>
                                                                                        <select name="country_id" class="form-select" required>
                                                                                            <?php foreach($countries as $country): ?>
                                                                                            <option value="<?= $country['id'] ?>" 
                                                                                            <?= ($country['id'] == $exhibition['country_id']) ? 'selected' : '' ?>>
                                                                                                <?= htmlspecialchars($country['name']) ?>
                                                                                                </option>
                                                                                                <?php endforeach; ?>
                                                                                                </select>
                                                                                                </div>
                                                                                                <div class="col-md-6 mb-3">
                                                                                                    <label class="form-label">
                                                                                                        <i class="bi bi-tag me-1"></i>
                                                                                                        کاتیگۆری
                                                                                                        </label>
                                                                                                        <select name="category_id" class="form-select" required>
                                                                                                            <?php foreach($categories as $category): ?>
                                                                                                            <option value="<?= $category['id'] ?>"
                                                                                                            <?= ($category['id'] == $exhibition['category_id']) ? 'selected' : '' ?>>
                                                                                                                <?= htmlspecialchars($category['name']) ?>
                                                                                                                </option>
                                                                                                                <?php endforeach; ?>
                                                                                                                </select>
                                                                                                                </div>
                                                                                                                <div class="row">
                                                                                                                    <div class="col-md-6 mb-3">
                                                                                                                        <label class="form-label">
                                                                                                                            <i class="bi bi-calendar-plus me-1"></i>
                                                                                                                            بەرواری دەستپێکردن
                                                                                                                            </label>
                                                                                                                            <input type="date" name="start_date" class="form-control" 
                                                                                                                            value="<?= $exhibition['start_date'] ?>" required>
                                                                                                                            </div>
                                                                                                                            <div class="col-md-6 mb-3">
                                                                                                                                <label class="form-label">
                                                                                                                                    <i class="bi bi-calendar-check me-1"></i>
                                                                                                                                    بەرواری کۆتایی
                                                                                                                                    </label>
                                                                                                                                    <input type="date" name="end_date" class="form-control" 
                                                                                                                                    value="<?= $exhibition['end_date'] ?>" required>
                                                                                                                                    </div>
                                                                                                                                    <div class="mb-3">
                                                                                                                                        <label class="form-label">
                                                                                                                                            <i class="bi bi-image me-1"></i>
                                                                                                                                            وێنە
                                                                                                                                            </label>
                                                                                                                                            <?php if($exhibition['image']): ?>
                                                                                                                                            <div class="mb-2">
                                                                                                                                                <img src="<?= htmlspecialchars($exhibition['image']) ?>" 
                                                                                                                                                class="preview-image mb-2" alt="وێنەی پێشانگا">
                                                                                                                                                </div>
                                                                                                                                                <?php endif; ?>
                                                                                                                                                <input type="file" name="image" class="form-control" accept="image/*">
                                                                                                                                                <small class="text-muted">تەنها کاتێک وێنە هەڵبژێرە ئەگەر دەتەوێت وێنەی پێشوو بگۆڕیت</small>
                                                                                                                                                </div>
                                                                                                                                                <div class="mb-4">
                                                                                                                                                    <label class="form-label">
                                                                                                                                                        <i class="bi bi-link-45deg me-1"></i>
                                                                                                                                                        ماڵپەڕ
                                                                                                                                                        </label>
                                                                                                                                                        <input type="url" name="website" class="form-control" 
                                                                                                                                                        value="<?= htmlspecialchars($exhibition['website']) ?>">
                                                                                                                                                        </div>
                                                                                                                                                        <div class="text-end">
                                                                                                                                                            <a href="index.php" class="btn btn-secondary me-2">
                                                                                                                                                                <i class="bi bi-x-circle me-1"></i>
                                                                                                                                                                پەشیمانبوونەوە
                                                                                                                                                                </a>
                                                                                                                                                                <button type="submit" class="btn btn-primary">
                                                                                                                                                                    <i class="bi bi-check-circle me-1"></i>
                                                                                                                                                                    نوێکردنەوە
                                                                                                                                                                    </button>
                                                                                                                                                                </div>
                                                                                                                                                            </form>
                                                                                                                                                        </div>
                                                                                                                                                    </div>
                                                                                                                                                </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // شاردنەوەی لۆدینگ
        setTimeout(() => {
            document.querySelector('.loading').style.display = 'none';
        }, 1000);
        
        // چێککردنی بەروارەکان
        document.querySelector('form').addEventListener('submit', function(e) {
            var startDate = new Date(this.querySelector('[name="start_date"]').value);
            var endDate = new Date(this.querySelector('[name="end_date"]').value);
            
            if(endDate < startDate) {
                e.preventDefault();
                alert('بەرواری کۆتایی نابێت پێش بەرواری دەستپێک بێت');
            }
        });
    });
    </script>
</body>
</html>