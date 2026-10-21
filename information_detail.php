<?php
require_once 'includes/config.php';
require_once 'includes/languages.php';

$currentLang = getCurrentLanguage();
$t = getTranslations($currentLang);
$dir = getLanguageDirection($currentLang);

// Get blog ID from URL
$blog_id = $_GET['id'] ?? null;

if (!$blog_id) {
    header('Location: information.php');
    exit;
}

// Fetch specific blog entry
try {
    $blog_query = "SELECT * FROM blog WHERE id = ? AND status = 'active'";
    $blog_stmt = $pdo->prepare($blog_query);
    $blog_stmt->execute([$blog_id]);
    $blog = $blog_stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$blog) {
        header('Location: information.php');
        exit;
    }
} catch (PDOException $e) {
    header('Location: information.php');
    exit;
}

// Function to get localized content
function getLocalizedContent($item, $field, $currentLang) {
    $lang_field = $field . '_' . $currentLang;
    return !empty($item[$lang_field]) ? $item[$lang_field] : $item[$field . '_ku'];
}

// Function to format date
function formatDate($date_string, $currentLang) {
    if (empty($date_string)) return '';
    $date = new DateTime($date_string);
    $formats = [
        'ku' => 'Y-m-d',
        'ar' => 'Y-m-d',
        'en' => 'M d, Y'
    ];
    return $date->format($formats[$currentLang] ?? 'M d, Y');
}
?>

