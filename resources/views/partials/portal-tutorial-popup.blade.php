@auth
    @php
        $onboardingUser = Auth::user();
        $tutorialImage = $onboardingUser && $onboardingUser->shouldShowPortalTutorialPopup()
            ? $onboardingUser->portalTutorialImagePath()
            : null;
        $portalGuideLabel = match ($onboardingUser?->role) {
            'admin' => 'Admin Portal Quick Guide',
            'student' => 'Student Portal Quick Guide',
            'parent' => 'Parent Portal Quick Guide',
            'teacher' => 'Faculty Portal Quick Guide',
            default => 'Portal Quick Guide',
        };
    @endphp

    @if($tutorialImage)
        <div
            id="ccaPortalTutorialOverlay"
            class="cca-tutorial-overlay"
            role="dialog"
            aria-modal="true"
            aria-labelledby="ccaTutorialDialogTitle"
        >
            <div class="cca-tutorial-card">
                <div class="cca-tutorial-topbar">
                    <div class="cca-tutorial-badge-group">
                        <span class="cca-tutorial-pill" id="ccaTutorialDialogTitle">{{ $portalGuideLabel }}</span>
                        <span class="cca-tutorial-window-tag">Quick Tutorial</span>
                    </div>
                    <button
                        type="button"
                        id="ccaTutorialCloseBtn"
                        class="cca-tutorial-close"
                        aria-label="Close portal guide"
                        title="Close"
                    >&times;</button>
                </div>

                <div class="cca-tutorial-poster-wrap">
                    <img
                        src="{{ asset($tutorialImage) }}"
                        alt="How to Use Our Website — {{ $portalGuideLabel }}"
                        class="cca-tutorial-poster"
                    >
                </div>

                <div class="cca-tutorial-footer">
                    <label class="cca-tutorial-checkbox-wrap" for="ccaTutorialDontShowAgain">
                        <input type="checkbox" id="ccaTutorialDontShowAgain">
                        <span>Don't show this again</span>
                    </label>
                    <div class="cca-tutorial-actions">
                        @if($onboardingUser?->role !== 'admin')
                            <button type="button" id="ccaTutorialTryChatbotBtn" class="cca-tutorial-btn primary">
                                <i data-lucide="bot" style="width: 16px; height: 16px;"></i>
                                <span>Ask Marjuru Chatbot</span>
                            </button>
                        @endif
                        <button type="button" id="ccaTutorialGotItBtn" class="cca-tutorial-btn secondary">
                            <span>Got It</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <style>
            .cca-tutorial-overlay {
                position: fixed;
                inset: 0;
                z-index: 99990;
                display: flex;
                align-items: center;
                justify-content: center;
                padding: 16px;
                background: rgba(7, 9, 90, 0.78);
                backdrop-filter: blur(8px);
                -webkit-backdrop-filter: blur(8px);
                animation: ccaTutorialFadeIn 0.25s cubic-bezier(0.16, 1, 0.3, 1) forwards;
            }

            .cca-tutorial-card {
                width: 100%;
                max-width: 520px;
                background: #ffffff;
                border-radius: 20px;
                padding: 14px;
                box-shadow: 0 28px 64px -12px rgba(7, 9, 90, 0.55), 0 0 0 1px rgba(255, 255, 255, 0.22);
                border-top: 4px solid #ffde1b;
                display: flex;
                flex-direction: column;
                gap: 10px;
                max-height: 92dvh;
            }

            .cca-tutorial-topbar {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 10px;
            }

            .cca-tutorial-badge-group {
                display: flex;
                align-items: center;
                flex-wrap: wrap;
                gap: 6px;
            }

            .cca-tutorial-pill {
                display: inline-flex;
                align-items: center;
                padding: 4px 10px;
                border-radius: 999px;
                background: #07095a;
                color: #ffde1b;
                font-size: 0.72rem;
                font-weight: 800;
                letter-spacing: 0.02em;
            }

            .cca-tutorial-window-tag {
                font-size: 0.72rem;
                font-weight: 700;
                color: #475569;
                background: #f1f5f9;
                padding: 4px 10px;
                border-radius: 999px;
            }

            .cca-tutorial-close {
                width: 32px;
                height: 32px;
                border-radius: 999px;
                border: 1px solid #e2e8f0;
                background: #f8fafc;
                color: #0f172a;
                font-size: 1.25rem;
                line-height: 1;
                cursor: pointer;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                flex-shrink: 0;
                transition: background 0.15s ease, color 0.15s ease;
            }

            .cca-tutorial-close:hover {
                background: #07095a;
                color: #ffffff;
                border-color: #07095a;
            }

            .cca-tutorial-poster-wrap {
                overflow-y: auto;
                display: flex;
                justify-content: center;
                background: #f8fafc;
                border-radius: 14px;
                border: 1px solid #e2e8f0;
                padding: 6px;
            }

            .cca-tutorial-poster {
                width: 100%;
                max-height: 66dvh;
                object-fit: contain;
                border-radius: 10px;
                display: block;
            }

            .cca-tutorial-footer {
                display: flex;
                align-items: center;
                justify-content: space-between;
                flex-wrap: wrap;
                gap: 10px;
                padding-top: 2px;
            }

            .cca-tutorial-checkbox-wrap {
                display: inline-flex;
                align-items: center;
                gap: 7px;
                font-size: 0.78rem;
                font-weight: 600;
                color: #475569;
                cursor: pointer;
                user-select: none;
            }

            .cca-tutorial-checkbox-wrap input {
                width: 15px;
                height: 15px;
                accent-color: #07095a;
                cursor: pointer;
            }

            .cca-tutorial-actions {
                display: flex;
                align-items: center;
                gap: 8px;
                margin-left: auto;
            }

            .cca-tutorial-btn {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                gap: 6px;
                padding: 8px 14px;
                border-radius: 10px;
                font-size: 0.8rem;
                font-weight: 700;
                cursor: pointer;
                border: none;
                transition: transform 0.15s ease, filter 0.15s ease;
            }

            .cca-tutorial-btn:hover {
                transform: translateY(-1px);
                filter: brightness(0.96);
            }

            .cca-tutorial-btn.primary {
                background: #07095a;
                color: #ffffff;
            }

            .cca-tutorial-btn.secondary {
                background: #e2e8f0;
                color: #0f172a;
            }

            @media (max-width: 520px) {
                .cca-tutorial-card {
                    padding: 12px;
                    border-radius: 16px;
                }

                .cca-tutorial-poster {
                    max-height: 58dvh;
                }

                .cca-tutorial-actions {
                    width: 100%;
                }

                .cca-tutorial-btn {
                    flex: 1;
                }
            }

            @keyframes ccaTutorialFadeIn {
                from { opacity: 0; }
                to { opacity: 1; }
            }
        </style>

        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const overlay = document.getElementById('ccaPortalTutorialOverlay');
                if (!overlay) return;

                // If already closed in this session, remove immediately
                try {
                    if (sessionStorage.getItem('cca_tutorial_closed') === '1') {
                        overlay.remove();
                        return;
                    }
                } catch (e) {}

                const closeBtn = document.getElementById('ccaTutorialCloseBtn');
                const gotItBtn = document.getElementById('ccaTutorialGotItBtn');
                const tryChatbotBtn = document.getElementById('ccaTutorialTryChatbotBtn');
                const dontShowCheckbox = document.getElementById('ccaTutorialDontShowAgain');
                const dismissUrl = @json(route('portal.onboarding.dismiss'));
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || @json(csrf_token());

                let dismissed = false;

                function dismissTutorial(openChatbotAfterClose) {
                    if (dismissed) return;
                    dismissed = true;
                    const permanent = Boolean(dontShowCheckbox && dontShowCheckbox.checked);

                    try {
                        sessionStorage.setItem('cca_tutorial_closed', '1');
                    } catch (e) {}

                    overlay.style.display = 'none';

                    fetch(dismissUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken
                        },
                        body: JSON.stringify({ permanent: permanent })
                    }).catch(function () {});

                    if (openChatbotAfterClose) {
                        const toggleBtn = document.getElementById('chatbot-toggle');
                        if (toggleBtn && toggleBtn.getAttribute('aria-expanded') !== 'true') {
                            toggleBtn.click();
                        }
                    }
                }

                if (dontShowCheckbox) {
                    dontShowCheckbox.addEventListener('change', function () {
                        if (this.checked) {
                            fetch(dismissUrl, {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': csrfToken
                                },
                                body: JSON.stringify({ permanent: true })
                            }).catch(function () {});
                        }
                    });
                }

                if (closeBtn) {
                    closeBtn.addEventListener('click', function () {
                        dismissTutorial(false);
                    });
                }

                if (gotItBtn) {
                    gotItBtn.addEventListener('click', function () {
                        dismissTutorial(false);
                    });
                }

                if (tryChatbotBtn) {
                    tryChatbotBtn.addEventListener('click', function () {
                        dismissTutorial(true);
                    });
                }

                overlay.addEventListener('click', function (event) {
                    if (event.target === overlay) {
                        dismissTutorial(false);
                    }
                });

                document.addEventListener('keydown', function (event) {
                    if (event.key === 'Escape' && overlay.style.display !== 'none') {
                        dismissTutorial(false);
                    }
                });
            });
        </script>
    @endif
@endauth

