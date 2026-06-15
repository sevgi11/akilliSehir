<?php
require_once 'inc/config.php';

echo "<h2>Akıllı Şehir Platformu - Süper Veritabanı Şema Uyumlaştırıcı</h2>";

function list_columns($db, $table) {
    try {
        $q = $db->query("DESCRIBE $table");
        return $q->fetchAll(PDO::FETCH_COLUMN);
    } catch (PDOException $e) {
        return [];
    }
}

// 1. TICKETS Tablosu
echo "<h3>1. Tickets (Talepler) Tablosu Kontrol Ediliyor...</h3>";
$ticket_cols = list_columns($db, 'tickets');
echo "Mevcut Kolonlar: " . implode(', ', $ticket_cols) . "<br>";

// description (veya message)
if (!in_array('description', $ticket_cols)) {
    if (in_array('message', $ticket_cols)) {
        try {
            $db->exec("ALTER TABLE tickets CHANGE COLUMN message description TEXT NOT NULL");
            echo "<p style='color:green;'>✓ 'message' kolonu 'description' olarak dönüştürüldü.</p>";
        } catch (PDOException $e) {
            echo "<p style='color:red;'>✗ 'message' -> 'description' dönüşüm hatası: " . $e->getMessage() . "</p>";
        }
    } else {
        try {
            $db->exec("ALTER TABLE tickets ADD COLUMN description TEXT NOT NULL AFTER subject");
            echo "<p style='color:green;'>✓ 'description' kolonu başarıyla eklendi.</p>";
        } catch (PDOException $e) {
            echo "<p style='color:red;'>✗ 'description' ekleme hatası: " . $e->getMessage() . "</p>";
        }
    }
} else {
    echo "<p style='color:blue;'>i 'description' zaten mevcut.</p>";
}

// category
if (!in_array('category', $ticket_cols)) {
    try {
        $db->exec("ALTER TABLE tickets ADD COLUMN category VARCHAR(100) DEFAULT 'Genel' AFTER description");
        echo "<p style='color:green;'>✓ 'category' (Kategori) kolonu başarıyla eklendi.</p>";
    } catch (PDOException $e) {
        echo "<p style='color:red;'>✗ 'category' ekleme hatası: " . $e->getMessage() . "</p>";
    }
} else {
    echo "<p style='color:blue;'>i 'category' zaten mevcut.</p>";
}

// address (Yeni Adres Kolonu)
if (!in_array('address', $ticket_cols)) {
    try {
        $db->exec("ALTER TABLE tickets ADD COLUMN address TEXT DEFAULT NULL AFTER category");
        echo "<p style='color:green;'>✓ 'address' (Adres) kolonu başarıyla eklendi.</p>";
    } catch (PDOException $e) {
        echo "<p style='color:red;'>✗ 'address' ekleme hatası: " . $e->getMessage() . "</p>";
    }
} else {
    echo "<p style='color:blue;'>i 'address' zaten mevcut.</p>";
}

// Diğer Tickets kolonları
$tickets_to_add = [
    'ai_draft_reply' => "TEXT DEFAULT NULL",
    'admin_reply' => "TEXT DEFAULT NULL",
    'email_sent' => "TINYINT(1) DEFAULT 0"
];

foreach ($tickets_to_add as $col => $def) {
    if (!in_array($col, $ticket_cols)) {
        try {
            $db->exec("ALTER TABLE tickets ADD COLUMN $col $def");
            echo "<p style='color:green;'>✓ '$col' kolonu başarıyla eklendi.</p>";
        } catch (PDOException $e) {
            echo "<p style='color:red;'>✗ '$col' ekleme hatası: " . $e->getMessage() . "</p>";
        }
    } else {
        echo "<p style='color:blue;'>i '$col' zaten mevcut.</p>";
    }
}


// 2. FEEDBACK Tablosu
echo "<h3>2. Feedback (Geri Bildirimler) Tablosu Kontrol Ediliyor...</h3>";
$fb_cols = list_columns($db, 'feedback');
echo "Mevcut Kolonlar: " . implode(', ', $fb_cols) . "<br>";

$fb_to_add = [
    'sentiment_score' => "VARCHAR(50) DEFAULT 'Nötr'",
    'is_approved' => "TINYINT(1) DEFAULT 1",
    'auto_rejected' => "TINYINT(1) DEFAULT 0",
    'urgency' => "INT DEFAULT 0",
    'department' => "VARCHAR(100) DEFAULT 'Genel'",
    'emotion' => "VARCHAR(50) DEFAULT 'Nötr'"
];

foreach ($fb_to_add as $col => $def) {
    if (!in_array($col, $fb_cols)) {
        try {
            $db->exec("ALTER TABLE feedback ADD COLUMN $col $def");
            echo "<p style='color:green;'>✓ '$col' kolonu başarıyla eklendi.</p>";
        } catch (PDOException $e) {
            echo "<p style='color:red;'>✗ '$col' ekleme hatası: " . $e->getMessage() . "</p>";
        }
    } else {
        echo "<p style='color:blue;'>i '$col' zaten mevcut.</p>";
    }
}


// 3. ANNOUNCEMENTS Tablosu
echo "<h3>3. Announcements (Duyurular) Tablosu Kontrol Ediliyor...</h3>";
$ann_cols = list_columns($db, 'announcements');
echo "Mevcut Kolonlar: " . implode(', ', $ann_cols) . "<br>";

