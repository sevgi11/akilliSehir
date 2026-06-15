<?php
/**
 * SMTP Mailer Helper - E-posta gönderimi
 * XAMPP (Localhost) ortamlarında yerel e-posta sunucusu kurulu olmadığı için,
 * gerçek SMTP bağlantısı (fsockopen) ve Simülasyon (Log) yapısını barındırır.
 */

// SMTP Konfigürasyonu
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'sevgitelli41@gmail.com'); // Canlı gönderim için dolduruldu
define('SMTP_PASS', 'vrozvjvdgwhgeskg'); // Uygulama şifresi boşluksuz yerleştirildi
define('SMTP_FROM_NAME', 'İskenderun Belediyesi');
define('SMTP_FROM_EMAIL', 'iletisim@iskenderun.bel.tr');

/**
 * Vatandaşa talep yanıtını e-posta ile gönderen ana fonksiyon.
 */
function send_ticket_reply_email($to_email, $to_name, $subject, $reply_text) {
    // E-posta gövdesi (HTML formatında)
    $body = "
    <html>
    <body style='font-family: Arial, sans-serif; color: #333; max-width: 600px; margin: 0 auto; padding: 20px;'>
        <div style='background: #1e3a8a; padding: 20px; text-align: center; border-radius: 8px 8px 0 0;'>
            <h2 style='color: #fff; margin: 0;'>İskenderun Belediyesi</h2>
        </div>
        <div style='padding: 20px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 0 0 8px 8px;'>
            <p>Sayın <strong>" . htmlspecialchars($to_name) . "</strong>,</p>
            <p>Talebinize ilişkin yetkililerimiz tarafından verilen yanıt aşağıdadır:</p>
            <div style='background: #fff; padding: 15px; border-left: 4px solid #1e3a8a; margin: 15px 0; border-radius: 4px; border: 1px solid #e2e8f0; border-left-width: 4px;'>
                <p><strong>Talep Konusu:</strong> " . htmlspecialchars($subject) . "</p>
                <hr style='border: none; border-top: 1px solid #e2e8f0;'>
                <p>" . nl2br(htmlspecialchars($reply_text)) . "</p>
            </div>
            <p>İyi günler dileriz.</p>
            <p style='color: #64748b; font-size: 0.85rem;'>Bu e-posta İskenderun Belediyesi Talep Yönetim Sistemi tarafından otomatik üretilmiştir.</p>
        </div>
        <div style='background: #1e293b; padding: 15px; text-align: center; color: #94a3b8; font-size: 0.8rem; border-radius: 0 0 8px 8px;'>
            © " . date('Y') . " İskenderun Belediyesi - Bilgi İşlem Müdürlüğü
        </div>
    </body>
    </html>";

    // Canlı SMTP gönderimi için kontrolleri yap
    $is_smtp_configured = (SMTP_USER !== 'GMAİL_ADRESİNİZİ_BURAYA_YAZIN' && !empty(SMTP_USER) && SMTP_PASS !== 'SMTP_UYGULAMA_SİFRENİZİ_BURAYA_YAZIN' && !empty(SMTP_PASS));

    if (!$is_smtp_configured) {
        // --- SİMÜLASYON MODU (XAMPP Geliştirme Kolaylığı) ---
        $log_dir = __DIR__ . '/../logs';
        if (!is_dir($log_dir)) {
            @mkdir($log_dir, 0755, true);
        }
        
        $log_entry = "==================================================\n";
        $log_entry .= "Tarih: " . date('Y-m-d H:i:s') . " | SİMÜLASYON MODU\n";
        $log_entry .= "Gönderilen Kişi: {$to_name} ({$to_email})\n";
        $log_entry .= "Konu: İskenderun Bld. - {$subject}\n";
        $log_entry .= "Mesaj İçeriği:\n{$reply_text}\n";
        $log_entry .= "==================================================\n\n";
        
        @file_put_contents($log_dir . '/mail.log', $log_entry, FILE_APPEND);
        return true;
    }

    // --- GERÇEK SMTP MODU ---
    $mail_sent = send_real_smtp($to_email, $to_name, $subject, $body);
    
    // Log dosyasına kaydet
    $log_dir = __DIR__ . '/../logs';
    if (!is_dir($log_dir)) {
        @mkdir($log_dir, 0755, true);
    }
    $status_str = $mail_sent ? 'SENT (SUCCESS)' : 'FAILED';
    $log_entry = date('Y-m-d H:i:s') . " | To: {$to_email} | Subject: {$subject} | Status: {$status_str}\n";
    @file_put_contents($log_dir . '/mail.log', $log_entry, FILE_APPEND);
    
    return $mail_sent;
}

