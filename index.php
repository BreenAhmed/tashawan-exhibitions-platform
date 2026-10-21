    <?php
    // Language switching functionality
    require_once 'includes/languages.php';
    require_once 'includes/config.php';

    $currentLang = getCurrentLanguage();
    $t = getTranslations($currentLang);
    $dir = getLanguageDirection($currentLang);

    // Define formatDate function if not already defined
    if (!function_exists('formatDate')) {
        function formatDate($date, $currentLang) {
            if (empty($date)) return '';
            
            $timestamp = strtotime($date);
            if ($currentLang === 'ku') {
                return date('Y-m-d', $timestamp);
            } elseif ($currentLang === 'ar') {
                return date('Y-m-d', $timestamp);
            } else {
                return date('M d, Y', $timestamp);
            }
        }
    }

    // Define getLocalizedContent function if not already defined  
    if (!function_exists('getLocalizedContent')) {
        function getLocalizedContent($item, $field, $currentLang) {
            $lang_field = $field . '_' . $currentLang;
            return !empty($item[$lang_field]) ? $item[$lang_field] : $item[$field . '_ku'];
        }
    }

    // Get search query and filters
    $search_query = $_GET['search'] ?? '';
    $country_id = $_GET['country'] ?? null;
    $category_id = $_GET['category'] ?? null;

    // Get countries and categories for filters
    try {
        $name_column = $currentLang === 'ar' ? "name_ar" : ($currentLang === 'ku' ? "name" : "name_en");
        $countries = $pdo->query("SELECT id, $name_column as name FROM countries ORDER BY sort_order ASC")->fetchAll();
        $categories = $pdo->query("SELECT id, $name_column as name FROM categories ORDER BY sort_order ASC")->fetchAll();
    } catch (PDOException $e) {
        $countries = [];
        $categories = [];
        error_log("Error fetching countries/categories: " . $e->getMessage());
    }

    // Update expired exhibitions before fetching
    updateExpiredExhibitions($pdo);

    // Fetch exhibitions from database with search and filters
    try {
        $title_column = $currentLang === 'ar' ? "title_ar" : ($currentLang === 'ku' ? "title_ku" : "title_en");
        $description_column = $currentLang === 'ar' ? "description_ar" : ($currentLang === 'ku' ? "description_ku" : "description_en");
        
        $name_column = $currentLang === 'ar' ? "name_ar" : ($currentLang === 'ku' ? "name" : "name_en");
        $exhibitions_query = "SELECT e.*, e.$title_column as title, e.$description_column as description, c.$name_column as country_name, cat.$name_column as category_name 
                            FROM exhibitions e 
                            LEFT JOIN countries c ON e.country_id = c.id 
                            LEFT JOIN categories cat ON e.category_id = cat.id 
                            WHERE e.start_date >= CURDATE() AND e.status = 'active'";
        
        $params = [];
        
        if ($country_id) {
            $exhibitions_query .= " AND e.country_id = ?";
            $params[] = $country_id;
        }
        
        if ($category_id) {
            $exhibitions_query .= " AND e.category_id = ?";
            $params[] = $category_id;
        }
        
        if ($search_query) {
            $exhibitions_query .= " AND (e.$title_column LIKE ? OR e.$description_column LIKE ?)";
            $params[] = "%$search_query%";
            $params[] = "%$search_query%";
        }
        
        $exhibitions_query .= " ORDER BY e.featured DESC, e.start_date ASC LIMIT 6";
        
        $exhibitions_stmt = $pdo->prepare($exhibitions_query);
        $exhibitions_stmt->execute($params);
        $exhibitions_items = $exhibitions_stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } catch (PDOException $e) {
        $exhibitions_items = [];
        error_log("Exhibitions database error: " . $e->getMessage());
    }

    // Fetch news from database
    try {
        $news_query = "SELECT * FROM news 
                    WHERE status = 'published' 
                    ORDER BY featured DESC, created_at DESC 
                    LIMIT 3";
        $news_stmt = $pdo->prepare($news_query);
        $news_stmt->execute();
        $news_items = $news_stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } catch (PDOException $e) {
        $news_items = [];
        error_log("News database error: " . $e->getMessage());
    }

    // Fetch featured videos for homepage video section
    try {
        $video_title_column = $currentLang === 'ar' ? "title_ar" : ($currentLang === 'ku' ? "title_ku" : "title_en");
        $video_description_column = $currentLang === 'ar' ? "description_ar" : ($currentLang === 'ku' ? "description_ku" : "description_en");
        
        $videos_query = "SELECT *, $video_title_column as title, $video_description_column as description 
                        FROM videos 
                        WHERE status = 'published' AND featured = 1
                        ORDER BY created_at DESC 
                        LIMIT 4";
        $videos_stmt = $pdo->prepare($videos_query);
        $videos_stmt->execute();
        $videos_items = $videos_stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } catch (PDOException $e) {
        $videos_items = [];
        error_log("Videos database error: " . $e->getMessage());
    }

    // Debug: Check videos data
    // echo "<!-- Videos count: " . count($videos_items) . " -->";
    // if (!empty($videos_items)) {
    //     echo "<!-- First video: " . print_r($videos_items[0], true) . " -->";
    // }

    // Fetch non-featured videos for media section
    try {
        $media_video_title_column = $currentLang === 'ar' ? "title_ar" : ($currentLang === 'ku' ? "title_ku" : "title_en");
        $media_video_description_column = $currentLang === 'ar' ? "description_ar" : ($currentLang === 'ku' ? "description_ku" : "description_en");
        
        $media_videos_query = "SELECT *, $media_video_title_column as title, $media_video_description_column as description 
                            FROM videos 
                            WHERE status = 'published' AND featured = 0
                            ORDER BY created_at DESC 
                            LIMIT 2";
        $media_videos_stmt = $pdo->prepare($media_videos_query);
        $media_videos_stmt->execute();
        $media_videos_items = $media_videos_stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } catch (PDOException $e) {
        $media_videos_items = [];
        error_log("Media videos database error: " . $e->getMessage());
    }

    // Fetch photos from database
    try {
        $photo_title_column = $currentLang === 'ar' ? "title_ar" : ($currentLang === 'ku' ? "title_ku" : "title_en");
        $photo_description_column = $currentLang === 'ar' ? "description_ar" : ($currentLang === 'ku' ? "description_ku" : "description_en");
        
        $photos_query = "SELECT *, $photo_title_column as title, $photo_description_column as description 
                        FROM photos 
                        WHERE status = 'published' 
                        ORDER BY featured DESC, created_at DESC 
                        LIMIT 2";
        $photos_stmt = $pdo->prepare($photos_query);
        $photos_stmt->execute();
        $photos_items = $photos_stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } catch (PDOException $e) {
        $photos_items = [];
        error_log("Photos database error: " . $e->getMessage());
    }



    // Fetch hero video from database
    try {
        $hero_video_query = "SELECT * FROM hero_videos 
                            ORDER BY created_at DESC 
                            LIMIT 1";
        $hero_video_stmt = $pdo->prepare($hero_video_query);
        $hero_video_stmt->execute();
        $hero_video = $hero_video_stmt->fetch(PDO::FETCH_ASSOC);
        
    } catch (PDOException $e) {
        $hero_video = null;
        error_log("Hero video database error: " . $e->getMessage());
    }

    // Fetch featured partners from database
    try {
        $partners_query = "SELECT * FROM partners 
                        WHERE status = 'active' AND featured = 1 
                        ORDER BY sort_order ASC, created_at DESC 
                        LIMIT 6";
        $partners_stmt = $pdo->prepare($partners_query);
        $partners_stmt->execute();
        $featured_partners = $partners_stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } catch (PDOException $e) {
        $featured_partners = [];
        error_log("Partners database error: " . $e->getMessage());
    }

    // Fetch 3expo videos from database
    try {
        $expo_query = "SELECT * FROM `3expo` 
                    WHERE status = 'active' 
                    ORDER BY featured DESC, sort_order ASC, created_at DESC 
                    LIMIT 3";
        $expo_stmt = $pdo->prepare($expo_query);
        $expo_stmt->execute();
        $expo_videos = $expo_stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } catch (PDOException $e) {
        $expo_videos = [];
        error_log("3expo videos database error: " . $e->getMessage());
    }

    // Functions are now defined at the top to avoid redefinition
    ?>

    <!DOCTYPE html>
    <html lang="<?= $currentLang ?>" dir="<?= $dir ?>">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
        <title>Welcome to Tashawan Expo</title>
        <meta name="description" content="Welcome to Tashawan Expo - Your premier destination for exhibitions, business services, and professional events in Kurdistan.">
        <link rel="icon" type="image/png" href="loggoo.png">
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
        <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css" rel="stylesheet">
        <link href="assets/css/navbar.css?v=<?= time() ?>" rel="stylesheet">
        <link href="assets/css/professional-bg.css" rel="stylesheet">
        <link href="assets/css/beautiful-theme.css" rel="stylesheet">
        <link href="assets/css/rtl-fixes.css" rel="stylesheet">
        <!-- <link href="assets/css/responsive-rtl.css?v=<?= time() ?>" rel="stylesheet"> -->
        <link href="includes/ticker_styles.css?v=20251009" rel="stylesheet">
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
                
                /* Arabic mobile - place language switch after title 
                Note: These styles are now also applied globally in navbar.css for all pages */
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
                
                .navbar-lang-btn {
                    padding: 4px 8px;
                    font-size: 11px;
                    min-width: 50px;
                }
                
                .navbar-lang-text {
                    font-size: 10px;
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
            
            
            
            /* Kurdish-specific font for mobile navbar items */
            html[lang="ku"] .mobile-nav-item,
            html[lang="ku"] .mobile-nav-item span {
                font-family: 'Speda', 'Rabar', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif !important;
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
            
            /* Force ticker content to be white - override Bootstrap classes for text only */
            .top-social-bar .text-info,
            .top-social-bar .text-danger,
            .top-social-bar .text-success,
            .top-social-bar .text-warning,
            .top-social-bar .text-primary,
            .top-social-bar .text-secondary,
            .top-social-bar .text-muted,
            .top-social-bar .text-dark,
            .top-social-bar .text-light {
                color: white !important;
            }
            
            /* But allow icons to keep their colors */
            .top-social-bar .ticker-content .text-info,
            .top-social-bar .ticker-content .text-danger,
            .top-social-bar .ticker-content .text-success,
            .top-social-bar .ticker-content .text-warning,
            .top-social-bar .ticker-content .text-primary,
            .top-social-bar .ticker-content .text-secondary {
                color: inherit !important;
            }
            
            .top-social-bar .sponsor-item,
            .top-social-bar .info-item,
            .top-social-bar .sponsor-item small,
            .top-social-bar .info-item small,
            .top-social-bar .separator {
                color: white !important;
            }
            
            .top-social-bar .sponsor-item:hover,
            .top-social-bar .info-item:hover {
                color: #ffd700 !important;
            }
            
            /* More specific overrides for ticker content - only text, not icons */
            .top-social-bar .ticker-content small {
                color: white !important;
            }
            
            .top-social-bar .ticker-content .sponsor-item,
            .top-social-bar .ticker-content .info-item {
                color: white !important;
            }
            
            /* Allow icon colors to show through - override any white color forcing */
            .top-social-bar .ticker-content i {
                color: inherit !important;
            }
            
            .top-social-bar .ticker-content .text-info,
            .top-social-bar .ticker-content .text-danger,
            .top-social-bar .ticker-content .text-success,
            .top-social-bar .ticker-content .text-warning,
            .top-social-bar .ticker-content .text-primary,
            .top-social-bar .ticker-content .text-secondary {
                color: inherit !important;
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
            
            .top-social-icon.facebook:hover {
                background: linear-gradient(145deg, #1877f2, #0d65d9);
                border-color: #1877f2;
            }
            
            .top-social-icon.instagram:hover {
                background: linear-gradient(45deg, #405DE6, #5B51D8, #833AB4, #C13584, #E1306C, #FD1D1D);
                border-color: #833AB4;
            }
            
            .top-social-icon.whatsapp:hover {
                background: linear-gradient(145deg, #25D366, #128C7E);
                border-color: #25D366;
            }
            
            /* Mobile responsive styles moved to responsive-rtl.css */
            
            :root {
                --primary-color: #08194D;
                --secondary-color: #ffffff;
                --bg-color: #f8f9fa;
                --card-radius: 12px;
                --card-shadow: 0 2px 4px rgba(0,0,0,0.1);
                    }
            
            --font-primary: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            }
            
            
            

            body {
                background-color: var(--primary-color);
                font-family: var(--font-primary);
            }





            /* Section 1: Hero Video Section */
            .hero-section {
                position: relative;
                top: 0;
                left: 0;
                width: 100%;
                height: 100vh;
                min-height: 100vh;
                overflow: hidden;
                display: flex;
                align-items: center;
                justify-content: center;
                z-index: 0;
                margin-top: -120px;
                padding-top: 120px;
            }

            .hero-video {
                position: absolute;
                top: -120px;
                left: 0;
                width: 100%;
                height: calc(100% + 120px);
                object-fit: cover;
                z-index: 0;
            }

            .hero-overlay {
                position: absolute;
                top: -120px;
                left: 0;
                width: 100%;
                height: calc(100% + 120px);
                background: linear-gradient(135deg, rgba(8, 25, 77, 0.8), rgba(8, 25, 77, 0.6));
                z-index: 1;
            }

            .hero-content {
                position: relative;
                z-index: 2;
                text-align: center;
                color: white;
                max-width: 800px;
                padding: 2rem;
            }

            .hero-content-left {
                text-align: left;
                margin-left: 5%;
                margin-right: auto;
            }

            .hero-content-right {
                text-align: right;
                margin-left: auto;
                margin-right: 5%;
            }

            /* Responsive adjustments moved to responsive-rtl.css */

            .hero-title {
                margin-bottom: 1.5rem;
                background: linear-gradient(135deg, #ffffff 0%, #e0e7ff 100%);
                -webkit-background-clip: text;
                -webkit-text-fill-color: transparent;
                background-clip: text;
            }

            .hero-subtitle {
                font-size: 1.8rem;
                font-weight: 600;
                margin-bottom: 1rem;
                color: #e0e7ff;
            }

            .hero-description {
                font-size: 1.2rem;
                margin-bottom: 2rem;
                opacity: 0.9;
                line-height: 1.6;
            }

            /* Language specific styling for hero text - all languages */
            html[lang="ar"] .hero-title,
            html[lang="ku"] .hero-title,
            html[lang="en"] .hero-title {
                font-weight: 800 !important;
                font-size: 3rem !important;
            }

            html[lang="ar"] .hero-subtitle,
            html[lang="ku"] .hero-subtitle,
            html[lang="en"] .hero-subtitle {
                font-weight: 700 !important;
                font-size: 2.2rem !important;
            }

            html[lang="ar"] .hero-description,
            html[lang="ku"] .hero-description,
            html[lang="en"] .hero-description {
                font-weight: 600 !important;
                font-size: 1.4rem !important;
            }

            .hero-link .btn {
                background: linear-gradient(135deg, #007bff, #0056b3);
                border: none;
                padding: 12px 30px;
                font-size: 1.1rem;
                font-weight: 600;
                border-radius: 50px;
                box-shadow: 0 4px 15px rgba(0, 123, 255, 0.3);
                transition: all 0.3s ease;
                text-decoration: none;
            }

            .hero-link .btn:hover {
                transform: translateY(-2px);
                box-shadow: 0 6px 20px rgba(0, 123, 255, 0.4);
                background: linear-gradient(135deg, #0056b3, #004085);
            }

            .hero-link .btn i {
                margin-left: 8px;
            }

            /* Search and Filters Styles */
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

            /* Video Section Responsive Styles */
            .video-container {
                position: relative;
                width: 100%;
                max-width: 600px;
                margin: 0 auto;
            }
            
            .video-wrapper {
                width: 100%;
                height: auto;
                min-height: 300px;
            }
            
            .video-title {
                font-size: 2rem;
                font-weight: 700;
            }
            
            .video-desc {
                font-size: 1.1rem;
                line-height: 1.6;
            }
            
            .video-actions .btn {
                display: inline-block;
                margin-bottom: 0.5rem;
            }
            
            /* Video responsive styles moved to responsive-rtl.css */

            /* Section Styles */
            .section {
                padding: 5rem 0;
            }

            /* Reduce spacing between hero and the exhibitions search filters */
            #exhibitions-section,
            .section#exhibitions-section,
            #exhibitions-section.section {
                padding-top: 1.5rem; /* previously inherited 5rem from .section */
            }

            /* Reduce spacing above the news section */
            .news-section,
            .section.news-section,
            .news-section.section {
                padding-top: 1.5rem; /* previously inherited 5rem from .section */
            }

            /* Reduce spacing above the 3Expo section */
            .expo-section,
            .section.expo-section,
            .expo-section.section {
                padding-top: 1.5rem; /* previously inherited 5rem from .section */
            }

            /* Reduce spacing above the Media section */
            .media-wrapper-section,
            .section.media-wrapper-section,
            .media-wrapper-section.section {
                padding-top: 1.5rem; /* previously inherited 5rem from .section */
            }

            /* Reduce spacing above the Partners/Sponsors section */
            .partners-section,
            .section.partners-section,
            .partners-section.section {
                padding-top: 1.5rem; /* previously inherited 5rem from .section */
            }

            /* Mobile: reduce bottom spacing of the News section */
            @media (max-width: 767.98px) {
                .news-section,
                .section.news-section,
                .news-section.section {
                    padding-bottom: 1.5rem; /* reduce from 5rem on mobile */
                    padding-top: 1.25rem !important; /* add space above news title on mobile */
                }
                .expo-section,
                .section.expo-section,
                .expo-section.section {
                    padding-bottom: 1.5rem; /* reduce from 5rem on mobile */
                }
                .media-wrapper-section,
                .section.media-wrapper-section,
                .media-wrapper-section.section {
                    padding-bottom: 1.5rem; /* reduce from 5rem on mobile */
                }
                .partners-section,
                .section.partners-section,
                .partners-section.section {
                    padding-bottom: 1.5rem; /* reduce from 5rem on mobile */
                }
            }

            /* Desktop: add space above the News section title */
            @media (min-width: 768px) {
                .news-section,
                .section.news-section,
                .news-section.section {
                    padding-top: 1.25rem !important;
                }
            }

            /* Video section with minimal top padding */
            .section.video-section {
                padding-top: 0;
                padding-bottom: 0.25rem;
            }

            /* Remove margin from video section header */
            .section.video-section .section-header {
                margin-bottom: 0;
            }

            /* High-quality image rendering for homepage side photos on mobile */
            .homepage-side-photo {
                -webkit-backface-visibility: hidden;
                backface-visibility: hidden;
                transform: translateZ(0);
                -webkit-transform: translateZ(0);
                will-change: transform;
                -ms-interpolation-mode: bicubic;
                image-rendering: -webkit-optimize-contrast;
                image-rendering: auto;
            }

            /* Ensure high quality on mobile devices - display whole picture at natural size */
            @media (max-width: 991.98px) {
                .homepage-side-photo-container {
                    height: auto !important; /* Let container adapt to image */
                    min-height: 0 !important; /* Remove min-height constraint */
                    display: block !important; /* Simple block display */
                    background: transparent; /* No background */
                    border-radius: 15px !important;
                    overflow: hidden;
                    /* Prevent rendering issues */
                    -webkit-backface-visibility: hidden;
                    backface-visibility: hidden;
                }
                
                .homepage-side-photo {
                    object-fit: contain !important; /* Show whole picture without zooming */
                    width: 100% !important;
                    height: auto !important;
                    max-width: 100% !important;
                    /* Remove all height constraints to prevent downscaling */
                    max-height: none !important;
                    min-height: auto !important;
                    /* High quality rendering - prevent browser compression and downscaling */
                    image-rendering: -webkit-optimize-contrast;
                    image-rendering: smooth;
                    image-rendering: auto;
                    -webkit-backface-visibility: hidden;
                    backface-visibility: hidden;
                    transform: translateZ(0) scale(1);
                    -webkit-transform: translateZ(0) scale(1);
                    -ms-interpolation-mode: bicubic;
                    /* Force hardware acceleration */
                    -webkit-perspective: 1000;
                    perspective: 1000;
                    will-change: transform;
                    /* Ensure borders don't affect quality */
                    border-radius: 15px;
                    -webkit-border-radius: 15px;
                    outline: none;
                    border: none;
                    /* Prevent image compression and smoothing artifacts */
                    -webkit-font-smoothing: antialiased;
                    -moz-osx-font-smoothing: grayscale;
                    /* Prevent browser from downscaling images */
                    -webkit-image-rendering: -webkit-optimize-contrast;
                    -moz-image-rendering: auto;
                }
            }

            .section-header {
                text-align: center;
                margin-bottom: 4rem;
            }

            .section-title {
                font-size: 3rem;
                font-weight: 700;
                margin-bottom: 1rem;
                background: linear-gradient(135deg, #ffffff 0%, #e0e7ff 100%);
                -webkit-background-clip: text;
                -webkit-text-fill-color: transparent;
                background-clip: text;
            }

            .section-subtitle {
                font-size: 1.3rem;
                color: rgba(255, 255, 255, 0.8);
                max-width: 600px;
                margin: 0 auto;
            }

            /* Card Styles */
            .card {
                background: rgba(255, 255, 255, 0.1);
                backdrop-filter: blur(20px);
                border-radius: 16px;
                border: 1px solid rgba(255, 255, 255, 0.2);
                transition: all 0.3s ease;
                height: 100%;
                overflow: hidden;
            }

            .card:hover {
                transform: translateY(-10px);
                box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
                border-color: rgba(255, 255, 255, 0.4);
            }

            .card-img-top {
                height: 200px;
                object-fit: cover;
                background: linear-gradient(135deg, rgba(255, 255, 255, 0.2), rgba(255, 255, 255, 0.1));
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 3rem;
                color: rgba(255, 255, 255, 0.6);
            }

            .card-body {
                padding: 1.5rem;
            }

            .card-title {
                color: white;
                font-size: 1.3rem;
                font-weight: 600;
                margin-bottom: 1rem;
            }

            .card-text {
                color: rgba(255, 255, 255, 0.8);
                margin-bottom: 1.5rem;
                line-height: 1.6;
            }

            .btn-view-more {
                background: linear-gradient(135deg, #1a4b8c 0%, #08194D 100%);
                border: none;
                color: white;
                padding: 0.75rem 1.5rem;
                border-radius: 25px;
                font-weight: 600;
                text-decoration: none;
                display: inline-block;
                transition: all 0.3s ease;
                box-shadow: 0 4px 15px rgba(26, 75, 140, 0.4);
            }

            .btn-view-more:hover {
                background: linear-gradient(135deg, #08194D 0%, #1a4b8c 100%);
                transform: translateY(-3px);
                box-shadow: 0 10px 25px rgba(26, 75, 140, 0.6);
                color: white;
            }
            
            .exhibition-meta {
                margin-bottom: 1rem;
                padding: 0.5rem 0;
            }
            
            .exhibition-meta small {
                font-size: 0.8rem;
                line-height: 1.4;
            }
            
            .exhibition-meta i {
                width: 16px;
                text-align: center;
            }
            
            .no-exhibitions-message {
                padding: 3rem;
                text-align: center;
            }
            
            .no-exhibitions-message i {
                display: block;
                margin-bottom: 1rem;
            }
            
            .no-exhibitions-message h3 {
                margin-bottom: 0.5rem;
            }
            
            .news-meta {
                margin-bottom: 1rem;
                padding: 0.5rem 0;
            }
            
            .news-meta small {
                font-size: 0.8rem;
                line-height: 1.4;
            }
            
            .news-meta i {
                width: 16px;
                text-align: center;
            }
            
            .no-news-message {
                padding: 3rem;
                text-align: center;
            }
            
            .no-news-message i {
                display: block;
                margin-bottom: 1rem;
            }
            
            .no-news-message h3 {
                margin-bottom: 0.5rem;
            }
            
            .featured-badge {
                position: absolute;
                top: 10px;
                right: 10px;
                background: linear-gradient(135deg, #FFD700, #FFA500);
                color: #000;
                padding: 0.25rem 0.75rem;
                border-radius: 20px;
                font-size: 0.8rem;
                font-weight: 600;
                box-shadow: 0 2px 8px rgba(255, 215, 0, 0.4);
                z-index: 10;
                animation: pulse 2s infinite;
            }
            
            @keyframes pulse {
                0% {
                    transform: scale(1);
                    box-shadow: 0 2px 8px rgba(255, 215, 0, 0.4);
                }
                50% {
                    transform: scale(1.05);
                    box-shadow: 0 4px 16px rgba(255, 215, 0, 0.6);
                }
                100% {
                    transform: scale(1);
                    box-shadow: 0 2px 8px rgba(255, 215, 0, 0.4);
                }
            }

            /* 3expo Video Section */
            .expo-video-container {
                position: relative;
            }
            
            .expo-video-large {
                width: 100%;
                height: 400px;
                border-radius: 16px;
                object-fit: cover;
                background: linear-gradient(135deg, rgba(255, 255, 255, 0.2), rgba(255, 255, 255, 0.1));
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 4rem;
                color: rgba(255, 255, 255, 0.6);
                margin-bottom: 1rem;
                transition: all 0.3s ease;
                overflow: hidden;
            }
            
            .expo-video-large:hover {
                transform: translateY(-5px);
                box-shadow: 0 15px 30px rgba(0, 0, 0, 0.3);
            }
            
            .expo-video-small {
                width: 100%;
                height: 180px;
                border-radius: 12px;
                object-fit: cover;
                background: linear-gradient(135deg, rgba(255, 255, 255, 0.15), rgba(255, 255, 255, 0.08));
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 2rem;
                color: rgba(255, 255, 255, 0.6);
                margin-bottom: 1rem;
                transition: all 0.3s ease;
                overflow: hidden;
                position: relative;
                pointer-events: auto;
            }
            
            .expo-video-small:hover {
                transform: scale(1.05);
                background: rgba(255, 255, 255, 0.2);
                box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);
            }
            
            .expo-video-overlay {
                position: relative;
                cursor: pointer;
                touch-action: manipulation;
                -webkit-tap-highlight-color: transparent;
            }
            
            .expo-video-overlay::after {
                display: none;
            }
            
            .expo-video-overlay:hover::after {
                display: none;
            }
            
            /* Ensure iframes are touchable on mobile */
            .expo-video-small iframe {
                pointer-events: auto !important;
                touch-action: manipulation !important;
                -webkit-touch-callout: none;
                -webkit-user-select: none;
                user-select: none;
                z-index: 10;
                position: relative;
            }
            
            .expo-small-videos {
                display: flex;
                flex-direction: column;
                gap: 1.5rem;
            }
            
            .expo-small-video-item {
                transition: all 0.3s ease;
            }
            
            .expo-small-video-item:hover {
                transform: translateY(-3px);
            }
            
            .expo-video-info h4,
            .expo-video-info h6 {
                font-weight: 600;
                line-height: 1.3;
            }
            
            .expo-video-info p {
                line-height: 1.5;
            }
            
            .text-white-50 {
                color: rgba(255, 255, 255, 0.7) !important;
            }
            
            /* Responsive adjustments for 3expo section */
            @media (max-width: 991.98px) {
                .expo-video-large {
                    height: 300px;
                    margin-bottom: 2rem;
                }
                
                .expo-video-small {
                    height: 150px;
                }
                
                .expo-small-videos {
                    gap: 1rem;
                }
            }
            
            /* 3expo responsive styles moved to responsive-rtl.css */

            
            /* Footer Styles */
            .footer {
                background: linear-gradient(135deg, rgba(8, 25, 77, 0.95), rgba(8, 25, 77, 0.85));
                backdrop-filter: blur(20px);
                -webkit-backdrop-filter: blur(20px);
                border-top: 1px solid rgba(255, 255, 255, 0.1);
                padding: 4rem 0 2rem;
                margin-top: 4rem;
                position: relative;
            }
            
            .footer::before {
                content: '';
                position: absolute;
                top: 0;
                left: 0;
                right: 0;
                height: 1px;
                background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.3), transparent);
            }
            
            .footer-section {
                margin-bottom: 1rem;
            }
            
            .footer-title {
                color: white;
                font-weight: 700;
                font-size: 1.4rem;
                margin-bottom: 1rem;
                display: flex;
                align-items: center;
            }
            
            .footer-subtitle {
                color: white;
                font-weight: 600;
                font-size: 1.1rem;
                margin-bottom: 1rem;
                border-bottom: 2px solid rgba(255, 255, 255, 0.2);
                padding-bottom: 0.5rem;
                display: inline-block;
            }
            
            .footer-description {
                color: rgba(255, 255, 255, 0.8);
                line-height: 1.6;
                margin-bottom: 1.5rem;
            }
            
            .social-links {
                display: flex;
                gap: 1rem;
                flex-wrap: wrap;
            }
            
            .social-link {
                display: flex;
                align-items: center;
                justify-content: center;
                width: 45px;
                height: 45px;
                background: rgba(255, 255, 255, 0.1);
                border: 1px solid rgba(255, 255, 255, 0.2);
                border-radius: 50%;
                color: white;
                text-decoration: none;
                transition: all 0.3s ease;
                font-size: 1.2rem;
            }
            
            .social-link:hover {
                background: rgba(255, 255, 255, 0.2);
                border-color: rgba(255, 255, 255, 0.4);
                transform: translateY(-3px);
                color: white;
                box-shadow: 0 8px 20px rgba(0, 0, 0, 0.3);
            }
            
            .footer-links {
                list-style: none;
                padding: 0;
                margin: 0;
            }
            
            .footer-links li {
                margin-bottom: 0.8rem;
            }
            
            .footer-links a {
                color: rgba(255, 255, 255, 0.8);
                text-decoration: none;
                transition: all 0.3s ease;
                display: inline-block;
                position: relative;
            }
            
            .footer-links a::before {
                content: '';
                position: absolute;
                bottom: -2px;
                left: 0;
                width: 0;
                height: 1px;
                background: white;
                transition: width 0.3s ease;
            }
            
            .footer-links a:hover {
                color: white;
                transform: translateX(5px);
            }
            
            .footer-links a:hover::before {
                width: 100%;
            }
            
            .contact-info {
                display: flex;
                flex-direction: column;
                gap: 1rem;
            }
            
            .contact-item {
                display: flex;
                align-items: center;
                gap: 0.8rem;
                color: rgba(255, 255, 255, 0.8);
            }
            
            .contact-item i {
                color: rgba(255, 255, 255, 0.6);
                font-size: 1.1rem;
                min-width: 20px;
            }
            
            .contact-item span {
                line-height: 1.4;
            }
            
            .newsletter-section {
                background: rgba(255, 255, 255, 0.05);
                border: 1px solid rgba(255, 255, 255, 0.1);
                border-radius: 16px;
                padding: 2rem;
                backdrop-filter: blur(10px);
                -webkit-backdrop-filter: blur(10px);
            }
            
            .newsletter-title {
                color: white;
                font-weight: 600;
                margin-bottom: 0.5rem;
            }
            
            .newsletter-description {
                color: rgba(255, 255, 255, 0.7);
                margin-bottom: 0;
            }
            
            .newsletter-form .form-control {
                background: rgba(255, 255, 255, 0.1);
                border: 1px solid rgba(255, 255, 255, 0.2);
                color: white;
                border-radius: 25px 0 0 25px;
                padding: 0.75rem 1.5rem;
            }
            
            .newsletter-form .form-control::placeholder {
                color: rgba(255, 255, 255, 0.6);
            }
            
            .newsletter-form .form-control:focus {
                background: rgba(255, 255, 255, 0.15);
                border-color: rgba(255, 255, 255, 0.4);
                box-shadow: 0 0 0 3px rgba(255, 255, 255, 0.1);
                color: white;
            }
            
            .newsletter-form .btn {
                background: linear-gradient(135deg, #08194D, #1a4b8c);
                border: none;
                border-radius: 0 25px 25px 0;
                padding: 0.75rem 1.5rem;
                font-weight: 600;
                transition: all 0.3s ease;
            }
            
            .newsletter-form .btn:hover {
                background: linear-gradient(135deg, #1a4b8c, #08194D);
                transform: translateY(-2px);
                box-shadow: 0 8px 20px rgba(8, 25, 77, 0.3);
            }
            
            .bottom-footer {
                border-top: 1px solid rgba(255, 255, 255, 0.1);
                padding-top: 2rem;
            }
            
            .copyright-text {
                color: rgba(255, 255, 255, 0.7);
                margin: 0;
            }
            
            .footer-bottom-links {
                list-style: none;
                padding: 0;
                margin: 0;
                display: flex;
                gap: 1.5rem;
                justify-content: flex-end;
            }
            
            .footer-bottom-links a {
                color: rgba(255, 255, 255, 0.7);
                text-decoration: none;
                font-size: 0.9rem;
                transition: color 0.3s ease;
            }
            
            .footer-bottom-links a:hover {
                color: white;
            }
            
            /* Footer contact email: remove underline and match footer text color */
            .footer .contact-item a {
                text-decoration: none;
                color: rgba(255, 255, 255, 0.8);
            }
            .footer .contact-item a:hover {
                color: white;
            }
            
            /* Footer Responsive Design */
            @media (max-width: 991.98px) {
                .footer {
                    padding: 3rem 0 1.5rem;
                }
                
                .newsletter-section {
                    padding: 1.5rem;
                }
                
                .footer-bottom-links {
                    justify-content: center;
                    margin-top: 1rem;
                }
                
                .copyright-text {
                    text-align: center;
                }
            }
            
            /* Partners Section */
            .partners-grid {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
                gap: 2rem;
                margin-top: 3rem;
            }

            .partner-item {
                background: rgba(255, 255, 255, 0.1);
                backdrop-filter: blur(15px);
                border-radius: 12px;
                padding: 2rem;
                text-align: center;
                border: 1px solid rgba(255, 255, 255, 0.2);
                transition: all 0.3s ease;
            }

            .partner-item:hover {
                transform: translateY(-5px);
                background: rgba(255, 255, 255, 0.15);
                border-color: rgba(255, 255, 255, 0.4);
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
                overflow: hidden;
            }

            .partner-logo img {
                width: 100%;
                height: 100%;
                object-fit: contain;
                border-radius: 50%;
            }

            .partner-name {
                color: white;
                font-size: 1.1rem;
                font-weight: 600;
            }

            /* Contact responsive styles moved to responsive-rtl.css */

            /* General responsive styles moved to responsive-rtl.css */
            



            /* View More Link Styles */
            .view-more-link {
                display: inline-flex;
                align-items: center;
                gap: 8px;
                color: #00d4ff;
                text-decoration: none;
                font-weight: 500;
                transition: all 0.3s ease;
                border-radius: 8px;
                padding: 8px 0;
            }

            .view-more-link:hover {
                color: #ffffff;
                background: linear-gradient(135deg, #00d4ff 0%, #1a4b8c 100%);
                transform: translateY(-2px) scale(1.05);
                box-shadow: 0 8px 25px rgba(0, 212, 255, 0.3);
                padding: 8px 16px;
            }

            .view-more-link i {
                font-size: 16px;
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

            /* Exhibition Modal Styles - DISABLED (now using separate detail page) */
            /*
            .exhibition-modal .modal-content {
                background: linear-gradient(135deg, #1a4b8c 0%, #0f3460 100%);
                border: none;
                border-radius: 15px;
                color: white;
            }

            .exhibition-modal .modal-header {
                border-bottom: 1px solid rgba(255, 255, 255, 0.2);
                padding: 20px 25px;
                display: flex;
                justify-content: space-between;
                align-items: center;
            }

            .exhibition-modal[dir="rtl"] .modal-header {
                flex-direction: row-reverse;
            }

            .exhibition-modal[dir="rtl"] .modal-title {
                text-align: right;
            }

            /* RTL Support for Modal Header */
            [dir="rtl"] .modal-header .btn-close {
                order: 1 !important;
            }
            
            [dir="rtl"] .modal-header .modal-title {
                order: 2 !important;
                text-align: right;
            }

            .exhibition-modal .modal-title {
                color: white;
                font-weight: 600;
            }

            .exhibition-modal .modal-body {
                padding: 25px;
            }

            .exhibition-modal[dir="rtl"] .modal-body {
                text-align: right;
            }

            .exhibition-details .detail-row {
                margin-bottom: 15px;
                padding: 10px 0;
                border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            }

            .exhibition-details .detail-row:last-child {
                border-bottom: none;
            }

            .exhibition-details strong {
                color: #00d4ff;
                display: block;
                margin-bottom: 5px;
                font-size: 0.9rem;
            }

            .exhibition-details span, .exhibition-details p {
                color: #e0e0e0;
                margin: 0;
            }

            .exhibition-modal .modal-footer {
                border-top: 1px solid rgba(255, 255, 255, 0.2);
                padding: 20px 25px;
            }

            .exhibition-modal .modal-footer h6 {
                color: #00d4ff;
                margin-bottom: 15px;
            }

            .quick-actions {
                display: flex;
                gap: 10px;
                flex-wrap: wrap;
            }

            .exhibition-modal .btn-close-white {
                background: white;
                border-radius: 50%;
                width: 40px;
                height: 40px;
                display: flex;
                align-items: center;
                justify-content: center;
                border: none;
                position: relative;
            }

            .exhibition-modal .btn-close-white::before {
                content: '×';
                color: #1a4b8c;
                font-size: 24px;
                font-weight: bold;
                line-height: 1;
            }

            .exhibition-modal .btn-close-white:hover {
                background: #f0f0f0;
                transform: scale(1.1);
            }

            .exhibition-modal .btn-close-white:hover::before {
                color: #0f3460;
                transform: scale(1.1);
            }

            /* Exhibition modal header without close button */
            .exhibition-modal .modal-header {
                justify-content: center !important;
            }

            .exhibition-modal .modal-title {
                text-align: center !important;
                width: 100% !important;
            }
            */

            /* Featured Video Section Styles */
            .featured-video-container {
                position: relative;
                border-radius: 15px;
                overflow: hidden;
                box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            }

            .video-wrapper {
                border-radius: 15px;
                overflow: hidden;
            }

            .video-wrapper iframe,
            .video-wrapper video {
                border-radius: 15px;
            }

            .video-details {
                padding: 20px 0;
            }

            .video-details .video-title {
                color: white;
                font-size: 2rem;
                font-weight: 700;
                margin-bottom: 20px;
                line-height: 1.3;
            }

            .video-meta {
                display: flex;
                flex-wrap: wrap;
                gap: 10px;
                margin-bottom: 20px;
            }

            .video-meta .badge {
                font-size: 0.9rem;
                padding: 8px 12px;
            }

            .video-description .video-desc {
                color: rgba(255, 255, 255, 0.9);
                font-size: 1.1rem;
                line-height: 1.7;
                margin: 0;
            }

            .video-category .badge {
                background: rgba(255, 255, 255, 0.1);
                color: white;
                border: 1px solid rgba(255, 255, 255, 0.3);
                font-size: 0.9rem;
                padding: 8px 12px;
            }

            .video-actions {
                display: flex;
                flex-wrap: wrap;
                gap: 15px;
                margin-top: 30px;
            }

            .video-actions .btn {
                padding: 12px 24px;
                font-weight: 600;
                border-radius: 8px;
                transition: all 0.3s ease;
            }

            .video-actions .btn-light {
                background: white;
                color: #1a4b8c;
                border: none;
            }

            .video-actions .btn-light:hover {
                background: #f8f9fa;
                transform: translateY(-2px);
                box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
            }

            .video-actions .btn-outline-light {
                background: transparent;
                color: white;
                border: 2px solid white;
            }

            .video-actions .btn-outline-light:hover {
                background: white;
                color: #1a4b8c;
                transform: translateY(-2px);
                box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
            }

            .video-placeholder-large {
                border-radius: 15px;
                background: linear-gradient(135deg, rgba(255,255,255,0.1), rgba(255,255,255,0.05));
                border: 2px dashed rgba(255,255,255,0.3);
            }

            /* Video responsive styles moved to responsive-rtl.css */

            /* Video Modal Styles */
            .video-modal .modal-content {
                background: linear-gradient(135deg, #1a4b8c 0%, #0f3460 100%);
                border: none;
                border-radius: 15px;
                color: white;
            }

            .video-modal .modal-header {
                border-bottom: 1px solid rgba(255, 255, 255, 0.2);
                padding: 20px 25px;
                display: flex;
                justify-content: space-between;
                align-items: center;
            }

            .video-modal[dir="rtl"] .modal-header {
                flex-direction: row-reverse;
            }

            .video-modal[dir="rtl"] .modal-title {
                text-align: right;
            }

            .video-modal .modal-title {
                color: white;
                font-weight: 600;
            }

            .video-modal .modal-body {
                padding: 25px;
            }

            .video-container {
                margin-bottom: 20px;
            }

            .video-iframe {
                width: 100%;
                height: 400px;
                border-radius: 10px;
            }

            .video-player {
                width: 100%;
                height: 400px;
                border-radius: 10px;
            }

            .no-video {
                text-align: center;
                padding: 60px 20px;
                color: rgba(255, 255, 255, 0.6);
            }

            .no-video i {
                font-size: 64px;
                color: #00d4ff;
                margin-bottom: 20px;
            }

            .no-video p {
                margin: 0;
                font-size: 1.1rem;
            }

            .video-description {
                padding: 20px;
                border-radius: 10px;
                margin-top: 20px;
            }

            .video-description h6 {
                color: #00d4ff;
                margin-bottom: 10px;
                font-weight: 600;
            }

            .video-description p {
                color: #e0e0e0;
                margin: 0;
                line-height: 1.6;
            }

            .video-modal .modal-footer {
                border-top: 1px solid rgba(255, 255, 255, 0.2);
                padding: 20px 25px;
            }

            .video-modal .btn-close-white {
                background: white;
                border-radius: 50%;
                width: 40px;
                height: 40px;
                display: flex;
                align-items: center;
                justify-content: center;
                border: none;
                position: relative;
            }

            .video-modal .btn-close-white::before {
                content: '×';
                color: #1a4b8c;
                font-size: 24px;
                font-weight: bold;
                line-height: 1;
            }

            .video-modal .btn-close-white:hover {
                background: #f0f0f0;
                transform: scale(1.1);
            }

            .video-modal .btn-close-white:hover::before {
                color: #0f3460;
                transform: scale(1.1);
            }

            /* Loading animation */
            @keyframes spin {
                0% { transform: rotate(0deg); }
                100% { transform: rotate(360deg); }
            }

            /* Video iframe responsive styles moved to responsive-rtl.css */

            /* Media Section Styles */
            .media-section {
                background: rgba(255, 255, 255, 0.1);
                border-radius: 15px;
                padding: 25px;
                height: 100%;
                backdrop-filter: blur(10px);
                border: 1px solid rgba(255, 255, 255, 0.2);
            }

            .media-section-title {
                color: #00d4ff;
                font-size: 1.4rem;
                font-weight: 600;
                margin-bottom: 20px;
                display: flex;
                align-items: center;
            }

            .media-card {
                background: rgba(255, 255, 255, 0.1);
                border-radius: 12px;
                overflow: hidden;
                transition: all 0.3s ease;
                height: 100%;
                border: 1px solid rgba(255, 255, 255, 0.1);
            }

            .media-card:hover {
                transform: translateY(-5px);
                box-shadow: 0 10px 30px rgba(0, 212, 255, 0.2);
                border-color: #00d4ff;
            }

            .media-thumbnail {
                position: relative;
                height: 150px;
                overflow: hidden;
            }

            .media-thumbnail img {
                width: 100%;
                height: 100%;
                object-fit: cover;
                transition: transform 0.3s ease;
            }

            .media-card:hover .media-thumbnail img {
                transform: scale(1.05);
            }

            .play-overlay, .photo-overlay {
                position: absolute;
                top: 50%;
                left: 50%;
                transform: translate(-50%, -50%);
                background: rgba(0, 212, 255, 0.9);
                border-radius: 50%;
                width: 50px;
                height: 50px;
                display: flex;
                align-items: center;
                justify-content: center;
                opacity: 0;
                transition: all 0.3s ease;
            }

            .media-card:hover .play-overlay,
            .media-card:hover .photo-overlay {
                opacity: 1;
            }

            .play-overlay i, .photo-overlay i {
                color: white;
                font-size: 24px;
            }

            /* RTL Support for Photo Modal */
            [dir="rtl"] .modal-header .btn-close {
                order: 1 !important;
            }
            
            [dir="rtl"] .modal-header .modal-title {
                order: 2 !important;
                text-align: right;
            }

            .video-placeholder, .photo-placeholder {
                width: 100%;
                height: 100%;
                background: linear-gradient(135deg, #1a4b8c 0%, #0f3460 100%);
                display: flex;
                align-items: center;
                justify-content: center;
                color: #00d4ff;
            }

            .video-placeholder i, .photo-placeholder i {
                font-size: 48px;
            }

            .media-content {
                padding: 15px;
            }

            .media-title {
                color: white;
                font-size: 1rem;
                font-weight: 600;
                margin-bottom: 8px;
                line-height: 1.3;
            }

            .media-description {
                color: rgba(255, 255, 255, 0.8);
                font-size: 0.85rem;
                margin: 0;
                line-height: 1.4;
            }

            .no-media {
                text-align: center;
                padding: 40px 20px;
                color: rgba(255, 255, 255, 0.6);
            }

            .no-media i {
                font-size: 48px;
                color: #00d4ff;
                margin-bottom: 15px;
            }

            .no-media p {
                margin: 0;
                font-size: 1rem;
            }

            /* Media responsive styles moved to responsive-rtl.css */

            /* Exhibition Card Image Styles - Same as exhibitions page */
            .card-image-container {
                position: relative;
                padding-top: 60%;
                overflow: hidden;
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

            .card:hover .card-image {
                transform: scale(1.05);
            }

            /* RTL Language specific styling for exhibition card images */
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

            html[lang="ar"] .card:hover .card-image,
            html[lang="ku"] .card:hover .card-image {
                transform: scale(1.05);
            }

            /* News card image styling - ensure consistent display across all languages */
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

            .card:hover .card-image {
                transform: scale(1.05);
            }

            /* Prevent horizontal scroll on mobile RTL (homepage only) */
            @media (max-width: 991.98px) {
                html[dir="rtl"],
                html[dir="rtl"] body {
                    overflow-x: hidden !important;
                    max-width: 100% !important;
                }

                /* Ensure dark background on iPhone in RTL mobile */
                html[dir="rtl"] {
                    background-color: #08194D !important;
                }

                html[dir="rtl"] body {
                    position: relative;
                    left: 0;
                    right: 0;
                }
            }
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

                <!-- Language Switcher (moved out of brand container to allow independent positioning) -->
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
                            <a class="nav-link active" href="index.php">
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

        <!-- Section 1: Hero Video Section -->
        <section class="hero-section">
            <?php if ($hero_video && $hero_video['video_file']): ?>
                <video class="hero-video" autoplay muted loop playsinline webkit-playsinline preload="auto">
                    <source src="uploads/<?= htmlspecialchars($hero_video['video_file']) ?>" type="video/mp4">
                    <!-- Fallback for browsers that don't support video -->
                    <div style="background: linear-gradient(135deg, #08194D, #1a4b8c); width: 100%; height: 100%; display: flex; align-items: center; justify-content: center;">
                        <div style="text-align: center; color: white;">
                            <i class="bi bi-play-circle" style="font-size: 4rem; margin-bottom: 1rem; opacity: 0.7;"></i>
                            <h2 style="font-size: 2rem; margin-bottom: 1rem;"><?= htmlspecialchars(getLocalizedContent($hero_video, 'title', $currentLang) ?? '') ?></h2>
                            <p style="font-size: 1.2rem; opacity: 0.8;"><?= htmlspecialchars(getLocalizedContent($hero_video, 'subtitle', $currentLang) ?? '') ?></p>
                        </div>
                    </div>
                </video>
            <?php else: ?>
                <!-- Fallback background when no video is available -->
                <div style="background: linear-gradient(135deg, #08194D, #1a4b8c); width: 100%; height: 100%; position: absolute; top: 0; left: 0;"></div>
            <?php endif; ?>
            <div class="hero-overlay"></div>
            <div class="hero-content <?= $currentLang === 'en' ? 'hero-content-left' : 'hero-content-right' ?>">
                <h1 class="hero-title">
                    <?= $hero_video ? htmlspecialchars(getLocalizedContent($hero_video, 'title', $currentLang) ?? '') : $t['hero_title'] ?>
                </h1>
                <h2 class="hero-subtitle">
                    <?= $hero_video ? htmlspecialchars(getLocalizedContent($hero_video, 'subtitle', $currentLang) ?? '') : $t['hero_subtitle'] ?>
                </h2>
                <p class="hero-description">
                    <?= $hero_video ? htmlspecialchars(getLocalizedContent($hero_video, 'description', $currentLang) ?? '') : $t['hero_description'] ?>
                </p>
                <?php if($hero_video && !empty($hero_video['link_url'])): ?>
                    <div class="hero-link mt-4">
                        <a href="<?= htmlspecialchars($hero_video['link_url']) ?>" target="_blank" class="btn btn-primary btn-lg">
                            <i class="bi bi-arrow-right"></i>
                            <?= $currentLang === 'ku' ? 'زیاتر بزانە' : ($currentLang === 'ar' ? 'اعرف المزيد' : 'Learn More') ?>
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </section>


        <!-- Section 2: Exhibitions Section -->
        <section class="section" id="exhibitions-section">
            <div class="container">
                <!-- Filters -->
                <div class="search-filters">
                    <form method="get" class="search-form" id="homepageSearchForm">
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
                
                <div class="section-header">
                    <h2 class="section-title"><?= $t['exhibitions_title'] ?></h2>
                    <p class="section-subtitle"><?= $t['exhibitions_subtitle'] ?></p>
                </div>
                
                <div class="row">
                    <?php if (empty($exhibitions_items)): ?>
                        <!-- No Exhibitions Available -->
                        <div class="col-12 text-center">
                            <div class="no-exhibitions-message">
                                <i class="bi bi-calendar-event" style="font-size: 4rem; color: rgba(255, 255, 255, 0.5); margin-bottom: 1rem;"></i>
                                <h3 style="color: rgba(255, 255, 255, 0.8);"><?= $t['no_exhibitions_available'] ?? 'No upcoming exhibitions available at the moment' ?></h3>
                                <p style="color: rgba(255, 255, 255, 0.6);"><?= $t['check_back_later'] ?? 'Please check back later for updates' ?></p>
                            </div>
                        </div>
                    <?php else: ?>
                        <?php foreach ($exhibitions_items as $item): ?>
                            <?php
                                $startDate = !empty($item['start_date']) ? new DateTime($item['start_date']) : new DateTime();
                                $cardData = [
                                    'title' => $item['title'],
                                    'description' => $item['description'],
                                    'venue' => $item['venue'] ?: 'Online Event',
                                    'country' => $item['country_name'],
                                    'start_date' => $startDate->format('Y-m-d'),
                                    'end_date' => $item['end_date'] ?? null,
                                    'category' => $item['category_name'],
                                    'website' => $item['website'] ?? '',
                                    'language' => $currentLang
                                ];
                            ?>
                            <div class="col-lg-4 col-md-6 mb-4">
                                <div class="card clickable-card" onclick="window.location.href='exhibition_detail.php?id=<?= $item['id'] ?>'">
                                    <div class="card-image-container position-relative">
                                        <?php if (!empty($item['image'])): ?>
                                            <?php 
                                            // Fix image path: if it starts with ../, replace with just the uploads part
                                            $image_path = $item['image'];
                                            if (strpos($image_path, '../uploads/') === 0) {
                                                $image_path = 'uploads/' . substr($image_path, 11); // Remove '../uploads/' and add 'uploads/'
                                            }
                                            ?>
                                            <img src="<?= htmlspecialchars($image_path) ?>" 
                                                class="card-image"
                                                alt="<?= htmlspecialchars(getLocalizedContent($item, 'title', $currentLang) ?? '') ?>"
                                                onerror="this.src='image/placeholder.jpg'">
                                        <?php else: ?>
                                            <img src="image/placeholder.jpg" class="card-image" alt="placeholder">
                                        <?php endif; ?>
                                        
                                        <?php if ($item['featured']): ?>
                                            <div class="featured-badge">⭐ <?= $t['featured'] ?? 'Featured' ?></div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="card-body">
                                        <h5 class="card-title"><?= htmlspecialchars(getLocalizedContent($item, 'title', $currentLang) ?? '') ?></h5>
                                        <p class="card-text"><?= htmlspecialchars(substr(getLocalizedContent($item, 'description', $currentLang), 0, 120)) ?>...</p>
                                        
                                        <div class="exhibition-meta">
                                            <?php if ($item['start_date']): ?>
                                                <small class="text-white d-block mb-1">
                                                    <i class="bi bi-calendar me-1"></i>
                                                    <?= $t['start_date'] ?? 'Start Date' ?>: <?= formatDate($item['start_date'], $currentLang) ?>
                                                </small>
                                            <?php endif; ?>
                                            
                                            <?php if ($item['end_date']): ?>
                                                <small class="text-white d-block mb-1">
                                                    <i class="bi bi-calendar-check me-1"></i>
                                                    <?= $t['end_date'] ?? 'End Date' ?>: <?= formatDate($item['end_date'], $currentLang) ?>
                                                </small>
                                            <?php endif; ?>
                                            
                                            <?php if ($item['venue']): ?>
                                                <small class="text-white d-block mb-1">
                                                    <i class="bi bi-geo-alt me-1"></i>
                                                    <strong><?= $t['location'] ?? 'Location' ?>:</strong> <?= htmlspecialchars($item['venue']) ?>
                                                </small>
                                            <?php endif; ?>
                                            
                                            <?php if ($item['country_name']): ?>
                                                <small class="text-white d-block mb-1">
                                                    <i class="bi bi-flag me-1"></i>
                                                    <strong><?= $t['country'] ?? 'Country' ?>:</strong> <?= htmlspecialchars($item['country_name']) ?>
                                                </small>
                                            <?php endif; ?>
                                            
                                            <?php if ($item['category_name']): ?>
                                                <small class="text-white d-block mb-2">
                                                    <i class="bi bi-tag me-1"></i>
                                                    <strong><?= $t['category'] ?? 'Category' ?>:</strong> <?= htmlspecialchars($item['category_name']) ?>
                                                </small>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <div class="d-flex justify-content-between align-items-center">
                                            <a href="exhibition_detail.php?id=<?= $item['id'] ?>" class="view-more-link" onclick="event.stopPropagation();">
                                                <i class="bi bi-eye"></i> <?= $t['view_more'] ?? 'More information...' ?>
                                            </a>
                                            
                                            <?php
                                            $startDate = !empty($item['start_date']) ? new DateTime($item['start_date']) : new DateTime();
                                            $whatsappMessage = "Exhibition Details\n══════════════\n📅 *Event:* " . htmlspecialchars($item['title']) . "\n📍 *Location:* " . htmlspecialchars($item['venue'] ?: 'Online Event') . "\n🌍 *Country:* " . htmlspecialchars($item['country_name']) . "\n▫️ *Start Date:* " . $startDate->format('Y-m-d') . "\n══════════════\nTashawan Group ✨";
                                            ?>
                                            <a href="https://wa.me/9647500223022?text=<?= urlencode($whatsappMessage) ?>" onclick="event.stopPropagation();" 
                                            class="whatsapp-btn" 
                                            target="_blank">
                                                <i class="bi bi-whatsapp"></i>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                <!-- View All Button moved to bottom of section -->
                <div class="d-flex justify-content-end align-items-center mt-4">
                    <a href="<?= getLanguageUrl('exhibitions.php') ?>" class="btn btn-outline-light">
                        <i class="bi bi-arrow-right me-2"></i>
                        <?php 
                        if ($currentLang === 'ku') {
                            echo 'هەموو پێشانگاکان ببینە';
                        } else {
                            echo $t['view_all_exhibitions'] ?? 'View All Exhibitions';
                        }
                        ?>
                    </a>
                </div>
            </div>
        </section>

        <!-- Section 3: Videos Section -->
        <section class="section video-section" style="padding-bottom: 0;">
            <div class="container">
                <div class="section-header">
                    <!-- Videos title removed as requested -->
                </div>
                
                <?php if (!empty($videos_items)): ?>
                    <?php $featured_video = $videos_items[0]; // Get the first featured video ?>
                    <div class="row align-items-start">
                        <!-- Video Column -->
                        <div class="col-lg-6 col-md-12">
                            <div class="featured-video-container">
                                <?php if (!empty($featured_video['video_url'])): ?>
                                    <?php 
                                    $video_url = $featured_video['video_url'];
                                    // Check if it's a YouTube URL and convert to embed
                                    if (strpos($video_url, 'youtube.com/watch') !== false) {
                                        $video_id = parse_url($video_url, PHP_URL_QUERY);
                                        parse_str($video_id, $params);
                                        $video_url = 'https://www.youtube.com/embed/' . $params['v'];
                                    } elseif (strpos($video_url, 'youtu.be') !== false) {
                                        $video_id = basename(parse_url($video_url, PHP_URL_PATH));
                                        $video_url = 'https://www.youtube.com/embed/' . $video_id;
                                    }
                                    ?>
                                    <div class="ratio ratio-16x9 video-wrapper">
                                        <iframe src="<?= htmlspecialchars($video_url) ?>" 
                                                title="<?= htmlspecialchars($featured_video['title']) ?>"
                                                allowfullscreen
                                                style="border-radius: 15px;">
                                        </iframe>
                                    </div>
                                <?php elseif (!empty($featured_video['video_file']) && file_exists('uploads/' . $featured_video['video_file'])): ?>
                                    <div class="ratio ratio-16x9 video-wrapper">
                                        <video controls style="border-radius: 15px; object-fit: cover;">
                                            <source src="uploads/<?= htmlspecialchars($featured_video['video_file']) ?>" type="video/mp4">
                                            Your browser does not support the video tag.
                                        </video>
                                    </div>
                                <?php else: ?>
                                    <div class="video-placeholder-large d-flex align-items-center justify-content-center" 
                                        style="background: linear-gradient(135deg, rgba(255,255,255,0.1), rgba(255,255,255,0.05)); border-radius: 15px; border: 2px dashed rgba(255,255,255,0.3); height: 400px;">
                                        <div class="text-center">
                                            <i class="bi bi-play-circle text-white" style="font-size: 4rem; opacity: 0.7;"></i>
                                            <p class="text-white-50 mt-2 mb-0">Video Coming Soon</p>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="video-details mt-3">
                                <h3 class="text-white mb-2 video-title">
                                    <?= htmlspecialchars($featured_video['title']) ?>
                                </h3>
                                <div class="video-description">
                                    <p class="text-white-50 mb-0 video-desc">
                                        <?= nl2br(htmlspecialchars($featured_video['description'])) ?>
                                    </p>
                                </div>
                                <?php if (!empty($featured_video['category'])): ?>
                                    <div class="video-category mt-3">
                                        <span class="badge bg-outline-light">
                                            <i class="bi bi-tag me-1"></i>
                                            <?= htmlspecialchars($featured_video['category']) ?>
                                        </span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Side Photos Column: load from DB (homepage_side_photos) -->
                        <div class="col-lg-6 col-md-12">
                            <div class="row g-3">
                                <?php
                                try {
                                    $side_stmt = $pdo->prepare("SELECT * FROM homepage_side_photos WHERE active = 1 ORDER BY position ASC LIMIT 2");
                                    $side_stmt->execute();
                                    $side_photos = $side_stmt->fetchAll(PDO::FETCH_ASSOC);
                                } catch (PDOException $e) {
                                    $side_photos = [];
                                    error_log('Side photos query failed: ' . $e->getMessage());
                                }

                                // Ensure we render exactly two slots; fallback to placeholders
                                for ($i = 0; $i < 2; $i++):
                                    $item = $side_photos[$i] ?? null;
                                    $image_path = $item['image_path'] ?? 'image/placeholder.jpg';
                                    $link_url = $item['link_url'] ?? '';
                                ?>
                            <div class="col-12 col-md-6">
                                <div class="homepage-side-photo-container" style="border-radius: 15px; overflow: hidden; height: 420px;">
                                    <?php if (!empty($link_url)): ?>
                                        <a href="<?= htmlspecialchars($link_url) ?>" target="_blank" rel="noopener">
                                            <img src="<?= htmlspecialchars($image_path) ?>" alt="Side Photo <?= $i+1 ?>" class="homepage-side-photo" style="width:100%; height:100%; object-fit: cover;">
                                        </a>
                                    <?php else: ?>
                                        <img src="<?= htmlspecialchars($image_path) ?>" alt="Side Photo <?= $i+1 ?>" class="homepage-side-photo" style="width:100%; height:100%; object-fit: cover;">
                                    <?php endif; ?>
                                </div>
                            </div>
                                <?php endfor; ?>
                            </div>
                        </div>
                    </div>
                    
                <?php else: ?>
                    <div class="text-center py-5">
                        <i class="bi bi-camera-video text-white-50" style="font-size: 4rem;"></i>
                        <h4 class="text-white-50 mt-3">No videos available</h4>
                        <p class="text-white-50">Check back later for new content.</p>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <!-- Section 4: News Section -->
        <section class="section news-section" style="background: rgba(255, 255, 255, 0.05); padding-top: 0;">
            <div class="container">
                <div class="section-header">
                    <h2 class="section-title"><?= $t['news_title'] ?></h2>
                    <p class="section-subtitle"><?= $t['news_subtitle'] ?></p>
                </div>
                <div class="row">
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
                        <?php foreach ($news_items as $item): ?>
                            <div class="col-lg-4 col-md-6 mb-4">
                                <div class="card clickable-card" onclick="window.location.href='news_detail.php?id=<?= $item['id'] ?>'">
                                    <div class="card-image-container position-relative">
                                        <?php if (!empty($item['image'])): ?>
                                            <?php 
                                            // Fix image path: if it starts with ../, replace with just the uploads part
                                            $image_path = $item['image'];
                                            if (strpos($image_path, '../uploads/') === 0) {
                                                $image_path = 'uploads/' . substr($image_path, 11); // Remove '../uploads/' and add 'uploads/'
                                            }
                                            ?>
                                            <img src="<?= htmlspecialchars($image_path) ?>" 
                                                class="card-image"
                                                alt="<?= htmlspecialchars(getLocalizedContent($item, 'title', $currentLang) ?? '') ?>">
                                        <?php else: ?>
                                            <!-- Default news image placeholder -->
                                            <div class="card-image" style="background: linear-gradient(135deg, #08194D 0%, #1a4b8c 100%); display: flex; align-items: center; justify-content: center; color: white;">
                                                <i class="bi bi-newspaper" style="font-size: 3rem; opacity: 0.7;"></i>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <?php if ($item['featured']): ?>
                                            <div class="featured-badge">⭐ <?= $t['featured'] ?? 'Featured' ?></div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="card-body">
                                        <h5 class="card-title"><?= htmlspecialchars(getLocalizedContent($item, 'title', $currentLang) ?? '') ?></h5>
                                        <p class="card-text"><?= htmlspecialchars(substr(getLocalizedContent($item, 'summary', $currentLang), 0, 120)) ?>...</p>
                                        
                                        <div class="news-meta">
                                            <?php if ($item['created_at']): ?>
                                                <small class="text-muted d-block mb-1">
                                                    <i class="bi bi-calendar me-1"></i>
                                                    <?= $t['published_date'] ?? 'Published' ?>: <?= formatDate($item['created_at'], $currentLang) ?>
                                                </small>
                                            <?php endif; ?>
                                            
                                            <?php if ($item['category']): ?>
                                                <small class="text-muted d-block mb-1">
                                                    <i class="bi bi-tag me-1"></i>
                                                    <?= htmlspecialchars($item['category']) ?>
                                                </small>
                                            <?php endif; ?>
                                            
                                            <?php if ($item['author']): ?>
                                                <small class="text-muted d-block mb-2">
                                                    <i class="bi bi-person me-1"></i>
                                                    <?= htmlspecialchars($item['author']) ?>
                                                </small>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <a href="news_detail.php?id=<?= $item['id'] ?>" class="btn-view-more" onclick="event.stopPropagation();"><?= $t['read_more'] ?? 'Read More' ?></a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <!-- Section 5: 3Expo Section -->
        <section class="section expo-section">
            <div class="container">
                <div class="section-header">
                    <h2 class="section-title"><?= $t['expo_title'] ?></h2>
                    <p class="section-subtitle"><?= $t['expo_subtitle'] ?></p>
                </div>
                
                <?php if (!empty($expo_videos)): ?>
                    <!-- New 3-column 3Expo videos grid -->
                    <div class="row">
                        <?php for ($i = 0; $i < 3; $i++): ?>
                            <?php if (!isset($expo_videos[$i])) break; ?>
                            <?php $video = $expo_videos[$i]; ?>
                            <div class="col-lg-4 col-md-6 mb-4">
                                <div class="card clickable-card" onclick="openExpoVideoModal('<?= htmlspecialchars($video['video_url'] ?? '') ?>', '<?= htmlspecialchars(getLocalizedContent($video, 'title', $currentLang) ?? '') ?>')">
                                    <div class="position-relative" style="width: 100%; border-radius: 16px; overflow: hidden;">
                                        <?php if (!empty($video['thumbnail']) && file_exists('uploads/' . $video['thumbnail'])): ?>
                                            <img src="uploads/<?= htmlspecialchars($video['thumbnail']) ?>" 
                                                alt="<?= htmlspecialchars(getLocalizedContent($video, 'title', $currentLang) ?? '') ?>"
                                                class="w-100" style="height: 220px; object-fit: cover;">
                                            <div class="position-absolute top-50 start-50 translate-middle">
                                                <i class="bi bi-play-circle text-white" style="font-size: 3rem; opacity: 0.85; text-shadow: 0 2px 4px rgba(0,0,0,0.5);"></i>
                                            </div>
                                        <?php else: ?>
                                            <?php 
                                            $video_url = $video['video_url'] ?? '';
                                            if ($video_url) {
                                                if (strpos($video_url, 'youtube.com/watch') !== false) {
                                                    $video_id = parse_url($video_url, PHP_URL_QUERY);
                                                    parse_str($video_id, $params);
                                                    $video_url = 'https://www.youtube.com/embed/' . ($params['v'] ?? '');
                                                } elseif (strpos($video_url, 'youtu.be') !== false) {
                                                    $video_id = basename(parse_url($video_url, PHP_URL_PATH));
                                                    $video_url = 'https://www.youtube.com/embed/' . $video_id;
                                                }
                                            }
                                            ?>
                                            <?php if (!empty($video_url)): ?>
                                                <iframe src="<?= htmlspecialchars($video_url) ?>" 
                                                        title="<?= htmlspecialchars(getLocalizedContent($video, 'title', $currentLang) ?? '') ?>"
                                                        allowfullscreen
                                                        style="border-radius: 16px; width: 100%; height: 220px;"></iframe>
                                            <?php else: ?>
                                                <div class="d-flex align-items-center justify-content-center" style="width: 100%; height: 220px; background: linear-gradient(135deg, rgba(255,255,255,0.1), rgba(255,255,255,0.05)); border-radius: 16px; border: 2px dashed rgba(255,255,255,0.3);">
                                                    <div class="text-center">
                                                        <i class="bi bi-play-circle text-white" style="font-size: 3rem; opacity: 0.7;"></i>
                                                    </div>
                                                </div>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </div>
                                    <div class="card-body">
                                        <h5 class="card-title" style="margin-bottom: 0.5rem;">
                                            <?= htmlspecialchars(getLocalizedContent($video, 'title', $currentLang) ?? '') ?>
                                        </h5>
                                        <p class="card-text" style="margin-bottom: 0;">
                                            <?= htmlspecialchars(substr(getLocalizedContent($video, 'description', $currentLang), 0, 90)) ?>...
                                        </p>
                                    </div>
                                </div>
                            </div>
                        <?php endfor; ?>
                    </div>
                    <!-- Mobile 3Expo Layout (Hidden on Desktop) -->
                    <div class="expo-mobile-container d-none">
                        <?php foreach ($expo_videos as $index => $video): ?>
                            <div class="expo-mobile-card">
                                <div class="expo-mobile-badge">
                                    <?= $index === 0 ? 'Featured' : 'Video ' . $index ?>
                                </div>
                                <div class="expo-mobile-video">
                                    <?php if (!empty($video['thumbnail']) && file_exists('uploads/' . $video['thumbnail'])): ?>
                                        <!-- Show thumbnail with play button overlay -->
                                        <div class="position-relative" style="width: 100%; height: 200px; border-radius: 15px; overflow: hidden; cursor: pointer;" 
                                            onclick="openExpoVideoModal('<?= htmlspecialchars($video['video_url'] ?? '') ?>', '<?= htmlspecialchars(getLocalizedContent($video, 'title', $currentLang) ?? '') ?>')">
                                            <img src="uploads/<?= htmlspecialchars($video['thumbnail']) ?>" 
                                                alt="<?= htmlspecialchars(getLocalizedContent($video, 'title', $currentLang) ?? '') ?>"
                                                style="width: 100%; height: 100%; object-fit: cover;">
                                            <div class="position-absolute top-50 start-50 translate-middle">
                                                <i class="bi bi-play-circle text-white" style="font-size: 3rem; opacity: 0.8; text-shadow: 0 2px 4px rgba(0,0,0,0.5);"></i>
                                            </div>
                                        </div>
                                    <?php elseif (!empty($video['video_url'])): ?>
                                        <?php 
                                        $video_url = $video['video_url'];
                                        // Check if it's a YouTube URL and convert to embed
                                        if (strpos($video_url, 'youtube.com/watch') !== false) {
                                            $video_id = parse_url($video_url, PHP_URL_QUERY);
                                            parse_str($video_id, $params);
                                            $video_url = 'https://www.youtube.com/embed/' . $params['v'];
                                        } elseif (strpos($video_url, 'youtu.be') !== false) {
                                            $video_id = basename(parse_url($video_url, PHP_URL_PATH));
                                            $video_url = 'https://www.youtube.com/embed/' . $video_id;
                                        }
                                        ?>
                                        <iframe src="<?= htmlspecialchars($video_url) ?>" 
                                                title="<?= htmlspecialchars(getLocalizedContent($video, 'title', $currentLang) ?? '') ?>"
                                                allowfullscreen
                                                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture">
                                        </iframe>
                                    <?php else: ?>
                                        <div class="d-flex align-items-center justify-content-center" style="width: 100%; height: 100%; background: linear-gradient(135deg, rgba(255,255,255,0.1), rgba(255,255,255,0.05)); border-radius: 15px; border: 2px dashed rgba(255,255,255,0.3);">
                                            <div class="text-center">
                                                <i class="bi bi-play-circle text-white" style="font-size: 3rem; opacity: 0.7;"></i>
                                                <p class="text-white-50 mt-2 mb-0"><?= htmlspecialchars(getLocalizedContent($video, 'title', $currentLang) ?? '') ?></p>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="expo-mobile-info">
                                    <h3 class="expo-mobile-title"><?= htmlspecialchars(getLocalizedContent($video, 'title', $currentLang) ?? '') ?></h3>
                                    <p class="expo-mobile-description"><?= htmlspecialchars(getLocalizedContent($video, 'description', $currentLang) ?? '') ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <!-- Desktop 3Expo Layout (Hidden on Mobile) -->
                    <div class="row d-none">
                        <!-- Large Video Column -->
                        <div class="col-lg-6 col-md-12 mb-4">
                            <?php if (isset($expo_videos[0])): ?>
                                <div class="expo-video-container">
                                    <div class="expo-video-large expo-video-overlay">
                                        <?php if (!empty($expo_videos[0]['thumbnail']) && file_exists('uploads/' . $expo_videos[0]['thumbnail'])): ?>
                                            <!-- Show thumbnail with play button overlay -->
                                            <div class="position-relative" style="width: 100%; height: 100%; border-radius: 16px; overflow: hidden; cursor: pointer;" 
                                                onclick="openExpoVideoModal('<?= htmlspecialchars($expo_videos[0]['video_url'] ?? '') ?>', '<?= htmlspecialchars(getLocalizedContent($expo_videos[0], 'title', $currentLang) ?? '') ?>')">
                                                <img src="uploads/<?= htmlspecialchars($expo_videos[0]['thumbnail']) ?>" 
                                                    alt="<?= htmlspecialchars(getLocalizedContent($expo_videos[0], 'title', $currentLang) ?? '') ?>"
                                                    style="width: 100%; height: 100%; object-fit: cover;">
                                                <div class="position-absolute top-50 start-50 translate-middle">
                                                    <i class="bi bi-play-circle text-white" style="font-size: 4rem; opacity: 0.8; text-shadow: 0 2px 4px rgba(0,0,0,0.5);"></i>
                                                </div>
                                            </div>
                                        <?php elseif (!empty($expo_videos[0]['video_url'])): ?>
                                            <?php 
                                            $video_url = $expo_videos[0]['video_url'];
                                            // Check if it's a YouTube URL and convert to embed
                                            if (strpos($video_url, 'youtube.com/watch') !== false) {
                                                $video_id = parse_url($video_url, PHP_URL_QUERY);
                                                parse_str($video_id, $params);
                                                $video_url = 'https://www.youtube.com/embed/' . $params['v'];
                                            } elseif (strpos($video_url, 'youtu.be') !== false) {
                                                $video_id = basename(parse_url($video_url, PHP_URL_PATH));
                                                $video_url = 'https://www.youtube.com/embed/' . $video_id;
                                            }
                                            ?>
                                            <iframe src="<?= htmlspecialchars($video_url) ?>" 
                                                    title="<?= htmlspecialchars(getLocalizedContent($expo_videos[0], 'title', $currentLang) ?? '') ?>"
                                                    allowfullscreen
                                                    style="border-radius: 16px; width: 100%; height: 100%;">
                                            </iframe>
                                        <?php else: ?>
                                            <div class="d-flex align-items-center justify-content-center" style="width: 100%; height: 100%; background: linear-gradient(135deg, rgba(255,255,255,0.1), rgba(255,255,255,0.05)); border-radius: 16px; border: 2px dashed rgba(255,255,255,0.3);">
                                                <div class="text-center">
                                                    <i class="bi bi-play-circle text-white" style="font-size: 4rem; opacity: 0.7;"></i>
                                                    <p class="text-white-50 mt-2 mb-0"><?= htmlspecialchars(getLocalizedContent($expo_videos[0], 'title', $currentLang) ?? '') ?></p>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="expo-video-info mt-3">
                                        <h4 class="text-white mb-2"><?= htmlspecialchars(getLocalizedContent($expo_videos[0], 'title', $currentLang) ?? '') ?></h4>
                                        <p class="text-white-50 mb-0"><?= htmlspecialchars(getLocalizedContent($expo_videos[0], 'description', $currentLang) ?? '') ?></p>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Smaller Videos Column -->
                        <div class="col-lg-6 col-md-12 mb-4">
                            <div class="expo-small-videos">
                                <?php for ($i = 1; $i < 3; $i++): ?>
                                    <?php if (isset($expo_videos[$i])): ?>
                                        <div class="expo-small-video-item mb-4">
                                            <div class="expo-video-small">
                                                <?php if (!empty($expo_videos[$i]['thumbnail']) && file_exists('uploads/' . $expo_videos[$i]['thumbnail'])): ?>
                                                    <!-- Show thumbnail with play button overlay -->
                                                    <div class="position-relative" style="width: 100%; height: 100%; border-radius: 12px; overflow: hidden; cursor: pointer;" 
                                                        onclick="openExpoVideoModal('<?= htmlspecialchars($expo_videos[$i]['video_url'] ?? '') ?>', '<?= htmlspecialchars(getLocalizedContent($expo_videos[$i], 'title', $currentLang) ?? '') ?>')">
                                                        <img src="uploads/<?= htmlspecialchars($expo_videos[$i]['thumbnail']) ?>" 
                                                            alt="<?= htmlspecialchars(getLocalizedContent($expo_videos[$i], 'title', $currentLang) ?? '') ?>"
                                                            style="width: 100%; height: 100%; object-fit: cover;">
                                                        <div class="position-absolute top-50 start-50 translate-middle">
                                                            <i class="bi bi-play-circle text-white" style="font-size: 2rem; opacity: 0.8; text-shadow: 0 2px 4px rgba(0,0,0,0.5);"></i>
                                                        </div>
                                                    </div>
                                                <?php elseif (!empty($expo_videos[$i]['video_url'])): ?>
                                                    <?php 
                                                    $video_url = $expo_videos[$i]['video_url'];
                                                    // Check if it's a YouTube URL and convert to embed
                                                    if (strpos($video_url, 'youtube.com/watch') !== false) {
                                                        $video_id = parse_url($video_url, PHP_URL_QUERY);
                                                        parse_str($video_id, $params);
                                                        $video_url = 'https://www.youtube.com/embed/' . $params['v'];
                                                    } elseif (strpos($video_url, 'youtu.be') !== false) {
                                                        $video_id = basename(parse_url($video_url, PHP_URL_PATH));
                                                        $video_url = 'https://www.youtube.com/embed/' . $video_id;
                                                    }
                                                    ?>
                                                    <iframe src="<?= htmlspecialchars($video_url) ?>" 
                                                            title="<?= htmlspecialchars(getLocalizedContent($expo_videos[$i], 'title', $currentLang) ?? '') ?>"
                                                            allowfullscreen
                                                            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                                                            style="border-radius: 12px; width: 100%; height: 100%; pointer-events: auto; touch-action: manipulation;">
                                                    </iframe>
                                                <?php else: ?>
                                                    <div class="d-flex align-items-center justify-content-center" style="width: 100%; height: 100%; background: linear-gradient(135deg, rgba(255,255,255,0.1), rgba(255,255,255,0.05)); border-radius: 12px; border: 2px dashed rgba(255,255,255,0.3);">
                                                        <div class="text-center">
                                                            <i class="bi bi-play-circle text-white" style="font-size: 2rem; opacity: 0.7;"></i>
                                                            <p class="text-white-50 mt-1 mb-0" style="font-size: 0.8rem;"><?= htmlspecialchars(getLocalizedContent($expo_videos[$i], 'title', $currentLang) ?? '') ?></p>
                                                        </div>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                            <div class="expo-video-info mt-2">
                                                <h6 class="text-white mb-1"><?= htmlspecialchars(getLocalizedContent($expo_videos[$i], 'title', $currentLang) ?? '') ?></h6>
                                                <p class="text-white-50 mb-0" style="font-size: 0.9rem;"><?= htmlspecialchars(substr(getLocalizedContent($expo_videos[$i], 'description', $currentLang), 0, 80)) ?>...</p>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                <?php endfor; ?>
                            </div>
                        </div>
                    </div>
                    </div>
                    <!-- View All 3Expo Videos Button -->
                    <div class="text-center mt-3">
                        <a href="<?= getLanguageUrl('3expo_videos.php') ?>" class="btn btn-outline-light btn-lg">
                            <i class="bi bi-collection-play me-1"></i>
                            <?= $currentLang === 'ar' ? 'عرض كل الفيديوهات' : ($currentLang === 'ku' ? 'هەموو پرۆگرامەکان ببینە' : 'View All Videos') ?>
                        </a>
                    </div>
                <?php else: ?>
                    <!-- Fallback when no 3expo videos are available -->
                    <div class="row">
                        <div class="col-12">
                            <div class="text-center py-5">
                                <i class="bi bi-camera-video text-white-50" style="font-size: 4rem;"></i>
                                <h4 class="text-white mt-3 mb-2">No 3Expo Videos Available</h4>
                                <p class="text-white-50">Check back soon for our latest 3Expo content.</p>
                            </div>
                        </div>
                    </div>
                    <!-- View All 3Expo Videos Button (visible even if empty) -->
                    <div class="text-center mt-3">
                        <a href="<?= getLanguageUrl('3expo_videos.php') ?>" class="btn btn-outline-light btn-lg">
                            <i class="bi bi-collection-play me-1"></i>
                            <?= $currentLang === 'ar' ? 'عرض كل الفيديوهات' : ($currentLang === 'ku' ? 'هەموو پرۆگرامەکان ببینە' : 'View All Videos') ?>
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <!-- Section 6: Media Section -->
        <section class="section media-wrapper-section" style="background: rgba(255, 255, 255, 0.05);">
            <div class="container">
                <div class="section-header">
                    <h2 class="section-title"><?= $t['media_title'] ?? 'Media' ?></h2>
                </div>
                
                <div class="row">
                    <!-- Videos Section -->
                    <div class="col-lg-6 mb-4">
                        <div class="media-section" onclick="window.location.href='<?= getLanguageUrl('videos.php') ?>'" style="cursor: pointer;">
                            <h3 class="media-section-title">
                                <i class="bi bi-play-circle me-2"></i>
                                <?= $t['videos_title'] ?? 'Videos' ?>
                            </h3>
                            <div class="row">
                                <?php if (!empty($media_videos_items)): ?>
                                    <?php foreach ($media_videos_items as $video): ?>
                                        <div class="col-md-6 mb-3">
                                            <div class="media-card" onclick="event.stopPropagation(); openVideoModal(<?= htmlspecialchars(json_encode([
                                                'title' => $video['title'],
                                                'description' => $video['description'],
                                                'video_url' => $video['video_url'],
                                                'video_file' => $video['video_file'],
                                                'thumbnail' => $video['thumbnail'],
                                                'language' => $currentLang
                                            ])) ?>)">
                                                <div class="media-thumbnail">
                                                    <?php 
                                                    // Generate YouTube thumbnail if no thumbnail is provided
                                                    $thumbnail_url = '';
                                                    if (!empty($video['thumbnail']) && file_exists('uploads/' . $video['thumbnail'])) {
                                                        $thumbnail_url = 'uploads/' . $video['thumbnail'];
                                                    } elseif (empty($video['thumbnail']) && !empty($video['video_url'])) {
                                                        if (strpos($video['video_url'], 'youtube.com/watch') !== false) {
                                                            $video_id = parse_url($video['video_url'], PHP_URL_QUERY);
                                                            parse_str($video_id, $query);
                                                            if (isset($query['v'])) {
                                                                $thumbnail_url = 'https://img.youtube.com/vi/' . $query['v'] . '/maxresdefault.jpg';
                                                            }
                                                        } elseif (strpos($video['video_url'], 'youtu.be/') !== false) {
                                                            $video_id = basename(parse_url($video['video_url'], PHP_URL_PATH));
                                                            $thumbnail_url = 'https://img.youtube.com/vi/' . $video_id . '/maxresdefault.jpg';
                                                        }
                                                    }
                                                    ?>
                                                    <?php if (!empty($thumbnail_url)): ?>
                                                        <img src="<?= htmlspecialchars($thumbnail_url) ?>" 
                                                            alt="<?= htmlspecialchars($video['title']) ?>" 
                                                            class="img-fluid"
                                                            style="width: 100%; height: 100%; object-fit: cover;"
                                                            onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                                    <?php endif; ?>
                                                    <div class="video-placeholder" style="<?= !empty($thumbnail_url) ? 'display: none;' : '' ?>">
                                                        <i class="bi bi-play-circle"></i>
                                                    </div>
                                                    <div class="play-overlay">
                                                        <i class="bi bi-play-circle-fill"></i>
                                                    </div>
                                                </div>
                                                <div class="media-content">
                                                    <h5 class="media-title"><?= htmlspecialchars($video['title']) ?></h5>
                                                    <?php if (!empty($video['description'])): ?>
                                                        <p class="media-description"><?= htmlspecialchars(substr($video['description'], 0, 80)) ?>...</p>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="col-12">
                                        <div class="no-media">
                                            <i class="bi bi-video"></i>
                                            <p><?= $t['no_videos'] ?? 'No videos available' ?></p>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Photos Section -->
                    <div class="col-lg-6 mb-4">
                        <div class="media-section" onclick="window.location.href='<?= getLanguageUrl('gallery.php') ?>'" style="cursor: pointer;">
                            <h3 class="media-section-title">
                                <i class="bi bi-camera me-2"></i>
                                <?= $t['photos_title'] ?? 'Photos' ?>
                            </h3>
                            <div class="row">
                                <?php
                                // Fetch photos from database
                                try {
                                    $photos_query = "SELECT * FROM photos 
                                                    WHERE status = 'published' 
                                                    ORDER BY featured DESC, sort_order ASC, created_at DESC 
                                                    LIMIT 2";
                                    $photos_stmt = $pdo->prepare($photos_query);
                                    $photos_stmt->execute();
                                    $photos = $photos_stmt->fetchAll(PDO::FETCH_ASSOC);
                                } catch (PDOException $e) {
                                    $photos = [];
                                    error_log("Photos database error: " . $e->getMessage());
                                }
                                ?>
                                
                                <?php if (!empty($photos)): ?>
                                    <?php foreach ($photos as $photo): ?>
                                        <div class="col-md-6 mb-3">
                                            <div class="media-card" onclick="event.stopPropagation(); openPhotoModal(<?= htmlspecialchars(json_encode([
                                                'id' => $photo['id'],
                                                'title' => getLocalizedContent($photo, 'title', $currentLang),
                                                'description' => getLocalizedContent($photo, 'description', $currentLang),
                                                'image_path' => $photo['image_path'],
                                                'category' => $photo['category']
                                            ])) ?>)">
                                                <div class="media-thumbnail">
                                                    <?php if (!empty($photo['image_path'])): ?>
                                                        <img src="<?= htmlspecialchars($photo['image_path']) ?>" 
                                                            alt="<?= htmlspecialchars(getLocalizedContent($photo, 'title', $currentLang) ?? '') ?>" 
                                                            class="img-fluid"
                                                            style="width: 100%; height: 100%; object-fit: cover;">
                                                    <?php else: ?>
                                                        <div class="photo-placeholder">
                                                            <i class="bi bi-camera"></i>
                                                        </div>
                                                    <?php endif; ?>
                                                    <div class="photo-overlay">
                                                        <i class="bi bi-eye"></i>
                                                    </div>
                                                </div>
                                                <div class="media-content">
                                                    <h5 class="media-title"><?= htmlspecialchars(getLocalizedContent($photo, 'title', $currentLang) ?? '') ?></h5>
                                                    <?php if (!empty(getLocalizedContent($photo, 'description', $currentLang))): ?>
                                                        <p class="media-description"><?= htmlspecialchars(substr(getLocalizedContent($photo, 'description', $currentLang), 0, 80)) ?>...</p>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="col-12">
                                        <div class="no-media">
                                            <i class="bi bi-camera"></i>
                                            <p><?= $t['no_photos'] ?? 'No photos available' ?></p>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>


        <!-- Section 7: Partners Section -->
        <section class="section partners-section">
            <div class="container">
                <div class="section-header">
                    <h2 class="section-title"><?= $t['partners_title'] ?></h2>
                    <p class="section-subtitle"><?= $t['partners_subtitle'] ?></p>
                </div>
                <div class="partners-grid">
                    <?php if (empty($featured_partners)): ?>
                        <!-- No Featured Partners Available -->
                        <div class="col-12 text-center">
                            <div class="no-partners-message">
                                <i class="bi bi-building" style="font-size: 4rem; color: rgba(255, 255, 255, 0.5); margin-bottom: 1rem;"></i>
                                <h3 style="color: rgba(255, 255, 255, 0.8);"><?= $t['no_featured_partners'] ?? 'No featured partners available at the moment' ?></h3>
                                <p style="color: rgba(255, 255, 255, 0.6);"><?= $t['check_back_later'] ?? 'Please check back later for updates' ?></p>
                            </div>
                        </div>
                    <?php else: ?>
                        <?php foreach ($featured_partners as $partner): ?>
                            <?php if (!empty($partner['website_url'])): ?>
                                <a href="<?= htmlspecialchars($partner['website_url']) ?>" target="_blank" class="partner-item partner-link">
                            <?php else: ?>
                                <div class="partner-item">
                            <?php endif; ?>
                                <div class="partner-logo">
                                    <?php if (!empty($partner['logo_path'])): ?>
                                        <?php 
                                        // Fix logo path: if it starts with ../, replace with just the uploads part
                                        $logo_path = $partner['logo_path'];
                                        if (strpos($logo_path, '../uploads/') === 0) {
                                            $logo_path = 'uploads/' . substr($logo_path, 11); // Remove '../uploads/' and add 'uploads/'
                                        }
                                        ?>
                                        <img src="<?= htmlspecialchars($logo_path) ?>" 
                                            alt="<?= htmlspecialchars(getLocalizedContent($partner, 'name', $currentLang) ?? '') ?>" 
                                            style="width: 100%; height: 100%; object-fit: contain;">
                                    <?php else: ?>
                                        <i class="bi bi-building"></i>
                                    <?php endif; ?>
                                </div>
                                <h5 class="partner-name"><?= htmlspecialchars(getLocalizedContent($partner, 'name', $currentLang) ?? '') ?></h5>
                            <?php if (!empty($partner['website_url'])): ?>
                                </a>
                            <?php else: ?>
                                </div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                
                <!-- View More Button -->
                <div class="text-center mt-4">
                    <a href="<?= getLanguageUrl('partners.php') ?>" class="btn-view-more">
                        <i class="bi bi-arrow-right me-2"></i>
                        <?= $t['view_more'] ?> <?= $t['partners'] ?>
                    </a>
                </div>
            </div>
        </section>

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
            // Photo Modal Function
            function openPhotoModal(photo) {
                console.log('Opening photo modal with data:', photo); // Debug log
                
                // Fix image path: if it starts with ../, replace with just the uploads part
                let imagePath = photo.image_path;
                if (imagePath && imagePath.indexOf('../uploads/') === 0) {
                    imagePath = 'uploads/' + imagePath.substring(11); // Remove '../uploads/' and add 'uploads/'
                }
                
                // Get current language direction
                const currentLang = '<?= $currentLang ?>';
                const isRTL = currentLang === 'ar' || currentLang === 'ku';
                
                const modal = document.createElement('div');
                modal.className = 'modal fade';
                modal.setAttribute('data-bs-backdrop', 'static');
                modal.setAttribute('data-bs-keyboard', 'false');
                modal.style.zIndex = '9999';
                
                // Set direction based on language
                if (isRTL) {
                    modal.setAttribute('dir', 'rtl');
                }
                
                modal.innerHTML = `
                    <div class="modal-dialog modal-xl modal-dialog-centered">
                        <div class="modal-content" style="background: linear-gradient(135deg, #08194D, #1a4b8c); border: none; border-radius: 15px; box-shadow: 0 20px 60px rgba(0,0,0,0.5);">
                            <div class="modal-header d-flex justify-content-between align-items-center" style="border-bottom: 1px solid rgba(255,255,255,0.2); padding: 1.5rem;">
                                <h5 class="modal-title text-white mb-0" style="font-size: 1.5rem; font-weight: 600; ${isRTL ? 'text-align: right; order: 2;' : 'order: 1;'}">${photo.title || 'Photo'}</h5>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close" style="font-size: 1.2rem; ${isRTL ? 'order: 1;' : 'order: 2;'}"></button>
                            </div>
                            <div class="modal-body" style="padding: 2rem;">
                                <div class="row">
                                    <div class="col-lg-8">
                                        <div class="main-photo-container text-center mb-4">
                                            <img id="main-photo" src="${imagePath}" alt="${photo.title}" style="max-width: 100%; max-height: 500px; border-radius: 10px; box-shadow: 0 10px 30px rgba(0,0,0,0.3);" onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
                                            <div style="display: none; padding: 2rem; color: white;">
                                                <i class="bi bi-image" style="font-size: 3rem; opacity: 0.5;"></i>
                                                <p class="mt-2">وێنەکە نەدۆزرایەوە</p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-lg-4">
                                        <div class="photo-details">
                                            ${photo.description ? `<div class="mb-3"><p class="text-white" style="opacity: 0.9; font-size: 1.1rem; line-height: 1.6;">${photo.description}</p></div>` : ''}
                                            ${photo.category ? `<div class="mb-3"><p class="text-white-50" style="font-size: 1rem;"><i class="bi bi-tag me-1"></i>${photo.category}</p></div>` : ''}
                                        </div>
                                    </div>
                                </div>
                                <div id="sub-photos-container" class="mt-4" style="display: none;">
                                    <h6 class="text-white mb-3">ئەلبومی وێنە</h6>
                                    <div id="sub-photos-gallery" class="row"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                `;
                
                document.body.appendChild(modal);
                const bsModal = new bootstrap.Modal(modal, {
                    backdrop: 'static',
                    keyboard: false
                });
                // Fetch sub-photos
                if (photo.id) {
                    fetch(`get_sub_photos.php?photo_id=${photo.id}`)
                        .then(response => response.json())
                        .then(subPhotos => {
                            if (subPhotos && subPhotos.length > 0) {
                                const subPhotosContainer = modal.querySelector('#sub-photos-container');
                                const subPhotosGallery = modal.querySelector('#sub-photos-gallery');
                                
                                subPhotosContainer.style.display = 'block';
                                
                                subPhotos.forEach((subPhoto, index) => {
                                    let subImagePath = subPhoto.image_path;
                                    if (subImagePath && subImagePath.indexOf('../uploads/') === 0) {
                                        subImagePath = 'uploads/' + subImagePath.substring(11);
                                    }
                                    
                                    const subPhotoCol = document.createElement('div');
                                    subPhotoCol.className = 'col-md-3 col-sm-4 col-6 mb-3';
                                    subPhotoCol.innerHTML = `
                                        <div class="sub-photo-item" onclick="changeMainPhoto('${subImagePath}')" style="cursor: pointer; border-radius: 8px; overflow: hidden; box-shadow: 0 4px 8px rgba(0,0,0,0.3); transition: transform 0.3s ease;">
                                            <img src="${subImagePath}" alt="Sub Photo ${index + 1}" style="width: 100%; height: 120px; object-fit: cover; transition: transform 0.3s ease;" onmouseover="this.style.transform='scale(1.05)'" onmouseout="this.style.transform='scale(1)'">
                                        </div>
                                    `;
                                    subPhotosGallery.appendChild(subPhotoCol);
                                });
                            }
                        })
                        .catch(error => {
                            console.log('No sub-photos found or error:', error);
                        });
                }
                
                bsModal.show();
                
                modal.addEventListener('hidden.bs.modal', function() {
                    document.body.removeChild(modal);
                });
            }
            
            // Function to change main photo when clicking sub-photos
            function changeMainPhoto(imagePath) {
                const mainPhoto = document.getElementById('main-photo');
                if (mainPhoto) {
                    mainPhoto.src = imagePath;
                    mainPhoto.style.display = 'block';
                    mainPhoto.nextElementSibling.style.display = 'none';
                }
            }

            // Video Modal Function
            function openVideoModal(video) {
                // Convert YouTube URL to embeddable format
                function getEmbedUrl(url) {
                    if (!url) return null;
                    
                    console.log('Original URL:', url);
                    
                    // YouTube watch URL
                    if (url.includes('youtube.com/watch?v=')) {
                        const videoId = url.split('v=')[1].split('&')[0];
                        const embedUrl = `https://www.youtube.com/embed/${videoId}`;
                        console.log('Converted to embed URL:', embedUrl);
                        return embedUrl;
                    }
                    
                    // YouTube short URL
                    if (url.includes('youtu.be/')) {
                        const videoId = url.split('youtu.be/')[1].split('?')[0];
                        const embedUrl = `https://www.youtube.com/embed/${videoId}`;
                        console.log('Converted to embed URL:', embedUrl);
                        return embedUrl;
                    }
                    
                    // Vimeo URL
                    if (url.includes('vimeo.com/')) {
                        const videoId = url.split('vimeo.com/')[1].split('?')[0];
                        const embedUrl = `https://player.vimeo.com/video/${videoId}`;
                        console.log('Converted to embed URL:', embedUrl);
                        return embedUrl;
                    }
                    
                    // If it's already an embed URL, return as is
                    if (url.includes('/embed/') || url.includes('player.vimeo.com')) {
                        console.log('Already embed URL:', url);
                        return url;
                    }
                    
                    console.log('Unknown URL format:', url);
                    return url;
                }
                
                const embedUrl = getEmbedUrl(video.video_url);
                console.log('Final embed URL:', embedUrl);
                
                // Create video modal HTML
                const modalHTML = `
                    <div class="modal fade" id="videoModal" tabindex="-1" aria-labelledby="videoModalLabel" aria-hidden="true">
                        <div class="modal-dialog modal-lg">
                            <div class="modal-content video-modal" dir="${video.language === 'ar' || video.language === 'ku' ? 'rtl' : 'ltr'}">
                                <div class="modal-header">
                                    <h5 class="modal-title" id="videoModalLabel">${video.title || (video.language === 'ku' ? 'ناونیشان بەردەست نییە' : video.language === 'ar' ? 'العنوان غير متوفر' : 'Title not available')}</h5>
                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>
                                <div class="modal-body">
                                    <div class="video-container">
                                        ${embedUrl ? `
                                            <div class="video-loading" style="text-align: center; padding: 40px; color: #00d4ff;">
                                                <i class="bi bi-hourglass-split" style="font-size: 48px; margin-bottom: 15px; animation: spin 1s linear infinite;"></i>
                                                <p>${video.language === 'ku' ? 'ڤیدیۆ باردەکرێت...' : video.language === 'ar' ? 'جاري تحميل الفيديو...' : 'Loading video...'}</p>
                                            </div>
                                            <iframe src="${embedUrl}" 
                                                    frameborder="0" 
                                                    allowfullscreen
                                                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                                                    class="video-iframe"
                                                    style="display: none; width: 100%; height: 400px;"
                                                    onload="setTimeout(() => { this.style.display='block'; this.previousElementSibling.style.display='none'; }, 1000);"
                                                    onerror="this.style.display='none'; this.previousElementSibling.style.display='none'; this.nextElementSibling.style.display='block';">
                                            </iframe>
                                            <div class="video-error" style="display: none; text-align: center; padding: 40px; color: #ff6b6b;">
                                                <i class="bi bi-exclamation-triangle" style="font-size: 48px; margin-bottom: 15px;"></i>
                                                <p>${video.language === 'ku' ? 'ڤیدیۆ بەردەست نییە یان نابێت پەخشی بکرێت' : video.language === 'ar' ? 'الفيديو غير متوفر أو لا يمكن تشغيله' : 'Video not available or cannot be played'}</p>
                                                <a href="${video.video_url}" target="_blank" class="btn btn-primary">
                                                    ${video.language === 'ku' ? 'لە یوتیوب ببینە' : video.language === 'ar' ? 'شاهد على يوتيوب' : 'Watch on YouTube'}
                                                </a>
                                            </div>
                                        ` : video.video_file ? `
                                            <video controls class="video-player" style="width: 100%; height: 400px;">
                                                <source src="uploads/${video.video_file}" type="video/mp4">
                                                ${video.language === 'ku' ? 'بەرنامەی وێبەکەت پشتگیری لە ڤیدیۆ ناکات' : video.language === 'ar' ? 'متصفحك لا يدعم تشغيل الفيديو' : 'Your browser does not support video playback'}
                                            </video>
                                        ` : `
                                            <div class="no-video">
                                                <i class="bi bi-video"></i>
                                                <p>${video.language === 'ku' ? 'ڤیدیۆ بەردەست نییە' : video.language === 'ar' ? 'الفيديو غير متوفر' : 'Video not available'}</p>
                                            </div>
                                        `}
                                    </div>
                                    ${video.description ? `
                                        <div class="video-description">
                                            <h6>${video.language === 'ku' ? 'ناوەڕۆک' : video.language === 'ar' ? 'الوصف' : 'Description'}</h6>
                                            <p>${video.description}</p>
                                        </div>
                                    ` : ''}
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">${video.language === 'ku' ? 'داخستن' : video.language === 'ar' ? 'إغلاق' : 'Close'}</button>
                                </div>
                            </div>
                        </div>
                    </div>
                `;
                
                // Remove existing video modal if any
                const existingModal = document.getElementById('videoModal');
                if (existingModal) {
                    existingModal.remove();
                }
                
                // Add modal to body
                document.body.insertAdjacentHTML('beforeend', modalHTML);
                
                // Show modal
                const modal = new bootstrap.Modal(document.getElementById('videoModal'));
                modal.show();
            }

            // Exhibition Modal Function - DISABLED (now using separate detail page)
            /*
            function openExhibitionModal(exhibition) {
                // Create modal HTML
                const modalHTML = `
                    <div class="modal fade" id="exhibitionModal" tabindex="-1" aria-labelledby="exhibitionModalLabel" aria-hidden="true">
                        <div class="modal-dialog modal-lg">
                            <div class="modal-content exhibition-modal" dir="${exhibition.language === 'ar' || exhibition.language === 'ku' ? 'rtl' : 'ltr'}">
                                <div class="modal-header">
                                    <h5 class="modal-title mb-0" id="exhibitionModalLabel">${exhibition.title || (exhibition.language === 'ku' ? 'ناونیشان بەردەست نییە' : exhibition.language === 'ar' ? 'العنوان غير متوفر' : 'Title not available')}</h5>
                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close" style="display: none !important;"></button>
                                </div>
                                <div class="modal-body">
                                    <div class="exhibition-details">
                                        <div class="detail-row">
                                            <strong>${exhibition.language === 'ku' ? 'شوێن' : exhibition.language === 'ar' ? 'الموقع' : 'Venue'}:</strong>
                                            <span>${exhibition.venue}</span>
                                        </div>
                                        <div class="detail-row">
                                            <strong>${exhibition.language === 'ku' ? 'وڵات' : exhibition.language === 'ar' ? 'البلد' : 'Country'}:</strong>
                                            <span>${exhibition.country}</span>
                                        </div>
                                        <div class="detail-row">
                                            <strong>${exhibition.language === 'ku' ? 'بەرواری دەستپێک' : exhibition.language === 'ar' ? 'تاريخ البداية' : 'Start Date'}:</strong>
                                            <span>${exhibition.start_date}</span>
                                        </div>
                                        ${exhibition.end_date ? `
                                        <div class="detail-row">
                                            <strong>${exhibition.language === 'ku' ? 'بەرواری کۆتایی' : exhibition.language === 'ar' ? 'تاريخ النهاية' : 'End Date'}:</strong>
                                            <span>${exhibition.end_date}</span>
                                        </div>
                                        ` : ''}
                                        <div class="detail-row">
                                            <strong>${exhibition.language === 'ku' ? 'ناوەڕۆک' : exhibition.language === 'ar' ? 'الوصف' : 'Description'}:</strong>
                                            <p>${(() => {
                                                const d = exhibition.description || '';
                                                const esc = d.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
                                                return esc.replace(/\n/g, '<br>');
                                            })()}</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">${exhibition.language === 'ku' ? 'داخستن' : exhibition.language === 'ar' ? 'إغلاق' : 'Close'}</button>
                                </div>
                            </div>
                        </div>
                    </div>
                `;
                
                // Remove existing modal if any
                const existingModal = document.getElementById('exhibitionModal');
                if (existingModal) {
                    existingModal.remove();
                }
                
                // Add modal to body
                document.body.insertAdjacentHTML('beforeend', modalHTML);
                
                // Show modal
                const modal = new bootstrap.Modal(document.getElementById('exhibitionModal'));
                modal.show();
            }
            */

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

            // Smooth scrolling for anchor links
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
            document.querySelectorAll('.card, .partner-item, .content-section, .section, .fade-in').forEach(element => {
                element.style.opacity = '0';
                element.style.transform = 'translateY(30px)';
                element.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
                observer.observe(element);
            });

            // Enhanced hover effects for all interactive elements
            document.querySelectorAll('.card, .partner-item, .content-section').forEach(element => {
                element.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-8px) scale(1.02)';
                });
                
                element.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0) scale(1)';
                });
            });

            // Add loading animation class
            document.body.classList.add('loaded');

            // iOS Video Autoplay Fix
            document.addEventListener('DOMContentLoaded', function() {
                const heroVideo = document.querySelector('.hero-video');
                if (heroVideo) {
                    // Force play on iOS devices
                    const playPromise = heroVideo.play();
                    
                    if (playPromise !== undefined) {
                        playPromise.then(() => {
                            // Video started playing successfully
                            console.log('Video autoplay started');
                        }).catch(error => {
                            // Autoplay failed, try again on user interaction
                            console.log('Autoplay failed, waiting for user interaction');
                            
                            // Add click listener to play video
                            document.addEventListener('click', function playVideoOnClick() {
                                heroVideo.play().then(() => {
                                    console.log('Video started after user interaction');
                                    document.removeEventListener('click', playVideoOnClick);
                                });
                            }, { once: true });
                            
                            // Add touch listener for mobile devices
                            document.addEventListener('touchstart', function playVideoOnTouch() {
                                heroVideo.play().then(() => {
                                    console.log('Video started after touch interaction');
                                    document.removeEventListener('touchstart', playVideoOnTouch);
                                });
                            }, { once: true });
                        });
                    }
                    
                    // Handle video loading
                    heroVideo.addEventListener('loadeddata', function() {
                        console.log('Video data loaded');
                    });
                    
                    // Handle video errors
                    heroVideo.addEventListener('error', function(e) {
                        console.log('Video error:', e);
                    });
                }
            });

            // Homepage Search Form Handling
            document.getElementById('homepageSearchForm').addEventListener('submit', function(e) {
                e.preventDefault();
                
                // Get form data
                const formData = new FormData(this);
                const country = formData.get('country');
                const category = formData.get('category');
                
                // Build URL for exhibitions page with parameters
                const exhibitionsUrl = new URL('exhibitions.php', window.location.origin);
                if (country) exhibitionsUrl.searchParams.set('country', country);
                if (category) exhibitionsUrl.searchParams.set('category', category);
                
                // Redirect to exhibitions page with selected filters
                window.location.href = exhibitionsUrl.toString();
            });
        </script>

        <!-- Mobile Menu JavaScript -->
        <script>
            function toggleMobileMenu() {
                const overlay = document.getElementById('mobileOverlay');
                if (overlay.classList.contains('show')) {
                    overlay.classList.remove('show');
                } else {
                    overlay.classList.add('show');
                }
            }

            function toggleNavbarLangDropdown() {
                const menu = document.getElementById('navbarLangMenu');
                if (menu.classList.contains('show')) {
                    menu.classList.remove('show');
                } else {
                    menu.classList.add('show');
                }
            }

            function toggleMobileLangDropdown() {
                const menu = document.getElementById('mobileLangMenu');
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

            // Close mobile language dropdown when clicking outside
            document.addEventListener('click', function(event) {
                const langMenu = document.getElementById('mobileLangMenu');
                const langBtn = document.querySelector('.mobile-lang-btn');
                
                if (langMenu && langMenu.classList.contains('show') && 
                    !langMenu.contains(event.target) && 
                    !langBtn.contains(event.target)) {
                    langMenu.classList.remove('show');
                }
            });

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

            // Video modal function for 3expo thumbnails
            function openExpoVideoModal(videoUrl, videoTitle) {
                if (!videoUrl || videoUrl === '') {
                    alert('Video not available');
                    return;
                }

                let modalBody = '';

                // YouTube handling
                if (videoUrl.includes('youtube.com') || videoUrl.includes('youtu.be')) {
                    let videoId = '';
                    try {
                        if (videoUrl.includes('youtu.be/')) {
                            const parts = videoUrl.split('youtu.be/');
                            videoId = parts[1].split(/[?&#]/)[0];
                        } else {
                            const urlObj = new URL(videoUrl);
                            videoId = urlObj.searchParams.get('v') || '';
                        }
                    } catch (e) {
                        // fallback parse
                        const vMatch = videoUrl.match(/[?&]v=([^&#]+)/);
                        const shortMatch = videoUrl.match(/youtu\.be\/([^?&#]+)/);
                        videoId = (vMatch && vMatch[1]) || (shortMatch && shortMatch[1]) || '';
                    }
                    const embedUrl = videoId ? `https://www.youtube.com/embed/${videoId}?autoplay=1&rel=0` : videoUrl;
                    modalBody = `<iframe src="${embedUrl}" title="${videoTitle}" allow="autoplay; encrypted-media" allowfullscreen style="border:0; width: 100%; height: 70vh;"></iframe>`;
                }
                // Vimeo handling
                else if (videoUrl.includes('vimeo.com')) {
                    let vimeoId = '';
                    const vm = videoUrl.match(/vimeo\.com\/(\d+)/);
                    vimeoId = vm ? vm[1] : '';
                    const embedUrl = vimeoId ? `https://player.vimeo.com/video/${vimeoId}?autoplay=1` : videoUrl;
                    modalBody = `<iframe src="${embedUrl}" title="${videoTitle}" allow="autoplay; fullscreen; picture-in-picture" allowfullscreen style="border:0; width: 100%; height: 70vh;"></iframe>`;
                }
                // Local or other MP4 links
                else {
                    modalBody = `
                        <video controls style="width: 100%; height: 400px; max-height: 70vh;" autoplay>
                            <source src="${videoUrl}" type="video/mp4">
                            Your browser does not support the video tag.
                        </video>
                    `;
                }

                const videoModal = `
                    <div id="videoModal" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.9); z-index: 9999; display: flex; align-items: center; justify-content: center;" onclick="closeVideoModal()">
                        <div style="max-width: 90%; max-height: 90%; background: white; border-radius: 10px; overflow: hidden; width: 100%;" onclick="event.stopPropagation()">
                            <div style="padding: 15px; background: #08194D; color: white; display: flex; justify-content: space-between; align-items: center; gap: 10px;">
                                <h5 style="margin: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">${videoTitle || ''}</h5>
                                <button onclick="closeVideoModal()" style="background: none; border: none; color: white; font-size: 24px; cursor: pointer; line-height: 1;">&times;</button>
                            </div>
                            <div style="background: #000; display: flex; align-items: center; justify-content: center;">
                                ${modalBody}
                            </div>
                        </div>
                    </div>
                `;
                document.body.insertAdjacentHTML('beforeend', videoModal);
            }
            
            // Function to close video modal
            function closeVideoModal() {
                const modal = document.getElementById('videoModal');
                if (modal) {
                    modal.remove();
                }
            }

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

        </script>

    </body>
    </html>