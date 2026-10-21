<?php
// Language switching functionality
require_once 'includes/languages.php';
require_once 'includes/config.php';

$currentLang = getCurrentLanguage();
$t = getTranslations($currentLang);
$dir = getLanguageDirection($currentLang);

// Fetch partners from database
try {
    $partners_query = "SELECT * FROM partners WHERE status = 'active' ORDER BY sort_order ASC, created_at DESC";
    $partners_stmt = $pdo->prepare($partners_query);
    $partners_stmt->execute();
    $partners_items = $partners_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get unique categories for filtering
    $categories_query = "SELECT DISTINCT category FROM partners WHERE status = 'active' AND category IS NOT NULL ORDER BY category";
    $categories_stmt = $pdo->prepare($categories_query);
    $categories_stmt->execute();
    $partners_categories = $categories_stmt->fetchAll(PDO::FETCH_COLUMN);
    
} catch (PDOException $e) {
    $partners_items = [];
    $partners_categories = [];
    error_log("Partners database error: " . $e->getMessage());
}

// Function to get localized content
function getLocalizedContent($item, $field, $currentLang) {
    $lang_field = $field . '_' . $currentLang;
    return !empty($item[$lang_field]) ? $item[$lang_field] : $item[$field . '_ku'];
}

// Function to parse tags string into array
function parseTags($tags_string) {
    if (empty($tags_string)) return [];
    return explode(',', $tags_string);
}

// Function to parse achievements string into array
function parseAchievements($achievements_string) {
    if (empty($achievements_string)) return [];
    return explode(',', $achievements_string);
}

// Function to get partnership type color
function getPartnershipTypeColor($type) {
    switch ($type) {
        case 'strategic': return 'danger';
        case 'gold': return 'warning';
        case 'silver': return 'secondary';
        case 'bronze': return 'dark';
        case 'associate': return 'info';
        default: return 'primary';
    }
}
?>

