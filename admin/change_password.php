<?php
session_start();
require_once '../includes/config.php';

// دڵنیابوون لە لۆگین
if(!isset($_SESSION['admin_logged_in'])) {
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    try {
        // چێککردنی وشەی تێپەڕی ئێستا
        $stmt = $pdo->prepare("SELECT password FROM users WHERE username = 'admin'");
        $stmt->execute();
        $user = $stmt->fetch();
        
        if ($user && password_verify($current_password, $user['password'])) {
            // چێککردنی بەهێزی وشەی نهێنی
            if (strlen($new_password) < 8) {
                $_SESSION['error_message'] = 'وشەی نهێنی نوێ دەبێت لانیکەم ٨ پیت بێت';
            }
            // چێککردنی یەکسانی وشە نهێنییەکان
            elseif ($new_password !== $confirm_password) {
                $_SESSION['error_message'] = 'وشەی نهێنی نوێ و دووبارەکەی وەک یەک نین';
            }
            else {
                // نوێکردنەوەی وشەی نهێنی
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $update_stmt = $pdo->prepare("UPDATE users SET password = ? WHERE username = 'admin'");
                $update_stmt->execute([$hashed_password]);
                
                $_SESSION['success_message'] = 'وشەی نهێنی بە سەرکەوتوویی گۆڕدرا';
                
                // تۆمارکردن لە لۆگ فایل
                $timestamp = date('Y-m-d H:i:s');
                $log_message = "[$timestamp] وشەی نهێنی گۆڕدرا بۆ بەکارهێنەری admin\n";
                error_log($log_message, 3, "../logs/password_changes.log");
            }
        } else {
            $_SESSION['error_message'] = 'وشەی نهێنی ئێستا هەڵەیە';
        }
    } catch(PDOException $e) {
        // تۆمارکردنی هەڵە لە لۆگ فایل
        error_log("Database Error in change_password.php: " . $e->getMessage());
        $_SESSION['error_message'] = 'هەڵەیەک ڕوویدا لە کاتی گۆڕینی وشەی نهێنی';
    }
    
    header('Location: index.php');
    exit;
}

// ئەگەر داواکاری GET بوو، بیگەڕێنەوە بۆ پەڕەی سەرەکی
header('Location: index.php');
exit;
?>