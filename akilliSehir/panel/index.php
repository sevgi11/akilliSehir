<?php
/**
 * Vatandaş Paneli - Taleplerim (Citizen Dashboard - Ticket System)
 * 
 * Bu sayfa vatandaşların talep (şikayet/öneri) oluşturmasını ve
 * geçmiş taleplerini görüntülemesini sağlar.
 * Shared header/footer kullanır.
 */

// Shared header (config.php dahil edilir, session başlatılır)
require_once '../inc/header.php';

// --- Giriş kontrolü (Global require_login() config.php içinden çağrılır) ---
require_login();

// Mevcut kullanıcı bilgileri
$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['name'] ?? 'Vatandaş';

// --- Talep oluşturma (POST handler) ---
$success_msg = '';
$error_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_ticket'])) {
    $subject     = trim($_POST['subject'] ?? '');
    $category    = trim($_POST['category'] ?? 'Diğer');
    $description = trim($_POST['description'] ?? '');
    $address     = trim($_POST['address'] ?? '');

    // Doğrulama (Validation)
    if (empty($subject)) {
        $error_msg = 'Lütfen bir konu başlığı girin.';
    } elseif (empty($address)) {
        $error_msg = 'Lütfen olay yeri / adres bilgisini girin.';
    } elseif (empty($description) || mb_strlen($description, 'UTF-8') < 20) {
        $error_msg = 'Açıklama en az 20 karakter olmalıdır.';
    } else {
        // Geçerli kategoriler listesi
        $valid_categories = [
            'Su ve Kanalizasyon', 'Ulaşım', 'Park ve Bahçeler',
            'Temizlik', 'Zabıta', 'Altyapı', 'Diğer'
        ];
        if (!in_array($category, $valid_categories)) {
            $category = 'Diğer';
        }

        // Anomali tespiti
        require_once '../inc/anomaly_detector.php';
        $detector = new AnomalyDetector($db);
        $anomaly = $detector->detect(
            $description,
            'talep_olusturma',
            $user_id,
            $_POST['website'] ?? null,
            isset($_POST['form_timestamp']) ? (int)$_POST['form_timestamp'] : null
        );

        if ($anomaly['is_suspicious']) {
            $error_msg = 'Güvenlik sistemi şüpheli aktivite tespit etti. Lütfen birkaç dakika sonra tekrar deneyin.';
        } else {
            // Veritabanına talep ekle
            $stmt = $db->prepare("INSERT INTO tickets (user_id, subject, description, category, address, status, created_at) VALUES (?, ?, ?, ?, ?, 'open', NOW())");
            if ($stmt->execute([$user_id, $subject, $description, $category, $address])) {
                $success_msg = 'Talebiniz başarıyla oluşturuldu! En kısa sürede değerlendirilecektir.';
            } else {
                $error_msg = 'Talep oluşturulurken bir hata oluştu. Lütfen tekrar deneyin.';
            }
        }
    }
}
?>

<!-- Sayfa Başlığı -->
<div style="margin-bottom: 2rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
    <div>
        <h1 style="color: var(--primary); display: flex; align-items: center; gap: 0.5rem; margin: 0;">
            <i class="fa-solid fa-circle-exclamation"></i> Talep ve Şikayet Bildirimi
        </h1>
        <p style="color: var(--text-muted); margin-top: 0.3rem; margin-bottom: 0;">
            Hoş geldiniz, <strong><?php echo htmlspecialchars($user_name); ?></strong>. Yaşadığınız sorunları olay yeri adresiyle birlikte iletin, çözüme kavuşturalım.
        </p>
    </div>
    <a href="hesabim.php" class="btn btn-outline" style="font-weight: 700; display: flex; align-items: center; gap: 0.4rem; font-size: 0.88rem;">
        <i class="fa-solid fa-user-gear"></i> Hesabım & Taleplerimi Takip Et
    </a>
</div>

<!-- Bildirimler (Alerts) -->
<?php if ($success_msg): ?>
    <div class="alert alert-success">
        <i class="fa-solid fa-circle-check"></i> <?php echo htmlspecialchars($success_msg); ?>
    </div>
<?php endif; ?>
<?php if ($error_msg): ?>
    <div class="alert alert-danger">
        <i class="fa-solid fa-triangle-exclamation"></i> <?php echo htmlspecialchars($error_msg); ?>
    </div>
