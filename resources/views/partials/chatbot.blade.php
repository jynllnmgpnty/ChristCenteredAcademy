{{-- CCA Academic Assistant Conversational Chatbot Floating Launcher & Widget --}}
<div class="chatbot-wrapper" id="chatbot-wrapper" 
     data-auth-name="{{ Auth::check() ? Auth::user()->name : '' }}" 
     data-auth-email="{{ Auth::check() ? Auth::user()->email : '' }}"
     data-auth-role="{{ Auth::check() ? Auth::user()->role : 'guest' }}">
    
    {{-- Chat Window --}}
    <div class="chatbot-window" id="chatbot-window" role="dialog" aria-label="Marjuru, e-CCA Virtual Assistant" aria-hidden="true">
        {{-- Header --}}
        <div class="chatbot-header">
            <div class="chatbot-header-left">
                <div class="chatbot-header-avatar">
                    <div class="avatar-img-wrap">
                        <img src="{{ asset('images/chatbot.gif') }}" alt="Marjuru - e-CCA Assistant">
                    </div>
                    <span class="avatar-status-dot" title="Online"></span>
                </div>
                <div class="chatbot-header-info">
                    <h4 id="chatbot-header-title">Marjuru • e-CCA Assistant</h4>
                    <span class="status-indicator" id="chatbot-status-indicator">
                        <span class="status-pulse-dot"></span>
                        Online • e-CCA Virtual Assistant
                    </span>
                </div>
            </div>
            <div class="chatbot-header-actions">
                <button type="button" class="chatbot-header-btn" id="chatbot-refresh-btn" title="Start new conversation" aria-label="Start new conversation">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"></path><path d="M3 3v5h5"></path></svg>
                </button>
                <button type="button" class="chatbot-header-btn" id="chatbot-expand-btn" title="Expand to fullscreen" aria-label="Expand to fullscreen">
                    <svg class="icon-maximize" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 3 21 3 21 9"></polyline><polyline points="9 21 3 21 3 15"></polyline><line x1="21" y1="3" x2="14" y2="10"></line><line x1="3" y1="21" x2="10" y2="14"></line></svg>
                    <svg class="icon-restore" style="display:none;" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="4 14 10 14 10 20"></polyline><polyline points="20 10 14 10 14 4"></polyline><line x1="14" y1="10" x2="21" y2="3"></line><line x1="10" y1="14" x2="3" y2="21"></line></svg>
                </button>
                <button type="button" class="chatbot-header-btn" id="chatbot-close-btn" title="Close chat window" aria-label="Close chat window">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                </button>
            </div>
        </div>

        {{-- Message Stream --}}
        <div class="chatbot-messages" id="chatbot-messages" role="log" aria-live="polite">
            {{-- Messages dynamically rendered by JS --}}
        </div>

        {{-- Message Input Area --}}
        <div class="chatbot-input-container">
            <form id="chatbot-form" action="{{ url('/api/chatbot/query') }}" method="POST" toolname="ask_cca_assistant" tooldescription="Ask Marjuru, the Christ Centered Academy of Lipa City Inc. (e-CCA) AI Assistant about admissions, grade levels (Kindergarten to Grade 6), tuition, school calendar, or policies." onsubmit="return false;" class="chatbot-input-wrap">
                <textarea id="chatbot-input" name="message" rows="1" placeholder="Type your question in natural language…" autocomplete="off" aria-label="Type your message in natural language" required></textarea>
                <button type="button" id="chatbot-send" class="chatbot-send-btn" aria-label="Send Message" title="Send">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="22" y1="2" x2="11" y2="13"></line><polygon points="22 2 15 22 11 13 2 9 22 2"></polygon></svg>
                </button>
            </form>
            <div class="chatbot-footer-subtext">
                <span>Christ Centered Academy Academic & Student Support</span>
            </div>
        </div>
    </div>

    {{-- Chatbot Toggle Button --}}
    <button class="chatbot-toggle" id="chatbot-toggle" aria-label="Open Marjuru - e-CCA Assistant" aria-expanded="false" title="Chat with Marjuru, your e-CCA Assistant">
        <span class="chat-icon">
            <img src="{{ asset('images/chatbot.gif') }}" alt="Marjuru Assistant">
        </span>
        <span class="close-icon">
            <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
        </span>
        <span class="chatbot-unread-badge" id="chatbot-unread-badge" aria-live="polite" style="display:none;">0</span>
        <div class="chatbot-pulse-ring" id="chatbot-pulse-ring"></div>
    </button>
</div>
