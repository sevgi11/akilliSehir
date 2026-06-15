<?php
require_once '../inc/header.php';
require_login();
$user_id = $_SESSION['user_id'];
require_once '../inc/gemini_api.php';
?>
<div class="container" style="margin-top: 2rem; margin-bottom: 4rem;">
    <!-- Sayfa Başlığı -->
    <div style="margin-bottom: 2rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; border-bottom: 1px solid var(--border-color); padding-bottom: 1.5rem;">
        <div>
            <h1 style="color: var(--primary); display: flex; align-items: center; gap: 0.5rem; margin: 0; font-size: 1.8rem;">
                <i class="fa-solid fa-comments"></i> Fikir ve Öneri Paylaşımı (AI Analizli)
            </h1>
            <p style="color: var(--text-muted); margin-top: 0.3rem; margin-bottom: 0;">
                Şehrimiz hakkındaki fikirlerinizi veya önerilerinizi paylaşın. Yapay zeka sistemimiz saniyeler içinde analiz edip ilgili birime iletecektir.
            </p>
        </div>
        <a href="hesabim.php" class="btn btn-outline" style="font-weight: 700; display: flex; align-items: center; gap: 0.4rem; font-size: 0.88rem;">
            <i class="fa-solid fa-user-gear"></i> Hesabım & Önerilerimi Takip Et
        </a>
    </div>
    <div class="grid-2">
        <div class="glass-card">
            <h2 style="color: var(--primary); margin-bottom: 1rem;"><i class="fa-solid fa-comment-dots"></i> Şehir Hakkında Yorum Yap</h2>
            <?php
            if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['content'])) {
                $content = trim($_POST['content']);
                
                // Anomali tespiti
                require_once '../inc/anomaly_detector.php';
                $detector = new AnomalyDetector($db);
                $anomaly = $detector->detect(
                    $content,
                    'yorum_gonderme',
                    $_SESSION['user_id'],
                    $_POST['website'] ?? null,
                    isset($_POST['form_timestamp']) ? (int)$_POST['form_timestamp'] : null
                );

                if ($anomaly['is_suspicious']) {
                    echo '<div class="alert alert-danger"><i class="fa-solid fa-shield-halved"></i> Güvenlik sistemi şüpheli aktivite tespit etti (Skor: '.$anomaly['score'].'). Lütfen birkaç dakika sonra tekrar deneyin.</div>';
                } else {
                    // Call Gemini for Detailed Sentiment Analysis (JSON)
                    $prompt = "Aşağıdaki vatandaşın belediyemiz hakkındaki yorumunu/şikayetini detaylı analiz et. Kesinlikle tarafsız ol ve sadece istenilen JSON formatında yanıt ver. Vatandaş öfkeliyse, üzgünse veya şikayetçiyse bunu 'emotion' alanında doğru şekilde belirt. Nötr kelimesini sadece gerçekten hiçbir his/şikayet içermeyen düz metinler için kullan.
JSON Formatı:
{
  \"status\": \"APPROVE\" veya \"REJECT\" (Hakaret/küfür varsa REJECT, yoksa APPROVE),
  \"sentiment\": \"Pozitif\", \"Negatif\" veya \"Nötr\",
  \"emotion\": \"Öfkeli\", \"Mutlu\", \"Üzgün\", \"Şikayetçi\", \"Memnun\", \"Korkmuş\" veya \"Nötr\",
  \"urgency\": 1 ile 10 arası bir tamsayı (10 en acil),
  \"department\": \"Ulaşım\", \"Su ve Kanalizasyon\", \"Park ve Bahçeler\", \"Temizlik\", \"Zabıta\", \"Genel\"
}
Yorum: " . $content;
                    
                    $data = call_gemini_json($prompt);
                    
                    $is_approved = 0;
                    $auto_rejected = 0;
                    $sentiment = "Nötr";
                    $emotion = "Nötr";
                    $urgency = 0;
                    $department = "Bilinmiyor";
                    
                    if($data && isset($data['status'])) {
                        $is_approved = (strtoupper($data['status']) == 'APPROVE') ? 1 : 0;
                        $auto_rejected = (strtoupper($data['status']) == 'REJECT') ? 1 : 0;
                        $sentiment = $data['sentiment'] ?? 'Nötr';
                        $emotion = $data['emotion'] ?? 'Nötr';
                        $urgency = (int)($data['urgency'] ?? 0);
                        $department = $data['department'] ?? 'Genel';
                    } else {
                        // Fallback in case JSON parsing fails
                        $is_approved = 1; 
                        $sentiment = "Analiz Edilemedi";
                    }
                    
                    $stmt = $db->prepare("INSERT INTO feedback (user_id, content, sentiment_score, is_approved, auto_rejected, urgency, department, emotion) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                    if($stmt->execute([$_SESSION['user_id'], $content, $sentiment, $is_approved, $auto_rejected, $urgency, $department, $emotion])) {
                        if($auto_rejected) {
                            echo '<div class="alert alert-danger">Yorumunuz yapay zeka filtrelerine takıldı (Uygunsuz içerik).</div>';
                        } else {
                            echo '<div class="alert alert-success">Yorumunuz yapay zeka tarafından analiz edildi! (Birim: '.$department.', Aciliyet: '.$urgency.'/10)</div>';
                        }
                    }
                }
            }
            ?>
            <form action="" method="POST">
                <div class="form-group">
                    <textarea name="content" class="form-control" rows="4" placeholder="Şehrimizle ilgili görüşlerinizi paylaşın..." required><?php echo isset($_POST['content']) && $anomaly['is_suspicious'] ? htmlspecialchars($_POST['content']) : ''; ?></textarea>
                </div>
                <!-- Honeypot alanı (botlar için gizli tuzak) -->
                <div style="position:absolute;left:-9999px;">
                    <input type="text" name="website" value="" tabindex="-1" autocomplete="off">
                </div>
                <input type="hidden" name="form_timestamp" value="<?php echo time(); ?>">
                <button type="submit" class="btn btn-primary" style="width: 100%;">Gönder ve Analiz Et</button>
            </form>
        </div>
        
        <div class="glass-card">
            <h2 style="color: var(--secondary); margin-bottom: 1rem;">Geçmiş Yorumlarım</h2>
            <?php
            $stmt = $db->prepare("SELECT * FROM feedback WHERE user_id = ? ORDER BY created_at DESC");
            $stmt->execute([$user_id]);
            $feedbacks = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            if(count($feedbacks) > 0) {
                foreach($feedbacks as $fb) {
                    echo '<div style="background: rgba(15,23,42,0.5); padding: 1rem; border-radius: 8px; margin-bottom: 1rem;">';
                    echo '<p style="font-size: 0.95rem; margin-bottom: 0.5rem;">' . htmlspecialchars($fb['content']) . '</p>';
                    
                    if($fb['auto_rejected']) {
                        echo '<span class="badge" style="background: rgba(239, 68, 68, 0.2); color: #f87171;">Reddedildi</span>';
                    } else if($fb['is_approved']) {
                        echo '<span class="badge" style="background: rgba(16, 185, 129, 0.2); color: #10b981;">Onaylandı (Oto)</span> ';
                        echo '<span class="badge badge-other" style="margin-left:5px;">' . htmlspecialchars($fb['emotion'] ?? $fb['sentiment_score']) . '</span>';
                        echo '<span class="badge" style="margin-left:5px; background: rgba(56, 189, 248, 0.2); color: #38bdf8;">' . htmlspecialchars($fb['department'] ?? 'Bilinmiyor') . '</span>';
                    } else {
                        echo '<span class="badge" style="background: rgba(245, 158, 11, 0.2); color: #fcd34d;">İnceleniyor</span>';
                    }
                    
                    echo '</div>';
                }
            } else {
                echo '<p style="color: var(--text-muted);">Henüz yorumunuz yok.</p>';
            }
            ?>
        </div>
    </div>
</div>
<?php require_once '../inc/footer.php'; ?>
