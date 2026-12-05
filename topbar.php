<div class="topbar">
    <div class="topbar-left">
        <!-- Hamburger (tablet & mobile) -->
        <button class="hamburger-btn" id="hamburgerBtn" onclick="toggleSidebar()" title="Menu" type="button">
            <span></span>
            <span></span>
            <span></span>
        </button>
        <span class="topbar-title"><?= htmlspecialchars($pageTitle ?? 'Client Portal') ?></span>
    </div>
    <div class="topbar-right">
        <button class="theme-toggle" id="clientThemeBtn" onclick="toggleTheme()" title="Switch Day / Dark Mode" type="button">
            <svg id="clientThemeIcon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/>
            </svg>
            <span id="clientThemeLabel">Dark</span>
        </button>
        <span class="topbar-date" style="color:var(--text-secondary);font-size:0.85rem;font-weight:500;white-space:nowrap;">
            <?= date('M d, Y') ?>
        </span>
    </div>
</div>
