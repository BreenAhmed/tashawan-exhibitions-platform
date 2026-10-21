<?php
// Language switching functionality
require_once 'includes/languages.php';
require_once 'includes/config.php';

$currentLang = getCurrentLanguage();
$t = getTranslations($currentLang);
$dir = getLanguageDirection($currentLang);

// Fetch news from database
try {
    $news_query = "SELECT * FROM news WHERE status = 'published' ORDER BY created_at DESC";
    $news_stmt = $pdo->prepare($news_query);
    $news_stmt->execute();
    $news_items = $news_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get unique categories for filtering
    $categories_query = "SELECT DISTINCT category FROM news WHERE status = 'published' AND category IS NOT NULL ORDER BY category";
    $categories_stmt = $pdo->prepare($categories_query);
    $categories_stmt->execute();
    $news_categories = $categories_stmt->fetchAll(PDO::FETCH_COLUMN);
    
} catch (PDOException $e) {
    $news_items = [];
    $news_categories = [];
    error_log("News database error: " . $e->getMessage());
}

// Function to get localized content
function getLocalizedContent($item, $field, $currentLang) {
    $lang_field = $field . '_' . $currentLang;
    return !empty($item[$lang_field]) ? $item[$lang_field] : $item[$field . '_ku'];
}

// Function to format date
function formatDate($date_string, $currentLang) {
    $date = new DateTime($date_string);
    $formats = [
        'ku' => 'd/m/Y',
        'ar' => 'd/m/Y',
        'en' => 'M d, Y'
    ];
    return $date->format($formats[$currentLang] ?? 'd/m/Y');
}
?>

