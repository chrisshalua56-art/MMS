<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password | MMS Client Portal</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600&family=Outfit:wght@500;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #10b981; --primary-dark: #059669;
            --bg: #020617; --card: rgba(255,255,255,0.05);
            --text: #ffffff; --muted: #94a3b8;
            --border: rgba(255,255,255,0.1);
            --danger: #f87171;
        }
        * { margin:0; padding:0; box-sizing:border-box; }
        body {
            font-family:'Inter',sans-serif;
            background: linear-gradient(135deg,#020617 0%,#064e3b 100%);
            min-height:100vh; display:flex; align-items:center; justify-content:center;
            position:relative; overflow:hidden;
        }
        body::before {
            content:''; position:absolute; top:-20%; left:-10%; width:50%; height:50%;
            background:radial-gradient(circle,rgba(16,185,129,0.2) 0%,transparent 70%);
            filter:blur(40px); z-index:0;
        }
        .card {
            background:var(--card); backdrop-filter:blur(20px);
            border:1px solid var(--border); border-radius:1.5rem;
            padding:2.75rem; width:100%; max-width:420px; z-index:10;
            box-shadow:0 25px 50px -12px rgba(0,0,0,0.5);
            animation:up 0.5s cubic-bezier(0.4,0,0.2,1);
        }
        @keyframes up { from{opacity:0;transform:translateY(24px)} to{opacity:1;transform:none} }
        .logo {
            text-align:center; margin-bottom:2rem;
        }
        .logo-icon {
            width:56px; height:56px; background:rgba(16,185,129,0.15);
            border:1px solid rgba(16,185,129,0.3); border-radius:1rem;
            display:flex; align-items:center; justify-content:center;
            margin:0 auto 1rem; color:var(--primary);
        }
        .logo h1 { font-family:'Outfit',sans-serif; font-size:1.75rem; color:var(--text); margin-bottom:0.3rem; }
        .logo p { color:var(--muted); font-size:0.875rem; }
        
        .fg { margin-bottom:1.25rem; }
        .fg label { display:block; font-size:0.75rem; font-weight:700; color:var(--muted); margin-bottom:0.4rem; text-transform:uppercase; letter-spacing:0.05em; }
        .fg input {
            width:100%; padding:0.8rem 1rem;
            background:rgba(15,23,42,0.5); border:1px solid var(--border);
            color:#fff; border-radius:0.75rem; font-size:0.95rem; font-family:inherit;
            transition:all 0.25s;
        }
        .fg input:focus { outline:none; border-color:var(--primary); box-shadow:0 0 0 3px rgba(16,185,129,0.2); background:rgba(15,23,42,0.8); }
        .btn {
            width:100%; padding:0.9rem; border:none; border-radius:0.75rem;
            font-size:1rem; font-weight:700; cursor:pointer;
            background:linear-gradient(135deg,var(--primary),var(--primary-dark));
            color:#fff; margin-top:0.5rem;
            box-shadow:0 4px 12px rgba(16,185,129,0.3);
            transition:all 0.25s;
        }
        .btn:hover { transform:translateY(-2px); box-shadow:0 8px 20px rgba(16,185,129,0.4); }
        .error {
            background:rgba(239,68,68,0.1); border:1px solid rgba(239,68,68,0.25);
            color:#fca5a5; padding:0.875rem; border-radius:0.75rem;
            font-size:0.875rem; margin-bottom:1.25rem; text-align:center;
        }
        .success-box {
            background:rgba(16,185,129,0.1); border:1px solid rgba(16,185,129,0.25);
            color:#a7f3d0; padding:0.875rem; border-radius:0.75rem;
            font-size:0.875rem; margin-bottom:1.25rem; text-align:center;
        }
        .success-box a { color:var(--primary); font-weight:700; }
        .foot { text-align:center; margin-top:1.5rem; font-size:0.85rem; color:var(--muted); }
        .foot a { color:var(--primary); text-decoration:none; font-weight:600; }
    </style>
</head>
<body>
<div class="card">
    <div class="logo">
        <div class="logo-icon">
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
        </div>
        <h1>Reset Password</h1>
        <p>Enter your client email to request a reset link</p>
    </div>

    <?php if (!empty($error)): ?>
        <div class="error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if (!empty($success)): ?>
        <div class="success-box"><?= $success ?></div>
    <?php endif; ?>

    <form action="<?= url('client/forgot-password') ?>" method="POST">
            <?= csrf_field() ?>
        <div class="fg">
            <label>Email Address</label>
            <input type="email" name="email" required placeholder="e.g. john@example.com" autofocus>
        </div>
        <button type="submit" class="btn">Send Reset Link</button>
    </form>

    <p class="foot"><a href="<?= url('client/login') ?>">Back to Sign In</a></p>
</div>
</body>
</html>
