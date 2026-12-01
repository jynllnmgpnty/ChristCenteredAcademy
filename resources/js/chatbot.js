/* ================================================================
   CCA CHATBOT — Knowledgeable & Formal CCA Academic Assistant
   Natural Conversational AI & Live Administrator Support Handoff
   Christ Centered Academy of Lipa City Inc.
   ================================================================ */

document.addEventListener('DOMContentLoaded', () => {
    initHandbookChatbot();
});

function initHandbookChatbot() {
    const wrapper = document.getElementById('chatbot-wrapper');
    const toggle = document.getElementById('chatbot-toggle');
    const window_ = document.getElementById('chatbot-window');
    const input = document.getElementById('chatbot-input');
    const sendBtn = document.getElementById('chatbot-send');
    const messages = document.getElementById('chatbot-messages');
    const closeBtn = document.getElementById('chatbot-close-btn');
    const expandBtn = document.getElementById('chatbot-expand-btn');
    const refreshBtn = document.getElementById('chatbot-refresh-btn');
    const statusIndicator = document.getElementById('chatbot-status-indicator');
    const headerTitle = document.getElementById('chatbot-header-title');
    const unreadBadge = document.getElementById('chatbot-unread-badge');

    if (!toggle || !window_ || !input || !sendBtn || !messages) return;
    if (wrapper.dataset.chatbotInitialized === 'true') return;
    wrapper.dataset.chatbotInitialized = 'true';

    let isOpen = false;
    let isHydratingState = false;
    let unreadCount = 0;
    let conversationId = getOrCreateConversationId();
    let lastUserQuery = '';

    const authName = wrapper?.getAttribute('data-auth-name') || '';
    const authEmail = wrapper?.getAttribute('data-auth-email') || '';
    const authRole = wrapper?.getAttribute('data-auth-role') || 'guest';
    const STATE_STORAGE_KEY = `cca_chatbot_state_${authRole}`;

    let persistedMessages = [];

    /* ---- Live Administrator Chat Transfer Session State ---- */
    const liveChatSession = {
        active: false,
        transferId: null,
        transferToken: null,
        status: null, // 'pending', 'acknowledged', 'expired', 'cancelled', 'closed'
        remainingSeconds: 600,
        adminName: null,
        pollInterval: null,
        timerInterval: null,
        renderedMessageKeys: new Set(),
        hasJoinedNoticeShown: false
    };

    function persistChatbotState() {
        if (isHydratingState) return;
        try {
            const payload = {
                conversationId,
                messages: persistedMessages.slice(-24),
                liveChat: {
                    active: liveChatSession.active,
                    transferId: liveChatSession.transferId,
                    transferToken: liveChatSession.transferToken,
                    status: liveChatSession.status,
                    adminName: liveChatSession.adminName,
                    hasJoinedNoticeShown: liveChatSession.hasJoinedNoticeShown
                }
            };
            sessionStorage.setItem(STATE_STORAGE_KEY, JSON.stringify(payload));
        } catch (e) {}
    }

    function updateUnreadBadge() {
        if (!unreadBadge) return;
        if (unreadCount > 0 && !isOpen) {
            unreadBadge.textContent = unreadCount > 9 ? '9+' : String(unreadCount);
            unreadBadge.style.display = 'inline-flex';
        } else {
            unreadBadge.style.display = 'none';
            unreadBadge.textContent = '0';
        }
    }

    function incrementUnreadBadge() {
        if (isOpen) return;
        unreadCount += 1;
        updateUnreadBadge();
    }

    function clearUnreadBadge() {
        unreadCount = 0;
        updateUnreadBadge();
    }

    /* ---- Generate or Retrieve Conversation ID ---- */
    function getOrCreateConversationId() {
        let id = sessionStorage.getItem('cca_chatbot_conv_id');
        if (!id) {
            id = 'conv_' + Date.now() + '_' + Math.random().toString(36).substring(2, 9);
            sessionStorage.setItem('cca_chatbot_conv_id', id);
        }
        return id;
    }

    function resetConversation() {
        if (liveChatSession.active) {
            cancelLiveChatTransfer(false);
        }
        liveChatSession.hasJoinedNoticeShown = false;
        liveChatSession.renderedMessageKeys.clear();
        liveChatSession.transferId = null;
        liveChatSession.transferToken = null;
        liveChatSession.status = null;
        persistedMessages = [];
        try { sessionStorage.removeItem(STATE_STORAGE_KEY); } catch (e) {}
        conversationId = 'conv_' + Date.now() + '_' + Math.random().toString(36).substring(2, 9);
        sessionStorage.setItem('cca_chatbot_conv_id', conversationId);
        messages.innerHTML = '';
        showWelcomeMessage();
        input.value = '';
        input.style.height = 'auto';
        sendBtn.classList.remove('has-text');
        input.focus();
    }

    /* ---- Fullscreen / Expand Handlers ---- */
    let isFullscreen = sessionStorage.getItem('cca_chatbot_fullscreen') === 'true';

    function setFullscreenState(fullscreen) {
        isFullscreen = Boolean(fullscreen);
        sessionStorage.setItem('cca_chatbot_fullscreen', isFullscreen ? 'true' : 'false');

        if (isFullscreen) {
            window_.classList.add('is-fullscreen');
            wrapper?.classList.add('is-fullscreen');
            document.body.classList.add('chatbot-fullscreen-open');
            if (expandBtn) {
                expandBtn.title = 'Restore window size';
                expandBtn.setAttribute('aria-label', 'Restore window size');
                const maxIcon = expandBtn.querySelector('.icon-maximize');
                const resIcon = expandBtn.querySelector('.icon-restore');
                if (maxIcon) maxIcon.style.display = 'none';
                if (resIcon) resIcon.style.display = 'block';
            }
        } else {
            window_.classList.remove('is-fullscreen');
            wrapper?.classList.remove('is-fullscreen');
            document.body.classList.remove('chatbot-fullscreen-open');
            if (expandBtn) {
                expandBtn.title = 'Expand to fullscreen';
                expandBtn.setAttribute('aria-label', 'Expand to fullscreen');
                const maxIcon = expandBtn.querySelector('.icon-maximize');
                const resIcon = expandBtn.querySelector('.icon-restore');
                if (maxIcon) maxIcon.style.display = 'block';
                if (resIcon) resIcon.style.display = 'none';
            }
        }

        // Scroll messages smoothly and refocus input
        setTimeout(() => {
            messages.scrollTop = messages.scrollHeight;
            if (isOpen) input.focus();
        }, 120);
    }

    function toggleFullscreen() {
        setFullscreenState(!isFullscreen);
    }

    if (expandBtn) {
        expandBtn.addEventListener('click', toggleFullscreen);
    }

    /* ---- Open / Close Handlers ---- */
    function openChat() {
        if (isOpen) return;
        isOpen = true;
        clearUnreadBadge();
        toggle.classList.add('active');
        toggle.setAttribute('aria-expanded', 'true');
        window_.classList.add('active');
        window_.setAttribute('aria-hidden', 'false');

        if (isFullscreen) {
            setFullscreenState(true);
        }

        if (messages.children.length === 0) {
            showWelcomeMessage();
        }

        setTimeout(() => {
            scrollToBottom();
            input.focus();
        }, 250);
    }

    function closeChat() {
        if (!isOpen) return;
        isOpen = false;
        toggle.classList.remove('active');
        toggle.setAttribute('aria-expanded', 'false');
        window_.classList.remove('active');
        window_.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('chatbot-fullscreen-open');

        // Reset fullscreen mode upon closing so the floating launcher toggle is always visible and restored
        setFullscreenState(false);
        setTimeout(() => toggle.focus(), 50);
    }

    function toggleChat() {
        if (isOpen) closeChat();
        else openChat();
    }

    toggle.addEventListener('click', toggleChat);
    if (closeBtn) closeBtn.addEventListener('click', closeChat);

    /* ---- Escape key: exit fullscreen first, or close chat ---- */
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && isOpen) {
            if (isFullscreen) {
                setFullscreenState(false);
            } else {
                closeChat();
            }
        }
    });

    /* ---- Restart Button ---- */
    if (refreshBtn) {
        refreshBtn.addEventListener('click', resetConversation);
    }

    /* ---- Textarea Auto-expand & Send Handlers ---- */
    input.addEventListener('input', () => {
        input.style.height = 'auto';
        input.style.height = Math.min(input.scrollHeight, 120) + 'px';

        if (input.value.trim().length > 0) {
            sendBtn.classList.add('has-text');
        } else {
            sendBtn.classList.remove('has-text');
        }
    });

    sendBtn.addEventListener('click', () => sendMessage());

    input.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            sendMessage();
        }
    });

    /* ---- Submit direct message from suggestion chip ---- */
    function submitDirectMessage(customText) {
        if (!customText) return;
        if (customText.includes('Live Chat with Admin') || customText.includes('Start Live Chat') || customText.includes('Connect with Admin')) {
            renderHandoffCard(null, lastUserQuery || 'Inquiry regarding CCA academic programs or policies');
            return;
        }
        input.value = customText;
        sendMessage();
    }

    /* ============================================================
       SEND MESSAGE (Natural Language -> RAG Backend or Live Chat)
    ============================================================ */
    async function sendMessage() {
        const text = input.value.trim();
        if (!text) return;

        lastUserQuery = text;
        const userBubbleWrap = appendMessage(text, 'user');
        input.value = '';
        input.style.height = 'auto';
        sendBtn.classList.remove('has-text');

        // Check if currently connected in an acknowledged Live Chat session with an Admin
        if (liveChatSession.active && liveChatSession.status === 'acknowledged') {
            await sendLiveChatMessage(text, userBubbleWrap);
            return;
        }

        showTyping();

        try {
            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

            const response = await fetch('/api/chatbot/query', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': token || ''
                },
                body: JSON.stringify({
                    message: text,
                    conversationId: conversationId,
                    role: authRole
                })
            });

            if (response.status === 429) {
                removeTyping();
                let retryAfter = response.headers.get('Retry-After') || 60;
                let notice = '';
                let suggestions = ['Admission Requirements', 'Tuition & Fees', 'Academic Programs'];

                try {
                    const errData = await response.json();
                    if (errData.reply) notice = errData.reply;
                    if (errData.retryAfter) retryAfter = errData.retryAfter;
                    if (Array.isArray(errData.suggestions)) suggestions = errData.suggestions;
                } catch (_) {}

                if (!notice) {
                    notice = `⏳ **Mabilis po ang inyong pagpapadala ng mensahe / You're sending messages too quickly.**\n\n` +
                        `Pakiusap pong maghintay nang mga **${retryAfter} segundo** bago magpadala muli ng tanong. Salamat po sa inyong pasensya! 😊\n\n` +
                        `*(Please wait a moment before sending another message. Thank you for your patience!)*`;
                }

                appendMessage(notice, 'bot', false, text, suggestions);
                scrollToBottom();
                return;
            }

            if (response.status === 422) {
                removeTyping();
                const errData = await response.json().catch(() => ({}));
                appendMessage(errData.message || 'Please keep your message under 1,000 characters.', 'bot', false, text, []);
                scrollToBottom();
                return;
            }

            if (!response.ok) {
                throw new Error('Server returned status ' + response.status);
            }

            const data = await response.json();
            removeTyping();

            const rawReply = data.reply || data.answer || "I apologize, but I do not have enough specific information available to answer that accurately. Would you like me to connect you with a CCA administrator who can assist you?";
            const offerHandoff = Boolean(data.offerHandoff);
            const suggestions = Array.isArray(data.suggestions) ? data.suggestions : [];

            appendMessage(rawReply, 'bot', offerHandoff, text, suggestions, { logId: data.logId || null });

        } catch (err) {
            removeTyping();
            console.warn('Chatbot API request failed, using natural local fallback:', err);
            const fallback = getLocalHandbookResponse(text, authRole);
            appendMessage(fallback.reply, 'bot', fallback.offerHandoff, text, fallback.suggestions || []);
        }

        scrollToBottom();
    }

    /* ---- Submit Bot Helpfulness Vote ---- */
    async function submitBotFeedback(logId, feedback, containerEl) {
        if (!logId) return;
        const btns = containerEl.querySelectorAll('.chat-feedback-btn');
        btns.forEach(b => { b.disabled = true; });
        try {
            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            const res = await fetch('/api/chatbot/feedback', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': token || ''
                },
                body: JSON.stringify({ logId, feedback })
            });
            if (res.ok) {
                btns.forEach(b => {
                    if (b.dataset.vote === feedback) {
                        b.classList.add('is-selected');
                    }
                });
                const label = containerEl.querySelector('.chat-feedback-status');
                if (label) label.textContent = 'Thank you for your feedback!';
            } else {
                btns.forEach(b => { b.disabled = false; });
            }
        } catch (e) {
            btns.forEach(b => { b.disabled = false; });
        }
    }

    /* ---- Append Message Bubble ---- */
    function appendMessage(text, sender, offerHandoff = false, lastUserQuery = '', suggestions = [], options = {}) {
        const wrap = document.createElement('div');
        wrap.className = `chat-bubble-wrap ${sender}`;

        if (sender === 'bot') {
            const avatar = document.createElement('div');
            avatar.className = 'chat-avatar';
            avatar.innerHTML = `<img src="/images/chatbot.gif" alt="Marjuru" style="width:28px;height:28px;object-fit:contain;">`;
            wrap.appendChild(avatar);
        } else if (sender === 'admin') {
            const avatar = document.createElement('div');
            avatar.className = 'chat-avatar admin-avatar';
            avatar.innerHTML = `<div style="width:28px;height:28px;border-radius:50%;background:#07095a;color:#ffde1b;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:0.75rem;border:1.5px solid #ffde1b;box-shadow:0 2px 6px rgba(7,9,90,0.3);">CCA</div>`;
            wrap.appendChild(avatar);
            incrementUnreadBadge();
        }

        const bubble = document.createElement('div');
        bubble.className = `chat-message ${sender}`;

        // Format Markdown text to HTML cleanly
        const formattedHtml = formatMarkdown(text);
        bubble.innerHTML = formattedHtml;

        // Render Quick Reply Suggestion Chips if provided
        if (sender === 'bot' && suggestions && suggestions.length > 0) {
            const suggestionsContainer = document.createElement('div');
            suggestionsContainer.className = 'chat-suggestions';

            suggestions.forEach(suggestionText => {
                const chip = document.createElement('button');
                chip.type = 'button';
                chip.className = 'chat-suggestion';
                chip.textContent = suggestionText;
                chip.addEventListener('click', () => {
                    submitDirectMessage(suggestionText);
                });
                suggestionsContainer.appendChild(chip);
            });

            bubble.appendChild(suggestionsContainer);
        }

        // Render Live Chat Handoff Button if administrator assistance is appropriate
        if (sender === 'bot' && offerHandoff) {
            const handoffWrap = document.createElement('div');
            handoffWrap.className = 'chat-handoff-container';

            const handoffBtn = document.createElement('button');
            handoffBtn.type = 'button';
            handoffBtn.className = 'chat-handoff-btn';
            handoffBtn.innerHTML = `
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                </svg>
                <span>💬 Live Chat with CCA Administration</span>
            `;

            handoffBtn.addEventListener('click', () => {
                renderHandoffCard(bubble, lastUserQuery);
                handoffBtn.remove();
            });

            handoffWrap.appendChild(handoffBtn);
            bubble.appendChild(handoffWrap);
        }

        // Render Helpfulness Feedback Micro-Buttons for tracked server responses
        if (sender === 'bot' && options.logId) {
            const feedbackRow = document.createElement('div');
            feedbackRow.className = 'chat-feedback-row';
            feedbackRow.innerHTML = `
                <span class="chat-feedback-status">Helpful?</span>
                <button type="button" class="chat-feedback-btn" data-vote="helpful" aria-label="Mark reply as helpful">👍</button>
                <button type="button" class="chat-feedback-btn" data-vote="unhelpful" aria-label="Mark reply as unhelpful">👎</button>
            `;
            feedbackRow.querySelectorAll('.chat-feedback-btn').forEach(btn => {
                btn.addEventListener('click', () => submitBotFeedback(options.logId, btn.dataset.vote, feedbackRow));
            });
            bubble.appendChild(feedbackRow);
        }

        wrap.appendChild(bubble);

        const ts = document.createElement('div');
        ts.className = 'chat-timestamp';
        ts.textContent = options.timestamp || formatTime(new Date());
        wrap.appendChild(ts);

        messages.appendChild(wrap);
        if (!isHydratingState) {
            persistedMessages.push({
                text,
                sender,
                offerHandoff: Boolean(offerHandoff),
                lastUserQuery,
                suggestions,
                timestamp: ts.textContent
            });
            persistChatbotState();
        }
        scrollToBottom();
        return wrap;
    }

    /* ---- Append System/Notice Card in Chat Stream ---- */
    function appendLiveNotice(text, type = 'info', id = null) {
        if (id && document.getElementById(id)) {
            return document.getElementById(id);
        }

        // Deduplicate consecutive identical notices in the message stream
        const lastCard = messages.querySelector('.chat-bubble-wrap.bot:last-child .chat-live-notice-card');
        const cleanText = text.replace(/[*_#]/g, '').trim();
        if (lastCard && lastCard.dataset.rawNotice === cleanText) {
            return lastCard.parentElement;
        }

        const wrap = document.createElement('div');
        wrap.className = 'chat-bubble-wrap bot';
        if (id) wrap.id = id;

        const card = document.createElement('div');
        card.className = 'chat-live-notice-card';
        card.dataset.rawNotice = cleanText;
        card.style.width = '100%';
        card.style.margin = '6px 0';
        card.style.padding = '10px 14px';
        card.style.borderRadius = '10px';
        card.style.fontSize = '0.82rem';
        card.style.lineHeight = '1.45';

        if (type === 'warning') {
            card.style.background = '#fef2f2';
            card.style.border = '1.5px solid #fecaca';
            card.style.color = '#991b1b';
        } else if (type === 'success') {
            card.style.background = '#ecfdf5';
            card.style.border = '1.5px solid #a7f3d0';
            card.style.color = '#065f46';
        } else {
            card.style.background = '#eff6ff';
            card.style.border = '1.5px solid #bfdbfe';
            card.style.color = '#1e40af';
        }

        card.innerHTML = formatMarkdown(text);
        wrap.appendChild(card);
        messages.appendChild(wrap);
        scrollToBottom();
        return wrap;
    }

    /* ---- Render Administrator Live Chat Transfer Request Card ---- */
    function renderHandoffCard(targetBubble, userConcern = '') {
        if (!targetBubble) {
            const wrap = document.createElement('div');
            wrap.className = 'chat-bubble-wrap bot';
            const avatar = document.createElement('div');
            avatar.className = 'chat-avatar';
            avatar.innerHTML = `<img src="/images/chatbot.gif" alt="Marjuru" style="width:28px;height:28px;object-fit:contain;">`;
            wrap.appendChild(avatar);
            targetBubble = document.createElement('div');
            targetBubble.className = 'chat-message bot';
            targetBubble.innerHTML = "<p>Certainly! You may permit transferring this chat to a CCA Administrator below:</p>";
            wrap.appendChild(targetBubble);
            messages.appendChild(wrap);
        }

        const card = document.createElement('div');
        card.className = 'chat-handoff-card';
        card.innerHTML = `
            <div class="chat-handoff-card-header">
                <div class="chat-handoff-card-title">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#143a91" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                        <circle cx="9" cy="7" r="4"></circle>
                        <path d="M22 21v-2a4 4 0 0 0-3-3.87"></path>
                        <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                    </svg>
                    <span>Connect to Live Chat with Admin</span>
                </div>
            </div>
            <p style="font-size:0.8rem; color:#475569; margin:0 0 10px 0; line-height:1.4;">
                Would you like to transfer this chat to a CCA Administrator? Once transferred, an administrator will be notified to accept and join your live chat (within a 10-minute window).
            </p>
            <form class="chat-handoff-form" onsubmit="return false;">
                <div class="chat-handoff-field">
                    <label>Your Name *</label>
                    <input type="text" class="handoff-name" value="${escapeHtml(authName)}" placeholder="e.g. Juan Dela Cruz" required>
                </div>
                <div class="chat-handoff-field">
                    <label>Email Address *</label>
                    <input type="email" class="handoff-email" value="${escapeHtml(authEmail)}" placeholder="e.g. juandelacruz@gmail.com" required>
                </div>
                <div class="chat-handoff-field">
                    <label>Contact Number (Optional)</label>
                    <input type="tel" class="handoff-phone" placeholder="e.g. 0912 345 6789">
                </div>
                <div class="chat-handoff-field">
                    <label>Specific Inquiry / Question *</label>
                    <textarea class="handoff-concern" rows="2" placeholder="Briefly describe your inquiry..." required>${escapeHtml(userConcern)}</textarea>
                </div>
                <button type="button" class="chat-handoff-submit-btn">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="22" y1="2" x2="11" y2="13"></line><polygon points="22 2 15 22 11 13 2 9 22 2"></polygon></svg>
                    <span>Permit & Start Live Chat</span>
                </button>
            </form>
            <div class="chat-handoff-direct-info">
                <strong>Direct Office Inquiries:</strong><br>
                📞 (043) 404-9927 • ✉️ ccalipainc@gmail.com<br>
                🕒 Mon–Fri 6:30 AM – 5:30 PM
            </div>
        `;

        const submitBtn = card.querySelector('.chat-handoff-submit-btn');
        const nameInput = card.querySelector('.handoff-name');
        const emailInput = card.querySelector('.handoff-email');
        const phoneInput = card.querySelector('.handoff-phone');
        const concernInput = card.querySelector('.handoff-concern');

        const errorBanner = document.createElement('div');
        errorBanner.className = 'chat-handoff-error';
        errorBanner.style.display = 'none';
        errorBanner.setAttribute('role', 'alert');
        submitBtn.parentElement.insertBefore(errorBanner, submitBtn);

        submitBtn.addEventListener('click', async () => {
            const name = nameInput.value.trim();
            const email = emailInput.value.trim();
            const phone = phoneInput.value.trim();
            const concern = concernInput.value.trim();

            if (!name || !email || !concern) {
                errorBanner.textContent = 'Please provide your name, email address, and specific concern.';
                errorBanner.style.display = 'block';
                return;
            }
            errorBanner.style.display = 'none';

            submitBtn.disabled = true;
            submitBtn.innerHTML = `<span>Forwarding request to administrator...</span>`;

            try {
                const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                const response = await fetch('/api/chatbot/transfer/request', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': token || ''
                    },
                    body: JSON.stringify({
                        name,
                        email,
                        phone,
                        concern,
                        conversationId
                    })
                });

                const resData = await response.json().catch(() => ({}));

                if (response.ok && resData.success) {
                    liveChatSession.renderedMessageKeys.clear();
                    liveChatSession.hasJoinedNoticeShown = false;
                    liveChatSession.transferId = resData.transferId;
                    liveChatSession.transferToken = resData.transferToken || null;
                    liveChatSession.active = true;
                    liveChatSession.status = 'pending';
                    liveChatSession.remainingSeconds = resData.timeLimitSeconds || 600;
                    liveChatSession.queuePosition = resData.queuePosition || 1;
                    liveChatSession.totalInQueue = resData.totalInQueue || 1;
                    liveChatSession.peopleAhead = resData.peopleAhead || 0;
                    liveChatSession.estimatedWaitMinutes = resData.estimatedWaitMinutes || 0;
                    persistChatbotState();

                    card.innerHTML = `
                        <div class="chat-transfer-waiting" id="transfer-waiting-box">
                            <div style="display:flex; align-items:center; justify-content:space-between; gap:8px; margin-bottom:8px;">
                                <div style="display:flex; align-items:center; gap:8px;">
                                    <span id="chat-queue-dot" style="width:10px; height:10px; border-radius:50%; background:${resData.queuePosition > 1 ? '#3b82f6' : '#f59e0b'}; display:inline-block; box-shadow:0 0 0 3px ${resData.queuePosition > 1 ? 'rgba(59,130,246,0.25)' : 'rgba(245,158,11,0.25)'};"></span>
                                    <strong id="chat-queue-title" style="color:#07095a; font-size:0.88rem;">
                                        ${resData.queuePosition > 1 ? `Live Chat Queue: Position #${resData.queuePosition}` : 'Request Sent to CCA Administration'}
                                    </strong>
                                </div>
                                <span id="chat-queue-badge" style="background:${resData.queuePosition > 1 ? '#eff6ff' : '#fef3c7'}; color:${resData.queuePosition > 1 ? '#1d4ed8' : '#92400e'}; font-size:0.7rem; font-weight:800; padding:2px 8px; border-radius:12px; border:1px solid ${resData.queuePosition > 1 ? '#bfdbfe' : '#fde68a'};">
                                    ${resData.queuePosition > 1 ? `In Queue: #${resData.queuePosition} of ${resData.totalInQueue}` : 'Next in Line'}
                                </span>
                            </div>

                            <p id="chat-queue-desc" style="font-size:0.8rem; color:#475569; margin:0 0 10px 0; line-height:1.4;">
                                ${resData.queuePosition > 1
                            ? `There are <strong>${resData.peopleAhead}</strong> inquirer(s) ahead of you. An administrator will attend to you as soon as prior live chats conclude.`
                            : 'School administrators have been notified. Please hold on while an administrator acknowledges and joins this live chat session.'}
                            </p>

                            <div id="chat-queue-timer-wrap" style="display:flex; align-items:center; justify-content:space-between; background:${resData.queuePosition > 1 ? '#f8fafc' : '#eff6ff'}; border:1px solid ${resData.queuePosition > 1 ? '#e2e8f0' : '#bfdbfe'}; border-radius:10px; padding:10px 14px; margin-bottom:10px;">
                                <span id="chat-queue-timer-label" style="font-size:0.78rem; font-weight:700; color:${resData.queuePosition > 1 ? '#475569' : '#1e40af'};">
                                    ${resData.queuePosition > 1 ? 'Estimated Wait Time:' : 'Waiting for Acknowledgment:'}
                                </span>
                                <span class="chat-countdown" id="chat-transfer-countdown" style="font-size:1.15rem; font-weight:800; font-family:monospace; color:${resData.queuePosition > 1 ? '#1e293b' : '#dc2626'};">
                                    ${resData.queuePosition > 1 ? `~${resData.estimatedWaitMinutes} min` : '10:00'}
                                </span>
                            </div>

                            <div style="display:flex; justify-content:space-between; align-items:center;">
                                <button type="button" class="chat-cancel-transfer-btn" id="chat-cancel-btn" style="background:#f1f5f9; border:1px solid #cbd5e1; border-radius:6px; padding:5px 12px; font-size:0.75rem; font-weight:600; color:#64748b; cursor:pointer;">
                                    ${resData.queuePosition > 1 ? 'Leave Queue' : 'Cancel Request'}
                                </button>
                                <span style="font-size:0.7rem; color:#94a3b8;">Ref: ${escapeHtml(resData.transferId)}</span>
                            </div>
                        </div>
                    `;

                    const cancelBtn = card.querySelector('#chat-cancel-btn');
                    if (cancelBtn) {
                        cancelBtn.addEventListener('click', () => {
                            cancelLiveChatTransfer(true);
                            card.remove();
                        });
                    }

                    if (resData.queuePosition <= 1) {
                        startCountdownTimer();
                    }
                    startStatusPolling();

                } else {
                    throw new Error(resData.message || 'Submission failed');
                }
            } catch (err) {
                console.error('Live chat transfer error:', err);
                card.innerHTML = `
                    <div style="font-size:0.8rem; color:#dc2626; line-height:1.4;">
                        Your live chat request could not be sent online at this moment.<br>
                        Please contact the CCA Business Office directly at <strong>(043) 404-9927</strong> or <strong>ccalipainc@gmail.com</strong>.
                    </div>
                `;
            }

            scrollToBottom();
        });

        targetBubble.appendChild(card);
        scrollToBottom();
    }

    /* ---- Format Seconds to MM:SS ---- */
    function formatTimeMinutesSeconds(totalSeconds) {
        const s = Math.max(0, Math.floor(totalSeconds));
        const mins = Math.floor(s / 60);
        const secs = s % 60;
        return String(mins).padStart(2, '0') + ':' + String(secs).padStart(2, '0');
    }

    /* ---- Start 10-Minute Countdown Timer ---- */
    function startCountdownTimer() {
        if (liveChatSession.timerInterval) clearInterval(liveChatSession.timerInterval);

        liveChatSession.timerInterval = setInterval(() => {
            liveChatSession.remainingSeconds -= 1;
            const el = document.getElementById('chat-transfer-countdown');
            if (el && liveChatSession.queuePosition <= 1) {
                el.textContent = formatTimeMinutesSeconds(liveChatSession.remainingSeconds);
            }

            if (liveChatSession.remainingSeconds <= 0) {
                handleLiveChatExpired();
            }
        }, 1000);
    }

    /* ---- Update Queue Position in UI ---- */
    function handleQueuePositionUpdate(data) {
        const prevPos = liveChatSession.queuePosition || 1;
        const newPos = data.queuePosition || 1;

        liveChatSession.queuePosition = newPos;
        liveChatSession.totalInQueue = data.totalInQueue || 1;
        liveChatSession.peopleAhead = data.peopleAhead || 0;
        liveChatSession.estimatedWaitMinutes = data.estimatedWaitMinutes || 0;

        const titleEl = document.getElementById('chat-queue-title');
        const badgeEl = document.getElementById('chat-queue-badge');
        const descEl = document.getElementById('chat-queue-desc');
        const timerLabelEl = document.getElementById('chat-queue-timer-label');
        const countdownEl = document.getElementById('chat-transfer-countdown');
        const dotEl = document.getElementById('chat-queue-dot');

        if (newPos > 1) {
            if (titleEl) titleEl.textContent = `Live Chat Queue: Position #${newPos}`;
            if (badgeEl) {
                badgeEl.textContent = `In Queue: #${newPos} of ${data.totalInQueue}`;
                badgeEl.style.background = '#eff6ff';
                badgeEl.style.color = '#1d4ed8';
                badgeEl.style.borderColor = '#bfdbfe';
            }
            if (dotEl) {
                dotEl.style.background = '#3b82f6';
                dotEl.style.boxShadow = '0 0 0 3px rgba(59,130,246,0.25)';
            }
            if (descEl) {
                descEl.innerHTML = `There are <strong>${data.peopleAhead}</strong> inquirer(s) ahead of you. An administrator will attend to you as soon as prior live chats conclude.`;
            }
            if (timerLabelEl) {
                timerLabelEl.textContent = 'Estimated Wait Time:';
                timerLabelEl.style.color = '#475569';
            }
            if (countdownEl) {
                countdownEl.textContent = `~${data.estimatedWaitMinutes} min`;
                countdownEl.style.color = '#1e293b';
            }

            if (prevPos > newPos) {
                appendLiveNotice(`⬆️ **Queue Update:** You have moved up to **Position #${newPos}** in line (${data.peopleAhead} ahead).`, 'info');
            }
        } else {
            // Position 1: Front of the queue!
            if (titleEl) titleEl.textContent = 'Request Sent to CCA Administration';
            if (badgeEl) {
                badgeEl.textContent = 'Next in Line';
                badgeEl.style.background = '#fef3c7';
                badgeEl.style.color = '#92400e';
                badgeEl.style.borderColor = '#fde68a';
            }
            if (dotEl) {
                dotEl.style.background = '#f59e0b';
                dotEl.style.boxShadow = '0 0 0 3px rgba(245,158,11,0.25)';
            }
            if (descEl) {
                descEl.textContent = 'School administrators have been notified. Please hold on while an administrator acknowledges and joins this live chat session.';
            }
            if (timerLabelEl) {
                timerLabelEl.textContent = 'Waiting for Acknowledgment:';
                timerLabelEl.style.color = '#1e40af';
            }
            if (countdownEl) {
                countdownEl.style.color = '#dc2626';
                if (data.remainingSeconds !== undefined) {
                    countdownEl.textContent = formatTimeMinutesSeconds(data.remainingSeconds);
                }
            }

            if (prevPos > 1) {
                appendLiveNotice(`🔔 **You are now next in line!** Awaiting administrator acknowledgment.`, 'info');
                startCountdownTimer();
            }
        }
    }

    /* ---- Start Polling Transfer Status ---- */
    function startStatusPolling() {
        if (liveChatSession.pollInterval) clearInterval(liveChatSession.pollInterval);

        liveChatSession.pollInterval = setInterval(async () => {
            // Pause polling if user minimized window or switched tabs
            if (document.hidden) return;

            if (!liveChatSession.transferId || !liveChatSession.active) {
                clearInterval(liveChatSession.pollInterval);
                return;
            }

            try {
                const tokenParam = liveChatSession.transferToken ? `&transferToken=${encodeURIComponent(liveChatSession.transferToken)}` : '';
                const res = await fetch(`/api/chatbot/transfer/status?transferId=${encodeURIComponent(liveChatSession.transferId)}${tokenParam}&_t=${Date.now()}`, {
                    headers: {
                        'Accept': 'application/json',
                        'Cache-Control': 'no-cache',
                        'Pragma': 'no-cache',
                        'X-Transfer-Token': liveChatSession.transferToken || ''
                    }
                });

                if (res.status === 429) {
                    console.warn('Live chat transfer polling throttled (429). Pausing burst...');
                    return;
                }

                if (res.status === 403 || res.status === 404) {
                    clearInterval(liveChatSession.pollInterval);
                    liveChatSession.active = false;
                    liveChatSession.status = 'expired';
                    persistChatbotState();
                    return;
                }

                if (!res.ok) return;
                const data = await res.json();

                if (data.status === 'acknowledged') {
                    if (liveChatSession.status !== 'acknowledged' || !liveChatSession.hasJoinedNoticeShown) {
                        handleLiveChatAcknowledged(data);
                    } else {
                        // Already connected: sync incoming messages from administrator
                        if (Array.isArray(data.messages)) {
                            syncLiveChatMessages(data.messages);
                        }
                    }
                } else if (data.status === 'expired') {
                    handleLiveChatExpired();
                } else if (data.status === 'cancelled' || data.status === 'closed') {
                    handleLiveChatClosed(data);
                } else if (data.status === 'pending') {
                    if (data.queuePosition !== undefined) {
                        handleQueuePositionUpdate(data);
                    }
                    if (data.remainingSeconds !== undefined) {
                        liveChatSession.remainingSeconds = data.remainingSeconds;
                        const el = document.getElementById('chat-transfer-countdown');
                        if (el && (data.queuePosition || 1) <= 1) {
                            el.textContent = formatTimeMinutesSeconds(data.remainingSeconds);
                        }
                    }
                }
            } catch (err) {
                console.warn('Live chat transfer polling error:', err);
            }
        }, 6000); // Throttled to 6,000ms (10 req/min) to avoid rate limits and edge CDN DDoS triggers
    }

    /* ---- Handle Live Chat Acknowledged by Administrator ---- */
    function handleLiveChatAcknowledged(data) {
        // Prevent duplicate execution if already acknowledged and notice already shown
        if (liveChatSession.status === 'acknowledged' && liveChatSession.hasJoinedNoticeShown) {
            if (Array.isArray(data.messages)) {
                syncLiveChatMessages(data.messages);
            }
            return;
        }

        if (liveChatSession.timerInterval) clearInterval(liveChatSession.timerInterval);

        liveChatSession.status = 'acknowledged';
        liveChatSession.adminName = data.adminName || 'CCA Administrator';

        // Update waiting box if present
        const waitingBox = document.getElementById('transfer-waiting-box');
        if (waitingBox) {
            waitingBox.innerHTML = `
                <div style="background:#ecfdf5; border:1px solid #a7f3d0; border-radius:8px; padding:10px; color:#065f46; font-size:0.83rem; font-weight:700;">
                    🟢 Connected with Administrator: ${escapeHtml(liveChatSession.adminName)}
                    <div style="font-size:0.75rem; font-weight:400; color:#047857; margin-top:2px;">
                        Live chat active. You may now message the administrator directly.
                    </div>
                </div>
            `;
        }

        // Update status indicator & input placeholder
        if (statusIndicator) {
            statusIndicator.innerHTML = `<span class="status-pulse-dot" style="background:#ffde1b; box-shadow:0 0 6px #ffde1b;"></span> Live Chat • ${escapeHtml(liveChatSession.adminName)}`;
        }
        if (input) {
            input.placeholder = `Type a live message to ${escapeHtml(liveChatSession.adminName)}…`;
            // Only auto-focus on desktop view to avoid mobile software keyboard viewport displacement
            if (window.innerWidth >= 768) {
                input.focus();
            }
        }

        // Append system notification message strictly once upon acknowledging
        if (!liveChatSession.hasJoinedNoticeShown && !document.getElementById('chat-notice-admin-joined')) {
            liveChatSession.hasJoinedNoticeShown = true;
            appendLiveNotice(`🟡 **Administrator ${escapeHtml(liveChatSession.adminName)} has acknowledged and joined this live chat.** You are now chatting directly with the school administration.`, 'success', 'chat-notice-admin-joined');
        }
        persistChatbotState();

        // Sync initial messages
        if (Array.isArray(data.messages)) {
            syncLiveChatMessages(data.messages);
        }
    }

    /* ---- Handle 10-Minute Timeout Expiry ---- */
    function handleLiveChatExpired() {
        if (liveChatSession.status === 'expired') return;
        if (liveChatSession.timerInterval) clearInterval(liveChatSession.timerInterval);
        if (liveChatSession.pollInterval) clearInterval(liveChatSession.pollInterval);

        liveChatSession.active = false;
        liveChatSession.status = 'expired';
        liveChatSession.hasJoinedNoticeShown = false;
        persistChatbotState();

        // Remove waiting card
        const waitingBox = document.getElementById('transfer-waiting-box');
        if (waitingBox) {
            waitingBox.remove();
        }

        // Reset status indicator & input placeholder
        if (statusIndicator) {
            statusIndicator.innerHTML = `<span class="status-pulse-dot"></span> Online • School Support`;
        }
        if (input) {
            input.placeholder = "Type your question in natural language…";
        }

        // Output specific notice required by user prompt
        appendLiveNotice(
            "⚠️ **Notice: Live chat with an administrator is not available at this time.**\n\n" +
            "Our school administrators may currently be assisting other students or attending to campus affairs. " +
            "You may contact the CCA Business Office directly at **(043) 404-9927** or **ccalipainc@gmail.com** " +
            "during campus office hours (Monday to Friday, 6:30 AM – 5:30 PM), or leave an inquiry message.",
            'warning'
        );

        appendMessage("How else may I assist you with CCA academic programs, admissions, or website portals?", 'bot', false, '', [
            'Academic Programs',
            'How to Enroll',
            'Portal Login Guide',
            'Tuition & Fees'
        ]);
    }

    /* ---- Handle Live Chat Closed by Admin ---- */
    function handleLiveChatClosed(data) {
        if (liveChatSession.status === 'closed') return;
        if (liveChatSession.timerInterval) clearInterval(liveChatSession.timerInterval);
        if (liveChatSession.pollInterval) clearInterval(liveChatSession.pollInterval);

        liveChatSession.active = false;
        liveChatSession.status = 'closed';
        liveChatSession.hasJoinedNoticeShown = false;
        persistChatbotState();

        if (statusIndicator) {
            statusIndicator.innerHTML = `<span class="status-pulse-dot"></span> Online • School Support`;
        }
        if (input) {
            input.placeholder = "Type your question in natural language…";
        }

        appendLiveNotice("ℹ️ **This live chat session has been concluded by the administrator.** Thank you for contacting Christ Centered Academy.", 'info');

        appendMessage("How else may I assist you today?", 'bot', false, '', [
            'Academic Programs',
            'How to Enroll',
            'Website Guide',
            'Tuition & Payment Plans'
        ]);
    }

    /* ---- Cancel Live Chat Transfer ---- */
    async function cancelLiveChatTransfer(notifyServer = true) {
        if (liveChatSession.timerInterval) clearInterval(liveChatSession.timerInterval);
        if (liveChatSession.pollInterval) clearInterval(liveChatSession.pollInterval);

        if (notifyServer && liveChatSession.transferId) {
            try {
                const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                await fetch('/api/chatbot/transfer/cancel', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': token || '',
                        'X-Transfer-Token': liveChatSession.transferToken || ''
                    },
                    body: JSON.stringify({
                        transferId: liveChatSession.transferId,
                        transferToken: liveChatSession.transferToken || ''
                    })
                });
            } catch (err) { }
        }

        liveChatSession.active = false;
        liveChatSession.status = 'cancelled';
        liveChatSession.hasJoinedNoticeShown = false;
        liveChatSession.renderedMessageKeys.clear();
        liveChatSession.transferToken = null;
        persistChatbotState();

        if (statusIndicator) {
            statusIndicator.innerHTML = `<span class="status-pulse-dot"></span> Online • School Support`;
        }
        if (input) {
            input.placeholder = "Type your question in natural language…";
        }

        appendLiveNotice("ℹ️ Live chat transfer request was cancelled.", 'info');
    }

    /* ---- Send Message in Active Live Chat ---- */
    async function sendLiveChatMessage(text, userBubbleWrap = null) {
        const markBubbleFailed = (msg) => {
            if (!userBubbleWrap) return;
            const bubbleEl = userBubbleWrap.querySelector('.chat-message');
            if (bubbleEl && !bubbleEl.querySelector('.chat-msg-failed-note')) {
                const note = document.createElement('div');
                note.className = 'chat-msg-failed-note';
                note.textContent = msg;
                bubbleEl.appendChild(note);
            }
        };

        try {
            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            const res = await fetch('/api/chatbot/transfer/message', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': token || '',
                    'X-Transfer-Token': liveChatSession.transferToken || ''
                },
                body: JSON.stringify({
                    transferId: liveChatSession.transferId,
                    transferToken: liveChatSession.transferToken || '',
                    message: text
                })
            });

            if (res.ok) {
                const data = await res.json();
                if (Array.isArray(data.messages)) {
                    syncLiveChatMessages(data.messages);
                }
            } else {
                const errData = await res.json().catch(() => ({}));
                markBubbleFailed(res.status === 429
                    ? 'Sending too fast — please wait a moment.'
                    : (errData.message || 'Message could not be delivered.'));
            }
        } catch (err) {
            console.error('Error sending live chat message:', err);
            markBubbleFailed('Network error — message could not be delivered.');
        }
    }

    /* ---- Sync Messages from Active Live Chat Session ---- */
    function syncLiveChatMessages(messagesList) {
        messagesList.forEach((msg, idx) => {
            const rawText = msg.text || '';
            const key = `${idx}_${msg.sender}_${msg.time || ''}_${rawText.substring(0, 30)}`;
            if (liveChatSession.renderedMessageKeys.has(key)) return;
            liveChatSession.renderedMessageKeys.add(key);

            // Do not re-render user messages that were already appended locally
            if (msg.sender === 'user') return;

            if (msg.sender === 'admin') {
                appendMessage(rawText, 'admin');
            } else if (
                msg.sender === 'system' &&
                !rawText.includes('requested') &&
                !rawText.includes('acknowledged and joined') &&
                !rawText.includes('has joined this live chat') &&
                !rawText.includes('already active')
            ) {
                appendLiveNotice(rawText, 'info');
            }
        });
    }

    /* ---- Typing Indicator ---- */
    function showTyping() {
        removeTyping();

        const wrap = document.createElement('div');
        wrap.className = 'chat-bubble-wrap bot';
        wrap.id = 'chat-typing-wrap';

        const avatar = document.createElement('div');
        avatar.className = 'chat-avatar';
        avatar.innerHTML = `<img src="/images/chatbot.gif" alt="Marjuru" style="width:28px;height:28px;object-fit:contain;">`;
        wrap.appendChild(avatar);

        const typing = document.createElement('div');
        typing.className = 'chat-typing';
        typing.id = 'chat-typing';
        typing.innerHTML = '<span></span><span></span><span></span>';
        wrap.appendChild(typing);

        messages.appendChild(wrap);
        scrollToBottom();
    }

    function removeTyping() {
        document.getElementById('chat-typing-wrap')?.remove();
    }

    function scrollToBottom() {
        messages.scrollTop = messages.scrollHeight;
    }

    function formatTime(d) {
        return d.toLocaleTimeString('en-PH', { hour: '2-digit', minute: '2-digit' });
    }

    /* ---- Role-Aware Welcome Message ---- */
    function getRoleWelcomeConfig() {
        const greetingName = authName ? `, **${authName.split(' ')[0]}**` : '';
        if (authRole === 'student') {
            return {
                text: `Good day${greetingName}! Hi, I'm **Marjuru**, your e-CCA virtual assistant.<br><br>` +
                    `I can help you navigate your **Student Portal** anytime:<br>` +
                    `• **Grades & SF9 Report Cards**<br>` +
                    `• **Homework Assignments & Submissions**<br>` +
                    `• **Attendance, Schedule & Digital Student ID Card**<br>` +
                    `• **Passkey / Biometric 2FA & Account Security**<br><br>` +
                    `How can I assist you today?`,
                chips: ['How to Check Assignments', 'How to View Grades', 'How to Check Attendance', 'How to Check Schedule']
            };
        }
        if (authRole === 'parent') {
            return {
                text: `Good day${greetingName}! Hi, I'm **Marjuru**, your e-CCA virtual assistant.<br><br>` +
                    `I can help you navigate your **Parent Portal** anytime:<br>` +
                    `• **Child's Grades, SF9 PDFs & Attendance**<br>` +
                    `• **Tuition Ledger, Payment Proof & View-Only Accounting Files**<br>` +
                    `• **Document Requests** (Cash / GCash / Bank QR)<br>` +
                    `• **Direct Messaging & Parent School Feedback**<br><br>` +
                    `How can I assist you today?`,
                chips: ['How to View Child Grades', 'How to Pay Document Request', 'How to Submit Parent Feedback', 'How to Message Teacher']
            };
        }
        if (authRole === 'teacher') {
            return {
                text: `Good day${greetingName}! Hi, I'm **Marjuru**, your e-CCA Faculty Assistant.<br><br>` +
                    `I can help guide you through your **Faculty Portal** workflows:<br>` +
                    `• **DepEd Term Gradebook, Transmutation & Lock Requests**<br>` +
                    `• **Creating & Grading Student Assignments**<br>` +
                    `• **Homeroom Attendance & Teaching / Relief Substitution Schedule**<br>` +
                    `• **Messaging DND, Quiet Hours & Passkey 2FA**<br><br>` +
                    `How may I assist you today?`,
                chips: ['How Teachers Encode Grades', 'How to Create and Grade Assignments', 'Homeroom Attendance Guide', 'Teacher Schedule & Substitution']
            };
        }
        return {
            text: `Good day! Welcome to **Christ Centered Academy**.<br><br>` +
                `Hi! I'm **Marjuru**, your e-CCA virtual assistant. How can I help you today?<br><br>` +
                `Feel free to ask me about our:<br>` +
                `• **Admissions & Enrollment Requirements** (Preschool & Elementary)<br>` +
                `• **Tuition Fees, Payment Schemes & Sibling Discounts**<br>` +
                `• **Viewing Student Grades & Report Cards** (Online Portal vs. Form 138)<br>` +
                `• **Portal Navigation** (Student, Parent, and Faculty)<br>` +
                `• **School Calendar & Campus Policies**<br><br>` +
                `How may I assist you today?`,
            chips: ['How to View Grades', 'How to Enroll', 'Website Guide', 'Tuition & Payment Plans']
        };
    }

    function showWelcomeMessage() {
        const cfg = getRoleWelcomeConfig();
        setTimeout(() => {
            appendMessage(cfg.text, 'bot', false, '', cfg.chips);
        }, 150);
    }

    /* ---- Format Markdown / Text Helper ---- */
    function formatMarkdown(content) {
        if (!content) return '';

        let html = content;

        // Escape dangerous HTML
        html = html.replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;');

        // Unescape allowed safe tags
        html = html.replace(/&lt;strong&gt;/g, '<strong>')
            .replace(/&lt;\/strong&gt;/g, '</strong>')
            .replace(/&lt;em&gt;/g, '<em>')
            .replace(/&lt;\/em&gt;/g, '</em>')
            .replace(/&lt;br\s*\/?&gt;/g, '<br>');

        // Subheadings: ### Title
        html = html.replace(/^###\s+(.+)$/gm, '<h5 class="chat-subheading">$1</h5>');

        // Bold: **text** or __text__
        html = html.replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>');
        html = html.replace(/__(.*?)__/g, '<strong>$1</strong>');

        // Italic: *text* or _text_
        html = html.replace(/\*([^*\n]+)\*/g, '<em>$1</em>');

        // Bullet lists: Lines starting with • or - or *
        html = html.replace(/^([•\-\*]\s.+)$/gm, '<li data-list="ul">$1</li>');
        html = html.replace(/<li data-list="ul">[•\-\*]\s/g, '<li data-list="ul">');

        // Wrap consecutive bullet items in <ul>
        html = html.replace(/(<li data-list="ul">.*?<\/li>)+/gs, (match) => `<ul class="chat-list">${match.replace(/ data-list="ul"/g, '')}</ul>`);

        // Numbered lists: 1. item
        html = html.replace(/^(\d+\.\s.+)$/gm, '<li data-list="ol">$1</li>');
        html = html.replace(/<li data-list="ol">(\d+\.)\s/g, '<li data-list="ol">');

        // Wrap consecutive numbered items in <ol>
        html = html.replace(/(<li data-list="ol">.*?<\/li>)+/gs, (match) => `<ol class="chat-list">${match.replace(/ data-list="ol"/g, '')}</ol>`);

        // Convert double linebreaks to paragraph breaks, single linebreaks to <br>
        html = html.replace(/\n\n+/g, '<br><br>');
        html = html.replace(/\n/g, '<br>');

        // Clean up redundant breaks around lists and headings
        html = html.replace(/<br><(ul|ol|h5)/g, '<$1').replace(/<\/(ul|ol|h5)><br>/g, '</$1>');

        // Markdown links: [text](url) -> <a href="url" class="tutorial-action-btn">text</a>
        html = html.replace(/\[(.*?)\]\((https?:\/\/[^\s\)]+|\/[^\s\)]+)\)/g, (match, text, url) => {
            const isInternal = url.startsWith('/');
            return `<a href="${url}" class="tutorial-action-btn" target="${isInternal ? '_self' : '_blank'}">${text} &rarr;</a>`;
        });

        return html;
    }

    function escapeHtml(str) {
        return (str || '').replace(/[&<>"']/g, m => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
        })[m]);
    }

    /* ---- Rehydrate Chat History & Live Chat Across Page Navigation ---- */
    function restoreChatbotState() {
        try {
            const raw = sessionStorage.getItem(STATE_STORAGE_KEY);
            if (!raw) return;
            const saved = JSON.parse(raw);
            if (saved.conversationId) {
                conversationId = saved.conversationId;
                sessionStorage.setItem('cca_chatbot_conv_id', conversationId);
            }
            if (Array.isArray(saved.messages) && saved.messages.length > 0) {
                isHydratingState = true;
                saved.messages.forEach(item => {
                    appendMessage(item.text, item.sender, item.offerHandoff, item.lastUserQuery || '', item.suggestions || [], { timestamp: item.timestamp });
                });
                persistedMessages = saved.messages;
                isHydratingState = false;
            }
            if (saved.liveChat && saved.liveChat.active && saved.liveChat.transferId && saved.liveChat.transferToken) {
                liveChatSession.active = true;
                liveChatSession.transferId = saved.liveChat.transferId;
                liveChatSession.transferToken = saved.liveChat.transferToken;
                liveChatSession.status = saved.liveChat.status || 'pending';
                liveChatSession.adminName = saved.liveChat.adminName || null;
                liveChatSession.hasJoinedNoticeShown = Boolean(saved.liveChat.hasJoinedNoticeShown);
                if (liveChatSession.status === 'acknowledged' && statusIndicator && liveChatSession.adminName) {
                    statusIndicator.innerHTML = `<span class="status-pulse-dot" style="background:#ffde1b; box-shadow:0 0 6px #ffde1b;"></span> Live Chat • ${escapeHtml(liveChatSession.adminName)}`;
                    if (input) input.placeholder = `Type a live message to ${liveChatSession.adminName}…`;
                }
                startStatusPolling();
            }
        } catch (e) {
            isHydratingState = false;
        }
    }

    restoreChatbotState();
}

