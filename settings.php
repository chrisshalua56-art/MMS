<style>
    .container { max-width: 800px; margin: 0 auto; padding: 2rem; }
    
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

    .card {
        background: var(--bg-secondary);
        border: 1px solid var(--border);
        border-radius: 16px;
        padding: 2rem;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.02);
        transition: background 0.3s, border-color 0.3s;
    }

    .section-title {
        font-family: 'Outfit', sans-serif;
        font-size: 1.1rem;
        font-weight: 700;
        color: var(--primary);
        margin-bottom: 1.25rem;
        padding-bottom: 0.5rem;
        border-bottom: 1px solid rgba(20, 184, 166, 0.15);
    }
    
    .form-group {
        display: flex;
        flex-direction: column;
        margin-bottom: 1.25rem;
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
        <h1>⚙️ Account Settings</h1>
        <p>Update your account password and security preferences</p>
    </div>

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
            <div class="section-title">Change Password</div>
            
            <div class="form-group">
                <label>Current Password <span style="color:var(--danger)">*</span></label>
                <input type="password" name="current_password" required placeholder="••••••••">
            </div>

            <div class="form-group">
                <label>New Password <span style="color:var(--danger)">*</span></label>
                <input type="password" name="new_password" required minlength="8" placeholder="At least 8 characters">
            </div>

            <div class="form-group">
                <label>Confirm New Password <span style="color:var(--danger)">*</span></label>
                <input type="password" name="confirm_password" required minlength="6" placeholder="Re-enter new password">
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">💾 Update Password</button>
            </div>
        </form>
    </div>
</div>
