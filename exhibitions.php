<?php
require_once 'includes/config.php';
require_once 'includes/languages.php';
session_start();

// Language switching functionality
$currentLang = getCurrentLanguage();
$t = getTranslations($currentLang);
$dir = getLanguageDirection($currentLang);

// Use appropriate language columns for database queries
$name_column = $currentLang === 'ar' ? "name_ar" : ($currentLang === 'ku' ? "name" : "name_en");
$title_column = $currentLang === 'ar' ? "title_ar" : ($currentLang === 'ku' ? "title_ku" : "title_en");
$description_column = $currentLang === 'ar' ? "description_ar" : ($currentLang === 'ku' ? "description_ku" : "description_en");

// Get filters
$country_id = $_GET['country'] ?? null;
$category_id = $_GET['category'] ?? null;
$search_query = $_GET['search'] ?? '';

// Get countries and categories
$countries = $pdo->query("SELECT id, $name_column as name FROM countries ORDER BY sort_order ASC")->fetchAll();
$categories = $pdo->query("SELECT id, $name_column as name FROM categories ORDER BY sort_order ASC")->fetchAll();

// Show all exhibitions including expired ones

// گۆڕینی کویری وەرگرتنی پێشانگاکان
$sql = "SELECT e.*, 
        e.$title_column as title,
        e.$description_column as description,
        c.$name_column as country_name, 
        cat.$name_column as category_name,
        e.created_at 
        FROM exhibitions e 
        LEFT JOIN countries c ON e.country_id = c.id 
        LEFT JOIN categories cat ON e.category_id = cat.id 
        WHERE e.status IN ('active', 'inactive')";

$params = [];

if ($country_id) {
    $sql .= " AND e.country_id = ?";
    $params[] = $country_id;
}

if ($category_id) {
    $sql .= " AND e.category_id = ?";
    $params[] = $category_id;
}

if ($search_query) {
    $sql .= " AND (e.$title_column LIKE ? OR e.$description_column LIKE ?)";
    $params[] = "%$search_query%";
    $params[] = "%$search_query%";
}

