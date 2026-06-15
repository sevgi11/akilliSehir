-- =============================================
-- Akıllı Şehir Platformu - Veritabanı Şeması
-- Veritabanı: akilli_sehir
-- =============================================

CREATE DATABASE IF NOT EXISTS akilli_sehir CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci;
USE akilli_sehir;

-- Kullanıcılar Tablosu
DROP TABLE IF EXISTS users;
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20) DEFAULT NULL,
    role ENUM('citizen','admin') DEFAULT 'citizen',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Geri Bildirimler / Yorumlar Tablosu
DROP TABLE IF EXISTS feedback;
CREATE TABLE feedback (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    content TEXT NOT NULL,
    sentiment VARCHAR(20) DEFAULT 'Nötr',
    emotion VARCHAR(50) DEFAULT 'Nötr',
    urgency INT DEFAULT 0,
    department VARCHAR(100) DEFAULT 'Genel',
    is_approved TINYINT(1) DEFAULT 0,
    auto_rejected TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Duyurular Tablosu
DROP TABLE IF EXISTS announcements;
CREATE TABLE announcements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    admin_id INT NOT NULL,
    title VARCHAR(255) DEFAULT NULL,
    category VARCHAR(100) DEFAULT 'Genel',
    generated_content TEXT NOT NULL,
    image_url VARCHAR(500) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Talepler / Şikayetler Tablosu
DROP TABLE IF EXISTS tickets;
CREATE TABLE tickets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    subject VARCHAR(255) NOT NULL,
    description TEXT NOT NULL,
    category VARCHAR(100) DEFAULT 'Genel',
    status ENUM('open','in_progress','resolved','closed') DEFAULT 'open',
    ai_draft_reply TEXT DEFAULT NULL,
    admin_reply TEXT DEFAULT NULL,
    email_sent TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Etkinlikler / Takvim Tablosu
DROP TABLE IF EXISTS events;
CREATE TABLE events (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    description TEXT DEFAULT NULL,
    start_date DATETIME NOT NULL,
    end_date DATETIME DEFAULT NULL,
    event_type ENUM('concert','festival','road_work','meeting','other') DEFAULT 'other',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Ulaşım Hatları Tablosu
DROP TABLE IF EXISTS transport_lines;
CREATE TABLE transport_lines (
    id INT AUTO_INCREMENT PRIMARY KEY,
    line_number VARCHAR(10) NOT NULL,
    line_name VARCHAR(150) NOT NULL,
    route TEXT NOT NULL,
    schedule VARCHAR(100) DEFAULT '06:00 - 23:00',
    status ENUM('active','inactive') DEFAULT 'active'
) ENGINE=InnoDB;

-- =============================================
-- ÖRNEK VERİLER
-- =============================================

-- Admin kullanıcı (şifre: admin123)
INSERT INTO users (name, email, password, role) VALUES
('Admin Yönetici', 'admin@akillisehir.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');

-- Örnek Vatandaş (şifre: 123456)
INSERT INTO users (name, email, password, phone, role) VALUES
('Ahmet Yılmaz', 'ahmet@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0532 111 2233', 'citizen');

-- Örnek Etkinlikler
INSERT INTO events (title, description, start_date, end_date, event_type) VALUES
('Cumhuriyet Bayramı Konseri', 'Şehir meydanında ücretsiz halk konseri', '2026-10-29 20:00:00', '2026-10-29 23:00:00', 'concert'),
('Bahar Festivali', 'Geleneksel bahar şenlikleri ve el sanatları sergisi', '2026-05-15 10:00:00', '2026-05-17 22:00:00', 'festival'),
('Atatürk Bulvarı Yol Çalışması', 'Asfalt yenileme çalışması - Alternatif güzergah kullanınız', '2026-06-01 08:00:00', '2026-06-15 18:00:00', 'road_work'),
('Halk Toplantısı', 'Belediye Başkanı ile halk buluşması', '2026-06-20 14:00:00', '2026-06-20 16:00:00', 'meeting'),
('Çevre Günü Etkinliği', 'Ağaç dikimi ve çevre bilinci etkinliği', '2026-06-05 09:00:00', '2026-06-05 17:00:00', 'other');

-- Örnek Ulaşım Hatları
INSERT INTO transport_lines (line_number, line_name, route, schedule, status) VALUES
('1', 'Merkez - Üniversite', 'Otogar → Cumhuriyet Meydanı → Belediye → Hastane → Üniversite', '06:00 - 23:00', 'active'),
('2', 'Merkez - Organize Sanayi', 'Otogar → Sanayi Kavşağı → 1. OSB → 2. OSB → 3. OSB', '05:30 - 22:00', 'active'),
('3', 'Sahil Hattı', 'Liman → Sahil Yolu → Mesire Alanı → Plaj → Marina', '07:00 - 21:00', 'active'),
('5', 'Havalimanı Ekspres', 'Şehir Merkezi → Dış Terminali → Havalimanı', '04:00 - 00:00', 'active'),
('7', 'Kuzey Yerleşim', 'Merkez → Yeni Mahalle → Kuzey Siteler → Kuzey Sanayi', '06:30 - 22:30', 'active');

-- Örnek Duyuru
INSERT INTO announcements (admin_id, title, category, generated_content) VALUES
(1, 'Su Kesintisi Bildirimi', 'Altyapı', 'Değerli vatandaşlarımız, 28 Mayıs 2026 Perşembe günü saat 09:00-17:00 arasında Cumhuriyet Mahallesi ve çevresinde planlı su kesintisi uygulanacaktır. Kesinti süresince tankerle su dağıtımı yapılacaktır. Anlayışınız için teşekkür ederiz.');
