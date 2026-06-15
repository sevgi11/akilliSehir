<?php 
/**
 * Herkese Açık Duyurular Sayfası
 * 
 * Bu sayfa belediyenin resmi duyurularını listeler. 
 * Kategori tabları ile filtreleme yapılabilir. 
 * Görseller orijinal oranlarında küçük thumbnail'ler olarak gösterilir.
 */
require_once 'inc/header.php'; 

// Kategori filtresi al
$category_filter = $_GET['kategori'] ?? 'Tümü';
$valid_categories = ['Tümü', 'Altyapı', 'Ulaşım', 'Etkinlik', 'Sağlık', 'Eğitim', 'Genel'];
if (!in_array($category_filter, $valid_categories)) {
    $category_filter = 'Tümü';
}
?>

<!-- Hero Alanı -->
<div class="hero" style="padding: 4rem 1rem 3rem 1rem; margin-bottom: 3rem;">
    <div class="container">
        <h1 style="font-size: 2.8rem; font-weight: 700; margin-bottom: 0.8rem; background: linear-gradient(135deg, #ffffff 0%, #a5f3fc 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">Şehir Duyuruları</h1>
        <p style="font-size: 1.1rem; opacity: 0.9;">Belediyemizden en güncel resmi haberler, duyurular ve altyapı bildirimleri.</p>
    </div>
</div>

<div class="container" style="max-width: 1000px; margin: 0 auto; padding-bottom: 5rem;">
    
    <!-- Kategori Filtre Butonları -->
    <div style="display: flex; gap: 0.8rem; margin-bottom: 2.5rem; flex-wrap: wrap; justify-content: center; border-bottom: 1px solid var(--border-color); padding-bottom: 1.2rem;">
        <?php foreach ($valid_categories as $cat): ?>
            <a href="duyurular.php?kategori=<?php echo urlencode($cat); ?>" 
               class="btn <?php echo $category_filter === $cat ? 'btn-primary' : 'btn-outline'; ?>" 
               style="padding: 0.5rem 1.2rem; font-size: 0.88rem; border-radius: 99px; transition: all 0.3s ease; display: flex; align-items: center; gap: 0.4rem;">
                <?php
                // Kategorilere göre ikonlar
                $icons = [
                    'Tümü' => 'fa-list',
                    'Altyapı' => 'fa-road',
                    'Ulaşım' => 'fa-bus',
                    'Etkinlik' => 'fa-calendar-days',
                    'Sağlık' => 'fa-heart-pulse',
                    'Eğitim' => 'fa-graduation-cap',
                    'Genel' => 'fa-circle-info'
                ];
                $icon = $icons[$cat] ?? 'fa-bullhorn';
                ?>
                <i class="fa-solid <?php echo $icon; ?>"></i>
                <?php echo $cat; ?>
            </a>
        <?php endforeach; ?>
    </div>

    <!-- Duyuru Listesi -->
    <div style="display: flex; flex-direction: column; gap: 2rem;">
        <?php
        // Veritabanından duyuruları çek
        if ($category_filter === 'Tümü') {
            $stmt = $db->query("SELECT a.*, u.name as admin_name FROM announcements a LEFT JOIN users u ON a.admin_id = u.id ORDER BY a.created_at DESC");
        } else {
            $stmt = $db->prepare("SELECT a.*, u.name as admin_name FROM announcements a LEFT JOIN users u ON a.admin_id = u.id WHERE a.category = ? ORDER BY a.created_at DESC");
            $stmt->execute([$category_filter]);
        }
        $announcements = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (count($announcements) > 0):
            foreach ($announcements as $ann):
                $date = date('d.m.Y H:i', strtotime($ann['created_at']));
                
                // Kategori renkleri
                $cat = $ann['category'] ?? 'Genel';
                $cat_styles = [
                    'Altyapı' => 'background: rgba(14, 165, 233, 0.12); color: #0284c7;',
                    'Ulaşım' => 'background: rgba(139, 92, 246, 0.12); color: #7c3aed;',
                    'Etkinlik' => 'background: rgba(236, 72, 153, 0.12); color: #db2777;',
                    'Sağlık' => 'background: rgba(20, 184, 166, 0.12); color: #0d9488;',
                    'Eğitim' => 'background: rgba(245, 158, 11, 0.12); color: #d97706;',
                    'Genel' => 'background: rgba(107, 114, 128, 0.12); color: #4b5563;'
                ];
                $badge_style = $cat_styles[$cat] ?? $cat_styles['Genel'];
        ?>
            <div class="glass-card" style="padding: 1.8rem; border-radius: 12px; display: flex; gap: 2rem; align-items: flex-start; transition: transform 0.3s ease, box-shadow 0.3s ease; border: 1px solid rgba(226, 232, 240, 0.8);">
                
                <!-- Küçük, tam boyutu görünen görsel alanı (Thumbnail) -->
                <?php if (!empty($ann['image_url'])): ?>
                    <div style="width: 180px; height: 130px; flex-shrink: 0;">
                        <div class="ai-image-container">
                            <div class="ai-image-shimmer"></div>
                            <img src="<?php echo htmlspecialchars($ann['image_url']); ?>" 
                                 alt="Duyuru Görseli" 
                                 onload="this.style.opacity='1'; this.previousElementSibling.style.display='none';">
                        </div>
                    </div>
                <?php endif; ?>
                
                <!-- Duyuru İçeriği -->
                <div style="flex: 1;">
                    <div style="display: flex; justify-content: space-between; align-items: center; gap: 1rem; margin-bottom: 0.8rem; flex-wrap: wrap;">
                        <h3 style="color: var(--primary); font-size: 1.25rem; font-weight: 700; margin: 0;"><?php echo htmlspecialchars($ann['title'] ?? 'Duyuru'); ?></h3>
                        <div style="display: flex; gap: 0.6rem; align-items: center;">
                            <span style="font-size: 0.78rem; font-weight: 600; padding: 0.25rem 0.6rem; border-radius: 4px; <?php echo $badge_style; ?>">
                                <?php echo htmlspecialchars($cat); ?>
                            </span>
                            <span style="color: var(--text-muted); font-size: 0.82rem; font-weight: 500;">
                                <i class="fa-regular fa-clock"></i> <?php echo $date; ?>
                            </span>
                        </div>
                    </div>
                    
                    <p style="color: var(--text-main); line-height: 1.6; font-size: 0.95rem; margin: 0; white-space: pre-line;">
                        <?php echo htmlspecialchars($ann['generated_content']); ?>
                    </p>
                    
                    <div style="margin-top: 1rem; border-top: 1px dashed #e2e8f0; padding-top: 0.6rem; font-size: 0.8rem; color: var(--text-muted); display: flex; align-items: center; gap: 0.4rem;">
                        <i class="fa-solid fa-user-tie"></i> Yayınlayan: <strong><?php echo htmlspecialchars($ann['admin_name'] ?? 'Yönetici'); ?></strong>
                    </div>
                </div>
            </div>
        <?php 
            endforeach;
        else:
        ?>
            <div class="glass-card" style="text-align: center; padding: 4rem 2rem;">
                <i class="fa-solid fa-inbox fa-3x" style="color: #cbd5e1; margin-bottom: 1rem;"></i>
                <h3 style="color: var(--text-muted); font-weight: 500;">Seçilen kategoride henüz duyuru bulunmuyor</h3>
                <p style="color: var(--text-muted); font-size: 0.9rem; margin-top: 0.3rem;">En güncel haberler için diğer kategorileri inceleyebilirsiniz.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once 'inc/footer.php'; ?>
