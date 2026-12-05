<?php
$initials = strtoupper(substr($clientInfo['first_name'] ?? 'C', 0, 1) . substr($clientInfo['last_name'] ?? '', 0, 1));
?>
<style>
    .container { max-width: 1100px; margin: 0 auto; padding: 2rem; }
    
    .header {
        margin-bottom: 2rem;
    }
    .header h1 {
        font-family: 'Outfit', sans-serif;
        font-size: 2rem;
        font-weight: 700;
        color: var(--primary);
    }
    .header p {
        color: var(--text-secondary);
        font-size: 0.9rem;
        margin-top: 0.25rem;
    }

    .profile-layout {
        display: grid;
        grid-template-columns: minmax(260px, 300px) minmax(0, 1fr);
        gap: 2rem;
        align-items: start;
    }
    .profile-layout > * { min-width: 0; }
    
    @media (max-width: 900px) {
        .profile-layout {
            grid-template-columns: 1fr;
        }
    }

    .card {
        background: var(--bg-secondary);
        border: 1px solid var(--border);
        border-radius: 16px;
        padding: 2rem;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.02);
        transition: background 0.3s, border-color 0.3s;
    }

    /* Left Card: Avatar & Quick Info */
    .avatar-card {
        display: flex;
        flex-direction: column;
        align-items: center;
        text-align: center;
    }
    
    .profile-avatar {
        width: 96px;
        height: 96px;
        border-radius: 50%;
        background: linear-gradient(135deg, var(--primary), var(--accent));
        display: flex;
        align-items: center;
        justify-content: center;
        font-family: 'Outfit', sans-serif;
        font-weight: 700;
        font-size: 2.25rem;
        color: white;
        margin-bottom: 1.25rem;
        box-shadow: 0 8px 16px rgba(20, 184, 166, 0.2);
    }
    
    .profile-name {
        font-family: 'Outfit', sans-serif;
        font-size: 1.25rem;
        font-weight: 700;
        color: var(--text-primary);
        margin-bottom: 0.25rem;
        word-break: break-word;
    }
    
    .profile-role {
        font-size: 0.72rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: var(--primary);
        background: rgba(20, 184, 166, 0.08);
        padding: 0.25rem 0.75rem;
        border-radius: 50px;
        margin-bottom: 1.5rem;
    }

    .profile-meta {
        width: 100%;
        border-top: 1px solid var(--border);
        padding-top: 1.25rem;
        margin-top: 0.5rem;
    }
    
    .meta-item {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        padding: 0.6rem 0;
        font-size: 0.85rem;
        color: var(--text-secondary);
        text-align: left;
    }
    
    .meta-item strong {
        color: var(--text-primary);
        font-weight: 600;
        word-break: break-word;
    }
    
    .meta-icon {
        font-size: 1.15rem;
        width: 24px;
        text-align: center;
    }

    /* Right Card: Form Styling */
    .section-title {
        font-family: 'Outfit', sans-serif;
        font-size: 1.1rem;
        font-weight: 700;
        color: var(--primary);
        margin-bottom: 1.25rem;
        padding-bottom: 0.5rem;
        border-bottom: 1px solid rgba(20, 184, 166, 0.15);
    }
    
    .form-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1.25rem;
    }
    
    .form-grid.three-col {
        grid-template-columns: 1fr 1fr 1fr;
    }
    
    .full-width {
        grid-column: span 2;
    }
    
    .three-col .full-width {
        grid-column: span 3;
    }
    
    @media (max-width: 600px) {
        .form-grid, .form-grid.three-col {
            grid-template-columns: 1fr;
        }
        .full-width, .three-col .full-width {
            grid-column: span 1;
        }
    }

    .form-group {
        display: flex;
        flex-direction: column;
    }
    
    .form-group label {
        font-size: 0.72rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: var(--text-secondary);
        margin-bottom: 0.5rem;
    }
    
    .form-group input {
        width: 100%;
        padding: 0.8rem 1rem;
        background: var(--bg-primary);
        border: 1px solid var(--border);
        border-radius: 10px;
        color: var(--text-primary);
        font-family: inherit;
        font-size: 0.9rem;
        transition: all 0.25s;
    }
    
    .form-group input:focus {
        outline: none;
        border-color: var(--primary);
        box-shadow: 0 0 0 3px rgba(20, 184, 166, 0.15);
        background: var(--bg-secondary);
    }
    
    .form-group input[readonly] {
        background: var(--bg-tertiary);
        cursor: not-allowed;
        opacity: 0.8;
    }
    
    .form-actions {
        margin-top: 2rem;
        display: flex;
        justify-content: flex-end;
    }

    .btn {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        padding: 0.8rem 1.75rem;
        background: var(--bg-tertiary);
        color: var(--text-primary);
        text-decoration: none;
        border-radius: 10px;
        font-weight: 600;
        font-size: 0.9rem;
        border: 1px solid var(--border);
        cursor: pointer;
        transition: all 0.25s;
    }
    
    .btn-primary {
        background: linear-gradient(135deg, var(--primary), var(--accent));
        color: white;
        border: none;
        box-shadow: 0 4px 12px rgba(20, 184, 166, 0.2);
    }
    
    .btn-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(20, 184, 166, 0.3);
    }
    
    .btn-primary:active {
        transform: translateY(0);
    }

    /* Alerts */
    .alert {
        padding: 1rem 1.25rem;
        border-radius: 10px;
        margin-bottom: 1.5rem;
        font-weight: 550;
        font-size: 0.9rem;
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }
    
    .alert-success {
        background: rgba(16, 185, 129, 0.08);
        border: 1px solid var(--success);
        color: var(--success);
    }
    
    .alert-error {
        background: rgba(239, 68, 68, 0.08);
        border: 1px solid var(--danger);
        color: var(--danger);
    }