$sql .= " ORDER BY e.start_date DESC, e.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$exhibitions = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="<?= $currentLang ?>" dir="<?= $dir ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $t['exhibitions'] ?> - Tashawan EXPO</title>
    <link rel="icon" type="image/png" href="loggoo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="assets/css/navbar.css?v=<?= time() ?>" rel="stylesheet">
    <link href="assets/css/professional-bg.css" rel="stylesheet">
    <link href="assets/css/beautiful-theme.css" rel="stylesheet">
    <link href="assets/css/rtl-fixes.css" rel="stylesheet">
    <link href="includes/ticker_styles.css?v=20251009" rel="stylesheet">
    <style>
        /* Footer contact email: remove underline and match footer text color */
        .footer .contact-item a { text-decoration: none; color: rgba(255, 255, 255, 0.8); }
        .footer .contact-item a:hover { color: white; }
    </style>
    <style>
        /* Mobile navbar - only show on mobile screens */
        @media (max-width: 991px) {
            /* Hide top navbar on mobile (remove) */
            .navbar {
                display: none !important;
            }

            .mobile-navbar {
                display: flex !important;
                visibility: visible !important;
                opacity: 1 !important;
                background: linear-gradient(135deg, #08194D 0%, #1a4b8c 100%) !important;
                position: fixed !important;
                bottom: 0 !important;
                left: 0 !important;
                right: 0 !important;
                z-index: 1000 !important;
                height: 80px !important;
                backdrop-filter: blur(20px) !important;
                -webkit-backdrop-filter: blur(20px) !important;
                border-top: 1px solid rgba(255, 255, 255, 0.1) !important;
                box-shadow: 0 -4px 20px rgba(0, 0, 0, 0.15) !important;
            }
            
            /* Fix footer visibility in mobile view */
            .footer {
                padding-bottom: 100px !important; /* Extra space to clear mobile navbar */
            }
            
            .bottom-footer {
                padding-bottom: 20px !important; /* Additional padding for copyright text */
            }
            
            .copyright-text {
                margin-bottom: 0 !important;
                padding-bottom: 10px !important;
            }
            
            body {
                padding-bottom: 80px !important;
            }
        }
        
        /* Hide mobile navbar on desktop */
        @media (min-width: 992px) {
            .mobile-navbar {
                display: none !important;
            }
        }

        /* Top navbar scroll hide/show functionality */
        .navbar {
            transition: transform 0.3s ease-in-out;
        }
        
        .navbar.hidden {
            transform: translateY(-100%);
        }

        /* Navbar Language Switcher Styles */
        .navbar-brand-container {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .navbar-language-switcher {
            position: relative;
            z-index: 10;
            display: none; /* Hidden by default on desktop */
        }

        .navbar-lang-btn {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: white;
            padding: 6px 10px;
            border-radius: 6px;
            font-size: 12px;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 4px;
            backdrop-filter: blur(5px);
            min-width: 60px;
            justify-content: center;
        }

        .navbar-lang-btn:hover {
            background: rgba(255, 255, 255, 0.2);
            border-color: rgba(255, 255, 255, 0.3);
            transform: translateY(-1px);
        }

        .navbar-lang-btn i {
            font-size: 11px;
        }

        .navbar-lang-text {
            font-size: 11px;
            font-weight: 500;
        }

        .navbar-lang-menu {
            position: absolute;
            top: 100%;
            right: 0;
            background: rgba(0, 0, 0, 0.95);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 6px;
            padding: 4px 0;
            min-width: 90px;
            z-index: 1000;
            display: none;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.3);
            backdrop-filter: blur(10px);
        }

        .navbar-lang-menu.show {
            display: block;
        }

        .navbar-lang-option {
            display: block;
            padding: 6px 12px;
            color: white;
            text-decoration: none;
            font-size: 12px;
            transition: background 0.2s ease;
            text-align: center;
        }

        .navbar-lang-option:hover {
            background: rgba(255, 255, 255, 0.1);
        }

        .navbar-lang-option.active {
            background: rgba(255, 255, 255, 0.2);
            font-weight: 600;
        }

        /* RTL adjustments for navbar language switcher */
        [dir="rtl"] .navbar-lang-menu {
            right: auto;
            left: 0;
        }

        /* Mobile responsive adjustments */
        @media (max-width: 991px) {
            .navbar-brand-container {
                flex-direction: row;
                align-items: center;
                gap: 0.75rem;
                flex-wrap: wrap;
            }
            
            .navbar-language-switcher {
                display: block; /* Show only in mobile */
                order: 0;
                margin-top: 0;
                align-self: center;
            }
            
            .navbar-lang-btn {
                padding: 4px 8px;
                font-size: 11px;
                min-width: 50px;
            }
            
            .navbar-lang-text {
                font-size: 10px;
            }
            
            /* Arabic mobile - place language switch after title */
            html[lang="ar"] .navbar-language-switcher {
                order: 1 !important;
                margin-left: 1rem !important;
                margin-right: auto !important;
                flex-shrink: 0 !important;
            }
            
            html[lang="ar"] .navbar-brand {
                order: 0 !important;
                flex-shrink: 1 !important;
                margin-right: 0 !important;
                /* Mobile single line for Arabic - reduced font size */
                overflow: hidden !important;
                text-overflow: ellipsis !important;
                white-space: nowrap !important;
                word-wrap: normal !important;
                line-height: 1.1 !important;
                max-width: clamp(200px, 280px, 350px) !important;
                font-size: clamp(0.75rem, 0.85rem, 0.95rem) !important;
            }
            
            /* Mobile single line for Kurdish */
            html[lang="ku"] .navbar-brand {
                overflow: hidden !important;
                text-overflow: ellipsis !important;
                white-space: nowrap !important;
                word-wrap: normal !important;
                line-height: 1.1 !important;
                max-width: clamp(180px, 250px, 320px) !important;
            }
            
            /* Ensure Arabic mobile navbar container layout */
            html[lang="ar"] .navbar-brand-container {
                display: flex !important;
                flex-direction: row !important;
                align-items: center !important;
                gap: 0.5rem !important;
                flex-wrap: nowrap !important;
                justify-content: flex-start !important;
                width: 100% !important;
                max-width: 100% !important;
                overflow: visible !important;
            }
        }

        /* Mobile logo sizing - High specificity */
        @media (max-width: 991px) {
            .navbar .navbar-brand img.navbar-logo,
            .navbar .navbar-brand img,
            .navbar-brand img.navbar-logo,
            .navbar-brand img,
            .navbar img[src*="loggo.png"],
            .navbar-brand img[src*="loggo.png"] {
                height: 35px !important;
                width: auto !important;
                max-height: 35px !important;
                max-width: none !important;
            }
            
            .navbar .navbar-brand,
            .navbar-brand {
                font-size: 1.2rem !important;
            }
        }

        /* Force left alignment for logo and brand in RTL languages */
        html[lang="ar"] .navbar-brand,
        html[lang="ku"] .navbar-brand,
        html[dir="rtl"] .navbar-brand {
            text-align: left !important;
            direction: ltr !important;
            justify-content: flex-start !important;
        }

        html[lang="ar"] .navbar .container,
        html[dir="rtl"] .navbar .container {
            justify-content: flex-start !important;
        }
        
        /* Removed Kurdish-specific navbar overrides to match homepage behavior */
        
        .mobile-navbar .container {
            display: flex !important;
            justify-content: space-around !important;
            align-items: center !important;
            height: 100% !important;
            padding: 0 10px !important;
            max-width: 100% !important;
        }
        
        .mobile-nav-item {
            display: flex !important;
            flex-direction: column !important;
            align-items: center !important;
            justify-content: center !important;
            color: white !important;
            text-decoration: none !important;
            padding: 10px 8px !important;
            transition: all 0.3s ease !important;
            flex: 1 !important;
            min-width: 0 !important;
            text-align: center !important;
        }
        
        .mobile-nav-item:hover {
            background: rgba(255, 255, 255, 0.1) !important;
            transform: translateY(-2px) !important;
        }
        
        .mobile-nav-item.active {
            background: rgba(255, 255, 255, 0.2) !important;
            transform: translateY(-2px) !important;
        }
        
        /* Mobile overlay menu */
        .mobile-overlay {
            display: none !important;
            position: fixed !important;
            top: 0 !important;
            left: 0 !important;
            width: 100% !important;
            height: 100% !important;
            background: rgba(0, 0, 0, 0.8) !important;
            z-index: 9999 !important;
            opacity: 0 !important;
            transition: all 0.3s ease !important;
        }
        
        .mobile-overlay.show {
            display: flex !important;
            opacity: 1 !important;
        }
        
        .mobile-overlay-content {
            background: linear-gradient(135deg, #08194D 0%, #1a4b8c 100%) !important;
            width: 100% !important;
            height: 100% !important;
            display: flex !important;
            flex-direction: column !important;
            justify-content: center !important;
            align-items: center !important;
            padding: 2rem 1rem !important;
            position: relative !important;
            overflow: hidden !important;
        }
        
        .mobile-overlay-close {
            position: absolute !important;
            top: 2rem !important;
            right: 2rem !important;
            color: white !important;
            font-size: 2rem !important;
            cursor: pointer !important;
            z-index: 10000 !important;
        }
        
        .mobile-overlay-content h3 {
            color: white !important;
            font-size: 1.5rem !important;
            font-weight: bold !important;
            margin-bottom: 1rem !important;
            text-align: center !important;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3) !important;
        }
        
        .mobile-overlay-nav {
            display: flex !important;
            flex-direction: column !important;
            gap: 0.5rem !important;
            width: 100% !important;
            max-width: 300px !important;
            margin-bottom: 1rem !important;
        }
        
        .mobile-overlay .mobile-overlay-nav a,
        .mobile-overlay-nav a {
            color: white !important;
            text-decoration: none !important;
            font-size: 0.8rem !important;
            font-weight: 500 !important;
            padding: 0.8rem 1rem !important;
            border-radius: 12px !important;
            transition: all 0.3s ease !important;
            display: flex !important;
            flex-direction: row !important;
            align-items: center !important;
            justify-content: flex-start !important;
            gap: 0.8rem !important;
            background: rgba(255, 255, 255, 0.1) !important;
            border: 1px solid rgba(255, 255, 255, 0.2) !important;
            text-align: left !important;
            min-height: 50px !important;
        }
        
        .mobile-overlay .mobile-overlay-nav a:hover,
        .mobile-overlay-nav a:hover {
            background: rgba(255, 255, 255, 0.2) !important;
            transform: translateY(-3px) !important;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.3) !important;
            border-color: rgba(255, 255, 255, 0.4) !important;
        }
        
        .mobile-overlay .mobile-overlay-nav a i,
        .mobile-overlay-nav a i {
            font-size: 1.3rem !important;
            margin-bottom: 0 !important;
            min-width: 20px !important;
        }
        
        .mobile-overlay-bottom {
            margin-top: 0.5rem !important;
            display: flex !important;
            gap: 0.8rem !important;
            justify-content: center !important;
            align-items: center !important;
            padding-top: 1rem !important;
            border-top: 1px solid rgba(255, 255, 255, 0.2) !important;
            width: 100% !important;
            flex-wrap: nowrap !important;
        }
        
        .language-switch-container {
            display: flex !important;
            gap: 0.6rem !important;
            align-items: center !important;
            flex-wrap: nowrap !important;
        }
        
        .language-option {
            display: flex !important;
            align-items: center !important;
            gap: 0.5rem !important;
            padding: 0.5rem 1rem !important;
            background: rgba(255, 255, 255, 0.1) !important;
            border: 1px solid rgba(255, 255, 255, 0.3) !important;
            border-radius: 8px !important;
            color: white !important;
            text-decoration: none !important;
            transition: all 0.3s ease !important;
            font-size: 0.9rem !important;
            white-space: nowrap !important;
            flex-shrink: 0 !important;
        }
        
        .language-option.active {
            background: rgba(255, 255, 255, 0.2) !important;
            border-color: rgba(255, 255, 255, 0.5) !important;
            transform: scale(1.05) !important;
        }
        
        .language-option:hover {
            background: rgba(255, 255, 255, 0.15) !important;
            transform: translateY(-2px) !important;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2) !important;
        }
        
        /* Responsive improvements for mobile overlay */
        @media (max-width: 480px) {
            .mobile-overlay-nav {
                gap: 0.4rem !important;
                max-width: 280px !important;
            }
            
            .mobile-overlay .mobile-overlay-nav a,
            .mobile-overlay-nav a {
                font-size: 0.75rem !important;
                padding: 0.7rem 0.8rem !important;
                min-height: 45px !important;
                gap: 0.6rem !important;
            }
            
            .mobile-overlay .mobile-overlay-nav a i,
            .mobile-overlay-nav a i {
                font-size: 1.1rem !important;
                min-width: 18px !important;
            }
            
            .mobile-overlay-content h3 {
                font-size: 1.2rem !important;
                margin-bottom: 0.8rem !important;
            }
            
            .language-option {
                padding: 0.3rem 0.6rem !important;
                font-size: 0.7rem !important;
            }
            
            .language-switch-container {
                gap: 0.4rem !important;
            }
            
            .mobile-overlay-content {
                padding: 1.5rem 0.8rem !important;
            }
        }

        /* Top Social Media Bar */
        .top-social-bar {
            background: transparent;
            backdrop-filter: none;
            -webkit-backdrop-filter: none;
            border-bottom: none;
            padding: 8px 0;
            position: relative;
            z-index: 1002;
            color: white;
        }
        
        .top-social-icons {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            color: white;
        }
        
        .top-social-icons a {
            color: white;
            text-decoration: none;
            transition: color 0.3s ease;
        }
        
        .top-social-icons a:hover {
            color: #ffd700;
        }
        
        .top-social-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 32px;
            height: 32px;
            background: rgba(255, 255, 255, 0.2);
            border: 2px solid rgba(255, 255, 255, 0.3);
            border-radius: 8px;
            color: white;
            text-decoration: none;
            transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            font-size: 0.9rem;
            position: relative;
            overflow: hidden;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.2);
        }
        
        .top-social-icon:hover {
            transform: translateY(-2px) scale(1.05);
            color: white;
            background: rgba(255, 255, 255, 0.3);
            border-color: rgba(255, 255, 255, 0.5);
            box-shadow: 0 6px 15px rgba(0, 0, 0, 0.3);
        }
        
        .top-social-icon.facebook:hover { background: linear-gradient(145deg, #1877f2, #0d65d9); }
        .top-social-icon.instagram:hover { background: linear-gradient(45deg, #405DE6, #833AB4, #E1306C, #FD1D1D); }
        .top-social-icon.whatsapp:hover { background: linear-gradient(145deg, #25D366, #128C7E); }
        

        
        /* Mobile responsive for top bar */
        @media (max-width: 768px) {
            .top-social-bar { padding: 6px 0; }
            .top-social-icons { gap: 0.5rem; justify-content: center; }
            .top-social-icon { width: 30px; height: 30px; font-size: 0.85rem; }
        }
        
        :root {
            --primary-color: #08194D;
            --secondary-color: #ffffff;
            --bg-color: #f8f9fa;
            --card-radius: 16px;
            --card-shadow: 0 2px 4px rgba(0,0,0,0.1);
            --font-primary: 'Rabar', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;

        }

        body {
            background-color: var(--primary-color);
            font-family: var(--font-primary);
        }

        /* Page Header */
        .page-header {
            text-align: center;
            margin-bottom: 3rem;
            color: white;
        }

        .page-header h1 {
            font-size: 3rem;
            font-weight: 700;
            margin-bottom: 1rem;
            background: linear-gradient(135deg, #ffffff 0%, #e0e7ff 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .page-header p {
            font-size: 1.2rem;
            opacity: 0.9;
        }

        /* Mobile phone numbers - stack vertically */
        @media (max-width: 768px) {
            .contact-item .phone-numbers {
                display: flex !important;
                flex-direction: column !important;
                gap: 0.3rem !important;
            }
            
            .contact-item .phone-numbers div {
                display: block !important;
                margin-bottom: 0.2rem !important;
            }
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .page-header h1 {
                font-size: 2rem;
            }
            
            .page-header p {
                font-size: 1rem;
            }
        }

        /* Main Content Wrapper */
        .main-content {
            min-height: 100vh;
            position: relative;
            z-index: 1;
        }



        .search-filters {
            padding: 30px;
            margin-bottom: 40px;
        }

        .search-form {
            display: flex;
            gap: 15px;
            align-items: center;
            flex-wrap: wrap;
        }

        .form-control {
            flex: 1;
            min-width: 200px;
            padding: 16px 24px;
            border: 2px solid rgba(255, 255, 255, 0.2);
            border-radius: 25px;
            background: linear-gradient(135deg, #1a4b8c 0%, #08194D 100%);
            font-size: 15px;
            color: #ffffff;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
            position: relative;
            font-weight: 500;
        }

        .form-control:focus {
            border-color: #4a90e2;
            box-shadow: 0 8px 25px rgba(74, 144, 226, 0.3), 0 0 0 4px rgba(74, 144, 226, 0.2);
            outline: none;
            background: linear-gradient(135deg, #2c5aa0 0%, #1a4b8c 100%);
            transform: translateY(-2px);
        }

        .form-control::placeholder {
            color: rgba(255, 255, 255, 0.7);
            font-weight: 400;
        }

        .search-btn {
            background: linear-gradient(135deg, #4a90e2 0%, #357abd 100%);
            color: white;
            border: none;
            padding: 16px 32px;
            border-radius: 25px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            white-space: nowrap;
            box-shadow: 0 6px 20px rgba(74, 144, 226, 0.3);
            font-size: 15px;
            position: relative;
            overflow: hidden;
        }

        .search-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.5s;
        }

        .search-btn:hover::before {
            left: 100%;
        }

        .search-btn:hover {
            background: linear-gradient(135deg, #357abd 0%, #2c5aa0 100%);
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(74, 144, 226, 0.4);
        }

        .search-btn:active {
            transform: translateY(-1px);
            box-shadow: 0 4px 15px rgba(74, 144, 226, 0.3);
        }

        .exhibitions-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 30px;
            margin-bottom: 40px;
        }

        .exhibition-card {
            background: white;
            border-radius: var(--card-radius);
            overflow: hidden;
            box-shadow: var(--card-shadow);
            transition: all 0.3s ease;
            height: 100%;
        }

        .exhibition-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }

        .card-image-container {
            position: relative;
            padding-top: 60%;
            overflow: hidden;
            border-radius: 16px 16px 0 0;
        }

        .card-image {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.3s ease;
        }

        .exhibition-card:hover .card-image {
            transform: scale(1.05);
        }

        .card-date {
            position: absolute;
            top: 15px;
            right: 15px;
            background: white;
            border-radius: 50%;
            width: 70px;
            height: 70px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            box-shadow: 0 3px 10px rgba(0,0,0,0.2);
        }

        .date-month {
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            color: #666;
        }

        .date-day {
            font-size: 24px;
            font-weight: bold;
            color: #333;
        }

        .card-content {
            padding: 25px;
        }

        .card-tag {
            display: inline-block;
            padding: 6px 15px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            margin-bottom: 15px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            background: linear-gradient(135deg, #00d4ff 0%, #1a4b8c 100%);
            color: white;
            border: none;
        }

        .tag-technical { background: #e8f5e9; color: #2e7d32; }
        .tag-job { background: #e8eaf6; color: #3f51b5; }
        .tag-academy { background: #fce4ec; color: #c2185b; }
        
        /* Archived Exhibition Styles */
        .exhibition-card.archived {
            opacity: 0.7;
            position: relative;
        }
        
        .exhibition-card.archived::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.1);
            border-radius: 15px;
            z-index: 1;
        }
        
        .exhibition-card.archived .card-content {
            position: relative;
            z-index: 2;
        }
        
        .archived-tag {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 15px;
            font-size: 11px;
            font-weight: 600;
            margin-left: 8px;
            background: #6c757d;
            color: white;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .card-title {
            font-size: 20px !important;
            font-weight: 700 !important;
            color: #000000 !important;
            margin-bottom: 15px;
            line-height: 1.4;
            background: none !important;
            -webkit-background-clip: unset !important;
            -webkit-text-fill-color: unset !important;
            background-clip: unset !important;
        }

        .card-description {
            color: #666;
            line-height: 1.6;
            margin-bottom: 20px;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .card-meta {
            display: flex;
            flex-direction: column;
            gap: 10px;
            margin-bottom: 20px;
        }

        .meta-item {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #666;
            font-size: 14px;
        }

        .meta-item i {
            color: var(--primary-color);
            width: 16px;
        }

        .card-footer {
            padding: 20px 25px;
            background: #f8f9fa;
            border-top: 1px solid #eee;
            display: flex;
            gap: 10px;
        }

        .more-info-btn {
            flex: 1;
            padding: 12px;
            text-align: center;
            background: var(--primary-color);
            color: white;
            border: none;
            border-radius: 8px;
            text-decoration: none;
            transition: all 0.3s ease;
            font-weight: 500;
        }

        .more-info-btn:hover {
            background: var(--secondary-color);
            color: white;
            transform: translateY(-2px);
        }

        .whatsapp-btn {
            background: #25D366;
            color: white;
            border: none;
            border-radius: 8px;
            width: 50px;
            height: 45px;
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .whatsapp-btn:hover {
            background: #128C7E;
            color: white;
            transform: translateY(-2px);
        }

        .no-results {
            text-align: center;
            padding: 60px 20px;
            color: #666;
        }

        .no-results i {
            font-size: 4rem;
            color: #ddd;
            margin-bottom: 20px;
        }

        .no-results h3 {
            color: #999;
            margin-bottom: 15px;
        }

        .back-to-home {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: var(--primary-color);
            color: white;
            padding: 12px 25px;
            border-radius: 25px;
            text-decoration: none;
            transition: all 0.3s ease;
            margin-top: 20px;
        }

        .back-to-home:hover {
            background: var(--secondary-color);
            color: white;
            transform: translateY(-2px);
        }

        /* View More Link Styles */
        .view-more-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 500;
            font-size: 14px;
            margin-bottom: 20px;
            transition: all 0.3s ease;
            padding: 8px 0;
        }

        .view-more-link:hover {
            color: #ffffff;
            background: linear-gradient(135deg, #00d4ff 0%, #1a4b8c 100%);
            transform: translateY(-2px) scale(1.05);
            box-shadow: 0 8px 25px rgba(0, 212, 255, 0.3);
            border-radius: 8px;
            padding: 8px 16px;
        }

        .view-more-link i {
            font-size: 16px;
        }

        /* Redesigned Modal Styles */
        .exhibition-modal {
            font-family: 'Speda', 'Rabar', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif !important;
            border: none;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
        }

        .exhibition-modal-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, #1a365d 100%);
            color: white;
            border: none;
            padding: 2rem 2rem 2rem 2rem;
            position: relative;
            min-height: 80px;
        }

        .exhibition-modal-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grain" width="100" height="100" patternUnits="userSpaceOnUse"><circle cx="25" cy="25" r="1" fill="rgba(255,255,255,0.1)"/><circle cx="75" cy="75" r="1" fill="rgba(255,255,255,0.1)"/><circle cx="50" cy="10" r="0.5" fill="rgba(255,255,255,0.1)"/></pattern></defs><rect width="100" height="100" fill="url(%23grain)"/></svg>');
            opacity: 0.3;
        }

        .modal-title-wrapper {
            position: relative;
            z-index: 1;
        }

        .exhibition-modal .modal-title {
            font-family: 'Speda', 'Rabar', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif !important;
            font-size: 1.8rem;
            font-weight: 700;
            margin: 0;
            color: white;
        }

        .modal-subtitle {
            font-family: 'Speda', 'Rabar', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif !important;
            font-size: 1rem;
            opacity: 0.9;
            margin-top: 0.5rem;
            color: #e2e8f0;
        }

        .exhibition-modal .btn-close-white {
            filter: none !important;
            position: absolute;
            top: 1.5rem;
            right: 1.5rem;
            z-index: 10;
            background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%) !important;
            background-color: transparent !important;
            border: none !important;
            border-radius: 50%;
            padding: 0;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.4rem;
            opacity: 1;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15), 0 2px 4px rgba(0, 0, 0, 0.1);
            cursor: pointer;
        }
        
        .exhibition-modal .btn-close-white::before {
            content: '×';
            color: #1a4b8c;
            font-size: 24px;
            font-weight: bold;
            line-height: 1;
            transition: all 0.3s ease;
        }

        /* RTL languages - Arabic and Kurdish */
        [dir="rtl"] .exhibition-modal .btn-close-white {
            right: auto;
            left: 1.5rem;
        }

        .exhibition-modal .btn-close-white:hover {
            background: linear-gradient(135deg, #f0f4f8 0%, #e2e8f0 100%) !important;
            transform: scale(1.1) rotate(90deg);
            box-shadow: 0 8px 25px rgba(26, 75, 140, 0.25), 0 4px 8px rgba(0, 0, 0, 0.15);
            filter: none !important;
        }
        
        .exhibition-modal .btn-close-white:hover::before {
            color: #0f3460;
            transform: scale(1.1);
        }

        .exhibition-modal-content {
            font-family: 'Speda', 'Rabar', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif !important;
            padding: 0;
        }

        /* Hero Section */
        .exhibition-hero {
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
            padding: 2rem;
            margin: -1.5rem -1.5rem 2rem -1.5rem;
            border-bottom: 1px solid #e2e8f0;
        }

        .hero-info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
        }

        .hero-info-item {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem;
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
        }

        .hero-info-item:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
        }

        .info-icon {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, var(--primary-color) 0%, #1a365d 100%);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.2rem;
        }

        .info-content {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
        }

        .info-label {
            font-size: 0.8rem;
            font-weight: 600;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .info-value {
            font-size: 1rem;
            font-weight: 600;
            color: #1e293b;
        }

        /* Description Section */
        .exhibition-description-section {
            padding: 0 1.5rem 2rem 1.5rem;
        }

        .section-header {
            margin-bottom: 1.5rem;
        }

        .section-title {
            font-size: 1.3rem;
            font-weight: 600;
            color: var(--primary-color);
            margin: 0;
            display: flex;
            align-items: center;
        }

        .description-content {
            background: #f8fafc;
            padding: 1.5rem;
            border-radius: 12px;
            border-left: 4px solid var(--primary-color);
        }

        .description-content p {
            margin: 0;
            line-height: 1.7;
            color: #374151;
            font-size: 1rem;
            font-family: 'Speda', 'Rabar', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif !important;
        }

        /* Actions Section */
        .exhibition-actions-section {
            padding: 0 1.5rem 2rem 1.5rem;
        }

        .actions-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
        }

        .modal-action-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.75rem;
            padding: 1rem 1.5rem;
            border-radius: 12px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            text-align: center;
            justify-content: center;
            min-height: 50px;
        }

        .modal-action-btn.primary {
            background: linear-gradient(135deg, var(--primary-color) 0%, #1a365d 100%);
            color: white;
            border: none;
        }

        .modal-action-btn.primary:hover {
            background: linear-gradient(135deg, #1a365d 0%, var(--primary-color) 100%);
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(8, 25, 77, 0.3);
        }

        .modal-action-btn.whatsapp {
            background: linear-gradient(135deg, #25D366 0%, #128C7E 100%);
            color: white;
            border: none;
        }

        .modal-action-btn.whatsapp:hover {
            background: linear-gradient(135deg, #128C7E 0%, #25D366 100%);
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(37, 211, 102, 0.3);
        }

        .exhibition-modal-footer {
            background: #f8fafc;
            border-top: 1px solid #e2e8f0;
            padding: 1.5rem;
        }

        .exhibition-modal-footer .btn {
            border-radius: 10px;
            padding: 0.75rem 1.5rem;
            font-weight: 500;
        }

        /* Mobile Responsiveness */
        @media (max-width: 768px) {
            /* Modal size adjustments for mobile */
            .modal-dialog {
                margin: 0.5rem;
                max-width: calc(100% - 1rem);
            }
            
            .exhibition-modal {
                border-radius: 15px;
            }
            .hero-info-grid {
                grid-template-columns: 1fr;
                gap: 1rem;
            }
            
            .actions-grid {
                grid-template-columns: 1fr;
            }
            
            .exhibition-modal-header {
                padding: 1rem;
                min-height: 60px;
            }
            
            .exhibition-modal .btn-close-white {
                top: 0.75rem;
                right: 0.75rem;
                padding: 0.4rem;
            }
            
            [dir="rtl"] .exhibition-modal .btn-close-white {
                right: auto;
                left: 0.75rem;
            }
            
            /* RTL Support for Modal Header */
            [dir="rtl"] .exhibition-modal-header .btn-close {
                order: 1 !important;
            }
            
            [dir="rtl"] .exhibition-modal-header .modal-title-wrapper {
                order: 2 !important;
            }
            
            .exhibition-modal .modal-title {
                font-size: 1.3rem;
            }
            
            .modal-subtitle {
                font-size: 0.9rem;
            }
            
            .exhibition-hero {
                padding: 1rem;
                margin: -0.5rem -0.5rem 1rem -0.5rem;
            }
            
            .hero-info-item {
                padding: 0.75rem;
            }
            
            .info-icon {
                width: 40px;
                height: 40px;
                font-size: 1rem;
            }
            
            .info-label {
                font-size: 0.7rem;
            }
            
            .info-value {
                font-size: 0.9rem;
            }
            
            .exhibition-description-section {
                padding: 0 1rem 1.5rem 1rem;
            }
            
            .exhibition-actions-section {
                padding: 0 1rem 1.5rem 1rem;
            }
            
            .section-title {
                font-size: 1.1rem;
            }
            
            .description-content {
                padding: 1rem;
            }
            
            .description-content p {
                font-size: 0.9rem;
                line-height: 1.6;
            }
            
            .modal-action-btn {
                padding: 0.75rem 1rem;
                min-height: 45px;
                font-size: 0.9rem;
            }
            
            .exhibition-modal-footer {
                padding: 1rem;
            }
            
            .exhibition-modal-footer .btn {
                padding: 0.6rem 1.2rem;
                font-size: 0.9rem;
            }
        }
        
        /* Extra Small Mobile */
        @media (max-width: 480px) {
            /* Modal size adjustments for extra small mobile */
            .modal-dialog {
                margin: 0.25rem;
                max-width: calc(100% - 0.5rem);
            }
            
            .exhibition-modal {
                border-radius: 12px;
            }
            .exhibition-modal-header {
                padding: 0.75rem;
                min-height: 50px;
            }
            
            .exhibition-modal .btn-close-white {
                top: 0.5rem;
                right: 0.5rem;
                padding: 0.3rem;
            }
            
            [dir="rtl"] .exhibition-modal .btn-close-white {
                right: auto;
                left: 0.5rem;
            }
            
            /* RTL Support for Modal Header - Extra Small */
            [dir="rtl"] .exhibition-modal-header .btn-close {
                order: 1 !important;
            }
            
            [dir="rtl"] .exhibition-modal-header .modal-title-wrapper {
                order: 2 !important;
            }
            
            .exhibition-modal .modal-title {
                font-size: 1.2rem;
            }
            
                .exhibition-hero {
                padding: 0.75rem;
                margin: -0.25rem -0.25rem 0.75rem -0.25rem;
            }
            
            .hero-info-item {
                padding: 0.5rem;
            }
            
            .info-icon {
                width: 35px;
                height: 35px;
                font-size: 0.9rem;
            }
            
            .exhibition-description-section {
                padding: 0 0.75rem 1rem 0.75rem;
            }
            
            .exhibition-actions-section {
                padding: 0 0.75rem 1rem 0.75rem;
            }
            
            .section-title {
                font-size: 1rem;
            }
            
            .description-content {
                padding: 0.75rem;
            }
            
            .description-content p {
                font-size: 0.85rem;
            }
        }











        /* Responsive adjustments */
        @media (max-width: 768px) {
            .page-title {
                font-size: 2rem;
            }
            
            .search-form {
                flex-direction: column;
            }
            
            .form-control {
                min-width: 100%;
            }
            
            .exhibitions-grid {
                grid-template-columns: 1fr;
                gap: 20px;
            }
            
            .card-content {
                padding: 20px;
            }
            
                    .card-footer {
            flex-direction: column;
        }

        /* Exhibition card image styling - ensure consistent display across all languages */
        .card-image-container {
            position: relative;
            padding-top: 60%;
            overflow: hidden;
            border-radius: 16px 16px 0 0;
        }

        .card-image {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            object-position: center;
            transition: transform 0.3s ease;
        }

        .exhibition-card:hover .card-image {
            transform: scale(1.05);
        }

        /* RTL-specific fixes for exhibition images */
        html[lang="ar"] .card-image-container,
        html[lang="ku"] .card-image-container {
            position: relative;
            padding-top: 60%;
            overflow: hidden;
            border-radius: 16px 16px 0 0;
        }

        html[lang="ar"] .card-image,
        html[lang="ku"] .card-image {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            object-position: center;
            transition: transform 0.3s ease;
        }

        html[lang="ar"] .exhibition-card:hover .card-image,
        html[lang="ku"] .exhibition-card:hover .card-image {
            transform: scale(1.05);
        }

        /* Mobile navbar styling - ensure consistent display across all languages */
        .mobile-navbar {
            display: none;
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            background: linear-gradient(135deg, rgba(8, 25, 77, 0.95) 0%, rgba(26, 75, 140, 0.95) 100%);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border-top: 1px solid rgba(255, 255, 255, 0.2);
            z-index: 1000;
            padding: 0;
            box-shadow: 0 -4px 20px rgba(0, 0, 0, 0.3);
        }

        .mobile-navbar .container {
            padding: 0 10px !important;
            max-width: 100% !important;
        }

        .mobile-navbar .d-flex {
            justify-content: space-around;
            align-items: center;
            padding: 8px 0;
        }

        .mobile-nav-item {
            flex: 1 !important;
            min-width: 0 !important;
            text-align: center !important;
            padding: 10px 8px !important;
        }

        .mobile-nav-item i {
            font-size: 1.1rem;
            margin-bottom: 1px;
        }

        .mobile-nav-item span {
            font-size: 0.65rem;
            font-weight: 500;
            display: block;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        /* Allow Kurdish mobile labels to wrap like homepage (e.g., About Us) */
        html[lang="ku"] .mobile-nav-item span {
            white-space: normal !important;
            overflow: visible !important;
            text-overflow: unset !important;
            line-height: 1.1 !important;
            word-break: break-word !important;
        }

        .mobile-nav-item.active {
            color: #ffd700;
        }
    }
    </style>
</head>
<body>
    <!-- Professional Animated Background -->
    <div class="professional-bg">
        <div class="bg-element-3"></div>
    </div>
    
    <!-- Top Social Media Bar -->
    <div class="top-social-bar">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center h-100">
                <?php include 'includes/ticker_content.php'; ?>
            </div>
        </div>
    </div>

    <!-- Modern Navigation Bar - Single Line -->
    <nav class="navbar navbar-expand-lg">
        <div class="container">
            <div class="navbar-brand-container">
                <a class="navbar-brand" href="index.php">
                    <img src="loggo.png?v=<?= time() ?>" alt="Tashawan EXPO Logo" class="navbar-logo me-2">
                    Tashawan EXPO
                </a>
                <!-- Mobile-only: Language switcher beside title -->
                <div class="mobile-brand-language">
                    <div class="mobile-brand-lang-dropdown">
                        <button class="mobile-brand-lang-btn" type="button" onclick="toggleMobileBrandLangDropdown(event)">
                            <i class="bi bi-translate"></i>
                            <span class="mobile-brand-lang-text"><?= $currentLang === 'ku' ? 'ku' : ($currentLang === 'ar' ? 'ar' : 'en') ?></span>
                        </button>
                        <div class="mobile-brand-lang-menu" id="mobileBrandLangMenu">
                            <a href="?lang=ku" class="mobile-brand-lang-option <?= $currentLang === 'ku' ? 'active' : '' ?>">کوردی</a>
                            <a href="?lang=ar" class="mobile-brand-lang-option <?= $currentLang === 'ar' ? 'active' : '' ?>">العربية</a>
                            <a href="?lang=en" class="mobile-brand-lang-option <?= $currentLang === 'en' ? 'active' : '' ?>">English</a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Language Switcher -->
            <div class="navbar-language-switcher">
                <div class="navbar-lang-dropdown">
                    <button class="navbar-lang-btn" onclick="toggleNavbarLangDropdown()">
                        <i class="bi bi-translate"></i>
                        <span class="navbar-lang-text"><?= $currentLang === 'ku' ? 'ku' : ($currentLang === 'ar' ? 'ar' : 'en') ?></span>
                    </button>
                    <div class="navbar-lang-menu" id="navbarLangMenu">
                        <a href="?lang=ku" class="navbar-lang-option <?= $currentLang === 'ku' ? 'active' : '' ?>">کوردی</a>
                        <a href="?lang=ar" class="navbar-lang-option <?= $currentLang === 'ar' ? 'active' : '' ?>">العربية</a>
                        <a href="?lang=en" class="navbar-lang-option <?= $currentLang === 'en' ? 'active' : '' ?>">English</a>
                    </div>
                </div>
            </div>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">
                            <i class="bi bi-house-door me-1"></i>
                            <?= $t['home'] ?>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="about.php">
                            <i class="bi bi-info-circle me-1"></i>
                            <?= $t['about'] ?>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="exhibitions.php">
                            <i class="bi bi-calendar-event me-1"></i>
                            <?= $t['exhibitions'] ?>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="news.php">
                            <i class="bi bi-newspaper me-1"></i>
                            <?= $t['news'] ?>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="services.php">
                            <i class="bi bi-gear-wide-connected me-1"></i>
                            <?= $t['services'] ?>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="partners.php">
                            <i class="bi bi-building me-1"></i>
                            <?= $t['partners'] ?>
                        </a>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="mediaDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-images me-1"></i>
                            <?= $t['gallery'] ?>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="<?= getLanguageUrl('gallery.php') ?>">
                                <i class="bi bi-camera me-1"></i>
                                <?= $t['photos'] ?>
                            </a></li>
                            <li><a class="dropdown-item" href="<?= getLanguageUrl('videos.php') ?>">
                                <i class="bi bi-play-circle me-1"></i>
                                <?= $t['videos'] ?>
                            </a></li>
                        </ul>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="information.php">
                            <i class="bi bi-info-square me-1"></i>
                            <?= $t['information'] ?>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="contact.php">
                            <i class="bi bi-envelope me-1"></i>
                            <?= $t['contact'] ?>
                        </a>
                    </li>
                </ul>
                
                <!-- Language Switch Dropdown -->
                <div class="language-dropdown">
                    <div class="language-switch">
                        <i class="bi bi-translate"></i>
                        <?= $t['current_language'] ?>
                    </div>
                    <div class="language-dropdown-menu">
                        <a href="?lang=ku" class="language-option <?= $currentLang === 'ku' ? 'active' : '' ?>">
                            
                            کوردی
                        </a>
                        <a href="?lang=ar" class="language-option <?= $currentLang === 'ar' ? 'active' : '' ?>">
                            
                            العربية
                        </a>
                        <a href="?lang=en" class="language-option <?= $currentLang === 'en' ? 'active' : '' ?>">
                            
                            English
                        </a>
                    </div>
                </div>

            </div>
        </div>
    </nav>


    <div class="main-content">
        <!-- Page Header -->
        <div class="page-header">
            <h1><?= $t['exhibitions_title'] ?></h1>
            <p><?= $t['exhibitions_subtitle'] ?></p>
        </div>

    <!-- Filters -->
    <div class="container">
        <div class="search-filters">
            <form method="get" class="search-form">
                <select name="country" class="form-control">
                    <option value=""><?= $t['all_countries'] ?? 'Countries' ?></option>
                    <?php foreach($countries as $country): ?>
                        <option value="<?= $country['id'] ?>" <?= ($country_id == $country['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($country['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <select name="category" class="form-control">
                    <option value=""><?= $t['all_categories'] ?? 'Exhibitions' ?></option>
                    <?php foreach($categories as $category): ?>
                        <option value="<?= $category['id'] ?>" <?= ($category_id == $category['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($category['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <button type="submit" class="search-btn">
                    <i class="bi bi-funnel me-2"></i>
                    <?= $t['search_btn'] ?? 'Filter' ?>
                </button>
            </form>
        </div>

        <!-- Results Count -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="text-white">
                <?= $t['search'] ?> <?= $t['results'] ?>: 
                <span class="text-primary"><?= count($exhibitions) ?></span>
                <?= $t['exhibitions'] ?>
            </h4>
            
                            <a href="<?= getLanguageUrl('index.php') ?>" class="back-to-home">
                <i class="bi bi-arrow-left"></i>
                <?= $t['back_to_home'] ?>
            </a>
        </div>

        <!-- Exhibitions Grid -->
        <?php if(empty($exhibitions)): ?>
            <div class="no-results">
                <i class="bi bi-search"></i>
                <h3>
                    <?= $t['no_exhibitions_found'] ?>
                </h3>
                <p>
                    <?= $t['try_changing_filters'] ?>
                </p>
            </div>
        <?php else: ?>
            <div class="exhibitions-grid">
                <?php foreach($exhibitions as $exhibition): ?>
                    <?php 
                        // بەرواری دەستپێکردن
                        $startDate = new DateTime($exhibition['start_date']);
                        $startDay = $startDate->format('d');
                        $startMonth = $startDate->format('m');
                        
                        // دیاریکردنی جۆری تاگ
                        $tagClass = '';
                        switch($exhibition['category_name']) {
                            case 'Technical':
                            case 'تەکنیکی':
                            case 'تقني':
                                $tagClass = 'tag-technical';
                                break;
                            case 'Job Events':
                            case 'هەلی کار':
                            case 'فرص العمل':
                                $tagClass = 'tag-job';
                                break;
                            case 'Academy':
                            case 'ئەکادیمی':
                            case 'أكاديمي':
                                $tagClass = 'tag-academy';
                                break;
                            default:
                                $tagClass = 'tag-technical';
                        }
                        
                        // Check if exhibition is archived (expired)
                        $isArchived = false;
                        if ($exhibition['end_date']) {
                            $endDate = new DateTime($exhibition['end_date']);
                            $today = new DateTime();
                            $isArchived = $endDate < $today;
                        } else {
                            // If no end date, check if status is inactive
                            $isArchived = $exhibition['status'] === 'inactive';
                        }
                    ?>
                    <?php
                        $cardData = [
                            'title' => $exhibition['title'],
                            'description' => $exhibition['description'],
                            'venue' => $exhibition['venue'] ?: 'Online Event',
                            'country' => $exhibition['country_name'],
                            'start_date' => $startDate->format('Y-m-d'),
                            'end_date' => $exhibition['end_date'] ? (new DateTime($exhibition['end_date']))->format('Y-m-d') : null,
                            'category' => $exhibition['category_name'],
                            'website' => $exhibition['website'],
                            'language' => $currentLang
                        ];
                    ?>
                    <?php 
                        $detailUrl = 'exhibition_detail.php?id=' . urlencode($exhibition['id']) . ($currentLang === 'en' ? '' : '&lang=' . $currentLang);
                    ?>
                    <div class="exhibition-card <?= $isArchived ? 'archived' : '' ?> clickable-card" onclick="window.location.href='<?= $detailUrl ?>'">
                        <div class="card-image-container">
                            <?php if($exhibition['image']): ?>
                                <?php 
                                // Fix image path by removing ../ prefix if present
                                $image_path = $exhibition['image'];
                                if (strpos($image_path, '../') === 0) {
                                    $image_path = substr($image_path, 3);
                                }
                                ?>
                                <img src="<?= htmlspecialchars($image_path) ?>" 
                                     class="card-image" 
                                     alt="<?= htmlspecialchars($exhibition['title']) ?>"
                                     onerror="this.src='image/placeholder.jpg'">
                            <?php else: ?>
                                <img src="image/placeholder.jpg" class="card-image" alt="placeholder">
                            <?php endif; ?>
                            
                            <div class="card-date">
                                <div class="date-month"><?= $startMonth ?></div>
                                <div class="date-day"><?= $startDay ?></div>
                            </div>
                        </div>
                        
                        <div class="card-content">
                            <span class="card-tag <?= $tagClass ?>"><?= htmlspecialchars($exhibition['category_name']) ?></span>
                            <?php if ($isArchived): ?>
                                <span class="archived-tag"><?= $t['archived'] ?? 'Archived' ?></span>
                            <?php endif; ?>
                            <h3 class="card-title"><?= htmlspecialchars($exhibition['title']) ?></h3>
                            <p class="card-description"><?= htmlspecialchars(substr($exhibition['description'], 0, 120)) ?>...</p>
                                            <a href="<?= $detailUrl ?>" class="view-more-link" onclick="event.stopPropagation();">
                                <i class="bi bi-eye"></i> <?= $t['view_more'] ?? 'View More' ?>
                            </a>
                            
                            <div class="card-meta">
                                <div class="meta-item">
                                    <i class="bi bi-geo-alt"></i>
                                    <span><?= $exhibition['venue'] ? htmlspecialchars($exhibition['venue']) : 'Online Event' ?></span>
                                </div>
                                <div class="meta-item">
                                    <i class="bi bi-flag"></i>
                                    <span><?= htmlspecialchars($exhibition['country_name']) ?></span>
                                </div>
                                <div class="meta-item">
                                    <i class="bi bi-calendar-event"></i>
                                    <span><?= $startDate->format('Y-m-d') ?></span>
                                </div>
                                <?php if ($exhibition['end_date']): ?>
                                    <div class="meta-item">
                                        <i class="bi bi-calendar-check"></i>
                                        <span><?= (new DateTime($exhibition['end_date']))->format('Y-m-d') ?></span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="card-footer">
                            <?php if($exhibition['website']): ?>
                                <a href="<?= htmlspecialchars($exhibition['website']) ?>" 
                                   class="more-info-btn" 
                                   target="_blank" onclick="event.stopPropagation();">
                                    More Info
                                </a>
                            <?php endif; ?>
                            
                            <a href="https://wa.me/9647500223022?text=<?= urlencode("Exhibition Details\n‎
══════════════\n‎
📅 *Event:* " . htmlspecialchars($exhibition['title']) . "\n‎
📍 *Location:* " . htmlspecialchars($exhibition['venue'] ?: 'Online Event') . "\n‎
🌍 *Country:* " . htmlspecialchars($exhibition['country_name']) . "\n‎
▫️ *Start Date:* " . $startDate->format('Y-m-d') . "\n‎
══════════════\n‎
Tashawan Group ✨") ?>" 
                               class="whatsapp-btn" 
                               target="_blank" onclick="event.stopPropagation();">
                                <i class="bi bi-whatsapp"></i>
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
    </div>

    <!-- Exhibition Details Modal -->
    <div class="modal fade" id="exhibitionModal" tabindex="-1" aria-labelledby="exhibitionModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content exhibition-modal">
                <div class="modal-header exhibition-modal-header d-flex justify-content-between align-items-center">
                    <div class="modal-title-wrapper" style="order: 1;">
                        <h4 class="modal-title" id="exhibitionModalLabel"></h4>
                        <div class="modal-subtitle" id="modal-category"></div>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close" style="order: 2;"></button>
                </div>
                <div class="modal-body">
                    <div class="exhibition-modal-content">
                        <!-- Hero Section with Key Info -->
                        <div class="exhibition-hero">
                            <div class="hero-info-grid">
                                <div class="hero-info-item">
                                    <div class="info-icon">
                                        <i class="bi bi-geo-alt-fill"></i>
                                    </div>
                                    <div class="info-content">
                                        <span class="info-label"><?= $t['venue'] ?? 'Venue' ?></span>
                                        <span class="info-value" id="modal-venue"></span>
                                    </div>
                                </div>
                                <div class="hero-info-item">
                                    <div class="info-icon">
                                        <i class="bi bi-flag-fill"></i>
                                    </div>
                                    <div class="info-content">
                                        <span class="info-label"><?= $t['country'] ?? 'Country' ?></span>
                                        <span class="info-value" id="modal-country"></span>
                                    </div>
                                </div>
                                <div class="hero-info-item">
                                    <div class="info-icon">
                                        <i class="bi bi-calendar-event-fill"></i>
                                    </div>
                                    <div class="info-content">
                                        <span class="info-label"><?= $t['start_date'] ?? 'Start Date' ?></span>
                                        <span class="info-value" id="modal-start-date"></span>
                                    </div>
                                </div>
                                <div class="hero-info-item" id="modal-end-date-container" style="display: none;">
                                    <div class="info-icon">
                                        <i class="bi bi-calendar-check-fill"></i>
                                    </div>
                                    <div class="info-content">
                                        <span class="info-label"><?= $t['end_date'] ?? 'End Date' ?></span>
                                        <span class="info-value" id="modal-end-date"></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Description Section -->
                        <div class="exhibition-description-section">
                            <div class="section-header">
                                <h5 class="section-title">
                                    <i class="bi bi-file-text-fill me-2"></i>
                                    <?= $t['description'] ?? 'Description' ?>
                                </h5>
                            </div>
                            <div class="description-content">
                                <p id="modal-description"></p>
                            </div>
                        </div>
                        
                        <!-- Actions Section -->
                        <div class="exhibition-actions-section">
                            <div class="section-header">
                                                            <h5 class="section-title">
                                <i class="bi bi-lightning-fill me-2"></i>
                                <?= $t['quick_actions'] ?? 'Quick Actions' ?>
                            </h5>
                            </div>
                            <div class="actions-grid" id="modal-actions">
                                <!-- Actions will be populated by JavaScript -->
                            </div>
                        </div>
                    </div>
                </div>
                
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="row">
                <!-- Company Info -->
                <div class="col-lg-4 col-md-6 mb-4">
                    <div class="footer-section">
                        <h5 class="footer-title">
                            <i class="bi bi-building-fill me-2"></i>
                            Tashawan EXPO
                        </h5>
                        <p class="footer-description">
                            <?= $t['footer_description'] ?>
                        </p>
                        <div class="social-links">
                            <a href="https://www.facebook.com/share/1NXUWsAmkH/" target="_blank" class="social-link" title="Facebook">
                                <i class="bi bi-facebook"></i>
                            </a>
                            <a href="https://www.instagram.com/tashawan.group?igsh=MTJhamkxZWJlNzBlaw==" target="_blank" class="social-link" title="Instagram">
                                <i class="bi bi-instagram"></i>
                            </a>
                            <a href="https://wa.me/9647500223022" target="_blank" class="social-link" title="WhatsApp">
                                <i class="bi bi-whatsapp"></i>
                            </a>
                            <a href="https://www.youtube.com/@tashawanexpo" target="_blank" class="social-link" title="YouTube">
                                <i class="bi bi-youtube"></i>
                            </a>
                            <a href="https://www.tiktok.com/@tashawangroup?_t=ZS-8zUxI81f3Tu&_r=1" target="_blank" class="social-link" title="TikTok">
                                <i class="bi bi-tiktok"></i>
                            </a>
                        </div>

                    </div>
                </div>
                
                <!-- Quick Links -->
                <div class="col-lg-3 col-md-6 mb-4">
                    <div class="footer-section">
                        <h6 class="footer-subtitle"><?= $t['quick_links'] ?></h6>
                        <ul class="footer-links">
                            <li><a href="<?= getLanguageUrl('index.php') ?>"><i class="bi bi-house-door me-1"></i><?= $t['home'] ?></a></li>
                            <li><a href="<?= getLanguageUrl('about.php') ?>"><i class="bi bi-info-circle me-1"></i><?= $t['about'] ?></a></li>
                            <li><a href="<?= getLanguageUrl('exhibitions.php') ?>"><i class="bi bi-calendar-event me-1"></i><?= $t['exhibitions'] ?></a></li>
                            <li><a href="<?= getLanguageUrl('news.php') ?>"><i class="bi bi-newspaper me-1"></i><?= $t['news'] ?></a></li>
                            <li><a href="<?= getLanguageUrl('services.php') ?>"><i class="bi bi-gear-wide-connected me-1"></i><?= $t['services'] ?></a></li>
                            <li><a href="<?= getLanguageUrl('partners.php') ?>"><i class="bi bi-building me-1"></i><?= $t['partners'] ?></a></li>
                            <li><a href="<?= getLanguageUrl('gallery.php') ?>"><i class="bi bi-images me-1"></i><?= $t['gallery'] ?></a></li>
                            <li><a href="<?= getLanguageUrl('information.php') ?>"><i class="bi bi-info-square me-1"></i><?= $t['information'] ?></a></li>
                            <li><a href="<?= getLanguageUrl('contact.php') ?>"><i class="bi bi-envelope me-1"></i><?= $t['contact'] ?></a></li>
                        </ul>
                    </div>
                </div>
                

                
                <!-- Contact Info -->
                <div class="col-lg-4 col-md-6 mb-4">
                    <div class="footer-section">
                        <h6 class="footer-subtitle"><?= $t['contact_us'] ?></h6>
                        <div class="contact-info">
                            <div class="contact-item">
                                <i class="bi bi-geo-alt-fill"></i>
                                <a href="https://www.google.com/maps/search/?api=1&query=Erbil%20One%20Tower%20Zanyari" target="_blank" rel="noopener" style="color: inherit; text-decoration: none;">
                                    <?= $t['address_text'] ?>
                                </a>
                            </div>
                            <div class="contact-item">
                                <i class="bi bi-telephone-fill"></i>
                                <div class="phone-numbers" style="direction: ltr !important; text-align: left !important; unicode-bidi: bidi-override !important;">
                                    <div style="direction: ltr !important; text-align: left !important; unicode-bidi: bidi-override !important;">+964 750 022 3022</div>
                                    <div style="direction: ltr !important; text-align: left !important; unicode-bidi: bidi-override !important;">+964 776 078 3435</div>
                                </div>
                            </div>
                            <div class="contact-item">
                                <i class="bi bi-envelope-fill"></i>
                                <a href="mailto:info@tashawan.com">info@tashawan.com</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            

            
            <!-- Bottom Footer -->
            <div class="row mt-4">
                <div class="col-12">
                    <div class="bottom-footer">
                        <div class="row align-items-center">
                            <div class="col-lg-6">
                                <p class="copyright-text">
                                © 2025 <a href="https://www.brezzo.co" target="_blank" style="color: #00d4ff; text-decoration: none; font-weight: 600; transition: all 0.3s ease;" onmouseover="this.style.color='#ff6b35'; this.style.textShadow='0 0 8px rgba(255,107,53,0.5)'" onmouseout="this.style.color='#00d4ff'; this.style.textShadow='none'">Brezzo</a>. All rights reserved.
                                </p>
                            </div>

                        </div>
                    </div>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Language Dropdown JS -->
    <script src="assets/js/language-dropdown.js"></script>
    
    <script>
        // Enhanced Mobile navbar toggle functionality
        document.addEventListener('DOMContentLoaded', function() {
            const navbarToggler = document.querySelector('.navbar-toggler');
            const navbarCollapse = document.querySelector('.navbar-collapse');
            
            if (navbarToggler && navbarCollapse) {
                // Prevent Bootstrap from interfering with our custom mobile menu
                navbarToggler.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    
                    const isCurrentlyOpen = navbarCollapse.classList.contains('show');
                    
                    if (isCurrentlyOpen) {
                        // Close menu
                        navbarCollapse.classList.remove('show');
                        this.setAttribute('aria-expanded', 'false');
                        // Add a small delay to ensure smooth animation
                        setTimeout(() => {
                            navbarCollapse.style.maxHeight = '0';
                        }, 10);
                    } else {
                        // Open menu
                        navbarCollapse.classList.add('show');
                        this.setAttribute('aria-expanded', 'true');
                        navbarCollapse.style.maxHeight = '600px';
                    }
                });
                
                // Close mobile menu when clicking outside
                document.addEventListener('click', function(event) {
                    if (!navbarToggler.contains(event.target) && !navbarCollapse.contains(event.target)) {
                        navbarCollapse.classList.remove('show');
                        navbarToggler.setAttribute('aria-expanded', 'false');
                        navbarCollapse.style.maxHeight = '0';
                    }
                });
                
                // Close mobile menu when clicking on a link
                const navLinks = navbarCollapse.querySelectorAll('.nav-link');
                navLinks.forEach(link => {
                    link.addEventListener('click', function() {
                        navbarCollapse.classList.remove('show');
                        navbarToggler.setAttribute('aria-expanded', 'false');
                        navbarCollapse.style.maxHeight = '0';
                    });
                });
                
                // Ensure mobile menu is properly initialized
                navbarCollapse.style.maxHeight = '0';
                navbarCollapse.classList.remove('show');
            }
        });

        // Navbar scroll effect
        window.addEventListener('scroll', function() {
            const navbar = document.querySelector('.navbar');
            if (window.scrollY > 50) {
                navbar.classList.add('scrolled');
            } else {
                navbar.classList.remove('scrolled');
            }
        });

        // Enhanced scroll animations for all elements
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver(function(entries) {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                    
                    // Add fade-in class for additional animations
                    if (entry.target.classList.contains('fade-in')) {
                        entry.target.classList.add('visible');
                    }
                }
            });
        }, observerOptions);

        // Observe all animated elements
        document.querySelectorAll('.card, .partner-item, .content-section, .section, .fade-in, .exhibition-item').forEach(element => {
            element.style.opacity = '0';
            element.style.transform = 'translateY(30px)';
            element.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
            observer.observe(element);
        });

        // Enhanced hover effects for all interactive elements
        document.querySelectorAll('.card, .partner-item, .content-section, .exhibition-item').forEach(element => {
            element.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-8px) scale(1.02)';
            });
            
            element.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0) scale(1)';
            });
        });

        // Add loading animation class
        document.body.classList.add('loaded');

        // Exhibition Modal Function
        function openExhibitionModal(exhibitionData) {
            // Populate modal content
            document.getElementById('exhibitionModalLabel').textContent = exhibitionData.title;
            document.getElementById('modal-category').textContent = exhibitionData.category;
            document.getElementById('modal-venue').textContent = exhibitionData.venue;
            document.getElementById('modal-country').textContent = exhibitionData.country;
            document.getElementById('modal-start-date').textContent = exhibitionData.start_date;
            // Safely render description with line breaks
            const descriptionElement = document.getElementById('modal-description');
            const rawDescription = exhibitionData.description || '';
            const escapedWithBreaks = rawDescription
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/\n/g, '<br>');
            descriptionElement.innerHTML = escapedWithBreaks;
            
            // Handle end date (show/hide container based on availability)
            const endDateContainer = document.getElementById('modal-end-date-container');
            const endDateValue = document.getElementById('modal-end-date');
            
            if (exhibitionData.end_date) {
                endDateContainer.style.display = 'flex';
                endDateValue.textContent = exhibitionData.end_date;
            } else {
                endDateContainer.style.display = 'none';
            }
            
            // Populate actions
            const actionsContainer = document.getElementById('modal-actions');
            actionsContainer.innerHTML = '';
            
            // Website button if available
            if (exhibitionData.website) {
                const websiteBtn = document.createElement('a');
                websiteBtn.href = exhibitionData.website;
                websiteBtn.target = '_blank';
                websiteBtn.className = 'modal-action-btn primary';
                websiteBtn.innerHTML = '<i class="bi bi-globe"></i> ' + (exhibitionData.language === 'ku' ? 'سەردانی وێبسایت' : exhibitionData.language === 'ar' ? 'زيارة الموقع' : 'Visit Website');
                actionsContainer.appendChild(websiteBtn);
            }
            
            // WhatsApp button
            const whatsappBtn = document.createElement('a');
            whatsappBtn.href = `https://wa.me/9647500223022?text=${encodeURIComponent(
                `Exhibition Details\n══════════════\n📅 *Event:* ${exhibitionData.title}\n📍 *Location:* ${exhibitionData.venue}\n🌍 *Country:* ${exhibitionData.country}\n▫️ *Start Date:* ${exhibitionData.start_date}${exhibitionData.end_date ? `\n▫️ *End Date:* ${exhibitionData.end_date}` : ''}\n══════════════\nTashawan Group ✨`
            )}`;
            whatsappBtn.target = '_blank';
            whatsappBtn.className = 'modal-action-btn whatsapp';
            whatsappBtn.innerHTML = '<i class="bi bi-whatsapp"></i> ' + (exhibitionData.language === 'ku' ? 'پەیوەندی لەڕێگەی واتساپ' : exhibitionData.language === 'ar' ? 'التواصل عبر واتساب' : 'Contact via WhatsApp');
            actionsContainer.appendChild(whatsappBtn);
            
            // Show modal
            const modal = new bootstrap.Modal(document.getElementById('exhibitionModal'));
            modal.show();
        }

        // Mobile Menu JavaScript
        function toggleMobileMenu() {
            const overlay = document.getElementById('mobileOverlay');
            if (overlay.classList.contains('show')) {
                overlay.classList.remove('show');
            } else {
                overlay.classList.add('show');
            }
        }

        // Close mobile menu when clicking outside
        document.addEventListener('click', function(event) {
            const overlay = document.getElementById('mobileOverlay');
            const moreBtn = document.querySelector('.mobile-nav-item[onclick="toggleMobileMenu()"]');
            
            if (overlay.classList.contains('show') && 
                !overlay.contains(event.target) && 
                !moreBtn.contains(event.target)) {
                overlay.classList.remove('show');
            }
        });

        // Close mobile menu when pressing escape key
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                const overlay = document.getElementById('mobileOverlay');
                overlay.classList.remove('show');
            }
        });

        // Top navbar scroll hide/show functionality
        let lastScrollTop = 0;
        let ticking = false;
        
        function updateTopNavbarVisibility() {
            const topNavbar = document.querySelector('.navbar');
            if (!topNavbar) return;
            
            const scrollTop = window.pageYOffset || document.documentElement.scrollTop;
            
            // Only apply on mobile screens
            if (window.innerWidth <= 991) {
                if (scrollTop > lastScrollTop && scrollTop > 100) {
                    // Scrolling down and past 100px - hide navbar
                    topNavbar.classList.add('hidden');
                } else if (scrollTop < lastScrollTop || scrollTop <= 100) {
                    // Scrolling up or near top - show navbar
                    topNavbar.classList.remove('hidden');
                }
            } else {
                // On desktop, ensure navbar is visible
                topNavbar.classList.remove('hidden');
            }
            
            lastScrollTop = scrollTop;
            ticking = false;
        }
        
        function requestTick() {
            if (!ticking) {
                requestAnimationFrame(updateTopNavbarVisibility);
                ticking = true;
            }
        }
        
        // Listen for scroll events
        window.addEventListener('scroll', requestTick, { passive: true });
        
        // Listen for resize events to handle orientation changes
        window.addEventListener('resize', function() {
            const topNavbar = document.querySelector('.navbar');
            if (topNavbar && window.innerWidth > 991) {
                topNavbar.classList.remove('hidden');
            }
        });

        // Language Switcher Functions
        function toggleNavbarLangDropdown() {
            const menu = document.getElementById('navbarLangMenu');
            if (menu.classList.contains('show')) {
                menu.classList.remove('show');
            } else {
                menu.classList.add('show');
            }
        }

        // Close navbar language dropdown when clicking outside
        document.addEventListener('click', function(event) {
            const navbarLangMenu = document.getElementById('navbarLangMenu');
            const navbarLangBtn = document.querySelector('.navbar-lang-btn');
            
            if (navbarLangMenu && navbarLangMenu.classList.contains('show') && 
                !navbarLangMenu.contains(event.target) && 
                !navbarLangBtn.contains(event.target)) {
                navbarLangMenu.classList.remove('show');
            }
        });
    </script>

    <!-- Mobile Navigation -->
    <div class="mobile-navbar">
        <div class="container">
            <a href="<?= getLanguageUrl('index.php') ?>" class="mobile-nav-item <?= basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : '' ?>">
                <i class="bi bi-house-door"></i>
                <span><?= $t['home'] ?></span>
            </a>
            <a href="<?= getLanguageUrl('about.php') ?>" class="mobile-nav-item <?= basename($_SERVER['PHP_SELF']) == 'about.php' ? 'active' : '' ?>">
                <i class="bi bi-info-circle"></i>
                <span><?= $t['about'] ?></span>
            </a>
            <a href="<?= getLanguageUrl('exhibitions.php') ?>" class="mobile-nav-item <?= basename($_SERVER['PHP_SELF']) == 'exhibitions.php' ? 'active' : '' ?>">
                <i class="bi bi-calendar-event"></i>
                <span><?= $t['exhibitions'] ?></span>
            </a>
            <a href="<?= getLanguageUrl('news.php') ?>" class="mobile-nav-item <?= basename($_SERVER['PHP_SELF']) == 'news.php' ? 'active' : '' ?>">
                <i class="bi bi-newspaper"></i>
                <span><?= $t['news'] ?></span>
            </a>
            <a href="#" class="mobile-nav-item" onclick="toggleMobileMenu()">
                <i class="bi bi-list"></i>
                <span>More</span>
            </a>
        </div>
    </div>

    <!-- Mobile Overlay Menu -->
    <div class="mobile-overlay" id="mobileOverlay">
        <div class="mobile-overlay-close" onclick="toggleMobileMenu()">
            <i class="bi bi-x"></i>
        </div>
        <div class="mobile-overlay-content">
            <h3>Menu</h3>
            <div class="mobile-overlay-nav">
                <a href="<?= getLanguageUrl('services.php') ?>">
                    <i class="bi bi-gear-wide-connected"></i>
                    <?= $t['services'] ?>
                </a>
                <a href="<?= getLanguageUrl('partners.php') ?>">
                    <i class="bi bi-building"></i>
                    <?= $t['partners'] ?>
                </a>
                <a href="<?= getLanguageUrl('gallery.php') ?>">
                    <i class="bi bi-camera"></i>
                    <?= $t['photos'] ?>
                </a>
                <a href="<?= getLanguageUrl('videos.php') ?>">
                    <i class="bi bi-play-circle"></i>
                    <?= $t['videos'] ?>
                </a>
                <a href="<?= getLanguageUrl('information.php') ?>">
                    <i class="bi bi-info-square"></i>
                    <?= $t['information'] ?>
                </a>
                <a href="<?= getLanguageUrl('contact.php') ?>">
                    <i class="bi bi-envelope"></i>
                    <?= $t['contact'] ?>
                </a>
            </div>
            <div class="mobile-overlay-bottom">
                <div class="language-switch-container">
                    <a href="?lang=ku" class="language-option <?= $currentLang === 'ku' ? 'active' : '' ?>">
                        <i class="bi bi-translate"></i>
                        کوردی
                    </a>
                    <a href="?lang=ar" class="language-option <?= $currentLang === 'ar' ? 'active' : '' ?>">
                        <i class="bi bi-translate"></i>
                        العربية
                    </a>
                    <a href="?lang=en" class="language-option <?= $currentLang === 'en' ? 'active' : '' ?>">
                        <i class="bi bi-translate"></i>
                        English
                    </a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
