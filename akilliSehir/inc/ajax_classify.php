<?php
/**
 * AJAX Metin Sınıflandırma Endpoint'i
 * POST ile gelen metni ML sınıflandırıcıya gönderir ve tahmin sonucunu döner.
 * 
 * İstek: POST /inc/ajax_classify.php
 * Parametre: text (string) - Sınıflandırılacak metin
 * Yanıt: JSON { success, category, confidence, scores }
 */
require_once 'config.php';
require_once 'ml_classifier.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['text'])) {
    $text = trim($_POST['text']);

    // Metin uzunluk kontrolü
    if (mb_strlen($text, 'UTF-8') < 5) {
        echo json_encode([
            'success' => false,
            'error' => 'Metin çok kısa (en az 5 karakter gerekli)'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    try {
        $classifier = new MLClassifier();
        $result = $classifier->classify($text);

        echo json_encode([
            'success' => true,
            'category' => $result['category'],
            'confidence' => $result['confidence'],
            'scores' => $result['scores']
        ], JSON_UNESCAPED_UNICODE);
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'error' => 'Sınıflandırma sırasında hata oluştu'
        ], JSON_UNESCAPED_UNICODE);
    }
} else {
    echo json_encode([
        'success' => false,
        'error' => 'Geçersiz istek. POST metodu ile "text" parametresi gönderin.'
    ], JSON_UNESCAPED_UNICODE);
}