/**
 * Gelişmiş Hata Ayıklamalı ve Çift Protokollü SMTP Gönderim Fonksiyonu (Port 465 SSL & Port 587 STARTTLS)
 */
function send_real_smtp($to, $to_name, $subject, $html_body) {
    $log_error = function($msg) {
        $log_dir = __DIR__ . '/../logs';
        @mkdir($log_dir, 0755, true);
        @file_put_contents($log_dir . '/mail.log', date('Y-m-d H:i:s') . " | SMTP HATA: " . $msg . "\n", FILE_APPEND);
    };

    $username = SMTP_USER;
    $password = SMTP_PASS;
    $success = false;

    // --- 1. DENEME: Port 465 (Implicit SSL - Genellikle en kararlı olandır) ---
    $host = 'ssl://smtp.gmail.com';
    $port = 465;
    
    $socket = @fsockopen($host, $port, $errno, $errstr, 15);
    if ($socket) {
        fgets($socket, 515);
        
        $talk = function($socket, $cmd, $expected) use ($log_error) {
            fputs($socket, $cmd . "\r\n");
            $response = "";
            while ($line = fgets($socket, 515)) {
                $response .= $line;
                if (substr($line, 3, 1) == " ") break;
            }
            $code = (int)substr($response, 0, 3);
            if ($code !== $expected) {
                $log_error("Port 465 Komut Hatası: '$cmd' -> Yanıt: " . trim($response));
                return false;
            }
            return true;
        };

        if ($talk($socket, "EHLO localhost", 250)) {
            if ($talk($socket, "AUTH LOGIN", 334)) {
                if ($talk($socket, base64_encode($username), 334)) {
                    if ($talk($socket, base64_encode($password), 235)) {
                        if ($talk($socket, "MAIL FROM: <" . SMTP_FROM_EMAIL . ">", 250)) {
                            if ($talk($socket, "RCPT TO: <" . $to . ">", 250)) {
                                if ($talk($socket, "DATA", 354)) {
                                    $headers = "MIME-Version: 1.0\r\n";
                                    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
                                    $headers .= "From: =?UTF-8?B?" . base64_encode(SMTP_FROM_NAME) . "?= <" . SMTP_FROM_EMAIL . ">\r\n";
                                    $headers .= "To: =?UTF-8?B?" . base64_encode($to_name) . "?= <" . $to . ">\r\n";
                                    $headers .= "Subject: =?UTF-8?B?" . base64_encode("İskenderun Belediyesi - " . $subject) . "?=\r\n";
                                    $headers .= "Date: " . date('r') . "\r\n";
                                    
                                    fputs($socket, $headers . "\r\n" . $html_body . "\r\n.\r\n");
                                    
                                    // ÖNEMLİ: DATA bitişinin ardından SMTP sunucusunun "250 OK" (Kabul edildi) yanıtını oku
                                    $data_response = "";
                                    while ($line = fgets($socket, 515)) {
                                        $data_response .= $line;
                                        if (substr($line, 3, 1) == " ") break;
                                    }
                                    $data_code = (int)substr($data_response, 0, 3);
                                    
                                    if ($data_code === 250) {
                                        if ($talk($socket, "QUIT", 221)) {
                                            $success = true;
                                        }
                                    } else {
                                        $log_error("DATA Bitiş Hatası -> Yanıt: " . trim($data_response));
                                    }
                                }
                            }
                        }
                    }
                }
            }
        }
        fclose($socket);
    } else {
        $log_error("Port 465 SSL Soket Bağlantı Hatası ($errno): $errstr. Port 587 deneniyor...");
    }

    // Port 465 başarılı olduysa doğrudan true dön
    if ($success) {
        return true;
    }

    // --- 2. DENEME: Port 587 (STARTTLS - 465 başarısız olursa yedek olarak) ---
    $host = 'smtp.gmail.com';
    $port = 587;
    
    $socket = @fsockopen($host, $port, $errno, $errstr, 15);
    if (!$socket) {
        $log_error("Port 587 STARTTLS Soket Bağlantı Hatası ($errno): $errstr. Gönderim tamamen başarısız.");
        return false;
    }

    fgets($socket, 515);
    
    $talk = function($socket, $cmd, $expected) use ($log_error) {
        fputs($socket, $cmd . "\r\n");
        $response = "";
        while ($line = fgets($socket, 515)) {
            $response .= $line;
            if (substr($line, 3, 1) == " ") break;
        }
        $code = (int)substr($response, 0, 3);
        if ($code !== $expected) {
            $log_error("Port 587 Komut Hatası: '$cmd' -> Yanıt: " . trim($response));
            return false;
        }
        return true;
    };

    if (!$talk($socket, "EHLO localhost", 250)) { fclose($socket); return false; }
    if (!$talk($socket, "STARTTLS", 220)) { fclose($socket); return false; }
    
    // STARTTLS Şifrelemeyi Etkinleştir
    if (!@stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
        $log_error("Port 587 STARTTLS Kripto El Sıkışma Hatası (PHP OpenSSL pasif olabilir)");
        fclose($socket);
        return false;
    }
    
    if (!$talk($socket, "EHLO localhost", 250)) { fclose($socket); return false; }
    if (!$talk($socket, "AUTH LOGIN", 334)) { fclose($socket); return false; }
    if (!$talk($socket, base64_encode($username), 334)) { fclose($socket); return false; }
    if (!$talk($socket, base64_encode($password), 235)) { fclose($socket); return false; }
    if (!$talk($socket, "MAIL FROM: <" . SMTP_FROM_EMAIL . ">", 250)) { fclose($socket); return false; }
    if (!$talk($socket, "RCPT TO: <" . $to . ">", 250)) { fclose($socket); return false; }
    if (!$talk($socket, "DATA", 354)) { fclose($socket); return false; }

    $headers = "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    $headers .= "From: =?UTF-8?B?" . base64_encode(SMTP_FROM_NAME) . "?= <" . SMTP_FROM_EMAIL . ">\r\n";
    $headers .= "To: =?UTF-8?B?" . base64_encode($to_name) . "?= <" . $to . ">\r\n";
    $headers .= "Subject: =?UTF-8?B?" . base64_encode("İskenderun Belediyesi - " . $subject) . "?=\r\n";
    $headers .= "Date: " . date('r') . "\r\n";

    fputs($socket, $headers . "\r\n" . $html_body . "\r\n.\r\n");
    
    // ÖNEMLİ: DATA bitişinin ardından SMTP sunucusunun "250 OK" yanıtını oku
    $data_response = "";
    while ($line = fgets($socket, 515)) {
        $data_response .= $line;
        if (substr($line, 3, 1) == " ") break;
    }
    $data_code = (int)substr($data_response, 0, 3);

    if ($data_code === 250) {
        $success = $talk($socket, "QUIT", 221);
    } else {
        $log_error("Port 587 DATA Bitiş Hatası -> Yanıt: " . trim($data_response));
    }
    
    fclose($socket);
    return $success;
}
?>
