<?php
/**
 * Vatandaş Paneli - E-Belediye Hesabım (Citizen Dashboard - Central Hub)
 * 
 * Bu sayfa vatandaşın genel kontrol merkezidir. Profil bilgilerini,
 * geçmiş şikayet ve taleplerini (yetkili yanıtlarıyla birlikte), yapay zeka tarafından 
 * analiz edilen geri bildirim ve yorumlarını düzenli bir şekilde listeler.
 */

// Önce config'i dahil et (session + db) - header HTML çıktısından önce POST işlemlerini yap
require_once '../inc/config.php';
require_login();

$user_id = $_SESSION['user_id'];

// --- Talep Silme (POST handler - header HTML'den önce çalışmalı) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_ticket'])) {
    $ticket_id = (int)$_POST['ticket_id'];
    if ($ticket_id > 0) {
        // Sadece kendi talebini silebilir
        $check = $db->prepare("SELECT id FROM tickets WHERE id = ? AND user_id = ?");
        $check->execute([$ticket_id, $user_id]);
        if ($check->fetch()) {
            $del = $db->prepare("DELETE FROM tickets WHERE id = ? AND user_id = ?");
            $del->execute([$ticket_id, $user_id]);
        }
    }
    header('Location: hesabim.php');
    exit;
}

// Şimdi header'ı dahil et (HTML çıktısı başlar)
require_once '../inc/header.php';
$user_name = $_SESSION['name'] ?? 'Vatandaş';
$user_email = $_SESSION['email'] ?? '';

// Kullanıcının kayıt tarihini veya ek bilgilerini çek (varsa)
$user_stmt = $db->prepare("SELECT created_at FROM users WHERE id = ?");
$user_stmt->execute([$user_id]);
$user_info = $user_stmt->fetch();
$join_date = isset($user_info['created_at']) ? date('d.m.Y', strtotime($user_info['created_at'])) : date('d.m.Y');

// Talepleri çek
$ticket_stmt = $db->prepare("SELECT * FROM tickets WHERE user_id = ? ORDER BY created_at DESC");
$ticket_stmt->execute([$user_id]);
$tickets = $ticket_stmt->fetchAll(PDO::FETCH_ASSOC);

