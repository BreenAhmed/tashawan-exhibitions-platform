<?php
// Ticker Content Template - Include this file in all pages that need ticker functionality
?>
<!-- Left Side: Scrolling Sponsors & Info -->
<div class="top-left-content">
    <div class="sponsors-ticker">
        <div class="ticker-content">
            <?php
            // Fetch ticker items from database
            try {
                $ticker_query = "SELECT * FROM ticker_items WHERE status = 'active' ORDER BY sort_order ASC, created_at DESC";
                $ticker_stmt = $pdo->prepare($ticker_query);
                $ticker_stmt->execute();
                $ticker_items = $ticker_stmt->fetchAll(PDO::FETCH_ASSOC);
                
                $first_item = true;
                foreach($ticker_items as $ticker_item):
                    if(!$first_item): ?>
                        <span class="separator">•</span>
                    <?php endif;
                    $first_item = false;
                    
                    $title_column = $currentLang === 'ar' ? 'title_ar' : ($currentLang === 'en' ? 'title_en' : 'title_ku');
                    $display_title = !empty($ticker_item[$title_column]) ? $ticker_item[$title_column] : $ticker_item['title_ku'];
                    
                    $item_class = in_array($ticker_item['type'], ['contact', 'announcement', 'promotion']) ? 'info-item' : 'sponsor-item';
                    
                    if($ticker_item['url']): ?>
                        <a href="<?= htmlspecialchars($ticker_item['url']) ?>" target="_blank" class="<?= $item_class ?>" style="text-decoration: none; color: white !important;">
                            <i class="bi <?= $ticker_item['icon'] ?> <?= $ticker_item['color'] ?> me-1"></i>
                            <small style="color: white !important;"><?= htmlspecialchars($display_title) ?></small>
                        </a>
                    <?php else: ?>
                        <span class="<?= $item_class ?>" style="color: white !important;">
                            <i class="bi <?= $ticker_item['icon'] ?> <?= $ticker_item['color'] ?> me-1"></i>
                            <small style="color: white !important;"><?= htmlspecialchars($display_title) ?></small>
                        </span>
                    <?php endif;
                endforeach;
                
                // Fallback content if no active ticker items
                if(empty($ticker_items)): ?>
                    <span class="info-item" style="color: white !important;">
                        <i class="bi bi-telephone me-1" style="color: white !important;"></i>
                        <small style="color: white !important;">+964 750 022 3022</small>
                    </span>
                    <span class="separator" style="color: white !important;">•</span>
                    <span class="info-item" style="color: white !important;">
                        <i class="bi bi-envelope me-1" style="color: white !important;"></i>
                        <small style="color: white !important;"><a href="mailto:info@tashawan.com" style="color: white !important; text-decoration: none;">info@tashawan.com</a></small>
                    </span>
                <?php endif;
            } catch(PDOException $e) {
                // Fallback content on database error
                ?>
                <span class="info-item" style="color: white !important;">
                    <i class="bi bi-telephone me-1" style="color: white !important;"></i>
                    <small style="color: white !important;">+964 750 022 3022</small>
                </span>
                <span class="separator" style="color: white !important;">•</span>
                <span class="info-item" style="color: white !important;">
                    <i class="bi bi-envelope me-1" style="color: white !important;"></i>
                    <small style="color: white !important;"><a href="mailto:info@tashawan.com" style="color: white !important; text-decoration: none;">info@tashawan.com</a></small>
                </span>
                <?php
                error_log("Ticker items database error: " . $e->getMessage());
            }
            ?>
        </div>
    </div>
</div>

<!-- Right Side: Social Media Icons -->
<div class="top-social-icons">
    <a href="https://www.facebook.com/tashawangroup?rdid=5gBb34VdmR5LJkt3&share_url=https%3A%2F%2Fwww.facebook.com%2Fshare%2F1NXUWsAmkH%2F#" target="_blank" class="top-social-icon facebook" title="Facebook">
        <i class="bi bi-facebook"></i>
    </a>
    <a href="https://www.instagram.com/tashawan.group?igsh=MTJhamkxZWJlNzBlaw%3D%3D" target="_blank" class="top-social-icon instagram" title="Instagram">
        <i class="bi bi-instagram"></i>
    </a>
    <a href="https://api.whatsapp.com/send/?phone=9647500223022&text=Exhibition+Details%0A%E2%80%8E%0D%0A%E2%95%90%E2%95%90%E2%95%90%E2%95%90%E2%95%90%E2%95%90%E2%95%90%E2%95%90%E2%95%90%E2%95%90%E2%95%90%E2%95%90%E2%95%90%E2%95%90%0A%E2%80%8E%0D%0A%EF%BF%BD+%2AEvent%3A%2A+%D9%85%D8%B9%D8%B1%D8%B6+%D8%A7%D9%84%D8%A5%D9%82%D8%A7%D9%85%D8%A9+%D9%88%D8%A7%D9%84%D8%AF%D9%8A%D9%83%D9%88%D8%B1%D8%A7%D8%AA%0A%E2%80%8E%0D%0A%EF%BF%BD+%2ALocation%3A%2A+Bordeaux%0A%E2%80%8E%0D%0A%EF%BF%BD+%2ACountry%3A%2A+%D9%81%D8%B1%D9%86%D8%B3%D8%A7%0A%E2%80%8E%0D%0A%EF%BF%BD+%2AStart+Date%3A%2A+06%2F03%2F2026%0A%E2%80%8E%0D%0A%EF%BF%BD+%2AEnd+Date%3A%2A+08%2F03%2F2026%0A%E2%80%8E%0D%0A%E2%95%90%E2%95%90%E2%95%90%E2%95%90%E2%95%90%E2%95%90%E2%95%90%E2%95%90%E2%95%90%E2%95%90%E2%95%90%E2%95%90%E2%95%90%E2%95%90%0A%E2%80%8E%0D%0ATashawan+Group+%EF%BF%BD&type=phone_number&app_absent=0" target="_blank" class="top-social-icon whatsapp" title="WhatsApp">
        <i class="bi bi-whatsapp"></i>
    </a>
</div>