<?php endif; ?>

<!-- ====== Talep Oluşturma Formu ====== -->
<div class="glass-card" style="margin-bottom: 2.5rem;">
    <h2 style="color: var(--primary); margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.5rem;">
        <i class="fa-solid fa-pen-to-square"></i> Yeni Talep Oluştur
    </h2>
    <form action="" method="POST">
        <div class="form-group">
            <label for="subject"><i class="fa-solid fa-heading"></i> Konu Başlığı</label>
            <input type="text" name="subject" id="subject" class="form-control" 
                   placeholder="Örn: Sokak lambası arızası" required
                   value="<?php echo isset($_POST['subject']) ? htmlspecialchars($_POST['subject']) : ''; ?>">
        </div>

        <div class="form-group">
            <label for="category"><i class="fa-solid fa-layer-group"></i> Kategori</label>
            <select name="category" id="category" class="form-control" required>
                <option value="">-- Kategori Seçin --</option>
                <?php
                // Kategori seçenekleri
                $categories = [
                    'Su ve Kanalizasyon'  => 'fa-droplet',
                    'Ulaşım'             => 'fa-bus',
                    'Park ve Bahçeler'    => 'fa-tree',
                    'Temizlik'            => 'fa-broom',
                    'Zabıta'              => 'fa-shield-halved',
                    'Altyapı'             => 'fa-road',
                    'Diğer'               => 'fa-ellipsis'
                ];
                $selected_cat = $_POST['category'] ?? '';
                foreach ($categories as $cat_name => $icon):
                ?>
                    <option value="<?php echo htmlspecialchars($cat_name); ?>" 
                            <?php echo ($selected_cat === $cat_name) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($cat_name); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- ML Kategori Önerisi -->
        <div id="ml-suggestion" style="display:none; margin-top: -0.5rem; margin-bottom: 1rem; padding: 0.8rem 1rem; background: linear-gradient(135deg, rgba(16, 185, 129, 0.08), rgba(59, 130, 246, 0.08)); border: 1px solid rgba(16, 185, 129, 0.3); border-radius: 8px;">
            <span style="font-size: 0.9rem;">💡 <strong>Yapay Zeka Önerisi:</strong> <span id="ml-category" style="color: var(--success); font-weight: 700;"></span> <span id="ml-confidence" style="color: var(--text-muted); font-size: 0.8rem;"></span></span>
            <button type="button" id="ml-apply" class="btn btn-sm" style="margin-left: 1rem; padding: 0.3rem 0.8rem; background: var(--success); color: white; border: none; border-radius: 4px; cursor: pointer; font-size: 0.8rem;">Seçimi Uygula</button>
        </div>

        <div class="form-group">
            <label for="address"><i class="fa-solid fa-location-dot"></i> Olay Yeri / Adres Bilgisi <span style="color: var(--danger);">*</span></label>
            <input type="text" name="address" id="address" class="form-control" 
                   placeholder="Örn: Savaş Mahallesi, Atatürk Bulvarı No:49, İskenderun" required
                   value="<?php echo isset($_POST['address']) ? htmlspecialchars($_POST['address']) : ''; ?>">
        </div>

        <div class="form-group">
            <label for="description"><i class="fa-solid fa-align-left"></i> Açıklama</label>
            <textarea name="description" id="description" class="form-control" rows="5" 
                      placeholder="Talebinizi detaylı bir şekilde açıklayın (en az 20 karakter)..." 
                      required minlength="20"><?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''; ?></textarea>
            <small style="color: var(--text-muted); font-size: 0.8rem;">En az 20 karakter yazmalısınız.</small>
        </div>

        <!-- Honeypot alanı (botlar için gizli tuzak) -->
        <div style="position:absolute;left:-9999px;">
            <input type="text" name="website" id="hp_website" value="" tabindex="-1" autocomplete="off">
        </div>
        <input type="hidden" name="form_timestamp" value="<?php echo time(); ?>">

        <button type="submit" name="create_ticket" class="btn btn-primary" style="width: 100%; padding: 0.9rem; font-size: 1rem;">
            <i class="fa-solid fa-paper-plane"></i> Talep Oluştur
        </button>
    </form>
</div>

