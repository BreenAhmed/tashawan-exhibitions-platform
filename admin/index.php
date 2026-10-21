<?php
session_start();
require_once '../includes/config.php';

// دڵنیابوون لە لۆگین
if(!isset($_SESSION['admin_logged_in'])) {
   header('Location: login.php');
   exit;
}

// Fetch real data from database
try {
    // Active exhibitions count
    $exhibitions_query = "SELECT COUNT(*) as count FROM exhibitions WHERE status = 'active'";
    $exhibitions_stmt = $pdo->query($exhibitions_query);
    $active_exhibitions = $exhibitions_stmt->fetch(PDO::FETCH_ASSOC)['count'];

    // Exhibitions added this week
    $exhibitions_week_query = "SELECT COUNT(*) as count FROM exhibitions WHERE status = 'active' AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
    $exhibitions_week_stmt = $pdo->query($exhibitions_week_query);
    $exhibitions_this_week = $exhibitions_week_stmt->fetch(PDO::FETCH_ASSOC)['count'];

    // News count
    $news_query = "SELECT COUNT(*) as count FROM news WHERE status = 'published'";
    $news_stmt = $pdo->query($news_query);
    $published_news = $news_stmt->fetch(PDO::FETCH_ASSOC)['count'];

    // News added today
    $news_today_query = "SELECT COUNT(*) as count FROM news WHERE status = 'published' AND DATE(created_at) = CURDATE()";
    $news_today_stmt = $pdo->query($news_today_query);
    $news_today = $news_today_stmt->fetch(PDO::FETCH_ASSOC)['count'];

    // Photos count
    $photos_query = "SELECT COUNT(*) as count FROM photos WHERE status = 'published'";
    $photos_stmt = $pdo->query($photos_query);
    $published_photos = $photos_stmt->fetch(PDO::FETCH_ASSOC)['count'];

    // Photos added this week
    $photos_week_query = "SELECT COUNT(*) as count FROM photos WHERE status = 'published' AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
    $photos_week_stmt = $pdo->query($photos_week_query);
    $photos_this_week = $photos_week_stmt->fetch(PDO::FETCH_ASSOC)['count'];

    // Videos count
    $videos_query = "SELECT COUNT(*) as count FROM videos WHERE status = 'published'";
    $videos_stmt = $pdo->query($videos_query);
    $published_videos = $videos_stmt->fetch(PDO::FETCH_ASSOC)['count'];

} catch (PDOException $e) {
    // Log error for debugging
    error_log("Database error in admin stats: " . $e->getMessage());
    
    // Fallback to default values if database query fails
    $active_exhibitions = 0;
    $exhibitions_this_week = 0;
    $published_news = 0;
    $news_today = 0;
    $published_photos = 0;
    $photos_this_week = 0;
    $published_videos = 0;
}
?>

