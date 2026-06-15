<?php
/**
 * Yönetim Paneli - Özet & Yapay Zeka Analizleri (Admin Dashboard - Overview & AI Analytics)
 * 
 * Bu sayfa sistem özetini (istatistik kartları, son talepler), Chart.js ile talep durum grafiklerini,
 * yapay zeka tarafından analiz edilen vatandaş geri bildirim grafiklerini (departman ve duygu dağılımları)
 * ve tüm vatandaş geri bildirim listesini tek bir sayfada birleştirir.
 */

session_start();
if(!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../giris.php");
    exit;
}
require_once '../inc/config.php';

// --- POST İşlemleri: Yorum Silme ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_feedback'])) {
    $feedback_id = (int)$_POST['feedback_id'];
    if ($feedback_id > 0) {
        try {
            $stmt = $db->prepare("DELETE FROM feedback WHERE id = ?");
            $stmt->execute([$feedback_id]);
            header("Location: index.php?success=" . urlencode("Geri bildirim/yorum başarıyla silindi."));
            exit;
        } catch (PDOException $e) {
            header("Location: index.php?error=" . urlencode("Yorum silinirken bir hata oluştu: " . $e->getMessage()));
            exit;
        }
    }
}

// İstatistikleri veritabanından çek
$total_citizens = $db->query("SELECT COUNT(*) FROM users WHERE role='citizen'")->fetchColumn();
$total_feedbacks = $db->query("SELECT COUNT(*) FROM feedback")->fetchColumn();
$total_open_tickets = $db->query("SELECT COUNT(*) FROM tickets WHERE status='open'")->fetchColumn();
$total_announcements = $db->query("SELECT COUNT(*) FROM announcements")->fetchColumn();

// Son 24 saatteki inceleme bekleyen anomalileri çek
$anomalies_last_24h = $db->query("SELECT COUNT(*) FROM anomaly_logs WHERE status = 'incelemede' AND created_at > NOW() - INTERVAL 1 DAY")->fetchColumn();

// Taleplerin durum dağılımını Chart.js için çek
$ticket_status_stats = $db->query("SELECT status, COUNT(*) as count FROM tickets GROUP BY status")->fetchAll(PDO::FETCH_ASSOC);
$status_counts = ['open' => 0, 'in_progress' => 0, 'resolved' => 0, 'closed' => 0];
foreach ($ticket_status_stats as $stat) {
    if (isset($status_counts[$stat['status']])) {
        $status_counts[$stat['status']] = (int)$stat['count'];
    }
}

// Departman istatistiklerini çek (Feedback tablosundan)
$dept_stmt = $db->query("SELECT department, COUNT(*) as count FROM feedback WHERE department IS NOT NULL GROUP BY department");
$depts = $dept_stmt->fetchAll(PDO::FETCH_ASSOC);
$dept_labels = []; $dept_data = [];
foreach($depts as $d) {
    $dept_labels[] = $d['department'] ?: 'Bilinmiyor';
    $dept_data[] = $d['count'];
}

