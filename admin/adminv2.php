<?php
session_start();
require_once '../includes/config.php';

// Check if admin is logged in
if(!isset($_SESSION['admin_logged_in'])) {
   header('Location: login.php');
   exit;
}

if($_SERVER['REQUEST_METHOD'] == 'POST') {
   $type = $_POST['type'] ?? '';
   $id = $_POST['id'] ?? '';
   $name = $_POST['name'] ?? '';
   $name_ar = $_POST['name_ar'] ?? '';
   $name_en = $_POST['name_en'] ?? '';
   $sort_order = $_POST['sort_order'] ?? '';

   $table = $type == 'country' ? 'countries' : 'categories';

   if($id) { // Update
       try {
           $stmt = $pdo->prepare("UPDATE $table SET name = ?, name_ar = ?, name_en = ?, sort_order = ? WHERE id = ?");
           $stmt->execute([$name, $name_ar, $name_en, $sort_order, $id]);
           $_SESSION['success'] = "$type updated successfully";
       } catch(PDOException $e) {
           $_SESSION['error'] = "An error occurred: " . $e->getMessage();
       }
   } else { // Insert
       try {
           $maxOrder = $pdo->query("SELECT MAX(sort_order) FROM $table")->fetchColumn();
           $newOrder = $maxOrder ? $maxOrder + 1 : 1;

           $stmt = $pdo->prepare("INSERT INTO $table (name, name_ar, name_en, sort_order) VALUES (?, ?, ?, ?)");
           $stmt->execute([$name, $name_ar, $name_en, $newOrder]);
           $_SESSION['success'] = "$type added successfully";
       } catch(PDOException $e) {
           $_SESSION['error'] = "An error occurred: " . $e->getMessage();
       }
   }

   header("Location: " . $_SERVER['PHP_SELF']);
   exit;
}