<!-- ====== Taleplerim Listesi ====== -->
<div style="margin-bottom: 2rem;">
    <h2 style="color: var(--primary); margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.5rem;">
        <i class="fa-solid fa-list-check"></i> Taleplerim
    </h2>

    <?php
    // Kullanıcının taleplerini tarihe göre azalan sırada getir
    $stmt = $db->prepare("SELECT * FROM tickets WHERE user_id = ? ORDER BY created_at DESC");
    $stmt->execute([$user_id]);
    $tickets = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (count($tickets) > 0):
        foreach ($tickets as $ticket):
            // Durum bilgisi ve ilerleme yüzdesi hesapla
            $status = $ticket['status'] ?? 'open';
            $status_map = [
                'open'        => ['label' => 'Açık',          'color' => '#f59e0b', 'bg' => '#fef3c7', 'percent' => 25,  'icon' => 'fa-clock'],
                'in_progress' => ['label' => 'İşleme Alındı', 'color' => '#3b82f6', 'bg' => '#dbeafe', 'percent' => 50,  'icon' => 'fa-spinner'],
                'resolved'    => ['label' => 'Çözüldü',       'color' => '#10b981', 'bg' => '#d1fae5', 'percent' => 75,  'icon' => 'fa-check'],
                'closed'      => ['label' => 'Kapatıldı',     'color' => '#6b7280', 'bg' => '#f3f4f6', 'percent' => 100, 'icon' => 'fa-lock']
            ];
            $s = $status_map[$status] ?? $status_map['open'];

            // Kategori renkleri
            $cat = $ticket['category'] ?? 'Diğer';
            $cat_colors = [
                'Su ve Kanalizasyon'  => '#0ea5e9',
                'Ulaşım'             => '#8b5cf6',
                'Park ve Bahçeler'    => '#22c55e',
                'Temizlik'            => '#f97316',
                'Zabıta'              => '#ef4444',
                'Altyapı'             => '#64748b',
                'Diğer'               => '#6b7280'
            ];
            $cat_color = $cat_colors[$cat] ?? '#6b7280';

            // Tarih formatla
            $date = isset($ticket['created_at']) ? date('d.m.Y H:i', strtotime($ticket['created_at'])) : '-';
    ?>
        <div class="glass-card" style="margin-bottom: 1.5rem;">
            <!-- Üst kısım: Konu ve Kategori -->
            <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 1rem;">
                <h3 style="color: var(--primary); margin: 0; font-size: 1.1rem;">
                    <i class="fa-solid fa-ticket" style="color: var(--secondary);"></i>
                    <?php echo htmlspecialchars($ticket['subject'] ?? ''); ?>
                </h3>
                <span class="badge" style="background: <?php echo $cat_color; ?>; font-size: 0.78rem;">
                    <?php echo htmlspecialchars($cat); ?>
                </span>
            </div>

            <!-- Durum ve İlerleme Çubuğu -->
            <div style="margin-bottom: 1rem;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.4rem;">
                    <span style="font-size: 0.85rem; font-weight: 600; color: <?php echo $s['color']; ?>;">
                        <i class="fa-solid <?php echo $s['icon']; ?>"></i> <?php echo $s['label']; ?>
                    </span>
                    <span style="font-size: 0.8rem; color: var(--text-muted);">%<?php echo $s['percent']; ?></span>
                </div>
                <!-- İlerleme çubuğu (Progress Bar) -->
                <div style="width: 100%; background: #e5e7eb; border-radius: 99px; height: 8px; overflow: hidden;">
                    <div style="width: <?php echo $s['percent']; ?>%; background: <?php echo $s['color']; ?>; height: 100%; border-radius: 99px; transition: width 0.5s ease;"></div>
                </div>
            </div>

            <!-- Açıklama -->
            <div style="padding: 1rem; background: #f8fafc; border-radius: 6px; border: 1px solid var(--border-color); margin-bottom: 0.8rem;">
                <p style="color: var(--text-main); line-height: 1.6; margin: 0; font-size: 0.92rem;">
                    <?php echo nl2br(htmlspecialchars($ticket['description'] ?? $ticket['message'] ?? '')); ?>
                </p>
            </div>

            <!-- Adres Bilgisi -->
            <?php if (!empty($ticket['address'])): ?>
                <div style="font-size: 0.85rem; color: var(--text-main); margin-bottom: 0.8rem; padding: 0.4rem 0.8rem; background: #fffbeb; border: 1px solid #fef3c7; border-radius: 6px; display: flex; align-items: center; gap: 0.5rem;">
                    <i class="fa-solid fa-location-dot" style="color: #f59e0b;"></i>
                    <span><strong>Olay Yeri Adresi:</strong> <?php echo htmlspecialchars($ticket['address']); ?></span>
                </div>
            <?php endif; ?>

            <!-- Tarih -->
            <div style="font-size: 0.8rem; color: var(--text-muted);">
                <i class="fa-regular fa-calendar"></i> <?php echo $date; ?>
            </div>

            <?php
            // Admin yanıtı varsa göster
            $admin_reply = $ticket['admin_reply'] ?? null;
            if (!empty($admin_reply)):
            ?>
                <div style="margin-top: 1rem; padding: 1rem; background: linear-gradient(135deg, rgba(0, 68, 148, 0.05), rgba(23, 162, 184, 0.05)); border-left: 4px solid var(--primary); border-radius: 0 6px 6px 0;">
                    <div style="font-size: 0.85rem; font-weight: 600; color: var(--primary); margin-bottom: 0.5rem;">
                        <i class="fa-solid fa-reply"></i> Yetkili Yanıtı
                    </div>
                    <p style="color: var(--text-main); line-height: 1.6; margin: 0; font-size: 0.9rem;">
                        <?php echo nl2br(htmlspecialchars($admin_reply)); ?>
                    </p>
                </div>
            <?php endif; ?>
        </div>
    <?php
        endforeach;
    else:
    ?>
        <!-- Henüz talep yoksa bilgilendirme mesajı -->
        <div class="glass-card" style="text-align: center; padding: 3rem 2rem;">
            <i class="fa-solid fa-inbox" style="font-size: 3rem; color: var(--border-color); margin-bottom: 1rem;"></i>
            <h3 style="color: var(--text-muted); font-weight: 500; margin-bottom: 0.5rem;">Henüz bir talebiniz bulunmuyor</h3>
            <p style="color: var(--text-muted); font-size: 0.9rem;">
                Yukarıdaki formu kullanarak belediyeye ilk talebinizi oluşturabilirsiniz. 
                Talepleriniz en kısa sürede değerlendirilecektir.
            </p>
        </div>
    <?php endif; ?>