<!DOCTYPE html>
<html lang="<?= $currentLang ?>" dir="<?= $dir ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $t['news_title'] ?> - Tashawan EXPO</title>
    <link rel="icon" type="image/png" href="loggoo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="assets/css/navbar.css?v=<?= time() ?>" rel="stylesheet">
    <link href="assets/css/professional-bg.css" rel="stylesheet">
    <link href="assets/css/beautiful-theme.css" rel="stylesheet">
    <link href="includes/ticker_styles.css?v=20251009" rel="stylesheet">
    <style>
        /* Footer contact email: remove underline and match footer text color */
        .footer .contact-item a { text-decoration: none; color: rgba(255, 255, 255, 0.8); }
        .footer .contact-item a:hover { color: white; }
    </style>
    <style>
        /* Mobile navbar - only show on mobile screens */
        @media (max-width: 991px) {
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
        }
        
        /* Hide mobile navbar on desktop */
        @media (min-width: 992px) {
            .mobile-navbar {
                display: none !important;
            }
        }
        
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
            position: fixed !important;
            top: 0 !important;
            left: 0 !important;
            right: 0 !important;
            bottom: 0 !important;
            background: rgba(0, 0, 0, 0.8) !important;
            backdrop-filter: blur(10px) !important;
            -webkit-backdrop-filter: blur(10px) !important;
            z-index: 9999 !important;
            display: none !important;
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
        
        .mobile-overlay-nav a {
            color: white !important;
            text-decoration: none !important;
            font-size: 0.8rem !important;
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
        
        .mobile-overlay-nav a:hover {
            background: rgba(255, 255, 255, 0.2) !important;
            transform: translateY(-3px) !important;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.3) !important;
            border-color: rgba(255, 255, 255, 0.4) !important;
        }
        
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
            justify-content: center !important;
            align-items: center !important;
            flex-wrap: nowrap !important;
        }
        
        .language-option {
            color: white !important;
            text-decoration: none !important;
            padding: 0.4rem 0.8rem !important;
            border-radius: 18px !important;
            background: rgba(255, 255, 255, 0.1) !important;
            transition: all 0.3s ease !important;
            display: flex !important;
            align-items: center !important;
            gap: 0.3rem !important;
            font-size: 0.75rem !important;
            border: 1px solid rgba(255, 255, 255, 0.2) !important;
            white-space: nowrap !important;
            flex-shrink: 0 !important;
        }
        
        .language-option.active {
            background: rgba(255, 255, 255, 0.3) !important;
            border-color: rgba(255, 255, 255, 0.5) !important;
            transform: scale(1.05) !important;
        }
        
        .language-option:hover {
            background: rgba(255, 255, 255, 0.2) !important;
            transform: translateY(-2px) !important;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2) !important;
        }
        
        /* Responsive improvements for mobile overlay */
        @media (max-width: 480px) {
            .mobile-overlay-nav {
                gap: 0.4rem !important;
                max-width: 280px !important;
            }
            
            .mobile-overlay-nav a {
                font-size: 0.75rem !important;
                padding: 0.7rem 0.8rem !important;
                min-height: 45px !important;
                gap: 0.6rem !important;
            }
            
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
        
        /* Center all navbar items for Kurdish view */
        html[lang="ku"] .navbar .container {
            justify-content: center !important;
            align-items: center !important;
        }
        
        html[lang="ku"] .navbar .navbar-brand {
            margin-right: 2rem !important;
        }
        
        html[lang="ku"] .navbar .navbar-nav {
            margin: 0 2rem !important;
        }
        
        html[lang="ku"] .navbar .language-dropdown {
            margin-left: 2rem !important;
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
    </style>
    <style>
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
            --card-radius: 12px;
            --card-shadow: 0 2px 4px rgba(0,0,0,0.1);
            --font-primary: 'Rabar', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        }

        body {
            background-color: var(--primary-color);
            font-family: var(--font-primary);
        }

        }

        /* Main Content Styles */
        .main-content {
            padding-top: 20px;
            min-height: 100vh;
        }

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

        /* Search and Filter Section */
        .search-filter-section {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(20px);
            border-radius: 16px;
            padding: 2rem;
            margin-bottom: 3rem;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .search-box {
            position: relative;
            margin-bottom: 1.5rem;
        }

        .search-box input {
            width: 100%;
            padding: 1rem 1rem 1rem 3rem;
            border: none;
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.15);
            color: white;
            font-size: 1.1rem;
            backdrop-filter: blur(10px);
        }

        .search-box input::placeholder {
            color: rgba(255, 255, 255, 0.7);
        }

        .search-box i {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: rgba(255, 255, 255, 0.7);
            font-size: 1.2rem;
        }

        .filter-buttons {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
            justify-content: center;
        }

        .filter-btn {
            padding: 0.75rem 1.5rem;
            border: 2px solid rgba(255, 255, 255, 0.3);
            background: rgba(255, 255, 255, 0.1);
            color: white;
            border-radius: 25px;
            text-decoration: none;
            transition: all 0.3s ease;
            font-weight: 500;
        }

        .filter-btn:hover,
        .filter-btn.active {
            background: rgba(255, 255, 255, 0.2);
            border-color: rgba(255, 255, 255, 0.5);
            color: white;
            transform: translateY(-2px);
        }

        /* News Grid */
        .news-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 2rem;
            margin-bottom: 3rem;
        }

        .news-card {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(20px);
            border-radius: 16px;
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, 0.2);
            transition: all 0.3s ease;
        }

        .news-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.2);
            border-color: rgba(255, 255, 255, 0.4);
        }

        .news-image {
            width: 100%;
            height: 200px;
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.1), rgba(255, 255, 255, 0.05));
            display: flex;
            align-items: center;
            justify-content: center;
            color: rgba(255, 255, 255, 0.7);
            font-size: 3rem;
        }

        .news-content {
            padding: 1.5rem;
        }

        .news-category {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            background: rgba(255, 255, 255, 0.2);
            color: white;
            border-radius: 15px;
            font-size: 0.85rem;
            font-weight: 500;
            margin-bottom: 1rem;
        }

        .news-title {
            color: white;
            font-size: 1.3rem;
            font-weight: 600;
            margin-bottom: 1rem;
            line-height: 1.4;
        }

        .news-excerpt {
            color: rgba(255, 255, 255, 0.8);
            margin-bottom: 1.5rem;
            line-height: 1.6;
        }

        .news-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            color: rgba(255, 255, 255, 0.7);
            font-size: 0.9rem;
        }

        .read-more-btn {
            padding: 0.5rem 1rem;
            background: rgba(255, 255, 255, 0.2);
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.3s ease;
            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        .read-more-btn:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: translateY(-2px);
        }

        .featured-badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            background: linear-gradient(135deg, #ffd700, #ffed4e);
            color: #000;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: bold;
            margin-left: 0.5rem;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }

        .news-author {
            display: flex;
            align-items: center;
            color: rgba(255, 255, 255, 0.7);
            font-size: 0.85rem;
        }

                .no-news-message {
            padding: 3rem;
            text-align: center;
        }
            transform: translateY(-2px);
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
            
            .news-grid {
                grid-template-columns: 1fr;
            }
            
            .filter-buttons {
                flex-direction: column;
                align-items: center;
            }
        }

        /* Kurdish language specific RTL support */

        /* Ensure Kurdish navbar items flow right to left */

    </style>
