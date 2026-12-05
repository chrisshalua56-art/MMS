<?php
if (!isset($clientInfo)) {
    $clientId = $_SESSION['client_id'] ?? null;
    if ($clientId) {
        $clientModel = new \App\Models\Client();
        $clientInfo = $clientModel->find($clientId);
    }
}
if (!isset($clientInfo) && isset($client)) {
    $clientInfo = $client;
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? htmlspecialchars($pageTitle) : 'MMS Client Portal' ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Outfit:wght@500;600;700;800&display=swap" rel="stylesheet">
    <script>
        (function() {
            var savedTheme = localStorage.getItem('mms_client_theme');
            if (!savedTheme) {
                savedTheme = (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) ? 'dark' : 'light';
            }
            document.documentElement.setAttribute('data-theme', savedTheme === 'dark' ? 'dark' : 'light');
        })();
    </script>
    <style>
        :root,
        :root[data-theme="light"] {
            color-scheme: light;
            --bg-primary: #f1f5f9;
            --bg-secondary: #ffffff;
            --bg-tertiary: #e2e8f0;
            --bg: #f1f5f9;
            --bg-color: #f1f5f9;
            --card: #ffffff;
            --card-bg: #ffffff;
            --surface-color: #ffffff;
            --surface-subtle: #f8fafc;
            --input-bg: #ffffff;

            --text-primary: #0f172a;
            --text-secondary: #475569;
            --text: #0f172a;
            --text-main: #0f172a;
            --text-muted: #475569;
            --muted: #475569;

            --border: #cbd5e1;
            --primary: #0d9488;
            --primary-hover: #0f766e;
            --primary-dark: #0f766e;
            --primary-light: rgba(13, 148, 136, 0.12);
            --success: #059669;
            --success-bg: #dcfce7;
            --success-text: #065f46;
            --accent: #0891b2;
            --danger: #dc2626;
            --danger-bg: #fee2e2;
            --danger-text: #991b1b;
            --warning: #d97706;
            --warning-bg: #fef3c7;
            --warning-text: #92400e;
            --info: #2563eb;
            --info-bg: #dbeafe;
            --info-text: #1e40af;
        }

        :root[data-theme="dark"] {
            color-scheme: dark;
            --bg-primary: #0a1628;
            --bg-secondary: #162235;
            --bg-tertiary: #0f1c2e;
            --bg: #0a1628;
            --bg-color: #0a1628;
            --card: #162235;
            --card-bg: #162235;
            --surface-color: #162235;
            --surface-subtle: #111d30;
            --input-bg: #0f1c2e;

            --text-primary: #f8fafc;
            --text-secondary: #cbd5e1;
            --text: #f8fafc;
            --text-main: #f8fafc;
            --text-muted: #cbd5e1;
            --muted: #cbd5e1;

            --border: #2c3e57;
            --primary: #2dd4bf;
            --primary-hover: #14b8a6;
            --primary-dark: #14b8a6;
            --primary-light: rgba(45, 212, 191, 0.16);
            --success: #34d399;
            --success-bg: rgba(16, 185, 129, 0.18);
            --success-text: #6ee7b7;
            --accent: #22d3ee;
            --danger: #f87171;
            --danger-bg: rgba(239, 68, 68, 0.18);
            --danger-text: #fca5a5;
            --warning: #fbbf24;
            --warning-bg: rgba(245, 158, 11, 0.18);
            --warning-text: #fde68a;
            --info: #60a5fa;
            --info-bg: rgba(59, 130, 246, 0.2);
            --info-text: #93c5fd;
        }

        input:not([type="checkbox"]):not([type="radio"]):not([type="submit"]):not([type="button"]),
        select,
        textarea {
            background: var(--input-bg);
            color: var(--text-primary);
            border-color: var(--border);
        }
        input::placeholder,
        textarea::placeholder {
            color: var(--text-secondary);
            opacity: 0.85;
        }
        select option {
            background: var(--bg-secondary);
            color: var(--text-primary);
        }
        
        * { margin: 0; padding: 0; box-sizing: border-box; }
        html, body { overflow-x: clip; width: 100%; }
        body {
            font-family: 'Inter', sans-serif;
            background: var(--bg-primary);
            color: var(--text-primary);
            transition: background 0.3s, color 0.3s;
            min-height: 100vh;
            display: flex;
            line-height: 1.5;
        }
        img, svg, canvas, video { max-width: 100%; }
        th, td { vertical-align: middle; }
        .table-responsive { width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch; }
        
        /* Left Sidebar Navigation - Statically Dark */
        .left-sidebar {
            width: 260px;
            background: #1a2332;
            border-right: 1px solid #1e293b;
            height: 100vh;
            position: fixed;
            left: 0;
            top: 0;
            z-index: 1000;
            display: flex;
            flex-direction: column;
            overflow-y: auto;
            box-shadow: 4px 0 15px rgba(0,0,0,0.15);
            transition: transform 0.3s ease;
        }
        
        .left-sidebar::-webkit-scrollbar {
            width: 6px;
        }
        .left-sidebar::-webkit-scrollbar-track {
            background: #0f1c2e;
        }
        .left-sidebar::-webkit-scrollbar-thumb {
            background: rgba(20, 184, 166, 0.3);
            border-radius: 3px;
        }
        
        .sidebar-header {
            padding: 1.5rem 1rem;
            border-bottom: 1px solid #1e293b;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        .sidebar-logo {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--primary);
            font-weight: 800;
            font-size: 1.1rem;
        }
        
        .sidebar-user {
            padding: 1.25rem 1rem;
            border-bottom: 1px solid #1e293b;
            background: rgba(20, 184, 166, 0.04);
        }
        .user-avatar {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary), var(--accent));
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 1.2rem;
            color: white;
            margin-bottom: 0.5rem;
        }
        .user-name {
            font-weight: 600;
            font-size: 0.95rem;
            margin-bottom: 0.25rem;
            color: #e2e8f0;
            word-break: break-word;
        }
        .user-id {
            font-size: 0.75rem;
            color: #94a3b8;
        }
        
        .sidebar-nav {
            flex: 1;
            padding: 1rem 0;
        }
        .nav-section {
            margin-bottom: 1.5rem;
        }
        .nav-section-title {
            padding: 0.5rem 1rem;
            font-size: 0.7rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #94a3b8;
            opacity: 0.8;
        }
        
        .nav-item {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.75rem 1rem;
            color: #94a3b8;
            text-decoration: none;
            transition: all 0.3s;
            position: relative;
            font-size: 0.9rem;
        }
        .nav-item::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 3px;
            background: var(--primary);
            transform: scaleY(0);
            transition: transform 0.3s;
        }
        .nav-item:hover,
        .nav-item.active {
            background: rgba(20, 184, 166, 0.1);
            color: #ffffff;
        }
        .nav-item:hover::before,
        .nav-item.active::before {
            transform: scaleY(1);
        }
        .nav-icon {
            width: 20px;
            height: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #94a3b8;
        }
        .nav-item:hover .nav-icon,
        .nav-item.active .nav-icon {
            color: #14b8a6;
        }
        
        .sidebar-footer {
            padding: 1rem;
            border-top: 1px solid #1e293b;
        }
        .logout-btn {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.75rem 1rem;
            background: rgba(239, 68, 68, 0.08);
            border: 1px solid rgba(239, 68, 68, 0.25);
            border-radius: 8px;
            color: #ef4444;
            text-decoration: none;
            font-weight: 600;
            font-size: 0.9rem;
            transition: all 0.3s;
            width: 100%;
            justify-content: center;
        }
        .logout-btn:hover {
            background: rgba(239, 68, 68, 0.2);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(239, 68, 68, 0.15);
        }
        
        /* Main Content Area */
        .main-content {
            margin-left: 260px;
            flex: 1;
            display: flex;
            flex-direction: column;
            min-width: 0;
            width: 100%;
        }
        .container {
            width: 100%;
            max-width: 1320px;
            margin-left: auto;
            margin-right: auto;
        }
        
        /* Top Bar */
        .topbar {
            background: var(--bg-secondary);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid var(--border);
            padding: 0.85rem 1.75rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 1rem;
            position: sticky;
            top: 0;
            z-index: 100;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            transition: background 0.3s, border-color 0.3s;
            min-height: 62px;
        }
        .topbar-left {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            min-width: 0;
        }
        .topbar-title {
            font-family: 'Outfit', sans-serif;
            font-size: 1rem;
            font-weight: 700;
            color: var(--text-primary);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .topbar-right {
            display: flex;
            align-items: center;
            gap: 0.85rem;
            flex-shrink: 0;
        }
        .theme-toggle {
            padding: 0.45rem 0.8rem;
            background: var(--bg-tertiary);
            border: 1px solid var(--border);
            border-radius: 999px;
            cursor: pointer;
            color: var(--text-primary);
            transition: all 0.25s;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.4rem;
            font-size: 0.78rem;
            font-weight: 600;
            font-family: inherit;
        }
        .theme-toggle:hover {
            background: var(--primary);
            color: #ffffff;
            border-color: var(--primary);
        }
        
        .hamburger-btn {
            display: none;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            background: var(--bg-tertiary);
            border: 1px solid var(--border);
            border-radius: 8px;
            cursor: pointer;
            color: var(--text-primary);
            flex-direction: column;
            gap: 5px;
            padding: 8px;
            transition: all 0.3s;
        }
        .hamburger-btn:hover {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
        }
        .hamburger-btn span {
            display: block;
            width: 100%;
            height: 2px;
            background: currentColor;
            border-radius: 2px;
            transition: all 0.3s;
        }
        
        .hamburger-btn.active span:nth-child(1) {
            transform: translateY(7px) rotate(45deg);
        }
        .hamburger-btn.active span:nth-child(2) {
            opacity: 0;
        }
        .hamburger-btn.active span:nth-child(3) {
            transform: translateY(-7px) rotate(-45deg);
        }
        
        /* Mobile Overlay */
        .sidebar-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.5);
            z-index: 999;
            backdrop-filter: blur(2px);
        }
        .sidebar-overlay.open {
            display: block;
        }
        
        @media (max-width: 1024px) {
            .left-sidebar {
                transform: translateX(-100%);
            }
            .left-sidebar.open {
                transform: translateX(0);
            }
            .main-content {
                margin-left: 0;
            }
            .topbar {
                justify-content: space-between !important;
            }
            .hamburger-btn {
                display: flex !important;
            }
        }
        
        @media (max-width: 768px) {
            .topbar {
                flex-direction: row;
                padding: 0.75rem 1rem;
            }
            .topbar-date {
                display: none;
            }
            .container {
                padding-left: 1rem !important;
                padding-right: 1rem !important;
            }
        }
        
        @media print {
            .left-sidebar, .topbar, .sidebar-overlay {
                display: none !important;
            }
            .main-content {
                margin-left: 0 !important;
            }
            body {
                background: #fff !important;
                color: #000 !important;
            }
        }
    </style>
