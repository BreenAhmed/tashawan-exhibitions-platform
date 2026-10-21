<?php
require_once 'includes/config.php';
require_once 'includes/languages.php';

$currentLang = getCurrentLanguage();
$t = getTranslations($currentLang);
$dir = getLanguageDirection($currentLang);

// Get exhibition ID from URL
$exhibition_id = $_GET['id'] ?? null;

if (!$exhibition_id) {
    header('Location: exhibitions.php');
    exit;
}

// Use appropriate language columns for database queries
$name_column = $currentLang === 'ar' ? "name_ar" : ($currentLang === 'ku' ? "name" : "name_en");
$title_column = $currentLang === 'ar' ? "title_ar" : ($currentLang === 'ku' ? "title_ku" : "title_en");
$description_column = $currentLang === 'ar' ? "description_ar" : ($currentLang === 'ku' ? "description_ku" : "description_en");

// Fetch specific exhibition
try {
    $exhibition_query = "SELECT e.*, 
                        e.$title_column as title,
                        e.$description_column as description,
                        c.$name_column as country_name, 
                        cat.$name_column as category_name
                        FROM exhibitions e 
                        LEFT JOIN countries c ON e.country_id = c.id 
                        LEFT JOIN categories cat ON e.category_id = cat.id 
                        WHERE e.id = ? AND e.status IN ('active', 'inactive')";
    $exhibition_stmt = $pdo->prepare($exhibition_query);
    $exhibition_stmt->execute([$exhibition_id]);
    $exhibition = $exhibition_stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$exhibition) {
        header('Location: exhibitions.php');
        exit;
    }
} catch (PDOException $e) {
    header('Location: exhibitions.php');
    exit;
}

