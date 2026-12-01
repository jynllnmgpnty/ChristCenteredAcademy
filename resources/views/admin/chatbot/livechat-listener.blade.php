{{-- Admin Live Chat Real-Time Notification Listener & Live Chat Drawer --}}
@if(Auth::check() && Auth::user()->isAdmin() && (Auth::user()->hasAdminPermission('communication') || Auth::user()->hasAdminPermission('system')))
<div id="admin-livechat-root">
    {{-- Floating Incoming Request Alert Toast --}}
    <div id="admin-livechat-alert-toast" style="display:none; position:fixed; bottom:24px; right:24px; z-index:99999; max-width:420px; width:calc(100vw - 48px); background:#ffffff; border:2px solid #ffde1b; border-radius:16px; box-shadow:0 12px 32px rgba(7,9,90,0.25); padding:16px 18px; font-family:'Outfit','Montserrat',sans-serif; animation:slideInUpToast 0.35s cubic-bezier(0.16,1,0.3,1) forwards;">
        <div style="display:flex; align-items:flex-start; justify-content:space-between; gap:12px; margin-bottom:10px;">
            <div style="display:flex; align-items:center; gap:10px;">
                <div style="width:38px; height:38px; border-radius:50%; background:#07095a; color:#ffde1b; display:flex; align-items:center; justify-content:center; flex-shrink:0; position:relative;">
                    <i data-lucide="message-square" style="width:19px; height:19px;"></i>
                    <span style="position:absolute; top:-2px; right:-2px; width:10px; height:10px; background:#ef4444; border:2px solid #ffffff; border-radius:50%; animation:toastPulse 1.5s infinite;"></span>
                </div>
                <div>
                    <div style="display:flex; align-items:center; gap:6px;">
                        <h4 style="margin:0; font-size:0.92rem; font-weight:800; color:#07095a;">Live Chat Support</h4>
                        <span id="admin-alert-queue-badge" style="display:none; background:#eff6ff; color:#1e40af; border:1px solid #bfdbfe; font-size:0.68rem; font-weight:800; padding:1px 7px; border-radius:12px;">Queue: 1</span>
                    </div>
                    <span style="font-size:0.75rem; color:#64748b;" id="admin-alert-inquirer-name">A user requested live assistance</span>
                </div>
            </div>
            <button type="button" id="admin-alert-dismiss-btn" style="background:none; border:none; color:#94a3b8; cursor:pointer; padding:4px; font-size:1.1rem; line-height:1;" title="Dismiss">&times;</button>
        </div>

        <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:10px 12px; margin-bottom:10px; font-size:0.8rem; color:#334155;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:2px;">
                <div style="font-weight:700; color:#1e293b;" id="admin-alert-email"></div>
                <span id="admin-alert-pos-tag" style="font-size:0.68rem; font-weight:700; color:#d97706; background:#fef3c7; padding:1px 6px; border-radius:6px; border:1px solid #fde68a;">Next in Line (#1)</span>
            </div>
            <div style="color:#475569; display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; overflow:hidden;" id="admin-alert-concern"></div>
        </div>

        {{-- Multiple Inquirers Queue List Preview --}}
        <div id="admin-alert-queue-wrap" style="display:none; margin-bottom:10px; background:#f1f5f9; border:1px solid #cbd5e1; border-radius:8px; padding:8px 10px;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px; font-size:0.72rem; font-weight:700; color:#334155;">
                <span>Pending in Queue:</span>
                <span id="admin-alert-queue-total-tag" style="color:#1d4ed8;"></span>
            </div>
            <div id="admin-alert-queue-items" style="display:flex; flex-direction:column; gap:4px; max-height:85px; overflow-y:auto;"></div>
        </div>

        <div style="display:flex; align-items:center; justify-content:space-between; gap:10px;">
            <div style="display:flex; align-items:center; gap:6px; font-size:0.78rem; font-weight:700; color:#dc2626;">
                <i data-lucide="clock" style="width:15px; height:15px;"></i>
                <span id="admin-alert-countdown">10:00 remaining</span>
            </div>
            <div style="display:flex; gap:8px;">
                <button type="button" id="admin-alert-accept-btn" style="background:#10b981; color:#ffffff; border:none; border-radius:8px; padding:8px 16px; font-size:0.82rem; font-weight:700; cursor:pointer; display:flex; align-items:center; gap:6px; transition:background 0.2s ease;">
                    <i data-lucide="check" style="width:15px; height:15px;"></i>
                    <span>Accept & Join</span>
                </button>
            </div>
        </div>
    </div>

    {{-- Admin Live Chat Interactive Drawer/Modal --}}
    <div id="admin-livechat-modal" style="display:none; position:fixed; bottom:24px; right:24px; z-index:100000; width:440px; max-width:calc(100vw - 32px); height:620px; max-height:calc(100vh - 48px); background:#ffffff; border:2px solid #07095a; border-radius:18px; box-shadow:0 18px 48px rgba(7,9,90,0.35); flex-direction:column; overflow:hidden; font-family:'Outfit','Montserrat',sans-serif;">
        {{-- Modal Header --}}
        <div style="background:linear-gradient(135deg, #07095a 0%, #143a91 100%); color:#ffffff; padding:14px 18px; display:flex; align-items:center; justify-content:space-between; flex-shrink:0;">
            <div style="display:flex; align-items:center; gap:10px;">
                <div style="width:34px; height:34px; border-radius:50%; background:rgba(255,255,255,0.15); display:flex; align-items:center; justify-content:center; color:#ffde1b; font-weight:800; font-size:0.8rem; border:1px solid #ffde1b;">
                    CCA
                </div>
                <div>
                    <div style="display:flex; align-items:center; gap:6px;">
                        <h4 style="margin:0; font-size:0.92rem; font-weight:800; color:#ffffff;" id="admin-modal-title">Live Chat Session</h4>
                        <span id="admin-modal-queue-pill" style="display:none; background:#ffde1b; color:#07095a; font-size:0.68rem; font-weight:800; padding:1px 6px; border-radius:8px;">Queue: 0</span>
                    </div>
                    <span style="font-size:0.72rem; color:#bae6fd;" id="admin-modal-user-info">Connected with Inquirer</span>
                </div>
            </div>
            <div style="display:flex; align-items:center; gap:8px;">
                <button type="button" id="admin-modal-end-btn" style="background:rgba(239,68,68,0.25); border:1px solid #ef4444; color:#ffffff; padding:4px 10px; border-radius:6px; font-size:0.72rem; font-weight:700; cursor:pointer;" title="Conclude Live Chat">End Chat</button>
                <button type="button" id="admin-modal-minimize-btn" style="background:none; border:none; color:#ffffff; font-size:1.4rem; line-height:1; cursor:pointer; padding:0 4px;" title="Minimize">&times;</button>
            </div>
        </div>

        {{-- Inquirer Context Bar (Collapsible) --}}
        <div style="background:#f8fafc; border-bottom:1px solid #e2e8f0; padding:8px 16px; font-size:0.75rem; color:#475569; display:flex; justify-content:space-between; align-items:center;">
            <div style="overflow:hidden; text-overflow:ellipsis; white-space:nowrap; max-width:85%;" id="admin-modal-concern-snippet">
                <strong>Inquiry:</strong> <span id="admin-modal-concern-text">...</span>
            </div>
            <button type="button" id="admin-modal-context-toggle" style="background:none; border:none; color:#143a91; font-weight:700; cursor:pointer; font-size:0.72rem;">Context</button>
        </div>

        {{-- Prior Chatbot Context Drawer --}}
        <div id="admin-modal-context-box" style="display:none; background:#f1f5f9; border-bottom:1px solid #cbd5e1; padding:10px 14px; max-height:140px; overflow-y:auto; font-size:0.75rem; color:#334155; line-height:1.4; white-space:pre-wrap;">
            {{-- Injected Transcript --}}
        </div>

        {{-- Messages Stream --}}
        <div id="admin-modal-messages" style="flex:1; overflow-y:auto; padding:14px; display:flex; flex-direction:column; gap:10px; background:#fafafa;">
            {{-- Messages dynamically rendered --}}
        </div>

        {{-- Message Input Footer --}}
        <div style="padding:12px 14px; background:#ffffff; border-top:1px solid #e2e8f0; display:flex; gap:8px; align-items:flex-end;">
            <textarea id="admin-modal-input" rows="1" placeholder="Type reply to inquirer…" style="flex:1; resize:none; border:1px solid #cbd5e1; border-radius:10px; padding:9px 12px; font-family:'Outfit','Montserrat',sans-serif; font-size:0.83rem; color:#0f172a; max-height:100px; outline:none; box-sizing:border-box;"></textarea>
            <button type="button" id="admin-modal-send-btn" style="background:#07095a; color:#ffde1b; border:none; border-radius:10px; width:38px; height:38px; display:flex; align-items:center; justify-content:center; cursor:pointer; flex-shrink:0; transition:all 0.2s ease;">
                <i data-lucide="send" style="width:16px; height:16px;"></i>
            </button>
        </div>
    </div>
</div>

<style>
@keyframes slideInUpToast {
    from { transform: translateY(30px); opacity: 0; }
    to { transform: translateY(0); opacity: 1; }
}
@keyframes toastPulse {
    0%, 100% { transform: scale(1); opacity: 1; }
    50% { transform: scale(1.3); opacity: 0.6; }
}
.admin-msg-bubble {
    max-width: 82%;
    padding: 9px 13px;
    border-radius: 12px;
    font-size: 0.82rem;
    line-height: 1.45;
    word-break: break-word;
}
.admin-msg-bubble.user {
    align-self: flex-start;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    color: #1e293b;
    border-bottom-left-radius: 4px;
}
.admin-msg-bubble.admin {
    align-self: flex-end;
    background: #07095a;
    color: #ffffff;
    border-bottom-right-radius: 4px;
}
.admin-msg-bubble.system {
    align-self: center;
    background: #eff6ff;
    border: 1px solid #bfdbfe;
    color: #1e40af;
    font-size: 0.74rem;
    text-align: center;
    border-radius: 8px;
    padding: 6px 10px;
}
.admin-msg-time {
    font-size: 0.68rem;
    color: #94a3b8;
    margin-top: 3px;
}
.admin-msg-bubble.admin .admin-msg-time {
    color: #bae6fd;
    text-align: right;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', () => {
    initAdminLiveChatListener();
});

