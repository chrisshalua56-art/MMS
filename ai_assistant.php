<?php
$aiClientName = trim((string)($clientInfo['first_name'] ?? ($_SESSION['client_name'] ?? 'there')));
if (strpos($aiClientName, ' ') !== false) {
    $aiClientName = explode(' ', $aiClientName)[0];
}
?>
<style>
.mms-ai-fab {
    position: fixed;
    right: 1.5rem;
    bottom: 1.5rem;
    z-index: 1200;
    display: inline-flex;
    align-items: center;
    gap: 0.6rem;
    padding: 0.75rem 1.15rem;
    border-radius: 999px;
    border: none;
    cursor: pointer;
    background: linear-gradient(135deg, #0d9488, #0891b2);
    color: #ffffff;
    font-family: inherit;
    font-size: 0.88rem;
    font-weight: 700;
    box-shadow: 0 10px 28px rgba(13, 148, 136, 0.38);
    transition: transform 0.2s ease, box-shadow 0.2s ease;
}
.mms-ai-fab:hover {
    transform: translateY(-2px);
    box-shadow: 0 14px 34px rgba(13, 148, 136, 0.48);
}
.mms-ai-fab-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #86efac;
    box-shadow: 0 0 0 3px rgba(134, 239, 172, 0.3);
}

.mms-ai-panel {
    position: fixed;
    right: 1.5rem;
    bottom: 5.25rem;
    width: min(390px, calc(100vw - 1.5rem));
    height: min(560px, calc(100vh - 6.5rem));
    z-index: 1201;
    display: none;
    flex-direction: column;
    background: var(--bg-secondary);
    color: var(--text-primary);
    border: 1px solid var(--border);
    border-radius: 16px;
    box-shadow: 0 20px 50px rgba(0, 0, 0, 0.25);
    overflow: hidden;
    animation: mmsAiPop 0.2s ease-out;
}
.mms-ai-panel.open {
    display: flex;
}
@keyframes mmsAiPop {
    from { opacity: 0; transform: translateY(12px) scale(0.97); }
    to   { opacity: 1; transform: translateY(0) scale(1); }
}

.mms-ai-head {
    background: linear-gradient(135deg, #0d9488, #0891b2);
    color: #ffffff;
    padding: 0.9rem 1.1rem;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    flex-shrink: 0;
}
.mms-ai-head-left {
    display: flex;
    align-items: center;
    gap: 0.65rem;
    min-width: 0;
}
.mms-ai-avatar {
    width: 36px;
    height: 36px;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.18);
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}
.mms-ai-title {
    font-family: 'Outfit', sans-serif;
    font-size: 0.95rem;
    font-weight: 700;
    line-height: 1.2;
}
.mms-ai-sub {
    font-size: 0.72rem;
    color: rgba(255, 255, 255, 0.88);
    display: flex;
    align-items: center;
    gap: 0.35rem;
}
.mms-ai-close {
    background: rgba(255, 255, 255, 0.18);
    border: none;
    color: #ffffff;
    width: 30px;
    height: 30px;
    border-radius: 50%;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 1.1rem;
    line-height: 1;
    transition: background 0.15s;
}
.mms-ai-close:hover {
    background: rgba(255, 255, 255, 0.32);
}

.mms-ai-messages {
    flex: 1;
    overflow-y: auto;
    padding: 1rem;
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
    background: var(--bg-primary);
}
.mms-ai-msg {
    max-width: 88%;
    padding: 0.7rem 0.9rem;
    border-radius: 12px;
    font-size: 0.84rem;
    line-height: 1.5;
    white-space: pre-line;
    word-break: break-word;
}
.mms-ai-msg.bot {
    align-self: flex-start;
    background: var(--bg-secondary);
    color: var(--text-primary);
    border: 1px solid var(--border);
    border-bottom-left-radius: 4px;
}
.mms-ai-msg.user {
    align-self: flex-end;
    background: linear-gradient(135deg, #0d9488, #0891b2);
    color: #ffffff;
    border-bottom-right-radius: 4px;
}
.mms-ai-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 0.4rem;
    margin-top: 0.55rem;
}
.mms-ai-action-link {
    display: inline-flex;
    align-items: center;
    gap: 0.3rem;
    padding: 0.35rem 0.7rem;
    border-radius: 999px;
    background: var(--primary-light);
    color: var(--primary);
    border: 1px solid var(--primary);
    text-decoration: none;
    font-size: 0.74rem;
    font-weight: 700;
    transition: all 0.15s;
}
.mms-ai-action-link:hover {
    background: var(--primary);
    color: #ffffff;
}

