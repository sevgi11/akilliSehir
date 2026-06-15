    </div> <!-- end .container -->
    
    <!-- Chatbot FAB -->
    <div class="chatbot-fab" id="chatbot-fab" title="Akıllı Asistan'a Sor">
        <i class="fa-solid fa-headset"></i>
    </div>

    <!-- Chatbot Modal/Window -->
    <div id="chatbot-window" class="glass-card" style="display: none; position: fixed; bottom: 100px; right: 30px; width: 350px; height: 500px; z-index: 1000; padding: 0; flex-direction: column; overflow: hidden; transform: translateY(20px); opacity: 0; transition: all 0.3s ease; box-shadow: 0 10px 30px rgba(0,0,0,0.15);">
        <div style="background: var(--primary); padding: 1rem; color: white; display: flex; justify-content: space-between; align-items: center;">
            <h3 style="margin:0; font-size:1.1rem;"><i class="fa-solid fa-headset"></i> Şehir Asistanı</h3>
            <button id="close-chatbot" style="background:none; border:none; color:white; cursor:pointer;"><i class="fa-solid fa-xmark fa-lg"></i></button>
        </div>
        <div id="chat-messages" style="flex:1; padding: 1rem; overflow-y: auto; display:flex; flex-direction:column; gap: 1rem; background: #f8f9fa;">
            <div style="align-self: flex-start; background: white; padding: 0.8rem; border-radius: 0 12px 12px 12px; max-width: 80%; border: 1px solid var(--border-color); font-size: 0.9rem; color: #333;">
                Merhaba! Ben İskenderun Belediyesi Akıllı Asistanı. Ulaşım hatları, nöbetçi eczaneler veya şehirdeki etkinlikler hakkında bana soru sorabilirsiniz. Size nasıl yardımcı olabilirim?
            </div>
        </div>
        <div style="padding: 1rem; background: white; border-top: 1px solid var(--border-color);">
            <form id="chat-form" style="display:flex; gap: 0.5rem;">
                <input type="text" id="chat-input" class="form-control" placeholder="Bir soru sorun..." style="margin-bottom:0;" autocomplete="off" required>
                <button type="submit" class="btn btn-primary" style="padding: 0.8rem;"><i class="fa-solid fa-paper-plane"></i></button>
            </form>
        </div>
    </div>

    <footer>
        <div class="footer-grid">
            <div class="footer-col">
                <h4 style="display: flex; align-items: center; gap: 0.5rem; color: white;">
                    <i class="fa-solid fa-city" style="color: var(--secondary);"></i> İskenderun
                </h4>
                <p style="color: #adb5bd; margin-top: 1rem; line-height: 1.6;">
                    Geleceğin şehir yönetimi anlayışıyla, teknolojiyi vatandaşımızın hizmetine sunuyoruz. Yenilikçi, şeffaf ve ulaşılabilir belediyecilik.
                </p>
            </div>
            <div class="footer-col">
                <h4>Hızlı Bağlantılar</h4>
                <ul>
                    <li><a href="/akilliSehir/index.php">Ana Sayfa</a></li>
                    <li><a href="/akilliSehir/ulasim.php">Ulaşım Rehberi</a></li>
                    <li><a href="/akilliSehir/duyurular.php">Duyurular</a></li>
                    <li><a href="/akilliSehir/panel/yorumlar.php">Fikir/Öneri Gönder</a></li>
                </ul>
            </div>
            <div class="footer-col">
                <h4>İletişim</h4>
                <ul style="color: #adb5bd; line-height: 1.8;">
                    <li><i class="fa-solid fa-location-dot" style="margin-right: 0.5rem;"></i> Savaş Mahallesi, Atatürk Bulvarı No:49, İskenderun/Hatay</li>
                    <li><i class="fa-solid fa-phone" style="margin-right: 0.5rem;"></i> 444 0 000 (Çağrı Merkezi)</li>
                    <li><i class="fa-solid fa-envelope" style="margin-right: 0.5rem;"></i> iletisim@iskenderun.bel.tr</li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; <?php echo date('Y'); ?> İskenderun Belediyesi. Tüm hakları saklıdır. | Bilgi İşlem Müdürlüğü</p>
        </div>
    </footer>

    <script src="/akilliSehir/js/main.js"></script>
</body>
</html>
