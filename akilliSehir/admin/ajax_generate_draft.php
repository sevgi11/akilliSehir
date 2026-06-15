<?php
/**
 * AJAX Endpoint: Yapay Zeka Taslak Üretimi (AI Draft Generation)
 * 
 * Bu dosya admin panelinden AJAX ile çağrılarak, sayfa yenilenmeden
 * yapay zeka yanıt taslağı oluşturmayı sağlar.
 */

session_start();
header('Content-Type: application/json; charset=utf-8');

// Admin kontrolü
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

$ticket_id = (int)($_POST['ticket_id'] ?? 0);

if ($ticket_id <= 0) {
    echo json_encode(['success' => false, 'error' => 'Geçersiz talep ID.']);
    exit;
}

// Talebi çek
$stmt = $db->prepare("SELECT t.*, u.name FROM tickets t JOIN users u ON t.user_id = u.id WHERE t.id = ?");
$stmt->execute([$ticket_id]);
$ticket = $stmt->fetch();

if (!$ticket) {
    echo json_encode(['success' => false, 'error' => 'Talep bulunamadı.']);
    exit;
}

$citizen_name = $ticket['name'];
$subject = $ticket['subject'];
$desc = $ticket['description'];
$cat = $ticket['category'];

$prompt = "Görev: İskenderun Belediyesi olarak bir vatandaşın talebine/şikayetine yanıt taslağı oluştur.

Vatandaşın Adı: {$citizen_name}
Kategori: {$cat}
Talep Konusu: {$subject}
Detaylı Açıklama: {$desc}

Kesin kurallar:
- 'Sayın {$citizen_name},' hitabıyla başla.
- SADECE vatandaşın \"Detaylı Açıklama\" kısmında belirttiği soruna doğrudan yanıt ver.
- Basmakalıp genel cevaplar yerine, bu spesifik sorun için hangi birimin ne tür bir işlem yapacağını (veya yapabileceğini) mantıklı bir şekilde açıkla.
- Sorunun çözümü için gerekli adımların atılacağını veya ilgili ekiplerin yönlendirildiğini belirt.
- Resmi, empatik ve çözüm odaklı bir dil kullan.
- En fazla 3-4 paragraf olsun.
- Sadece e-posta içeriğini döndür, başka hiçbir giriş (konu satırı vs.) veya tırnak işareti ekleme.";

$draft = call_gemini_api($prompt);

if (!$draft) {
    echo json_encode(['success' => false, 'error' => 'Yapay zeka taslağı oluşturulamadı. Lütfen tekrar deneyin.']);
    exit;
}

// Veritabanına kaydet
$update = $db->prepare("UPDATE tickets SET ai_draft_reply = ? WHERE id = ?");
if ($update->execute([$draft, $ticket_id])) {
    echo json_encode(['success' => true, 'draft' => $draft]);
} else {
    echo json_encode(['success' => false, 'error' => 'Taslak veritabanına kaydedilirken bir hata oluştu.']);
}