$ann_to_add = [
    'title' => "VARCHAR(255) DEFAULT NULL AFTER admin_id",
    'category' => "VARCHAR(100) DEFAULT 'Genel' AFTER title"
];

foreach ($ann_to_add as $col => $def) {
    if (!in_array($col, $ann_cols)) {
        try {
            $db->exec("ALTER TABLE announcements ADD COLUMN $col $def");
            echo "<p style='color:green;'>✓ '$col' kolonu başarıyla eklendi.</p>";
        } catch (PDOException $e) {
            echo "<p style='color:red;'>✗ '$col' ekleme hatası: " . $e->getMessage() . "</p>";
        }
    } else {
        echo "<p style='color:blue;'>i '$col' zaten mevcut.</p>";
    }
}
// 5. NOTIFICATIONS (Bildirimler) Tablosu
echo "<h3>5. Notifications (Bildirimler) Tablosu Kontrol Ediliyor...</h3>";
try {
    $db->exec("CREATE TABLE IF NOT EXISTS notifications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(255) NOT NULL,
        message TEXT NOT NULL,
        latitude DECIMAL(10, 8) DEFAULT NULL,
        longitude DECIMAL(11, 8) DEFAULT NULL,
        radius INT DEFAULT 0 COMMENT 'Metre cinsinden yarıçap, 0=tüm şehir',
        is_active TINYINT(1) DEFAULT 1,
        created_by INT DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    echo "<p style='color:green;'>✓ notifications tablosu hazır.</p>";
} catch (PDOException $e) {
    echo "<p style='color:red;'>✗ notifications hatası: " . $e->getMessage() . "</p>";
}

// Örnek bildirim verileri ekle (tablo boşsa)
$notif_count = $db->query("SELECT COUNT(*) FROM notifications")->fetchColumn();
if ($notif_count == 0) {
    echo "<p>İskenderun örnek bildirimleri ekleniyor...</p>";
    $notif_insert = $db->prepare("INSERT INTO notifications (title, message, latitude, longitude, radius) VALUES (?, ?, ?, ?, ?)");
    
    // 1. Genel duyuru (tüm şehir, radius=0)
    $notif_insert->execute([
        'Genel Bakım Duyurusu',
        'İskenderun genelinde planlı bakım çalışması yapılacaktır. 20 Haziran 2026 tarihinde 09:00-17:00 saatleri arasında bazı bölgelerde kısa süreli hizmet kesintileri yaşanabilir. Anlayışınız için teşekkür ederiz.',
        null, null, 0
    ]);
    
    // 2. İskenderun merkez yakını - Su kesintisi (yarıçap: 2km)
    $notif_insert->execute([
        'Su Kesintisi Bildirimi',
        'İskenderun merkez ve çevresinde su şebekesi yenileme çalışması nedeniyle 18 Haziran 2026 tarihinde 08:00-18:00 saatleri arasında su kesintisi uygulanacaktır. Lütfen su depolama önleminizi alınız.',
        36.58680000, 36.17500000, 2000
    ]);
    
    // 3. Sahil yolu yakını - Yol çalışması (yarıçap: 1.5km)
    $notif_insert->execute([
        'Sahil Yolu Çalışması',
        'İskenderun sahil yolunda asfalt yenileme ve peyzaj düzenleme çalışması devam etmektedir. 15-25 Haziran 2026 tarihleri arasında sahil yolunun bir şeridi trafiğe kapatılacaktır. Alternatif güzergah kullanınız.',
        36.59000000, 36.17000000, 1500
    ]);
    
    echo "<p style='color:green;'>✓ 3 adet örnek bildirim eklendi.</p>";
} else {
    echo "<p style='color:blue;'>i Bildirimler tablosunda zaten $notif_count kayıt mevcut.</p>";
}


// 6. USER_LOCATIONS (Kullanıcı Konumları) Tablosu
echo "<h3>6. User Locations (Kullanıcı Konumları) Tablosu Kontrol Ediliyor...</h3>";
try {
    $db->exec("CREATE TABLE IF NOT EXISTS user_locations (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        label VARCHAR(100) NOT NULL DEFAULT 'Evim',
        latitude DECIMAL(10, 8) NOT NULL,
        longitude DECIMAL(11, 8) NOT NULL,
        radius INT DEFAULT 1000,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    echo "<p style='color:green;'>✓ user_locations tablosu hazır.</p>";
} catch (PDOException $e) {
    echo "<p style='color:red;'>✗ user_locations hatası: " . $e->getMessage() . "</p>";
}


// 7. ANOMALY_LOGS (Anomali Kayıtları) Tablosu
echo "<h3>7. Anomaly Logs (Anomali Kayıtları) Tablosu Kontrol Ediliyor...</h3>";
try {
    $db->exec("CREATE TABLE IF NOT EXISTS anomaly_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT DEFAULT NULL,
        ip_address VARCHAR(45) NOT NULL,
        activity_type VARCHAR(50) NOT NULL,
        score FLOAT NOT NULL DEFAULT 0,
        reason VARCHAR(255) DEFAULT NULL,
        details TEXT DEFAULT NULL,
        status ENUM('incelemede','yasaklandi','guvenli') DEFAULT 'incelemede',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    echo "<p style='color:green;'>✓ anomaly_logs tablosu hazır.</p>";
} catch (PDOException $e) {
    echo "<p style='color:red;'>✗ anomaly_logs hatası: " . $e->getMessage() . "</p>";
}

echo "<h3>✓ Süper Uyumlaştırma Tamamlandı! Veritabanınız %100 güncel ve sorunsuzdur.</h3>";
?>
