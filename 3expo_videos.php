<?php
// Language switching and config
require_once 'includes/languages.php';
require_once 'includes/config.php';

$currentLang = getCurrentLanguage();
$t = getTranslations($currentLang);
$dir = getLanguageDirection($currentLang);

// Helpers
function getLocalizedContent($item, $field, $currentLang) {
    $lang_field = $field . '_' . $currentLang;
    return !empty($item[$lang_field]) ? $item[$lang_field] : ($item[$field . '_ku'] ?? '');
}

function formatDate($date, $currentLang) {
    if (empty($date)) return '';
    $timestamp = strtotime($date);
    if ($currentLang === 'ku' || $currentLang === 'ar') {
        return date('Y-m-d', $timestamp);
    }
    return date('M d, Y', $timestamp);
}

// Fetch 3expo videos
try {
    $expo_query = "SELECT * FROM 3expo WHERE status = 'active' ORDER BY featured DESC, sort_order ASC, created_at DESC";
    $expo_stmt = $pdo->prepare($expo_query);
    $expo_stmt->execute();
    $expo_items = $expo_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $expo_items = [];
    error_log('3Expo database error: ' . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="<?= $currentLang ?>" dir="<?= $dir ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tashawan EXPO - <?= $t['expo_title'] ?? '3Expo' ?></title>
    <link rel="icon" type="image/png" href="loggo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="assets/css/navbar.css?v=<?= time() ?>-3expo" rel="stylesheet">
    <link href="assets/css/professional-bg.css" rel="stylesheet">
    <link href="assets/css/beautiful-theme.css" rel="stylesheet">
    <link href="includes/ticker_styles.css?v=20251009" rel="stylesheet">
    <style>
        body { background-color: #08194D; }
        .main-content { padding-top: 20px; min-height: 100vh; }
        .page-header { text-align: center; margin-bottom: 3rem; color: white; }
        .page-header h1 { font-size: 3rem; font-weight: 700; margin-bottom: 0.75rem; background: linear-gradient(135deg, #ffffff 0%, #e0e7ff 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text; }
        .section { padding: 3rem 0; }
        .video-card { background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.2); border-radius: 12px; padding: 1.25rem; height: 100%; transition: all 0.3s ease; }
        .video-card:hover { transform: translateY(-5px); background: rgba(255,255,255,0.15); box-shadow: 0 10px 30px rgba(0,0,0,0.3); }
        .video-thumbnail { position: relative; width: 100%; height: 200px; background: rgba(255,255,255,0.1); border-radius: 8px; margin-bottom: 1rem; display: flex; align-items: center; justify-content: center; overflow: hidden; }
        .video-card h5 { color: white; margin-bottom: 0.5rem; font-weight: 600; }
        .video-card p { color: rgba(255,255,255,0.85); margin-bottom: 1rem; font-size: 0.95rem; }
        .video-meta { display: flex; justify-content: space-between; align-items: center; color: rgba(255,255,255,0.7); font-size: 0.85rem; margin-bottom: 0.5rem; }
        .featured-badge { background: linear-gradient(135deg, #FFD700, #FFA500); color: #000; border: 2px solid #FFD700; font-weight: 600; }
        .search-box { position: relative; max-width: 450px; margin: 0 auto 2rem; }
        .search-box input { width: 100%; padding: 0.75rem 1rem 0.75rem 3rem; border: 1px solid rgba(255,255,255,0.2); border-radius: 25px; background: rgba(255,255,255,0.1); color: white; font-size: 1rem; }
        .search-box i { position: absolute; left: 1rem; top: 50%; transform: translateY(-50%); color: rgba(255,255,255,0.6); }
        .no-videos { text-align: center; padding: 4rem 2rem; color: rgba(255,255,255,0.9); }
        .top-social-bar { background: transparent; padding: 8px 0; border-bottom: none; display: block !important; color: white; z-index: 1002; }
        /* Footer email link consistency */
        .footer .contact-item a { text-decoration: none; color: rgba(255, 255, 255, 0.8); }
        .footer .contact-item a:hover { color: white; }

        /* Footer social media icon styles */
        .social-links { display: flex; align-items: center; gap: 0.75rem; }
        .social-link { display: inline-flex; align-items: center; justify-content: center; width: 36px; height: 36px; background: rgba(255, 255, 255, 0.2); border: 2px solid rgba(255, 255, 255, 0.3); border-radius: 8px; color: white; text-decoration: none; transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275); font-size: 0.95rem; box-shadow: 0 2px 6px rgba(0,0,0,0.2); }
        .social-link:hover { transform: translateY(-2px) scale(1.05); background: rgba(255,255,255,0.3); border-color: rgba(255,255,255,0.5); box-shadow: 0 6px 15px rgba(0,0,0,0.3); }
    </style>
    <style>
        /* Top Social Icons (match other pages) */
        .top-social-icons { display: flex !important; align-items: center !important; gap: 0.75rem !important; color: white !important; }
        .top-social-icons a { color: white !important; text-decoration: none !important; transition: color 0.3s ease !important; }
        .top-social-icons a:hover { color: #ffd700 !important; }
        .top-social-icon { display: flex !important; align-items: center !important; justify-content: center !important; width: 32px !important; height: 32px !important; background: rgba(255, 255, 255, 0.2) !important; border: 2px solid rgba(255, 255, 255, 0.3) !important; border-radius: 8px !important; color: white !important; text-decoration: none !important; transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275) !important; font-size: 0.9rem !important; position: relative !important; overflow: hidden !important; box-shadow: 0 2px 6px rgba(0, 0, 0, 0.2) !important; }
        .top-social-icon:hover { transform: translateY(-2px) scale(1.05) !important; color: white !important; background: rgba(255, 255, 255, 0.3) !important; border-color: rgba(255, 255, 255, 0.5) !important; box-shadow: 0 6px 15px rgba(0, 0, 0, 0.3) !important; }
    </style>
    <style>
        /* Hide mobile navbar on desktop */
        @media (min-width: 992px) { .mobile-navbar { display: none !important; } }
        /* Show on mobile and keep footer visible */
        @media (max-width: 991px) { .mobile-navbar { display: flex !important; position: fixed; bottom: 0; left: 0; right: 0; height: 80px; z-index: 1000; background: linear-gradient(135deg, #08194D 0%, #1a4b8c 100%); border-top: 1px solid rgba(255,255,255,0.1); } .footer { padding-bottom: 100px !important; } }
        .mobile-navbar .container { display: flex !important; justify-content: space-around !important; align-items: center !important; height: 100% !important; max-width: 100% !important; }
        .mobile-nav-item { display: flex; flex-direction: column; align-items: center; justify-content: center; color: white; text-decoration: none; padding: 10px 8px; transition: all 0.3s ease; flex: 1; min-width: 0; text-align: center; }
        .mobile-nav-item:hover { background: rgba(255,255,255,0.1); transform: translateY(-2px); }
        .mobile-nav-item.active { background: rgba(255,255,255,0.2); }
    </style>
    <style>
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
        .navbar-lang-btn i { font-size: 11px; }
        .navbar-lang-text { font-size: 11px; font-weight: 500; }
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
        .navbar-lang-menu.show { display: block; }
        .navbar-lang-option {
            display: block;
            padding: 6px 12px;
            color: white;
            text-decoration: none;
            font-size: 12px;
            transition: background 0.2s ease;
            text-align: center;
        }
        .navbar-lang-option:hover { background: rgba(255, 255, 255, 0.1); }
        .navbar-lang-option.active {
            background: rgba(255, 255, 255, 0.2);
            font-weight: 600;
        }
        /* RTL adjustments for navbar language switcher */
        [dir="rtl"] .navbar-lang-menu { right: auto; left: 0; }
        /* Mobile responsive adjustments */
        @media (max-width: 991px) {
            .navbar-brand-container {
                flex-direction: row;
                align-items: center;
                gap: 0.75rem;
                flex-wrap: wrap;
            }
            .navbar-language-switcher { display: block; order: 0; margin-top: 0; align-self: center; }
            html[lang="ar"] .navbar-language-switcher { order: 1 !important; margin-left: 1rem !important; margin-right: auto !important; flex-shrink: 0 !important; }
            html[lang="ar"] .navbar-brand { order: 0 !important; flex-shrink: 1 !important; margin-right: 0 !important; overflow: hidden !important; text-overflow: ellipsis !important; white-space: nowrap !important; word-wrap: normal !important; line-height: 1.1 !important; max-width: clamp(200px, 280px, 350px) !important; font-size: clamp(0.75rem, 0.85rem, 0.95rem) !important; }
            html[lang="ku"] .navbar-brand { overflow: hidden !important; text-overflow: ellipsis !important; white-space: nowrap !important; word-wrap: normal !important; line-height: 1.1 !important; max-width: clamp(180px, 250px, 320px) !important; }
            html[lang="ar"] .navbar-brand-container { display: flex !important; flex-direction: row !important; align-items: center !important; gap: 0.5rem !important; flex-wrap: nowrap !important; justify-content: flex-start !important; width: 100% !important; max-width: 100% !important; overflow: visible !important; }
            .navbar-lang-btn { padding: 4px 8px; font-size: 11px; min-width: 50px; }
            .navbar-lang-text { font-size: 10px; }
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
            .navbar .navbar-brand, .navbar-brand { font-size: 1.2rem !important; }
        }
        /* Force left alignment for logo and brand in RTL languages */
        html[lang="ar"] .navbar-brand,
        html[lang="ku"] .navbar-brand,
        html[dir="rtl"] .navbar-brand {
            text-align: left !important;
            direction: ltr !important;
            justify-content: flex-start !important;
        }
        html[lang="ar"] .navbar .container, html[dir="rtl"] .navbar .container { justify-content: flex-start !important; }
        /* Center all navbar items for Kurdish view */
        html[lang="ku"] .navbar .container { justify-content: center !important; align-items: center !important; }
        html[lang="ku"] .navbar .navbar-brand { margin-right: 2rem !important; }
        html[lang="ku"] .navbar .navbar-nav { margin: 0 2rem !important; }
        html[lang="ku"] .navbar .language-dropdown { margin-left: 2rem !important; }
    </style>
    
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <style> body { font-family: 'Rabar', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; } </style>
    
</head>
<body>
    <!-- Top Social/Ticker Bar -->
    <div class="top-social-bar">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center h-100">
                <?php include 'includes/ticker_content.php'; ?>
            </div>
        </div>
    </div>

    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg">
        <div class="container">
            <div class="navbar-brand-container">
                <a class="navbar-brand" href="<?= getLanguageUrl('index.php') ?>">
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

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item"><a class="nav-link" href="<?= getLanguageUrl('index.php') ?>"><i class="bi bi-house-door me-1"></i><?= $t['home'] ?></a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= getLanguageUrl('about.php') ?>"><i class="bi bi-info-circle me-1"></i><?= $t['about'] ?></a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= getLanguageUrl('exhibitions.php') ?>"><i class="bi bi-calendar-event me-1"></i><?= $t['exhibitions'] ?></a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= getLanguageUrl('news.php') ?>"><i class="bi bi-newspaper me-1"></i><?= $t['news'] ?></a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= getLanguageUrl('services.php') ?>"><i class="bi bi-gear-wide-connected me-1"></i><?= $t['services'] ?></a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= getLanguageUrl('partners.php') ?>"><i class="bi bi-building me-1"></i><?= $t['partners'] ?></a></li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="mediaDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-images me-1"></i><?= $t['gallery'] ?>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="<?= getLanguageUrl('gallery.php') ?>"><i class="bi bi-camera me-1"></i><?= $t['photos'] ?></a></li>
                            <li><a class="dropdown-item" href="<?= getLanguageUrl('videos.php') ?>"><i class="bi bi-play-circle me-1"></i><?= $t['videos'] ?></a></li>
                            <li><a class="dropdown-item" href="<?= getLanguageUrl('3expo_videos.php') ?>"><i class="bi bi-collection-play me-1"></i><?= $t['expo_title'] ?? '3Expo' ?></a></li>
                        </ul>
                    </li>
                    <li class="nav-item"><a class="nav-link" href="<?= getLanguageUrl('information.php') ?>"><i class="bi bi-info-square me-1"></i><?= $t['information'] ?></a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= getLanguageUrl('contact.php') ?>"><i class="bi bi-envelope me-1"></i><?= $t['contact'] ?></a></li>
                </ul>

                <!-- Desktop language dropdown -->
                <div class="language-dropdown">
                    <div class="language-switch"><i class="bi bi-translate"></i><?= $t['current_language'] ?></div>
                    <div class="language-dropdown-menu">
                        <a href="?lang=ku" class="language-option <?= $currentLang === 'ku' ? 'active' : '' ?>">کوردی</a>
                        <a href="?lang=ar" class="language-option <?= $currentLang === 'ar' ? 'active' : '' ?>">العربية</a>
                        <a href="?lang=en" class="language-option <?= $currentLang === 'en' ? 'active' : '' ?>">English</a>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <!-- Mobile Navigation -->
    <div class="mobile-navbar">
        <div class="container">
            <a href="<?= getLanguageUrl('index.php') ?>" class="mobile-nav-item <?= basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : '' ?>">
                <i class="bi bi-house-door"></i><span><?= $t['home'] ?></span>
            </a>
            <a href="<?= getLanguageUrl('about.php') ?>" class="mobile-nav-item <?= basename($_SERVER['PHP_SELF']) == 'about.php' ? 'active' : '' ?>">
                <i class="bi bi-info-circle"></i><span><?= $t['about'] ?></span>
            </a>
            <a href="<?= getLanguageUrl('exhibitions.php') ?>" class="mobile-nav-item <?= basename($_SERVER['PHP_SELF']) == 'exhibitions.php' ? 'active' : '' ?>">
                <i class="bi bi-calendar-event"></i><span><?= $t['exhibitions'] ?></span>
            </a>
            <a href="<?= getLanguageUrl('news.php') ?>" class="mobile-nav-item <?= basename($_SERVER['PHP_SELF']) == 'news.php' ? 'active' : '' ?>">
                <i class="bi bi-newspaper"></i><span><?= $t['news'] ?></span>
            </a>
            <a href="#" class="mobile-nav-item" onclick="toggleMobileMenu()">
                <i class="bi bi-list"></i>
                <span>More</span>
            </a>
        </div>
    </div>

    <!-- Mobile Overlay Menu (match other pages) -->
    <div class="mobile-overlay" id="mobileOverlay" style="display: none;">
        <div class="mobile-overlay-close" onclick="toggleMobileMenu()">
            <i class="bi bi-x"></i>
        </div>
        <div class="mobile-overlay-content">
            <h3>Menu</h3>
            <div class="mobile-overlay-nav">
                <a href="<?= getLanguageUrl('services.php') ?>"><i class="bi bi-gear-wide-connected"></i><?= $t['services'] ?></a>
                <a href="<?= getLanguageUrl('partners.php') ?>"><i class="bi bi-building"></i><?= $t['partners'] ?></a>
                <a href="<?= getLanguageUrl('gallery.php') ?>"><i class="bi bi-camera"></i><?= $t['photos'] ?></a>
                <a href="<?= getLanguageUrl('videos.php') ?>"><i class="bi bi-play-circle"></i><?= $t['videos'] ?></a>
                <a href="<?= getLanguageUrl('information.php') ?>"><i class="bi bi-info-square"></i><?= $t['information'] ?></a>
                <a href="<?= getLanguageUrl('contact.php') ?>"><i class="bi bi-envelope"></i><?= $t['contact'] ?></a>
            </div>
            <div class="mobile-overlay-bottom">
                <div class="language-switch-container">
                    <a href="?lang=ku" class="language-option <?= $currentLang === 'ku' ? 'active' : '' ?>"><i class="bi bi-translate"></i>کوردی</a>
                    <a href="?lang=ar" class="language-option <?= $currentLang === 'ar' ? 'active' : '' ?>"><i class="bi bi-translate"></i>العربية</a>
                    <a href="?lang=en" class="language-option <?= $currentLang === 'en' ? 'active' : '' ?>"><i class="bi bi-translate"></i>English</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="container">
            <div class="page-header">
                <h1><?= $t['expo_title'] ?? '3Expo' ?></h1>
                <p class="text-white-50"><?= $t['expo_subtitle'] ?? '' ?></p>
            </div>

            <!-- Search -->
            <section class="section" style="padding-top: 1rem;">
                <div class="container">
                    <div class="search-box">
                        <i class="bi bi-search"></i>
                        <input type="text" placeholder="<?= $t['search_videos_placeholder'] ?? 'Search videos...' ?>" id="searchInput">
                    </div>
                </div>
            </section>

            <!-- Videos Grid -->
            <section class="section">
                <div class="container">
                    <div class="row" id="videosGrid">
                        <?php if (empty($expo_items)): ?>
                            <div class="col-12">
                                <div class="no-videos">
                                    <i class="bi bi-collection-play" style="font-size: 3rem; opacity: .6;"></i>
                                    <h3 class="mt-3"><?= $t['no_videos'] ?? 'No videos available' ?></h3>
                                </div>
                            </div>
                        <?php else: ?>
                            <?php foreach ($expo_items as $item): ?>
                                <?php 
                                    $cardTitle = htmlspecialchars(getLocalizedContent($item, 'title', $currentLang) ?? '');
                                    $video_url = $item['video_url'] ?? '';
                                    $thumb = $item['thumbnail'] ?? '';
                                    // Prepare embed URL like homepage when no thumbnail
                                    $embed_url = $video_url;
                                    if ($embed_url) {
                                        if (strpos($embed_url, 'youtube.com/watch') !== false) {
                                            $q = parse_url($embed_url, PHP_URL_QUERY);
                                            parse_str($q, $p);
                                            $embed_url = 'https://www.youtube.com/embed/' . ($p['v'] ?? '');
                                        } elseif (strpos($embed_url, 'youtu.be') !== false) {
                                            $vid = basename(parse_url($embed_url, PHP_URL_PATH));
                                            $embed_url = 'https://www.youtube.com/embed/' . $vid;
                                        }
                                    }
                                ?>
                                <div class="col-lg-4 col-md-6 mb-4 video-item">
                                    <div class="card clickable-card h-100" onclick="<?php if (!empty($video_url)) { ?>playVideo('<?= htmlspecialchars($video_url) ?>','<?= $cardTitle ?>')<?php } ?>">
                                        <div class="position-relative" style="width: 100%; border-radius: 16px; overflow: hidden;">
                                            <?php if (!empty($thumb) && file_exists(__DIR__ . '/uploads/' . $thumb)): ?>
                                                <img src="uploads/<?= htmlspecialchars($thumb) ?>" 
                                                     alt="<?= $cardTitle ?>"
                                                     class="w-100" style="height: 220px; object-fit: cover;">
                                                <div class="position-absolute top-50 start-50 translate-middle">
                                                    <i class="bi bi-play-circle text-white" style="font-size: 3rem; opacity: 0.85; text-shadow: 0 2px 4px rgba(0,0,0,0.5);"></i>
                                                </div>
                                            <?php elseif (!empty($embed_url)): ?>
                                                <iframe src="<?= htmlspecialchars($embed_url) ?>" 
                                                        title="<?= $cardTitle ?>"
                                                        allowfullscreen
                                                        style="border-radius: 16px; width: 100%; height: 220px;"></iframe>
                                            <?php else: ?>
                                                <div class="d-flex align-items-center justify-content-center" style="width: 100%; height: 220px; background: linear-gradient(135deg, rgba(255,255,255,0.1), rgba(255,255,255,0.05)); border-radius: 16px; border: 2px dashed rgba(255,255,255,0.3);">
                                                    <div class="text-center">
                                                        <i class="bi bi-play-circle text-white" style="font-size: 3rem; opacity: 0.7;"></i>
                                                    </div>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        <div class="card-body">
                                            <h5 class="card-title" style="margin-bottom: 0.5rem;">
                                                <?= $cardTitle ?>
                                            </h5>
                                            <?php $desc = trim(getLocalizedContent($item, 'description', $currentLang)); ?>
                                            <?php if ($desc !== ''): ?>
                                                <p class="card-text" style="margin-bottom: 0;">
                                                    <?= htmlspecialchars(substr($desc, 0, 90)) ?><?= strlen($desc) > 90 ? '...' : '' ?>
                                                </p>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </section>
        </div>
    </div>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="row">
                <div class="col-lg-4 col-md-6 mb-4">
                    <div class="footer-section">
                        <h5 class="footer-title"><i class="bi bi-building-fill me-2"></i>Tashawan EXPO</h5>
                        <p class="footer-description"><?= $t['footer_description'] ?></p>
                        <div class="social-links">
                            <a href="https://www.facebook.com/share/1NXUWsAmkH/" target="_blank" class="social-link" title="Facebook"><i class="bi bi-facebook"></i></a>
                            <a href="https://www.instagram.com/tashawan.group?igsh=MTJhamkxZWJlNzBlaw==" target="_blank" class="social-link" title="Instagram"><i class="bi bi-instagram"></i></a>
                            <a href="https://wa.me/9647500223022" target="_blank" class="social-link" title="WhatsApp"><i class="bi bi-whatsapp"></i></a>
                            <a href="https://www.youtube.com/@tashawanexpo" target="_blank" class="social-link" title="YouTube"><i class="bi bi-youtube"></i></a>
                            <a href="https://www.tiktok.com/@tashawangroup?_t=ZS-8zUxI81f3Tu&_r=1" target="_blank" class="social-link" title="TikTok"><i class="bi bi-tiktok"></i></a>
                        </div>
                    </div>
                </div>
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
                <div class="col-lg-4 col-md-6 mb-4">
                    <div class="footer-section">
                        <h6 class="footer-subtitle"><?= $t['contact_us'] ?></h6>
                        <div class="contact-info">
                            <div class="contact-item"><i class="bi bi-geo-alt-fill"></i><a href="https://www.google.com/maps/search/?api=1&query=Erbil%20One%20Tower%20Zanyari" target="_blank" rel="noopener" style="color: inherit; text-decoration: none;"><?= $t['address_text'] ?></a></div>
                            <div class="contact-item"><i class="bi bi-telephone-fill"></i>
                                <div class="phone-numbers" style="direction: ltr !important; text-align: left !important; unicode-bidi: bidi-override !important;">
                                    <div style="direction: ltr !important; text-align: left !important; unicode-bidi: bidi-override !important;">+964 750 022 3022</div>
                                    <div style="direction: ltr !important; text-align: left !important; unicode-bidi: bidi-override !important;">+964 776 078 3435</div>
                                </div>
                            </div>
                            <div class="contact-item"><i class="bi bi-envelope-fill"></i><a href="mailto:info@tashawan.com">info@tashawan.com</a></div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="row mt-4"><div class="col-12"><div class="bottom-footer"><div class="row align-items-center"><div class="col-lg-6"><p class="copyright-text">© 2025 <a href="https://www.brezzo.co" target="_blank" style="color: #00d4ff; text-decoration: none; font-weight: 600; transition: all 0.3s ease;" onmouseover="this.style.color='#ff6b35'; this.style.textShadow='0 0 8px rgba(255,107,53,0.5)'" onmouseout="this.style.color='#00d4ff'; this.style.textShadow='none'">Brezzo</a>. All rights reserved.</p></div></div></div></div></div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/language-dropdown.js"></script>
    <script>
        // Mobile Menu toggle (match other pages)
        function toggleMobileMenu() {
            const overlay = document.getElementById('mobileOverlay');
            if (!overlay) return;
            if (overlay.classList.contains('show')) {
                overlay.classList.remove('show');
                overlay.style.display = 'none';
            } else {
                overlay.classList.add('show');
                overlay.style.display = 'flex';
            }
        }
        // Close mobile menu when clicking outside
        document.addEventListener('click', function(event) {
            const overlay = document.getElementById('mobileOverlay');
            const moreBtn = document.querySelector('.mobile-nav-item[onclick="toggleMobileMenu()"]');
            if (overlay && overlay.classList.contains('show') && !overlay.contains(event.target) && moreBtn && !moreBtn.contains(event.target)) {
                overlay.classList.remove('show');
                overlay.style.display = 'none';
            }
        });
        // Close mobile menu on Escape
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                const overlay = document.getElementById('mobileOverlay');
                if (overlay) { overlay.classList.remove('show'); overlay.style.display = 'none'; }
            }
        });
        // Search filter
        document.getElementById('searchInput').addEventListener('input', function() {
            const term = this.value.toLowerCase();
            const cards = document.querySelectorAll('.video-item');
            cards.forEach(card => {
                const title = (card.querySelector('h5')?.textContent || '').toLowerCase();
                const desc = (card.querySelector('p')?.textContent || '').toLowerCase();
                card.style.display = (title.includes(term) || desc.includes(term)) ? 'block' : 'none';
            });
        });

        // Play video (opens YouTube/external in new tab)
        function playVideo(videoUrl, videoTitle) {
            if (!videoUrl || videoUrl === '#') {
                alert('Video not available');
                return;
            }
            window.open(videoUrl, '_blank');
        }

        // Navbar scroll hide/show on mobile
        let lastScrollTop = 0, ticking = false;
        function updateTopNavbarVisibility() {
            const topNavbar = document.querySelector('.navbar');
            if (!topNavbar) return;
            const scrollTop = window.pageYOffset || document.documentElement.scrollTop;
            if (window.innerWidth <= 991) {
                if (scrollTop > lastScrollTop && scrollTop > 100) { topNavbar.classList.add('hidden'); }
                else { topNavbar.classList.remove('hidden'); }
            } else { topNavbar.classList.remove('hidden'); }
            lastScrollTop = scrollTop; ticking = false;
        }
        function requestTick() { if (!ticking) { requestAnimationFrame(updateTopNavbarVisibility); ticking = true; } }
        window.addEventListener('scroll', requestTick, { passive: true });

        // Navbar language dropdown toggle
        function toggleNavbarLangDropdown() {
            const menu = document.getElementById('navbarLangMenu');
            if (!menu) return; menu.classList.toggle('show');
        }
        document.addEventListener('click', function(event) {
            const navbarLangMenu = document.getElementById('navbarLangMenu');
            const navbarLangBtn = document.querySelector('.navbar-lang-btn');
            if (navbarLangMenu && navbarLangMenu.classList.contains('show') && !navbarLangMenu.contains(event.target) && !navbarLangBtn.contains(event.target)) {
                navbarLangMenu.classList.remove('show');
            }
        });
    </script>
</body>
</html>


