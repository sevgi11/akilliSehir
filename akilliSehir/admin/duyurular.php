<?php
/**
 * Yönetim Paneli - Duyurular (Admin Dashboard - Announcements Management)
 * 
 * Bu sayfa yapay zeka (Gemini) yardımıyla başlık, kategori ve anahtar kelimelere
 * dayanarak profesyonel duyuru metinleri üretmeyi, Pollinations AI ile
 * otomatik görseller oluşturmayı, onaylayıp yayınlamayı ve mevcut duyuruları yönetmeyi sağlar.
 */

session_start();
if(!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../giris.php");
    exit;
}
require_once '../inc/config.php';
require_once '../inc/gemini_api.php';

/**
 * İskenderun Belediyesi Kurumsal Kimliğine Uygun
 * Yüksek Kaliteli Vektörel (SVG) Duyuru Görseli Üretici
 */
function generate_municipality_svg($category, $title) {
    $title_esc = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
    $category_esc = htmlspecialchars($category, ENT_QUOTES, 'UTF-8');
    
    // Kategorilere göre renk paleti ve ikon yolları
    switch ($category) {
        case 'Altyapı':
            $bg_color1 = '#ea580c'; // Canlı Turuncu
            $bg_color2 = '#1e3a8a'; // Kurumsal Lacivert
            $icon_path = '
                <!-- Yol Çalışması / Altyapı İkonu (Gelişmiş Yol Konisi) -->
                <ellipse cx="400" cy="235" rx="75" ry="15" fill="#0f172a" opacity="0.3"/>
                <path d="M 330,230 L 390,105 L 410,105 L 470,230 Z" fill="#ffffff"/>
                <!-- Turuncu Şeritler -->
                <path d="M 342,205 L 394,95 L 406,95 L 458,205 Z" fill="#ea580c"/>
                <path d="M 353,180 L 396,90 L 404,90 L 447,180 Z" fill="#ffffff"/>
                <path d="M 365,155 L 397,85 L 403,85 L 435,155 Z" fill="#ea580c"/>
                <rect x="320" y="220" width="160" height="15" rx="5" fill="#f8fafc" stroke="#e2e8f0" stroke-width="2"/>
                <rect x="340" y="225" width="120" height="5" rx="2" fill="#ea580c"/>
            ';
            break;
        case 'Ulaşım':
            $bg_color1 = '#0d9488'; // Turkuaz / Teal
            $bg_color2 = '#1e3a8a'; // Kurumsal Lacivert
            $icon_path = '
                <!-- Ulaşım İkonu (Modern Otobüs Silüeti) -->
                <rect x="335" y="225" width="130" height="12" rx="6" fill="#0f172a" opacity="0.3"/>
                <rect x="340" y="110" width="120" height="110" rx="18" fill="#ffffff" stroke="#e2e8f0" stroke-width="3"/>
                <rect x="340" y="180" width="120" height="25" fill="#0d9488"/>
                <!-- Pencereler -->
                <rect x="350" y="125" width="45" height="45" rx="8" fill="#1e3a8a"/>
                <rect x="405" y="125" width="45" height="45" rx="8" fill="#1e3a8a"/>
                <!-- Tekerlekler -->
                <circle cx="370" cy="220" r="16" fill="#1e3a8a"/>
                <circle cx="370" cy="220" r="6" fill="#ffffff"/>
                <circle cx="430" cy="220" r="16" fill="#1e3a8a"/>
                <circle cx="430" cy="220" r="6" fill="#ffffff"/>
                <!-- Farlar -->
                <circle cx="355" cy="192" r="6" fill="#f59e0b"/>
                <circle cx="445" cy="192" r="6" fill="#f59e0b"/>
            ';
            break;
        case 'Etkinlik':
            $bg_color1 = '#7c3aed'; // Mor / Violet
            $bg_color2 = '#1e3a8a'; // Kurumsal Lacivert
            $icon_path = '
                <!-- Kültürel Etkinlik İkonu (Modern Megafon / Duyuru) -->
                <ellipse cx="400" cy="230" rx="60" ry="10" fill="#0f172a" opacity="0.3"/>
                <path d="M 350,180 L 410,140 L 410,210 L 350,170 Z" fill="#ffffff" stroke="#e2e8f0" stroke-width="3"/>
                <path d="M 410,140 C 425,140 440,155 440,175 C 440,195 425,210 410,210 Z" fill="#7c3aed"/>
                <!-- Sap kısmı -->
                <rect x="365" y="175" width="15" height="45" rx="5" fill="#ffffff" transform="rotate(-15 365 175)" stroke="#e2e8f0" stroke-width="2"/>
                <!-- Ses Dalgaları -->
                <path d="M 455,150 A 35,35 0 0,1 455,200" fill="none" stroke="#ffffff" stroke-width="5" stroke-linecap="round"/>
                <path d="M 468,140 A 55,55 0 0,1 468,210" fill="none" stroke="#ffffff" stroke-width="5" stroke-linecap="round" opacity="0.7"/>
            ';
            break;
        case 'Sağlık':
            $bg_color1 = '#10b981'; // Zümrüt Yeşili
            $bg_color2 = '#1e3a8a'; // Kurumsal Lacivert
            $icon_path = '
                <!-- Sağlık / Yaşam İkonu (Kalkan & Medikal Artı) -->
                <ellipse cx="400" cy="240" rx="50" ry="8" fill="#0f172a" opacity="0.3"/>
                <path d="M 400,100 C 430,100 460,110 460,140 C 460,190 400,230 400,230 C 400,230 340,190 340,140 C 340,110 370,100 400,100 Z" fill="#ffffff" stroke="#e2e8f0" stroke-width="3"/>
                <rect x="390" y="130" width="20" height="60" rx="4" fill="#10b981"/>
                <rect x="370" y="150" width="60" height="20" rx="4" fill="#10b981"/>
            ';
            break;
        case 'Eğitim':
            $bg_color1 = '#f59e0b'; // Kehribar Sarısı
            $bg_color2 = '#1e3a8a'; // Kurumsal Lacivert
            $icon_path = '
                <!-- Eğitim / Gençlik İkonu (Mezuniyet Kep) -->
                <ellipse cx="400" cy="225" rx="70" ry="10" fill="#0f172a" opacity="0.3"/>
                <path d="M 400,115 L 475,150 L 400,185 L 325,150 Z" fill="#ffffff" stroke="#e2e8f0" stroke-width="3"/>
                <path d="M 355,170 L 355,205 C 355,218 445,218 445,205 L 445,170" fill="#ffffff" stroke="#e2e8f0" stroke-width="2"/>
                <path d="M 400,150 L 455,175 L 455,205" fill="none" stroke="#f59e0b" stroke-width="3"/>
                <circle cx="455" cy="207" r="6" fill="#f59e0b"/>
            ';
            break;
        default:
            $bg_color1 = '#3b82f6'; // Mavi
            $bg_color2 = '#1e3a8a'; // Kurumsal Lacivert
            $icon_path = '
                <!-- Genel Duyuru İkonu (Belediye Binası / Sütunlar) -->
                <ellipse cx="400" cy="235" rx="80" ry="10" fill="#0f172a" opacity="0.3"/>
                <rect x="330" y="215" width="140" height="15" rx="3" fill="#ffffff" stroke="#e2e8f0" stroke-width="2"/>
                <rect x="340" y="125" width="120" height="15" rx="3" fill="#ffffff" stroke="#e2e8f0" stroke-width="2"/>
                <path d="M 340,125 L 400,90 L 460,125 Z" fill="#ffffff" stroke="#e2e8f0" stroke-width="2"/>
                <rect x="355" y="140" width="15" height="75" fill="#ffffff" opacity="0.95" stroke="#e2e8f0" stroke-width="1"/>
                <rect x="392" y="140" width="16" height="75" fill="#ffffff" opacity="0.95" stroke="#e2e8f0" stroke-width="1"/>
                <rect x="430" y="140" width="15" height="75" fill="#ffffff" opacity="0.95" stroke="#e2e8f0" stroke-width="1"/>
            ';
            break;
    }
    
    // Modern SVG Kurumsal Kart Şablonu
    $svg = '<?xml version="1.0" encoding="utf-8"?>
<svg version="1.1" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 800 400" width="800" height="400">
    <defs>
        <linearGradient id="bgGrad" x1="0%" y1="0%" x2="100%" y2="100%">
            <stop offset="0%" stop-color="'.$bg_color1.'" />
            <stop offset="100%" stop-color="'.$bg_color2.'" />
        </linearGradient>
        <linearGradient id="overlayGrad" x1="0%" y1="100%" x2="0%" y2="0%">
            <stop offset="0%" stop-color="#0f172a" stop-opacity="0.9" />
            <stop offset="50%" stop-color="#0f172a" stop-opacity="0.35" />
            <stop offset="100%" stop-color="#0f172a" stop-opacity="0.0" />
        </linearGradient>
    </defs>
    
    <!-- Arka Plan Degradesi -->
    <rect width="800" height="400" fill="url(#bgGrad)" />
    
    <!-- Modern Geometrik Şekiller (Derinlik ve Kurumsallık Hissi) -->
    <circle cx="100" cy="100" r="280" fill="#ffffff" opacity="0.06" />
    <circle cx="720" cy="320" r="200" fill="#ffffff" opacity="0.05" />
    <path d="M-100,320 Q150,180 400,340 T900,300 L900,400 L-100,400 Z" fill="#ffffff" opacity="0.04" />
    
    <!-- İskenderun Körfezi / Deniz Temalı Dalga Çizgisi -->
    <path d="M 50,25 C 250,45 550,5 750,25" fill="none" stroke="#ffffff" stroke-width="2" opacity="0.2" stroke-dasharray="12 6" />
    
    <!-- Kategoriye Özel Vektör İkon Kompozisyonu -->
    <g transform="translate(0, -10)">
        '.$icon_path.'
    </g>
    
    <!-- Metin Okunabilirliği için Alt Gölge Overlay -->
    <rect y="200" width="800" height="200" fill="url(#overlayGrad)" />
    
    <!-- İskenderun Belediyesi Kurumsal Logosu (Gemi Figürlü Vektör) -->
    <g transform="translate(50, 45)">
        <path d="M 0,14 L 30,14 L 36,0 L 6,0 Z M 10,0 L 10,-10 L 22,-5 L 10,-2 Z" fill="#ffffff" opacity="0.9" />
        <text x="48" y="10" font-family="\'Roboto\', \'Inter\', sans-serif" font-size="15" font-weight="700" fill="#ffffff" letter-spacing="2">İSKENDERUN BELEDİYESİ</text>
        <text x="48" y="26" font-family="\'Roboto\', \'Inter\', sans-serif" font-size="10" font-weight="500" fill="#a5f3fc" letter-spacing="1" opacity="0.8">RESMİ DUYURU BÜLTENİ</text>
    </g>
    
    <!-- Dinamik Metin Katmanları (Duyuru Kategorisi ve Gerçek Başlık) -->
    <text x="50" y="305" font-family="\'Roboto\', \'Inter\', sans-serif" font-size="13" font-weight="700" fill="#a5f3fc" letter-spacing="2">'.$category_esc.'</text>
    <text x="50" y="348" font-family="\'Roboto\', \'Inter\', sans-serif" font-size="28" font-weight="700" fill="#ffffff">'.$title_esc.'</text>
</svg>';

    return $svg;
}


