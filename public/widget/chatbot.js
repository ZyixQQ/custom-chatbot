(function () {
  'use strict';

  const WIDGET_COLOR     = '__WIDGET_COLOR__';
  const WIDGET_TITLE     = '__WIDGET_TITLE__';
  const WIDGET_POSITION  = '__WIDGET_POSITION__';
  const WELCOME_MESSAGE  = '__WELCOME_MESSAGE__';
  const CHATBOT_MODE     = '__CHATBOT_MODE__';
  const OFFLINE_MESSAGE  = '__OFFLINE_MESSAGE__';
  const API_BASE         = '__API_BASE_URL__';
  const SHOW_POWERED_BY  = __SHOW_POWERED_BY__;
  const AVATAR_URL       = '__AVATAR_URL__';
  const API_KEY         = new URLSearchParams((document.currentScript.src.split('?')[1] || '')).get('id');

  const STORAGE_KEY = 'sk_session_' + API_KEY;

  let sessionId     = localStorage.getItem(STORAGE_KEY) || null;
  let isOpen        = false;
  let isLoading     = false;
  let isWaiting     = false;
  let lastMessageId = 0;
  let pollInterval  = null;
  let unreadCount   = 0;

  // ─── 1. Styles ───────────────────────────────────────────────────────────────

  function injectStyles() {
    const pos = WIDGET_POSITION === 'bottom-left'
      ? 'left: 24px; right: auto;'
      : 'right: 24px;';

    const css = `
      #sk-toggle {
        position: fixed; bottom: 24px; ${pos}
        width: 56px; height: 56px; border-radius: 50%;
        background: ${WIDGET_COLOR}; border: none; cursor: pointer;
        box-shadow: 0 4px 16px rgba(0,0,0,0.18); z-index: 99999;
        display: flex; align-items: center; justify-content: center;
        transition: transform .2s;
      }
      #sk-toggle:hover { transform: scale(1.08); }
      #sk-toggle svg { width: 26px; height: 26px; fill: #fff; }
      #sk-badge {
        position: absolute; top: 2px; right: 2px;
        background: #ef4444; color: #fff; border-radius: 99px;
        font-size: 11px; font-weight: 700; min-width: 18px; height: 18px;
        display: none; align-items: center; justify-content: center; padding: 0 4px;
      }
      #sk-window {
        position: fixed; bottom: 92px; ${pos}
        width: 380px; height: 520px; background: #fff;
        border-radius: 16px; box-shadow: 0 8px 40px rgba(0,0,0,0.16);
        z-index: 99998; display: none; flex-direction: column; overflow: hidden;
        font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
        font-size: 14px;
      }
      #sk-header {
        background: ${WIDGET_COLOR}; color: #fff; padding: 14px 16px;
        display: flex; align-items: center; justify-content: space-between;
        flex-shrink: 0;
      }
      #sk-header span { font-weight: 600; font-size: 15px; }
      #sk-close {
        background: none; border: none; color: #fff; cursor: pointer;
        font-size: 20px; line-height: 1; padding: 0 4px;
      }
      #sk-status {
        background: #dcfce7; color: #166534; font-size: 12px; font-weight: 500;
        padding: 6px 14px; display: none; text-align: center; flex-shrink: 0;
      }
      #sk-messages {
        flex: 1; overflow-y: auto; padding: 14px 12px;
        display: flex; flex-direction: column; gap: 8px;
      }
      .sk-bubble {
        max-width: 78%; padding: 9px 13px; border-radius: 14px;
        line-height: 1.45; word-break: break-word;
      }
      .msg-user  { align-self: flex-end; background: ${WIDGET_COLOR}; color: #fff; border-bottom-right-radius: 4px; }
      .msg-bot   { align-self: flex-start; background: #f3f4f6; color: #111; border-bottom-left-radius: 4px; }
      .msg-agent { align-self: flex-start; background: #e0f2fe; color: #0c4a6e; border-bottom-left-radius: 4px; }
      .sk-waiting {
        align-self: flex-start; display: flex; gap: 5px;
        padding: 10px 14px; background: #f3f4f6; border-radius: 14px;
      }
      .sk-typing-label { font-size: 11px; color: #9ca3af; margin-left: 2px; align-self: center; }
      .sk-waiting span {
        width: 7px; height: 7px; background: #9ca3af; border-radius: 50%;
        animation: sk-bounce 1.4s ease-in-out infinite;
      }
      .sk-waiting span:nth-child(2) { animation-delay: .18s; }
      .sk-waiting span:nth-child(3) { animation-delay: .36s; }
      @keyframes sk-bounce {
        0%, 60%, 100% { transform: translateY(0) scale(0.85); opacity: .55; }
        30%            { transform: translateY(-5px) scale(1); opacity: 1;   }
      }
      #sk-footer { border-top: 1px solid #e5e7eb; flex-shrink: 0; background: #fff; }
      #sk-handoff-btn {
        display: none; width: 100%; padding: 8px; font-size: 12px;
        background: none; border: none; border-bottom: 1px solid #e5e7eb;
        color: ${WIDGET_COLOR}; cursor: pointer; text-decoration: underline;
      }
      #sk-form { display: flex; gap: 8px; padding: 10px 12px; align-items: flex-end; }
      #sk-input {
        flex: 1; border: 1.5px solid #e5e7eb; border-radius: 22px;
        padding: 9px 14px; resize: none; font-size: 14px;
        font-family: inherit; outline: none; max-height: 100px; overflow-y: auto;
        line-height: 1.4; transition: border-color .15s;
      }
      #sk-input:focus { border-color: ${WIDGET_COLOR}; box-shadow: 0 0 0 3px ${WIDGET_COLOR}22; }
      #sk-send {
        background: ${WIDGET_COLOR}; color: #fff; border: none;
        border-radius: 50%; width: 38px; height: 38px; cursor: pointer;
        flex-shrink: 0; display: flex; align-items: center; justify-content: center;
        transition: opacity .15s, transform .1s;
      }
      #sk-send:hover { opacity: .88; transform: scale(1.05); }
      #sk-send:disabled { opacity: .4; cursor: not-allowed; transform: none; }
      #sk-send svg { width: 17px; height: 17px; fill: #fff; }
      #sk-branding { text-align: center; font-size: 10px; color: #9ca3af; padding: 4px 0 8px; }
      @media (max-width: 480px) {
        #sk-window { width: 100vw; height: 100dvh; bottom: 0; right: 0; left: 0; border-radius: 0; }
        #sk-toggle { bottom: 16px; right: 16px; }
      }
    `;

    const style = document.createElement('style');
    style.textContent = css;
    document.head.appendChild(style);
  }

  // ─── 2. DOM ───────────────────────────────────────────────────────────────────

  function createWidget() {
    const toggle = document.createElement('button');
    toggle.id = 'sk-toggle';
    toggle.setAttribute('aria-label', 'Sohbeti aç');
    toggle.innerHTML = `
      <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
        <path d="M12 2C6.48 2 2 6.48 2 12c0 1.85.5 3.58 1.37 5.07L2 22l4.93-1.37A9.96 9.96 0 0 0 12 22c5.52 0 10-4.48 10-10S17.52 2 12 2z"/>
      </svg>
      <span id="sk-badge"></span>
    `;

    const win = document.createElement('div');
    win.id = 'sk-window';
    win.setAttribute('role', 'dialog');
    win.setAttribute('aria-label', WIDGET_TITLE);
    win.innerHTML = `
      <div id="sk-header">
        ${AVATAR_URL ? '<img src="' + escHtml(AVATAR_URL) + '" style="width:28px;height:28px;border-radius:50%;object-fit:cover;margin-right:8px;" alt="">' : ''}
        <span style="flex:1">${escHtml(WIDGET_TITLE)}</span>
        <button id="sk-close" aria-label="Kapat">&times;</button>
      </div>
      <div id="sk-status"></div>
      <div id="sk-messages" role="log" aria-live="polite"></div>
      <div id="sk-footer">
        ${CHATBOT_MODE === 'hybrid'
          ? '<button id="sk-handoff-btn">Temsilci ile konuş</button>'
          : ''}
        <form id="sk-form" novalidate>
          <textarea id="sk-input" rows="1" placeholder="Mesajınızı yazın..." aria-label="Mesaj"></textarea>
          <button id="sk-send" type="submit" aria-label="Gönder">
            <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path d="M2.01 21L23 12 2.01 3 2 10l15 2-15 2z"/></svg>
          </button>
        </form>
        ${SHOW_POWERED_BY ? '<div id="sk-branding">Powered by <strong>Chatbot</strong></div>' : ''}
      </div>
    `;

    document.body.appendChild(toggle);
    document.body.appendChild(win);

    toggle.addEventListener('click', toggleWidget);
    win.querySelector('#sk-close').addEventListener('click', toggleWidget);
    win.querySelector('#sk-form').addEventListener('submit', function (e) {
      e.preventDefault();
      sendMessage();
    });
    win.querySelector('#sk-input').addEventListener('keydown', function (e) {
      if (e.key === 'Enter' && ! e.shiftKey) {
        e.preventDefault();
        sendMessage();
      }
    });

    if (CHATBOT_MODE === 'hybrid') {
      const hb = win.querySelector('#sk-handoff-btn');
      if (hb) hb.addEventListener('click', requestHandoff);
    }
  }

  // ─── 3. Session ───────────────────────────────────────────────────────────────

  function initSession() {
    if (sessionId) {
      resumeSession();
      return;
    }
    fetch(API_BASE + '/chat/' + API_KEY + '/init', { method: 'POST' })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        sessionId = data.session_id;
        localStorage.setItem(STORAGE_KEY, sessionId);
        addMessage(WELCOME_MESSAGE, 'bot');

        if (CHATBOT_MODE === 'live') {
          addMessage(OFFLINE_MESSAGE, 'bot');
          setWaiting(true);
          startPolling();
        }
      })
      .catch(function () {
        addMessage('Bağlantı hatası. Lütfen sayfayı yenileyin.', 'bot');
      });
  }

  function resumeSession() {
    fetch(API_BASE + '/chat/' + API_KEY + '/poll?session_id=' + encodeURIComponent(sessionId) + '&after=0')
      .then(function (r) { return r.json(); })
      .then(function (data) {
        if (data.closed || data.error) {
          localStorage.removeItem(STORAGE_KEY);
          sessionId = null;
          initSession();
          return;
        }
        if (data.messages && data.messages.length > 0) {
          data.messages.forEach(function (m) {
            addMessage(m.content, m.role);
            lastMessageId = m.id;
          });
        } else {
          addMessage(WELCOME_MESSAGE, 'bot');
        }
        if (data.status === 'open' || data.status === 'agent') {
          setWaiting(true);
          startPolling();
        }
      })
      .catch(function () {
        localStorage.removeItem(STORAGE_KEY);
        sessionId = null;
        initSession();
      });
  }

  // ─── 4. Send ──────────────────────────────────────────────────────────────────

  function sendMessage() {
    const input = document.getElementById('sk-input');
    const msg   = input.value.trim();

    if (! msg || isLoading) return;
    if (isWaiting && CHATBOT_MODE === 'live') return;

    input.value = '';
    input.style.height = 'auto';
    addMessage(msg, 'user');
    setLoading(true);

    fetch(API_BASE + '/chat/' + API_KEY, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ session_id: sessionId, message: msg }),
    })
      .then(function (r) {
        if (r.status === 422) {
          return r.json().then(function (data) {
            if (data.error && data.error.toLowerCase().includes('closed')) {
              setLoading(false);
              localStorage.removeItem(STORAGE_KEY);
              sessionId = null;
              lastMessageId = 0;
              document.getElementById('sk-messages').innerHTML = '';
              initSession();
            }
            throw new Error(data.error || 'error');
          });
        }
        return r.json();
      })
      .then(function (data) {
        setLoading(false);

        if (data.reply) {
          addMessage(data.reply, 'bot');
        }

        // Polling'in bu yanıtı tekrar göstermemesi için lastMessageId'yi güncelle
        if (data.last_message_id) {
          lastMessageId = data.last_message_id;
        }

        if (data.handoff_triggered) {
          showStatus('Temsilci bağlanıyor...');
          setWaiting(true);
          startPolling();
          const hb = document.getElementById('sk-handoff-btn');
          if (hb) hb.style.display = 'none';
        } else if (data.waiting) {
          setWaiting(true);
          startPolling();
        }
      })
      .catch(function (err) {
        setLoading(false);
        if (err && err.message && err.message.toLowerCase().includes('closed')) return;
        addMessage('Bir hata oluştu. Lütfen tekrar deneyin.', 'bot');
      });
  }

  // ─── 5. Polling ───────────────────────────────────────────────────────────────

  function startPolling() {
    if (pollInterval) return;
    pollInterval = setInterval(doPoll, 3000);
  }

  function stopPolling() {
    clearInterval(pollInterval);
    pollInterval = null;
  }

  function doPoll() {
    if (! sessionId) return;

    fetch(API_BASE + '/chat/' + API_KEY + '/poll?session_id=' + encodeURIComponent(sessionId) + '&after=' + lastMessageId)
      .then(function (r) { return r.json(); })
      .then(function (data) {
        if (data.closed) {
          stopPolling();
          setWaiting(false);
          showStatus('Konuşma kapatıldı.');
          disableInput('Bu konuşma kapatıldı.');
          return;
        }

        if (data.messages && data.messages.length > 0) {
          var firstAgentSeen = false;

          data.messages.forEach(function (m) {
            addMessage(m.content, m.role);
            lastMessageId = m.id;

            if (m.role === 'agent' && ! firstAgentSeen) {
              firstAgentSeen = true;
            }
          });

          if (firstAgentSeen) {
            showStatus('Temsilci bağlandı ✓');
            setWaiting(false);
            if (CHATBOT_MODE === 'live') {
              enableInput();
            }
          }

          if (! isOpen) {
            unreadCount += data.messages.length;
            updateBadge();
          }
        }

        if (data.status === 'agent' && isWaiting) {
          setWaiting(false);
        }
      })
      .catch(function () { /* sessizce geç */ });
  }

  // ─── 6. Handoff ───────────────────────────────────────────────────────────────

  function requestHandoff() {
    fetch(API_BASE + '/chat/' + API_KEY + '/handoff', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ session_id: sessionId }),
    })
      .then(function (r) { return r.json(); })
      .then(function () {
        showStatus('Temsilci aranıyor, lütfen bekleyin...');
        setWaiting(true);
        startPolling();
        const hb = document.getElementById('sk-handoff-btn');
        if (hb) hb.style.display = 'none';
      });
  }

  // ─── 7. Helpers ───────────────────────────────────────────────────────────────

  function stripMarkdown(text) {
    return text
      .replace(/\*\*(.+?)\*\*/g, '$1')
      .replace(/\*(.+?)\*/g, '$1')
      .replace(/^#{1,6}\s+/gm, '')
      .replace(/^[-*+]\s+/gm, '• ')
      .replace(/`(.+?)`/g, '$1')
      .replace(/\[(.+?)\]\(.+?\)/g, '$1')
      .trim();
  }

  function addMessage(text, role) {
    const messages = document.getElementById('sk-messages');
    const waiting  = messages.querySelector('.sk-waiting');
    if (waiting) waiting.remove();

    const div = document.createElement('div');
    div.className = 'sk-bubble msg-' + role;

    if (role === 'agent') {
      div.innerHTML = '<strong>Temsilci:</strong> ' + escHtml(text);
    } else {
      div.textContent = role === 'bot' ? stripMarkdown(text) : text;
    }

    messages.appendChild(div);
    messages.scrollTop = messages.scrollHeight;
  }

  function setLoading(state) {
    isLoading = state;
    const send  = document.getElementById('sk-send');
    const input = document.getElementById('sk-input');

    if (state) {
      send.disabled  = true;
      input.disabled = true;
      const messages = document.getElementById('sk-messages');
      const dots = document.createElement('div');
      dots.className = 'sk-waiting';
      dots.innerHTML = '<span></span><span></span><span></span><span class="sk-typing-label">Yazıyor...</span>';
      messages.appendChild(dots);
      messages.scrollTop = messages.scrollHeight;
    } else {
      send.disabled  = false;
      input.disabled = false;
      const waiting = document.querySelector('.sk-waiting');
      if (waiting) waiting.remove();
    }
  }

  function setWaiting(state) {
    isWaiting = state;
    const input = document.getElementById('sk-input');
    if (! input) return;
    input.placeholder = state
      ? 'Temsilci bekleniyor...'
      : 'Mesajınızı yazın...';
  }

  function showStatus(text) {
    const el = document.getElementById('sk-status');
    if (! el) return;
    el.textContent = text;
    el.style.display = 'block';
    setTimeout(function () { el.style.display = 'none'; }, 4000);
  }

  function disableInput(placeholder) {
    const input = document.getElementById('sk-input');
    const send  = document.getElementById('sk-send');
    if (input) { input.disabled = true; input.placeholder = placeholder; }
    if (send)  { send.disabled = true; }
    stopPolling();
  }

  function enableInput() {
    const input = document.getElementById('sk-input');
    const send  = document.getElementById('sk-send');
    if (input) { input.disabled = false; input.placeholder = 'Mesajınızı yazın...'; }
    if (send)  { send.disabled = false; }
  }

  function updateBadge() {
    const badge = document.getElementById('sk-badge');
    if (! badge) return;
    if (unreadCount > 0) {
      badge.textContent  = unreadCount > 9 ? '9+' : unreadCount;
      badge.style.display = 'flex';
    } else {
      badge.style.display = 'none';
    }
  }

  function toggleWidget() {
    isOpen = ! isOpen;
    const win = document.getElementById('sk-window');
    win.style.display = isOpen ? 'flex' : 'none';

    if (isOpen) {
      unreadCount = 0;
      updateBadge();
      if (! sessionId) initSession();
      setTimeout(function () {
        document.getElementById('sk-input').focus();
      }, 100);
    }
  }

  function escHtml(str) {
    return String(str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  // ─── Boot ─────────────────────────────────────────────────────────────────────

  function boot() {
    if (! API_KEY) {
      console.warn('[Chatbot] Widget yüklenemedi: id parametresi eksik.');
      return;
    }
    injectStyles();
    createWidget();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
  } else {
    boot();
  }
})();