/* ============================================================
   CLIENT-SIDE KNOWLEDGE FALLBACK
   Formal, courteous, professional academic communication
   Insensitive to special characters and punctuation marks
   Enforces Role-Based Scope & Confidentiality Restrictions
============================================================ */
function getLocalHandbookResponse(input, authRole = 'guest') {
    // Normalize: strip quotes, brackets, hyphens, punctuation and collapse spaces
    const q = (input || '')
        .toLowerCase()
        .replace(/['"“”‘’«»‹›「」『』„‚]/g, ' ')
        .replace(/[\-_/\\|#@$%^&*()[\]{}<>~+=¿¡?!.,;:•]/g, ' ')
        .replace(/[^\p{L}\p{N}\s]/gu, ' ')
        .replace(/\s+/g, ' ')
        .trim();

    // 1. Strict Admin Exclusion & Confidentiality Restrictions (Applies to ALL roles)
    const isAskingAdminPortal = /(admin portal|admin dashboard|admin panel|admin command|admin module|cms editor|edit cms|manage cms|manage enrollments|approve enrollment|approve student|cashier closing|issue official receipt|manage staff|staff permissions|granular permissions|audit trail|audit logs|system backups|database backup|room expansion|discount configuration|chatbot logs|database schema|table schema|env file|storage app private)/.test(q) || /(?:^|\s)\/admin(?:\/|\s|$)/i.test(input || '');
    if (isAskingAdminPortal) {
        return {
            reply: "🔒 **Administrative Scope & Privacy Notice**:\n\n" +
                "Administrative Portal modules, internal school management operations, and backend workflows are restricted exclusively to authorized CCA administrators and are **outside Marjuru's assistance scope**.\n\n" +
                "I would be glad to help you with the **Student Portal**, **Parent Portal**, **Faculty Portal**, public admissions, tuition plans, or Student Handbook guidelines instead.",
            offerHandoff: false,
            suggestions: ['How to View Grades', 'Website Guide', 'How to Enroll', 'Tuition & Payment Plans']
        };
    }

    const isAskingFacultyConfidential = /(salary|compensation|sweldo|sahod|evaluation|performance review|evalwasyon|personal phone|phone number|cellphone|contact number|home address|personal address|private record|faculty account|teacher account)/.test(q) && /(teacher|faculty|guro|staff|principal|coordinator)/.test(q);
    const isAskingAdminConfidential = /(admin password|administrator password|database credentials|db password|api key|secret key|access token|hash|env file|server config|audit trail log|financial audit)/.test(q);
    const isAskingOtherStudentRecords = /(other student|other child|classmate grade|classmate record|all student records|database records)/.test(q);

    if (authRole === 'student' || authRole === 'parent' || authRole === 'guest') {
        if (isAskingFacultyConfidential || isAskingAdminConfidential || isAskingOtherStudentRecords) {
            return {
                reply: "Good day. In strict compliance with the **Data Privacy Act of 2012 (Republic Act No. 10173)** and Christ Centered Academy Institutional Security Policies, **faculty personal information, administrative system credentials, employee compensation records, and other learners' academic data are strictly confidential**.\n\n" +
                    "If you require authorized official information or assistance, please contact the **CCA Administration & Registrar's Office** directly:\n" +
                    "• 📞 **Telephone**: (043) 404-9927\n" +
                    "• ✉️ **Email**: ccalipainc@gmail.com\n" +
                    "• 🏢 **Office**: Christ Centered Academy Registrar's Desk, Lipa City",
                offerHandoff: false,
                suggestions: ['How to View Grades', 'Website Guide', 'How to Enroll', 'Tuition & Payment Plans']
            };
        }
    }

    if (authRole === 'teacher') {
        if (isAskingAdminConfidential || /(all staff salary|other teacher evaluation|school financial audit|master admin password)/.test(q)) {
            return {
                reply: "Good day, Esteemed Faculty Member. Access to administrative system configurations, school financial audits, and confidential institutional credentials is restricted to authorized CCA School Administrators.\n\n" +
                    "For academic faculty operations, please utilize the **CCA Faculty Portal** (`/teacher/grades`, `/teacher/assignments`, `/teacher/attendance`) or coordinate directly with the Principal's Office.",
                offerHandoff: false,
                suggestions: ['How Teachers Encode Grades', 'Homeroom Attendance Guide', 'Parent Messaging Guide']
            };
        }
    }

    // 2. Check Explicit Handoff / Personal Records
    if (/(talk to admin|speak with admin|talk to a person|human assistance|real person|connect me to admin|connect to live chat|live chat with admin|kausap|kausapin|hablar|my enrollment status|check my balance)/.test(q)) {
        return {
            reply: "Certainly. I would be pleased to connect you with a CCA administrator or authorized staff member who can assist you directly.",
            offerHandoff: true,
            suggestions: []
        };
    }

    // 3. Check Greetings
    if (/^(hi|hello|hey|good morning|good afternoon|good evening|good day|kumusta|kamusta|magandang araw|hola|bonjour|guten tag|ciao|こんにちは|你好|안녕하세요)\b/.test(q) || q === '') {
        return {
            reply: "Good day! Welcome to **Christ Centered Academy**.\n\nHow may I formally assist you with information about our academic programs, admissions, website portals, grade viewing, tuition fees, or school guidelines today?",
            offerHandoff: false,
            suggestions: [
                'How to View Grades',
                'How to Enroll',
                'Website Guide',
                'Tuition & Payment Plans'
            ]
        };
    }

    // 3.5 Check Out of Scope / Unrelated Questions in Local Fallback
    const isOutOfScopeQuery = /(weather|temperature|forecast|taylor swift|celebrity|celebrities|actor|actress|movie|anime|roblox|minecraft|valorant|fortnite|write python|write code|javascript|programming|coding|president of|capital of|recipe|how to cook|crypto|bitcoin|tell me a joke|write a poem|write an essay|love advice|crush ko|basketball|nba|world cup|olympics|super bowl|photosynthesis|albert einstein|tallest mountain|deepest ocean|who invented|who discovered)/i.test(q);
    if (isOutOfScopeQuery) {
        return {
            reply: "I apologize, but as Marjuru, your e-CCA virtual assistant, I specialize exclusively in providing official information regarding **Christ Centered Academy (CCA)**—including our academic programs, admissions, enrollment requirements, tuition fees, portal navigation, and school policies.\n\n" +
                "I am unable to answer questions that are not related to CCA. If you have an inquiry that cannot be answered by this assistant, I recommend having a **Live Chat with a CCA Administrator** who will be pleased to assist you directly.",
            offerHandoff: true,
            suggestions: [
                '💬 Live Chat with Admin',
                'Academic Programs',
                'How to Enroll',
                'Portal Login Guide',
                'Tuition & Fees'
            ]
        };
    }

    // 4. Grade Viewing Two-Step Clarification & Direct Answers
    const isGradeViewInquiry = /(how to view grade|view grade|view grades|check grade|check grades|see grade|see grades|tingnan ang marka|paano makita ang grades|paano titingnan ang grades|grades inquiry|viewing grade)/.test(q);
    const isViaWebsite = /(via website|website|online|online portal|portal|thru website|through website|sa website|web portal|online viewing)/.test(q);
    const isViaPersonal = /(via personal|personal|in person|personally|face to face|f2f|school office|registrar|physical|hardcopy|form 138|report card pickup|walk in|sa school)/.test(q);

    if (isViaWebsite && (isGradeViewInquiry || /(grade|grades|marka)/.test(q) || /(via website|website)/.test(q))) {
        return {
            reply: "Here is your step-by-step guide to **View Grades Online via the CCA Website Portal**:\n\n" +
                "🌐 **Step-by-Step Online Grade Viewing Guide**:\n" +
                "1. **Navigate to the Login Portal**:\n" +
                "   • Go to the official login page (`/login`) from the top navigation bar.\n" +
                "2. **Select Your Portal Role**:\n" +
                "   • Choose **Student Portal** (for learners) or **Parent Portal** (for parents/guardians).\n" +
                "3. **Sign In with Authorized Credentials**:\n" +
                "   • Enter your registered **Student ID / Email** and secure password.\n" +
                "4. **Access the Grades Module**:\n" +
                "   • In your sidebar navigation, click **'Academic Grades'** or navigate to `/student/grades` (or `/parent/grades`).\n" +
                "5. **Review 3-Term Performance (Term 1–Term 3)**:\n" +
                "   • View your subject breakdown across **Term 1, Term 2, and Term 3**, plus the averaged **Final Rating** (`(T1 + T2 + T3) / 3`), General Average, and Academic Standing.\n\n" +
                "Would you also like to know about our physical Form 138 pickup schedule or Academic Honors criteria?",
            offerHandoff: false,
            suggestions: [
                'Via Personal (Form 138 Pickup)',
                'Academic Honors Criteria',
                'Elementary Grading System',
                'Forgot Portal Password'
            ]
        };
    }

    if (isViaPersonal && (isGradeViewInquiry || /(grade|grades|marka)/.test(q) || /(via personal|personal)/.test(q))) {
        return {
            reply: "Here is the official procedure for **In-Person (Personal) Grade Verification & Form 138 Claiming** at Christ Centered Academy:\n\n" +
                "🏢 **In-Person Grade Claiming Procedure**:\n" +
                "1. **Parent-Teacher Conference (PTC) & Term Card Distribution**:\n" +
                "   • Official Progress Report Cards (DepEd Form 138) are formally released during scheduled term Parent-Teacher Conferences.\n" +
                "   • Parents/guardians meet directly with the Class Adviser to discuss the learner's academic and behavioral development.\n" +
                "2. **Claiming at the Registrar's Office**:\n" +
                "   • If claiming outside PTC dates, visit the **CCA Registrar's Office** (Monday to Friday, 6:30 AM – 5:30 PM).\n" +
                "3. **Requirements to Present**:\n" +
                "   • Valid Parent/Guardian Government-Issued ID or CCA Fetcher's ID.\n" +
                "   • Clearance of outstanding financial accounts from the Cashier's Office.\n\n" +
                "Would you prefer to learn how to access your grades online 24/7 via our website portal?",
            offerHandoff: false,
            suggestions: [
                'Via Website (Online Portal)',
                'Office Operating Hours',
                'Grading System & Honors',
                'Connect with Administration'
            ]
        };
    }

    if (isGradeViewInquiry) {
        return {
            reply: "Good day! At Christ Centered Academy, learners and parents can view academic grades through two official channels.\n\n" +
                "**May I kindly ask if you prefer to view your grades:**\n\n" +
                "1. 🌐 **Via Website (Online Portal)** — Access 3-Term grades (Term 1–Term 3), Final Rating, subject performance, and general average online 24/7 through the Student or Parent Portal.\n" +
                "2. 🏢 **Via Personal (In-Person / Physical Report Card)** — Receive the official physical Progress Report Card (Form 138) at the Registrar's Office or during scheduled Parent-Teacher Conferences (PTC).\n\n" +
                "Please let me know your preferred option (**Via Website** or **Via Personal**) so I can provide the comprehensive step-by-step instructions for you.",
            offerHandoff: false,
            suggestions: [
                'Via Website',
                'Via Personal',
                'Grading System & Honors',
                'Website Portal Guide'
            ]
        };
    }

    // 4f. General System Tutorial & How-To Inquiries (Admin Portal strictly excluded)
    const isGeneralSystemInquiry = /(how to use the system|how to use system|how do i use the system|how does this system work|how does the system work|system tutorial|system guide|portal tutorial|portal walkthrough|system walkthrough|help with system|help using the system|paano gamitin ang system|paano gamitin itong system|paano gamitin ang portal|paano gamitin itong portal|tutorial paano gamitin|turuan mo ako gamitin ang system|system user manual|portal user guide|system manual)/i.test(q);
    if (isGeneralSystemInquiry) {
        if (authRole === 'student') {
            return {
                reply: "Good day! Welcome to the **CCA Student Portal User Guide**:\n\n" +
                    "📘 **Student Portal Navigation & Features**:\n" +
                    "• **View Grades & SF9** (`/student/grades`): Check 3-Term marks (Term 1–Term 3), Final Rating, and download your official DepEd SF9 report card PDF.\n" +
                    "• **Assignments & Tasks** (`/student/assignments`): Check instructions/deadlines, upload homework, unsubmit before grading, and see teacher feedback.\n" +
                    "• **My Attendance & Schedule** (`/student/attendance`, `/student/schedule`): View attendance logs and Weekly Grid / List timetables.\n" +
                    "• **Tuition Ledger, Documents & 2FA** (`/student/payments`, `/student/documents`, `/student/id-card`, `/student/settings`): Check tuition balances, track documents (view-only), view ID Card, and configure Passkey 2FA.\n\n" +
                    "Which specific feature would you like a **Step-by-Step Tutorial** for?",
                offerHandoff: false,
                suggestions: ['How to Check Assignments', 'How to View Grades', 'How to Check Attendance', 'How to Set Up Passkey 2FA']
            };
        } else if (authRole === 'parent') {
            return {
                reply: "Good day! Welcome to the **CCA Parent Portal User Guide**:\n\n" +
                    "👨‍👩‍👧 **Parent Portal Modules**:\n" +
                    "• **Grades, Attendance & Child Switcher** (`/parent/grades`, `/parent/attendance`): Switch between linked children, check 3-Term grades (Term 1–Term 3), Final Rating/SF9 PDFs, and monitor daily attendance.\n" +
                    "• **Tuition & View-Only Accounting File** (`/parent/payments`, `/parent/billing`): View monthly installments (every 15th), Official Receipts, and View-Only Pupil Accounting Files.\n" +
                    "• **Document Requests & QR Channels** (`/parent/documents`): Request Good Moral, Form 137/SF10, or Enrollment Certificates and submit Cash/GCash/Bank QR reference numbers.\n" +
                    "• **Messages, Feedback & 2FA** (`/parent/messages`, `/parent/feedback`, `/parent/settings`): Chat with teachers (6PM–7AM Quiet Hours & DND), submit feedback, and enable Passkey 2FA.\n\n" +
                    "Which specific system module would you like a **Step-by-Step Tutorial** for?",
                offerHandoff: false,
                suggestions: ['How to View Child Grades', 'How to Pay Document Request', 'How to Submit Parent Feedback', 'How to Message Teacher']
            };
        } else if (authRole === 'teacher') {
            return {
                reply: "Good day, Esteemed Faculty! Welcome to the **CCA Teacher Portal Operational Guide**:\n\n" +
                    "👩‍🏫 **Key Faculty Modules**:\n" +
                    "• **DepEd Term Gradebook** (`/teacher/grades`): Encode Term 1–Term 3 Written Works, Performance Tasks, and Term Assessments with auto-transmutation plus CSV template import/export.\n" +
                    "• **Assignments & Grading** (`/teacher/assignments`): Create tasks, inspect private student submissions, score & batch-update statuses.\n" +
                    "• **Attendance & Teaching Schedule** (`/teacher/attendance`, `/teacher/schedule`): Record daily homeroom roll-call and view schedules including Relief/Substitution overlays.\n" +
                    "• **Parent Messages, ID & 2FA** (`/teacher/messages`, `/teacher/id-card`, `/teacher/settings`): Consult with parents with Quiet Hours (6PM–7AM) & DND toggle, and set up Passkey 2FA.\n\n" +
                    "Which faculty task would you like a detailed tutorial for?",
                offerHandoff: false,
                suggestions: ['How Teachers Encode Grades', 'How to Create and Grade Assignments', 'Homeroom Attendance Guide', 'Teacher Schedule & Substitution']
            };
        } else {
            return {
                reply: "Good day! Welcome to the **Christ Centered Academy Online System Guide**:\n\n" +
                    "🌐 **How the System Works**:\n" +
                    "1. **Online Admissions** (`/admissions`): Apply online for Preschool (Kindergarten K1/K2) or Elementary (Grades 1–6).\n" +
                    "2. **User Portals** (`/login`): Access dedicated **Student**, **Parent**, and **Faculty** dashboards using desktop sidebar or mobile bottom nav (`More` ➔ `Quick Services`).\n" +
                    "3. **Tuition Plans** (`/admissions#fees`): View cash discounts and monthly installment options (due every 15th).\n\n" +
                    "Which specific tutorial would you like to explore?",
                offerHandoff: false,
                suggestions: ['How to View Grades', 'How to Check Assignments', 'How to Check Attendance', 'How to Enroll Online']
            };
        }
    }

    // 4g. Specific System Workflow Tutorials
    // Daily Attendance (Student, Parent, Faculty)
    if (/(attendance|absent|late|excused|roll call|pagliban)/.test(q) && /(check|view|see|record|mark|take|log|tingnan|makita|paano|how to|where|saan)/.test(q)) {
        const attRoute = (authRole === 'teacher') ? '/teacher/attendance' : ((authRole === 'parent') ? '/parent/attendance' : '/student/attendance');
        return {
            reply: "📘 **TUTORIAL: How to Check or Record Daily Attendance**\n\n" +
                "• **Student** (`/student/attendance`) & **Parent** (`/parent/attendance`): Open **My Attendance** / **Attendance** (sidebar or mobile `More` ➔ `Attendance`) to view Present, Absent, Late, and Excused summaries. Parents can use the Child Switcher.\n" +
                "• **Faculty** (`/teacher/attendance`): Open **Daily Attendance** to record daily homeroom roll-call synced with class schedules and the school calendar.\n\n" +
                "👉 **Quick Action**: [Open Attendance Console](" + attRoute + ")",
            offerHandoff: false,
            suggestions: ['How to View Grades', 'How to Check Assignments', 'How to Check Schedule', 'Mobile Navigation Guide']
        };
    }

    // Tuition, Accounting Files & Installments
    if (/(tuition|payment|balance|receipt|bayad|babayaran|resibo|soa|billing|installment|accounting file)/.test(q) && /(how to|paano|pay|magbayad|check|view|upload|send|settle|tingnan|print|why|cannot)/.test(q)) {
        const payRoute = (authRole === 'student') ? '/student/payments' : '/parent/payments';
        return {
            reply: "📘 **TUTORIAL: How to Check Tuition Balances, Installments & View-Only Accounting Files**\n\n" +
                "1. **Open Tuition & Billing**: Click **Tuition & Billing** (`/parent/payments` or `/parent/billing` for Parents; mobile `More` ➔ `Tuition & Ledger` at `/student/payments` for Students).\n" +
                "2. **Review Installments & Receipts**: Monthly dues fall on the **15th of each month** (Aug 15 – May 15), with sibling/early discounts and Official Receipt logs displayed.\n" +
                "3. **View-Only Pupil Accounting File (Parents)**: View itemized financial records online; **printing is disabled** to protect integrity. Official printed copies are issued at the CCA Business Office.\n\n" +
                "👉 **Quick Action**: [Open Tuition & Ledger](" + payRoute + ")",
            offerHandoff: false,
            suggestions: ['How to Pay Document Request', 'Full Cash Payment Plan', 'Sibling Discounts (20%-30%)', 'How to View Grades']
        };
    }

    // Coursework & Homework (Student Check/Submit + Faculty Create/Grade)
    if (/(assignment|assignments|homework|coursework|takdang aralin|submission)/.test(q) && /(check|view|see|find|submit|upload|pass|turn in|unsubmit|create|post|grade|score|ipasa|magpasa|tingnan|makita|how to|paano|where)/.test(q)) {
        if (authRole === 'teacher') {
            return {
                reply: "📘 **TUTORIAL (FACULTY): How to Create Assignments & Grade Submissions**\n\n" +
                    "1. Open **Assignments** in your sidebar or tap **Classes** in the mobile bar (`/teacher/assignments`).\n" +
                    "2. Create an assignment for your assigned class/subject with due date and instructions.\n" +
                    "3. Open **Submissions** to inspect private student files, enter scores/comments, or batch-update statuses (`Done`, `Missing`, `Graded`).\n\n" +
                    "👉 **Quick Action**: [Open Faculty Assignments](/teacher/assignments)",
                offerHandoff: false,
                suggestions: ['How Teachers Encode Grades', 'Homeroom Attendance Guide', 'Teacher Schedule & Substitution', 'How to Message Parents']
            };
        }
        return {
            reply: "📘 **TUTORIAL: How to Check & Submit Assignments Online**\n\n" +
                "1. **Open Assignments**: Click **Assignments** in the sidebar or tap **Tasks** on the mobile bottom bar (`/student/assignments`).\n" +
                "2. **Review Tasks**: Check instructions, deadlines, and status badges (`Pending`, `Done`, `Missing`, `Graded`).\n" +
                "3. **Upload Work**: Click **Submit Work**, add optional notes, attach your file (PDF, DOCX, JPG, PNG up to 10MB), and submit.\n" +
                "4. **Unsubmit & Feedback**: Replace your file via **Unsubmit** before grading; view teacher scores and feedback after grading.\n\n" +
                "👉 **Quick Action**: [Open Student Assignments](/student/assignments)",
            offerHandoff: false,
            suggestions: ['How to View Grades', 'How to Check Attendance', 'How to Check Schedule', 'How to Set Up Passkey 2FA']
        };
    }

    // Document Requests & QR Payment Channels
    if (/(document|documents|document request|good moral|form 137|sf10|certificate of enrollment|reference number|qr code)/.test(q) && /(request|order|apply|hingi|humingi|paano|how to|track|pay|gcash|bank|qr|submit|view)/.test(q)) {
        if (authRole === 'student') {
            return {
                reply: "📘 **TUTORIAL (STUDENT): Document Request Tracking (View-Only)**\n\n" +
                    "On the Student Portal (`/student/documents`), Document Requests are **view-only** so you can track `DOC-YYYY-XXXXX` status updates. Only verified **Parents/Guardians** via `/parent/documents` can submit new requests and upload payment references.\n\n" +
                    "👉 **Quick Action**: [Open Student Document Tracker](/student/documents)",
                offerHandoff: false,
                suggestions: ['How to View Grades', 'How to Check Assignments', 'How to Check Attendance', 'How to Set Up Passkey 2FA']
            };
        }
        return {
            reply: "📘 **TUTORIAL (PARENT): How to Request & Pay for Official School Documents**\n\n" +
                "1. **Open Document Requests** (`/parent/documents`): Click `+ Request Document`, select your child, document type, and purpose (`DOC-YYYY-XXXXX` tracking ID generated).\n" +
                "2. **Payment Channels & QR Codes**: When a fee applies, choose **Cash** (Cashier Desk), **GCash QR**, or **Bank Transfer QR** displayed on your request.\n" +
                "3. **Submit Reference Number**: Enter your GCash or Bank transaction reference number on the card for Cashier verification and `Ready for Pickup` updates.\n\n" +
                "👉 **Quick Action**: [Open Document Requests](/parent/documents)",
            offerHandoff: false,
            suggestions: ['How to View Child Grades', 'How to Check Accounting File', 'How to Submit Parent Feedback', 'How to Message Teacher']
        };
    }

    // Parent Feedback & Support
    if (/(feedback|suggestion|support|rating|mungkahi)/.test(q) && /(parent|portal|submit|send|give|check|view|track|paano|how to)/.test(q)) {
        return {
            reply: "📘 **TUTORIAL (PARENT): How to Submit & Track Feedback & Support**\n\n" +
                "1. Open **Feedback & Support** (`/parent/feedback`, or mobile `More` ➔ `Feedback & Support`).\n" +
                "2. Click to create feedback (`/parent/feedback/create`), pick one of 5 categories (`Academic`, `Billing & Finance`, `Facilities`, `System/Portal`, `Other`), add a 1–5 star rating, and submit.\n" +
                "3. Track statuses (`PENDING REVIEW` ➔ `UNDER REVIEW` ➔ `RESOLVED`) and read the official **Administration Response**.\n\n" +
                "👉 **Quick Action**: [Open Feedback & Support](/parent/feedback)",
            offerHandoff: false,
            suggestions: ['How to Message Teacher', 'How to Pay Document Request', 'How to View Child Grades', 'Mobile Navigation Guide']
        };
    }

    // Teacher Direct Messaging, Edit/Unsend, DND & Quiet Hours
    if (/(message|chat|talk|consult|contact|kausapin|quiet hours|do not disturb|dnd)/.test(q) && /(teacher|teachers|adviser|faculty|guro|parent|quiet hours|dnd|portal)/.test(q)) {
        const msgRoute = (authRole === 'teacher') ? '/teacher/messages' : '/parent/messages';
        return {
            reply: "📘 **TUTORIAL: Direct Messaging, 15-Min Edit/Unsend, DND & Quiet Hours**\n\n" +
                "1. **Open Direct Messages** (`" + msgRoute + "`, or tap **Messages** on the mobile bottom bar).\n" +
                "2. **Controls**: Includes emoji reactions, a **15-minute edit window**, **Delete for Me**, and global **Unsend**.\n" +
                "3. **DND & Quiet Hours**: Toggle **🌙 Do Not Disturb (DND)** in the header or mobile **`More`** sheet to mute mobile alerts. **Faculty Quiet Hours** run daily from **6:00 PM to 7:00 AM**.\n\n" +
                "👉 **Quick Action**: [Open Direct Messaging Console](" + msgRoute + ")",
            offerHandoff: false,
            suggestions: ['How to Submit Parent Feedback', 'How to View Grades', 'How to Set Up Passkey 2FA', 'Mobile Navigation Guide']
        };
    }

    // Class Schedule, Teaching Timetable & Relief Substitutions
    if (/(schedule|timetable|oras ng klase|substitute|relief teacher|lesson endorsement)/.test(q) && /(view|check|see|where|tingnan|makita|paano|how to|work)/.test(q)) {
        if (authRole === 'teacher') {
            return {
                reply: "📘 **TUTORIAL (FACULTY): Teaching Schedule & Relief / Substitution Overlays**\n\n" +
                    "Open **Teaching Schedule** (`/teacher/schedule`, or mobile `More` ➔ `Teaching Schedule`) to inspect your regular subject classes alongside active **Relief / Substitution** overlays and `lesson_endorsement` handoff notes.\n\n" +
                    "👉 **Quick Action**: [Open Teaching Schedule](/teacher/schedule)",
                offerHandoff: false,
                suggestions: ['Homeroom Attendance Guide', 'How Teachers Encode Grades', 'How to Create Assignments', 'How to Message Parents']
            };
        }
        return {
            reply: "📘 **TUTORIAL: How to View Class Schedules & Timetables**\n\n" +
                "1. **Open My Schedule** (`/student/schedule`, or tap **Schedule** on the Student mobile bottom bar).\n" +
                "2. Switch between **Weekly Grid** and **List View** to see Academic Subjects (teachers/rooms) vs Routine intervals (Flag Ceremony, Recess, Lunch).\n" +
                "*(Parent Note: The Parent Portal does not have a `/parent/schedule` page—please view schedules in your child's Student Portal `/student/schedule`.)*\n\n" +
                "👉 **Quick Action**: [View Student Class Schedule](/student/schedule)",
            offerHandoff: false,
            suggestions: ['How to View Grades', 'How to Check Assignments', 'How to Check Attendance', 'Mobile Navigation Guide']
        };
    }

    // Password & Biometric Passkey 2FA Management
    if (/(password|account credentials|palit password|reset password|passkey|2fa|biometric|touch id|face id|windows hello|webauthn)/.test(q) && /(change|reset|update|forgot|palitan|magpalit|paano|how to|setup|set up|enable|register)/.test(q)) {
        const settingsRoute = (authRole === 'student') ? '/student/settings' : ((authRole === 'parent') ? '/parent/settings' : ((authRole === 'teacher') ? '/teacher/settings' : '/settings'));
        return {
            reply: "📘 **TUTORIAL: Password Recovery & Biometric Passkey (2FA) Setup**\n\n" +
                "1. **Change Password While Logged In**: Open **Settings & 2FA** (`" + settingsRoute + "`) or `/change-password` to set a new password.\n" +
                "2. **Biometric Passkey 2FA**: In **Settings & 2FA** (`" + settingsRoute + "`, or mobile `More` ➔ `Settings & 2FA`), register **Touch ID, Face ID, fingerprint, or Windows Hello**.\n" +
                "3. **Forgot Password (Logged Out)**: Click **'Forgot Password?'** on `/login` (`/forgot-password`) to receive a reset link via your registered email.\n\n" +
                "👉 **Quick Action**: [Open Settings & 2FA](" + settingsRoute + ")",
            offerHandoff: false,
            suggestions: ['Portal Login Guide', 'Mobile Navigation Guide', 'How to View Grades', 'How to Check Assignments']
        };
    }

    // Mobile Bottom Navigation
    if (/(mobile nav|bottom nav|mobile menu|quick services|quick links|more button|more sheet)/.test(q)) {
        return {
            reply: "📘 **TUTORIAL: Mobile Bottom Navigation & `More` Menu**\n\n" +
                "On phones and tablets, use the **5-tab fixed bottom bar** (`Home` + role tabs + **`More`**). Tapping **`More`** opens the **`Quick Services` / `Quick Links`** sheet with secondary tools, DND toggle (Parents & Faculty), **Settings & 2FA**, **Notifications**, and **Logout**.",
            offerHandoff: false,
            suggestions: ['How to View Grades', 'How to Check Assignments', 'How to Set Up Passkey 2FA', 'Portal Login Guide']
        };
    }

    // Faculty Grade Encoding
    if (/(encode|encoding|input grades|enter grades|mag encode)/.test(q) && /(grade|grades|marka|sf9)/.test(q)) {
        return {
            reply: "📘 **TUTORIAL (FACULTY): How Teachers Encode 3-Term Grades in DepEd SF9**\n\n" +
                "1. **Open Grade Encoding** (`/teacher/grades`) and choose your assigned teaching load and grading term (`Term 1`, `Term 2`, or `Term 3`).\n" +
                "2. **Encode or Import Scores**: Enter Written Works (WW), Performance Tasks (PT), and Term Assessment scores—or export the CSV template / enter directly in the SF9 Master Sheet.\n" +
                "3. **Auto-Transmutation**: DepEd Order No. 015, s. 2026 adjusted transmutation (or Zero-Based mode) computes each Term Grade, and Final Rating averages all 3 terms (`(T1 + T2 + T3) / 3`).\n\n" +
                "👉 **Quick Action**: [Open Faculty Gradebook](/teacher/grades)",
            offerHandoff: false,
            suggestions: ['How to Create and Grade Assignments', 'Homeroom Attendance Guide', 'Teacher Schedule & Substitution', 'How to Message Parents']
        };
    }

    // 5. Website Features & Navigation Guide
    if (/(how to use the website|website guide|site guide|website feature|portal guide|how to navigate|navigate website|gamitin ang website|website help)/.test(q)) {
        return {
            reply: "Welcome to the **Christ Centered Academy Official Website Guide**! Here is an overview of our public platform and authorized portals:\n\n" +
                "🏛️ **Public Website Sections**:\n" +
                "• **Home (`/`)**: School vision, core values, highlights, and announcements.\n" +
                "• **Academic Programs (`/programs`)**: Curriculum details for Preschool (Kindergarten K1 & K2) and Elementary (Grades 1–6).\n" +
                "• **Admissions (`/admissions`)**: 5-step enrollment process, requirements, and tuition schemes.\n" +
                "• **Announcements & Calendar (`/announcements`, `/calendar`)**: Latest campus activities and calendar.\n" +
                "• **Contact Us (`/contact`)**: Campus directory, map, and inquiry form.\n\n" +
                "🔐 **Authorized Portals & Modules**:\n" +
                "• **Student Portal (`/student/dashboard`)**: Grades & SF9 PDFs, assignments, attendance, weekly schedules, tuition ledger, ID card, and view-only documents.\n" +
                "• **Parent Portal (`/parent/dashboard`)**: Child Switcher, grades & attendance, tuition & View-Only Accounting Files, document requests (Cash/GCash/Bank QR), feedback, and teacher chat.\n" +
                "• **Teacher Portal (`/teacher/dashboard`)**: DepEd SF9 grade encoding, assignments & grading, homeroom attendance, teaching/substitution schedules, and parent chat.\n\n" +
                "Which specific section or portal would you like detailed guidance on?",
            offerHandoff: false,
            suggestions: [
                'How to View Grades',
                'How to Check Assignments',
                'How to Check Attendance',
                'Tuition & Payment Plans'
            ]
        };
    }

    // 6. Check Specific Preschool / Kindergarten
    if (/(kinder|kindergarten|k1|k2|preschool|early childhood|4 years old|5 years old)/.test(q) && !/(grade [1-6]|elementary)/.test(q)) {
        return {
            reply: "Here are the official admission requirements and 5-step procedure for **Preschool (Kindergarten K1 & K2)** at Christ Centered Academy:\n\n" +
                "📋 **Required Documents**:\n" +
                "1. **PSA / NSO Birth Certificate**: Original and photocopy.\n" +
                "2. **Completed CCA Registration Form**: Available at the Admissions Desk.\n" +
                "3. **2×2 ID Photographs**: Two (2) copies with white background.\n" +
                "4. **Completed Fetcher's ID Application Form**: Mandatory for dismissal security.\n" +
                "5. **Diagnostic Readiness Assessment Interview** with the preschool coordinator.\n\n" +
                "📌 **5-Step Enrollment Procedure**:\n" +
                "• **Step 1**: Inquire and secure registration form at the Admissions Desk.\n" +
                "• **Step 2**: Submit credentials to the Registrar.\n" +
                "• **Step 3**: Undergo the child diagnostic readiness assessment.\n" +
                "• **Step 4**: Settle the **Php 5,000.00** OSF Down Payment at the Cashier.\n" +
                "• **Step 5**: Receive official confirmation, class schedule, and Fetcher's ID.\n\n" +
                "Would you like details on our tuition installment options or sibling discounts?",
            offerHandoff: false,
            suggestions: [
                'Tuition & Payment Plans',
                'Sibling Discounts (20%-30%)',
                'Campus Schedule & Hours',
                'Elementary (Grades 1 to 6)'
            ]
        };
    }

    // 7. Check Specific Elementary / Transferees
    if (/(grade [1-6]|grade one|grade two|grade three|grade four|grade five|grade six|transferee|transfer|elementary)/.test(q)) {
        return {
            reply: "Here are the official admission requirements and guidelines for **Elementary Education (Grades 1 to 6 & Transferees)** at Christ Centered Academy:\n\n" +
                "📋 **Required Documents**:\n" +
                "1. **PSA / NSO Birth Certificate**: Original and photocopy.\n" +
                "2. **Form 9 / Progress Report Card (Form 138)**: Signed by previous principal with no failing marks.\n" +
                "3. **Form 10 / Permanent Student Record (Form 137)**: School-to-school official request upon enrollment.\n" +
                "4. **Certificate of Good Moral Character**: Issued by previous school.\n" +
                "5. **Two (2) copies of 2×2 ID photographs** (white background).\n" +
                "6. **Completed Enrollment Agreement and Parent Undertaking Form**.\n\n" +
                "📌 **Enrollment Steps**:\n" +
                "• **Step 1**: Present Report Card and Birth Certificate to the Registrar for evaluation.\n" +
                "• **Step 2**: Settle the **Php 5,000.00** OSF Down Payment at the Cashier.\n" +
                "• **Step 3**: Receive official registration receipt, class section assignment, and school orientation details.\n\n" +
                "Would you like to explore our tuition payment plans or grading system?",
            offerHandoff: false,
            suggestions: [
                'Tuition & Payment Plans',
                'Sibling Discounts (20%-30%)',
                'Grading System & Honors',
                'Preschool (Kindergarten)'
            ]
        };
    }

    // 8. General / Incomplete Enrollment Inquiry -> Formally Ask What Grade Level
    if (/(enroll|enrol|admission|apply|application|paano mag enroll|gusto mag enroll|pagpapatala|requirement|kailangan)/.test(q)) {
        return {
            reply: "Good day! Welcome to **Christ Centered Academy**.\n\n" +
                "We appreciate your interest in enrolling at CCA. To provide you with the exact admission guidelines, documentary requirements, and procedure, **may I kindly inquire which specific grade level or category you are inquiring about?**\n\n" +
                "🏫 **Academic Levels & Categories Offered at CCA:**\n" +
                "• **Preschool (Early Childhood Education)**:\n" +
                "  - **Kindergarten (K1 & K2)** (Ages 4–5)\n\n" +
                "• **Elementary Education (Grades 1 to 6)**:\n" +
                "  - **Grade 1** (New applicants with completed Kindergarten)\n" +
                "  - **Grades 1 to 6 Transferees** (Pupils transferring from other schools)\n" +
                "  - **Returning / Old Pupils** (Continuing CCA learners)\n\n" +
                "Please let me know your preferred level so I can provide the comprehensive enrollment requirements for you.",
            offerHandoff: false,
            suggestions: [
                'Preschool (Kindergarten)',
                'Elementary (Grades 1 to 6)',
                'Transferee Requirements',
                'Tuition & Payment Plans'
            ]
        };
    }

    // 9. Academic Programs
    if (/(program|course|curriculum|offer|study)/.test(q)) {
        return {
            reply: "Christ Centered Academy offers the following accredited academic programs:\n\n" +
                "• **Early Childhood Education (Preschool)**:\n" +
                "  - **Kindergarten (K1 & K2, Ages 4–5)**: DepEd-aligned curriculum emphasizing reading readiness, phonics, mathematics, sensory-motor coordination, and creative arts.\n\n" +
                "• **Elementary Education (Grades 1 to 6)**:\n" +
                "  - Comprehensive DepEd K-12 Enhanced Basic Education Curriculum enriched with Bible and Christian Living integration across all grade levels.\n\n" +
                "Which specific grade level would you like to explore for enrollment details?",
            offerHandoff: false,
            suggestions: [
                'Preschool (Kindergarten)',
                'Elementary (Grades 1 to 6)',
                'Admission Requirements',
                'Tuition & Fees'
            ]
        };
    }

    // 10. Tuition & Financial Policies
    if (/(tuition|fee|payment|downpayment|installment|osf|how much|cost|matrikula)/.test(q)) {
        return {
            reply: "CCA provides accessible and flexible tuition payment schemes:\n\n" +
                "💵 **Enrollment Down Payment**:\n" +
                "• Standard Down Payment of **Php 5,000.00** for Other School Fees (OSF) upon enrollment (deductible from total assessment).\n\n" +
                "💳 **Payment Modes & Schemes**:\n" +
                "1. **Full Cash Payment Plan**: Eligible for prescribed early enrollee cash discount privileges.\n" +
                "2. **Monthly Installment Plan**: Balance payable in monthly installments due every **15th day of the month** from August 15 through May 15.\n\n" +
                "👨‍👩‍👧‍👦 **Financial Discounts & Privileges**:\n" +
                "• **Sibling Discounts**: **20% discount** on tuition for the 2nd enrolled child; **30% discount** for the 3rd enrolled child.\n" +
                "• **Early Enrollee Discounts**: Less Php 1,000.00 on full payment settled on or before June 30; Less Php 500.00 settled by July 30.\n\n" +
                "May I kindly ask which grade level (Preschool or Elementary) you are inquiring for?",
            offerHandoff: false,
            suggestions: [
                'Full Cash Payment Plan',
                'Monthly Installment Plan',
                'Sibling Discounts (20%-30%)',
                'Early Enrollee Discounts'
            ]
        };
    }

    // 11. Discounts & Privileges
    if (/(discount|sibling|early bird|referral|privilege|scholarship)/.test(q)) {
        return {
            reply: "CCA offers several financial discount privileges:\n\n" +
                "🌟 **Early Enrollee Cash Discounts (Full Payment)**:\n" +
                "• Enrolled on or before June 30: Less Php 1,000.00 (OSF & Tuition) or Less Php 500.00 (OSF only)\n" +
                "• Enrolled on or before July 30: Less Php 500.00 (OSF & Tuition)\n\n" +
                "👨‍👩‍👧‍👦 **Sibling Discounts (Tuition Fee)**:\n" +
                "• Second (2nd) enrolled child: **20% discount**\n" +
                "• Third (3rd) enrolled child: **30% discount**\n\n" +
                "🤝 **Referral Incentive**:\n" +
                "• Less **Php 200.00** from OSF for every officially enrolled referral.\n\n" +
                "*Note: Only one (1) financial discount scheme shall apply per enrolled child (highest applicable rate).*",
            offerHandoff: false,
            suggestions: [
                'Tuition & Payment Plans',
                'How to Enroll',
                'Preschool Programs',
                'Elementary Education'
            ]
        };
    }

    // 12. Campus Schedule & Hours
    if (/(hour|time|schedule|gate|curfew|drop-off|pick-up|fetcher)/.test(q)) {
        return {
            reply: "Here are the campus hours and safety guidelines:\n\n" +
                "⏰ **Operating Hours**:\n" +
                "• Campus operates Monday through Friday from **6:30 AM to 5:30 PM**.\n" +
                "• **Drop-off**: Students should not arrive earlier than 15 minutes before class begins.\n" +
                "• **Pick-up**: Students must be fetched within 30 minutes after class dismissal.\n\n" +
                "🪪 **Fetcher's ID System**:\n" +
                "• Authorized fetchers must present the official CCA Fetcher's ID upon claiming pupils.\n" +
                "• Parents and visitors are requested to observe modest attire on school grounds.",
            offerHandoff: false,
            suggestions: [
                'Admission Requirements',
                'Tuition & Payment Plans',
                'Preschool Programs',
                'Elementary Education'
            ]
        };
    }

    // 13. Grading System & Academic Honors
    if (/(grade|grading|honor|award|valedictorian|computation|highest honor|passing|trimester|3 term|3-term|term 1|term 2|term 3)/.test(q)) {
        return {
            reply: "The academic evaluation standards at CCA follow a **3-Term (Trimester)** structure:\n\n" +
                "📊 **3-Term Structure & Assessment Components**:\n" +
                "• Each school year has **3 Terms (Term 1, Term 2, Term 3)**; Final Rating averages all three terms (`(T1 + T2 + T3) / 3`).\n" +
                "• Term grades are computed from Written Work (WW), Performance Tasks (PT), and Term Assessment.\n" +
                "• **Passing Grade**: 75 (Fairly Satisfactory).\n\n" +
                "🎖️ **Academic Honors Criteria (Grades 1 to 6)**:\n" +
                "• **With Highest Honors**: General Average of 98–100 (no grade below 90)\n" +
                "• **With High Honors**: General Average of 95–97 (no grade below 85)\n" +
                "• **With Honors**: General Average of 90–94 (no grade below 80)\n\n" +
                "Candidates must maintain a conduct rating of 'Very Satisfactory' or higher with zero disciplinary infractions.",
            offerHandoff: false,
            suggestions: [
                'Elementary (Grades 1 to 6)',
                'Admission Requirements',
                'Tuition & Payment Plans',
                'Campus Schedule'
            ]
        };
    }

    // Default: Missing Information -> Natural formal response with Admin Live Chat recommendation
    return {
        reply: "I apologize, but as Marjuru, your e-CCA virtual assistant, I specialize exclusively in verified information regarding **Christ Centered Academy (CCA)**, and I do not have enough verified records to answer that specific inquiry.\n\n" +
            "If your inquiry cannot be answered by this assistant, I recommend having a **Live Chat with a CCA Administrator** who will be pleased to assist you directly.",
        offerHandoff: true,
        suggestions: [
            '💬 Live Chat with Admin',
            'Academic Programs',
            'How to Enroll',
            'Portal Login Guide',
            'Tuition & Fees'
        ]
    };
}