// Yorumları (Geri Bildirimleri) çek
$fb_stmt = $db->prepare("SELECT * FROM feedback WHERE user_id = ? ORDER BY created_at DESC");
$fb_stmt->execute([$user_id]);
$feedbacks = $fb_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<style>
    /* Tab ve Kart Düzenleme */
    .hesabim-grid {
        display: grid;
        grid-template-columns: 280px 1fr;
        gap: 2rem;
        margin-top: 1rem;
    }
    
    .profile-sidebar {
        align-self: start;
    }
    
    .quick-nav-card {
        background: linear-gradient(135deg, var(--primary) 0%, #1e40af 100%);
        color: white;
        border-radius: 8px;
        padding: 1.5rem;
        margin-bottom: 1.5rem;
        box-shadow: 0 4px 15px rgba(30, 58, 138, 0.15);
    }
    
    .quick-nav-card-sec {
        background: linear-gradient(135deg, var(--secondary) 0%, #0f766e 100%);
        color: white;
        border-radius: 8px;
        padding: 1.5rem;
        margin-bottom: 1.5rem;
        box-shadow: 0 4px 15px rgba(13, 148, 136, 0.15);
    }
    
    .status-badge {
        padding: 0.35rem 0.7rem;
        border-radius: 99px;
        font-size: 0.78rem;
        font-weight: bold;
        display: inline-flex;
        align-items: center;
        gap: 0.3rem;
    }
    
    .status-open { background: #fef3c7; color: #d97706; }
    .status-in_progress { background: #dbeafe; color: #2563eb; }
    .status-resolved { background: #d1fae5; color: #059669; }
    .status-closed { background: #f3f4f6; color: #4b5563; }
    
    .cat-badge {
        background: rgba(30, 58, 138, 0.08);
        color: var(--primary);
        font-size: 0.78rem;
        padding: 0.25rem 0.6rem;
        border-radius: 4px;
        font-weight: 600;
    }
    
    .section-tab-title {
        font-size: 1.25rem;
        color: var(--primary);
        border-bottom: 2px solid var(--border-color);
        padding-bottom: 0.5rem;
        margin-bottom: 1.5rem;
        font-weight: 700;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    /* Filtre Sekmeleri */
    .filter-tabs {
        display: flex;
        gap: 0.5rem;
        margin-bottom: 1.5rem;
        flex-wrap: wrap;
    }
    .filter-tab {
        padding: 0.45rem 1rem;
        border-radius: 99px;
        font-size: 0.82rem;
        font-weight: 600;
        cursor: pointer;
        border: 1.5px solid var(--border-color);
        background: white;
        color: var(--text-muted);
        transition: all 0.25s ease;
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
    }
    .filter-tab:hover {
        border-color: var(--primary);
        color: var(--primary);
        background: rgba(30, 58, 138, 0.04);
    }
    .filter-tab.active {
        background: var(--primary);
        color: white;
        border-color: var(--primary);
    }
    .filter-tab .tab-count {
        font-size: 0.72rem;
        opacity: 0.8;
    }

    /* Ticket Details Kartları */
    .ticket-details {
        border-left: 4px solid var(--border-color);
        border-radius: 8px;
        margin-bottom: 1rem;
        background: var(--bg-card);
        border: 1px solid var(--border-color);
        overflow: hidden;
        transition: box-shadow 0.25s ease;
    }
    .ticket-details:hover {
        box-shadow: 0 4px 15px rgba(0,0,0,0.06);
    }
    .ticket-details[open] {
        box-shadow: 0 6px 20px rgba(0,0,0,0.08);
    }
    .ticket-details summary {
        padding: 1rem 1.3rem;
        cursor: pointer;
        list-style: none;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 0.8rem;
        user-select: none;
    }
    .ticket-details summary::-webkit-details-marker { display: none; }
    .ticket-details summary::marker { display: none; content: ''; }
    .ticket-details .ticket-body {
        padding: 1.2rem 1.3rem;
        border-top: 1px solid var(--border-color);
        background: rgba(0,0,0,0.012);
    }
    .ticket-chevron {
        transition: transform 0.3s ease;
        color: var(--text-muted);
        font-size: 0.85rem;
    }
    .ticket-details[open] .ticket-chevron {
        transform: rotate(180deg);
    }

    @media (max-width: 992px) {
        .hesabim-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<!-- Sayfa Başlığı -->
<div style="margin-bottom: 2rem;">
    <h1 style="color: var(--primary); display: flex; align-items: center; gap: 0.5rem;">
        <i class="fa-solid fa-user-circle"></i> E-Belediye Vatandaş Paneli
    </h1>
    <p style="color: var(--text-muted); margin-top: 0.3rem;">
        İskenderun Belediyesi dijital hizmet portalı. Gönderdiğiniz talepleri, şikayetleri ve geri bildirimleri buradan takip edebilirsiniz.
    </p>
</div>

<div class="hesabim-grid">
    <!-- Sol Bölüm: Profil ve Hızlı Erişim -->
    <div class="profile-sidebar">
        <!-- Profil Kartı -->
        <div class="glass-card" style="margin-bottom: 1.5rem; text-align: center; padding: 2rem 1.5rem;">
            <div style="width: 80px; height: 80px; background: rgba(30, 58, 138, 0.08); color: var(--primary); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 1rem auto; font-size: 2.5rem;">
                <i class="fa-solid fa-user"></i>
            </div>
            <h3 style="color: var(--primary); margin: 0; font-size: 1.15rem; font-weight: 700;"><?php echo htmlspecialchars($user_name); ?></h3>
            <p style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0.2rem;"><?php echo htmlspecialchars($user_email); ?></p>
            <hr style="border: none; border-top: 1px solid var(--border-color); margin: 1.2rem 0;">
            <div style="text-align: left; font-size: 0.82rem; color: var(--text-main);">
                <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem;">
                    <span style="color: var(--text-muted);">Kayıt Tarihi:</span>
                    <strong><?php echo $join_date; ?></strong>
                </div>
                <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem;">
                    <span style="color: var(--text-muted);">Aktif Talep:</span>
                    <strong><?php echo count($tickets); ?></strong>
                </div>
                <div style="display: flex; justify-content: space-between;">
                    <span style="color: var(--text-muted);">Yorum Sayısı:</span>
                    <strong><?php echo count($feedbacks); ?></strong>
                </div>
            </div>
        </div>
        
        <!-- Hızlı Navigasyon Kartları (Kullanıcının talep veya yorum göndermesine olanak tanır) -->
        <div class="quick-nav-card">
            <h4 style="margin: 0 0 0.5rem 0; font-size: 1rem;"><i class="fa-solid fa-circle-exclamation"></i> Talep ve Şikayetin mi Var?</h4>
            <p style="font-size: 0.8rem; opacity: 0.9; margin-bottom: 1.2rem; line-height: 1.5;">Alt yapı arızası, temizlik şikayeti veya diğer sorunları adres belirterek bize ilet.</p>
            <a href="index.php" class="btn btn-outline" style="color: white !important; border-color: white; width: 100%; display: block; text-align: center; font-size: 0.85rem; background: rgba(255,255,255,0.1);">
                <i class="fa-solid fa-pen-to-square"></i> Yeni Talep Oluştur
            </a>
        </div>
        
        <div class="quick-nav-card-sec">
            <h4 style="margin: 0 0 0.5rem 0; font-size: 1rem;"><i class="fa-solid fa-comments"></i> Fikir ve Önerin mi Var?</h4>
            <p style="font-size: 0.8rem; opacity: 0.9; margin-bottom: 1.2rem; line-height: 1.5;">Şehrimizi güzelleştirmek için fikrini yapay zeka destekli analiz panelimize gönder.</p>
            <a href="yorumlar.php" class="btn btn-outline" style="color: white !important; border-color: white; width: 100%; display: block; text-align: center; font-size: 0.85rem; background: rgba(255,255,255,0.1);">
                <i class="fa-solid fa-lightbulb"></i> Fikir/Öneri Gönder
            </a>
        </div>
    </div>
    
    <!-- Sağ Bölüm: Taleplerim ve Yorumlarım Listeleri -->
    <div style="display: flex; flex-direction: column; gap: 2.5rem;">
        
        <!-- 1. Taleplerim ve Şikayetlerim Listesi -->
        <div>
            <h2 class="section-tab-title">
                <i class="fa-solid fa-list-check" style="color: var(--primary);"></i> Taleplerim ve Şikayetlerim
            </h2>

            <?php
            // Durum bazında sayıları hesapla
            $count_all = count($tickets);
            $count_open = 0; $count_in_progress = 0; $count_resolved = 0; $count_closed = 0;
            foreach ($tickets as $t) {
                switch ($t['status'] ?? 'open') {
                    case 'open': $count_open++; break;
                    case 'in_progress': $count_in_progress++; break;
                    case 'resolved': $count_resolved++; break;
                    case 'closed': $count_closed++; break;
                }
            }
            ?>

            <!-- Filtre Sekmeleri -->
            <div class="filter-tabs" id="ticketFilterTabs">
                <button type="button" class="filter-tab active" data-filter="all">
                    <i class="fa-solid fa-list"></i> Tümü <span class="tab-count">(<?php echo $count_all; ?>)</span>
                </button>
                <button type="button" class="filter-tab" data-filter="open">
                    <i class="fa-solid fa-clock"></i> Açık <span class="tab-count">(<?php echo $count_open; ?>)</span>
                </button>
                <button type="button" class="filter-tab" data-filter="in_progress">
                    <i class="fa-solid fa-spinner"></i> İşlemde <span class="tab-count">(<?php echo $count_in_progress; ?>)</span>
                </button>
                <button type="button" class="filter-tab" data-filter="resolved">
                    <i class="fa-solid fa-circle-check"></i> Çözüldü <span class="tab-count">(<?php echo $count_resolved; ?>)</span>
                </button>
                <button type="button" class="filter-tab" data-filter="closed">
                    <i class="fa-solid fa-lock"></i> Kapatıldı <span class="tab-count">(<?php echo $count_closed; ?>)</span>
                </button>
            </div>
            
            <div id="ticketListContainer">
            <?php if (count($tickets) > 0): ?>
                <?php foreach ($tickets as $ticket): 
                    $status = $ticket['status'] ?? 'open';
                    $status_map = [
                        'open'        => ['label' => 'Açık / Yeni',   'class' => 'status-open',        'percent' => 25,  'icon' => 'fa-clock', 'color' => '#d97706'],
                        'in_progress' => ['label' => 'İşleme Alındı', 'class' => 'status-in_progress', 'percent' => 50,  'icon' => 'fa-spinner fa-spin', 'color' => '#2563eb'],
                        'resolved'    => ['label' => 'Çözüldü',       'class' => 'status-resolved',    'percent' => 75,  'icon' => 'fa-circle-check', 'color' => '#059669'],
                        'closed'      => ['label' => 'Kapatıldı',     'class' => 'status-closed',      'percent' => 100, 'icon' => 'fa-lock', 'color' => '#4b5563']
                    ];
                    $s = $status_map[$status] ?? $status_map['open'];
                    $date = date('d.m.Y H:i', strtotime($ticket['created_at']));
                ?>
                    <details class="ticket-details" data-status="<?php echo $status; ?>" style="border-left: 4px solid <?php echo $s['color']; ?>;">
                        <!-- Özet (Summary) - Her zaman görünür -->
                        <summary>
                            <div style="display: flex; align-items: center; gap: 0.8rem; flex: 1; min-width: 200px;">
                                <i class="fa-solid fa-chevron-down ticket-chevron"></i>
                                <div style="flex: 1;">
                                    <h3 style="color: var(--primary); margin: 0; font-size: 1rem; font-weight: 700; display: flex; align-items: center; gap: 0.4rem;">
                                        <i class="fa-solid fa-ticket" style="color: var(--secondary);"></i>
                                        <?php echo htmlspecialchars($ticket['subject']); ?>
                                    </h3>
                                    <span style="font-size: 0.78rem; color: var(--text-muted); margin-top: 0.15rem; display: inline-block;">
                                        <i class="fa-regular fa-calendar-alt"></i> <?php echo $date; ?>
                                    </span>
                                </div>
                            </div>
                            <div style="display: flex; align-items: center; gap: 0.6rem; flex-shrink: 0;">
                                <span class="cat-badge"><?php echo htmlspecialchars($ticket['category'] ?? 'Genel'); ?></span>
                                <span class="status-badge <?php echo $s['class']; ?>">
                                    <i class="fa-solid <?php echo $s['icon']; ?>"></i> <?php echo $s['label']; ?>
                                </span>
                                <?php if (!empty($ticket['admin_reply'])): ?>
                                    <span style="font-size: 0.72rem; color: var(--success); font-weight: 600;"><i class="fa-solid fa-reply"></i> Yanıtlandı</span>
                                <?php endif; ?>
                            </div>
                        </summary>

                        <!-- Detay (Body) - Tıklayınca açılır -->
                        <div class="ticket-body">
                            <!-- İlerleme Çubuğu -->
                            <div style="margin-bottom: 1rem;">
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.3rem; font-size: 0.82rem;">
                                    <span style="font-weight: 600; color: <?php echo $s['color']; ?>;">
                                        <i class="fa-solid <?php echo $s['icon']; ?>"></i> <?php echo $s['label']; ?>
                                    </span>
                                    <span style="font-weight: 600; color: var(--text-muted);">%<?php echo $s['percent']; ?></span>
                                </div>
                                <div style="width: 100%; background: #e5e7eb; border-radius: 99px; height: 6px; overflow: hidden;">
                                    <div style="width: <?php echo $s['percent']; ?>%; background: <?php echo $s['color']; ?>; height: 100%; border-radius: 99px; transition: width 0.5s ease;"></div>
                                </div>
                            </div>

                            <!-- Açıklama -->
                            <div style="padding: 0.8rem 1rem; background: #f8fafc; border: 1px solid var(--border-color); border-radius: 6px; margin-bottom: 0.8rem; font-size: 0.88rem; line-height: 1.6; color: var(--text-main);">
                                <?php echo nl2br(htmlspecialchars($ticket['description'])); ?>
                            </div>

                            <!-- Olay Yeri Adresi -->
                            <?php if (!empty($ticket['address'])): ?>
                                <div style="font-size: 0.82rem; color: #78350f; margin-bottom: 0.8rem; padding: 0.5rem 0.8rem; background: #fffbeb; border: 1px solid #fef3c7; border-radius: 6px; display: flex; align-items: center; gap: 0.5rem; font-weight: 500;">
                                    <i class="fa-solid fa-location-dot" style="color: #d97706;"></i>
                                    <span><strong>Olay Yeri:</strong> <?php echo htmlspecialchars($ticket['address']); ?></span>
                                </div>
                            <?php endif; ?>

                            <!-- Alt Bilgi -->
                            <div style="font-size: 0.78rem; color: var(--text-muted); display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                                <span><i class="fa-regular fa-calendar-alt"></i> Oluşturulma: <?php echo $date; ?></span>
                                <?php if ($ticket['email_sent']): ?>
                                    <span style="color: var(--success); font-weight: 600;"><i class="fa-solid fa-envelope"></i> E-posta Bildirildi</span>
                                <?php endif; ?>
                            </div>

                            <!-- Yetkili Yanıtı -->
                            <?php if (!empty($ticket['admin_reply'])): ?>
                                <div style="margin-top: 1rem; padding: 1rem; background: linear-gradient(135deg, rgba(30, 58, 138, 0.04), rgba(13, 148, 136, 0.04)); border-left: 3px solid var(--primary); border-radius: 0 6px 6px 0;">
                                    <div style="font-size: 0.82rem; font-weight: bold; color: var(--primary); margin-bottom: 0.4rem;">
                                        <i class="fa-solid fa-reply"></i> Belediye Yetkili Yanıtı:
                                    </div>
                                    <p style="color: var(--text-main); line-height: 1.5; margin: 0; font-size: 0.88rem; white-space: pre-line;">
                                        <?php echo htmlspecialchars($ticket['admin_reply']); ?>
                                    </p>
                                </div>
                            <?php endif; ?>

                            <!-- Talebi Sil -->
                            <div style="margin-top: 1.2rem; padding-top: 1rem; border-top: 1px solid var(--border-color); text-align: right;">
                                <form method="POST" action="" onsubmit="return confirm('Bu talebi silmek istediğinizden emin misiniz? Bu işlem geri alınamaz.');" style="display: inline;">
                                    <input type="hidden" name="ticket_id" value="<?php echo $ticket['id']; ?>">
                                    <button type="submit" name="delete_ticket" class="btn btn-outline" style="padding: 0.4rem 1rem; font-size: 0.82rem; border-color: var(--danger); color: var(--danger) !important; font-weight: 600; border-radius: 6px; cursor: pointer; transition: all 0.2s;">
                                        <i class="fa-solid fa-trash"></i> Talebi Sil
                                    </button>
                                </form>
                            </div>
                        </div>
                    </details>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="glass-card" style="text-align: center; padding: 2rem; color: var(--text-muted);">
                    <i class="fa-solid fa-folder-open" style="font-size: 2.5rem; color: var(--border-color); margin-bottom: 0.8rem;"></i>
                    <p style="margin: 0; font-size: 0.9rem;">Kayıtlı bir talep veya şikayetiniz bulunmamaktadır.</p>
                </div>
            <?php endif; ?>
            </div>

            <!-- Filtre eşleşmediğinde gösterilecek boş mesaj -->
            <div id="ticketEmptyFilter" style="display: none; text-align: center; padding: 2rem; color: var(--text-muted);">
                <i class="fa-solid fa-filter-circle-xmark" style="font-size: 2rem; color: var(--border-color); margin-bottom: 0.8rem;"></i>
                <p style="margin: 0; font-size: 0.9rem;">Bu filtreye uygun talep bulunmuyor.</p>
            </div>
        </div>
        
        <!-- 2. Yorumlarım ve Önerilerim Listesi -->
        <div>
            <h2 class="section-tab-title">
                <i class="fa-solid fa-comment-dots" style="color: var(--secondary);"></i> Yorumlarım ve Geri Bildirimlerim
            </h2>
            
            <?php if (count($feedbacks) > 0): ?>
                <div style="display: flex; flex-direction: column; gap: 1rem;">
                    <?php foreach ($feedbacks as $fb): ?>
                        <div class="glass-card" style="padding: 1.2rem; background: white; border: 1px solid var(--border-color); border-radius: 8px;">
                            <p style="font-size: 0.9rem; line-height: 1.5; color: var(--text-main); margin-bottom: 0.8rem;">
                                <?php echo htmlspecialchars($fb['content']); ?>
                            </p>
                            
                            <div style="display: flex; flex-wrap: wrap; gap: 0.5rem; align-items: center; font-size: 0.75rem;">
                                <!-- Durum rozeti -->
                                <?php if ($fb['auto_rejected']): ?>
                                    <span class="status-badge" style="background: rgba(239, 68, 68, 0.12); color: #ef4444;"><i class="fa-solid fa-triangle-exclamation"></i> Reddedildi</span>
                                <?php else: ?>
                                    <span class="status-badge" style="background: rgba(16, 185, 129, 0.12); color: #10b981;"><i class="fa-solid fa-circle-check"></i> Onaylandı</span>
                                <?php endif; ?>
                                
                                <!-- Departman yönlendirmesi -->
                                <?php if (!empty($fb['department'])): ?>
                                    <span class="badge" style="background: rgba(30, 58, 138, 0.06); color: var(--primary); font-weight: 600;">
                                        <i class="fa-solid fa-sitemap"></i> Yönlendirme: <?php echo htmlspecialchars($fb['department']); ?>
                                    </span>
                                <?php endif; ?>
                                
                                <!-- Yapay Zeka Duygu Analizi -->
                                <?php if (!empty($fb['emotion'])): ?>
                                    <span class="badge" style="background: rgba(13, 148, 136, 0.06); color: var(--secondary); font-weight: 600;">
                                        <i class="fa-solid fa-face-smile"></i> Duygu: <?php echo htmlspecialchars($fb['emotion']); ?>
                                    </span>
                                <?php endif; ?>
                                
                                <!-- Yapay Zeka Aciliyet Skoru -->
                                <?php if (isset($fb['urgency']) && $fb['urgency'] > 0): 
                                    $urg_color = $fb['urgency'] >= 7 ? '#ef4444' : ($fb['urgency'] >= 4 ? '#f59e0b' : '#10b981');
                                    $urg_bg = $fb['urgency'] >= 7 ? 'rgba(239, 68, 68, 0.1)' : ($fb['urgency'] >= 4 ? 'rgba(245, 158, 11, 0.1)' : 'rgba(16, 185, 129, 0.1)');
                                ?>
                                    <span class="badge" style="background: <?php echo $urg_bg; ?>; color: <?php echo $urg_color; ?>; font-weight: 700;">
                                        <i class="fa-solid fa-circle-radiation"></i> Aciliyet: <?php echo $fb['urgency']; ?>/10
                                    </span>
                                <?php endif; ?>
                                
                                <!-- Tarih -->
                                <span style="color: var(--text-muted); margin-left: auto;"><i class="fa-regular fa-clock"></i> <?php echo date('d.m.Y H:i', strtotime($fb['created_at'])); ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="glass-card" style="text-align: center; padding: 2rem; color: var(--text-muted);">
                    <i class="fa-solid fa-comment-slash" style="font-size: 2.5rem; color: var(--border-color); margin-bottom: 0.8rem;"></i>
                    <p style="margin: 0; font-size: 0.9rem;">Henüz belediyemizle bir fikir veya öneri paylaşmadınız.</p>
                </div>
            <?php endif; ?>
        </div>
        
    </div>
</div>

<!-- Talep Filtreleme JavaScript -->
<script>
(function() {
    var tabs = document.querySelectorAll('#ticketFilterTabs .filter-tab');
    var tickets = document.querySelectorAll('.ticket-details[data-status]');
    var emptyMsg = document.getElementById('ticketEmptyFilter');

    tabs.forEach(function(tab) {
        tab.addEventListener('click', function() {
            // Aktif sekmeyi güncelle
            tabs.forEach(function(t) { t.classList.remove('active'); });
            this.classList.add('active');

            var filter = this.getAttribute('data-filter');
            var visibleCount = 0;

            tickets.forEach(function(card) {
                if (filter === 'all' || card.getAttribute('data-status') === filter) {
                    card.style.display = '';
                    visibleCount++;
                } else {
                    card.style.display = 'none';
                    card.removeAttribute('open');
                }
            });

            // Boş mesajı göster/gizle
            if (emptyMsg) {
                emptyMsg.style.display = visibleCount === 0 ? 'block' : 'none';
            }
        });
    });
})();
</script>

<?php
// Shared footer
require_once '../inc/footer.php';
?>
