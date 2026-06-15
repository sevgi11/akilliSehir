<?php require_once 'inc/header.php'; ?>

<div class="hero" style="padding-bottom: 2rem;">
    <h1 style="font-size: 2.5rem; background: linear-gradient(to right, #fff, var(--secondary)); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">Şehir Ulaşım Rehberi</h1>
    <p>Toplu taşıma hatları, güncel sefer saatleri ve bakiye bilgilerinize buradan ulaşın.</p>
</div>

<div class="grid-2" style="margin-top: 2rem;">
    <!-- KentKart Bilgilendirme -->
    <div class="glass-card">
        <h2 style="margin-bottom: 1.2rem; color: var(--success); display: flex; align-items: center; gap: 0.5rem;">
            <i class="fa-regular fa-credit-card"></i> KentKart Bilgilendirme
        </h2>
        
        <div style="display: flex; flex-direction: column; gap: 1rem;">
            <!-- Ücret Tarifesi -->
            <div style="background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 8px; padding: 1rem;">
                <h4 style="color: #166534; margin-bottom: 0.6rem; font-size: 0.95rem;">
                    <i class="fa-solid fa-coins"></i> Güncel Ücret Tarifesi
                </h4>
                <div style="display: flex; justify-content: space-around; text-align: center; gap: 0.5rem; flex-wrap: wrap;">
                    <div>
                        <div style="font-size: 1.5rem; font-weight: 700; color: var(--primary);">15,00 ₺</div>
                        <div style="font-size: 0.78rem; color: var(--text-muted);">Tam Bilet</div>
                    </div>
                    <div>
                        <div style="font-size: 1.5rem; font-weight: 700; color: var(--secondary);">7,50 ₺</div>
                        <div style="font-size: 0.78rem; color: var(--text-muted);">Öğrenci</div>
                    </div>
                    <div>
                        <div style="font-size: 1.5rem; font-weight: 700; color: var(--success);">Ücretsiz</div>
                        <div style="font-size: 0.78rem; color: var(--text-muted);">65 Yaş Üstü</div>
                    </div>
                </div>
            </div>
            
            <!-- Dolum Noktaları -->
            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 1rem;">
                <h4 style="color: var(--primary); margin-bottom: 0.6rem; font-size: 0.95rem;">
                    <i class="fa-solid fa-location-dot"></i> Bakiye Dolum Noktaları
                </h4>
                <ul style="list-style: none; padding: 0; margin: 0; display: flex; flex-direction: column; gap: 0.4rem; font-size: 0.88rem; color: var(--text-main);">
                    <li><i class="fa-solid fa-check" style="color: var(--success); margin-right: 0.4rem;"></i> İskenderun Belediyesi Ana Hizmet Binası</li>
                    <li><i class="fa-solid fa-check" style="color: var(--success); margin-right: 0.4rem;"></i> Şehirlerarası Otobüs Terminali (Otogar)</li>
                    <li><i class="fa-solid fa-check" style="color: var(--success); margin-right: 0.4rem;"></i> AVM giriş katı KentKart büfeleri</li>
                    <li><i class="fa-solid fa-check" style="color: var(--success); margin-right: 0.4rem;"></i> Anlaşmalı büfe ve bayiler</li>
                </ul>
            </div>
            
            <!-- İletişim -->
            <div style="text-align: center; padding: 0.5rem 0; font-size: 0.85rem; color: var(--text-muted);">
                <i class="fa-solid fa-phone"></i> Kart arıza ve bakiye: <strong style="color: var(--primary);">0326 613 10 10</strong>
            </div>
        </div>
    </div>

    <!-- Aktif Hatlar -->
    <div class="glass-card">
        <h2 style="margin-bottom: 1.5rem; color: var(--primary); display: flex; align-items: center; gap: 0.5rem;"><i class="fa-solid fa-route"></i> Popüler Hatlar</h2>
        
        <div style="display: flex; flex-direction: column; gap: 1rem;">
        <?php
        $stmt = $db->query("SELECT * FROM transport_lines LIMIT 4");
        $lines = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if(count($lines) > 0) {
            foreach($lines as $line) {
                $status_label = $line['status'] === 'active' ? 'Aktif' : 'Pasif';
                $status_color = $line['status'] === 'active' ? 'background: rgba(16, 185, 129, 0.12); color: #10b981; border: 1px solid rgba(16,185,129,0.2);' : 'background: rgba(239, 68, 68, 0.12); color: #ef4444; border: 1px solid rgba(239,68,68,0.2);';
                
                echo '<div style="background: #f8fafc; padding: 1rem; border-radius: 8px; display: flex; align-items: center; justify-content: space-between; border: 1px solid #e2e8f0; margin-bottom: 0.8rem;">';
                echo '<div>';
                echo '<div style="font-weight: 700; font-size: 1.05rem; color: var(--primary);"><span style="background: var(--primary); color: white; padding: 0.1rem 0.5rem; border-radius: 4px; font-size: 0.8rem; margin-right: 0.5rem;">' . htmlspecialchars($line['line_number']) . '</span>' . htmlspecialchars($line['line_name']) . '</div>';
                echo '<div style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0.3rem;"><i class="fa-solid fa-map-pin"></i> ' . htmlspecialchars($line['route']) . '</div>';
                echo '<div style="font-size: 0.78rem; color: var(--text-muted); margin-top: 0.2rem;"><i class="fa-regular fa-clock"></i> Saatler: ' . htmlspecialchars($line['schedule'] ?? '06:00 - 23:00') . '</div>';
                echo '</div>';
                echo '<span class="badge" style="' . $status_color . '">' . $status_label . '</span>';
                echo '</div>';
            }
        } else {
            // Placeholder data since DB is empty
            echo '<div style="background: #f8fafc; padding: 1rem; border-radius: 8px; display: flex; align-items: center; justify-content: space-between; border: 1px solid #e2e8f0; margin-bottom: 0.8rem;">';
            echo '<div><div style="font-weight: 700; font-size: 1.05rem; color: var(--primary);"><span style="background: var(--primary); color: white; padding: 0.1rem 0.5rem; border-radius: 4px; font-size: 0.8rem; margin-right: 0.5rem;">1</span> Hat 1 - Merkez</div><div style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0.3rem;"><i class="fa-solid fa-map-pin"></i> Meydan -> Üniversite</div></div>';
            echo '<span class="badge" style="background: rgba(16, 185, 129, 0.12); color: #10b981; border: 1px solid rgba(16,185,129,0.2);">Aktif</span>';
            echo '</div>';
            
            echo '<div style="background: #f8fafc; padding: 1rem; border-radius: 8px; display: flex; align-items: center; justify-content: space-between; border: 1px solid #e2e8f0; margin-bottom: 0.8rem;">';
            echo '<div><div style="font-weight: 700; font-size: 1.05rem; color: var(--primary);"><span style="background: var(--primary); color: white; padding: 0.1rem 0.5rem; border-radius: 4px; font-size: 0.8rem; margin-right: 0.5rem;">2</span> Hat 2 - Organize Sanayi</div><div style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0.3rem;"><i class="fa-solid fa-map-pin"></i> Otogar -> OSB</div></div>';
            echo '<span class="badge" style="background: rgba(16, 185, 129, 0.12); color: #10b981; border: 1px solid rgba(16,185,129,0.2);">Aktif</span>';
            echo '</div>';
            
            echo '<div style="background: #f8fafc; padding: 1rem; border-radius: 8px; display: flex; align-items: center; justify-content: space-between; border: 1px solid #e2e8f0;">';
            echo '<div><div style="font-weight: 700; font-size: 1.05rem; color: var(--primary);"><span style="background: var(--primary); color: white; padding: 0.1rem 0.5rem; border-radius: 4px; font-size: 0.8rem; margin-right: 0.5rem;">M1</span> Metro M1</div><div style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0.3rem;"><i class="fa-solid fa-map-pin"></i> Hastane -> Stadyum</div></div>';
            echo '<span class="badge" style="background: rgba(245, 158, 11, 0.12); color: #f59e0b; border: 1px solid rgba(245,158,11,0.2);">Gecikmeli</span>';
            echo '</div>';
        }
        ?>
        </div>
    </div>
</div>

<?php require_once 'inc/footer.php'; ?>
