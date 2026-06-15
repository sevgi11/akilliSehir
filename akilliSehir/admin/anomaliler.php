<?php
/**
 * Yönetim Paneli - Güvenlik ve Anomali Tespiti Paneli
 * 
 * Bu sayfa sistem güvenliğini izlemek için anomali loglarını, istatistikleri,
 * Chart.js ile aktivite tipi dağılım grafiğini ve detaylı log tablosunu
 * tek bir panelde sunar. Yöneticiler şüpheli aktiviteleri inceleyip
 * güvenli veya yasaklı olarak işaretleyebilir.
 */

session_start();
if(!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../giris.php");
    exit;
}
require_once '../inc/config.php';

$success_msg = '';
$error_msg = '';

// --- POST İşlemleri: Durum Güncelleme ---
if($_SERVER['REQUEST_METHOD'] === 'POST') {

    if(isset($_POST['update_status'])) {
        $anomaly_id = (int)$_POST['anomaly_id'];
        $new_status = $_POST['new_status'];

        // Güvenli durum değerleri kontrol et
        $allowed_statuses = ['guvenli', 'yasaklandi', 'incelemede'];
        if(in_array($new_status, $allowed_statuses)) {
            $stmt = $db->prepare("UPDATE anomaly_logs SET status = ? WHERE id = ?");
            if($stmt->execute([$new_status, $anomaly_id])) {
                $status_labels = ['guvenli' => 'Güvenli', 'yasaklandi' => 'Yasaklandı', 'incelemede' => 'İncelemede'];
                $success_msg = "Anomali #" . $anomaly_id . " durumu '" . $status_labels[$new_status] . "' olarak güncellendi.";
            } else {
                $error_msg = "Durum güncellenirken bir hata oluştu.";
            }
        } else {
            $error_msg = "Geçersiz durum değeri.";
        }
    }
}

// --- İstatistik Verileri ---
$total_anomalies = $db->query("SELECT COUNT(*) FROM anomaly_logs")->fetchColumn();
$last_24h = $db->query("SELECT COUNT(*) FROM anomaly_logs WHERE created_at > NOW() - INTERVAL 1 DAY")->fetchColumn();
$pending_review = $db->query("SELECT COUNT(*) FROM anomaly_logs WHERE status = 'incelemede'")->fetchColumn();
$banned_count = $db->query("SELECT COUNT(*) FROM anomaly_logs WHERE status = 'yasaklandi'")->fetchColumn();

// Aktivite tipi dağılımı (Chart.js için)
$activity_stats = $db->query("SELECT activity_type, COUNT(*) as count FROM anomaly_logs GROUP BY activity_type")->fetchAll(PDO::FETCH_ASSOC);
$chart_labels = [];
$chart_data = [];
foreach($activity_stats as $stat) {
    $chart_labels[] = $stat['activity_type'] ?: 'Bilinmiyor';
    $chart_data[] = (int)$stat['count'];
}

