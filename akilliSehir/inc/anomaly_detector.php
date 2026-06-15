<?php
/**
 * Spam ve Bot Anomali Tespit Sistemi
 * Honeypot, zaman analizi, oran sınırlama, metin entropisi ve benzerlik kontrolü
 * 
 * Kullanım:
 *   $detector = new AnomalyDetector($db);
 *   $result = $detector->detect($text, 'talep_olusturma', $user_id, $honeypot, $timestamp);
 *   if ($result['is_suspicious']) { // İşlemi reddet veya incelemeye al }
 */
class AnomalyDetector {
    private $db;
    private $score = 0.0;
    private $reasons = [];

    /**
     * @param PDO $db Veritabanı bağlantısı
     */
    public function __construct($db) {
        $this->db = $db;
    }

    /**
     * Ana tespit metodu. Tüm kontrolleri çalıştırır.
     * @param string $text - Gönderilen metin
     * @param string $activity_type - 'talep_olusturma' veya 'yorum_gonderme'
     * @param int|null $user_id
     * @param string|null $honeypot_value - Honeypot alanının değeri (boş olmalı)
     * @param int|null $form_timestamp - Formun yüklenme zamanı (Unix timestamp)
     * @return array ['is_suspicious' => bool, 'score' => float, 'reasons' => array]
     */
    public function detect($text, $activity_type, $user_id = null, $honeypot_value = null, $form_timestamp = null) {
        // Skorları sıfırla
        $this->score = 0.0;
        $this->reasons = [];

        // 1. Honeypot kontrolü - gizli alan doldurulmuşsa bot
        $this->checkHoneypot($honeypot_value);

        // 2. Zaman analizi - çok hızlı gönderim bot işareti
        $this->checkSubmitSpeed($form_timestamp);

        // 3. Oran sınırı (rate limit) - aynı IP'den çok fazla istek
        $this->checkRateLimit($activity_type, $user_id);

        // 4. Metin entropisi - anlamsız metin tespiti
        $this->checkTextEntropy($text);

        // 5. Benzerlik kontrolü - kopyala-yapıştır spam tespiti
        if ($user_id) {
            $this->checkDuplicateContent($text, $user_id, $activity_type);
        }

        // Sonucu değerlendir ve logla
        $is_suspicious = $this->score >= 0.70;
        if ($is_suspicious) {
            $this->logAnomaly($user_id, $activity_type);
        }

        return [
            'is_suspicious' => $is_suspicious,
            'score' => round($this->score, 2),
            'reasons' => $this->reasons
        ];
    }

    /**
     * Honeypot kontrolü
     * Gizli form alanı normal kullanıcılar tarafından doldurulmaz.
     * Botlar genellikle tüm alanları doldurduğu için bu alan doluysa bot şüphesi oluşur.
     */
    private function checkHoneypot($honeypot_value) {
        if ($honeypot_value !== null && $honeypot_value !== '') {
            $this->score = max($this->score, 1.0);
            $this->reasons[] = 'Honeypot alanı doldurulmuş (bot şüphesi)';
        }
    }

    /**
     * Form gönderim hızı kontrolü
     * Bir insanın formu 3 saniyeden kısa sürede doldurması pek olası değil.
     */
    private function checkSubmitSpeed($form_timestamp) {
        if ($form_timestamp !== null) {
            $elapsed = time() - (int)$form_timestamp;
            if ($elapsed < 3) {
                $this->score = max($this->score, 0.9);
                $this->reasons[] = "Form çok hızlı gönderildi ({$elapsed} saniye)";
            }
        }
    }