.mms-ai-chips {
    padding: 0.55rem 0.85rem;
    display: flex;
    flex-wrap: wrap;
    gap: 0.4rem;
    background: var(--bg-secondary);
    border-top: 1px solid var(--border);
    max-height: 92px;
    overflow-y: auto;
    flex-shrink: 0;
}
.mms-ai-chip {
    background: var(--bg-primary);
    color: var(--text-primary);
    border: 1px solid var(--border);
    border-radius: 999px;
    padding: 0.3rem 0.65rem;
    font-size: 0.73rem;
    font-weight: 600;
    font-family: inherit;
    cursor: pointer;
    transition: all 0.15s;
}
.mms-ai-chip:hover {
    border-color: var(--primary);
    color: var(--primary);
    background: var(--primary-light);
}

.mms-ai-form {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.7rem 0.85rem;
    background: var(--bg-secondary);
    border-top: 1px solid var(--border);
    flex-shrink: 0;
}
.mms-ai-form input {
    flex: 1;
    min-width: 0;
    padding: 0.6rem 0.85rem;
    border: 1px solid var(--border);
    border-radius: 999px;
    background: var(--input-bg);
    color: var(--text-primary);
    font-size: 0.84rem;
    font-family: inherit;
    outline: none;
}
.mms-ai-form input:focus {
    border-color: var(--primary);
    box-shadow: 0 0 0 3px var(--primary-light);
}
.mms-ai-send {
    width: 38px;
    height: 38px;
    border-radius: 50%;
    border: none;
    background: linear-gradient(135deg, #0d9488, #0891b2);
    color: #ffffff;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    flex-shrink: 0;
    transition: transform 0.15s;
}
.mms-ai-send:hover { transform: scale(1.06); }
.mms-ai-send:disabled { opacity: 0.55; cursor: not-allowed; transform: none; }

@media (max-width: 540px) {
    .mms-ai-fab {
        right: 1rem;
        bottom: 1rem;
        padding: 0.75rem;
    }
    .mms-ai-fab-label { display: none; }
    .mms-ai-panel {
        right: 0.75rem;
        bottom: 4.75rem;
    }
}
@media print {
    .mms-ai-fab, .mms-ai-panel { display: none !important; }
}
</style>

<!-- Floating AI Assistant Button -->
<button type="button" class="mms-ai-fab" id="mmsAiFab" onclick="toggleMmsAiAssistant()" aria-label="Open MMS AI Assistant" title="Ask MMS AI Assistant">
    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
        <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
        <path d="M9 10h.01M12 10h.01M15 10h.01"/>
    </svg>
    <span class="mms-ai-fab-label">AI Assistant</span>
    <span class="mms-ai-fab-dot"></span>
</button>

<!-- Pop-Up AI Chat Panel -->
<div class="mms-ai-panel" id="mmsAiPanel" role="dialog" aria-label="MMS AI Assistant">
    <div class="mms-ai-head">
        <div class="mms-ai-head-left">
            <div class="mms-ai-avatar">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <path d="M12 2a4 4 0 0 1 4 4v2h2a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2v-8a2 2 0 0 1 2-2h2V6a4 4 0 0 1 4-4z"/>
                    <circle cx="9" cy="14" r="1"/><circle cx="15" cy="14" r="1"/>
                </svg>
            </div>
            <div>
                <div class="mms-ai-title">MMS AI Assistant</div>
                <div class="mms-ai-sub">
                    <span class="mms-ai-fab-dot" style="width:6px;height:6px;"></span>
                    <span>Live account &amp; loan help · EN / SW</span>
                </div>
            </div>
        </div>
        <button type="button" class="mms-ai-close" onclick="toggleMmsAiAssistant(false)" aria-label="Close AI Assistant">&times;</button>
    </div>

    <div class="mms-ai-messages" id="mmsAiMessages">
        <div class="mms-ai-msg bot">Hi <?= htmlspecialchars($aiClientName) ?>! I'm your MMS AI Assistant.

Ask me about your next payment due, savings balance, AI credit score &amp; loan limit, active loan products, KYC status, or type e.g. "Calculate 500000 for 6 months".</div>
    </div>

    <div class="mms-ai-chips" id="mmsAiChips">
        <button type="button" class="mms-ai-chip" onclick="sendMmsAiQuick('What is my next payment due?')">Next payment due</button>
        <button type="button" class="mms-ai-chip" onclick="sendMmsAiQuick('Check my savings balance')">My savings</button>
        <button type="button" class="mms-ai-chip" onclick="sendMmsAiQuick('How much loan can I qualify for?')">Loan eligibility &amp; AI score</button>
        <button type="button" class="mms-ai-chip" onclick="sendMmsAiQuick('Show available loan products')">Loan products</button>
        <button type="button" class="mms-ai-chip" onclick="sendMmsAiQuick('Calculate 500000 for 6 months')">Calculate 500k / 6m</button>
        <button type="button" class="mms-ai-chip" onclick="sendMmsAiQuick('Check my KYC status')">KYC status</button>
    </div>

    <form class="mms-ai-form" id="mmsAiForm" onsubmit="submitMmsAiChat(event)">
        <?= csrf_field() ?>
        <input type="text" id="mmsAiInput" name="message" placeholder="Ask about loans, savings, or TZS estimate..." maxlength="500" autocomplete="off" required>
        <button type="submit" class="mms-ai-send" id="mmsAiSendBtn" title="Send">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                <line x1="22" y1="2" x2="11" y2="13"/>
                <polygon points="22 2 15 22 11 13 2 9 22 2"/>
            </svg>
        </button>
    </form>
</div>

<script>
(function() {
    const endpoint = '<?= url('client/ai/chat') ?>';

    function scrollBottom() {
        const box = document.getElementById('mmsAiMessages');
        if (box) box.scrollTop = box.scrollHeight;
    }

    function appendMessage(role, text, actions) {
        const box = document.getElementById('mmsAiMessages');
        if (!box) return null;
        const div = document.createElement('div');
        div.className = 'mms-ai-msg ' + role;
        div.textContent = text;

        if (Array.isArray(actions) && actions.length > 0) {
            const actWrap = document.createElement('div');
            actWrap.className = 'mms-ai-actions';
            actions.forEach(a => {
                if (!a || !a.url || !a.label) return;
                const link = document.createElement('a');
                link.className = 'mms-ai-action-link';
                link.href = a.url;
                link.textContent = a.label + ' →';
                actWrap.appendChild(link);
            });
            div.appendChild(actWrap);
        }

        box.appendChild(div);
        scrollBottom();
        return div;
    }

    function renderSuggestions(list) {
        if (!Array.isArray(list) || list.length === 0) return;
        const wrap = document.getElementById('mmsAiChips');
        if (!wrap) return;
        wrap.innerHTML = '';
        list.slice(0, 6).forEach(q => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'mms-ai-chip';
            btn.textContent = q;
            btn.onclick = () => window.sendMmsAiQuick(q);
            wrap.appendChild(btn);
        });
    }

    window.toggleMmsAiAssistant = function(forceState) {
        const panel = document.getElementById('mmsAiPanel');
        if (!panel) return;
        const open = (typeof forceState === 'boolean') ? forceState : !panel.classList.contains('open');
        panel.classList.toggle('open', open);
        if (open) {
            scrollBottom();
            const inp = document.getElementById('mmsAiInput');
            if (inp) setTimeout(() => inp.focus(), 120);
        }
    };

    window.sendMmsAiQuick = function(text) {
        const inp = document.getElementById('mmsAiInput');
        if (!inp) return;
        inp.value = text;
        const form = document.getElementById('mmsAiForm');
        if (form) form.dispatchEvent(new Event('submit', { cancelable: true }));
    };

    window.submitMmsAiChat = function(evt) {
        evt.preventDefault();
        const form = evt.target;
        const inp  = document.getElementById('mmsAiInput');
        const btn  = document.getElementById('mmsAiSendBtn');
        const msg  = (inp.value || '').trim();
        if (!msg) return;

        appendMessage('user', msg);
        inp.value = '';
        btn.disabled = true;

        const typingEl = appendMessage('bot', 'Thinking...');
        const fd = new FormData(form);
        fd.set('message', msg);

        fetch(endpoint, { method: 'POST', body: fd })
            .then(r => r.json())
            .then(data => {
                if (typingEl) typingEl.remove();
                if (data && data.success) {
                    appendMessage('bot', data.reply || 'Done.', data.actions || []);
                    renderSuggestions(data.suggestions || []);
                } else {
                    appendMessage('bot', (data && data.error) ? data.error : 'Sorry, I could not process that request.');
                }
            })
            .catch(() => {
                if (typingEl) typingEl.remove();
                appendMessage('bot', 'Network error contacting the AI Assistant. Please try again.');
            })
            .finally(() => {
                btn.disabled = false;
                inp.focus();
            });
    };

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            const panel = document.getElementById('mmsAiPanel');
            if (panel && panel.classList.contains('open')) {
                window.toggleMmsAiAssistant(false);
            }
        }
    });
})();
</script>

