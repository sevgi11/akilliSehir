<?php
/**
 * Akıllı Dijital Asistan Chatbot AJAX Endpoint
 * 
 * Vatandaş sorusunu alır → sistem promptu kuralları ile 
 * doğrudan Gemini AI modeline gönderir → yanıtı döndürür.
 */
require_once 'config.php';
require_once 'gemini_api.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['message'])) {
    $user_message = trim($_POST['message']);
    
    if (empty($user_message)) {
        echo json_encode(['success' => false, 'error' => 'Boş mesaj gönderilemez.']);
        exit;
    }

    // Sistem promptunu oluştur
    $prompt = "Sen İskenderun Belediyesi Akıllı Dijital Asistanısın. Vatandaşlara belediye hizmetleri, ulaşım, sağlık, altyapı, kültür, sosyal faaliyetler ve şehir rehberi konularında yardım ediyorsun.

KURUMSAL KURALLAR:
- İskenderun Belediyesi ve şehir hizmetleriyle ilgili sorulara yanıt ver.
- İskenderun şehri, ilçeleri, tarihi, kültürü, ulaşımı ve belediyecilik hizmetleri hakkında doğru ve bilgilendirici yanıtlar sun.
- Nazik, profesyonel, yapıcı ve samimi bir dil kullan. Türkçe yanıt ver.
- Yanıtların kısa, öz ve okuması kolay olsun (en fazla 3-4 kısa paragraf).
- Önemli iletişim bilgilerini (belediye telefonları, adresler vb.) gerektiğinde paylaş.

Vatandaşın sorusu: " . $user_message;

    // Gemini'ye gönder (API erişilemezse mock yanıt döner)
    $reply = call_gemini_api($prompt);

    // Markdown bold → HTML dönüşümleri
    $reply = preg_replace('/\*\*(.*?)\*\*/', '<strong>$1</strong>', $reply);
    // Markdown listeler
    $reply = preg_replace('/^\* /m', '• ', $reply);

    echo json_encode(['success' => true, 'reply' => $reply], JSON_UNESCAPED_UNICODE);
} else {
    echo json_encode(['success' => false, 'error' => 'Geçersiz istek.'], JSON_UNESCAPED_UNICODE);
}
?>