<!DOCTYPE html>
<html lang="<?= $currentLang ?>" dir="<?= $dir ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $t['partners_title'] ?> - Tashawan EXPO</title>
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
        
        body {
            font-family: var(--font-primary);
        }

        /* Main Content Styles */
        .main-content {
            padding-top: 40px;
            min-height: 100vh;
            position: relative;
            z-index: 1;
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

        /* Partners Section */
        .partners-section {
            background: rgba(255, 255, 255, 0.05);
            border-radius: var(--card-radius);
            padding: 3rem;
            margin-bottom: 3rem;
            border: 1px solid rgba(255, 255, 255, 0.1);
            animation: fadeInUp 0.8s ease-out both;
            text-align: center;
        }

        @keyframes fadeInUp {
            from { transform: translateY(30px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }

        .section-header {
            text-align: center;
            margin-bottom: 3rem;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            width: 100%;
        }

        .section-title {
            color: white;
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 1rem;
            background: linear-gradient(135deg, #ffffff, #00d4ff);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            text-align: center;
            width: 100%;
            display: block;
        }

        .section-subtitle {
            color: rgba(255, 255, 255, 0.8);
            font-size: 1.2rem;
            max-width: 600px;
            margin: 0 auto;
            text-align: center;
            width: 100%;
            display: block;
        }

        /* Partners Grid */
        .partners-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
            margin-top: 3rem;
            justify-items: center;
            align-items: start;
            justify-content: center;
        }

        .partner-item {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(15px);
            border-radius: 12px;
            padding: 2rem;
            text-align: center;
            border: 1px solid rgba(255, 255, 255, 0.2);
            transition: all 0.3s ease;
            animation: fadeInUp 0.8s ease-out both;
            width: 100%;
            max-width: 300px;
            position: relative;
            margin: 0 auto;
        }

        .partner-item:nth-child(1) { animation-delay: 0.1s; }
        .partner-item:nth-child(2) { animation-delay: 0.2s; }
        .partner-item:nth-child(3) { animation-delay: 0.3s; }
        .partner-item:nth-child(4) { animation-delay: 0.4s; }
        .partner-item:nth-child(5) { animation-delay: 0.5s; }
        .partner-item:nth-child(6) { animation-delay: 0.6s; }
        .partner-item:nth-child(7) { animation-delay: 0.7s; }
        .partner-item:nth-child(8) { animation-delay: 0.8s; }
        .partner-item:nth-child(9) { animation-delay: 0.9s; }

        .partner-item:hover {
            transform: translateY(-5px);
            background: rgba(255, 255, 255, 0.15);
            border-color: rgba(255, 255, 255, 0.4);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.2);
        }

        .partner-logo {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.2), rgba(255, 255, 255, 0.1));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            font-size: 2rem;
            color: rgba(255, 255, 255, 0.8);
            transition: all 0.3s ease;
            position: relative;
        }

        .partner-item:hover .partner-logo {
            transform: scale(1.1);
            background: linear-gradient(135deg, rgba(0, 212, 255, 0.3), rgba(255, 255, 255, 0.2));
        }

        .partner-name {
            color: white;
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
        }

        .partner-category {
            color: rgba(255, 255, 255, 0.6);
            font-size: 0.9rem;
            font-style: italic;
        }
        
        .partner-description {
            color: rgba(255, 255, 255, 0.8);
            font-size: 0.85rem;
            margin: 0.5rem 0;
            line-height: 1.4;
        }
        
        .partner-meta {
            margin: 0.5rem 0;
        }
        
        .partnership-type-badge {
            font-size: 0.75rem;
            padding: 0.25rem 0.5rem;
            border-radius: 12px;
            font-weight: 500;
        }
        
        .partner-website {
            color: #00d4ff;
            text-decoration: none;
            font-size: 0.8rem;
            transition: color 0.3s ease;
        }
        
        .partner-website:hover {
            color: #ffffff;
            text-decoration: underline;
        }
        
        .partner-tags {
            margin: 0.5rem 0;
            display: flex;
            flex-wrap: wrap;
            gap: 0.25rem;
        }
        
        .tag {
            display: inline-block;
            padding: 0.2rem 0.5rem;
            background: rgba(255, 255, 255, 0.1);
            color: rgba(255, 255, 255, 0.8);
            border-radius: 10px;
            font-size: 0.75rem;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        .partner-achievements {
            margin: 0.5rem 0;
        }
        
        .achievements-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        
        .achievements-list li {
            background: rgba(0, 212, 255, 0.1);
            color: #00d4ff;
            padding: 0.2rem 0.5rem;
            border-radius: 8px;
            font-size: 0.75rem;
            margin-bottom: 0.25rem;
            border: 1px solid rgba(0, 212, 255, 0.2);
        }
        
        .featured-badge {
            position: absolute;
            top: 10px;
            right: 10px;
            display: inline-block;
            padding: 0.25rem 0.75rem;
            background: linear-gradient(135deg, #ffd700, #ffed4e);
            color: #000;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: bold;
            animation: pulse 2s infinite;
            z-index: 100;
            transform: none !important;
        }

        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }
        
        .no-partners-message {
            padding: 3rem;
            text-align: center;
        }

        /* CTA Section */
        .cta-section {
            background: rgba(0, 212, 255, 0.1);
            border: 1px solid rgba(0, 212, 255, 0.3);
            border-radius: var(--card-radius);
            padding: 3rem;
            text-align: center;
            margin-top: 3rem;
            animation: fadeInUp 0.8s ease-out 1s both;
        }

        .cta-title {
            color: white;
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 1rem;
            background: linear-gradient(135deg, #ffffff, #00d4ff);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .cta-description {
            color: rgba(255, 255, 255, 0.9);
            font-size: 1.2rem;
            margin-bottom: 2rem;
        }

        .cta-button {
            background: linear-gradient(135deg, #1a4b8c 0%, #08194D 100%);
            border: none;
            color: white;
            padding: 1rem 2rem;
            border-radius: 50px;
            font-size: 1.1rem;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s ease;
            box-shadow: 0 10px 30px rgba(26, 75, 140, 0.4);
        }

        .cta-button:hover {
            background: linear-gradient(135deg, #08194D 0%, #1a4b8c 100%);
            transform: translateY(-3px);
            box-shadow: 0 15px 40px rgba(26, 75, 140, 0.6);
            color: white;
            text-decoration: none;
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
                font-size: 2.5rem;
            }
            
            .page-header p {
                font-size: 1.1rem;
                padding: 0 1rem;
            }
            
            .partners-section {
                padding: 1.5rem;
                margin-bottom: 2rem;
            }
            
            .section-header {
                text-align: center;
                width: 100%;
                margin: 0 auto 2rem;
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                padding: 0 1rem;
            }
            
            .section-title {
                font-size: 2rem;
                text-align: center;
                width: 100%;
                margin: 0 auto 1rem;
                display: block;
            }
            
            .section-subtitle {
                font-size: 1rem;
                padding: 0 1rem;
                text-align: center;
                width: 100%;
                margin: 0 auto;
                display: block;
            }
            
            .partners-grid {
                grid-template-columns: 1fr;
                gap: 1.5rem;
                max-width: 300px;
                margin: 2rem auto 0;
                justify-items: center;
            }
            
            .partner-item {
                width: 100%;
                max-width: 280px;
                padding: 1.5rem;
                margin: 0 auto;
            }
            
            .partner-logo {
                width: 70px;
                height: 70px;
                font-size: 1.8rem;
            }
            
            .partner-name {
                font-size: 1rem;
            }
            
            .partner-category {
                font-size: 0.85rem;
            }
            
            .cta-section {
                padding: 2rem 1.5rem;
                margin-top: 2rem;
            }
            
            .cta-title {
                font-size: 2rem;
            }
            
            .cta-description {
                font-size: 1rem;
                padding: 0 1rem;
            }
            
            .cta-button {
                padding: 0.875rem 1.75rem;
                font-size: 1rem;
            }
        }

        @media (max-width: 480px) {
            .page-header h1 {
                font-size: 2rem;
                padding: 0 1rem;
            }
            
            .partners-section {
                padding: 1rem;
            }
            
            .section-header {
                text-align: center;
                width: 100%;
                margin: 0 auto 1.5rem;
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                padding: 0 1rem;
            }
            
            .section-title {
                font-size: 1.8rem;
                text-align: center;
                width: 100%;
                margin: 0 auto 0.75rem;
                display: block;
            }
            
            .partners-grid {
                max-width: 280px;
                gap: 1rem;
            }
            
            .partner-item {
                max-width: 260px;
                padding: 1.25rem;
            }
            
            .partner-logo {
                width: 60px;
                height: 60px;
                font-size: 1.5rem;
            }
            
            .cta-section {
                padding: 1.5rem 1rem;
            }
            
            .cta-title {
                font-size: 1.8rem;
            }
        }

        @media (min-width: 769px) and (max-width: 1024px) {
            .partners-grid {
                grid-template-columns: repeat(3, 1fr);
                gap: 1.5rem;
            }
            
            .partner-item {
                padding: 1.75rem;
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
                        <a class="nav-link" href="exhibitions.php">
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
                        <a class="nav-link active" href="partners.php">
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

    <div class="main-content">
        <!-- Page Header -->
        <div class="page-header">
            <h1><?= $t['partners_title'] ?></h1>
            <p><?= $t['partners_subtitle'] ?></p>
        </div>

        <!-- Partners Section -->
        <div class="partners-section">
            <div class="section-header">
                <h2 class="section-title"><?= $t['partners_title'] ?></h2>
                <p class="section-subtitle"><?= $t['partners_subtitle'] ?></p>
            </div>
            <div class="partners-grid">
                <?php if (empty($partners_items)): ?>
                    <!-- No Partners Available -->
                    <div class="col-12 text-center">
                        <div class="no-partners-message">
                            <i class="bi bi-building" style="font-size: 4rem; color: rgba(255, 255, 255, 0.5); margin-bottom: 1rem;"></i>
                            <h3 style="color: rgba(255, 255, 255, 0.8);"><?= $t['no_partners_available'] ?? 'No partners available at the moment' ?></h3>
                            <p style="color: rgba(255, 255, 255, 0.6);"><?= $t['check_back_later'] ?? 'Please check back later for updates' ?></p>
                        </div>
                    </div>
                <?php else: ?>
                    <?php foreach ($partners_items as $item): ?>
                        <div class="partner-item">
                            <?php if (!empty($item['website_url'])): ?>
                                <a href="<?= htmlspecialchars($item['website_url']) ?>" target="_blank" class="partner-clickable-overlay"></a>
                            <?php endif; ?>
                            <?php if ($item['featured']): ?>
                                <div class="featured-badge">⭐ <?= $t['featured'] ?? 'Featured' ?></div>
                            <?php endif; ?>
                            <div class="partner-logo">
                                <?php if (!empty($item['logo_path'])): ?>
                                    <?php 
                                    // Fix logo path: if it starts with ../, replace with just the uploads part
                                    $logo_path = $item['logo_path'];
                                    if (strpos($logo_path, '../uploads/') === 0) {
                                        $logo_path = 'uploads/' . substr($logo_path, 11); // Remove '../uploads/' and add 'uploads/'
                                    }
                                    ?>
                                    <img src="<?= htmlspecialchars($logo_path) ?>" 
                                         alt="<?= htmlspecialchars(getLocalizedContent($item, 'name', $currentLang)) ?>" 
                                         style="width: 100%; height: 100%; object-fit: contain;">
                                <?php else: ?>
                                    <i class="bi bi-building"></i>
                                <?php endif; ?>
                            </div>
                            
                            <h5 class="partner-name"><?= htmlspecialchars(getLocalizedContent($item, 'name', $currentLang)) ?></h5>
                            <p class="partner-category"><?= htmlspecialchars($item['category']) ?></p>
                            
                            <?php if ($item['description_ku']): ?>
                                <p class="partner-description">
                                    <?= htmlspecialchars(substr(getLocalizedContent($item, 'description', $currentLang), 0, 100)) ?>...
                                </p>
                            <?php endif; ?>
                            
                            <div class="partner-meta">
                                <span class="partnership-type-badge badge bg-<?= getPartnershipTypeColor($item['partnership_type']) ?>">
                                    <?= ucfirst($item['partnership_type']) ?>
                                </span>
                                
                                <?php if ($item['country']): ?>
                                    <small class="text-muted d-block mt-1">
                                        <i class="bi bi-geo-alt me-1"></i>
                                        <?= htmlspecialchars($item['city']) ?>, <?= htmlspecialchars($item['country']) ?>
                                    </small>
                                <?php endif; ?>
                                
                                <?php if ($item['website_url']): ?>
                                    <a href="<?= htmlspecialchars($item['website_url']) ?>" 
                                       class="partner-website" target="_blank" rel="noopener noreferrer">
                                        <i class="bi bi-link-45deg me-1"></i>
                                        <?= $t['visit_website'] ?? 'Visit Website' ?>
                                    </a>
                                <?php endif; ?>
                            </div>
                            
                            <?php 
                            $tags = parseTags(getLocalizedContent($item, 'tags', $currentLang));
                            if (!empty($tags)): 
                            ?>
                            <div class="partner-tags">
                                <?php foreach (array_slice($tags, 0, 3) as $tag): ?>
                                    <span class="tag"><?= htmlspecialchars(trim($tag)) ?></span>
                                <?php endforeach; ?>
                            </div>
                            <?php endif; ?>
                            
                            <?php 
                            $achievements = parseAchievements(getLocalizedContent($item, 'achievements', $currentLang));
                            if (!empty($achievements)): 
                            ?>
                            <div class="partner-achievements">
                                <small class="text-muted mb-1 d-block"><?= $t['achievements'] ?? 'Achievements' ?>:</small>
                                <ul class="achievements-list">
                                    <?php foreach (array_slice($achievements, 0, 2) as $achievement): ?>
                                        <li><?= htmlspecialchars(trim($achievement)) ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Call to Action -->
        <div class="cta-section">
            <h2 class="cta-title"><?= $t['become_partner'] ?></h2>
            <p class="cta-description"><?= $t['become_partner_description'] ?></p>
            <a href="contact.php" class="cta-button"><?= $t['contact_partnership'] ?></a>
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
                        </div>                        </p>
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

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Language Dropdown JS -->
    <script src="assets/js/language-dropdown.js"></script>
    
    <script>
        // Enhanced scroll animations and interactive effects
        document.addEventListener('DOMContentLoaded', function() {
            // Navbar scroll effect
            window.addEventListener('scroll', function() {
                const navbar = document.querySelector('.navbar');
                if (window.scrollY > 50) {
                    navbar.classList.add('scrolled');
                } else {
                    navbar.classList.remove('scrolled');
                }
            });

            // Scroll animations for content sections
            const observerOptions = {
                threshold: 0.1,
                rootMargin: '0px 0px -50px 0px'
            };

            const observer = new IntersectionObserver(function(entries) {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.style.opacity = '1';
                        entry.target.style.transform = 'translateY(0)';
                    }
                });
            }, observerOptions);

            // Observe all content sections
            document.querySelectorAll('.partners-section, .cta-section').forEach(section => {
                observer.observe(section);
            });

            // Enhanced hover effects for partner items
            document.querySelectorAll('.partner-item').forEach(item => {
                item.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-5px)';
                });
                
                item.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0)';
                });
            });

            // Parallax effect for professional background
            window.addEventListener('scroll', function() {
                const scrolled = window.pageYOffset;
                const professionalBg = document.querySelector('.professional-bg');
                if (professionalBg) {
                    professionalBg.style.transform = `translateY(${scrolled * 0.1}px)`;
                }
            });

            // Add loading animation class
            document.body.classList.add('loaded');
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

        // Smooth scrolling for navigation links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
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