<!DOCTYPE html>
<html dir="rtl" lang="ku">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>داشبۆردی بەڕێوەبردن</title>
    <link rel="icon" type="image/png" href="../tab_logo.png?v=<?= filemtime(__DIR__ . '/../tab_logo.png') ?>">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href='https://mstafanahro.github.io/kurddoblazh/rabar.css' rel='stylesheet'/>
    <style>
        :root {
            --primary-color: #08194D;
            --secondary-color: #1a4b8c;
            --accent-color: #00d4ff;
            --success-color: #28a745;
            --warning-color: #ffc107;
            --danger-color: #dc3545;
            --light-color: #f8f9fa;
            --dark-color: #343a40;
            --sidebar-width: 280px;
            --header-height: 70px;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Rabar', sans-serif;
            background-color: #f5f6fa;
            overflow-x: hidden;
        }

        /* Sidebar */
        .sidebar {
            position: fixed;
            top: 0;
            right: 0;
            width: var(--sidebar-width);
            height: 100vh;
            background: linear-gradient(180deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            z-index: 1000;
            transition: all 0.3s ease;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
        }

        .sidebar.collapsed {
            width: 70px;
        }

        .sidebar-header {
            padding: 1.5rem;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            text-align: center;
        }

        .sidebar-brand {
            color: white;
            font-size: 1.5rem;
            font-weight: bold;
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }

        .sidebar-brand i {
            font-size: 2rem;
        }

        .sidebar-nav {
            padding: 1rem 0;
            height: calc(100vh - 140px);
            overflow-y: auto;
        }

        .nav-item {
            margin: 0.25rem 0;
        }

        .nav-link {
            display: flex;
            align-items: flex-start;
            padding: 1rem 1.5rem;
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            transition: all 0.3s ease;
            border-radius: 0;
            position: relative;
            line-height: 1.4;
        }

        .nav-link:hover {
            background: rgba(255,255,255,0.1);
            color: white;
            transform: translateX(-5px);
        }

        .nav-link.active {
            background: rgba(255,255,255,0.15);
            color: white;
            border-right: 3px solid var(--accent-color);
        }

        .nav-link i {
            font-size: 1.2rem;
            width: 24px;
            margin-left: 1rem;
        }

        .nav-text {
            transition: all 0.3s ease;
        }

        .sidebar.collapsed .nav-text {
            opacity: 0;
            width: 0;
            overflow: hidden;
        }

        .sidebar.collapsed .nav-link {
            justify-content: center;
            padding: 1rem;
            align-items: center;
        }

        .sidebar.collapsed .nav-link i {
            margin-left: 0;
        }

        .sidebar.collapsed .nav-link small {
            display: none;
        }

        /* Main Content */
        .main-content {
            margin-right: var(--sidebar-width);
            min-height: 100vh;
            transition: all 0.3s ease;
        }

        .main-content.expanded {
            margin-right: 70px;
        }

        /* Header */
        .header {
            background: white;
            height: var(--header-height);
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 2rem;
            position: sticky;
            top: 0;
            z-index: 999;
        }

        .header-left {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .toggle-sidebar {
            background: none;
            border: none;
            font-size: 1.5rem;
            color: var(--primary-color);
            cursor: pointer;
            padding: 0.5rem;
            border-radius: 50%;
            transition: all 0.3s ease;
        }

        .toggle-sidebar:hover {
            background: var(--light-color);
        }

        .header-title {
            font-size: 1.5rem;
            font-weight: bold;
            color: var(--primary-color);
            margin: 0;
        }

        .header-right {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--dark-color);
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
        }

        /* Dashboard Content */
        .dashboard-content {
            padding: 2rem;
        }

        .welcome-section {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 2rem;
            border-radius: 15px;
            margin-bottom: 2rem;
            position: relative;
            overflow: hidden;
        }

        .welcome-section::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
            animation: float 6s ease-in-out infinite;
        }

        @keyframes float {
            0%, 100% { transform: translate(0, 0) rotate(0deg); }
            50% { transform: translate(-30px, -30px) rotate(180deg); }
        }

        .welcome-content {
            position: relative;
            z-index: 1;
        }

        .welcome-title {
            font-size: 2.5rem;
            font-weight: bold;
            margin-bottom: 0.5rem;
        }

        .welcome-subtitle {
            font-size: 1.2rem;
            opacity: 0.9;
        }

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 100%;
            height: 4px;
            background: linear-gradient(90deg, var(--primary-color), var(--accent-color));
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.15);
        }

        .stat-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 1rem;
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: white;
        }

        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            color: var(--primary-color);
        }

        .stat-label {
            color: var(--dark-color);
            font-weight: 500;
            margin-bottom: 0.5rem;
        }

        .stat-change {
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 0.25rem;
        }

        .stat-change.positive {
            color: var(--success-color);
        }

        .stat-change.negative {
            color: var(--danger-color);
        }

        /* Quick Actions */
        .quick-actions {
            background: white;
            padding: 2rem;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            margin-bottom: 2rem;
        }

        .section-title {
            font-size: 1.5rem;
            font-weight: bold;
            color: var(--primary-color);
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .actions-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
        }

        .action-btn {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem;
            background: var(--light-color);
            border: none;
            border-radius: 10px;
            text-decoration: none;
            color: var(--dark-color);
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .action-btn:hover {
            background: var(--primary-color);
            color: white;
            transform: translateY(-2px);
        }

        .action-icon {
            width: 40px;
            height: 40px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            background: var(--primary-color);
            color: white;
        }

        .action-btn:hover .action-icon {
            background: white;
            color: var(--primary-color);
        }

        .action-text {
            font-weight: 500;
        }

        /* Mobile Responsive Design */
        @media (max-width: 768px) {
            /* Sidebar Mobile */
            .sidebar {
                transform: translateX(100%);
                width: 100%;
                z-index: 9999;
            }

            .sidebar.show {
                transform: translateX(0);
            }

            .sidebar-header {
                padding: 1rem;
            }

            .sidebar-brand {
                font-size: 1.2rem;
            }

            .sidebar-brand i {
                font-size: 1.5rem;
            }

            .nav-link {
                padding: 0.75rem 1rem;
                font-size: 0.9rem;
            }

            .nav-link i {
                font-size: 1rem;
                width: 20px;
            }

            .nav-text {
                font-size: 0.85rem;
            }

            .nav-text small {
                font-size: 0.7rem;
            }

            /* Main Content Mobile */
            .main-content {
                margin-right: 0;
            }

            /* Header Mobile */
            .header {
                padding: 0 1rem;
                height: 60px;
            }

            .header-title {
                font-size: 1.2rem;
                display: none; /* Hide on very small screens */
            }

            .header-right {
                gap: 0.5rem;
            }

            .user-info {
                display: none; /* Hide user info on mobile */
            }

            .user-avatar {
                width: 35px;
                height: 35px;
                font-size: 0.9rem;
            }

            .btn-sm {
                padding: 0.25rem 0.5rem;
                font-size: 0.8rem;
            }

            /* Dashboard Content Mobile */
            .dashboard-content {
                padding: 1rem 0.5rem;
            }

            .welcome-section {
                padding: 1.5rem;
                margin-bottom: 1.5rem;
            }

            .welcome-title {
                font-size: 1.8rem;
                margin-bottom: 0.5rem;
            }

            .welcome-subtitle {
                font-size: 1rem;
            }

            /* Stats Grid Mobile */
            .stats-grid {
                grid-template-columns: 1fr;
                gap: 1rem;
                margin-bottom: 1.5rem;
            }

            .stat-card {
                padding: 1rem;
            }

            .stat-header {
                margin-bottom: 0.75rem;
            }

            .stat-icon {
                width: 40px;
                height: 40px;
                font-size: 1.2rem;
            }

            .stat-number {
                font-size: 1.5rem;
            }

            .stat-label {
                font-size: 0.9rem;
            }

            .stat-change {
                font-size: 0.8rem;
            }

            /* Quick Actions Mobile */
            .quick-actions {
                padding: 1.5rem;
                margin-bottom: 1.5rem;
            }

            .section-title {
                font-size: 1.2rem;
                margin-bottom: 1rem;
            }

            .actions-grid {
                grid-template-columns: 1fr;
                gap: 0.75rem;
            }

            .action-btn {
                padding: 0.75rem;
                gap: 0.75rem;
            }

            .action-icon {
                width: 35px;
                height: 35px;
                font-size: 1rem;
            }

            .action-text {
                font-size: 0.9rem;
            }
        }

        /* Extra Small Mobile */
        @media (max-width: 480px) {
            .header {
                padding: 0 0.5rem;
                height: 55px;
            }

            .toggle-sidebar {
                font-size: 1.2rem;
                padding: 0.25rem;
            }

            .dashboard-content {
                padding: 0.75rem 0.25rem;
            }

            .welcome-section {
                padding: 1rem;
            }

            .welcome-title {
                font-size: 1.5rem;
            }

            .welcome-subtitle {
                font-size: 0.9rem;
            }

            .stat-card {
                padding: 0.75rem;
            }

            .stat-icon {
                width: 35px;
                height: 35px;
                font-size: 1rem;
            }

            .stat-number {
                font-size: 1.3rem;
            }

            .quick-actions {
                padding: 1rem;
            }

            .action-btn {
                padding: 0.5rem;
                gap: 0.5rem;
            }

            .action-icon {
                width: 30px;
                height: 30px;
                font-size: 0.9rem;
            }

            .action-text {
                font-size: 0.8rem;
            }
        }

        /* Mobile Sidebar Overlay */
        .sidebar-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 9998;
        }

        .sidebar-overlay.show {
            display: block;
        }

        /* Mobile Menu Button */
        .mobile-menu-btn {
            display: none;
            background: none;
            border: none;
            font-size: 1.5rem;
            color: var(--primary-color);
            cursor: pointer;
            padding: 0.5rem;
            border-radius: 50%;
            transition: all 0.3s ease;
        }

        .mobile-menu-btn:hover {
            background: var(--light-color);
        }

        @media (max-width: 768px) {
            .mobile-menu-btn {
                display: block;
            }
            
            .toggle-sidebar {
                display: none;
            }
        }

        /* Tablet Responsive */
        @media (max-width: 1024px) and (min-width: 769px) {
            .sidebar {
                width: 250px;
            }
            
            .main-content {
                margin-right: 250px;
            }
            
            .dashboard-content {
                padding: 1.5rem;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        /* Touch-friendly improvements */
        @media (hover: none) and (pointer: coarse) {
            .nav-link {
                padding: 1rem 1.5rem;
            }
            
            .action-btn {
                padding: 1rem;
            }
            
            .btn {
                min-height: 44px;
            }
        }

        /* Animations */
        .fade-in {
            animation: fadeIn 0.6s ease-out;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Custom Scrollbar */
        .sidebar-nav::-webkit-scrollbar {
            width: 4px;
        }

        .sidebar-nav::-webkit-scrollbar-track {
            background: rgba(255,255,255,0.1);
        }

        .sidebar-nav::-webkit-scrollbar-thumb {
            background: rgba(255,255,255,0.3);
            border-radius: 2px;
        }

        .sidebar-nav::-webkit-scrollbar-thumb:hover {
            background: rgba(255,255,255,0.5);
        }
    </style>
</head>

<body>

    <!-- Mobile Sidebar Overlay -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <a href="index.php" class="sidebar-brand">
                <i class="bi bi-shield-check"></i>
                <span class="nav-text">داشبۆرد</span>
            </a>
        </div>
        <nav class="sidebar-nav">
            <div class="nav-item">
                <a href="index.php" class="nav-link active">
                    <i class="bi bi-speedometer2"></i>
                    <span class="nav-text">داشبۆرد</span>
                </a>
            </div>
            <div class="nav-item">
                <a href="../index.php" class="nav-link">
                    <i class="bi bi-house-door"></i>
                    <span class="nav-text">پەڕەی سەرەکی</span>
                </a>
            </div>
            <div class="nav-item">
                <a href="exhibitions_crud.php" class="nav-link">
                    <i class="bi bi-calendar-event"></i>
                    <span class="nav-text">بەڕێوەبردنی پێشانگاکان<br><small style="font-size: 0.8rem; opacity: 0.7;">زیادکردن، دەستکاریکردن و سڕینەوەی پێشانگاکان</small></span>
                </a>
            </div>
            <div class="nav-item">
                <a href="news_crud.php" class="nav-link">
                    <i class="bi bi-newspaper"></i>
                    <span class="nav-text">بەڕێوەبردنی هەواڵەکان<br><small style="font-size: 0.8rem; opacity: 0.7;">زیادکردن، دەستکاریکردن و سڕینەوەی هەواڵەکان</small></span>
                </a>
            </div>
            <div class="nav-item">
                <a href="services_crud.php" class="nav-link">
                    <i class="bi bi-gear-wide-connected"></i>
                    <span class="nav-text">بەڕێوەبردنی خزمەتگوزارییەکان<br><small style="font-size: 0.8rem; opacity: 0.7;">زیادکردن، دەستکاریکردن و سڕینەوەی خزمەتگوزارییەکان</small></span>
                </a>
            </div>
            <div class="nav-item">
                <a href="blog_crud.php" class="nav-link">
                    <i class="bi bi-journal-text"></i>
                    <span class="nav-text">بەڕێوەبردنی بلاگ<br><small style="font-size: 0.8rem; opacity: 0.7;">زیادکردن، دەستکاریکردن و سڕینەوەی بلاگ</small></span>
                </a>
            </div>
            <div class="nav-item">
                <a href="photo_crud.php" class="nav-link">
                    <i class="bi bi-camera"></i>
                    <span class="nav-text">بەڕێوەبردنی وێنەکان<br><small style="font-size: 0.8rem; opacity: 0.7;">زیادکردن، دەستکاریکردن و سڕینەوەی وێنەکان</small></span>
                </a>
            </div>
            <div class="nav-item">
                <a href="hero_video_crud.php" class="nav-link">
                    <i class="bi bi-camera-video"></i>
                    <span class="nav-text">بەڕێوەبردنی ڤیدیۆی سەرەکی<br><small style="font-size: 0.8rem; opacity: 0.7;">زیادکردن، دەستکاریکردن و سڕینەوەی ڤیدیۆی سەرەکی</small></span>
                </a>
            </div>
            <div class="nav-item">
                <a href="video_crud.php" class="nav-link">
                    <i class="bi bi-play-circle"></i>
                    <span class="nav-text">بەڕێوەبردنی ڤیدیۆکان<br><small style="font-size: 0.8rem; opacity: 0.7;">زیادکردن، دەستکاریکردن و سڕینەوەی ڤیدیۆکان</small></span>
                </a>
            </div>
            <div class="nav-item">
                <a href="3expo_crud.php" class="nav-link">
                    <i class="bi bi-star-fill"></i>
                    <span class="nav-text">بەڕێوەبردنی 3Expo<br><small style="font-size: 0.8rem; opacity: 0.7;">زیادکردن، دەستکاریکردن و سڕینەوەی ڤیدیۆی 3Expo</small></span>
                </a>
            </div>
            <div class="nav-item">
                <a href="partners_crud.php" class="nav-link">
                    <i class="bi bi-building"></i>
                    <span class="nav-text">بەڕێوەبردنی ھاوکارەکان<br><small style="font-size: 0.8rem; opacity: 0.7;">زیادکردن، دەستکاریکردن و سڕینەوەی ھاوکارەکان</small></span>
                </a>
            </div>
            <div class="nav-item">
                <a href="adminv2.php" class="nav-link">
                    <i class="bi bi-buildings"></i>
                    <span class="nav-text">بەڕێوەبردنی وڵات و کاتیگۆری<br><small style="font-size: 0.8rem; opacity: 0.7;">زیادکردن و دەستکاریکردنی وڵات و کاتیگۆری</small></span>
                </a>
            </div>
            <div class="nav-item">
                <a href="ticker_crud.php" class="nav-link">
                    <i class="bi bi-broadcast"></i>
                    <span class="nav-text">بەڕێوەبردنی تیکەر<br><small style="font-size: 0.8rem; opacity: 0.7;">زیادکردن و دەستکاریکردنی ناوەڕۆکی تیکەر</small></span>
                </a>
            </div>
            <div class="nav-item">
                <a href="homepage_side_photos_crud.php" class="nav-link">
                    <i class="bi bi-images"></i>
                    <span class="nav-text">وێنەکانی لاوەکی ڤیدیۆ<br><small style="font-size: 0.8rem; opacity: 0.7;">زیادکردن، دەستکاریکردن، سڕینەوە</small></span>
                </a>
            </div>
        </nav>
    </div>

    <!-- Main Content -->
    <div class="main-content" id="mainContent">
        <!-- Header -->
        <header class="header">
            <div class="header-left">
                <button class="toggle-sidebar" id="toggleSidebar">
                    <i class="bi bi-list"></i>
                </button>
                <button class="mobile-menu-btn" id="mobileMenuBtn">
                    <i class="bi bi-list"></i>
                </button>
                <h1 class="header-title">داشبۆردی بەڕێوەبردن</h1>
            </div>
            <div class="header-right">
                <div class="user-info">
                    <div class="user-avatar">
                        <i class="bi bi-person"></i>
                    </div>
                    <div>
                        <div style="font-weight: bold;">بەڕێوەبەر</div>
                        <div style="font-size: 0.9rem; opacity: 0.7;">ئەدمین</div>
                    </div>
                </div>
                <a href="logout.php" class="btn btn-outline-danger btn-sm">
                    <i class="bi bi-box-arrow-right me-1"></i>
                    <span class="d-none d-sm-inline">دەرچوون</span>
                </a>
            </div>
        </header>

        <!-- Dashboard Content -->
        <div class="dashboard-content">
            <!-- Welcome Section -->
            <div class="welcome-section fade-in">
                <div class="welcome-content">
                    <h2 class="welcome-title">بەخێربێیت بۆ داشبۆرد</h2>
                    <p class="welcome-subtitle">بەڕێوەبردنی پێشانگاکان و ناوەڕۆکی ماڵپەڕەکە</p>
                </div>
            </div>

            <!-- Stats Grid -->
            <div class="stats-grid fade-in">
                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-icon" style="background: linear-gradient(135deg, #667eea, #764ba2);">
                            <i class="bi bi-calendar-event"></i>
                        </div>
                        <div class="stat-number"><?= $active_exhibitions ?></div>
                    </div>
                    <div class="stat-label">پێشانگای چالاک</div>
                    <div class="stat-change <?= $exhibitions_this_week > 0 ? 'positive' : '' ?>">
                        <?php if ($exhibitions_this_week > 0): ?>
                            <i class="bi bi-arrow-up"></i>
                            +<?= $exhibitions_this_week ?> ئەم هەفتەیەدا
                        <?php else: ?>
                            <i class="bi bi-dash"></i>
                            هیچ گۆڕانکارییەک نییە
                        <?php endif; ?>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-icon" style="background: linear-gradient(135deg, #f093fb, #f5576c);">
                            <i class="bi bi-newspaper"></i>
                        </div>
                        <div class="stat-number"><?= $published_news ?></div>
                    </div>
                    <div class="stat-label">هەواڵی نوێ</div>
                    <div class="stat-change <?= $news_today > 0 ? 'positive' : '' ?>">
                        <?php if ($news_today > 0): ?>
                            <i class="bi bi-arrow-up"></i>
                            +<?= $news_today ?> ئەم ڕۆژەدا
                        <?php else: ?>
                            <i class="bi bi-dash"></i>
                            هیچ گۆڕانکارییەک نییە
                        <?php endif; ?>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-icon" style="background: linear-gradient(135deg, #4facfe, #00f2fe);">
                            <i class="bi bi-camera"></i>
                        </div>
                        <div class="stat-number"><?= $published_photos ?></div>
                    </div>
                    <div class="stat-label">وێنەی هەڵکراو</div>
                    <div class="stat-change <?= $photos_this_week > 0 ? 'positive' : '' ?>">
                        <?php if ($photos_this_week > 0): ?>
                            <i class="bi bi-arrow-up"></i>
                            +<?= $photos_this_week ?> ئەم هەفتەیەدا
                        <?php else: ?>
                            <i class="bi bi-dash"></i>
                            هیچ گۆڕانکارییەک نییە
                        <?php endif; ?>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-icon" style="background: linear-gradient(135deg, #fa709a, #fee140);">
                            <i class="bi bi-play-circle"></i>
                        </div>
                        <div class="stat-number"><?= $published_videos ?></div>
                    </div>
                    <div class="stat-label">ڤیدیۆی چالاک</div>
                    <div class="stat-change">
                        <i class="bi bi-dash"></i>
                        هیچ گۆڕانکارییەک نییە
                    </div>
                </div>
            </div>

            <!-- Management Sections -->
            <div class="quick-actions fade-in">
                <h3 class="section-title">
                    <i class="bi bi-gear-fill"></i>
                    بەشەکانی بەڕێوەبردن
                </h3>
                <div class="actions-grid">
                    <a href="exhibitions_crud.php" class="action-btn">
                        <div class="action-icon" style="background: linear-gradient(135deg, #667eea, #764ba2);">
                            <i class="bi bi-calendar-event"></i>
                        </div>
                        <div>
                            <div class="action-text">بەڕێوەبردنی پێشانگاکان</div>
                            <div style="font-size: 0.9rem; opacity: 0.7;">زیادکردن، دەستکاریکردن و سڕینەوەی پێشانگاکان</div>
                        </div>
                    </a>

                    <a href="news_crud.php" class="action-btn">
                        <div class="action-icon" style="background: linear-gradient(135deg, #f093fb, #f5576c);">
                            <i class="bi bi-newspaper"></i>
                        </div>
                        <div>
                            <div class="action-text">بەڕێوەبردنی هەواڵەکان</div>
                            <div style="font-size: 0.9rem; opacity: 0.7;">زیادکردن، دەستکاریکردن و سڕینەوەی هەواڵەکان</div>
                        </div>
                    </a>

                    <a href="services_crud.php" class="action-btn">
                        <div class="action-icon" style="background: linear-gradient(135deg, #4facfe, #00f2fe);">
                            <i class="bi bi-gear-wide-connected"></i>
                        </div>
                        <div>
                            <div class="action-text">بەڕێوەبردنی خزمەتگوزارییەکان</div>
                            <div style="font-size: 0.9rem; opacity: 0.7;">زیادکردن، دەستکاریکردن و سڕینەوەی خزمەتگوزارییەکان</div>
                        </div>
                    </a>

                    <a href="blog_crud.php" class="action-btn">
                        <div class="action-icon" style="background: linear-gradient(135deg, #667eea, #764ba2);">
                            <i class="bi bi-journal-text"></i>
                        </div>
                        <div>
                            <div class="action-text">بەڕێوەبردنی بلاگ</div>
                            <div style="font-size: 0.9rem; opacity: 0.7;">زیادکردن، دەستکاریکردن و سڕینەوەی بلاگ</div>
                        </div>
                    </a>

                    <a href="photo_crud.php" class="action-btn">
                        <div class="action-icon" style="background: linear-gradient(135deg, #fa709a, #fee140);">
                            <i class="bi bi-camera"></i>
                        </div>
                        <div>
                            <div class="action-text">بەڕێوەبردنی وێنەکان</div>
                            <div style="font-size: 0.9rem; opacity: 0.7;">زیادکردن، دەستکاریکردن و سڕینەوەی وێنەکان</div>
                        </div>
                    </a>

                    <a href="hero_video_crud.php" class="action-btn">
                        <div class="action-icon" style="background: linear-gradient(135deg, #ff6b6b, #ee5a24);">
                            <i class="bi bi-camera-video"></i>
                        </div>
                        <div>
                            <div class="action-text">بەڕێوەبردنی ڤیدیۆی سەرەکی</div>
                            <div style="font-size: 0.9rem; opacity: 0.7;">زیادکردن، دەستکاریکردن و سڕینەوەی ڤیدیۆی سەرەکی</div>
                        </div>
                    </a>

                    <a href="video_crud.php" class="action-btn">
                        <div class="action-icon" style="background: linear-gradient(135deg, #a8edea, #fed6e3);">
                            <i class="bi bi-play-circle"></i>
                        </div>
                        <div>
                            <div class="action-text">بەڕێوەبردنی ڤیدیۆکان</div>
                            <div style="font-size: 0.9rem; opacity: 0.7;">زیادکردن، دەستکاریکردن و سڕینەوەی ڤیدیۆکان</div>
                        </div>
                    </a>

                    <a href="3expo_crud.php" class="action-btn">
                        <div class="action-icon" style="background: linear-gradient(135deg, #ffecd2, #fcb69f);">
                            <i class="bi bi-star-fill"></i>
                        </div>
                        <div>
                            <div class="action-text">بەڕێوەبردنی 3Expo</div>
                            <div style="font-size: 0.9rem; opacity: 0.7;">زیادکردن، دەستکاریکردن و سڕینەوەی ڤیدیۆی 3Expo</div>
                        </div>
                    </a>

                    <a href="partners_crud.php" class="action-btn">
                        <div class="action-icon" style="background: linear-gradient(135deg, #d299c2, #fef9d7);">
                            <i class="bi bi-building"></i>
                        </div>
                        <div>
                            <div class="action-text">بەڕێوەبردنی ھاوکارەکان</div>
                            <div style="font-size: 0.9rem; opacity: 0.7;">زیادکردن، دەستکاریکردن و سڕینەوەی ھاوکارەکان</div>
                        </div>
                    </a>

                    <a href="adminv2.php" class="action-btn">
                        <div class="action-icon" style="background: linear-gradient(135deg, #8360c3, #2ebf91);">
                            <i class="bi bi-buildings"></i>
                        </div>
                        <div>
                            <div class="action-text">بەڕێوەبردنی وڵات و کاتیگۆری</div>
                            <div style="font-size: 0.9rem; opacity: 0.7;">زیادکردن و دەستکاریکردنی وڵات و کاتیگۆری</div>
                        </div>
                    </a>

                    <a href="ticker_crud.php" class="action-btn">
                        <div class="action-icon" style="background: linear-gradient(135deg, #2c3e50, #34495e);">
                            <i class="bi bi-broadcast"></i>
                        </div>
                        <div>
                            <div class="action-text">بەڕێوەبردنی تیکەر</div>
                            <div style="font-size: 0.9rem; opacity: 0.7;">زیادکردن و دەستکاریکردنی ناوەڕۆکی تیکەر</div>
                        </div>
                    </a>
                    <a href="homepage_side_photos_crud.php" class="action-btn">
                        <div class="action-icon" style="background: linear-gradient(135deg, #2980b9, #6dd5fa);">
                            <i class="bi bi-images"></i>
                        </div>
                        <div>
                            <div class="action-text">وێنەکانی لاوەکی ڤیدیۆ</div>
                            <div style="font-size: 0.9rem; opacity: 0.7;">زیادکردن، دەستکاریکردن، سڕینەوە</div>
                        </div>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Sidebar Toggle (Desktop)
        document.getElementById('toggleSidebar').addEventListener('click', function() {
            const sidebar = document.getElementById('sidebar');
            const mainContent = document.getElementById('mainContent');
            
            if (window.innerWidth > 768) {
                sidebar.classList.toggle('collapsed');
                mainContent.classList.toggle('expanded');
            }
        });

        // Mobile Menu Toggle
        document.getElementById('mobileMenuBtn').addEventListener('click', function() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebarOverlay');
            
            sidebar.classList.toggle('show');
            overlay.classList.toggle('show');
        });

        // Close sidebar when clicking overlay
        document.getElementById('sidebarOverlay').addEventListener('click', function() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebarOverlay');
            
            sidebar.classList.remove('show');
            overlay.classList.remove('show');
        });

        // Initialize mobile layout
        function initMobileLayout() {
            const sidebar = document.getElementById('sidebar');
            const mainContent = document.getElementById('mainContent');
            
            if (window.innerWidth <= 768) {
                sidebar.classList.remove('collapsed');
                mainContent.classList.remove('expanded');
            } else {
                sidebar.classList.remove('show');
                document.getElementById('sidebarOverlay').classList.remove('show');
            }
        }

        // Auto-hide sidebar on mobile after clicking a link
        document.querySelectorAll('.nav-link').forEach(link => {
            link.addEventListener('click', function() {
                if (window.innerWidth <= 768) {
                    const sidebar = document.getElementById('sidebar');
                    const overlay = document.getElementById('sidebarOverlay');
                    
                    sidebar.classList.remove('show');
                    overlay.classList.remove('show');
                }
            });
        });

        // Handle window resize
        window.addEventListener('resize', function() {
            initMobileLayout();
        });

        // Initialize on page load
        initMobileLayout();

        // Animate stats numbers
        function animateNumbers() {
            const statNumbers = document.querySelectorAll('.stat-number');
            statNumbers.forEach(stat => {
                const target = parseInt(stat.textContent);
                let current = 0;
                const increment = target / 50;
                const timer = setInterval(() => {
                    current += increment;
                    if (current >= target) {
                        stat.textContent = target;
                        clearInterval(timer);
                    } else {
                        stat.textContent = Math.floor(current);
                    }
                }, 30);
            });
        }

        // Start animations when page loads
        document.addEventListener('DOMContentLoaded', function() {
            setTimeout(animateNumbers, 500);
        });
    </script>
</body>
</html>