function initAdminLiveChatListener() {
    const toast = document.getElementById('admin-livechat-alert-toast');
    const toastInquirerName = document.getElementById('admin-alert-inquirer-name');
    const toastEmail = document.getElementById('admin-alert-email');
    const toastConcern = document.getElementById('admin-alert-concern');
    const toastCountdown = document.getElementById('admin-alert-countdown');
    const toastAcceptBtn = document.getElementById('admin-alert-accept-btn');
    const toastDismissBtn = document.getElementById('admin-alert-dismiss-btn');
    const toastQueueBadge = document.getElementById('admin-alert-queue-badge');
    const toastQueueWrap = document.getElementById('admin-alert-queue-wrap');
    const toastQueueTotalTag = document.getElementById('admin-alert-queue-total-tag');
    const toastQueueItems = document.getElementById('admin-alert-queue-items');
    const toastPosTag = document.getElementById('admin-alert-pos-tag');

    const modal = document.getElementById('admin-livechat-modal');
    const modalTitle = document.getElementById('admin-modal-title');
    const modalUserInfo = document.getElementById('admin-modal-user-info');
    const modalQueuePill = document.getElementById('admin-modal-queue-pill');
    const modalConcernSnippet = document.getElementById('admin-modal-concern-snippet');
    const modalConcernText = document.getElementById('admin-modal-concern-text');
    const modalContextToggle = document.getElementById('admin-modal-context-toggle');
    const modalContextBox = document.getElementById('admin-modal-context-box');
    const modalMessages = document.getElementById('admin-modal-messages');
    const modalInput = document.getElementById('admin-modal-input');
    const modalSendBtn = document.getElementById('admin-modal-send-btn');
    const modalEndBtn = document.getElementById('admin-modal-end-btn');
    const modalMinimizeBtn = document.getElementById('admin-modal-minimize-btn');

    if (!toast || !modal) return;

    let currentPendingTransfer = null;
    let activeChatSession = null;
    let dismissedTransfers = new Set();
    let pollInterval = null;
    let countdownInterval = null;
    let audioPlayedFor = new Set();

    // Web Audio Synthesized Notification Chime
    function playNotificationChime() {
        try {
            const ctx = new (window.AudioContext || window.webkitAudioContext)();
            const now = ctx.currentTime;
            
            const osc1 = ctx.createOscillator();
            const gain1 = ctx.createGain();
            osc1.type = 'sine';
            osc1.frequency.setValueAtTime(587.33, now); // D5
            osc1.frequency.exponentialRampToValueAtTime(880, now + 0.15); // A5
            gain1.gain.setValueAtTime(0.15, now);
            gain1.gain.exponentialRampToValueAtTime(0.01, now + 0.35);
            osc1.connect(gain1);
            gain1.connect(ctx.destination);
            osc1.start(now);
            osc1.stop(now + 0.35);

            const osc2 = ctx.createOscillator();
            const gain2 = ctx.createGain();
            osc2.type = 'sine';
            osc2.frequency.setValueAtTime(880, now + 0.15);
            osc2.frequency.exponentialRampToValueAtTime(1174.66, now + 0.35); // D6
            gain2.gain.setValueAtTime(0.18, now + 0.15);
            gain2.gain.exponentialRampToValueAtTime(0.01, now + 0.55);
            osc2.connect(gain2);
            gain2.connect(ctx.destination);
            osc2.start(now + 0.15);
            osc2.stop(now + 0.55);
        } catch (e) {}
    }

    function formatTimeRemaining(seconds) {
        const s = Math.max(0, Math.floor(seconds));
        const mins = Math.floor(s / 60);
        const secs = s % 60;
        return String(mins).padStart(2, '0') + ':' + String(secs).padStart(2, '0') + ' remaining';
    }

    function formatWaitSeconds(seconds) {
        const s = Math.max(0, Math.floor(seconds));
        const mins = Math.floor(s / 60);
        if (mins < 1) return 'just now';
        return `${mins}m ago`;
    }

    // Toggle Prior Chatbot Context
    if (modalContextToggle && modalContextBox) {
        modalContextToggle.addEventListener('click', () => {
            const isOpen = modalContextBox.style.display !== 'none';
            modalContextBox.style.display = isOpen ? 'none' : 'block';
            modalContextToggle.textContent = isOpen ? 'Context' : 'Hide Context';
        });
    }

    // Dismiss Alert Button
    if (toastDismissBtn) {
        toastDismissBtn.addEventListener('click', () => {
            if (currentPendingTransfer) {
                dismissedTransfers.add(currentPendingTransfer.id);
            }
            toast.style.display = 'none';
        });
    }

    // Minimize Live Chat Modal
    if (modalMinimizeBtn) {
        modalMinimizeBtn.addEventListener('click', () => {
            modal.style.display = 'none';
        });
    }

    // Acknowledge and Join any Transfer
    async function acceptTransfer(transferId, btnElement = null) {
        if (!transferId) return;
        if (btnElement) {
            btnElement.disabled = true;
            btnElement.innerHTML = `<span>Connecting...</span>`;
        }

        try {
            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            const res = await fetch('{{ route("admin.livechat.acknowledge") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': token || ''
                },
                body: JSON.stringify({ transferId: transferId })
            });

            const data = await res.json();
            if (res.ok && data.success) {
                toast.style.display = 'none';
                openLiveChatModal(data.session);
            } else {
                alert(data.message || 'Unable to acknowledge live chat request.');
            }
        } catch (err) {
            console.error('Acknowledgment error:', err);
            alert('Connection error occurred.');
        } finally {
            if (btnElement) {
                btnElement.disabled = false;
                btnElement.innerHTML = `<i data-lucide="check" style="width:15px; height:15px;"></i><span>Accept & Join</span>`;
                if (window.lucide) window.lucide.createIcons();
            }
        }
    }

    // Accept & Acknowledge Incoming Request
    if (toastAcceptBtn) {
        toastAcceptBtn.addEventListener('click', () => {
            if (currentPendingTransfer) {
                acceptTransfer(currentPendingTransfer.id, toastAcceptBtn);
            }
        });
    }

    // Send Message in Active Chat
    async function sendAdminMessage() {
        if (!activeChatSession) return;
        const text = modalInput.value.trim();
        if (!text) return;

        modalInput.value = '';
        modalInput.style.height = 'auto';

        appendAdminModalMessage({
            sender: 'admin',
            text: text,
            time: new Date().toLocaleTimeString('en-PH', { hour: '2-digit', minute: '2-digit' })
        });

        try {
            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            await fetch('{{ route("admin.livechat.message") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': token || ''
                },
                body: JSON.stringify({
                    transferId: activeChatSession.id,
                    message: text
                })
            });
        } catch (err) {
            console.error('Admin message error:', err);
        }
    }

    if (modalSendBtn) modalSendBtn.addEventListener('click', sendAdminMessage);
    if (modalInput) {
        modalInput.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                sendAdminMessage();
            }
        });
    }

    // End / Conclude Live Chat
    if (modalEndBtn) {
        modalEndBtn.addEventListener('click', async () => {
            if (!activeChatSession) return;
            if (!confirm('Are you sure you want to conclude this live chat session?')) return;

            try {
                const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                const res = await fetch('{{ route("admin.livechat.close") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': token || ''
                    },
                    body: JSON.stringify({ transferId: activeChatSession.id })
                });

                const resData = await res.json();

                // If another user is waiting in queue, offer seamless transition!
                if (resData.nextInQueue) {
                    showNextInQueueHandover(resData.nextInQueue);
                } else {
                    modal.style.display = 'none';
                    activeChatSession = null;
                }
            } catch (err) {
                console.error('Close transfer error:', err);
                modal.style.display = 'none';
                activeChatSession = null;
            }
        });
    }

    // Handover to Next Inquirer in Queue
    function showNextInQueueHandover(nextUser) {
        modalTitle.textContent = 'Live Chat Concluded';
        modalUserInfo.textContent = 'Next user waiting in queue';
        modalMessages.innerHTML = `
            <div style="margin:auto; max-width:340px; padding:24px 16px; text-align:center; background:#ffffff; border:1px solid #e2e8f0; border-radius:14px; box-shadow:0 6px 20px rgba(0,0,0,0.06);">
                <div style="width:46px; height:46px; border-radius:50%; background:#eff6ff; color:#2563eb; display:flex; align-items:center; justify-content:center; margin:0 auto 12px auto;">
                    <i data-lucide="user-check" style="width:24px; height:24px;"></i>
                </div>
                <h4 style="margin:0 0 6px 0; font-size:0.95rem; font-weight:800; color:#07095a;">Next Inquirer in Queue</h4>
                <div style="font-size:0.84rem; font-weight:700; color:#1e293b; margin-bottom:2px;">${escapeHtml(nextUser.name)}</div>
                <div style="font-size:0.75rem; color:#64748b; margin-bottom:8px;">${escapeHtml(nextUser.email || '')}</div>
                <div style="font-size:0.75rem; color:#475569; background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:8px 10px; margin-bottom:16px; text-align:left;">
                    <strong>Concern:</strong> ${escapeHtml(nextUser.concern || 'General Inquiry')}
                </div>
                <div style="display:flex; flex-direction:column; gap:8px;">
                    <button type="button" id="admin-handover-accept-btn" style="background:#10b981; color:#ffffff; border:none; border-radius:8px; padding:10px; font-size:0.83rem; font-weight:700; cursor:pointer;">
                        Connect with ${escapeHtml(nextUser.name)}
                    </button>
                    <button type="button" id="admin-handover-close-btn" style="background:#f1f5f9; color:#475569; border:1px solid #cbd5e1; border-radius:8px; padding:8px; font-size:0.78rem; font-weight:600; cursor:pointer;">
                        Close Live Chat
                    </button>
                </div>
            </div>
        `;

        const acceptBtn = document.getElementById('admin-handover-accept-btn');
        if (acceptBtn) {
            acceptBtn.addEventListener('click', () => {
                acceptTransfer(nextUser.id, acceptBtn);
            });
        }

        const closeBtn = document.getElementById('admin-handover-close-btn');
        if (closeBtn) {
            closeBtn.addEventListener('click', () => {
                modal.style.display = 'none';
                activeChatSession = null;
            });
        }

        if (window.lucide) window.lucide.createIcons();
    }

    // Open Live Chat Modal with Session Details
    function openLiveChatModal(session) {
        activeChatSession = session;
        modalTitle.textContent = session.name || 'Live Chat';
        modalUserInfo.textContent = `${session.email || ''} ${session.phone ? '• ' + session.phone : ''}`;
        modalConcernText.textContent = session.concern || 'No concern noted.';
        modalContextBox.textContent = session.transcript || 'No prior chatbot transcript available.';

        modalMessages.innerHTML = '';
        if (Array.isArray(session.messages)) {
            session.messages.forEach(msg => appendAdminModalMessage(msg));
        }

        modal.style.display = 'flex';
        setTimeout(() => modalInput.focus(), 150);
        if (window.lucide) window.lucide.createIcons();
    }

    // Append message inside admin chat stream
    function appendAdminModalMessage(msg) {
        const wrap = document.createElement('div');
        wrap.className = `admin-msg-bubble ${msg.sender}`;
        
        let label = '';
        if (msg.sender === 'user') label = `<strong style="font-size:0.7rem; color:#07095a; display:block; margin-bottom:2px;">${escapeHtml(activeChatSession?.name || 'Inquirer')}</strong>`;
        else if (msg.sender === 'admin') label = `<strong style="font-size:0.7rem; color:#ffde1b; display:block; margin-bottom:2px;">You (Admin)</strong>`;

        wrap.innerHTML = `${label}${escapeHtml(msg.text)}<div class="admin-msg-time">${escapeHtml(msg.time || '')}</div>`;
        modalMessages.appendChild(wrap);
        modalMessages.scrollTop = modalMessages.scrollHeight;
    }

    function escapeHtml(str) {
        return (str || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    // Polling function for incoming transfer requests & active chat updates
    let isPollingInProgress = false;
    async function pollLiveChatQueue() {
        if (document.hidden || isPollingInProgress) return;
        isPollingInProgress = true;

        try {
            const res = await fetch('{{ route("admin.livechat.pending") }}', {
                headers: { 'Accept': 'application/json' }
            });

            if (res.status === 429) {
                console.warn('Live chat poll hit 429 throttle; backing off.');
                schedulePolling(25000);
                return;
            }

            if (!res.ok) return;
            const data = await res.json();
            const queue = data.queue || [];
            const pendingCount = data.pending_count || 0;
            const transfers = data.transfers || [];

            // Update Modal Queue Indicator Pill
            if (modalQueuePill) {
                if (pendingCount > 0) {
                    modalQueuePill.style.display = 'inline-block';
                    modalQueuePill.textContent = `Queue: ${pendingCount}`;
                } else {
                    modalQueuePill.style.display = 'none';
                }
            }

            // 1. Check for Pending Transfers to Notify Admin (prioritizing targeted live chat if URL contains ?livechat=)
            const urlLiveChatId = new URLSearchParams(window.location.search).get('livechat');
            const targetedPending = urlLiveChatId ? queue.find(t => t.id === urlLiveChatId) : null;
            const nextPending = targetedPending || queue.find(t => !dismissedTransfers.has(t.id));

            if (nextPending) {
                currentPendingTransfer = nextPending;
                toastInquirerName.textContent = `${nextPending.name || 'Visitor'} requested live chat`;
                toastEmail.textContent = nextPending.email || '';
                toastConcern.textContent = nextPending.concern || 'Inquiry regarding CCA school matters';
                toastCountdown.textContent = formatTimeRemaining(nextPending.remaining_seconds);

                if (toastPosTag) {
                    toastPosTag.textContent = nextPending.queue_position === 1 ? 'Next in Line (#1)' : `In Queue (#${nextPending.queue_position})`;
                }

                // Update Queue Badge
                if (toastQueueBadge) {
                    if (pendingCount > 1) {
                        toastQueueBadge.style.display = 'inline-block';
                        toastQueueBadge.textContent = `Queue: ${pendingCount} Waiting`;
                    } else {
                        toastQueueBadge.style.display = 'none';
                    }
                }

                // Update Queue List Preview for other inquirers
                if (toastQueueWrap && toastQueueItems) {
                    if (queue.length > 1) {
                        toastQueueWrap.style.display = 'block';
                        if (toastQueueTotalTag) toastQueueTotalTag.textContent = `${queue.length} in line`;
                        
                        toastQueueItems.innerHTML = '';
                        queue.forEach(item => {
                            if (item.id === nextPending.id) return; // Don't duplicate next in line
                            const row = document.createElement('div');
                            row.style.cssText = 'display:flex; justify-content:space-between; align-items:center; background:#ffffff; border:1px solid #e2e8f0; border-radius:6px; padding:4px 8px; font-size:0.73rem;';
                            row.innerHTML = `
                                <div style="overflow:hidden; text-overflow:ellipsis; white-space:nowrap; max-width:70%;">
                                    <strong>#${item.queue_position}</strong> ${escapeHtml(item.name)} <span style="color:#94a3b8;">(${formatWaitSeconds(item.wait_seconds)})</span>
                                </div>
                                <button type="button" class="admin-accept-queued-btn" data-id="${item.id}" style="background:#07095a; color:#ffde1b; border:none; border-radius:4px; padding:2px 7px; font-size:0.68rem; font-weight:700; cursor:pointer;">
                                    Accept
                                </button>
                            `;
                            toastQueueItems.appendChild(row);
                        });

                        // Attach event listeners to queued accept buttons
                        toastQueueItems.querySelectorAll('.admin-accept-queued-btn').forEach(btn => {
                            btn.addEventListener('click', (e) => {
                                const qId = e.currentTarget.getAttribute('data-id');
                                acceptTransfer(qId, e.currentTarget);
                            });
                        });
                    } else {
                        toastQueueWrap.style.display = 'none';
                    }
                }

                if (toast.style.display === 'none') {
                    toast.style.display = 'block';
                    if (!audioPlayedFor.has(nextPending.id)) {
                        audioPlayedFor.add(nextPending.id);
                        playNotificationChime();
                    }
                }

                if (window.lucide) window.lucide.createIcons();
            } else {
                currentPendingTransfer = null;
                if (toast.style.display !== 'none') {
                    toast.style.display = 'none';
                }
            }

            // 2. If Active Live Chat is Open, Update Stream
            if (activeChatSession && modal.style.display !== 'none') {
                const updatedSession = transfers.find(t => t.id === activeChatSession.id);
                if (updatedSession && Array.isArray(updatedSession.messages)) {
                    if (updatedSession.messages.length > modalMessages.children.length) {
                        modalMessages.innerHTML = '';
                        updatedSession.messages.forEach(msg => appendAdminModalMessage(msg));
                    }

                    if (updatedSession.status === 'closed' || updatedSession.status === 'expired') {
                        appendAdminModalMessage({
                            sender: 'system',
                            text: 'Session has concluded or timed out.',
                            time: ''
                        });
                        activeChatSession = null;
                    }
                }
            }

        } catch (err) {
            console.warn('Admin live chat poll error:', err);
        } finally {
            isPollingInProgress = false;
        }
    }

    // Adaptive visibility-aware scheduler (12s idle, 5s active chat, 0s when tab hidden)
    function schedulePolling(customIntervalMs = null) {
        if (pollInterval) {
            clearTimeout(pollInterval);
            pollInterval = null;
        }

        if (document.hidden) return;

        const interval = customIntervalMs || (activeChatSession ? 5000 : 12000);
        pollInterval = setTimeout(async () => {
            await pollLiveChatQueue();
            schedulePolling();
        }, interval);
    }

    // Initial check & interval polling
    pollLiveChatQueue();
    schedulePolling();

    // Pause polling completely when tab is hidden in background; resume immediately when active
    document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
            if (pollInterval) {
                clearTimeout(pollInterval);
                pollInterval = null;
            }
        } else {
            pollLiveChatQueue();
            schedulePolling();
        }
    });

    // Live 1-second countdown decrement for alert toast
    countdownInterval = setInterval(() => {
        if (currentPendingTransfer && toast.style.display !== 'none') {
            currentPendingTransfer.remaining_seconds -= 1;
            if (currentPendingTransfer.remaining_seconds <= 0) {
                toast.style.display = 'none';
                currentPendingTransfer = null;
            } else {
                toastCountdown.textContent = formatTimeRemaining(currentPendingTransfer.remaining_seconds);
            }
        }
    }, 1000);
}
</script>
@endif
