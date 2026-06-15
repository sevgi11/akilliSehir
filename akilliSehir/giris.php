<?php require_once 'inc/header.php'; ?>
<div style="display: flex; justify-content: center; align-items: center; min-height: 60vh;">
    <div class="glass-card" style="width: 100%; max-width: 400px;">
        <h2 style="text-align: center; margin-bottom: 1.5rem; color: var(--primary);">Giriş Yap</h2>
        
        <?php
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $email = $_POST['email'];
            $pass = $_POST['password'];
            
            $stmt = $db->prepare("SELECT * FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // For demo purposes, we can use simple password verification or password_verify if hashed
            if ($user && password_verify($pass, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['name'] = $user['name'];
                
                if($user['role'] == 'admin') {
                    echo "<script>window.location.href='admin/index.php';</script>";
                } else {
                    echo "<script>window.location.href='panel/hesabim.php';</script>";
                }
            } else {
                echo '<div class="alert alert-danger">E-posta veya şifre hatalı.</div>';
            }
        }
        ?>
        
        <form action="" method="POST">
            <div class="form-group">
                <label>E-posta Adresi</label>
                <input type="email" name="email" class="form-control" required>
            </div>
            <div class="form-group">
                <label>Şifre</label>
                <input type="password" name="password" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-primary" style="width: 100%;"><i class="fa-solid fa-right-to-bracket"></i> Giriş Yap</button>
        </form>
        <div style="text-align: center; margin-top: 1rem; font-size: 0.9rem;">
            Hesabınız yok mu? <a href="kayit.php" style="color: var(--secondary);">Kayıt Ol</a>
        </div>
    </div>
</div>
<?php require_once 'inc/footer.php'; ?>