// Function to format date
function formatDate($date_string, $currentLang) {
    if (empty($date_string)) return '';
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
    <title><?= htmlspecialchars($exhibition['title'] ?? 'Exhibition Details') ?> - Tashawan EXPO</title>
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
        
        .exhibition-detail-container {
            padding: 3rem 0;
            min-height: 80vh;
        }
        
        .exhibition-header {
            text-align: center;
            margin-bottom: 3rem;
        }
        
        .exhibition-title {
            color: white;
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 1rem;
        }
        
        .exhibition-meta {
            color: rgba(255, 255, 255, 0.8);
            margin-bottom: 2rem;
        }
        
        .exhibition-image {
            width: 100%;
            max-width: 800px;
            height: 400px;
            object-fit: cover;
            border-radius: 15px;
            margin: 0 auto 2rem;
            display: block;
        }
        
        .exhibition-content {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 2rem;
        }
        
        .exhibition-info {
            background: rgba(255, 255, 255, 0.05);
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
        }
        
        .info-item {
            display: flex;
            align-items: center;
            margin-bottom: 1rem;
            color: white;
        }
        
        .info-item:last-child {
            margin-bottom: 0;
        }
        
        .info-icon {
            margin-right: 0.75rem;
            color: #ffc107;
            font-size: 1.2rem;
        }
        
        .info-label {
            font-weight: 600;
            margin-right: 0.5rem;
            min-width: 120px;
        }
        
        .back-button {
            background: linear-gradient(135deg, #1a4b8c 0%, #0f3460 100%);
            border: none;
            color: white;
            padding: 0.75rem 2rem;
            border-radius: 25px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            transition: all 0.3s ease;
            margin-bottom: 2rem;
        }
        
        .back-button:hover {
            background: linear-gradient(135deg, #0f3460 0%, #1a4b8c 100%);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(26, 75, 140, 0.4);
            color: white;
        }
        
        .back-button i {
            margin-right: 0.5rem;
        }

        .whatsapp-button {
            background: linear-gradient(135deg, #25D366 0%, #128C7E 100%);
            border: none;
            color: white;
            padding: 0.75rem 2rem;
            border-radius: 25px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            transition: all 0.3s ease;
            margin-bottom: 2rem;
            margin-<?= $dir === 'rtl' ? 'right' : 'left' ?>: 0.5rem;
        }
        
        .whatsapp-button:hover {
            background: linear-gradient(135deg, #128C7E 0%, #25D366 100%);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(18, 140, 126, 0.4);
            color: white;
        }
        
        .whatsapp-button i {
            margin-right: 0.5rem;
        }
        
        .exhibition-description {
            color: white;
            line-height: 1.8;
            font-size: 1.1rem;
        }
        
        .status-badge {
            display: inline-block;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .status-active {
            background: linear-gradient(135deg, #28a745, #20c997);
            color: white;
        }
        
        .status-inactive {
            background: linear-gradient(135deg, #6c757d, #495057);
            color: white;
        }
        
        .website-link {
            color: #ffc107;
            text-decoration: none;
            font-weight: 600;
        }
        
        .website-link:hover {
            color: #ffed4e;
            text-decoration: underline;
        }
        
        /* Footer Styles */
        .footer {
            background: linear-gradient(135deg, rgba(8, 25, 77, 0.95), rgba(8, 25, 77, 0.85));
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            padding: 4rem 0 2rem;
            position: relative;
            overflow: hidden;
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
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            background: rgba(255, 255, 255, 0.1);
            color: white;
            border-radius: 50%;
            text-decoration: none;
            transition: all 0.3s ease;
            font-size: 1.2rem;
        }
        
        .social-link:hover {
            background: rgba(255, 255, 255, 0.2);
            transform: translateY(-2px);
            color: white;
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
            background: #00d4ff;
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
            align-items: flex-start;
            gap: 0.75rem;
            color: rgba(255, 255, 255, 0.8);
        }
        
        .contact-item i {
            color: #00d4ff;
            font-size: 1.1rem;
            margin-top: 0.2rem;
            flex-shrink: 0;
        }
        
        .contact-item a {
            color: inherit;
            text-decoration: none;
            transition: color 0.3s ease;
        }
        
        .contact-item a:hover {
            color: white;
        }
        
        .phone-numbers {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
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
            flex-wrap: wrap;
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
        
        /* Footer Responsive Design */
        @media (max-width: 991.98px) {
            .footer {
                padding: 3rem 0 1.5rem;
            }
            
            .footer-bottom-links {
                justify-content: center;
                margin-top: 1rem;
            }
            
            .copyright-text {
                text-align: center;
                margin-bottom: 1rem;
            }
        }
        
        /* Mobile overlay menu */
        .mobile-overlay {
            display: none !important;
            position: fixed !important;
            top: 0 !important;
            left: 0 !important;
            right: 0 !important;
            bottom: 0 !important;
            background: rgba(0, 0, 0, 0.8) !important;
            backdrop-filter: blur(10px) !important;
            -webkit-backdrop-filter: blur(10px) !important;
            z-index: 9999 !important;
            opacity: 0 !important;
            transition: opacity 0.3s ease !important;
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
            gap: 0.5rem !important;
            justify-content: center !important;
            align-items: center !important;
            flex-wrap: wrap !important;
        }
        
        .language-option {
            color: white !important;
            text-decoration: none !important;
            font-size: 0.8rem !important;
            padding: 0.4rem 0.8rem !important;
            border-radius: 8px !important;
            transition: all 0.3s ease !important;
            display: flex !important;
            align-items: center !important;
            gap: 0.4rem !important;
            background: rgba(255, 255, 255, 0.1) !important;
            border: 1px solid rgba(255, 255, 255, 0.2) !important;
        }
        
        .language-option:hover {
            background: rgba(255, 255, 255, 0.2) !important;
            transform: translateY(-2px) !important;
            color: white !important;
        }
        
        .language-option.active {
            background: rgba(255, 255, 255, 0.3) !important;
            border-color: rgba(255, 255, 255, 0.5) !important;
            font-weight: 600 !important;
        }
        
        .language-option i {
            font-size: 1rem !important;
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
    </style>
</head>
<body>
    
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
                    <a href="?lang=en" class="language-option <?= $currentLang === 'en' ? 'active' : '' ?>">
                        <i class="bi bi-translate"></i>
                        English
                    </a>
                    <a href="?lang=ar" class="language-option <?= $currentLang === 'ar' ? 'active' : '' ?>">
                        <i class="bi bi-translate"></i>
                        العربية
                    </a>
                    <a href="?lang=ku" class="language-option <?= $currentLang === 'ku' ? 'active' : '' ?>">
                        <i class="bi bi-translate"></i>
                        کوردی
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <div class="exhibition-detail-container">
        <div class="container">
            <a href="exhibitions.php" class="back-button">
                <i class="bi bi-arrow-left"></i>
                <?= $t['back_to_exhibitions'] ?? 'Back to Exhibitions' ?>
            </a>
            
            <div class="exhibition-header">
                <h1 class="exhibition-title"><?= htmlspecialchars($exhibition['title'] ?? 'Exhibition Title') ?></h1>
                <div class="exhibition-meta">
                    <span class="status-badge <?= $exhibition['status'] === 'active' ? 'status-active' : 'status-inactive' ?>">
                        <?= $exhibition['status'] === 'active' ? ($t['active'] ?? 'Active') : ($t['inactive'] ?? 'Inactive') ?>
                    </span>
                </div>
            </div>
            
            <?php if (!empty($exhibition['image'])): ?>
                <?php 
                // Fix image path: if it starts with ../, replace with just the uploads part
                $image_path = $exhibition['image'];
                if (strpos($image_path, '../uploads/') === 0) {
                    $image_path = 'uploads/' . substr($image_path, 11); // Remove '../uploads/' and add 'uploads/'
                }
                ?>
                <img src="<?= htmlspecialchars($image_path) ?>" 
                     alt="<?= htmlspecialchars($exhibition['title'] ?? 'Exhibition Image') ?>" 
                     class="exhibition-image">
            <?php endif; ?>
            
            <div class="exhibition-content">
                <div class="exhibition-info">
                    <div class="info-item">
                        <i class="bi bi-geo-alt info-icon"></i>
                        <span class="info-label"><?= $t['venue'] ?? 'Venue' ?>:</span>
                        <span><?= htmlspecialchars($exhibition['venue'] ?: 'Online Event') ?></span>
                    </div>
                    
                    <div class="info-item">
                        <i class="bi bi-flag info-icon"></i>
                        <span class="info-label"><?= $t['country'] ?? 'Country' ?>:</span>
                        <span><?= htmlspecialchars($exhibition['country_name'] ?? 'N/A') ?></span>
                    </div>
                    
                    <div class="info-item">
                        <i class="bi bi-tag info-icon"></i>
                        <span class="info-label"><?= $t['category'] ?? 'Category' ?>:</span>
                        <span><?= htmlspecialchars($exhibition['category_name'] ?? 'N/A') ?></span>
                    </div>
                    
                    <?php if (!empty($exhibition['start_date'])): ?>
                    <div class="info-item">
                        <i class="bi bi-calendar-event info-icon"></i>
                        <span class="info-label"><?= $t['start_date'] ?? 'Start Date' ?>:</span>
                        <span><?= formatDate($exhibition['start_date'], $currentLang) ?></span>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($exhibition['end_date'])): ?>
                    <div class="info-item">
                        <i class="bi bi-calendar-check info-icon"></i>
                        <span class="info-label"><?= $t['end_date'] ?? 'End Date' ?>:</span>
                        <span><?= formatDate($exhibition['end_date'], $currentLang) ?></span>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($exhibition['website'])): ?>
                    <div class="info-item">
                        <i class="bi bi-globe info-icon"></i>
                        <span class="info-label"><?= $t['website'] ?? 'Website' ?>:</span>
                        <a href="<?= htmlspecialchars($exhibition['website']) ?>" target="_blank" class="website-link">
                            <?= htmlspecialchars($exhibition['website']) ?>
                        </a>
                    </div>
                    <?php endif; ?>
                </div>
                
                <?php if (!empty($exhibition['description'])): ?>
                <div class="exhibition-description">
                    <h4 style="color: white; margin-bottom: 1rem;"><?= $t['description'] ?? 'Description' ?></h4>
                    <p><?= nl2br(htmlspecialchars($exhibition['description'])) ?></p>
                    <?php 
                        $wa_number = '9647500223022';
                        $wa_text = urlencode('Hello, I am interested in the exhibition: ' . ($exhibition['title'] ?? ''));
                    ?>
                    <a href="https://wa.me/<?= $wa_number ?>?text=<?= $wa_text ?>" target="_blank" rel="noopener" class="whatsapp-button">
                        <i class="bi bi-whatsapp"></i>
                        <?= $t['contact_on_whatsapp'] ?? 'Contact on WhatsApp' ?>
                    </a>
                </div>
                <?php endif; ?>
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
                            <?= $t['footer_description'] ?? 'Your premier destination for exhibitions and events' ?>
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
                        <h6 class="footer-subtitle"><?= $t['quick_links'] ?? 'Quick Links' ?></h6>
                        <ul class="footer-links">
                            <li><a href="index.php"><i class="bi bi-house-door me-1"></i><?= $t['home'] ?? 'Home' ?></a></li>
                            <li><a href="<?= getLanguageUrl('about.php') ?>"><i class="bi bi-info-circle me-1"></i><?= $t['about'] ?? 'About' ?></a></li>
                            <li><a href="<?= getLanguageUrl('exhibitions.php') ?>"><i class="bi bi-calendar-event me-1"></i><?= $t['exhibitions'] ?? 'Exhibitions' ?></a></li>
                            <li><a href="<?= getLanguageUrl('news.php') ?>"><i class="bi bi-newspaper me-1"></i><?= $t['news'] ?? 'News' ?></a></li>
                            <li><a href="<?= getLanguageUrl('services.php') ?>"><i class="bi bi-gear-wide-connected me-1"></i><?= $t['services'] ?? 'Services' ?></a></li>
                            <li><a href="<?= getLanguageUrl('partners.php') ?>"><i class="bi bi-building me-1"></i><?= $t['partners'] ?? 'Partners' ?></a></li>
                            <li><a href="<?= getLanguageUrl('gallery.php') ?>"><i class="bi bi-images me-1"></i><?= $t['gallery'] ?? 'Gallery' ?></a></li>
                            <li><a href="<?= getLanguageUrl('information.php') ?>"><i class="bi bi-info-square me-1"></i><?= $t['information'] ?? 'Information' ?></a></li>
                            <li><a href="<?= getLanguageUrl('contact.php') ?>"><i class="bi bi-envelope me-1"></i><?= $t['contact'] ?? 'Contact' ?></a></li>
                        </ul>
                    </div>
                </div>
                
                <!-- Contact Info -->
                <div class="col-lg-4 col-md-6 mb-4">
                    <div class="footer-section">
                        <h6 class="footer-subtitle"><?= $t['contact_us'] ?? 'Contact Us' ?></h6>
                        <div class="contact-info">
                            <div class="contact-item">
                                <i class="bi bi-geo-alt-fill"></i>
                                <a href="https://www.google.com/maps/search/?api=1&query=Erbil%20One%20Tower%20Zanyari" target="_blank" rel="noopener" style="color: inherit; text-decoration: none;">
                                    <?= $t['address_text'] ?? 'Erbil One Tower, Zanyari, Kurdistan Region, Iraq' ?>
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
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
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
    </script>
</body>
</html>