if(isset($_GET['delete'])) {
   $id = $_GET['delete'];
   $type = $_GET['type'];

   $table = $type == 'country' ? 'countries' : 'categories';

   try {
       $stmt = $pdo->prepare("DELETE FROM $table WHERE id = ?");
       $stmt->execute([$id]);
       $_SESSION['success'] = "$type deleted successfully";
   } catch(PDOException $e) {
       $_SESSION['error'] = "An error occurred: " . $e->getMessage();
   }

   header("Location: " . $_SERVER['PHP_SELF']);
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
   <title>Add, Edit, and Delete Countries and Categories</title>
   <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
   <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css" rel="stylesheet">
   <link href='https://mstafanahro.github.io/kurddoblazh/rabar.css' rel='stylesheet'/>
   <style>
       :root {
           --primary: #08194D;
           --primary-dark: #ffffff;
           --secondary: #ffffff;
       }
       
       body {
           background: var(--primary);
           font-family: 'Rabar', system-ui;
       }

       .data-form {
           background: white;
           padding: 2rem;
           border-radius: 15px;
           box-shadow: 0 5px 20px rgba(0,0,0,0.1);
           position: relative;
           overflow: hidden;
       }

       .data-form::before {
           content: '';
           position: absolute;
           top: 0;
           left: 0;
           right: 0;
           height: 4px;
           background: linear-gradient(to right, var(--primary), var(--secondary));
       }
       
       .data-list {
           background: white;
           padding: 1.5rem;
           border-radius: 15px;
           box-shadow: 0 5px 15px rgba(0,0,0,0.05);
           margin-top: 2rem;
       }
       
       .btn-add {
           background: linear-gradient(45deg, var(--primary), var(--secondary));
           color: white;
           border: none;
           padding: 12px;
           font-weight: 500;
           transition: all 0.3s ease;
       }
       
       .btn-add:hover {
           transform: translateY(-2px);
           box-shadow: 0 5px 15px rgba(33,150,243,0.3);
           color: white;
       }

       .form-control {
           padding: 12px;
           border-radius: 8px;
           border: 1px solid #e0e0e0;
           transition: all 0.3s ease;
       }

       .form-control:focus {
           border-color: var(--primary);
           box-shadow: 0 0 0 2px rgba(33,150,243,0.1);
       }
       
       .list-item {
           padding: 1rem;
           margin-bottom: 0.75rem;
           border-radius: 8px;
           background: #f8f9fa;
           transition: all 0.3s ease;
           display: flex;
           align-items: center;
           justify-content: space-between;
       }
       
       .list-item:hover {
           background: #e9ecef;
           transform: translateX(-5px);
       }

       .list-item .order-badge {
           background: var(--primary);
           color: white;
           padding: 4px 8px;
           border-radius: 4px;
           font-size: 0.8rem;
       }

       .heading {
           font-size: 1.5rem;
           font-weight: 600;
           color: var(--primary-dark);
           margin-bottom: 1.5rem;
           display: flex;
           align-items: center;
           gap: 10px;
       }

       .alert {
           border: none;
           border-radius: 8px;
           padding: 1rem;
           margin-bottom: 1.5rem;
       }

       .btn-back {
           background: linear-gradient(45deg, #6c757d, #495057);
           color: white;
           border: none;
           padding: 12px 20px;
           border-radius: 8px;
           font-weight: 500;
           transition: all 0.3s ease;
           text-decoration: none;
           display: inline-flex;
           align-items: center;
       }

       .btn-back:hover {
           background: linear-gradient(45deg, #495057, #343a40);
           color: white;
           transform: translateY(-2px);
           box-shadow: 0 5px 15px rgba(0,0,0,0.2);
           text-decoration: none;
       }

       @media (max-width: 768px) {
           .data-form {
               padding: 1.5rem;
               margin-bottom: 2rem;
           }
       }
   </style>
</head>
<body>
   <div class="container py-5">
       <?php if(isset($_SESSION['success'])): ?>
           <div class="alert alert-success">
               <i class="bi bi-check-circle me-2"></i>
               <?= $_SESSION['success'] ?>
               <?php unset($_SESSION['success']); ?>
           </div>
       <?php endif; ?>

       <?php if(isset($_SESSION['error'])): ?>
           <div class="alert alert-danger">
               <i class="bi bi-exclamation-triangle me-2"></i>
               <?= $_SESSION['error'] ?>
               <?php unset($_SESSION['error']); ?>
           </div>
       <?php endif; ?>

       <!-- Back Button -->
       <div class="mb-4">
           <a href="index.php" class="btn-back">
               <i class="bi bi-arrow-left me-2"></i>
               گەڕانەوە بۆ پەڕەی سەرەکی
           </a>
       </div>

       <div class="row g-4">
           <!-- Add/Edit Country -->
           <div class="col-md-6">
               <div class="data-form">
                   <h3 class="heading">
                       <i class="bi bi-globe"></i>
                       Add/Edit Country
                   </h3>
                   <form method="post" class="mb-4">
                       <input type="hidden" name="type" value="country">
                       <input type="hidden" name="id" id="country-id" value="">
                       <div class="mb-3">
                           <label class="form-label">Name (Kurdish)</label>
                           <input type="text" name="name" id="country-name" class="form-control" required>
                       </div>
                       <div class="mb-3">
                           <label class="form-label">Name (Arabic)</label>
                           <input type="text" name="name_ar" id="country-name-ar" class="form-control" required>
                       </div>
                       <div class="mb-3">
                           <label class="form-label">Name (English)</label>
                           <input type="text" name="name_en" id="country-name-en" class="form-control" required>
                       </div>
                       <!--<div class="mb-3">-->
                       <!--    <label class="form-label">Sort Order</label>-->
                       <!--    <input type="number" name="sort_order" id="country-sort-order" class="form-control" min="1" required>-->
                       <!--</div>-->
                       <button type="submit" class="btn btn-add w-100">
                           <i class="bi bi-save me-2"></i>
                           Save
                       </button>
                   </form>
               </div>
           </div>

           <!-- Add/Edit Category -->
           <div class="col-md-6">
               <div class="data-form">
                   <h3 class="heading">
                       <i class="bi bi-tag"></i>
                       Add/Edit Category
                   </h3>
                   <form method="post" class="mb-4">
                       <input type="hidden" name="type" value="category">
                       <input type="hidden" name="id" id="category-id" value="">
                       <div class="mb-3">
                           <label class="form-label">Name (Kurdish)</label>
                           <input type="text" name="name" id="category-name" class="form-control" required>
                       </div>
                       <div class="mb-3">
                           <label class="form-label">Name (Arabic)</label>
                           <input type="text" name="name_ar" id="category-name-ar" class="form-control" required>
                       </div>
                       <div class="mb-3">
                           <label class="form-label">Name (English)</label>
                           <input type="text" name="name_en" id="category-name-en" class="form-control" required>
                       </div>
                       <!--<div class="mb-3">-->
                       <!--    <label class="form-label">Sort Order</label>-->
                       <!--    <input type="number" name="sort_order" id="category-sort-order" class="form-control" min="1" required>-->
                       <!--</div>-->
                       <button type="submit" class="btn btn-add w-100">
                           <i class="bi bi-save me-2"></i>
                           Save
                       </button>
                   </form>
               </div>
           </div>

           <!-- Countries List -->
           <div class="col-md-6">
               <div class="data-list">
                   <h5 class="mb-3">
                       <i class="bi bi-list me-2"></i>
                       Countries
                   </h5>
                   <?php foreach($countries as $country): ?>
                   <div class="list-item">
                       <div>
                           <?= htmlspecialchars($country['name']) ?> /
                           <?= htmlspecialchars($country['name_ar']) ?> /
                           <?= htmlspecialchars($country['name_en']) ?>
                       </div>
                       <div>
                           <span class="order-badge"><?= $country['sort_order'] ?></span>
                           <a href="?delete=<?= $country['id'] ?>&type=country" class="btn btn-sm btn-danger delete-country">
                               <i class="bi bi-trash"></i>
                           </a>
                       </div>
                   </div>
                   <?php endforeach; ?>
               </div>
           </div>

           <!-- Categories List -->
           <div class="col-md-6">
               <div class="data-list">
                   <h5 class="mb-3">
                       <i class="bi bi-list me-2"></i>
                       Categories
                   </h5>
                   <?php foreach($categories as $category): ?>
                   <div class="list-item">
                       <div>
                           <?= htmlspecialchars($category['name']) ?> /
                           <?= htmlspecialchars($category['name_ar']) ?> /
                           <?= htmlspecialchars($category['name_en']) ?>
                       </div>
                       <div>
                           <span class="order-badge"><?= $category['sort_order'] ?></span>
                           <a href="?delete=<?= $category['id'] ?>&type=category" class="btn btn-sm btn-danger delete-category">
                               <i class="bi bi-trash"></i>
                           </a>
                       </div>
                   </div>
                   <?php endforeach; ?>
               </div>
           </div>
       </div>
   </div>

   <script>
   document.addEventListener('DOMContentLoaded', function() {
       // Animation for list items
       document.querySelectorAll('.list-item').forEach((item, index) => {
           item.style.opacity = '0';
           item.style.transform = 'translateX(20px)';
           setTimeout(() => {
               item.style.opacity = '1';
               item.style.transform = 'translateX(0)';
           }, index * 100);
       });

       // Success alert auto-dismiss
       const alert = document.querySelector('.alert-success');
       if(alert) {
           setTimeout(() => {
               alert.style.opacity = '0';
               setTimeout(() => alert.remove(), 300);
           }, 3000);
       }

       // Edit Country
       document.querySelectorAll('.edit-country').forEach(btn => {
           btn.addEventListener('click', e => {
               e.preventDefault();
               const id = e.target.dataset.id;
               const name = e.target.dataset.name;
               const nameAr = e.target.dataset.nameAr;
               const nameEn = e.target.dataset.nameEn;
               const sortOrder = e.target.dataset.sortOrder;
               document.getElementById('country-id').value = id;
               document.getElementById('country-name').value = name;
               document.getElementById('country-name-ar').value = nameAr;
               document.getElementById('country-name-en').value = nameEn;
               document.getElementById('country-sort-order').value = sortOrder;
           });
       });

       // Edit Category
       document.querySelectorAll('.edit-category').forEach(btn => {
           btn.addEventListener('click', e => {
               e.preventDefault();
               const id = e.target.dataset.id;
               const name = e.target.dataset.name;
               const nameAr = e.target.dataset.nameAr;
               const nameEn = e.target.dataset.nameEn;
               const sortOrder = e.target.dataset.sortOrder;
               document.getElementById('category-id').value = id;
               document.getElementById('category-name').value = name;
               document.getElementById('category-name-ar').value = nameAr;
               document.getElementById('category-name-en').value = nameEn;
               document.getElementById('category-sort-order').value = sortOrder;
           });
       });
   });
   </script>
</body>
</html>