</head>
<body>

<!-- Sidebar Overlay (mobile) -->
<div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>

<!-- Left Sidebar Navigation -->
<?php require __DIR__ . '/partials/sidebar.php'; ?>

<!-- Main Content Area -->
<div class="main-content">

    <!-- Topbar -->
    <?php require __DIR__ . '/partials/topbar.php'; ?>

    <!-- Inline Sidebar State Restoration -->
    <script>
        (function() {
            const sidebarOpen = localStorage.getItem('mms_client_sidebar_open') === 'true';
            if (sidebarOpen && window.innerWidth <= 1024) {
                const sidebar = document.getElementById('leftSidebar');
                const overlay = document.getElementById('sidebarOverlay');
                const btn     = document.getElementById('hamburgerBtn');
                if (sidebar) sidebar.classList.add('open');
                if (overlay) overlay.classList.add('open');
                if (btn) btn.classList.add('active');
            }
        })();
    </script>

    <!-- Inner View Content -->
    <?php require __DIR__ . '/' . $view; ?>

</div><!-- End main-content -->

<!-- Floating Client Portal AI Assistant Pop-Up -->
<?php require __DIR__ . '/partials/ai_assistant.php'; ?>

<script>
function syncClientThemeUI(theme) {
    const icon  = document.getElementById('clientThemeIcon');
    const label = document.getElementById('clientThemeLabel');
    const btn   = document.getElementById('clientThemeBtn');
    if (icon) {
        icon.innerHTML = theme === 'dark'
            ? '<circle cx="12" cy="12" r="4"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/>'
            : '<path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/>';
    }
    if (label) {
        label.textContent = theme === 'dark' ? 'Day' : 'Dark';
    }
    if (btn) {
        btn.title = theme === 'dark' ? 'Switch to Day Mode' : 'Switch to Dark Mode';
    }
}

