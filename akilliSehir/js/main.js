document.addEventListener('DOMContentLoaded', () => {
    const fab = document.getElementById('chatbot-fab');
    const windowEl = document.getElementById('chatbot-window');
    const closeBtn = document.getElementById('close-chatbot');
    const form = document.getElementById('chat-form');
    const input = document.getElementById('chat-input');
    const messages = document.getElementById('chat-messages');

    // Make sure it starts hidden properly
    windowEl.style.display = 'none';

    fab.addEventListener('click', () => {
        if(windowEl.style.display === 'none') {
            windowEl.style.display = 'flex';
            setTimeout(() => {
                windowEl.style.opacity = '1';
                windowEl.style.transform = 'translateY(0)';
            }, 10);
            input.focus();
        } else {
            closeChatbot();
        }
    });

    closeBtn.addEventListener('click', closeChatbot);

    function closeChatbot() {
        windowEl.style.opacity = '0';
        windowEl.style.transform = 'translateY(20px)';
        setTimeout(() => {
            windowEl.style.display = 'none';
        }, 300);
    }

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const msg = input.value.trim();
        if(!msg) return;

        // Add user message
        appendMessage(msg, 'user');
        input.value = '';

        // Show typing indicator
        const typingId = appendMessage('<i class="fa-solid fa-ellipsis fa-fade"></i>', 'bot', true);

        try {
            const formData = new FormData();
            formData.append('message', msg);
            
            const response = await fetch('/akilliSehir/inc/ajax_chatbot.php', {
                method: 'POST',
                body: formData
            });
            
            const result = await response.json();
            
            // Remove typing indicator
            document.getElementById(typingId).remove();
            
            if(result.success) {
                appendMessage(result.reply, 'bot');
                speakText(result.reply);
            } else {
                appendMessage('Üzgünüm, bir hata oluştu: ' + result.error, 'bot');
            }
        } catch (err) {
            document.getElementById(typingId).remove();
            appendMessage('Sunucu ile bağlantı kurulamadı.', 'bot');
        }
    });

    function speakText(text) {
        if ('speechSynthesis' in window) {
            // Remove HTML tags or markdown stars for speech
            const cleanText = text.replace(/<[^>]*>?/gm, '').replace(/\*/g, '');
            const utterance = new SpeechSynthesisUtterance(cleanText);
            utterance.lang = 'tr-TR';
            utterance.rate = 1.0;
            utterance.pitch = 1.0;
            window.speechSynthesis.speak(utterance);
        }
    }

    function appendMessage(text, sender, isHtml = false) {
        const div = document.createElement('div');
        const id = 'msg_' + Date.now();
        div.id = id;
        div.style.padding = '0.8rem';
        div.style.maxWidth = '80%';
        div.style.border = '1px solid var(--glass-border)';
        div.style.fontSize = '0.9rem';
        div.style.lineHeight = '1.4';
        
        if(sender === 'user') {
            div.style.alignSelf = 'flex-end';
            div.style.background = 'linear-gradient(135deg, rgba(56, 189, 248, 0.2), rgba(129, 140, 248, 0.2))';
            div.style.borderRadius = '12px 12px 0 12px';
            div.style.borderColor = 'rgba(56, 189, 248, 0.3)';
        } else {
            div.style.alignSelf = 'flex-start';
            div.style.background = 'var(--bg-card)';
            div.style.borderRadius = '12px 12px 12px 0';
        }
        
        if (isHtml) {
            div.innerHTML = text;
        } else {
            div.textContent = text;
        }
        
        messages.appendChild(div);
        messages.scrollTop = messages.scrollHeight;
        return id;
    }

    // ====== Notification Bell Dropdown Logic ======
    const bellBtn = document.getElementById('nav-notification-bell');
    const dropdownEl = document.getElementById('nav-notification-dropdown');
    const badgeEl = document.getElementById('nav-notification-badge');
    const listEl = document.getElementById('nav-notification-list');

    if (bellBtn && dropdownEl) {
        bellBtn.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            if (dropdownEl.style.display === 'none' || !dropdownEl.style.display) {
                dropdownEl.style.display = 'block';
                // Close chatbot if open
                if (windowEl && windowEl.style.display === 'flex') {
                    closeChatbot();
                }
            } else {
                dropdownEl.style.display = 'none';
            }
        });

        document.addEventListener('click', (e) => {
            if (!dropdownEl.contains(e.target) && e.target !== bellBtn && !bellBtn.contains(e.target)) {
                dropdownEl.style.display = 'none';
            }
        });

        // Fetch notifications based on geolocation
        let lastLat = null;
        let lastLng = null;

        function updateBellDropdown(data) {
            if (!data.success) {
                listEl.innerHTML = '<p style="text-align: center; color: var(--danger); font-size: 0.8rem; padding: 1rem 0; margin: 0;">Yüklenemedi</p>';
                return;
            }

            const general = data.general || [];
            const nearby = data.nearby || [];
            const totalCount = general.length + nearby.length;

            if (totalCount === 0) {
                listEl.innerHTML = '<p style="text-align: center; color: var(--text-muted); font-size: 0.8rem; padding: 1.5rem 0; margin: 0;"><i class="fa-solid fa-bell-slash" style="opacity: 0.5; display: block; margin-bottom: 0.3rem;"></i> Yeni bildirim bulunmuyor.</p>';
                badgeEl.style.display = 'none';
                badgeEl.textContent = '0';
                return;
            }

            // Update badge count
            badgeEl.textContent = totalCount;
            badgeEl.style.display = 'inline-block';

            // Populate list
            listEl.innerHTML = '';

            // Add nearby first
            nearby.forEach(item => {
                const itemDiv = document.createElement('div');
                itemDiv.style.padding = '0.8rem 1rem';
                itemDiv.style.borderBottom = '1px solid var(--border-color)';
                itemDiv.style.background = 'rgba(26, 86, 219, 0.03)';
                
                let distStr = '';
                if (item.distance !== undefined && item.distance !== null) {
                    const distanceVal = parseFloat(item.distance);
                    const dist = distanceVal < 1000 ? (Math.round(distanceVal) + 'm') : ((distanceVal / 1000).toFixed(1) + 'km');
                    distStr = `<span style="font-size: 0.72rem; color: var(--success); font-weight: 600; white-space: nowrap;"><i class="fa-solid fa-location-crosshairs"></i> ${dist}</span>`;
                }

                itemDiv.innerHTML = `
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 0.5rem; margin-bottom: 0.2rem;">
                        <strong style="font-size: 0.82rem; color: var(--text-main);">${item.title}</strong>
                        ${distStr}
                    </div>
                    <p style="font-size: 0.78rem; color: var(--text-muted); margin: 0 0 0.3rem 0; line-height: 1.4;">${item.message}</p>
                    <span style="font-size: 0.7rem; color: var(--text-muted);"><i class="fa-regular fa-clock"></i> ${new Date(item.created_at).toLocaleDateString('tr-TR')}</span>
                `;
                listEl.appendChild(itemDiv);
            });

            // Add general notifications
            general.forEach(item => {
                const itemDiv = document.createElement('div');
                itemDiv.style.padding = '0.8rem 1rem';
                itemDiv.style.borderBottom = '1px solid var(--border-color)';
                
                itemDiv.innerHTML = `
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 0.5rem; margin-bottom: 0.2rem;">
                        <strong style="font-size: 0.82rem; color: var(--text-main);">${item.title}</strong>
                        <span style="font-size: 0.72rem; color: var(--primary); font-weight: 600; white-space: nowrap;"><i class="fa-solid fa-globe"></i> Genel</span>
                    </div>
                    <p style="font-size: 0.78rem; color: var(--text-muted); margin: 0 0 0.3rem 0; line-height: 1.4;">${item.message}</p>
                    <span style="font-size: 0.7rem; color: var(--text-muted);"><i class="fa-regular fa-clock"></i> ${new Date(item.created_at).toLocaleDateString('tr-TR')}</span>
                `;
                listEl.appendChild(itemDiv);
            });
        }

        function fetchNotifications() {
            let url = '/akilliSehir/inc/ajax_notifications.php';
            if (lastLat !== null && lastLng !== null) {
                url += `?lat=${lastLat}&lng=${lastLng}`;
            }

            fetch(url)
                .then(r => r.json())
                .then(data => {
                    updateBellDropdown(data);
                })
                .catch(err => {
                    console.error('Dropdown bildirim hatası:', err);
                });
        }

        // Try getting geolocation
        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    lastLat = pos.coords.latitude;
                    lastLng = pos.coords.longitude;
                    fetchNotifications();
                },
                () => {
                    fetchNotifications();
                },
                { enableHighAccuracy: true, timeout: 8000 }
            );
        } else {
            fetchNotifications();
        }

        // Poll every 60 seconds
        setInterval(fetchNotifications, 60000);
    }
});
