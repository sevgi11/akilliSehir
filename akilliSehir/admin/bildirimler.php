<?php
/**
 * Yönetim Paneli - Lokasyon Bazlı Bildirim Yönetimi
 * 
 * Bu sayfa yöneticilerin Leaflet.js haritası üzerinden lokasyon bazlı bildirimler
 * oluşturmasını, tüm şehir genelinde veya belirli bir yarıçaptaki bölgeye bildirim
 * göndermesini ve mevcut bildirimleri yönetmesini sağlar.
 */

session_start();
if(!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../giris.php");
    exit;
}
require_once '../inc/config.php';

$success_msg = '';
$error_msg = '';

// --- POST İşlemleri ---
if($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Bildirim oluşturma
    if(isset($_POST['create_notification'])) {
        $title = trim($_POST['title'] ?? '');
        $message = trim($_POST['message'] ?? '');
        $target_type = $_POST['target_type'] ?? 'all';
        $latitude = !empty($_POST['latitude']) ? (float)$_POST['latitude'] : null;
        $longitude = !empty($_POST['longitude']) ? (float)$_POST['longitude'] : null;
        $radius = !empty($_POST['radius']) ? (int)$_POST['radius'] : 1000;

        if(empty($title) || empty($message)) {
            $error_msg = "Başlık ve mesaj alanları zorunludur.";
        } elseif($target_type === 'location' && (empty($latitude) || empty($longitude))) {
            $error_msg = "Lokasyon bazlı bildirim için haritadan bir konum seçmelisiniz.";
        } else {
            // Tüm şehir ise konum bilgisi null olacak
            if($target_type === 'all') {
                $latitude = null;
                $longitude = null;
                $radius = null;
            }

            $stmt = $db->prepare("INSERT INTO notifications (title, message, latitude, longitude, radius, is_active, created_by) VALUES (?, ?, ?, ?, ?, 1, ?)");
            if($stmt->execute([$title, $message, $latitude, $longitude, $radius, $_SESSION['user_id']])) {
                $success_msg = "Bildirim başarıyla oluşturuldu ve yayınlandı!";
            } else {
                $error_msg = "Bildirim oluşturulurken bir hata oluştu.";
            }
        }
    }

    // Bildirim silme
    if(isset($_POST['delete_notification'])) {
        $delete_id = (int)$_POST['delete_id'];
        $stmt = $db->prepare("DELETE FROM notifications WHERE id = ?");
        if($stmt->execute([$delete_id])) {
            $success_msg = "Bildirim başarıyla silindi.";
        } else {
            $error_msg = "Bildirim silinirken bir hata oluştu.";
        }
    }
}

