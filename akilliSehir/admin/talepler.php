<?php
/**
 * Yönetim Paneli - Talepler (Admin Dashboard - Ticket Management)
 * 
 * Bu sayfa adminlerin gelen talepleri listelemesini, kategorize etmesini,
 * arama yapmasını, durumunu güncellemesini, Gemini yapay zekası ile otomatik yanıt taslağı üretmesini
 * ve vatandaşa e-posta ile yanıt göndermesini sağlar.
 */

session_start();
if(!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../giris.php");
    exit;
}
require_once '../inc/config.php';
require_once '../inc/gemini_api.php';
require_once '../inc/mailer.php';

$success_msg = '';
$error_msg = '';

// --- Arama, Durum ve Kategori Filtreleri ---
$status_filter = $_GET['durum'] ?? 'all';
$valid_filters = ['all', 'open', 'in_progress', 'resolved', 'closed'];
if(!in_array($status_filter, $valid_filters)) {
    $status_filter = 'all';
}

$category_filter = $_GET['kategori'] ?? 'all';
$valid_categories = ['all', 'Su ve Kanalizasyon', 'Ulaşım', 'Park ve Bahçeler', 'Temizlik', 'Zabıta', 'Altyapı', 'Diğer'];
if(!in_array($category_filter, $valid_categories)) {
    $category_filter = 'all';
}

$search_query = trim($_GET['arama'] ?? '');

// --- Parametreleri Koruyan Link ve URL Oluşturucu Yardımcı Fonksiyonlar ---
function build_filter_url($status = null, $category = null, $search = null) {
    global $status_filter, $category_filter, $search_query;
    $s = $status !== null ? $status : $status_filter;
    $c = $category !== null ? $category : $category_filter;
    $q = $search !== null ? $search : $search_query;
    
    $params = [];
    if ($s !== 'all') $params['durum'] = $s;
    if ($c !== 'all') $params['kategori'] = $c;
    if (!empty($q)) $params['arama'] = $q;
    
    if (empty($params)) return 'talepler.php';
    return 'talepler.php?' . http_build_query($params);
}

function build_post_action_url($success = '', $error = '') {
    global $status_filter, $category_filter, $search_query;
    $params = [];
    if ($status_filter !== 'all') $params['durum'] = $status_filter;
    if ($category_filter !== 'all') $params['kategori'] = $category_filter;
    if (!empty($search_query)) $params['arama'] = $search_query;
    
    if (!empty($success)) $params['success'] = $success;
    if (!empty($error)) $params['error'] = $error;
    
    if (empty($params)) return 'talepler.php';
    return 'talepler.php?' . http_build_query($params);
}

