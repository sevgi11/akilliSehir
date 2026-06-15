<?php
/**
 * Vatandaş Paneli - Bildirim ve Konum Yönetimi
 * 
 * Bu sayfa vatandaşların konum kaydetmesini, yakınındaki bildirimleri
 * görüntülemesini ve konum bazlı bildirim yönetimi yapmasını sağlar.
 * Leaflet harita entegrasyonu ile konum seçimi desteklenir.
 */

// Shared header (config.php dahil edilir, session başlatılır)
require_once '../inc/header.php';

// --- Giriş kontrolü ---
require_login();
$user_id = $_SESSION['user_id'];

// --- Konum kaydetme (POST handler) ---
$success_msg = '';
$error_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Konum silme işlemi
    if (isset($_POST['delete_location'])) {
        $loc_id = (int)($_POST['location_id'] ?? 0);
        if ($loc_id > 0) {
            $stmt = $db->prepare("DELETE FROM user_locations WHERE id = ? AND user_id = ?");
            if ($stmt->execute([$loc_id, $user_id])) {
                $success_msg = 'Konum başarıyla silindi.';
            } else {
                $error_msg = 'Konum silinirken bir hata oluştu.';
            }
        }
    }
    // Yeni konum kaydetme işlemi
    elseif (isset($_POST['save_location'])) {
        $label     = trim($_POST['label'] ?? '');
        $latitude  = floatval($_POST['latitude'] ?? 0);
        $longitude = floatval($_POST['longitude'] ?? 0);
        $radius    = (int)($_POST['radius'] ?? 1000);

        // Doğrulama
        if (empty($label)) {
            $error_msg = 'Lütfen konum için bir etiket girin.';
        } elseif ($latitude == 0 || $longitude == 0) {
            $error_msg = 'Lütfen haritadan bir konum seçin.';
        } elseif ($radius < 500 || $radius > 5000) {
            $error_msg = 'Yarıçap 500m ile 5000m arasında olmalıdır.';
        } else {
            $stmt = $db->prepare("INSERT INTO user_locations (user_id, label, latitude, longitude, radius) VALUES (?, ?, ?, ?, ?)");
            if ($stmt->execute([$user_id, $label, $latitude, $longitude, $radius])) {
                $success_msg = 'Konum başarıyla kaydedildi!';
            } else {
                $error_msg = 'Konum kaydedilirken bir hata oluştu.';
            }
        }
    }
}