// Mevcut bildirimleri çek
$notifications = $db->query("SELECT * FROM notifications ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Yönetim - Lokasyon Bazlı Bildirim Yönetimi</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <style>
        #map {
            height: 400px;
            width: 100%;
            border-radius: 8px;
            border: 2px solid var(--border-color);
            z-index: 1;
        }
        .notification-table th, .notification-table td {
            padding: 0.8rem 1rem;
            border-bottom: 1px solid var(--border-color);
            text-align: left;
            font-size: 0.88rem;
        }
        .notification-table thead tr {
            border-bottom: 2px solid var(--border-color);
            font-size: 0.85rem;
            color: var(--text-muted);
        }
        .badge-type {
            padding: 0.25rem 0.6rem;
            border-radius: 99px;
            font-size: 0.75rem;
            font-weight: bold;
        }
        .badge-genel {
            background: rgba(22, 163, 74, 0.12);
            color: #16a34a;
        }
        .badge-lokasyon {
            background: rgba(26, 86, 219, 0.12);
            color: #1a56db;
        }
        .map-section {
            transition: all 0.3s ease;
        }
        .target-radio-group {
            display: flex;
            gap: 1.5rem;
            margin-top: 0.5rem;
        }
        .target-radio-group label {
            display: flex;
            align-items: center;
            gap: 0.4rem;
            cursor: pointer;
            font-weight: 500;
            font-size: 0.9rem;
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
            <a href="bildirimler.php" style="color: var(--primary);">Bildirimler</a>
            <a href="anomaliler.php">Güvenlik</a>
            <a href="../cikis.php" class="btn btn-outline" style="padding: 0.4rem 1rem;">Çıkış Yap</a>
        </div>
    </nav>

    <div class="container" style="margin-top: 2rem; margin-bottom: 4rem;">
        <h1 style="margin-bottom: 0.3rem;"><i class="fa-solid fa-bell"></i> Lokasyon Bazlı Bildirim Yönetimi</h1>
        <p style="color: var(--text-muted); margin-bottom: 2rem;">Tüm şehir genelinde veya harita üzerinden belirlediğiniz bir lokasyona özel bildirimler oluşturun.</p>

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

        <!-- Bildirim Oluşturma Formu ve Harita -->
        <div class="grid-2" style="align-items: flex-start; gap: 2rem;">

            <!-- Sol: Form -->
            <div class="glass-card">
                <h2 style="color: var(--primary); margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.5rem;">
                    <i class="fa-solid fa-paper-plane"></i> Bildirim Oluştur
                </h2>

                <form action="" method="POST" id="notificationForm">
                    <div class="form-group">
                        <label for="title">Başlık</label>
                        <input type="text" name="title" id="title" class="form-control" placeholder="Bildirim başlığını girin" required>
                    </div>

                    <div class="form-group">
                        <label for="message">Mesaj</label>
                        <textarea name="message" id="message" class="form-control" rows="4" placeholder="Bildirim mesajını yazın..." required></textarea>
                    </div>

                    <div class="form-group">
                        <label>Hedefleme Türü</label>
                        <div class="target-radio-group">
                            <label>
                                <input type="radio" name="target_type" value="all" checked onchange="toggleMapSection()">
                                <i class="fa-solid fa-globe" style="color: var(--success);"></i> Tüm Şehir
                            </label>
                            <label>
                                <input type="radio" name="target_type" value="location" onchange="toggleMapSection()">
                                <i class="fa-solid fa-map-marker-alt" style="color: var(--primary);"></i> Lokasyon Bazlı
                            </label>
                        </div>
                    </div>

                    <!-- Lokasyon ayarları (varsayılan gizli) -->
                    <div id="locationSettings" style="display: none;">
                        <div class="form-group">
                            <label for="radius"><i class="fa-solid fa-arrows-left-right"></i> Yarıçap (metre)</label>
                            <input type="number" name="radius" id="radius" class="form-control" value="1000" min="100" max="50000" step="100">
                        </div>
                        <p style="font-size: 0.82rem; color: var(--text-muted); margin-bottom: 0.5rem;">
                            <i class="fa-solid fa-info-circle"></i> Haritada bir noktaya tıklayarak bildirim merkezini belirleyin.
                        </p>
                    </div>

                    <input type="hidden" name="latitude" id="latitude" value="">
                    <input type="hidden" name="longitude" id="longitude" value="">

                    <button type="submit" name="create_notification" class="btn btn-primary" style="width: 100%; margin-top: 0.5rem;">
                        <i class="fa-solid fa-bell"></i> Bildirimi Yayınla
                    </button>
                </form>
            </div>

            <!-- Sağ: Leaflet Harita -->
            <div class="glass-card">
                <h2 style="color: var(--secondary); margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.5rem;">
                    <i class="fa-solid fa-map-location-dot"></i> Hedef Bölge Haritası
                </h2>
                <div id="map"></div>
                <div id="mapInfo" style="margin-top: 0.8rem; font-size: 0.85rem; color: var(--text-muted); text-align: center;">
                    <i class="fa-solid fa-hand-pointer"></i> Haritaya tıklayarak bildirim konumunu seçin
                </div>
            </div>

        </div>

        <!-- Mevcut Bildirimler Listesi -->
        <div class="glass-card" style="margin-top: 3rem; overflow-x: auto; padding: 2rem;">
            <h2 style="color: var(--primary); margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.5rem;">
                <i class="fa-solid fa-list-ul"></i> Mevcut Bildirimler
            </h2>

            <table class="notification-table" style="width: 100%; border-collapse: collapse; min-width: 700px;">
                <thead>
                    <tr>
                        <th>Başlık</th>
                        <th>Mesaj</th>
                        <th>Tür</th>
                        <th>Yarıçap</th>
                        <th>Tarih</th>
                        <th style="text-align: center;">İşlem</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(count($notifications) > 0): ?>
                        <?php foreach($notifications as $notif): ?>
                            <tr>
                                <td style="font-weight: 600; color: var(--primary);">
                                    <?php echo htmlspecialchars($notif['title']); ?>
                                </td>
                                <td style="color: var(--text-muted);">
                                    <?php
                                        $msg = $notif['message'];
                                        echo htmlspecialchars(mb_strlen($msg, 'UTF-8') > 80 ? mb_substr($msg, 0, 80, 'UTF-8') . '...' : $msg);
                                    ?>
                                </td>
                                <td>
                                    <?php if(!empty($notif['latitude']) && !empty($notif['longitude'])): ?>
                                        <span class="badge-type badge-lokasyon"><i class="fa-solid fa-map-pin"></i> Lokasyon Bazlı</span>
                                    <?php else: ?>
                                        <span class="badge-type badge-genel"><i class="fa-solid fa-globe"></i> Genel</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if(!empty($notif['radius'])): ?>
                                        <span style="font-weight: 600;"><?php echo number_format($notif['radius']); ?> m</span>
                                    <?php else: ?>
                                        <span style="color: var(--text-muted);">—</span>
                                    <?php endif; ?>
                                </td>
                                <td style="font-size: 0.82rem; color: var(--text-muted);">
                                    <?php echo date('d.m.Y H:i', strtotime($notif['created_at'])); ?>
                                </td>
                                <td style="text-align: center;">
                                    <form action="" method="POST" onsubmit="return confirm('Bu bildirimi silmek istediğinizden emin misiniz?');" style="display: inline;">
                                        <input type="hidden" name="delete_id" value="<?php echo $notif['id']; ?>">
                                        <button type="submit" name="delete_notification" class="btn btn-outline" style="border-color: var(--danger); color: var(--danger) !important; padding: 0.3rem 0.6rem; font-size: 0.8rem; border-radius: 4px;">
                                            <i class="fa-solid fa-trash"></i> Sil
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" style="text-align: center; color: var(--text-muted); padding: 2rem;">
                                <i class="fa-solid fa-bell-slash" style="font-size: 1.5rem; opacity: 0.3; display: block; margin-bottom: 0.5rem;"></i>
                                Henüz oluşturulmuş bildirim bulunmuyor.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </div>

    <!-- Leaflet.js -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        // İskenderun merkez koordinatları
        const iskenderunCenter = [36.5868, 36.1750];
        let map, marker, circle;

        // Haritayı başlat
        map = L.map('map').setView(iskenderunCenter, 13);

        // OpenStreetMap katmanı
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
            maxZoom: 19
        }).addTo(map);

        // Haritaya tıklama olayı
        map.on('click', function(e) {
            const lat = e.latlng.lat;
            const lng = e.latlng.lng;
            const radius = parseInt(document.getElementById('radius').value) || 1000;

            // Gizli input'ları güncelle
            document.getElementById('latitude').value = lat.toFixed(6);
            document.getElementById('longitude').value = lng.toFixed(6);

            // Önceki marker ve daire varsa kaldır
            if(marker) map.removeLayer(marker);
            if(circle) map.removeLayer(circle);

            // Yeni marker ekle
            marker = L.marker([lat, lng]).addTo(map)
                .bindPopup('<strong>Bildirim Merkezi</strong><br>Enlem: ' + lat.toFixed(4) + '<br>Boylam: ' + lng.toFixed(4))
                .openPopup();

            // Yarıçap dairesi çiz
            circle = L.circle([lat, lng], {
                color: '#1a56db',
                fillColor: '#1a56db',
                fillOpacity: 0.15,
                radius: radius,
                weight: 2
            }).addTo(map);

            // Bilgi mesajını güncelle
            document.getElementById('mapInfo').innerHTML =
                '<i class="fa-solid fa-check-circle" style="color: var(--success);"></i> ' +
                'Konum seçildi: <strong>' + lat.toFixed(4) + ', ' + lng.toFixed(4) + '</strong> — Yarıçap: <strong>' + radius + ' m</strong>';

            // Otomatik olarak lokasyon bazlı moda geç
            document.querySelector('input[name="target_type"][value="location"]').checked = true;
            toggleMapSection();
        });

        // Yarıçap değiştiğinde dairreyi güncelle
        document.getElementById('radius').addEventListener('input', function() {
            if(circle && marker) {
                const newRadius = parseInt(this.value) || 1000;
                const lat = parseFloat(document.getElementById('latitude').value);
                const lng = parseFloat(document.getElementById('longitude').value);

                map.removeLayer(circle);
                circle = L.circle([lat, lng], {
                    color: '#1a56db',
                    fillColor: '#1a56db',
                    fillOpacity: 0.15,
                    radius: newRadius,
                    weight: 2
                }).addTo(map);

                document.getElementById('mapInfo').innerHTML =
                    '<i class="fa-solid fa-check-circle" style="color: var(--success);"></i> ' +
                    'Konum seçildi: <strong>' + lat.toFixed(4) + ', ' + lng.toFixed(4) + '</strong> — Yarıçap: <strong>' + newRadius + ' m</strong>';
            }
        });

        // Hedefleme türü değiştirme
        function toggleMapSection() {
            const locationType = document.querySelector('input[name="target_type"]:checked').value;
            const locationSettings = document.getElementById('locationSettings');

            if(locationType === 'location') {
                locationSettings.style.display = 'block';
            } else {
                locationSettings.style.display = 'none';
            }
        }
    </script>
</body>
</html>
