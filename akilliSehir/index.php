<?php require_once 'inc/header.php'; ?>

<section class="hero">
    <div class="container">
        <h1>İskenderun Belediyesi Vatandaş Portalı</h1>
        <p>Dijital dönüşüm vizyonumuzla belediye hizmetleri artık daha hızlı, şeffaf ve her an yanınızda. Hizmetlere anında ulaşın, şehrin gelişimine katkıda bulunun.</p>
        <a href="ulasim.php" class="btn btn-primary" style="margin-right: 1rem; background: #17a2b8; border-color: #17a2b8;"><i class="fa-solid fa-bus"></i> Ulaşım Rehberi</a>
        <?php if(!isset($_SESSION['user_id'])): ?>
            <a href="kayit.php" class="btn btn-outline" style="color: white !important; border-color: white;"><i class="fa-solid fa-user-plus"></i> E-Vatandaş Ol</a>
        <?php else: ?>
            <a href="panel/index.php" class="btn btn-outline" style="color: white !important; border-color: white;"><i class="fa-solid fa-circle-exclamation"></i> Talep / Şikayet Bildir</a>
        <?php endif; ?>
    </div>
</section>

<!-- Hızlı Hizmetler Menüsü (Corporate Feature) -->
<section style="margin-top: -4rem; position: relative; z-index: 10;">
    <div class="container">
        <div class="grid-4">
            <a href="panel/hesabim.php" class="service-card">
                <div class="service-icon"><i class="fa-solid fa-user-gear"></i></div>
                <h3>E-Belediye Hesabım</h3>
                <p style="font-size: 0.85rem; color: var(--text-muted);">Tüm işlemleriniz ve takibi</p>
            </a>
            <a href="panel/index.php" class="service-card">
                <div class="service-icon"><i class="fa-solid fa-circle-exclamation"></i></div>
                <h3>Talep / Şikayet</h3>
                <p style="font-size: 0.85rem; color: var(--text-muted);">Yeni şikayet ve talep ilet</p>
            </a>
            <a href="panel/yorumlar.php" class="service-card">
                <div class="service-icon"><i class="fa-solid fa-comments"></i></div>
                <h3>Fikir ve Geri Bildirim</h3>
                <p style="font-size: 0.85rem; color: var(--text-muted);">AI destekli öneri paylaşımı</p>
            </a>
            <a href="ulasim.php" class="service-card">
                <div class="service-icon"><i class="fa-solid fa-bus-simple"></i></div>
                <h3>Şehir İçi Ulaşım</h3>
                <p style="font-size: 0.85rem; color: var(--text-muted);">Hat ve bakiye sorgulama</p>
            </a>
        </div>
    </div>
</section>

<!-- Fikir ve Geri Bildirim Çağrısı -->
<section style="margin-top: 4rem; background: white; padding: 3rem 0; border-top: 1px solid var(--border-color); border-bottom: 1px solid var(--border-color);">
    <div class="container text-center" style="text-align: center;">
        <h2 style="color: var(--primary); margin-bottom: 1rem;"><i class="fa-regular fa-lightbulb" style="color: var(--secondary);"></i> Fikrinizi Paylaşın, Şehrimizi Birlikte Yönetelim</h2>
        <p style="max-width: 700px; margin: 0 auto 2rem auto; color: var(--text-muted); line-height: 1.6;">
            Şehrimizde gördüğünüz eksiklikleri, iyileştirme önerilerinizi veya memnuniyetinizi doğrudan yönetime iletebilirsiniz. Yapay zeka destekli sistemimiz yorumlarınızı saniyeler içinde analiz edip ilgili birime raporlamaktadır.
        </p>
        <a href="panel/index.php" class="btn btn-primary" style="font-size: 1.1rem; padding: 0.8rem 2rem; box-shadow: 0 5px 15px rgba(0, 68, 148, 0.3);"><i class="fa-solid fa-circle-exclamation"></i> Talep ve Şikayet Bildir <i class="fa-solid fa-arrow-right" style="margin-left: 0.5rem;"></i></a>
    </div>
</section>