    /**
     * Oran sınırı (Rate Limiting) kontrolü
     * Son 60 saniyede aynı IP'den 3 veya daha fazla istek gelmiş mi?
     */
    private function checkRateLimit($activity_type, $user_id) {
        try {
            $ip = self::getClientIP();
            $stmt = $this->db->prepare("
                SELECT COUNT(*) FROM anomaly_logs 
                WHERE ip_address = ? 
                  AND activity_type = ? 
                  AND created_at >= DATE_SUB(NOW(), INTERVAL 60 SECOND)
            ");
            $stmt->execute([$ip, $activity_type]);
            $recent_count = (int)$stmt->fetchColumn();

            if ($recent_count >= 3) {
                $this->score = max($this->score, 0.85);
                $this->reasons[] = "Son 60 saniyede {$recent_count} istek tespit edildi (oran sınırı aşıldı)";
            }
        } catch (PDOException $e) {
            // Tablo henüz oluşturulmamış olabilir, sessizce devam et
        }
    }

    /**
     * Metin entropisi kontrolü (gibberish / anlamsız metin tespiti)
     * - Ardışık ünsüz sayısı kontrolü
     * - Çok kısa metin kontrolü
     * - Klavye kalıpları tespiti (asdf, qwer, 1234 vb.)
     */
    private function checkTextEntropy($text) {
        $text_lower = mb_strtolower($text, 'UTF-8');

        // Türkçe ünsüzler
        $consonants = 'bcçdfgğhjklmnprsştvyz';

        // 1. Ardışık ünsüz kontrolü - 5+ ardışık ünsüz doğal Türkçede nadir
        $max_consecutive = 0;
        $current_consecutive = 0;
        $len = mb_strlen($text_lower, 'UTF-8');

        for ($i = 0; $i < $len; $i++) {
            $char = mb_substr($text_lower, $i, 1, 'UTF-8');
            if (mb_strpos($consonants, $char, 0, 'UTF-8') !== false) {
                $current_consecutive++;
                $max_consecutive = max($max_consecutive, $current_consecutive);
            } else {
                $current_consecutive = 0;
            }
        }

        if ($max_consecutive >= 5) {
            $this->score = max($this->score, 0.75);
            $this->reasons[] = "Metin {$max_consecutive} ardışık ünsüz içeriyor (anlamsız metin şüphesi)";
        }

        // 2. Çok kısa metin kontrolü
        $clean_text = trim(preg_replace('/\s+/', ' ', $text));
        if (mb_strlen($clean_text, 'UTF-8') < 10 && mb_strlen($clean_text, 'UTF-8') > 0) {
            $this->score = max($this->score, 0.40);
            $this->reasons[] = 'Metin çok kısa (10 karakterden az)';
        }

        // 3. Klavye kalıpları tespiti
        $keyboard_patterns = [
            'asdf', 'qwer', 'zxcv', '1234', '5678', 'abcd',
            'jklş', 'fghj', 'yuıo', 'tyuı', 'rewq', 'fdsa',
            'aaaa', 'bbbb', 'cccc', 'dddd', 'xxxx', '0000',
            'test', 'asdas', 'qweqwe', 'asdasd'
        ];

        foreach ($keyboard_patterns as $pattern) {
            if (mb_strpos($text_lower, $pattern, 0, 'UTF-8') !== false) {
                $this->score = max($this->score, 0.70);
                $this->reasons[] = "Klavye kalıbı tespit edildi: '{$pattern}'";
                break; // Bir tane bulduysa yeterli
            }
        }
    }

    /**
     * Benzerlik kontrolü (kopyala-yapıştır spam tespiti)
     * Kullanıcının son 5 gönderimini çekip kelime örtüşme oranını hesaplar.
     * %80'den fazla benzerlik varsa spam şüphesi oluşur.
     */
    private function checkDuplicateContent($text, $user_id, $activity_type) {
        try {
            $previous_texts = [];

            // Talep oluşturma için tickets tablosundan son 5 kaydı çek
            if ($activity_type === 'talep_olusturma') {
                $stmt = $this->db->prepare("
                    SELECT description FROM tickets 
                    WHERE user_id = ? 
                    ORDER BY created_at DESC 
                    LIMIT 5
                ");
                $stmt->execute([$user_id]);
                $previous_texts = $stmt->fetchAll(PDO::FETCH_COLUMN);
            }

            // Yorum gönderme için feedback tablosundan son 5 kaydı çek
            if ($activity_type === 'yorum_gonderme') {
                $stmt = $this->db->prepare("
                    SELECT content FROM feedback 
                    WHERE user_id = ? 
                    ORDER BY created_at DESC 
                    LIMIT 5
                ");
                $stmt->execute([$user_id]);
                $previous_texts = $stmt->fetchAll(PDO::FETCH_COLUMN);
            }

            // Kelime bazlı benzerlik kontrolü
            $new_words = $this->extractWords($text);
            if (count($new_words) === 0) {
                return;
            }

            foreach ($previous_texts as $prev_text) {
                $prev_words = $this->extractWords($prev_text);
                if (count($prev_words) === 0) {
                    continue;
                }

                // Ortak kelime sayısı / toplam benzersiz kelime sayısı
                $intersection = array_intersect($new_words, $prev_words);
                $union = array_unique(array_merge($new_words, $prev_words));
                $similarity = count($intersection) / count($union);

                if ($similarity > 0.80) {
                    $percent = round($similarity * 100);
                    $this->score = max($this->score, 0.85);
                    $this->reasons[] = "Önceki gönderimle %{$percent} benzerlik (kopyala-yapıştır şüphesi)";
                    break; // Bir tane eşleşme yeterli
                }
            }
        } catch (PDOException $e) {
            // Tablo yoksa sessizce devam et
        }
    }

    /**
     * Metinden kelimeleri ayıkla (benzerlik kontrolü için)
     * @param string $text
     * @return array Benzersiz kelimeler
     */
    private function extractWords($text) {
        $text = mb_strtolower($text, 'UTF-8');
        // Noktalama işaretlerini kaldır
        $text = preg_replace('/[^\p{L}\p{N}\s]/u', '', $text);
        // Boşluklardan böl
        $words = preg_split('/\s+/', $text, -1, PREG_SPLIT_NO_EMPTY);
        // 2 karakterden kısa kelimeleri çıkar
        $words = array_filter($words, function($w) {
            return mb_strlen($w, 'UTF-8') >= 2;
        });
        return array_unique(array_values($words));
    }

    /**
     * Anomali kaydını veritabanına logla
     */
    private function logAnomaly($user_id, $activity_type) {
        try {
            $ip = self::getClientIP();
            $reasons_text = implode('; ', $this->reasons);
            $stmt = $this->db->prepare("
                INSERT INTO anomaly_logs (user_id, ip_address, activity_type, score, reason, status) 
                VALUES (?, ?, ?, ?, ?, 'incelemede')
            ");
            $stmt->execute([
                $user_id,
                $ip,
                $activity_type,
                $this->score,
                $reasons_text
            ]);
        } catch (PDOException $e) {
            // Tablo henüz oluşturulmamış olabilir, sessizce devam et
            error_log('AnomalyDetector logAnomaly hatası: ' . $e->getMessage());
        }
    }

    /**
     * Form token oluştur (honeypot zaman damgası)
     * Formun yüklenme zamanını kaydeder, gönderimde hız kontrolü yapılır.
     * @return int Unix timestamp
     */
    public static function generateFormToken() {
        return time();
    }

    /**
     * İstemci IP adresini al
     * Proxy arkasındaki gerçek IP'yi tespit etmeye çalışır.
     * @return string IP adresi
     */
    public static function getClientIP() {
        // Proxy/load balancer arkasında gerçek IP
        if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            // Birden fazla IP olabilir, ilkini al
            $ips = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
            return trim($ips[0]);
        }
        if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            return $_SERVER['HTTP_CLIENT_IP'];
        }
        return isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '0.0.0.0';
    }
}
