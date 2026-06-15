<?php
/**
 * AJAX Konum Tabanlı Bildirim Endpoint'i
 * 
 * İki mod destekler:
 * 1. GET ?lat=36.58&lng=36.17 → Koordinata yakın bildirimleri getir (Haversine formülü)
 * 2. Oturum açmış kullanıcı → Kayıtlı konumlarına yakın bildirimleri getir
 * 
 * Ayrıca her zaman genel (tüm şehir) bildirimlerini de ekler.
 * 
 * Yanıt: JSON { success, notifications[], count }
 */
require_once 'config.php';

header('Content-Type: application/json; charset=utf-8');

// Koordinat parametrelerini al
$lat = isset($_GET['lat']) ? (float)$_GET['lat'] : null;
$lng = isset($_GET['lng']) ? (float)$_GET['lng'] : null;
$user_id = get_user();

$notifications = [];

try {
    // Mod 1: Koordinat bazlı sorgu (Haversine formülü ile yarıçap kontrolü)
    if ($lat !== null && $lng !== null) {
        // Haversine formülü ile mesafeyi metre cinsinden hesapla
        // Dünya yarıçapı: 6371000 metre
        // LEAST(1, ...) fonksiyonu ACOS için değerin [-1,1] aralığında kalmasını sağlar
        $stmt = $db->prepare("
            SELECT id, title, message, latitude, longitude, radius, created_at,
                   (6371000 * ACOS(
                       LEAST(1, COS(RADIANS(?)) * COS(RADIANS(latitude)) * COS(RADIANS(longitude) - RADIANS(?)) + SIN(RADIANS(?)) * SIN(RADIANS(latitude)))
                   )) AS distance
            FROM notifications
            WHERE latitude IS NOT NULL 
              AND longitude IS NOT NULL 
              AND is_active = 1
              AND radius > 0
            HAVING distance <= radius
            ORDER BY created_at DESC
            LIMIT 20
        ");
        $stmt->execute([$lat, $lng, $lat]);
        $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Mod 2: Kullanıcının kayıtlı konumlarına yakın bildirimler
    if ($user_id && $lat === null && $lng === null) {
        // Kullanıcının kayıtlı konumlarını al
        $locStmt = $db->prepare("SELECT latitude, longitude, radius FROM user_locations WHERE user_id = ?");
        $locStmt->execute([$user_id]);
        $userLocations = $locStmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($userLocations as $loc) {
            $stmt = $db->prepare("
                SELECT id, title, message, latitude, longitude, radius, created_at,
                       (6371000 * ACOS(
                           LEAST(1, COS(RADIANS(?)) * COS(RADIANS(latitude)) * COS(RADIANS(longitude) - RADIANS(?)) + SIN(RADIANS(?)) * SIN(RADIANS(latitude)))
                       )) AS distance
                FROM notifications
                WHERE latitude IS NOT NULL 
                  AND longitude IS NOT NULL 
                  AND is_active = 1
                  AND radius > 0
                HAVING distance <= radius
                ORDER BY created_at DESC
                LIMIT 20
            ");
            $stmt->execute([$loc['latitude'], $loc['longitude'], $loc['latitude']]);
            $locNotifs = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Mevcut bildirimlerle birleştir (tekrar önleme)
            $existing_ids = array_column($notifications, 'id');
            foreach ($locNotifs as $n) {
                if (!in_array($n['id'], $existing_ids)) {
                    $notifications[] = $n;
                    $existing_ids[] = $n['id'];
                }
            }
        }
    }

    // Genel (tüm şehir) bildirimleri her zaman ekle
    // radius=0 veya NULL veya koordinatsız olanlar genel bildirimdir
    $general = $db->query("
        SELECT id, title, message, created_at 
        FROM notifications 
        WHERE (radius = 0 OR radius IS NULL OR latitude IS NULL) 
          AND is_active = 1
        ORDER BY created_at DESC 
        LIMIT 10
    ")->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'general' => $general,
        'nearby' => $notifications,
        'count' => count($general) + count($notifications)
    ], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => 'Bildirimler yüklenemedi'
    ], JSON_UNESCAPED_UNICODE);
}