<div class="container" style="margin-top: 4rem;">
    <div class="grid-2" style="gap: 3rem;">
        <!-- Duyurular Paneli (Mini) -->
        <div class="glass-card">
            <h2 style="margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.5rem; color: var(--primary);">
                <i class="fa-solid fa-bullhorn" style="color: var(--secondary);"></i> Güncel Duyurular
            </h2>
            <div id="announcements-list" style="display: flex; flex-direction: column; gap: 1.5rem;">
                <?php
                // Fetch latest 3 announcements
                $stmt = $db->query("SELECT * FROM announcements ORDER BY created_at DESC LIMIT 3");
                $announcements = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                if(count($announcements) > 0) {
                    foreach($announcements as $ann) {
                        $date = date('d.m.Y H:i', strtotime($ann['created_at']));
                        $title = htmlspecialchars($ann['title'] ?? 'Duyuru');
                        $cat = htmlspecialchars($ann['category'] ?? 'Genel');
                        
                        echo '<div style="padding-bottom: 1.5rem; border-bottom: 1px solid var(--border-color); display: flex; gap: 1.2rem; align-items: flex-start;">';
                        
                        if(!empty($ann['image_url'])) {
                            echo '<div style="width: 90px; height: 75px; flex-shrink: 0;">';
                            echo '<div class="ai-image-container">';
                            echo '<div class="ai-image-shimmer"></div>';
                            echo '<img src="'.htmlspecialchars($ann['image_url']).'" alt="Duyuru Görseli" onload="this.style.opacity=\'1\'; this.previousElementSibling.style.display=\'none\';">';
                            echo '</div>';
                            echo '</div>';
                        }
                        
                        echo '<div style="flex: 1;">';
                        echo '<div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.3rem;">';
                        echo '<span style="font-size: 0.72rem; font-weight: bold; background: rgba(0,68,148,0.08); color: var(--primary); padding: 0.15rem 0.4rem; border-radius: 4px;">'.$cat.'</span>';
                        echo '<span style="font-size: 0.76rem; color: var(--text-muted); font-weight: 500;"><i class="fa-regular fa-clock"></i> ' . $date . '</span>';
                        echo '</div>';
                        
                        echo '<h4 style="font-size: 1rem; color: var(--primary); font-weight: 700; margin-bottom: 0.3rem;">'.$title.'</h4>';
                        
                        // Show short excerpt
                        $content = htmlspecialchars($ann['generated_content']);
                        $excerpt = mb_strlen($content) > 120 ? mb_substr($content, 0, 120) . "..." : $content;
                        
                        echo '<p style="font-size: 0.88rem; line-height: 1.5; color: var(--text-main); margin: 0;">' . $excerpt . '</p>';
                        echo '</div></div>';
                    }
                } else {
                    echo '<p style="color: var(--text-muted); text-align: center; padding: 2rem 0;">Henüz duyuru bulunmuyor.</p>';
                }
                ?>
            </div>
            <div style="margin-top: 1.5rem; text-align: center;">
                <a href="duyurular.php" class="btn btn-outline" style="font-size: 0.9rem; padding: 0.5rem 1rem;">Tüm Duyuruları Gör</a>
            </div>
        </div>

        <!-- Etkinlik Takvimi -->
        <div class="glass-card" style="padding-bottom: 1rem;">
            <h2 style="margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.5rem; color: var(--primary);">
                <i class="fa-regular fa-calendar-days" style="color: var(--secondary);"></i> Etkinlik Takvimi
            </h2>
            <div id="calendar" style="min-height: 350px;"></div>
        </div>
    </div>
</div>

<style>
/* FullCalendar Overrides for Light Corporate Theme */
.fc-theme-standard td, .fc-theme-standard th {
    border-color: var(--border-color);
}
.fc .fc-toolbar-title {
    font-size: 1.2rem;
    color: var(--primary);
    font-weight: bold;
}
.fc .fc-button-primary {
    background-color: var(--primary);
    border-color: var(--primary);
}
.fc .fc-button-primary:hover {
    background-color: #003370;
}
.fc-daygrid-day-number {
    color: var(--text-main);
    font-weight: 500;
}
.fc-event {
    cursor: pointer;
    border: none;
    padding: 2px 4px;
}
.fc-day-today {
    background-color: rgba(0, 68, 148, 0.05) !important;
}
</style>

<!-- FullCalendar Integration -->
<script src='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/index.global.min.js'></script>
<script src='https://cdn.jsdelivr.net/npm/@fullcalendar/core@6.1.10/locales/tr.global.min.js'></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        var calendarEl = document.getElementById('calendar');
        var calendar = new FullCalendar.Calendar(calendarEl, {
            initialView: 'dayGridMonth',
            locale: 'tr',
            height: 400,
            headerToolbar: {
                left: 'prev,next',
                center: 'title',
                right: 'today'
            },
            events: '/akilliSehir/inc/ajax_events.php'
        });
        calendar.render();
    });
</script>

<?php require_once 'inc/footer.php'; ?>
