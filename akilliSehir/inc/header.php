<?php require_once __DIR__ . '/config.php'; ?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Yapay Zeka Destekli Akıllı Şehir ve Vatandaş Etkileşim Platformu">
    <title>İskenderun Belediyesi Vatandaş Portalı</title>
    <!-- Google Fonts - Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Ana stil dosyası -->
    <link rel="stylesheet" href="/akilliSehir/css/style.css">
    <!-- Font Awesome 6 ikonları -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
    <!-- ======= Üst Navigasyon Barı ======= -->
    <nav class="navbar">
        <a href="/akilliSehir/" class="brand">
            <img src="/akilliSehir/img/logo.png" alt="İskenderun Belediyesi Logo" style="height: 40px; width: auto; object-fit: contain;">
            <span>İskenderun<strong>Belediyesi</strong></span>
        </a>
        <!-- Mobil menü açma/kapama butonu -->
        <button class="nav-toggle" id="nav-toggle"><i class="fa-solid fa-bars"></i></button>
        <div class="nav-links" id="nav-links">
            <a href="/akilliSehir/">Ana Sayfa</a>
            <a href="/akilliSehir/duyurular.php">Duyurular</a>
            <a href="/akilliSehir/ulasim.php">Ulaşım</a>
            <?php if(isset($_SESSION['user_id'])): ?>
                <?php if(isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                    <a href="/akilliSehir/admin/" class="nav-admin"><i class="fa-solid fa-gauge"></i> Yönetim</a>
                <?php else: ?>
                    <a href="/akilliSehir/panel/index.php"><i class="fa-solid fa-circle-exclamation"></i> Talep / Şikayet</a>
                    <a href="/akilliSehir/panel/yorumlar.php"><i class="fa-solid fa-comments"></i> Geri Bildirim</a>

                    <!-- Bildirim Zili Dropdown -->
                    <div class="nav-notification-container" style="position: relative; display: inline-block; margin-right: 0.5rem; align-self: center;">
                        <a href="#" id="nav-notification-bell" style="position: relative; display: flex; align-items: center; color: var(--text-main); font-size: 1.15rem; text-decoration: none; padding: 0.5rem;">
                            <i class="fa-solid fa-bell"></i>
                            <span id="nav-notification-badge" style="display: none; position: absolute; top: -2px; right: -2px; background: var(--danger); color: white; border-radius: 99px; font-size: 0.65rem; padding: 0.15rem 0.35rem; font-weight: bold; line-height: 1;">0</span>
                        </a>
                        <div id="nav-notification-dropdown" style="display: none; position: absolute; right: 0; top: 100%; width: 320px; background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 8px; box-shadow: 0 10px 25px rgba(0,0,0,0.15); z-index: 9999; margin-top: 0.5rem; max-height: 400px; overflow-y: auto;">
                            <div style="padding: 0.8rem 1rem; border-bottom: 1px solid var(--border-color); font-weight: bold; color: var(--primary); display: flex; justify-content: space-between; align-items: center; font-size: 0.9rem;">
                                <span><i class="fa-solid fa-bell-circle-exclamation"></i> Bildirimler</span>
                                <span style="font-size: 0.75rem; color: var(--text-muted); font-weight: normal; cursor: pointer;" onclick="window.location.href='/akilliSehir/panel/bildirimler.php'">Konumlarım</span>
                            </div>
                            <div id="nav-notification-list" style="padding: 0.5rem 0;">
                                <p style="text-align: center; color: var(--text-muted); font-size: 0.8rem; padding: 1.5rem 0; margin: 0;"><i class="fa-solid fa-spinner fa-spin"></i> Yükleniyor...</p>
                            </div>
                        </div>
                    </div>

                    <a href="/akilliSehir/panel/hesabim.php"><i class="fa-solid fa-user"></i> Hesabım</a>
                <?php endif; ?>
                <a href="/akilliSehir/cikis.php" class="btn btn-outline btn-sm">Çıkış</a>
            <?php else: ?>
                <a href="/akilliSehir/giris.php" class="btn btn-outline btn-sm">Giriş</a>
                <a href="/akilliSehir/kayit.php" class="btn btn-primary btn-sm">Kayıt Ol</a>
            <?php endif; ?>
        </div>
    </nav>
    <main>

    <!-- Mobil navigasyon toggle scripti -->
    <script>
        document.getElementById('nav-toggle').addEventListener('click', function() {
            var navLinks = document.getElementById('nav-links');
            navLinks.classList.toggle('active');
            // İkon değiştir: hamburger ↔ çarpı
            var icon = this.querySelector('i');
            if (navLinks.classList.contains('active')) {
                icon.classList.remove('fa-bars');
                icon.classList.add('fa-xmark');
            } else {
                icon.classList.remove('fa-xmark');
                icon.classList.add('fa-bars');
            }
        });
    </script>