// Kullanıcının kayıtlı konumlarını getir
$stmt = $db->prepare("SELECT * FROM user_locations WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$user_id]);
$locations = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!-- Leaflet CSS -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />

<!-- Sayfa Başlığı -->
<div class="container" style="margin-top: 2rem; margin-bottom: 4rem;">

<div style="margin-bottom: 2rem;">
    <h1 style="color: var(--primary); display: flex; align-items: center; gap: 0.5rem; margin: 0;">
        <i class="fa-solid fa-bell"></i> Bildirimler ve Konum Yönetimi
    </h1>
    <p style="color: var(--text-muted); margin-top: 0.3rem; margin-bottom: 0;">
        Konumlarınızı kaydedin ve yakınınızdaki belediye bildirimlerini takip edin.
    </p>
</div>

<!-- Bildirimler (Alerts) -->
<?php if ($success_msg): ?>
    <div class="alert alert-success">
        <i class="fa-solid fa-circle-check"></i> <?php echo htmlspecialchars($success_msg); ?>
    </div>
<?php endif; ?>
<?php if ($error_msg): ?>
    <div class="alert alert-danger">
        <i class="fa-solid fa-triangle-exclamation"></i> <?php echo htmlspecialchars($error_msg); ?>
    </div>
<?php endif; ?>

<div class="grid-2">
    <!-- ====== Sol: Konumlarım Yönetimi ====== -->
    <div class="glass-card">
        <h2 style="color: var(--primary); margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.5rem;">
            <i class="fa-solid fa-map-location-dot"></i> Konumlarım
        </h2>

        <!-- Konum ekleme formu -->
        <form action="" method="POST" id="locationForm">
            <div class="form-group">
                <label for="label"><i class="fa-solid fa-tag"></i> Konum Etiketi</label>
                <input type="text" name="label" id="label" class="form-control" 
                       placeholder="Evim" required>
            </div>

            <!-- Harita ile konum seçimi -->
            <div class="form-group">
                <label><i class="fa-solid fa-map"></i> Haritadan Konum Seçin</label>
                <div id="map" style="height: 280px; border-radius: 8px; border: 1px solid var(--border-color); margin-top: 0.5rem;"></div>
                <small style="color: var(--text-muted); font-size: 0.8rem;">Haritaya tıklayarak konum belirleyin.</small>
            </div>

            <!-- Gizli lat/lng inputları -->
            <input type="hidden" name="latitude" id="latitude" value="">
            <input type="hidden" name="longitude" id="longitude" value="">

            <!-- Yarıçap slider -->
            <div class="form-group">
                <label for="radius"><i class="fa-solid fa-circle-dot"></i> Bildirim Yarıçapı: <span id="radiusValue">1000</span>m</label>
                <input type="range" name="radius" id="radius" min="500" max="5000" step="100" value="1000" 
                       style="width: 100%; cursor: pointer; accent-color: var(--primary);">
                <div style="display: flex; justify-content: space-between; font-size: 0.75rem; color: var(--text-muted);">
                    <span>500m</span>
                    <span>5000m</span>
                </div>
            </div>

            <button type="submit" name="save_location" class="btn btn-primary" style="width: 100%; padding: 0.8rem;">
                <i class="fa-solid fa-floppy-disk"></i> Konumu Kaydet
            </button>
        </form>

        <!-- Kayıtlı konumlar listesi -->
        <div style="margin-top: 2rem;">
            <h3 style="color: var(--text-main); font-size: 1rem; margin-bottom: 1rem; display: flex; align-items: center; gap: 0.4rem;">
                <i class="fa-solid fa-list"></i> Kayıtlı Konumlarım
            </h3>

            <?php if (count($locations) > 0): ?>
                <?php foreach ($locations as $loc): ?>
                    <div style="display: flex; justify-content: space-between; align-items: center; padding: 0.8rem 1rem; background: #f8fafc; border: 1px solid var(--border-color); border-radius: 8px; margin-bottom: 0.5rem;">
                        <div>
                            <strong style="color: var(--text-main); font-size: 0.92rem;">
                                <i class="fa-solid fa-location-dot" style="color: var(--primary);"></i>
                                <?php echo htmlspecialchars($loc['label']); ?>
                            </strong>
                            <div style="font-size: 0.78rem; color: var(--text-muted); margin-top: 0.2rem;">
                                <?php echo number_format($loc['latitude'], 4); ?>, <?php echo number_format($loc['longitude'], 4); ?> 
                                &middot; <?php echo (int)$loc['radius']; ?>m yarıçap
                            </div>
                        </div>
                        <form action="" method="POST" style="margin: 0;">
                            <input type="hidden" name="location_id" value="<?php echo (int)$loc['id']; ?>">
                            <button type="submit" name="delete_location" class="btn btn-danger btn-sm" 
                                    onclick="return confirm('Bu konumu silmek istediğinize emin misiniz?')"
                                    style="padding: 0.3rem 0.6rem; font-size: 0.8rem;">
                                <i class="fa-solid fa-trash"></i>
                            </button>
                        </form>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div style="text-align: center; padding: 1.5rem; color: var(--text-muted);">
                    <i class="fa-solid fa-map-pin" style="font-size: 2rem; color: var(--border-color); margin-bottom: 0.5rem; display: block;"></i>
                    <p style="font-size: 0.9rem; margin: 0;">Henüz kayıtlı konumunuz yok.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- ====== Sağ: Yakınımdaki Bildirimler ====== -->
    <div class="glass-card">
        <h2 style="color: var(--secondary); margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.5rem;">
            <i class="fa-solid fa-tower-broadcast"></i> Yakınımdaki Bildirimler
        </h2>

        <!-- Konum durumu göstergesi -->
        <div id="location-status" style="padding: 0.8rem 1rem; background: #fffbeb; border: 1px solid #fef3c7; border-radius: 8px; margin-bottom: 1rem; font-size: 0.9rem;">
            <i class="fa-solid fa-spinner fa-spin" style="color: #f59e0b;"></i> 
            <span>Konumunuz belirleniyor...</span>
        </div>

        <!-- Genel bildirimler bölümü -->
        <div id="general-notifications" style="margin-bottom: 1.5rem;">
            <h3 style="font-size: 0.95rem; color: var(--text-main); margin-bottom: 0.8rem; display: flex; align-items: center; gap: 0.4rem;">
                <i class="fa-solid fa-globe" style="color: var(--primary);"></i> Genel Bildirimler
            </h3>
            <div id="general-list">
                <p style="color: var(--text-muted); font-size: 0.85rem;"><i class="fa-solid fa-spinner fa-spin"></i> Yükleniyor...</p>
            </div>
        </div>

        <!-- Yakınımdaki bildirimler bölümü -->
        <div id="nearby-notifications">
            <h3 style="font-size: 0.95rem; color: var(--text-main); margin-bottom: 0.8rem; display: flex; align-items: center; gap: 0.4rem;">
                <i class="fa-solid fa-location-crosshairs" style="color: var(--success);"></i> Yakınımdaki Bildirimler
            </h3>
            <div id="nearby-list">
                <p style="color: var(--text-muted); font-size: 0.85rem;"><i class="fa-solid fa-spinner fa-spin"></i> Yükleniyor...</p>
            </div>
        </div>
    </div>
</div>

</div>

<!-- Leaflet JS -->
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<script>
// ====== Harita Başlatma ======
var map = L.map('map').setView([36.5868, 36.1750], 13);
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '&copy; OpenStreetMap',
    maxZoom: 19
}).addTo(map);

