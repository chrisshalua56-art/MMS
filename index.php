<?php require __DIR__ . '/../partials/header.php'; ?>

<style>
.notif-list { max-width: 920px; width: 100%; margin: 0 auto; }
.notif-item { background: var(--card); border: 1px solid var(--border); border-radius: var(--radius); padding: 1.25rem; margin-bottom: 0.75rem; display: flex; gap: 1rem; align-items: flex-start; flex-wrap: wrap; transition: all 0.2s; }
.notif-item:hover { box-shadow: 0 2px 8px rgba(0,0,0,0.08); transform: translateY(-1px); }
.notif-item.unread { background: var(--primary-light); border-color: var(--primary); }
.notif-icon { width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
.notif-icon.info { background: var(--info-bg); color: var(--info-text); }
.notif-icon.success { background: var(--success-bg); color: var(--success-text); }
.notif-icon.warning { background: var(--warning-bg); color: var(--warning-text); }
.notif-icon.danger { background: var(--danger-bg); color: var(--danger-text); }
.notif-content { flex: 1; }
.notif-title { font-size: 0.92rem; font-weight: 700; color: var(--text); margin-bottom: 0.25rem; }
.notif-message { font-size: 0.82rem; color: var(--muted); line-height: 1.5; }
.notif-time { font-size: 0.72rem; color: var(--muted); margin-top: 0.5rem; display: flex; align-items: center; gap: 0.3rem; }
.notif-actions { display: flex; flex-direction: column; gap: 0.5rem; align-items: flex-end; }
.notif-badge { padding: 0.25rem 0.6rem; font-size: 0.7rem; font-weight: 600; border-radius: 12px; white-space: nowrap; }
.notif-badge.unread { background: #2563eb; color: #ffffff; }
.notif-badge.read { background: var(--bg); color: var(--muted); border: 1px solid var(--border); }
.empty-state { text-align: center; padding: 4rem 2rem; color: var(--muted); }
.empty-state svg { width: 64px; height: 64px; margin-bottom: 1rem; opacity: 0.4; }
</style>

<div class="notif-list">
    <div class="page-header" style="display:flex;justify-content:space-between;align-items:center;">
        <div>
            <h1 class="page-title">Notifications</h1>
            <p style="font-size:0.85rem;color:var(--muted);margin-top:0.25rem;">Stay updated with system alerts and activities</p>
        </div>
        <?php if (!empty($notifications)): ?>
        <form method="POST" action="<?= url('notifications/readAll') ?>" style="margin:0;">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-secondary" style="font-size:0.8rem;">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>
                Mark All as Read
            </button>
        </form>
        <?php endif; ?>
    </div>

    <?php if (empty($notifications)): ?>
    <div class="empty-state">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
            <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/>
            <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
        </svg>
        <div style="font-size:1rem;font-weight:600;margin-bottom:0.5rem;">No notifications yet</div>
        <div style="font-size:0.85rem;">You'll see important updates and alerts here</div>
    </div>
    <?php else: ?>
        <?php foreach ($notifications as $notif): ?>
        <div class="notif-item <?= $notif['is_read'] ? '' : 'unread' ?>">
            <div class="notif-icon <?= htmlspecialchars($notif['type']) ?>">
                <?php if ($notif['type'] === 'success'): ?>
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                <?php elseif ($notif['type'] === 'warning'): ?>
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                <?php elseif ($notif['type'] === 'danger'): ?>
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
                <?php else: ?>
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
                <?php endif; ?>
            </div>
            
            <div class="notif-content">
                <div class="notif-title"><?= htmlspecialchars($notif['title']) ?></div>
                <div class="notif-message"><?= htmlspecialchars($notif['message']) ?></div>
                <div class="notif-time">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                    <?php
                    $time = strtotime($notif['created_at']);
                    $diff = time() - $time;
                    if ($diff < 60) echo 'Just now';
                    elseif ($diff < 3600) echo floor($diff/60) . ' minutes ago';
                    elseif ($diff < 86400) echo floor($diff/3600) . ' hours ago';
                    elseif ($diff < 604800) echo floor($diff/86400) . ' days ago';
                    else echo date('M d, Y', $time);
                    ?>
                </div>
            </div>
            
            <div class="notif-actions">
                <span class="notif-badge <?= $notif['is_read'] ? 'read' : 'unread' ?>">
                    <?= $notif['is_read'] ? 'Read' : 'New' ?>
                </span>
                <?php if (!$notif['is_read']): ?>
                <form method="POST" action="<?= url('notifications/read') ?>" style="margin:0;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int)$notif['id'] ?>">
                    <button type="submit" style="font-size:0.72rem;color:var(--primary);background:none;border:none;padding:0;cursor:pointer;font-weight:600;">
                        Mark as read
                    </button>
                </form>
                <?php endif; ?>
                <?php if ($notif['link']): ?>
                <a href="<?= url($notif['link']) ?>" 
                   style="font-size:0.72rem;color:var(--primary);text-decoration:none;font-weight:600;">
                    View →
                </a>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../partials/footer.php'; ?>