// Anomali logları (son 50 kayıt)
$logs = $db->query("SELECT a.*, u.name as user_name FROM anomaly_logs a LEFT JOIN users u ON a.user_id = u.id ORDER BY a.created_at DESC LIMIT 50")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Yönetim - Güvenlik ve Anomali Tespiti</title>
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
        .anomaly-table th, .anomaly-table td {
            padding: 0.7rem 0.8rem;
            border-bottom: 1px solid var(--border-color);
            text-align: left;
            font-size: 0.85rem;
        }
        .anomaly-table thead tr {
            border-bottom: 2px solid var(--border-color);
            font-size: 0.82rem;
            color: var(--text-muted);
        }
        .badge {
            padding: 0.25rem 0.6rem;
            border-radius: 99px;
            font-size: 0.73rem;
            font-weight: bold;
            white-space: nowrap;
        }
        .badge-incelemede {
            background: rgba(245, 158, 11, 0.15);
            color: #f59e0b;
        }
        .badge-yasaklandi {
            background: rgba(220, 38, 38, 0.12);
            color: #dc2626;
        }
        .badge-guvenli {
            background: rgba(22, 163, 74, 0.12);
            color: #16a34a;
        }
        .score-low { color: #16a34a; font-weight: bold; }
        .score-mid { color: #f59e0b; font-weight: bold; }
        .score-high { color: #dc2626; font-weight: bold; }
        .action-btn {
            padding: 0.25rem 0.5rem;
            font-size: 0.75rem;
            border-radius: 4px;
            cursor: pointer;
            border: 1px solid;
            font-weight: 600;
            transition: all 0.2s;
        }
        .action-btn:hover {
            opacity: 0.85;
        }
        .btn-safe {
            background: rgba(22, 163, 74, 0.1);
            border-color: #16a34a;
            color: #16a34a;
        }
        .btn-ban {
            background: rgba(220, 38, 38, 0.1);
            border-color: #dc2626;
            color: #dc2626;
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
            <a href="index.php">Özet</a>
            <a href="duyurular.php">Duyurular</a>
            <a href="yorumlar.php">Yorumlar</a>
            <a href="talepler.php">Talepler</a>
            <a href="bildirimler.php">Bildirimler</a>
            <a href="anomaliler.php" style="color: var(--primary);">Güvenlik</a>
            <a href="../cikis.php" class="btn btn-outline" style="padding: 0.4rem 1rem;">Çıkış Yap</a>
        </div>
    </nav>

    <div class="container" style="margin-top: 2rem; margin-bottom: 4rem;">
        <h1 style="margin-bottom: 0.3rem;"><i class="fa-solid fa-shield-halved"></i> Güvenlik ve Anomali Tespiti Paneli</h1>
        <p style="color: var(--text-muted); margin-bottom: 2rem;">Sistem güvenliğini izleyin, şüpheli aktiviteleri inceleyin ve gerekli aksiyonları alın.</p>

        <!-- Başarı / Hata Mesajları -->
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

        <!-- 4'lü İstatistik Kartları -->
        <div class="dashboard-grid-4">
            <div class="stat-card" style="border-left: 5px solid var(--danger);">
                <div>
                    <span style="font-size: 0.9rem; color: var(--text-muted); font-weight: 500;">Toplam Anomali</span>
                    <h3 style="font-size: 2rem; color: var(--text-main); margin-top: 0.3rem;"><?php echo $total_anomalies; ?></h3>
                </div>
                <div class="stat-icon" style="background: rgba(220, 38, 38, 0.1); color: var(--danger);">
                    <i class="fa-solid fa-bug"></i>
                </div>
            </div>

            <div class="stat-card" style="border-left: 5px solid #f59e0b;">
                <div>
                    <span style="font-size: 0.9rem; color: var(--text-muted); font-weight: 500;">Son 24 Saat</span>
                    <h3 style="font-size: 2rem; color: var(--text-main); margin-top: 0.3rem;"><?php echo $last_24h; ?></h3>
                </div>
                <div class="stat-icon" style="background: rgba(245, 158, 11, 0.1); color: #f59e0b;">
                    <i class="fa-solid fa-clock"></i>
                </div>
            </div>

            <div class="stat-card" style="border-left: 5px solid var(--primary);">
                <div>
                    <span style="font-size: 0.9rem; color: var(--text-muted); font-weight: 500;">İnceleme Bekleyen</span>
                    <h3 style="font-size: 2rem; color: var(--text-main); margin-top: 0.3rem;"><?php echo $pending_review; ?></h3>
                </div>
                <div class="stat-icon" style="background: rgba(26, 86, 219, 0.1); color: var(--primary);">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </div>
            </div>

            <div class="stat-card" style="border-left: 5px solid #475569;">
                <div>
                    <span style="font-size: 0.9rem; color: var(--text-muted); font-weight: 500;">Yasaklanan</span>
                    <h3 style="font-size: 2rem; color: var(--text-main); margin-top: 0.3rem;"><?php echo $banned_count; ?></h3>
                </div>
                <div class="stat-icon" style="background: rgba(71, 85, 105, 0.1); color: #475569;">
                    <i class="fa-solid fa-ban"></i>
                </div>
            </div>
        </div>

        <!-- Chart.js Grafiği -->
        <div class="glass-card" style="padding: 1.5rem; margin-bottom: 2.5rem;">
            <h2 style="color: var(--primary); margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.5rem; border-bottom: 1px solid var(--border-color); padding-bottom: 0.5rem;">
                <i class="fa-solid fa-chart-pie"></i> Anomali Türü Dağılımı
            </h2>
            <div style="display: flex; justify-content: center; align-items: center;">
                <div style="position: relative; width: 400px; height: 300px;">
                    <canvas id="anomalyChart"></canvas>
                </div>
            </div>
            <?php if(empty($chart_labels)): ?>
                <p style="text-align: center; color: var(--text-muted); margin-top: 1rem;">Henüz grafik için yeterli veri bulunmuyor.</p>
            <?php endif; ?>
        </div>

        <!-- Anomali Logları Tablosu -->
        <div class="glass-card" style="padding: 1.5rem; overflow-x: auto;">
            <h2 style="color: var(--primary); margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.5rem; border-bottom: 1px solid var(--border-color); padding-bottom: 0.5rem;">
                <i class="fa-solid fa-list-check"></i> Anomali Logları (Son 50 Kayıt)
            </h2>

            <table class="anomaly-table" style="width: 100%; border-collapse: collapse; min-width: 1000px;">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Kullanıcı</th>
                        <th>IP Adresi</th>
                        <th>İşlem Tipi</th>
                        <th>Skor</th>
                        <th>Neden</th>
                        <th>Durum</th>
                        <th>Tarih</th>
                        <th style="text-align: center;">İşlemler</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(count($logs) > 0): ?>
                        <?php foreach($logs as $log): ?>
                            <tr>
                                <td style="font-weight: 600; color: var(--text-muted);">#<?php echo $log['id']; ?></td>
                                <td>
                                    <?php if(!empty($log['user_name'])): ?>
                                        <span style="font-weight: 600; color: var(--text-main);"><?php echo htmlspecialchars($log['user_name']); ?></span>
                                    <?php else: ?>
                                        <span style="color: var(--text-muted); font-style: italic;">Misafir</span>
                                    <?php endif; ?>
                                </td>
                                <td style="font-family: monospace; font-size: 0.82rem;">
                                    <?php echo htmlspecialchars($log['ip_address'] ?? '—'); ?>
                                </td>
                                <td>
                                    <span style="background: rgba(59, 130, 246, 0.08); color: #3b82f6; padding: 0.2rem 0.5rem; border-radius: 4px; font-size: 0.78rem; font-weight: 600;">
                                        <?php echo htmlspecialchars($log['activity_type'] ?? 'Bilinmiyor'); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php
                                        $score = (float)($log['score'] ?? 0);
                                        $score_class = 'score-low';
                                        if($score >= 0.8) $score_class = 'score-high';
                                        elseif($score >= 0.5) $score_class = 'score-mid';
                                    ?>
                                    <span class="<?php echo $score_class; ?>"><?php echo number_format($score, 2); ?></span>
                                </td>
                                <td style="color: var(--text-muted); max-width: 200px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                    <?php echo htmlspecialchars($log['reason'] ?? '—'); ?>
                                </td>
                                <td>
                                    <?php
                                        $status = $log['status'] ?? 'incelemede';
                                        $badge_class = 'badge-incelemede';
                                        $status_label = 'İncelemede';
                                        if($status === 'yasaklandi') {
                                            $badge_class = 'badge-yasaklandi';
                                            $status_label = 'Yasaklandı';
                                        } elseif($status === 'guvenli') {
                                            $badge_class = 'badge-guvenli';
                                            $status_label = 'Güvenli';
                                        }
                                    ?>
                                    <span class="badge <?php echo $badge_class; ?>"><?php echo $status_label; ?></span>
                                </td>
                                <td style="font-size: 0.8rem; color: var(--text-muted); white-space: nowrap;">
                                    <?php echo date('d.m.Y H:i', strtotime($log['created_at'])); ?>
                                </td>
                                <td style="text-align: center; white-space: nowrap;">
                                    <?php if($status !== 'guvenli'): ?>
                                        <form action="" method="POST" style="display: inline;">
                                            <input type="hidden" name="anomaly_id" value="<?php echo $log['id']; ?>">
                                            <input type="hidden" name="new_status" value="guvenli">
                                            <button type="submit" name="update_status" class="action-btn btn-safe" title="Güvenli olarak işaretle">
                                                <i class="fa-solid fa-check"></i> Güvenli
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                    <?php if($status !== 'yasaklandi'): ?>
                                        <form action="" method="POST" style="display: inline;" onsubmit="return confirm('Bu aktiviteyi yasaklamak istediğinizden emin misiniz?');">
                                            <input type="hidden" name="anomaly_id" value="<?php echo $log['id']; ?>">
                                            <input type="hidden" name="new_status" value="yasaklandi">
                                            <button type="submit" name="update_status" class="action-btn btn-ban" title="Yasakla">
                                                <i class="fa-solid fa-ban"></i> Yasakla
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" style="text-align: center; color: var(--text-muted); padding: 2rem;">
                                <i class="fa-solid fa-shield-check" style="font-size: 1.5rem; opacity: 0.3; display: block; margin-bottom: 0.5rem;"></i>
                                Henüz kayıtlı anomali bulunmuyor. Sistem güvende!
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </div>

    <script>
        // Anomali Türü Dağılımı - Doughnut Grafiği
        const chartLabels = <?php echo json_encode($chart_labels); ?>;
        const chartData = <?php echo json_encode($chart_data); ?>;

        if(chartLabels.length > 0) {
            const ctx = document.getElementById('anomalyChart').getContext('2d');
            new Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels: chartLabels,
                    datasets: [{
                        data: chartData,
                        backgroundColor: [
                            '#f59e0b',
                            '#ef4444',
                            '#3b82f6',
                            '#10b981',
                            '#8b5cf6',
                            '#ec4899',
                            '#06b6d4',
                            '#f97316'
                        ],
                        borderColor: '#ffffff',
                        borderWidth: 3,
                        hoverOffset: 8
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'right',
                            labels: {
                                boxWidth: 14,
                                color: '#4b5563',
                                font: { size: 12, family: 'Inter' },
                                padding: 15
                            }
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                    const percentage = ((context.parsed / total) * 100).toFixed(1);
                                    return context.label + ': ' + context.parsed + ' (%' + percentage + ')';
                                }
                            }
                        }
                    }
                }
            });
        }
    </script>
</body>
</html>
