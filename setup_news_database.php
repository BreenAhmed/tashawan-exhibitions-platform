<?php
// Database setup script for news management
require_once 'includes/config.php';

try {
    // Create news table
    $sql = "CREATE TABLE IF NOT EXISTS `news` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `title_ku` varchar(255) NOT NULL,
        `title_ar` varchar(255) DEFAULT NULL,
        `title_en` varchar(255) DEFAULT NULL,
        `content_ku` text,
        `content_ar` text,
        `content_en` text,
        `summary_ku` text,
        `summary_ar` text,
        `summary_en` text,
        `category` varchar(100) DEFAULT 'General',
        `image` varchar(255) DEFAULT NULL,
        `author` varchar(100) DEFAULT 'Admin',
        `status` enum('draft','published','archived') DEFAULT 'draft',
        `featured` tinyint(1) DEFAULT 0,
        `link_url` varchar(500) DEFAULT NULL,
        `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
        `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        KEY `status_idx` (`status`),
        KEY `category_idx` (`category`),
        KEY `featured_idx` (`featured`),
        KEY `created_at_idx` (`created_at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    $pdo->exec($sql);
    echo "✅ News table created successfully!<br>";
    
    // Insert sample news data
    $sample_news = [
        [
            'title_ku' => 'گروپی تاشوان دەست دەکات بە بەڕێوەبردنی پڕۆژەی نوێ',
            'title_ar' => 'مجموعة تاشوان تبدأ في إدارة مشروع جديد',
            'title_en' => 'Tashwan Group Starts Managing New Project',
            'content_ku' => 'گروپی تاشوان بە فەرمڵەیەکی سەرکەوتوو دەست دەکات بە بەڕێوەبردنی پڕۆژەیەکی گەورەی پێشکەوتوو لە ناوچەی کوردستان. ئەم پڕۆژەیە بەهاکەی زیاتر لە ١٠ ملیۆن دۆلارە و چاوەڕوان دەکرێت لە ماوەی ٢ ساڵدا تەواو بێت.',
            'content_ar' => 'تبدأ مجموعة تاشوان في إدارة مشروع كبير ومتقدم بنجاح في إقليم كردستان. تبلغ قيمة هذا المشروع أكثر من 10 ملايين دولار ومن المتوقع أن يكتمل في غضون عامين.',
            'content_en' => 'Tashwan Group successfully begins managing a major advanced project in the Kurdistan region. This project is valued at over $10 million and is expected to be completed within 2 years.',
            'summary_ku' => 'گروپی تاشوان دەست دەکات بە پڕۆژەیەکی گەورەی ١٠ ملیۆن دۆلار',
            'summary_ar' => 'تبدأ مجموعة تاشوان في مشروع كبير بقيمة 10 ملايين دولار',
            'summary_en' => 'Tashwan Group starts major $10 million project',
            'category' => 'Company News',
            'status' => 'published',
            'featured' => 1
        ],
        [
            'title_ku' => 'پێشانگای تەکنەلۆژیا لە ھەولێر',
            'title_ar' => 'معرض التكنولوجيا في أربيل',
            'title_en' => 'Technology Exhibition in Erbil',
            'content_ku' => 'پێشانگایەکی گەورەی تەکنەلۆژیا لە شاری ھەولێر بەڕێوە دەچێت کە لەلایەن گروپی تاشوانەوە ڕێکدەخرێت. ئەم پێشانگایە کۆمپانیاکانی تەکنەلۆژیا لە سەرانسەری جیھان کۆدەکاتەوە.',
            'content_ar' => 'سيتم تنظيم معرض تكنولوجيا كبير في مدينة أربيل من قبل مجموعة تاشوان. يجمع هذا المعرض شركات التكنولوجيا من جميع أنحاء العالم.',
            'content_en' => 'A major technology exhibition is being organized in Erbil city by Tashwan Group. This exhibition brings together technology companies from around the world.',
            'summary_ku' => 'پێشانگای تەکنەلۆژیا لە ھەولێر بەڕێوە دەچێت',
            'summary_ar' => 'معرض التكنولوجيا في أربيل قيد التنظيم',
            'summary_en' => 'Technology exhibition being organized in Erbil',
            'category' => 'Events',
            'status' => 'published',
            'featured' => 0
        ],
        [
            'title_ku' => 'گروپی تاشوان خەڵاتی باشترین کۆمپانیای ساڵ وەردەگرێت',
            'title_ar' => 'مجموعة تاشوان تفوز بجائزة أفضل شركة في العام',
            'title_en' => 'Tashwan Group Wins Best Company of the Year Award',
            'content_ku' => 'گروپی تاشوان خەڵاتی باشترین کۆمپانیای ساڵی ٢٠٢٤ وەردەگرێت لەلایەن کۆمەڵێک ڕێکخراوی نێودەوڵەتی. ئەم خەڵاتە بەهۆی کارایی بەرز و ستراتیژی داھێنەرانەیەوە بەدەست ھاتووە.',
            'content_ar' => 'فازت مجموعة تاشوان بجائزة أفضل شركة في عام 2024 من قبل عدد من المنظمات الدولية. تم منح هذه الجائزة بسبب الأداء العالي والاستراتيجية المبتكرة.',
            'content_en' => 'Tashwan Group wins the Best Company of the Year 2024 award from several international organizations. This award was given for high performance and innovative strategy.',
            'summary_ku' => 'گروپی تاشوان خەڵاتی باشترین کۆمپانیای ٢٠٢٤ وەردەگرێت',
            'summary_ar' => 'مجموعة تاشوان تفوز بجائزة أفضل شركة 2024',
            'summary_en' => 'Tashwan Group wins Best Company 2024 award',
            'category' => 'Awards',
            'status' => 'published',
            'featured' => 1
        ]
    ];
    
    $stmt = $pdo->prepare("INSERT INTO news (
        title_ku, title_ar, title_en, 
        content_ku, content_ar, content_en,
        summary_ku, summary_ar, summary_en,
        category, status, featured
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    
    foreach ($sample_news as $news) {
        $stmt->execute([
            $news['title_ku'], $news['title_ar'], $news['title_en'],
            $news['content_ku'], $news['content_ar'], $news['content_en'],
            $news['summary_ku'], $news['summary_ar'], $news['summary_en'],
            $news['category'], $news['status'], $news['featured']
        ]);
    }
    
    echo "✅ Sample news data inserted successfully!<br>";
    echo "✅ News management system is ready!<br>";
    echo "<br>You can now access the news management in your admin panel.<br>";
    echo "<a href='admin/news_crud.php'>Go to News Management</a>";
    
} catch (PDOException $e) {
    echo "❌ Error: " . $e->getMessage();
}
?>