var marker = null;
var circle = null;

// Harita tıklama olayı
map.on('click', function(e) {
    var lat = e.latlng.lat;
    var lng = e.latlng.lng;

    // Gizli inputlara koordinatları yaz
    document.getElementById('latitude').value = lat.toFixed(6);
    document.getElementById('longitude').value = lng.toFixed(6);

    // Mevcut marker ve çemberi kaldır
    if (marker) map.removeLayer(marker);
    if (circle) map.removeLayer(circle);

    // Yeni marker ve yarıçap çemberi ekle
    var radius = parseInt(document.getElementById('radius').value);
    marker = L.marker([lat, lng]).addTo(map);
    circle = L.circle([lat, lng], { radius: radius, color: '#1a56db', fillOpacity: 0.1 }).addTo(map);
});

// Yarıçap slider değişimi
document.getElementById('radius').addEventListener('input', function() {
    document.getElementById('radiusValue').textContent = this.value;
    // Eğer çember varsa güncelle
    if (circle) {
        circle.setRadius(parseInt(this.value));
    }
});

// ====== Bildirim Yükleme Fonksiyonları ======

// Bildirim kartı HTML oluşturucu
function createNotificationCard(n) {
    var distHtml = '';
    if (n.distance !== undefined && n.distance !== null) {
        var dist = n.distance < 1 ? (Math.round(n.distance * 1000) + 'm') : (n.distance.toFixed(1) + 'km');
        distHtml = '<span style="background: rgba(16,163,127,0.1); color: var(--success); padding: 0.2rem 0.5rem; border-radius: 4px; font-size: 0.75rem; font-weight: 600;"><i class="fa-solid fa-route"></i> ' + dist + '</span>';
    }
    var dateStr = n.created_at ? new Date(n.created_at).toLocaleDateString('tr-TR', { day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit' }) : '';
    
    return '<div style="padding: 0.8rem 1rem; background: #f8fafc; border: 1px solid var(--border-color); border-radius: 8px; margin-bottom: 0.6rem;">' +
        '<div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 0.5rem; margin-bottom: 0.4rem;">' +
            '<strong style="color: var(--text-main); font-size: 0.9rem;">' + (n.title || 'Bildirim') + '</strong>' +
            distHtml +
        '</div>' +
        '<p style="color: var(--text-muted); font-size: 0.85rem; margin: 0 0 0.4rem 0; line-height: 1.5;">' + (n.message || '') + '</p>' +
        '<span style="font-size: 0.75rem; color: var(--text-muted);"><i class="fa-regular fa-calendar"></i> ' + dateStr + '</span>' +
    '</div>';
}

// Bildirimleri yükle
function loadNotifications(lat, lng) {
    var url = '/akilliSehir/inc/ajax_notifications.php?lat=' + lat + '&lng=' + lng;
    fetch(url)
        .then(function(r) { return r.json(); })
        .then(function(data) {
            // Genel bildirimler
            var generalDiv = document.getElementById('general-list');
            if (data.general && data.general.length > 0) {
                generalDiv.innerHTML = '';
                data.general.forEach(function(n) {
                    generalDiv.innerHTML += createNotificationCard(n);
                });
            } else {
                generalDiv.innerHTML = '<p style="color: var(--text-muted); font-size: 0.85rem; text-align: center;"><i class="fa-solid fa-bell-slash"></i> Genel bildirim bulunamadı.</p>';
            }

            // Yakınımdaki bildirimler
            var nearbyDiv = document.getElementById('nearby-list');
            if (data.nearby && data.nearby.length > 0) {
                nearbyDiv.innerHTML = '';
                data.nearby.forEach(function(n) {
                    nearbyDiv.innerHTML += createNotificationCard(n);
                });
            } else {
                nearbyDiv.innerHTML = '<p style="color: var(--text-muted); font-size: 0.85rem; text-align: center;"><i class="fa-solid fa-bell-slash"></i> Yakınızda bildirim bulunamadı.</p>';
            }
        })
        .catch(function(err) {
            console.error('Bildirim yükleme hatası:', err);
            document.getElementById('general-list').innerHTML = '<p style="color: var(--danger); font-size: 0.85rem;"><i class="fa-solid fa-circle-xmark"></i> Bildirimler yüklenirken hata oluştu.</p>';
            document.getElementById('nearby-list').innerHTML = '';
        });
}

// Kayıtlı konumların bildirimlerini yükle (geolocation başarısız olursa)
function loadSavedLocationNotifications() {
    var savedLocations = <?php echo json_encode($locations); ?>;
    var statusDiv = document.getElementById('location-status');
    
    if (savedLocations.length > 0) {
        statusDiv.innerHTML = '<i class="fa-solid fa-bookmark" style="color: var(--primary);"></i> <span>Kayıtlı konumlarınız üzerinden bildirimler gösteriliyor.</span>';
        statusDiv.style.background = '#eff6ff';
        statusDiv.style.borderColor = '#bfdbfe';
        // İlk kayıtlı konumun koordinatlarını kullan
        loadNotifications(savedLocations[0].latitude, savedLocations[0].longitude);
    } else {
        statusDiv.innerHTML = '<i class="fa-solid fa-triangle-exclamation" style="color: var(--warning);"></i> <span>Konum belirlenemedi ve kayıtlı konumunuz yok. Lütfen bir konum kaydedin veya konum izni verin.</span>';
        statusDiv.style.background = '#fef2f2';
        statusDiv.style.borderColor = '#fecaca';
        document.getElementById('general-list').innerHTML = '<p style="color: var(--text-muted); font-size: 0.85rem; text-align: center;"><i class="fa-solid fa-location-crosshairs"></i> Konum izni verin veya bir konum kaydedin.</p>';
        document.getElementById('nearby-list').innerHTML = '';
    }
}

// ====== HTML5 Geolocation ile konum al ======
if (navigator.geolocation) {
    navigator.geolocation.getCurrentPosition(
        function(position) {
            var lat = position.coords.latitude;
            var lng = position.coords.longitude;
            var statusDiv = document.getElementById('location-status');
            statusDiv.innerHTML = '<i class="fa-solid fa-location-crosshairs" style="color: var(--success);"></i> <span>Konumunuz başarıyla belirlendi.</span>';
            statusDiv.style.background = '#f0fdf4';
            statusDiv.style.borderColor = '#bbf7d0';
            loadNotifications(lat, lng);
        },
        function(error) {
            // Konum izni reddedildi veya hata oluştu
            console.warn('Geolocation hatası:', error.message);
            loadSavedLocationNotifications();
        },
        { enableHighAccuracy: true, timeout: 10000, maximumAge: 300000 }
    );
} else {
    // Tarayıcı desteklemiyor
    loadSavedLocationNotifications();
}
</script>

<?php require_once '../inc/footer.php'; ?>
