<?php
/**
 * AJAX Endpoint: Yapay Zeka Bildirim Mesajı Üretimi
 * 
 * Başlık bilgisine göre kısa bir bildirim mesajı oluşturur.
 */

session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'error' => 'Yetkisiz erişim.']);
    exit;
}

require_once '../inc/config.php';
require_once '../inc/gemini_api.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Geçersiz istek.']);
    exit;
}

$title = trim($_POST['title'] ?? '');
$target_type = trim($_POST['target_type'] ?? 'all');

if (empty($title)) {
    echo json_encode(['success' => false, 'error' => 'Başlık alanı boş.']);
    exit;
}

$hedef = $target_type === 'location' ? 'belirli bir bölgedeki vatandaşlara' : 'tüm şehir genelinde vatandaşlara';

$prompt = "Görev: İskenderun Belediyesi olarak {$hedef} gönderilecek bir mobil bildirim mesajı yaz.

Bildirim konusu/başlığı: \"{$title}\"

Kesin kurallar:
- SADECE \"{$title}\" konusuyla doğrudan ilgili bir bilgilendirme mesajı yaz
- Mesaj 2-3 cümle olsun, kısa ve öz
- 'Sayın vatandaşlarımız' veya 'Değerli hemşehrilerimiz' ile başla
- Başlıktaki konuyu açıkla, detay ver (tarih/saat/yer gibi bilgiler ekleyebilirsin)
- Genel belediye tanıtımı veya başka konulara değinme
- Sadece mesaj metnini döndür, başka hiçbir şey yazma
- Tırnak işareti veya açıklama ekleme";

$message = call_gemini_api($prompt);

if (!$message) {
    echo json_encode(['success' => false, 'error' => 'Yapay zeka mesajı oluşturulamadı.']);
    exit;
}

echo json_encode(['success' => true, 'message' => $message]);
