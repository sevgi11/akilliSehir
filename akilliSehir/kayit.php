<?php require_once 'inc/header.php'; ?>
<div style="display: flex; justify-content: center; align-items: center; min-height: 60vh;">
    <div class="glass-card" style="width: 100%; max-width: 450px;">
        <h2 style="text-align: center; margin-bottom: 1.5rem; color: var(--secondary);">Vatandaş Kaydı</h2>
        
        <?php
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $name = $_POST['name'];
            $email = $_POST['email'];
            $pass = password_hash($_POST['password'], PASSWORD_DEFAULT); // Hash password
            
            // Check email
            $check = $db->prepare("SELECT id FROM users WHERE email = ?");
            $check->execute([$email]);
            if($check->rowCount() > 0) {
                echo '<div class="alert alert-danger">Bu e-posta adresi zaten kullanılıyor.</div>';
            } else {
                $stmt = $db->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, 'citizen')");
                if($stmt->execute([$name, $email, $pass])) {
                    echo '<div class="alert alert-success">Kayıt başarılı! Giriş sayfasına yönlendiriliyorsunuz...</div>';
                    echo "<script>setTimeout(() => window.location.href='giris.php', 2000);</script>";
                } else {
                    echo '<div class="alert alert-danger">Bir hata oluştu.</div>';
                }
            }
        }
        ?>
        
        <form action="" method="POST">
            <div class="form-group">
                <label>Ad Soyad</label>
                <input type="text" name="name" class="form-control" required>
            </div>
            <div class="form-group">
                <label>E-posta Adresi</label>
                <input type="email" name="email" class="form-control" required>
            </div>
            <div class="form-group">
                <label>Şifre</label>
                <input type="password" name="password" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-primary" style="width: 100%; background: linear-gradient(135deg, var(--secondary), #a855f7);"><i class="fa-solid fa-user-plus"></i> Kayıt Ol</button>
        </form>
        <div style="text-align: center; margin-top: 1rem; font-size: 0.9rem;">
            Zaten hesabınız var mı? <a href="giris.php" style="color: var(--primary);">Giriş Yap</a>
        </div>
    </div>
</div>
<?php require_once 'inc/footer.php'; ?>