</style>

<div class="container">
    <div class="header">
        <h1>👤 My Profile</h1>
        <p>Manage your personal information and contact details</p>
    </div>

    <div class="profile-layout">
        <!-- Left: Quick Info Card -->
        <div class="card avatar-card">
            <div class="profile-avatar"><?= htmlspecialchars($initials) ?></div>
            <div class="profile-name"><?= htmlspecialchars(($clientInfo['first_name'] ?? '') . ' ' . ($clientInfo['last_name'] ?? '')) ?></div>
            <div class="profile-role">Active Member</div>
            
            <div class="profile-meta">
                <div class="meta-item">
                    <span class="meta-icon">📞</span>
                    <div>
                        <div style="font-size: 0.7rem; text-transform: uppercase; color: var(--text-secondary); font-weight: 700;">Phone</div>
                        <strong><?= htmlspecialchars($clientInfo['phone'] ?? 'Not specified') ?></strong>
                    </div>
                </div>
                <div class="meta-item">
                    <span class="meta-icon">📧</span>
                    <div>
                        <div style="font-size: 0.7rem; text-transform: uppercase; color: var(--text-secondary); font-weight: 700;">Email</div>
                        <strong><?= htmlspecialchars($clientInfo['email'] ?? 'Not specified') ?></strong>
                    </div>
                </div>
                <div class="meta-item">
                    <span class="meta-icon">📍</span>
                    <div>
                        <div style="font-size: 0.7rem; text-transform: uppercase; color: var(--text-secondary); font-weight: 700;">Address</div>
                        <strong><?= htmlspecialchars($clientInfo['address'] ?? 'Not specified') ?></strong>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right: Edit Form Card -->
        <div class="card">
            <?php if ($success): ?>
            <div class="alert alert-success">
                <span>✅</span>
                <span><?= htmlspecialchars($success) ?></span>
            </div>
            <?php endif; ?>
            
            <?php if ($error): ?>
            <div class="alert alert-error">
                <span>⚠️</span>
                <span><?= htmlspecialchars($error) ?></span>
            </div>
            <?php endif; ?>

            <form method="POST">
            <?= csrf_field() ?>
                <div class="section-title">Personal Information</div>
                <div class="form-grid three-col" style="margin-bottom: 2rem;">
                    <div class="form-group">
                        <label>First Name <span style="color:var(--danger)">*</span></label>
                        <input type="text" name="first_name" value="<?= htmlspecialchars($clientInfo['first_name'] ?? '') ?>" required>
                    </div>

                    <div class="form-group">
                        <label>Middle Name</label>
                        <input type="text" name="middle_name" value="<?= htmlspecialchars($clientInfo['middle_name'] ?? '') ?>">
                    </div>

                    <div class="form-group">
                        <label>Last Name <span style="color:var(--danger)">*</span></label>
                        <input type="text" name="last_name" value="<?= htmlspecialchars($clientInfo['last_name'] ?? '') ?>" required>
                    </div>

                    <div class="form-group full-width">
                        <label>National ID Number (Read-only)</label>
                        <input type="text" name="id_number" value="<?= htmlspecialchars($clientInfo['id_number'] ?? '') ?>" readonly>
                    </div>
                </div>

                <div class="section-title">Contact Information</div>
                <div class="form-grid">
                    <div class="form-group">
                        <label>Phone Number</label>
                        <input type="tel" name="phone" value="<?= htmlspecialchars($clientInfo['phone'] ?? '') ?>">
                    </div>

                    <div class="form-group">
                        <label>Email Address</label>
                        <input type="email" name="email" value="<?= htmlspecialchars($clientInfo['email'] ?? '') ?>">
                    </div>

                    <div class="form-group full-width">
                        <label>Residential Address</label>
                        <input type="text" name="address" value="<?= htmlspecialchars($clientInfo['address'] ?? '') ?>">
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">💾 Save Profile Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>