$success_msg = '';
$error_msg = '';

// --- POST İşlemleri ---
if($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // 1. Yapay Zeka ile Metin ve Görsel Üret
    if(isset($_POST['generate_ai_announcement'])) {
        $title = trim($_POST['title'] ?? '');
        $category = trim($_POST['category'] ?? 'Genel');
        $keywords = trim($_POST['keywords'] ?? '');
        
        if(empty($title) || empty($keywords)) {
            $error_msg = "Lütfen başlık ve anahtar kelimeleri doldurun.";
        } else {
            // Gemini ile duyuru metni oluşturma
            $prompt = "Bir belediye başkanı veya kurumsal iletişim direktörü gibi davranarak, İskenderun Belediyesi adına profesyonel, anlaşılır, samimi ve kurumsal bir duyuru metni yaz.

Lütfen duyuruyu aşağıdaki bilgilere sadık kalarak ve sadece bu bilgileri içerecek şekilde oluştur:
Duyuru Başlığı: {$title}
Duyuru Kategorisi: {$category}
Duyuru İçeriği/Detayları: {$keywords}

Sadece duyuru gövdesini oluştur, başına veya sonuna başka bir kurumsal not veya açıklama ekleme. İçeriği uydurma, sadece verilen detayları kullanarak kurumsal bir metin haline getir.";
            
            $generated_text = call_gemini_api($prompt);
            
            // Gemini tarafından üretilen kurumsal SVG vektörel görseli oluştur ve yerel dosyaya kaydet
            $upload_dir = __DIR__ . '/../img/duyurular/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $svg_content = generate_municipality_svg($category, $title);
            $file_name = 'ai_duyuru_' . time() . '_' . rand(100, 999) . '.svg';
            $local_path = $upload_dir . $file_name;
            file_put_contents($local_path, $svg_content);
            
            $generated_image = "/akilliSehir/img/duyurular/" . $file_name;
            
            // Sonuçları form değişkenleri üzerinden aktaracağız
            $form_title = $title;
            $form_category = $category;
        }
    }
    
    // 2. Duyuruyu Onayla ve Yayınla
    if(isset($_POST['save_announcement'])) {
        $title = trim($_POST['announcement_title'] ?? '');
        $category = trim($_POST['announcement_category'] ?? 'Genel');
        $content = trim($_POST['generated_content'] ?? '');
        $image_url = trim($_POST['generated_image'] ?? '');
        $admin_id = $_SESSION['user_id'];
        
        if(empty($title) || empty($content)) {
            $error_msg = "Duyuru başlığı ve içeriği boş olamaz.";
        } else {
            $stmt = $db->prepare("INSERT INTO announcements (admin_id, title, category, generated_content, image_url) VALUES (?, ?, ?, ?, ?)");
            if($stmt->execute([$admin_id, $title, $category, $content, $image_url])) {
                $success_msg = "Duyuru başarıyla yayımlandı ve ana sayfada listelendi!";
            } else {
                $error_msg = "Duyuru kaydedilirken veritabanı hatası oluştu.";
            }
        }
    }
    
    // 3. Duyuru Sil
    if(isset($_POST['delete_id'])) {
        $delete_id = (int)$_POST['delete_id'];
        $stmt = $db->prepare("DELETE FROM announcements WHERE id = ?");
        if($stmt->execute([$delete_id])) {
            $success_msg = "Duyuru başarıyla silindi.";
        } else {
            $error_msg = "Duyuru silinirken bir hata oluştu.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Yönetim - AI Duyuru Üretimi</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .badge-category {
            background: rgba(0, 68, 148, 0.08);
            color: var(--primary);
            padding: 0.3rem 0.6rem;
            border-radius: 4px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        .announcement-table th, .announcement-table td {
            padding: 1rem;
            border-bottom: 1px solid var(--border-color);
            text-align: left;
        }
    </style>
</head>
<body>
    <div class="bg-glow"></div>
    <nav class="navbar">
        <a href="../index.php" class="brand">
            <img src="/akilliSehir/img/logo.png" alt="İskenderun Bld. Logo" style="height: 35px; width: auto; object-fit: contain; margin-right: 0.3rem;">
            <span>İskenderun Bld. Yönetim</span>
        </a>
        <div class="nav-links">
            <a href="index.php">Özet</a>
            <a href="duyurular.php" style="color: var(--primary);">Duyurular</a>
            <a href="yorumlar.php">Yorumlar</a>
            <a href="talepler.php">Talepler</a>
            <a href="bildirimler.php">Bildirimler</a>
            <a href="anomaliler.php">Güvenlik</a>
            <a href="../cikis.php" class="btn btn-outline" style="padding: 0.4rem 1rem;">Çıkış Yap</a>
        </div>
    </nav>
    
    <div class="container" style="margin-top: 2rem; margin-bottom: 4rem;">
        <h1 style="margin-bottom: 2rem;"><i class="fa-solid fa-bullhorn"></i> Duyuru Yönetimi ve Yapay Zeka Metin Üretimi</h1>
        
        <!-- Bildirimler -->
        <?php if ($success_msg): ?>
            <div class="alert alert-success" style="background: rgba(40, 167, 69, 0.1); border-left: 5px solid var(--success); color: var(--success); padding: 1rem; border-radius: 4px; margin-bottom: 1.5rem;">
                <i class="fa-solid fa-circle-check"></i> <?php echo htmlspecialchars($success_msg); ?>
            </div>
        <?php endif; ?>
        <?php if ($error_msg): ?>
            <div class="alert alert-danger" style="background: rgba(220, 53, 69, 0.1); border-left: 5px solid var(--danger); color: var(--danger); padding: 1rem; border-radius: 4px; margin-bottom: 1.5rem;">
                <i class="fa-solid fa-triangle-exclamation"></i> <?php echo htmlspecialchars($error_msg); ?>
            </div>
        <?php endif; ?>
        
        <div class="grid-2" style="align-items: flex-start; gap: 2rem;">
            
            <!-- Sol Kolon: Yeni Duyuru Üretme Formu -->
            <div class="glass-card">
                <h2 style="color: var(--primary); margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.5rem;">
                    <i class="fa-solid fa-wand-magic-sparkles"></i> Yapay Zeka ile Duyuru Üret
                </h2>
                
                <form action="" method="POST">
                    <div class="form-group">
                        <label for="title">Duyuru Başlığı</label>
                        <input type="text" name="title" id="title" class="form-control" placeholder="Örn: Yol Çalışması Bildirimi" required value="<?php echo htmlspecialchars($form_title ?? ''); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="category">Kategori</label>
                        <select name="category" id="category" class="form-control" required>
                            <option value="Altyapı" <?php echo isset($form_category) && $form_category === 'Altyapı' ? 'selected' : ''; ?>>Altyapı</option>
                            <option value="Ulaşım" <?php echo isset($form_category) && $form_category === 'Ulaşım' ? 'selected' : ''; ?>>Ulaşım</option>
                            <option value="Etkinlik" <?php echo isset($form_category) && $form_category === 'Etkinlik' ? 'selected' : ''; ?>>Etkinlik</option>
                            <option value="Sağlık" <?php echo isset($form_category) && $form_category === 'Sağlık' ? 'selected' : ''; ?>>Sağlık</option>
                            <option value="Eğitim" <?php echo isset($form_category) && $form_category === 'Eğitim' ? 'selected' : ''; ?>>Eğitim</option>
                            <option value="Genel" <?php echo !isset($form_category) || $form_category === 'Genel' ? 'selected' : ''; ?>>Genel</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="keywords">Anahtar Kelimeler ve Detaylar</label>
                        <textarea name="keywords" id="keywords" class="form-control" rows="4" placeholder="Duyuruda olmasını istediğiniz özel bilgileri yazın. Örn: Atatürk Bulvarı, asfalt yenileme, 3 gün süreyle, alternatif güzergahlar..." required><?php echo htmlspecialchars($_POST['keywords'] ?? ''); ?></textarea>
                    </div>
                    
                    <button type="submit" name="generate_ai_announcement" class="btn btn-primary" style="width: 100%;">
                        <i class="fa-solid fa-robot"></i> Yapay Zeka ile Metin ve Görsel Üret (Gemini)
                    </button>
                </form>
            </div>
            
            <!-- Sağ Kolon: Yapay Zeka Önizleme Alanı -->
            <div class="glass-card" style="min-height: 450px;">
                <h2 style="color: var(--secondary); margin-bottom: 1.5rem;">
                    <i class="fa-solid fa-eye"></i> Yapay Zeka Önizleme & Onay
                </h2>
                
                <?php if (!empty($generated_text)): ?>
                    <div style="background: rgba(15,23,42,0.02); border: 1px solid var(--border-color); padding: 1.5rem; border-radius: 8px;">
                        <h3 style="color: var(--primary); margin-bottom: 0.5rem;"><?php echo htmlspecialchars($form_title); ?></h3>
                        <span class="badge-category" style="display: inline-block; margin-bottom: 1rem;"><?php echo htmlspecialchars($form_category); ?></span>
                        
                        <?php if (!empty($generated_image)): ?>
                            <div style="width: 100%; height: 180px; margin-bottom: 1.2rem;">
                                <div class="ai-image-container">
                                    <div class="ai-image-shimmer"></div>
                                    <img src="<?php echo htmlspecialchars($generated_image); ?>" alt="AI Görseli" onload="this.style.opacity='1'; this.previousElementSibling.style.display='none';">
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <form action="" method="POST">
                            <input type="hidden" name="announcement_title" value="<?php echo htmlspecialchars($form_title); ?>">
                            <input type="hidden" name="announcement_category" value="<?php echo htmlspecialchars($form_category); ?>">
                            <input type="hidden" name="generated_image" value="<?php echo htmlspecialchars($generated_image); ?>">
                            
                            <div class="form-group">
                                <label for="generated_content">Metni Düzenleyin (Gerekirse):</label>
                                <textarea name="generated_content" id="generated_content" class="form-control" rows="8" required><?php echo htmlspecialchars($generated_text); ?></textarea>
                            </div>
                            
                            <button type="submit" name="save_announcement" class="btn btn-success" style="background: var(--success); color: white; border: none; padding: 0.8rem 1.5rem; border-radius: 4px; cursor: pointer; font-weight: bold; width: 100%;">
                                <i class="fa-solid fa-circle-check"></i> Onayla ve Duyuruyu Yayınla
                            </button>
                        </form>
                    </div>
                <?php else: ?>
                    <div style="display: flex; flex-direction: column; justify-content: center; align-items: center; height: 300px; text-align: center; color: var(--text-muted);">
                        <i class="fa-solid fa-wand-magic-sparkles fa-3x" style="margin-bottom: 1rem; opacity: 0.3;"></i>
                        <p>Yapay Zeka ile üretilen duyuru ve görsel önizlemesi burada görüntülenecektir.</p>
                        <p style="font-size: 0.85rem;">Soldaki formu doldurarak başlayabilirsiniz.</p>
                    </div>
                <?php endif; ?>
            </div>
            
        </div>
        
        <!-- Alt Bölüm: Mevcut Duyurular Listesi -->
        <div class="glass-card" style="margin-top: 3rem; overflow-x: auto; padding: 2rem;">
            <h2 style="color: var(--primary); margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.5rem;">
                <i class="fa-solid fa-list-ul"></i> Yayınlanmış Duyurular
            </h2>
            
            <table class="announcement-table" style="width: 100%; border-collapse: collapse; min-width: 800px;">
                <thead>
                    <tr style="border-bottom: 2px solid var(--border-color); background: rgba(0,0,0,0.01);">
                        <th style="width: 20%;">Duyuru Başlığı</th>
                        <th style="width: 12%;">Kategori</th>
                        <th style="width: 45%;">Duyuru İçeriği Snippet</th>
                        <th style="width: 13%;">Tarih</th>
                        <th style="width: 10%; text-align: center;">İşlem</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $stmt = $db->query("SELECT * FROM announcements ORDER BY created_at DESC");
                    $announcements = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    
                    if(count($announcements) > 0) {
                        foreach($announcements as $ann) {
                            $snippet = mb_strlen($ann['generated_content'], 'UTF-8') > 120 ? mb_substr($ann['generated_content'], 0, 120, 'UTF-8') . '...' : $ann['generated_content'];
                            echo '<tr>';
                            echo '<td style="font-weight: 600; color: var(--primary);">' . htmlspecialchars($ann['title'] ?? 'Duyuru') . '</td>';
                            echo '<td><span class="badge-category">' . htmlspecialchars($ann['category'] ?? 'Genel') . '</span></td>';
                            echo '<td style="font-size: 0.9rem; color: var(--text-muted);">' . htmlspecialchars($snippet) . '</td>';
                            echo '<td style="font-size: 0.85rem; color: var(--text-muted);">' . date('d.m.Y H:i', strtotime($ann['created_at'])) . '</td>';
                            echo '<td style="text-align: center;">';
                            echo '<form action="" method="POST" onsubmit="return confirm(\'Bu duyuruyu silmek istediğinizden emin misiniz?\');" style="display:inline;">';
                            echo '<input type="hidden" name="delete_id" value="'.$ann['id'].'">';
                            echo '<button type="submit" class="btn btn-outline" style="border-color: var(--danger); color: var(--danger) !important; padding: 0.3rem 0.6rem; font-size: 0.8rem; border-radius: 4px;"><i class="fa-solid fa-trash"></i> Sil</button>';
                            echo '</form>';
                            echo '</td>';
                            echo '</tr>';
                        }
                    } else {
                        echo '<tr><td colspan="5" style="text-align: center; color: var(--text-muted); padding: 2rem;">Yayınlanmış duyuru bulunmuyor.</td></tr>';
                    }
                    ?>
                </tbody>
            </table>
        </div>
        
    </div>
</body>
</html>