function toggleTheme() {
    const html = document.documentElement;
    const currentTheme = html.getAttribute('data-theme') || 'light';
    const newTheme = currentTheme === 'light' ? 'dark' : 'light';
    html.setAttribute('data-theme', newTheme);
    localStorage.setItem('mms_client_theme', newTheme);
    syncClientThemeUI(newTheme);
}

document.addEventListener('DOMContentLoaded', () => {
    const current = document.documentElement.getAttribute('data-theme') || 'light';
    syncClientThemeUI(current);
});

function toggleSidebar() {
    const sidebar = document.getElementById('leftSidebar');
    const overlay = document.getElementById('sidebarOverlay');
    const btn     = document.getElementById('hamburgerBtn');
    
    if (!sidebar) return;
    
    const isOpen = sidebar.classList.toggle('open');
    if (overlay) overlay.classList.toggle('open', isOpen);
    if (btn) btn.classList.toggle('active', isOpen);
    localStorage.setItem('mms_client_sidebar_open', isOpen ? 'true' : 'false');
}

// Global function to close sidebar
function closeSidebar() {
    const sidebar = document.getElementById('leftSidebar');
    const overlay = document.getElementById('sidebarOverlay');
    const btn     = document.getElementById('hamburgerBtn');
    if (sidebar) sidebar.classList.remove('open');
    if (overlay) overlay.classList.remove('open');
    if (btn) btn.classList.remove('active');
    localStorage.setItem('mms_client_sidebar_open', 'false');
}
</script>

</body>
</html>