// --- POST İşlemleri ---
if($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Yapay Zeka Taslağı Üret
    if(isset($_POST['generate_ai_draft'])) {
        $ticket_id = (int)$_POST['ticket_id'];
        
        // Talebi çek
        $stmt = $db->prepare("SELECT t.*, u.name FROM tickets t JOIN users u ON t.user_id = u.id WHERE t.id = ?");
        $stmt->execute([$ticket_id]);
        $ticket = $stmt->fetch();
        
        if($ticket) {
            $citizen_name = $ticket['name'];
            $subject = $ticket['subject'];
            $desc = $ticket['description'];
            $cat = $ticket['category'];
            
            $prompt = "Sen İskenderun Belediyesi vatandaş destek ekibisin. Vatandaşımızın '{$cat}' alanındaki şikayet/talebine resmi, son derece nazik, yapıcı ve çözüm odaklı bir e-posta yanıtı taslağı oluştur. Yanıtta vatandaşın sorununu dinlediğimizi, gerekli birimlere aktarılacağını veya çözüleceğini belirt.
Vatandaşın Adı: {$citizen_name}
Talep Konusu: {$subject}
Açıklama: {$desc}
Sadece e-posta içeriğini döndür, başka hiçbir giriş veya açıklama ekleme. 'Sayın {$citizen_name}' hitabıyla başla.";
            
            $draft = call_gemini_api($prompt);
            
            // Veritabanına kaydet
            $update = $db->prepare("UPDATE tickets SET ai_draft_reply = ? WHERE id = ?");
            if($update->execute([$draft, $ticket_id])) {
                $success_msg = "Yapay zeka yanıt taslağı başarıyla oluşturuldu.";
            } else {
                $error_msg = "Taslak veritabanına kaydedilirken bir hata oluştu.";
            }
        }
    }
    
    // 2. Yanıtla ve Mail Gönder
    if(isset($_POST['send_reply'])) {
        $ticket_id = (int)$_POST['ticket_id'];
        $admin_reply = trim($_POST['admin_reply']);
        
        if(empty($admin_reply)) {
            $error_msg = "Yanıt alanı boş bırakılamaz.";
        } else {
            // Talebi çek (kullanıcı bilgileri için)
            $stmt = $db->prepare("SELECT t.*, u.name, u.email FROM tickets t JOIN users u ON t.user_id = u.id WHERE t.id = ?");
            $stmt->execute([$ticket_id]);
            $ticket = $stmt->fetch();
            
            if($ticket) {
                // E-posta gönderimi (Mailer helper)
                $email_sent = send_ticket_reply_email($ticket['email'], $ticket['name'], $ticket['subject'], $admin_reply);
                $email_sent_val = $email_sent ? 1 : 0;
                
                // Güncelle: admin_reply, status='resolved', email_sent
                $update = $db->prepare("UPDATE tickets SET admin_reply = ?, status = 'resolved', email_sent = ? WHERE id = ?");
                if($update->execute([$admin_reply, $email_sent_val, $ticket_id])) {
                    $success_msg = "Yanıt başarıyla kaydedildi" . ($email_sent ? " ve vatandaşa e-posta gönderildi." : ", ancak e-posta gönderimi başarısız oldu (logları kontrol edin).");
                } else {
                    $error_msg = "Yanıt kaydedilirken veritabanı hatası oluştu.";
                }
            }
        }
    }
    
    // 3. Durum Güncelleme
    if(isset($_POST['update_status'])) {
        $ticket_id = (int)$_POST['ticket_id'];
        $new_status = $_POST['status'];
        
        $valid_statuses = ['open', 'in_progress', 'resolved', 'closed'];
        if(in_array($new_status, $valid_statuses)) {
            $update = $db->prepare("UPDATE tickets SET status = ? WHERE id = ?");
            if($update->execute([$new_status, $ticket_id])) {
                $status_labels = [
                    'open' => 'Açık',
                    'in_progress' => 'İşleme Alındı',
                    'resolved' => 'Çözüldü',
                    'closed' => 'Kapatıldı'
                ];
                $success_msg = "Talep durumu '" . $status_labels[$new_status] . "' olarak güncellendi.";
            } else {
                $error_msg = "Durum güncellenirken bir hata oluştu.";
            }
        }
    }
    
    // 4. Talep Sil
    if(isset($_POST['delete_ticket'])) {
        $ticket_id = (int)$_POST['ticket_id'];
        $stmt = $db->prepare("DELETE FROM tickets WHERE id = ?");
        if($stmt->execute([$ticket_id])) {
            $success_msg = "Talep başarıyla sistemden silindi.";
        } else {
            $error_msg = "Talep silinirken bir hata oluştu.";
        }
    }
    
    // Yönlendirme yaparak formun tekrar gönderilmesini engelle ve filtreleri koru
    header("Location: " . build_post_action_url($success_msg, $error_msg));
    exit;
}

// Redirect sonrası gelen mesajları yakala
if (isset($_GET['success'])) {
    $success_msg = $_GET['success'];
}
if (isset($_GET['error'])) {
    $error_msg = $_GET['error'];
}

// --- Sayım ve Filtre Temelli İstatistikleri Çek ---
$count_base_sql = "SELECT COUNT(*) FROM tickets t JOIN users u ON t.user_id = u.id WHERE 1=1";
$count_params = [];

if ($category_filter !== 'all') {
    $count_base_sql .= " AND t.category = ?";
    $count_params[] = $category_filter;
}

if (!empty($search_query)) {
    $count_base_sql .= " AND (t.subject LIKE ? OR t.description LIKE ? OR u.name LIKE ? OR u.email LIKE ? OR t.address LIKE ?)";
    $wildcard = "%" . $search_query . "%";
    $count_params[] = $wildcard;
    $count_params[] = $wildcard;
    $count_params[] = $wildcard;
    $count_params[] = $wildcard;
    $count_params[] = $wildcard;
}