// Duygu istatistiklerini çek (Feedback tablosundan)
$emo_stmt = $db->query("SELECT emotion, COUNT(*) as count FROM feedback WHERE emotion IS NOT NULL GROUP BY emotion");
$emos = $emo_stmt->fetchAll(PDO::FETCH_ASSOC);
$emo_labels = []; $emo_data = [];
foreach($emos as $e) {
    $emo_labels[] = $e['emotion'] ?: 'Bilinmiyor';
    $emo_data[] = $e['count'];
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Yönetim - Genel Özet ve Analizler</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .dashboard-grid-4 {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1.5rem;
            margin-bottom: 2.5rem;
        }
        .stat-card {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            padding: 1.5rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 4px 6px rgba(0,0,0,0.02);
            transition: all 0.3s ease;
        }
        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 15px rgba(0,0,0,0.06);
        }
        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }
        
        .recent-table th, .recent-table td {
            padding: 0.8rem 1rem;
            text-align: left;
            border-bottom: 1px solid var(--border-color);
        }
        
        .status-pill {
            font-size: 0.75rem;
            font-weight: bold;
            padding: 0.25rem 0.6rem;
            border-radius: 99px;
        }
        
        .badge {
            padding: 0.3rem 0.6rem;
            border-radius: 4px;
            font-size: 0.78rem;
            font-weight: bold;
        }
        
        @media (max-width: 1200px) {
            .dashboard-grid-4 {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        @media (max-width: 576px) {
            .dashboard-grid-4 {
                grid-template-columns: 1fr;
            }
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
            <a href="index.php" style="color: var(--primary);">Özet</a>
            <a href="duyurular.php">Duyurular</a>
            <a href="yorumlar.php">Yorumlar</a>
            <a href="talepler.php">Talepler</a>
            <a href="bildirimler.php">Bildirimler</a>
            <a href="anomaliler.php">Güvenlik</a>
            <a href="../cikis.php" class="btn btn-outline" style="padding: 0.4rem 1rem;">Çıkış Yap</a>
        </div>
    </nav>
    
    <div class="container" style="margin-top: 2rem; margin-bottom: 4rem;">
        <div style="margin-bottom: 2rem;">
            <h1>Hoş Geldiniz, <?php echo htmlspecialchars($_SESSION['name']); ?></h1>
            <p style="color: var(--text-muted); margin-top: 0.3rem;">İskenderun Belediyesi Akıllı Yönetim Paneli. Genel durumu, talepleri ve yapay zeka analizlerini tek ekrandan inceleyebilirsiniz.</p>
        </div>

        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success" style="background: rgba(40, 167, 69, 0.1); border-left: 5px solid var(--success); color: var(--success); padding: 1rem; border-radius: 4px; margin-bottom: 1.5rem;">
                <i class="fa-solid fa-circle-check"></i> <?php echo htmlspecialchars($_GET['success']); ?>
            </div>
        <?php endif; ?>
        <?php if (isset($_GET['error'])): ?>
            <div class="alert alert-danger" style="background: rgba(220, 53, 69, 0.1); border-left: 5px solid var(--danger); color: var(--danger); padding: 1rem; border-radius: 4px; margin-bottom: 1.5rem;">
                <i class="fa-solid fa-triangle-exclamation"></i> <?php echo htmlspecialchars($_GET['error']); ?>
            </div>
        <?php endif; ?>

        <?php if ($anomalies_last_24h > 0): ?>
            <div class="alert alert-danger" style="background: rgba(220, 53, 69, 0.1); border-left: 5px solid var(--danger); color: var(--danger); padding: 1.2rem; border-radius: 8px; margin-bottom: 2rem; display: flex; align-items: center; justify-content: space-between; gap: 1rem; border-right: 1px solid rgba(220, 53, 69, 0.2); border-top: 1px solid rgba(220, 53, 69, 0.2); border-bottom: 1px solid rgba(220, 53, 69, 0.2);">
                <div style="display: flex; align-items: center; gap: 0.8rem;">
                    <i class="fa-solid fa-triangle-exclamation" style="font-size: 1.5rem;"></i>
                    <div>
                        <strong style="font-size: 1.05rem; display: block; margin-bottom: 0.2rem;">Güvenlik Uyarısı: Şüpheli Aktivite Tespit Edildi!</strong>
                        <span style="font-size: 0.9rem; opacity: 0.85;">Son 24 saat içinde <strong><?php echo $anomalies_last_24h; ?></strong> adet yeni inceleme bekleyen anomali/spam teşebbüsü kaydedildi. Lütfen güvenlik panelini inceleyin.</span>
                    </div>
                </div>
                <a href="anomaliler.php" class="btn btn-danger btn-sm" style="background: var(--danger); color: white; border: none; padding: 0.5rem 1rem; border-radius: 4px; text-decoration: none; font-weight: bold; font-size: 0.85rem; white-space: nowrap;">
                    <i class="fa-solid fa-shield-halved"></i> Detayları Gör
                </a>
            </div>
        <?php endif; ?>
        
        <!-- 4'lü İstatistik Kartları -->
        <div class="dashboard-grid-4">
            <div class="stat-card" style="border-left: 5px solid var(--primary);">
                <div>
                    <span style="font-size: 0.9rem; color: var(--text-muted); font-weight: 500;">Toplam Vatandaş</span>
                    <h3 style="font-size: 2rem; color: var(--text-main); margin-top: 0.3rem;"><?php echo $total_citizens; ?></h3>
                </div>
                <div class="stat-icon" style="background: rgba(30, 58, 138, 0.1); color: var(--primary);">
                    <i class="fa-solid fa-users"></i>
                </div>
            </div>
            
            <div class="stat-card" style="border-left: 5px solid var(--secondary);">
                <div>
                    <span style="font-size: 0.9rem; color: var(--text-muted); font-weight: 500;">Toplam Fikir / Yorum</span>
                    <h3 style="font-size: 2rem; color: var(--text-main); margin-top: 0.3rem;"><?php echo $total_feedbacks; ?></h3>
                </div>
                <div class="stat-icon" style="background: rgba(13, 148, 136, 0.1); color: var(--secondary);">
                    <i class="fa-solid fa-comments"></i>
                </div>
            </div>
            
            <div class="stat-card" style="border-left: 5px solid #f59e0b;">
                <div>
                    <span style="font-size: 0.9rem; color: var(--text-muted); font-weight: 500;">Açık/Bekleyen Talep</span>
                    <h3 style="font-size: 2rem; color: var(--text-main); margin-top: 0.3rem;"><?php echo $total_open_tickets; ?></h3>
                </div>
                <div class="stat-icon" style="background: rgba(245, 158, 11, 0.1); color: #f59e0b;">
                    <i class="fa-solid fa-envelope-open-text"></i>
                </div>
            </div>
            
            <div class="stat-card" style="border-left: 5px solid var(--success);">
                <div>
                    <span style="font-size: 0.9rem; color: var(--text-muted); font-weight: 500;">Toplam Duyuru</span>
                    <h3 style="font-size: 2rem; color: var(--text-main); margin-top: 0.3rem;"><?php echo $total_announcements; ?></h3>
                </div>
                <div class="stat-icon" style="background: rgba(16, 185, 129, 0.1); color: var(--success);">
                    <i class="fa-solid fa-bullhorn"></i>
                </div>
            </div>
        </div>
        
        <!-- Grafikler ve Analizler Grid (3 adet grafik yan yana / responsive) -->
        <div style="margin-bottom: 2.5rem;">
            <h2 style="color: var(--primary); margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.5rem; border-bottom: 1px solid var(--border-color); padding-bottom: 0.5rem;">
                <i class="fa-solid fa-chart-line"></i> Yapay Zeka Analizleri ve Durum Dağılım Grafikleri
            </h2>
            <div class="grid-3" style="gap: 1.5rem; align-items: stretch;">
                <!-- 1. Talep Durum Dağılımı -->
                <div class="glass-card" style="padding: 1.2rem; display: flex; flex-direction: column; justify-content: space-between;">
                    <h3 style="color: var(--primary); margin-bottom: 1rem; text-align: center; font-size: 1rem; font-weight: bold;">
                        <i class="fa-solid fa-ticket"></i> Talep Durum Dağılımı
                    </h3>
                    <div style="position: relative; height: 200px; width: 100%;">
                        <canvas id="ticketsChart"></canvas>
                    </div>
                </div>
                
                <!-- 2. Departman Dağılımı -->
                <div class="glass-card" style="padding: 1.2rem; display: flex; flex-direction: column; justify-content: space-between;">
                    <h3 style="color: var(--secondary); margin-bottom: 1rem; text-align: center; font-size: 1rem; font-weight: bold;">
                        <i class="fa-solid fa-sitemap"></i> Yorum/Geri Bildirim Departman Dağılımı
                    </h3>
                    <div style="position: relative; height: 200px; width: 100%;">
                        <canvas id="deptChart"></canvas>
                    </div>
                </div>
                
                <!-- 3. Halkın Duygu Durumu -->
                <div class="glass-card" style="padding: 1.2rem; display: flex; flex-direction: column; justify-content: space-between;">
                    <h3 style="color: #6366f1; margin-bottom: 1rem; text-align: center; font-size: 1rem; font-weight: bold;">
                        <i class="fa-solid fa-face-smile"></i> Halkın Duygu Durumu (AI)
                    </h3>
                    <div style="position: relative; height: 200px; width: 100%; display: flex; justify-content: center;">
                        <canvas id="emoChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Alt Detay Grid -->
        <div style="display: flex; flex-direction: column; gap: 2.5rem;">
            
            <!-- 1. Son 5 Talep ve Şikayet Tablosu -->
            <div class="glass-card" style="padding: 1.5rem;">
                <h3 style="color: var(--primary); margin-bottom: 1.2rem; display: flex; align-items: center; gap: 0.5rem; border-bottom: 1px solid var(--border-color); padding-bottom: 0.5rem;">
                    <i class="fa-solid fa-circle-exclamation" style="color: #f59e0b;"></i> Vatandaş Talepleri & Şikayetleri (Son 5 Kayıt)
                </h3>
                <div style="overflow-x: auto;">
                    <table class="recent-table" style="width: 100%; border-collapse: collapse;">
                        <thead>
                            <tr style="font-size: 0.85rem; color: var(--text-muted); border-bottom: 2px solid var(--border-color);">
                                <th>Konu</th>
                                <th>Kategori</th>
                                <th>Durum</th>
                                <th>Tarih</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $recent_tickets = $db->query("SELECT * FROM tickets ORDER BY created_at DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
                            if (count($recent_tickets) > 0) {
                                foreach ($recent_tickets as $ticket) {
                                    $status = $ticket['status'] ?? 'open';
                                    $status_labels = [
                                        'open' => ['label' => 'Açık', 'style' => 'background: rgba(245, 158, 11, 0.15); color: #f59e0b;'],
                                        'in_progress' => ['label' => 'İşlemde', 'style' => 'background: rgba(59, 130, 246, 0.15); color: #3b82f6;'],
                                        'resolved' => ['label' => 'Çözüldü', 'style' => 'background: rgba(16, 185, 129, 0.15); color: #10b981;'],
                                        'closed' => ['label' => 'Kapalı', 'style' => 'background: rgba(107, 114, 128, 0.15); color: #6b7280;']
                                    ];
                                    $s = $status_labels[$status] ?? $status_labels['open'];
                                    
                                    echo '<tr>';
                                    echo '<td style="font-weight: 600; font-size: 0.9rem; color: var(--primary);">' . htmlspecialchars($ticket['subject']) . '</td>';
                                    echo '<td style="font-size: 0.85rem; color: var(--text-muted);">' . htmlspecialchars($ticket['category'] ?? 'Genel') . '</td>';
                                    echo '<td><span class="status-pill" style="'.$s['style'].'">' . $s['label'] . '</span></td>';
                                    echo '<td style="font-size: 0.8rem; color: var(--text-muted);">' . date('d.m.Y H:i', strtotime($ticket['created_at'])) . '</td>';
                                    echo '</tr>';
                                }
                            } else {
                                echo '<tr><td colspan="4" style="text-align: center; color: var(--text-muted); font-size: 0.9rem;">Kayıtlı talep bulunmuyor.</td></tr>';
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
                <div style="margin-top: 1rem; text-align: right;">
                    <a href="talepler.php" style="font-size: 0.85rem; color: var(--primary); text-decoration: none; font-weight: 700;">Tüm Talepleri ve Şikayetleri Yönet <i class="fa-solid fa-arrow-right"></i></a>
                </div>
            </div>
            
            <!-- 2. Vatandaş Yorumları & Yapay Zeka Duygu Analizi Tablosu -->
            <div class="glass-card" style="padding: 1.5rem;">
                <h3 style="color: var(--secondary); margin-bottom: 1.2rem; display: flex; align-items: center; gap: 0.5rem; border-bottom: 1px solid var(--border-color); padding-bottom: 0.5rem;">
                    <i class="fa-solid fa-comments"></i> Vatandaş Geri Bildirimleri & Yapay Zeka Analizleri (Tümü)
                </h3>

                <?php
                // Yorum Filtreleme Parametreleri
                $filter_dept = $_GET['f_dept'] ?? 'all';
                $filter_emotion = $_GET['f_emotion'] ?? 'all';
                $filter_status = $_GET['f_status'] ?? 'all';
                $filter_search = trim($_GET['f_search'] ?? '');
                ?>

                <!-- Yorum Filtreleme Formu -->
                <form method="GET" action="index.php" style="margin-bottom: 1.5rem; display: flex; gap: 1rem; align-items: flex-end; flex-wrap: wrap; background: rgba(0, 0, 0, 0.02); padding: 1rem; border-radius: 8px; border: 1px solid var(--border-color);">
                    <div style="flex: 2; min-width: 200px;">
                        <label style="font-size: 0.8rem; font-weight: bold; color: var(--text-muted); display: block; margin-bottom: 0.3rem;"><i class="fa-solid fa-magnifying-glass"></i> Ara (Kullanıcı veya İçerik)</label>
                        <input type="text" name="f_search" class="form-control" style="padding: 0.45rem 0.6rem; font-size: 0.85rem;" placeholder="Anahtar kelime..." value="<?php echo htmlspecialchars($filter_search); ?>">
                    </div>
                    <div style="flex: 1; min-width: 140px;">
                        <label style="font-size: 0.8rem; font-weight: bold; color: var(--text-muted); display: block; margin-bottom: 0.3rem;">Departman (AI)</label>
                        <select name="f_dept" class="form-control" style="padding: 0.45rem 0.6rem; font-size: 0.85rem; height: auto;">
                            <option value="all">Tümü</option>
                            <option value="Su ve Kanalizasyon" <?php echo $filter_dept === 'Su ve Kanalizasyon' ? 'selected' : ''; ?>>Su & Kanalizasyon</option>
                            <option value="Ulaşım" <?php echo $filter_dept === 'Ulaşım' ? 'selected' : ''; ?>>Ulaşım</option>
                            <option value="Park ve Bahçeler" <?php echo $filter_dept === 'Park ve Bahçeler' ? 'selected' : ''; ?>>Park & Bahçeler</option>
                            <option value="Temizlik" <?php echo $filter_dept === 'Temizlik' ? 'selected' : ''; ?>>Temizlik</option>
                            <option value="Zabıta" <?php echo $filter_dept === 'Zabıta' ? 'selected' : ''; ?>>Zabıta</option>
                            <option value="Altyapı" <?php echo $filter_dept === 'Altyapı' ? 'selected' : ''; ?>>Altyapı</option>
                            <option value="Genel" <?php echo $filter_dept === 'Genel' ? 'selected' : ''; ?>>Genel</option>
                            <option value="Diğer" <?php echo $filter_dept === 'Diğer' ? 'selected' : ''; ?>>Diğer</option>
                        </select>
                    </div>
                    <div style="flex: 1; min-width: 120px;">
                        <label style="font-size: 0.8rem; font-weight: bold; color: var(--text-muted); display: block; margin-bottom: 0.3rem;">Duygu (AI)</label>
                        <select name="f_emotion" class="form-control" style="padding: 0.45rem 0.6rem; font-size: 0.85rem; height: auto;">
                            <option value="all">Tümü</option>
                            <option value="Pozitif" <?php echo $filter_emotion === 'Pozitif' ? 'selected' : ''; ?>>Pozitif</option>
                            <option value="Negatif" <?php echo $filter_emotion === 'Negatif' ? 'selected' : ''; ?>>Negatif</option>
                            <option value="Nötr" <?php echo $filter_emotion === 'Nötr' ? 'selected' : ''; ?>>Nötr</option>
                            <option value="Öfkeli" <?php echo $filter_emotion === 'Öfkeli' ? 'selected' : ''; ?>>Öfkeli</option>
                            <option value="Mutlu" <?php echo $filter_emotion === 'Mutlu' ? 'selected' : ''; ?>>Mutlu</option>
                            <option value="Üzgün" <?php echo $filter_emotion === 'Üzgün' ? 'selected' : ''; ?>>Üzgün</option>
                            <option value="Şikayetçi" <?php echo $filter_emotion === 'Şikayetçi' ? 'selected' : ''; ?>>Şikayetçi</option>
                            <option value="Memnun" <?php echo $filter_emotion === 'Memnun' ? 'selected' : ''; ?>>Memnun</option>
                        </select>
                    </div>
                    <div style="flex: 1; min-width: 120px;">
                        <label style="font-size: 0.8rem; font-weight: bold; color: var(--text-muted); display: block; margin-bottom: 0.3rem;">Durum</label>
                        <select name="f_status" class="form-control" style="padding: 0.45rem 0.6rem; font-size: 0.85rem; height: auto;">
                            <option value="all">Tümü</option>
                            <option value="auto_approved" <?php echo $filter_status === 'auto_approved' ? 'selected' : ''; ?>>Oto-Onay</option>
                            <option value="auto_rejected" <?php echo $filter_status === 'auto_rejected' ? 'selected' : ''; ?>>Oto-Red</option>
                            <option value="pending" <?php echo $filter_status === 'pending' ? 'selected' : ''; ?>>Bekliyor</option>
                        </select>
                    </div>
                    <div style="display: flex; gap: 0.3rem;">
                        <button type="submit" class="btn btn-primary" style="padding: 0.5rem 1rem; font-size: 0.85rem;"><i class="fa-solid fa-filter"></i> Filtrele</button>
                        <a href="index.php" class="btn btn-outline" style="padding: 0.5rem 1rem; font-size: 0.85rem; display: flex; align-items: center; justify-content: center; text-decoration: none;"><i class="fa-solid fa-rotate-left"></i> Sıfırla</a>
                    </div>
                </form>

                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse; min-width: 800px;">
                        <thead>
                            <tr style="border-bottom: 2px solid var(--border-color); text-align: left; font-size: 0.85rem; color: var(--text-muted);">
                                <th style="padding: 0.8rem;">Kullanıcı</th>
                                <th style="padding: 0.8rem; width: 40%;">İçerik</th>
                                <th style="padding: 0.8rem;">Departman (AI)</th>
                                <th style="padding: 0.8rem;">Aciliyet (AI)</th>
                                <th style="padding: 0.8rem;">Duygu (AI)</th>
                                <th style="padding: 0.8rem;">Durum</th>
                                <th style="padding: 0.8rem; text-align: center;">İşlem</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            // Filtre koşullarına göre sorguyu oluştur
                            $query_str = "SELECT f.*, u.name FROM feedback f JOIN users u ON f.user_id = u.id WHERE 1=1";
                            $params = [];

                            if ($filter_dept !== 'all') {
                                $query_str .= " AND f.department = ?";
                                $params[] = $filter_dept;
                            }

                            if ($filter_emotion !== 'all') {
                                $query_str .= " AND (f.emotion = ? OR f.sentiment_score = ?)";
                                $params[] = $filter_emotion;
                                $params[] = $filter_emotion;
                            }

                            if ($filter_status !== 'all') {
                                if ($filter_status === 'auto_rejected') {
                                    $query_str .= " AND f.auto_rejected = 1";
                                } elseif ($filter_status === 'auto_approved') {
                                    $query_str .= " AND f.is_approved = 1 AND f.auto_rejected = 0";
                                } elseif ($filter_status === 'pending') {
                                    $query_str .= " AND f.is_approved = 0 AND f.auto_rejected = 0";
                                }
                            }

                            if ($filter_search !== '') {
                                $query_str .= " AND (f.content LIKE ? OR u.name LIKE ?)";
                                $params[] = "%$filter_search%";
                                $params[] = "%$filter_search%";
                            }

                            $query_str .= " ORDER BY f.created_at DESC";
                            $stmt = $db->prepare($query_str);
                            $stmt->execute($params);
                            $feedbacks = $stmt->fetchAll(PDO::FETCH_ASSOC);
                            
                            if (count($feedbacks) > 0) {
                                foreach ($feedbacks as $fb) {
                                    echo '<tr style="border-bottom: 1px solid var(--border-color); font-size: 0.88rem;">';
                                    echo '<td style="padding: 0.8rem; font-weight: 600; color: var(--text-main);">' . htmlspecialchars($fb['name']) . '<br><small style="color:var(--text-muted); font-weight: normal;">' . date('d.m.Y H:i', strtotime($fb['created_at'])) . '</small></td>';
                                    echo '<td style="padding: 0.8rem; color: var(--text-muted);">' . htmlspecialchars($fb['content']) . '</td>';
                                    echo '<td style="padding: 0.8rem; color: var(--primary); font-weight: 500;">' . htmlspecialchars($fb['department'] ?? 'Bilinmiyor') . '</td>';
                                    
                                    $urgency = (int)($fb['urgency'] ?? 0);
                                    $urg_color = $urgency >= 8 ? '#ef4444' : ($urgency >= 5 ? '#f59e0b' : '#10b981');
                                    echo '<td style="padding: 0.8rem; font-weight: bold; color: '.$urg_color.';">' . $urgency . '/10</td>';
                                    
                                    echo '<td style="padding: 0.8rem; font-weight: 600;">' . htmlspecialchars($fb['emotion'] ?? $fb['sentiment_score'] ?? 'Nötr') . '</td>';
                                    
                                    echo '<td style="padding: 0.8rem;">';
                                    if ($fb['auto_rejected']) {
                                        echo '<span class="badge" style="background: rgba(239, 68, 68, 0.12); color: #ef4444;">Oto-Red</span>';
                                    } else if ($fb['is_approved']) {
                                        echo '<span class="badge" style="background: rgba(16, 185, 129, 0.12); color: #10b981;">Oto-Onay</span>';
                                    } else {
                                        echo '<span class="badge" style="background: rgba(245, 158, 11, 0.12); color: #f59e0b;">Bekliyor</span>';
                                    }
                                    echo '</td>';
                                    
                                    echo '<td style="padding: 0.8rem; text-align: center;">';
                                    echo '<form method="POST" action="" onsubmit="return confirm(\'Bu yorumu kalıcı olarak silmek istediğinizden emin misiniz?\');" style="display: inline-block; margin: 0;">';
                                    echo '<input type="hidden" name="feedback_id" value="' . $fb['id'] . '">';
                                    echo '<button type="submit" name="delete_feedback" class="btn btn-outline btn-sm" style="border-color: var(--danger); color: var(--danger) !important; padding: 0.2rem 0.5rem; font-size: 0.75rem; border-radius: 4px; cursor: pointer; transition: all 0.2s;">';
                                    echo '<i class="fa-solid fa-trash"></i> Sil';
                                    echo '</button>';
                                    echo '</form>';
                                    echo '</td>';
                                    
                                    echo '</tr>';
                                }
                            } else {
                                echo '<tr><td colspan="7" style="padding: 1rem; text-align: center; color: var(--text-muted);">Kayıtlı yorum veya analiz bulunmuyor.</td></tr>';
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        // 1. Talep Durum Dağılımı Grafiği
        const ctxTickets = document.getElementById('ticketsChart').getContext('2d');
        new Chart(ctxTickets, {
            type: 'bar',
            data: {
                labels: ['Açık', 'İşlemde', 'Çözüldü', 'Kapalı'],
                datasets: [{
                    label: 'Talep Sayısı',
                    data: [
                        <?php echo $status_counts['open']; ?>,
                        <?php echo $status_counts['in_progress']; ?>,
                        <?php echo $status_counts['resolved']; ?>,
                        <?php echo $status_counts['closed']; ?>
                    ],
                    backgroundColor: [
                        'rgba(245, 158, 11, 0.6)',  // Açık (Orange/Yellow)
                        'rgba(59, 130, 246, 0.6)',  // İşlemde (Blue)
                        'rgba(16, 185, 129, 0.6)',  // Çözüldü (Green)
                        'rgba(107, 114, 128, 0.6)'  // Kapalı (Grey)
                    ],
                    borderColor: [
                        'rgba(245, 158, 11, 1)',
                        'rgba(59, 130, 246, 1)',
                        'rgba(16, 185, 129, 1)',
                        'rgba(107, 114, 128, 1)'
                    ],
                    borderWidth: 1.5,
                    borderRadius: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { precision: 0, color: '#4b5563' },
                        grid: { color: 'rgba(0,0,0,0.05)' }
                    },
                    x: {
                        ticks: { color: '#4b5563', font: { weight: 'bold' } },
                        grid: { display: false }
                    }
                },
                plugins: { legend: { display: false } }
            }
        });

        // 2. Departman Dağılımı Grafiği
        const ctxDept = document.getElementById('deptChart').getContext('2d');
        new Chart(ctxDept, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($dept_labels); ?>,
                datasets: [{
                    label: 'Yorum Sayısı',
                    data: <?php echo json_encode($dept_data); ?>,
                    backgroundColor: 'rgba(13, 148, 136, 0.6)',
                    borderColor: 'rgba(13, 148, 136, 1)',
                    borderWidth: 1.5,
                    borderRadius: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { precision: 0, color: '#4b5563' },
                        grid: { color: 'rgba(0,0,0,0.05)' }
                    },
                    x: {
                        ticks: { color: '#4b5563', font: { weight: 'bold' } },
                        grid: { display: false }
                    }
                },
                plugins: { legend: { display: false } }
            }
        });

        // 3. Halkın Duygu Durumu Grafiği (Doughnut)
        const ctxEmo = document.getElementById('emoChart').getContext('2d');
        new Chart(ctxEmo, {
            type: 'doughnut',
            data: {
                labels: <?php echo json_encode($emo_labels); ?>,
                datasets: [{
                    data: <?php echo json_encode($emo_data); ?>,
                    backgroundColor: [
                        'rgba(16, 185, 129, 0.7)', // Pozitif/Yeşil
                        'rgba(239, 68, 68, 0.7)',  // Negatif/Kırmızı
                        'rgba(245, 158, 11, 0.7)',  // Nötr/Turuncu
                        'rgba(168, 85, 247, 0.7)',  // Mor
                        'rgba(99, 102, 241, 0.7)',  // Çivit
                        'rgba(14, 165, 233, 0.7)'   // Mavi
                    ],
                    borderColor: '#ffffff',
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'right',
                        labels: { boxWidth: 12, color: '#4b5563', font: { size: 10 } }
                    }
                }
            }
        });
    </script>
</body>
</html>
