<?php
$pt = $pageTitle ?? '';
$activeDashboard = ($pt === 'Client Dashboard') ? 'active' : '';
$activeApply = ($pt === 'Apply for Loan') ? 'active' : '';
$activeLoans = ($pt === 'My Loans' || strpos($pt, 'Loan Details') !== false || strpos($pt, 'Application Status') !== false) ? 'active' : '';
$activeSavings = ($pt === 'My Savings Account') ? 'active' : '';
$activePayments = ($pt === 'Payment History' || $pt === 'Payment Receipt') ? 'active' : '';
$activeProfile = ($pt === 'My Profile') ? 'active' : '';
$activeSettings = ($pt === 'Account Settings') ? 'active' : '';
$activeSupport = ($pt === 'Help & Support') ? 'active' : '';
?>
<div class="left-sidebar" id="leftSidebar">
    <!-- Logo -->
    <div class="sidebar-header">
        <div class="sidebar-logo">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                <rect x="2" y="4" width="20" height="16" rx="2"/>
                <line x1="2" y1="10" x2="22" y2="10"/>
            </svg>
            MMS Client
        </div>
    </div>
    
    <!-- User Info -->
    <div class="sidebar-user">
        <div class="user-avatar">
            <?= strtoupper(substr($clientInfo['first_name'] ?? 'C', 0, 1)) ?>
        </div>
        <div class="user-name"><?= htmlspecialchars($clientInfo['first_name'] ?? 'Client') ?> <?= htmlspecialchars($clientInfo['last_name'] ?? '') ?></div>
        <div class="user-id">ID: <?= htmlspecialchars($clientInfo['id_number'] ?? 'N/A') ?></div>
    </div>
    
    <!-- Navigation Menu -->
    <nav class="sidebar-nav">
        
        <div class="nav-section">
            <div class="nav-section-title">Main Menu</div>
            <a href="<?= url('client/dashboard') ?>" class="nav-item <?= $activeDashboard ?>">
                <span class="nav-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/>
                        <rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/>
                    </svg>
                </span>
                Dashboard
            </a>
            <a href="<?= url('client/loan/apply') ?>" class="nav-item <?= $activeApply ?>">
                <span class="nav-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                        <polyline points="14 2 14 8 20 8"/><line x1="12" y1="18" x2="12" y2="12"/>
                        <line x1="9" y1="15" x2="15" y2="15"/>
                    </svg>
                </span>
                Apply for Loan
            </a>
            <a href="<?= url('client/loans') ?>" class="nav-item <?= $activeLoans ?>">
                <span class="nav-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="2" y="5" width="20" height="14" rx="2"/>
                        <line x1="2" y1="10" x2="22" y2="10"/>
                    </svg>
                </span>
                My Loans
            </a>
        </div>
        
        <div class="nav-section">
            <div class="nav-section-title">Financial</div>
            <a href="<?= url('client/savings') ?>" class="nav-item <?= $activeSavings ?>">
                <span class="nav-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/><path d="M6 12h.01M18 12h.01"/>
                    </svg>
                </span>
                Savings Account
            </a>
            <a href="<?= url('client/payments') ?>" class="nav-item <?= $activePayments ?>">
                <span class="nav-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>
                    </svg>
                </span>
                Payment History
            </a>
            <a href="<?= url('client/statement/download') ?>" class="nav-item">
                <span class="nav-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                        <polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>
                    </svg>
                </span>
                Download Statement
            </a>
        </div>
        
        <div class="nav-section">
            <div class="nav-section-title">Account</div>
            <a href="<?= url('client/profile') ?>" class="nav-item <?= $activeProfile ?>">
                <span class="nav-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                        <circle cx="12" cy="7" r="4"/>
                    </svg>
                </span>
                My Profile
            </a>
            <a href="<?= url('client/settings') ?>" class="nav-item <?= $activeSettings ?>">
                <span class="nav-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="3"/><path d="M12 1v6m0 6v6"/>
                        <path d="m4.93 4.93 4.24 4.24m5.66 5.66 4.24 4.24"/>
                        <path d="M1 12h6m6 0h6"/><path d="m4.93 19.07 4.24-4.24m5.66-5.66 4.24-4.24"/>
                    </svg>
                </span>
                Settings
            </a>
            <a href="<?= url('client/support') ?>" class="nav-item <?= $activeSupport ?>">
                <span class="nav-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="10"/><path d="M12 16v-4m0-4h.01"/>
                    </svg>
                </span>
                Help & Support
            </a>
        </div>
        
    </nav>
    
    <!-- Logout Button -->
    <div class="sidebar-footer">
        <a href="<?= url('client/logout') ?>" class="logout-btn">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                <polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>
            </svg>
            Sign Out
        </a>
    </div>
</div>