$stmt_all = $db->prepare($count_base_sql);
$stmt_all->execute($count_params);
$count_all = $stmt_all->fetchColumn();

$stmt_open = $db->prepare($count_base_sql . " AND t.status = 'open'");
$stmt_open->execute($count_params);
$count_open = $stmt_open->fetchColumn();

$stmt_in_progress = $db->prepare($count_base_sql . " AND t.status = 'in_progress'");
$stmt_in_progress->execute($count_params);
$count_in_progress = $stmt_in_progress->fetchColumn();

$stmt_resolved = $db->prepare($count_base_sql . " AND t.status = 'resolved'");
$stmt_resolved->execute($count_params);
$count_resolved = $stmt_resolved->fetchColumn();

$stmt_closed = $db->prepare($count_base_sql . " AND t.status = 'closed'");
$stmt_closed->execute($count_params);
$count_closed = $stmt_closed->fetchColumn();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Yönetim - Gelen Talepler</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Expandable Details Reset and Styling */
        details summary {
            outline: none;
            cursor: pointer;
            list-style: none;
        }
        details summary::-webkit-details-marker {
            display: none;
        }
        
        /* Custom tabs */
        .tab-menu {
            display: flex;
            gap: 1rem;
            margin-bottom: 2rem;
            flex-wrap: wrap;
            border-bottom: 2px solid var(--border-color);
            padding-bottom: 0.8rem;
        }
        
        .tab-item {
            text-decoration: none;
            color: var(--text-muted);
            padding: 0.5rem 1.2rem;
            border-radius: 4px;
            font-weight: 500;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .tab-item:hover {
            color: var(--primary);
            background: rgba(0, 68, 148, 0.05);
        }
        
        .tab-item.active {
            color: white;
            background: var(--primary);
        }
        
        .status-badge {
            padding: 0.4rem 0.8rem;
            border-radius: 99px;
            font-size: 0.8rem;
            font-weight: bold;
        }
        
        .status-open { background: rgba(245, 158, 11, 0.15); color: #f59e0b; }
        .status-in_progress { background: rgba(59, 130, 246, 0.15); color: #3b82f6; }
        .status-resolved { background: rgba(16, 185, 129, 0.15); color: #10b981; }
        .status-closed { background: rgba(107, 114, 128, 0.15); color: #6b7280; }
        
        .cat-badge {
            background: rgba(0, 68, 148, 0.08);
            color: var(--primary);
            font-size: 0.8rem;
            padding: 0.3rem 0.7rem;
            border-radius: 4px;
            font-weight: 500;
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
            <a href="duyurular.php">Duyurular</a>
            <a href="yorumlar.php">Yorumlar</a>
            <a href="talepler.php" style="color: var(--primary);">Talepler</a>
            <a href="bildirimler.php">Bildirimler</a>
            <a href="anomaliler.php">Güvenlik</a>
            <a href="../cikis.php" class="btn btn-outline" style="padding: 0.4rem 1rem;">Çıkış Yap</a>
        </div>
    </nav>
    
    <div class="container" style="margin-top: 2rem; margin-bottom: 4rem;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; flex-wrap: wrap; gap: 1rem;">
            <div>
                <h1 style="color: var(--primary);"><i class="fa-solid fa-envelope-open-text"></i> Gelen Talepler ve AI Mail Yönetimi</h1>
                <p style="color: var(--text-muted); margin-top: 0.3rem;">Vatandaşlarımızın belediyemize ilettiği tüm şikayet, öneri ve talepler.</p>
            </div>
        </div>
        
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
        
        <!-- Gelişmiş Arama ve Filtreleme Paneli -->
        <div class="glass-card" style="margin-bottom: 2rem; padding: 1.5rem; border: 1px solid var(--border-color); background: rgba(255, 255, 255, 0.95); box-shadow: 0 4px 15px rgba(0,0,0,0.05); border-radius: 12px;">
            <div style="font-weight: 700; color: var(--primary); font-size: 1.1rem; margin-bottom: 1.2rem; display: flex; align-items: center; gap: 0.5rem; border-bottom: 1px solid var(--border-color); padding-bottom: 0.5rem;">
                <i class="fa-solid fa-sliders" style="color: var(--secondary);"></i> Arama ve Filtreleme Seçenekleri
            </div>
            
            <form method="GET" action="talepler.php" style="display: flex; flex-direction: column; gap: 1rem;">
                <!-- Hızlı Arama ve Filtre Elemanları -->
                <div class="grid-3" style="gap: 1rem; margin-bottom: 0.5rem;">
                    <!-- Arama Kelimesi -->
                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="arama_input" style="font-size: 0.85rem; font-weight: 600; color: var(--text-muted); display: block; margin-bottom: 0.4rem;">
                            <i class="fa-solid fa-magnifying-glass"></i> Kelime veya Adres Ara
                        </label>
                        <div style="position: relative;">
                            <input type="text" name="arama" id="arama_input" class="form-control" 
                                   placeholder="Başlık, içerik, vatandaş adı, e-posta veya adres..." 
                                   value="<?php echo htmlspecialchars($search_query); ?>" 
                                   style="height: 38px; font-size: 0.88rem; margin-bottom: 0; padding-left: 2.2rem; border-radius: 6px;">
                            <i class="fa-solid fa-search" style="position: absolute; left: 0.8rem; top: 50%; transform: translateY(-50%); color: var(--text-muted); font-size: 0.9rem;"></i>
                        </div>
                    </div>
                    
                    <!-- Kategori Filtresi -->
                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="category_filter" style="font-size: 0.85rem; font-weight: 600; color: var(--text-muted); display: block; margin-bottom: 0.4rem;">
                            <i class="fa-solid fa-layer-group"></i> Kategori
                        </label>
                        <select name="kategori" id="category_filter" class="form-control" style="height: 38px; font-size: 0.88rem; margin-bottom: 0; padding: 0.4rem 0.8rem; border-radius: 6px;">
                            <option value="all" <?php echo $category_filter === 'all' ? 'selected' : ''; ?>>Tüm Kategoriler</option>
                            <?php
                            $cats = ['Su ve Kanalizasyon', 'Ulaşım', 'Park ve Bahçeler', 'Temizlik', 'Zabıta', 'Altyapı', 'Diğer'];
                            foreach ($cats as $cat) {
                                $selected = ($category_filter === $cat) ? 'selected' : '';
                                echo '<option value="' . htmlspecialchars($cat) . '" ' . $selected . '>' . htmlspecialchars($cat) . '</option>';
                            }
                            ?>
                        </select>
                    </div>

                    <!-- Gizli durum parametresi (sekme durumunu korumak için) -->
                    <input type="hidden" name="durum" value="<?php echo htmlspecialchars($status_filter); ?>">
                    
                    <!-- Filtreleme Butonları -->
                    <div style="display: flex; align-items: flex-end; gap: 0.5rem; justify-content: flex-end;">
                        <?php if (!empty($search_query) || $category_filter !== 'all'): ?>
                            <a href="talepler.php?durum=<?php echo htmlspecialchars($status_filter); ?>" class="btn btn-outline" style="padding: 0.5rem 1rem; font-size: 0.85rem; border-color: var(--danger); color: var(--danger) !important; font-weight: bold; border-radius: 6px; display: flex; align-items: center; gap: 0.4rem; height: 38px;">
                                <i class="fa-solid fa-xmark"></i> Temizle
                            </a>
                        <?php endif; ?>
                        <button type="submit" class="btn btn-primary" style="padding: 0.5rem 1.2rem; font-size: 0.85rem; font-weight: bold; border-radius: 6px; display: flex; align-items: center; gap: 0.4rem; height: 38px; background: var(--primary);">
                            <i class="fa-solid fa-filter"></i> Uygula
                        </button>
                    </div>
                </div>
            </form>
        </div>
        
        <!-- Durum Filtre Tabları (Mevcut kriterler korunarak dinamik sayılarla güncellenmiştir) -->
        <div class="tab-menu">
            <a href="<?php echo build_filter_url('all'); ?>" class="tab-item <?php echo $status_filter === 'all' ? 'active' : ''; ?>">
                <i class="fa-solid fa-list"></i> Tümü (<?php echo $count_all; ?>)
            </a>
            <a href="<?php echo build_filter_url('open'); ?>" class="tab-item <?php echo $status_filter === 'open' ? 'active' : ''; ?>">
                <i class="fa-solid fa-envelope"></i> Açık (<?php echo $count_open; ?>)
            </a>
            <a href="<?php echo build_filter_url('in_progress'); ?>" class="tab-item <?php echo $status_filter === 'in_progress' ? 'active' : ''; ?>">
                <i class="fa-solid fa-spinner"></i> İşlemde (<?php echo $count_in_progress; ?>)
            </a>
            <a href="<?php echo build_filter_url('resolved'); ?>" class="tab-item <?php echo $status_filter === 'resolved' ? 'active' : ''; ?>">
                <i class="fa-solid fa-circle-check"></i> Çözüldü (<?php echo $count_resolved; ?>)
            </a>
            <a href="<?php echo build_filter_url('closed'); ?>" class="tab-item <?php echo $status_filter === 'closed' ? 'active' : ''; ?>">
                <i class="fa-solid fa-lock"></i> Kapatıldı (<?php echo $count_closed; ?>)
            </a>
        </div>
        
        <!-- Talepler Listesi -->
        <?php
        // Dinamik SQL Sorgusunu Oluştur
        $sql = "SELECT t.*, u.name, u.email FROM tickets t JOIN users u ON t.user_id = u.id WHERE 1=1";
        $params = [];
        
        if ($status_filter !== 'all') {
            $sql .= " AND t.status = ?";
            $params[] = $status_filter;
        }
        
        if ($category_filter !== 'all') {
            $sql .= " AND t.category = ?";
            $params[] = $category_filter;
        }
        
        if (!empty($search_query)) {
            $sql .= " AND (t.subject LIKE ? OR t.description LIKE ? OR u.name LIKE ? OR u.email LIKE ? OR t.address LIKE ?)";
            $wildcard = "%" . $search_query . "%";
            $params[] = $wildcard;
            $params[] = $wildcard;
            $params[] = $wildcard;
            $params[] = $wildcard;
            $params[] = $wildcard;
        }
        
        $sql .= " ORDER BY t.created_at DESC";
        
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $tickets = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (count($tickets) > 0):
            foreach ($tickets as $ticket):
                // Durum etiketleri
                $status = $ticket['status'] ?? 'open';
                $status_labels = [
                    'open' => ['label' => 'Açık', 'class' => 'status-open', 'icon' => 'fa-envelope'],
                    'in_progress' => ['label' => 'İşleme Alındı', 'class' => 'status-in_progress', 'icon' => 'fa-spinner fa-spin'],
                    'resolved' => ['label' => 'Çözüldü', 'class' => 'status-resolved', 'icon' => 'fa-circle-check'],
                    'closed' => ['label' => 'Kapatıldı', 'class' => 'status-closed', 'icon' => 'fa-lock']
                ];
                $s = $status_labels[$status] ?? $status_labels['open'];
                
                // Tarih formatı
                $date = date('d.m.Y H:i', strtotime($ticket['created_at']));
        ?>
            <details class="glass-card" style="margin-bottom: 1.5rem; padding: 0; overflow: hidden; display: block;">
                <!-- Özet Alanı (Kart Başlığı) -->
                <summary style="padding: 1.5rem; cursor: pointer; list-style: none; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; user-select: none;">
                    <div style="display: flex; align-items: center; gap: 1rem; flex: 1; min-width: 250px;">
                        <i class="fa-solid fa-chevron-down text-muted" style="transition: transform 0.3s ease;"></i>
                        <div>
                            <h3 style="color: var(--primary); font-size: 1.1rem; display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.3rem;">
                                <?php echo htmlspecialchars($ticket['subject']); ?>
                            </h3>
                            <div style="font-size: 0.85rem; color: var(--text-muted);">
                                <i class="fa-solid fa-user"></i> <strong><?php echo htmlspecialchars($ticket['name']); ?></strong> (<?php echo htmlspecialchars($ticket['email']); ?>)
                            </div>
                        </div>
                    </div>
                    
                    <div style="display: flex; align-items: center; gap: 1rem;">
                        <span class="cat-badge"><?php echo htmlspecialchars($ticket['category'] ?? 'Genel'); ?></span>
                        <span class="status-badge <?php echo $s['class']; ?>">
                            <i class="fa-solid <?php echo $s['icon']; ?>"></i> <?php echo $s['label']; ?>
                        </span>
                        <span style="font-size: 0.85rem; color: var(--text-muted);"><i class="fa-regular fa-calendar"></i> <?php echo $date; ?></span>
                    </div>
                </summary>
                
                <!-- Genişletilmiş Gövde Alanı -->
                <div style="padding: 1.5rem; border-top: 1px solid var(--border-color); background: rgba(0,0,0,0.015);">
                    
                    <!-- Vatandaşın Açıklaması -->
                    <div style="background: white; border: 1px solid var(--border-color); padding: 1.2rem; border-radius: 6px; margin-bottom: 1.5rem;">
                        <h4 style="color: var(--text-main); margin-bottom: 0.6rem; font-size: 0.95rem; border-bottom: 1px dashed var(--border-color); padding-bottom: 0.4rem;">
                            <i class="fa-solid fa-comment-dots" style="color: var(--secondary);"></i> Vatandaş Açıklaması
                        </h4>
                        <p style="color: var(--text-main); line-height: 1.6; font-size: 0.95rem; margin: 0; white-space: pre-line;">
                            <?php echo htmlspecialchars($ticket['description']); ?>
                        </p>
                    </div>

                    <!-- Olay Yeri / Adres Bilgisi -->
                    <?php if (!empty($ticket['address'])): ?>
                        <div style="background: #fffbeb; border: 1px solid #fef3c7; padding: 1.2rem; border-radius: 6px; margin-bottom: 1.5rem;">
                            <h4 style="color: #b45309; margin-bottom: 0.6rem; font-size: 0.95rem; border-bottom: 1px dashed #fcd34d; padding-bottom: 0.4rem;">
                                <i class="fa-solid fa-location-dot" style="color: #d97706;"></i> Olay Yeri / Adres Bilgisi
                            </h4>
                            <p style="color: #78350f; line-height: 1.6; font-size: 0.95rem; margin: 0; font-weight: 500;">
                                <?php echo htmlspecialchars($ticket['address']); ?>
                            </p>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Durum Değiştirme Butonları -->
                    <div style="display: flex; gap: 0.8rem; margin-bottom: 1.5rem; flex-wrap: wrap; align-items: center; border-bottom: 1px solid var(--border-color); padding-bottom: 1rem;">
                        <span style="font-size: 0.9rem; font-weight: bold; color: var(--text-main);">İşlemler:</span>
                        
                        <form action="<?php echo build_post_action_url(); ?>" method="POST" style="display: inline;">
                            <input type="hidden" name="ticket_id" value="<?php echo $ticket['id']; ?>">
                            <input type="hidden" name="status" value="in_progress">
                            <button type="submit" name="update_status" class="btn btn-outline" style="padding: 0.4rem 0.8rem; font-size: 0.82rem; border-color: #3b82f6; color: #3b82f6 !important;" <?php echo $status === 'in_progress' ? 'disabled style="opacity:0.6;"' : ''; ?>>
                                <i class="fa-solid fa-spinner"></i> İşleme Al
                            </button>
                        </form>
                        
                        <form action="<?php echo build_post_action_url(); ?>" method="POST" style="display: inline;">
                            <input type="hidden" name="ticket_id" value="<?php echo $ticket['id']; ?>">
                            <input type="hidden" name="status" value="resolved">
                            <button type="submit" name="update_status" class="btn btn-outline" style="padding: 0.4rem 0.8rem; font-size: 0.82rem; border-color: #10b981; color: #10b981 !important;" <?php echo $status === 'resolved' ? 'disabled style="opacity:0.6;"' : ''; ?>>
                                <i class="fa-solid fa-circle-check"></i> Çözüldü İşaretle
                            </button>
                        </form>
                        
                        <form action="<?php echo build_post_action_url(); ?>" method="POST" style="display: inline;">
                            <input type="hidden" name="ticket_id" value="<?php echo $ticket['id']; ?>">
                            <input type="hidden" name="status" value="closed">
                            <button type="submit" name="update_status" class="btn btn-outline" style="padding: 0.4rem 0.8rem; font-size: 0.82rem; border-color: #6b7280; color: #6b7280 !important;" <?php echo $status === 'closed' ? 'disabled style="opacity:0.6;"' : ''; ?>>
                                <i class="fa-solid fa-lock"></i> Kapat
                            </button>
                        </form>

                        <!-- Talebi Sil Butonu (Yönetici Ayrıcalığı) -->
                        <form action="<?php echo build_post_action_url(); ?>" method="POST" onsubmit="return confirm('Bu talebi silmek istediğinizden emin misiniz? Bu işlem geri alınamaz.');" style="display: inline;">
                            <input type="hidden" name="ticket_id" value="<?php echo $ticket['id']; ?>">
                            <button type="submit" name="delete_ticket" class="btn btn-outline" style="padding: 0.4rem 0.8rem; font-size: 0.82rem; border-color: var(--danger); color: var(--danger) !important; font-weight: bold;">
                                <i class="fa-solid fa-trash"></i> Talebi Sil
                            </button>
                        </form>
                        
                        <!-- E-posta durumu gösterimi -->
                        <span style="font-size: 0.85rem; margin-left: auto; color: var(--text-muted);">
                            <i class="fa-solid fa-envelope"></i> E-posta Bildirimi: 
                            <?php if ($ticket['email_sent']): ?>
                                <strong style="color: var(--success);"><i class="fa-solid fa-check-double"></i> Gönderildi (Simüle)</strong>
                            <?php else: ?>
                                <strong style="color: var(--danger);"><i class="fa-solid fa-xmark"></i> Gönderilmedi</strong>
                            <?php endif; ?>
                        </span>
                    </div>
                    
                    <!-- Yapay Zeka Taslak Bölümü -->
                    <div style="margin-bottom: 1.5rem;">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.8rem; flex-wrap: wrap; gap: 0.5rem;">
                            <h4 style="margin: 0; font-size: 0.95rem; color: var(--secondary);">
                                <i class="fa-solid fa-wand-magic-sparkles"></i> Yapay Zeka (Gemini) Yanıt Taslağı
                            </h4>
                            <button type="button" class="btn btn-primary ai-draft-btn" data-ticket-id="<?php echo $ticket['id']; ?>" style="padding: 0.4rem 1rem; font-size: 0.8rem; background: var(--secondary);">
                                <i class="fa-solid fa-robot"></i> <?php echo !empty($ticket['ai_draft_reply']) ? 'Taslağı Yeniden Üret' : 'Taslak Oluştur'; ?>
                            </button>
                        </div>
                        
                        <div id="ai-draft-container-<?php echo $ticket['id']; ?>">
                        <?php if (!empty($ticket['ai_draft_reply'])): ?>
                            <div style="background: rgba(23, 162, 184, 0.04); border: 1px solid rgba(23, 162, 184, 0.2); padding: 1.2rem; border-radius: 6px; margin-bottom: 1rem;">
                                <p class="ai-draft-text" style="margin: 0; line-height: 1.6; font-size: 0.9rem; color: #2c5282; font-style: italic; white-space: pre-line;"><?php echo htmlspecialchars($ticket['ai_draft_reply']); ?></p>
                                <hr style="border: none; border-top: 1px solid rgba(23, 162, 184, 0.15); margin: 0.8rem 0;">
                                <button type="button" class="btn btn-outline btn-sm" style="padding: 0.3rem 0.6rem; font-size: 0.78rem; background: white;" onclick="copyDraftToReply(<?php echo $ticket['id']; ?>)">
                                    <i class="fa-solid fa-copy"></i> Yanıt Kutusuna Kopyala
                                </button>
                            </div>
                        <?php else: ?>
                            <p style="font-size: 0.85rem; color: var(--text-muted); font-style: italic; margin: 0;">Bu talep için henüz yapay zeka taslağı üretilmedi.</p>
                        <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Manuel Cevaplama & Gönderme Formu -->
                    <div>
                        <h4 style="margin-bottom: 0.6rem; font-size: 0.95rem; color: var(--primary);">
                            <i class="fa-solid fa-reply"></i> Cevap Yaz ve Çözüldü Olarak İşaretle
                        </h4>
                        <form action="<?php echo build_post_action_url(); ?>" method="POST" id="reply_form_<?php echo $ticket['id']; ?>">
                            <input type="hidden" name="ticket_id" value="<?php echo $ticket['id']; ?>">
                            
                            <div class="form-group" style="margin-bottom: 0.8rem;">
                                <textarea name="admin_reply" id="admin_reply_<?php echo $ticket['id']; ?>" class="form-control" rows="5" placeholder="Vatandaşa gönderilecek e-posta yanıtını yazın..." required><?php echo htmlspecialchars($ticket['admin_reply'] ?? ''); ?></textarea>
                            </div>
                            
                            <button type="submit" name="send_reply" class="btn btn-success" style="background: var(--success); color: white; border: none; padding: 0.6rem 1.5rem; border-radius: 4px; font-weight: bold; width: 100%;">
                                <i class="fa-solid fa-paper-plane"></i> Yanıtla ve Mail Gönder
                            </button>
                        </form>
                    </div>
                    
                </div>
            </details>
        <?php
            endforeach;
        else:
        ?>
            <div class="glass-card" style="text-align: center; padding: 3rem 2rem;">
                <i class="fa-solid fa-check-double" style="font-size: 3rem; color: var(--border-color); margin-bottom: 1rem;"></i>
                <h3>Aradığınız kriterlere uygun talep bulunmuyor</h3>
                <p style="color: var(--text-muted); font-size: 0.9rem; margin-top: 0.5rem;">Filtreleri değiştirerek veya temizleyerek yeniden aramayı deneyebilirsiniz.</p>
            </div>
        <?php endif; ?>
    </div>
    
    <script>
        // Yapay Zeka Taslağını Manuel Cevap alanına kopyalama fonksiyonu
        function copyDraftToReply(ticketId) {
            const container = document.getElementById('ai-draft-container-' + ticketId);
            if (container) {
                const draftEl = container.querySelector('.ai-draft-text');
                if (draftEl) {
                    document.getElementById('admin_reply_' + ticketId).value = draftEl.innerText;
                }
            }
        }

        // AJAX Yapay Zeka Taslak Oluşturma
        document.querySelectorAll('.ai-draft-btn').forEach(function(btn) {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                var ticketId = this.getAttribute('data-ticket-id');
                var button = this;
                var container = document.getElementById('ai-draft-container-' + ticketId);

                // Butonu devre dışı bırak ve yüklenme göster
                var originalHTML = button.innerHTML;
                button.disabled = true;
                button.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Taslak oluşturuluyor...';

                var formData = new FormData();
                formData.append('ticket_id', ticketId);
                formData.append('generate_ai_draft', '1');

                fetch('ajax_generate_draft.php', {
                    method: 'POST',
                    body: formData
                })
                .then(function(response) { return response.json(); })
                .then(function(data) {
                    if (data.success && data.draft) {
                        // Taslak alanını güncelle
                        container.innerHTML = '<div style="background: rgba(23, 162, 184, 0.04); border: 1px solid rgba(23, 162, 184, 0.2); padding: 1.2rem; border-radius: 6px; margin-bottom: 1rem;">' +
                            '<p class="ai-draft-text" style="margin: 0; line-height: 1.6; font-size: 0.9rem; color: #2c5282; font-style: italic; white-space: pre-line;">' + escapeHtml(data.draft) + '</p>' +
                            '<hr style="border: none; border-top: 1px solid rgba(23, 162, 184, 0.15); margin: 0.8rem 0;">' +
                            '<button type="button" class="btn btn-outline btn-sm" style="padding: 0.3rem 0.6rem; font-size: 0.78rem; background: white;" onclick="copyDraftToReply(' + ticketId + ')">' +
                            '<i class="fa-solid fa-copy"></i> Yanıt Kutusuna Kopyala</button></div>';
                        
                        // Buton metnini güncelle
                        button.innerHTML = '<i class="fa-solid fa-robot"></i> Taslağı Yeniden Üret';
                    } else {
                        alert(data.error || 'Taslak oluşturulamadı.');
                        button.innerHTML = originalHTML;
                    }
                    button.disabled = false;
                })
                .catch(function(err) {
                    console.error('AJAX hatası:', err);
                    alert('Bağlantı hatası. Lütfen tekrar deneyin.');
                    button.innerHTML = originalHTML;
                    button.disabled = false;
                });
            });
        });

        // HTML escape yardımcı fonksiyon
        function escapeHtml(text) {
            var div = document.createElement('div');
            div.appendChild(document.createTextNode(text));
            return div.innerHTML;
        }
        
        // Chevron animasyonu için
        document.querySelectorAll('details').forEach(el => {
            el.addEventListener('toggle', (e) => {
                const chevron = el.querySelector('summary i.fa-chevron-down');
                if (chevron) {
                    if (el.open) {
                        chevron.style.transform = 'rotate(180deg)';
                    } else {
                        chevron.style.transform = 'rotate(0deg)';
                    }
                }
            });
        });
    </script>
</body>
</html>