</div>

<!-- ML Kategori Önerisi JavaScript -->
<script>
(function() {
    var descriptionEl = document.getElementById('description');
    var mlSuggestion = document.getElementById('ml-suggestion');
    var mlCategory = document.getElementById('ml-category');
    var mlConfidence = document.getElementById('ml-confidence');
    var mlApply = document.getElementById('ml-apply');
    var categorySelect = document.getElementById('category');
    var debounceTimer = null;

    if (descriptionEl) {
        descriptionEl.addEventListener('input', function() {
            clearTimeout(debounceTimer);
            var text = this.value.trim();

            if (text.length <= 15) {
                mlSuggestion.style.display = 'none';
                return;
            }

            debounceTimer = setTimeout(function() {
                var formData = new FormData();
                formData.append('text', text);

                fetch('/akilliSehir/inc/ajax_classify.php', {
                    method: 'POST',
                    body: formData
                })
                .then(function(r) { return r.json(); })
                .then(function(result) {
                    if (result && result.category) {
                        mlCategory.textContent = result.category;
                        mlConfidence.textContent = '(%' + Math.round(result.confidence * 100) + ' güven)';
                        mlSuggestion.style.display = 'block';
                    }
                })
                .catch(function(err) {
                    console.error('ML sınıflandırma hatası:', err);
                });
            }, 800);
        });
    }

    if (mlApply) {
        mlApply.addEventListener('click', function() {
            var predicted = mlCategory.textContent.trim();
            if (predicted && categorySelect) {
                // Kategori select'indeki eşleşen seçeneği bul
                for (var i = 0; i < categorySelect.options.length; i++) {
                    if (categorySelect.options[i].value === predicted) {
                        categorySelect.value = predicted;
                        break;
                    }
                }
            }
        });
    }
})();
</script>

<?php require_once '../inc/footer.php'; ?>