</head>
<body dir="<?= $dir ?>">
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
                        <a class="nav-link" href="exhibitions.php">
                            <i class="bi bi-calendar-event me-1"></i>
                            <?= $t['exhibitions'] ?>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="news.php">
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
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="container">
            <!-- Page Header -->
            <div class="page-header">
                <h1><?= $t['news_title'] ?></h1>
                <p><?= $t['news_subtitle'] ?></p>
            </div>

            <!-- Search and Filter Section -->
            <div class="search-filter-section">
                <div class="search-box">
                    <i class="bi bi-search"></i>
                    <input type="text" placeholder="<?= $t['search_news_placeholder'] ?>" id="searchInput">
                </div>
                
                <div class="filter-buttons">
                    <a href="#" class="filter-btn active" data-filter="all"><?= $t['filter_all_news'] ?></a>
                    <?php foreach ($news_categories as $category): ?>
                        <a href="#" class="filter-btn" data-filter="<?= htmlspecialchars($category) ?>"><?= htmlspecialchars($category) ?></a>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- News Grid -->
            <div class="news-grid" id="newsGrid">
                <?php if (empty($news_items)): ?>
                    <!-- No News Available -->
                    <div class="col-12 text-center">
                        <div class="no-news-message">
                            <i class="bi bi-newspaper" style="font-size: 4rem; color: rgba(255, 255, 255, 0.5); margin-bottom: 1rem;"></i>
                            <h3 style="color: rgba(255, 255, 255, 0.8);"><?= $t['no_news_available'] ?? 'No news available at the moment' ?></h3>
                            <p style="color: rgba(255, 255, 255, 0.6);"><?= $t['check_back_later'] ?? 'Please check back later for updates' ?></p>
                        </div>
                    </div>
                <?php else: ?>
                    <?php foreach ($news_items as $news): ?>
                        <div class="news-card clickable-card" data-category="<?= htmlspecialchars($news['category']) ?>" onclick="window.location.href='news_detail.php?id=<?= $news['id'] ?>'">
                            <div class="news-image">
                                <?php if (!empty($news['image'])): ?>
                                    <?php 
                                    // Fix image path: if it starts with ../, replace with just the uploads part
                                    $image_path = $news['image'];
                                    if (strpos($image_path, '../uploads/') === 0) {
                                        $image_path = 'uploads/' . substr($image_path, 11); // Remove '../uploads/' and add 'uploads/'
                                    }
                                    ?>
                                    <img src="<?= htmlspecialchars($image_path) ?>" alt="<?= htmlspecialchars(getLocalizedContent($news, 'title', $currentLang)) ?>" style="width: 100%; height: 100%; object-fit: cover;">
                                <?php else: ?>
                                    <!-- Default news image placeholder -->
                                    <div style="width: 100%; height: 100%; background: linear-gradient(135deg, #08194D 0%, #1a4b8c 100%); display: flex; align-items: center; justify-content: center; color: white;">
                                        <i class="bi bi-newspaper" style="font-size: 2rem; opacity: 0.7;"></i>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="news-content">
                                <span class="news-category"><?= htmlspecialchars($news['category']) ?></span>
                                <?php if ($news['featured']): ?>
                                    <span class="featured-badge">⭐ <?= $t['featured'] ?? 'Featured' ?></span>
                                <?php endif; ?>
                                <h3 class="news-title"><?= htmlspecialchars(getLocalizedContent($news, 'title', $currentLang)) ?></h3>
                                <?php if (!empty($news['link_url'])): ?>
                                    <div class="news-link mb-2">
                                        <a href="<?= htmlspecialchars($news['link_url']) ?>" target="_blank" class="btn btn-outline-primary btn-sm" onclick="event.stopPropagation();">
                                            <i class="bi bi-link-45deg me-1"></i>
                                            <?= $t['external_link'] ?? 'External Link' ?>
                                        </a>
                                    </div>
                                <?php endif; ?>
                                <p class="news-excerpt">
                                    <?= htmlspecialchars(getLocalizedContent($news, 'summary', $currentLang)) ?>
                                </p>
                                <div class="news-meta">
                                    <span><?= $t['published_on'] ?? 'Published on' ?>: <?= formatDate($news['created_at'], $currentLang) ?></span>
                                    <?php if (!empty($news['author'])): ?>
                                        <span class="news-author">
                                            <i class="bi bi-person me-1"></i>
                                            <?= htmlspecialchars($news['author']) ?>
                                        </span>
                                    <?php endif; ?>
                                    <a href="news_detail.php?id=<?= $news['id'] ?>" class="read-more-btn" onclick="event.stopPropagation();"><?= $t['read_more'] ?? 'Read More' ?></a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="row">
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
                        </div>                        </p>
                    </div>
                </div>
                
                <!-- Quick Links -->
                <div class="col-lg-3 col-md-6 mb-4">
                    <div class="footer-section">
                        <h6 class="footer-subtitle"><?= $t['quick_links'] ?></h6>
                        <ul class="footer-links">
                            <li><a href="index.php"><i class="bi bi-house-door me-1"></i><?= $t['home'] ?></a></li>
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

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Language Dropdown JS -->
    <script src="assets/js/language-dropdown.js"></script>
    
    <script>
        // Navbar scroll effect
        window.addEventListener('scroll', function() {
            const navbar = document.querySelector('.navbar');
            if (window.scrollY > 50) {
                navbar.classList.add('scrolled');
            } else {
                navbar.classList.remove('scrolled');
            }
        });

        // Search functionality
        document.getElementById('searchInput').addEventListener('input', function(e) {
            const searchTerm = e.target.value.toLowerCase();
            const newsCards = document.querySelectorAll('.news-card');
            
            newsCards.forEach(card => {
                const title = card.querySelector('.news-title').textContent.toLowerCase();
                const excerpt = card.querySelector('.news-excerpt').textContent.toLowerCase();
                
                if (title.includes(searchTerm) || excerpt.includes(searchTerm)) {
                    card.style.display = 'block';
                } else {
                    card.style.display = 'none';
                }
            });
        });

        // Filter functionality
        document.querySelectorAll('.filter-btn').forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                
                // Remove active class from all buttons
                document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
                
                // Add active class to clicked button
                this.classList.add('active');
                
                const filter = this.getAttribute('data-filter');
                const newsCards = document.querySelectorAll('.news-card');
                
                newsCards.forEach(card => {
                    if (filter === 'all' || card.getAttribute('data-category') === filter) {
                        card.style.display = 'block';
                    } else {
                        card.style.display = 'none';
                    }
                });
            });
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
        document.querySelectorAll('.card, .partner-item, .content-section, .section, .fade-in, .news-card, .news-item').forEach(element => {
            element.style.opacity = '0';
            element.style.transform = 'translateY(30px)';
            element.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
            observer.observe(element);
        });

        // Enhanced hover effects for all interactive elements
        document.querySelectorAll('.card, .partner-item, .content-section, .news-card, .news-item').forEach(element => {
            element.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-8px) scale(1.02)';
            });
            
            element.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0) scale(1)';
            });
        });

        // Add loading animation class
        document.body.classList.add('loaded');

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
</body>
</html>