<!DOCTYPE html>
<html lang="<?= $currentLang ?>" dir="<?= $dir ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars(getLocalizedContent($blog, 'title', $currentLang)) ?> - Tashawan EXPO</title>
    <link rel="icon" type="image/png" href="loggoo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="assets/css/professional-bg.css" rel="stylesheet">
    <link href="assets/css/beautiful-theme.css" rel="stylesheet">
    <link href="assets/css/rtl-fixes.css" rel="stylesheet">
    <style>
        /* Speda Font for Kurdish Language */
        @font-face {
            font-family: 'Speda';
            src: url('Speda-Bold.ttf') format('truetype');
            font-weight: normal;
            font-style: normal;
            font-display: swap;
        }

        @font-face {
            font-family: 'SpedaBold';
            src: url('Speda-Bold.ttf') format('truetype');
            font-weight: 700;
            font-style: normal;
            font-display: swap;
        }

        @font-face {
            font-family: 'Speda';
            src: url('Speda-Bold.ttf') format('truetype');
            font-weight: 700;
            font-style: normal;
            font-display: swap;
        }

        /* Global Speda font application */
        html, body {
            font-family: 'Speda', 'Rabar', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif !important;
        }

        h1, h2, h3, h4, h5, h6,
        .blog-title,
        .blog-subtitle,
        .footer-title,
        .footer-subtitle {
            font-family: 'Speda', 'Rabar', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif !important;
            font-weight: 700;
        }

        p, a, li, span, label, input, textarea, select,
        button, .btn, .blog-content, .blog-description {
            font-family: 'Speda', 'Rabar', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif !important;
        }

        /* RTL Language Support for Titles */
        [dir="rtl"] .blog-title,
        [dir="rtl"] .blog-subtitle,
        [dir="rtl"] .footer-title,
        [dir="rtl"] .footer-subtitle {
            line-height: 1.4 !important;
            padding-bottom: 0.2em !important;
            font-family: 'Speda', 'Rabar', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif !important;
            text-rendering: optimizeLegibility !important;
            -webkit-font-smoothing: antialiased !important;
            -moz-osx-font-smoothing: grayscale !important;
        }

        [dir="rtl"] h1,
        [dir="rtl"] h2,
        [dir="rtl"] h3,
        [dir="rtl"] h4,
        [dir="rtl"] h5,
        [dir="rtl"] h6 {
            line-height: 1.4 !important;
            padding-bottom: 0.2em !important;
            margin-bottom: 0.5em !important;
            font-family: 'Speda', 'Rabar', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif !important;
            text-rendering: optimizeLegibility !important;
            -webkit-font-smoothing: antialiased !important;
            -moz-osx-font-smoothing: grayscale !important;
            overflow: visible !important;
            white-space: normal !important;
            word-wrap: break-word !important;
        }

        [dir="rtl"] p,
        [dir="rtl"] a,
        [dir="rtl"] li,
        [dir="rtl"] span,
        [dir="rtl"] .blog-content,
        [dir="rtl"] .blog-description,
        [dir="rtl"] .footer,
        [dir="rtl"] .footer a,
        [dir="rtl"] .footer p,
        [dir="rtl"] .contact-info {
            font-family: 'Speda', 'Rabar', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif !important;
        }

        /* Footer contact email: remove underline and match footer text color */
        .footer .contact-item a { text-decoration: none; color: rgba(255, 255, 255, 0.8); }
        .footer .contact-item a:hover { color: white; }
        
        .blog-detail-container {
            padding: 3rem 0;
            min-height: 80vh;
        }
        
        .blog-header {
            text-align: center;
            margin-bottom: 3rem;
        }
        
        .blog-title {
            color: white;
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 1rem;
        }
        
        .blog-subtitle {
            color: rgba(255, 255, 255, 0.9);
            font-size: 1.3rem;
            margin-bottom: 1rem;
        }
        
        .blog-meta {
            color: rgba(255, 255, 255, 0.8);
            margin-bottom: 2rem;
        }
        
        .blog-image {
            width: 100%;
            max-width: 800px;
            height: 400px;
            object-fit: cover;
            border-radius: 15px;
            margin: 0 auto 2rem;
            display: block;
        }
        
        .blog-content {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(20px);
            border-radius: 15px;
            padding: 2rem;
            color: white;
            line-height: 1.8;
            font-size: 1.1rem;
        }
        
        .back-button {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            border: 1px solid rgba(255, 255, 255, 0.3);
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            text-decoration: none;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 2rem;
        }
        
        .back-button:hover {
            background: rgba(255, 255, 255, 0.3);
            color: white;
            transform: translateY(-2px);
        }
        
        
        /* Responsive Design */
        @media (max-width: 768px) {
            .blog-title {
                font-size: 1.8rem;
            }
            
            .blog-subtitle {
                font-size: 1.1rem;
            }
            
            .blog-content {
                padding: 1.5rem;
                font-size: 1rem;
            }
            
            .blog-image {
                height: 250px;
            }
        }
        
        body {
            background-color: var(--primary-color);
            font-family: var(--font-primary);
        }
        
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

        /* Force phone numbers to display left-to-right in all languages */
        .contact-item .phone-numbers,
        .contact-item .phone-numbers div,
        .contact-info .contact-item .phone-numbers,
        .contact-info .contact-item .phone-numbers div {
            direction: ltr !important;
            text-align: left !important;
            unicode-bidi: bidi-override !important;
        }

        /* Override any RTL inheritance */
        [dir="rtl"] .contact-item .phone-numbers,
        [dir="rtl"] .contact-item .phone-numbers div,
        [dir="rtl"] .contact-info .contact-item .phone-numbers,
        [dir="rtl"] .contact-info .contact-item .phone-numbers div {
            direction: ltr !important;
            text-align: left !important;
            unicode-bidi: bidi-override !important;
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

        /* Footer Responsive Design */
        @media (max-width: 991.98px) {
            .footer {
                padding: 3rem 0 1.5rem;
            }
            
            .footer-title {
                font-size: 1.2rem;
            }
            
            .footer-subtitle {
                font-size: 1rem;
            }
        }
        
        @media (max-width: 768px) {
            .footer {
                padding: 2.5rem 0 1.5rem;
            }
            
            .social-links {
                justify-content: center;
            }
            
            .contact-item .phone-numbers {
                display: flex !important;
                flex-direction: column !important;
                gap: 0.3rem !important;
            }
        }
    </style>
</head>
<body>
    <!-- Professional Animated Background -->
    <div class="professional-bg">
        <div class="bg-element-3"></div>
    </div>
    
    <!-- Blog Detail Container -->
    <div class="blog-detail-container">
        <div class="container">
            <!-- Back Button -->
            <a href="<?= getLanguageUrl('information.php') ?>" class="back-button">
                <i class="bi bi-arrow-left"></i>
                <?= $currentLang === 'ku' ? 'گەڕانەوە بۆ زانیارییەکان' : ($currentLang === 'ar' ? 'العودة إلى المعلومات' : 'Back to Information') ?>
            </a>
            
            <!-- Blog Header -->
            <div class="blog-header">
                <h1 class="blog-title">
                    <?= htmlspecialchars(getLocalizedContent($blog, 'title', $currentLang)) ?>
                </h1>
                
                <?php if (getLocalizedContent($blog, 'subtitle', $currentLang)): ?>
                    <p class="blog-subtitle">
                        <?= htmlspecialchars(getLocalizedContent($blog, 'subtitle', $currentLang)) ?>
                    </p>
                <?php endif; ?>
                
                <div class="blog-meta">
                    <?php if ($blog['created_at']): ?>
                        <span>
                            <i class="bi bi-calendar me-1"></i>
                            <?= $currentLang === 'ku' ? 'بەروار' : ($currentLang === 'ar' ? 'التاريخ' : 'Date') ?>: <?= formatDate($blog['created_at'], $currentLang) ?>
                        </span>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Blog Image -->
            <?php if (!empty($blog['main_image'])): ?>
                <?php 
                // Fix image path - remove ../ if present
                $image_path = $blog['main_image'];
                if (strpos($image_path, '../uploads/') === 0) {
                    $image_path = str_replace('../uploads/', 'uploads/', $image_path);
                }
                ?>
                <img src="<?= htmlspecialchars($image_path) ?>" 
                     alt="<?= htmlspecialchars(getLocalizedContent($blog, 'title', $currentLang)) ?>" 
                     class="blog-image"
                     onerror="this.style.display='none'">
            <?php endif; ?>
            
            <!-- Blog Content -->
            <div class="blog-content">
                <?= nl2br(htmlspecialchars(getLocalizedContent($blog, 'description', $currentLang))) ?>
            </div>
        </div>
    </div>
    
    <!-- Footer -->
    <footer class="footer mt-5">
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
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

