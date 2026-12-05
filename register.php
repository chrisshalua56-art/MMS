<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Open Account | MMS</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600&family=Outfit:wght@500;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary:#10b981; --primary-dark:#059669;
            --bg:#020617; --card:rgba(255,255,255,0.05);
            --text:#ffffff; --muted:#94a3b8;
            --border:rgba(255,255,255,0.1);
            --danger:#f87171; --warning:#fbbf24;
        }
        * { margin:0; padding:0; box-sizing:border-box; }
        body {
            font-family:'Inter',sans-serif;
            background:linear-gradient(135deg,#020617 0%,#064e3b 100%);
            min-height:100vh; display:flex; align-items:flex-start;
            justify-content:center; padding:2rem 1rem; position:relative;
        }
        body::before {
            content:''; position:fixed; top:-20%; left:-10%; width:50%; height:50%;
            background:radial-gradient(circle,rgba(16,185,129,0.15) 0%,transparent 70%);
            filter:blur(40px); z-index:0;
        }
        .wrap { width:100%; max-width:640px; z-index:10; }

        /* ── Progress Steps ── */
        .steps {
            display:flex; align-items:center; justify-content:center;
            gap:0; margin-bottom:2rem;
        }
        .step-item { display:flex; flex-direction:column; align-items:center; flex:1; position:relative; }
        .step-item:not(:last-child)::after {
            content:''; position:absolute; top:18px; left:50%; width:100%; height:2px;
            background:rgba(255,255,255,0.1); z-index:0;
        }
        .step-item.done:not(:last-child)::after { background:var(--primary); }
        .step-circle {
            width:36px; height:36px; border-radius:50%;
            display:flex; align-items:center; justify-content:center;
            font-size:0.8rem; font-weight:800; z-index:1;
            border:2px solid rgba(255,255,255,0.15);
            background:#0f172a; color:var(--muted);
            transition:all 0.3s;
        }
        .step-item.active .step-circle { border-color:var(--primary); color:var(--primary); background:rgba(16,185,129,0.1); }
        .step-item.done .step-circle { background:var(--primary); border-color:var(--primary); color:#fff; }
        .step-label { font-size:0.65rem; font-weight:700; color:var(--muted); margin-top:0.4rem; text-transform:uppercase; letter-spacing:0.05em; text-align:center; }
        .step-item.active .step-label { color:var(--primary); }
        .step-item.done .step-label { color:var(--primary); }

        /* ── Card ── */
        .card {
            background:var(--card); backdrop-filter:blur(20px);
            border:1px solid var(--border); border-radius:1.5rem;
            padding:2.25rem; box-shadow:0 25px 50px -12px rgba(0,0,0,0.5);
            animation:up 0.4s ease;
        }
        @keyframes up { from{opacity:0;transform:translateY(16px)} to{opacity:1;transform:none} }
        .card-title { font-family:'Outfit',sans-serif; font-size:1.4rem; font-weight:700; color:var(--text); margin-bottom:0.3rem; }
        .card-sub { color:var(--muted); font-size:0.875rem; margin-bottom:1.75rem; }

        /* ── Section divider ── */
        .section-label {
            font-size:0.7rem; font-weight:800; text-transform:uppercase;
            letter-spacing:0.08em; color:var(--primary);
            border-bottom:1px solid rgba(16,185,129,0.2);
            padding-bottom:0.5rem; margin:1.5rem 0 1rem;
        }

        /* ── Form ── */
        .grid2 { display:grid; grid-template-columns:1fr 1fr; gap:1rem; }
        .grid3 { display:grid; grid-template-columns:1fr 1fr 1fr; gap:1rem; }
        .span2 { grid-column:span 2; }
        .span3 { grid-column:span 3; }
        @media(max-width:560px) {
            .grid2,.grid3 { grid-template-columns:1fr; }
            .span2,.span3 { grid-column:span 1; }
        }
        .fg { margin-bottom:0; }
        .fg label { display:block; font-size:0.72rem; font-weight:700; color:var(--muted); margin-bottom:0.35rem; text-transform:uppercase; letter-spacing:0.05em; }
        .fg input, .fg select, .fg textarea {
            width:100%; padding:0.75rem 0.9rem;
            background:rgba(15,23,42,0.5); border:1px solid var(--border);
            color:#fff; border-radius:0.65rem; font-size:0.9rem; font-family:inherit;
            transition:all 0.2s;
        }
        .fg select option { background:#0f172a; }
        .fg input::placeholder, .fg textarea::placeholder { color:#475569; }
        .fg input:focus, .fg select:focus, .fg textarea:focus {
            outline:none; border-color:var(--primary);
            box-shadow:0 0 0 3px rgba(16,185,129,0.2);
            background:rgba(15,23,42,0.8);
        }
        .fg textarea { height:80px; resize:none; }
        .required { color:#f87171; margin-left:2px; }

        /* ── Buttons ── */
        .btn-row { display:flex; gap:0.75rem; margin-top:1.75rem; }
        .btn-next {
            flex:1; padding:0.875rem; border:none; border-radius:0.75rem;
            font-size:0.95rem; font-weight:700; cursor:pointer;
            background:linear-gradient(135deg,var(--primary),var(--primary-dark));
            color:#fff; box-shadow:0 4px 12px rgba(16,185,129,0.3);
            transition:all 0.2s;
        }
        .btn-next:hover { transform:translateY(-2px); box-shadow:0 8px 20px rgba(16,185,129,0.4); }
        .btn-back {
            padding:0.875rem 1.5rem; border:1px solid var(--border);
            background:transparent; color:var(--muted); border-radius:0.75rem;
            font-size:0.9rem; font-weight:600; cursor:pointer; transition:all 0.2s;
        }
        .btn-back:hover { background:rgba(255,255,255,0.05); color:var(--text); }

        /* ── Error / Info ── */
        .error {
            background:rgba(239,68,68,0.1); border:1px solid rgba(239,68,68,0.25);
            color:#fca5a5; padding:0.875rem; border-radius:0.75rem;
            font-size:0.875rem; margin-bottom:1.25rem; text-align:center;
        }
        .info-box {
            background:rgba(16,185,129,0.06); border:1px solid rgba(16,185,129,0.2);
            border-radius:0.75rem; padding:1rem; font-size:0.82rem; color:var(--muted);
            margin-bottom:1.5rem; display:flex; gap:0.6rem; align-items:flex-start;
        }
        .info-box svg { flex-shrink:0; color:var(--primary); margin-top:1px; }

        /* ── Review summary ── */
        .review-row { display:flex; justify-content:space-between; padding:0.5rem 0; border-bottom:1px solid rgba(255,255,255,0.05); font-size:0.85rem; }
        .review-row:last-child { border-bottom:none; }
        .review-row .rk { color:var(--muted); }
        .review-row .rv { font-weight:600; color:var(--text); text-align:right; }

        .foot { text-align:center; margin-top:1.25rem; font-size:0.85rem; color:var(--muted); }
        .foot a { color:var(--primary); text-decoration:none; font-weight:600; }
    </style>
</head>
<body>
<div class="wrap">

    <!-- Progress Steps -->
    <div class="steps" id="stepsBar">
        <div class="step-item active" id="si1">
            <div class="step-circle">1</div>
            <div class="step-label">Account</div>
        </div>
        <div class="step-item" id="si2">
            <div class="step-circle">2</div>
            <div class="step-label">Personal</div>
        </div>
        <div class="step-item" id="si3">
            <div class="step-circle">3</div>
            <div class="step-label">Security</div>
        </div>
        <div class="step-item" id="si4">
            <div class="step-circle">4</div>
            <div class="step-label">Review</div>
        </div>
    </div>

    <div class="card">
        <?php if (!empty($error)): ?>
            <div class="error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form id="regForm" action="<?= url('client/register') ?>" method="POST">
            <?= csrf_field() ?>

            <!-- ══════════════════════════════════════
                 STEP 1 — Account Basics
            ══════════════════════════════════════ -->
            <div id="step1">
                <div class="card-title">Open Your MMS Account</div>
                <div class="card-sub">Fill in your basic details to create your account</div>

                <div class="section-label">Full Name</div>
                <div class="grid3">
                    <div class="fg">
                        <label>First Name <span class="required">*</span></label>
                        <input type="text" name="first_name" id="f_first_name" placeholder="Juma" required>
                    </div>
                    <div class="fg">
                        <label>Middle Name</label>
                        <input type="text" name="middle_name" id="f_middle_name" placeholder="Ali">
                    </div>
                    <div class="fg">
                        <label>Last Name <span class="required">*</span></label>
                        <input type="text" name="last_name" id="f_last_name" placeholder="Mwangi" required>
                    </div>
                </div>

                <div class="section-label">Identity & Contact</div>
                <div class="grid2">
                    <div class="fg">
                        <label>National ID / NIDA <span class="required">*</span></label>
                        <input type="text" name="id_number" id="f_id_number" placeholder="e.g. 19900101-12345-00001-2" required>
                    </div>
                    <div class="fg">
                        <label>Date of Birth <span class="required">*</span></label>
                        <input type="date" name="date_of_birth" id="f_dob" required>
                    </div>
                    <div class="fg">
                        <label>Gender <span class="required">*</span></label>
                        <select name="gender" id="f_gender" required>
                            <option value="">-- Select --</option>
                            <option value="Male">Male / Mwanaume</option>
                            <option value="Female">Female / Mwanamke</option>
                        </select>
                    </div>
                    <div class="fg">
                        <label>Phone Number <span class="required">*</span></label>
                        <input type="tel" name="phone" id="f_phone" placeholder="+255 712 345 678" required>
                    </div>
                    <div class="fg span2">
                        <label>Email Address <span class="required">*</span></label>
                        <input type="email" name="email" id="f_email" placeholder="juma@example.com" required>
                    </div>
                    <div class="fg span2">
                        <label>Home Address / Makazi</label>
                        <input type="text" name="address" id="f_address" placeholder="e.g. Kariakoo, Dar es Salaam">
                    </div>
                </div>

                <div class="btn-row">
                    <button type="button" class="btn-next" onclick="goStep(1,2)">Continue →</button>
                </div>
            </div>

            <!-- ══════════════════════════════════════
                 STEP 2 — Employment / Financial Info
            ══════════════════════════════════════ -->
            <div id="step2" style="display:none;">
                <div class="card-title">Personal & Financial Details</div>
                <div class="card-sub">This helps us assess your loan eligibility</div>

                <div class="section-label">Employment</div>
                <div class="grid2">
                    <div class="fg">
                        <label>Occupation / Kazi <span class="required">*</span></label>
                        <input type="text" name="occupation" id="f_occupation" placeholder="e.g. Mfanyabiashara" required>
                    </div>
                    <div class="fg">
                        <label>Employer / Mwajiri</label>
                        <input type="text" name="employer" id="f_employer" placeholder="e.g. Serikali / Self-employed">
                    </div>
                    <div class="fg">
                        <label>Monthly Income (TZS) <span class="required">*</span></label>
                        <input type="number" name="monthly_income" id="f_income" placeholder="e.g. 500000" min="0" required>
                    </div>
                    <div class="fg">
                        <label>Business Name (if any)</label>
                        <input type="text" name="business_name" id="f_biz_name" placeholder="e.g. Juma Traders">
                    </div>
                    <div class="fg">
                        <label>Business Type</label>
                        <select name="business_type" id="f_biz_type">
                            <option value="">-- Select --</option>
                            <option value="Retail">Retail / Rejareja</option>
                            <option value="Agriculture">Agriculture / Kilimo</option>
                            <option value="Transport">Transport / Usafiri</option>
                            <option value="Services">Services / Huduma</option>
                            <option value="Manufacturing">Manufacturing / Utengenezaji</option>
                            <option value="Other">Other / Nyingine</option>
                        </select>
                    </div>
                    <div class="fg">
                        <label>Business Location</label>
                        <input type="text" name="business_location" id="f_biz_loc" placeholder="e.g. Kariakoo Market">
                    </div>
                </div>

                <div class="btn-row">
                    <button type="button" class="btn-back" onclick="goStep(2,1)">← Back</button>
                    <button type="button" class="btn-next" onclick="goStep(2,3)">Continue →</button>
                </div>
            </div>

            <!-- ══════════════════════════════════════
                 STEP 3 — Password / Security
            ══════════════════════════════════════ -->
            <div id="step3" style="display:none;">
                <div class="card-title">Set Your Password</div>
                <div class="card-sub">Choose a strong password to secure your account</div>

                <div class="info-box">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    You will use your <strong style="color:#fff;">Email Address</strong> and this password to log in to the MMS Client Portal.
                </div>

                <div class="grid2" style="margin-bottom:1rem;">
                    <div class="fg">
                        <label>Password <span class="required">*</span></label>
                        <input type="password" name="password" id="f_password" placeholder="Min. 8 characters" required minlength="8">
                    </div>
                    <div class="fg">
                        <label>Confirm Password <span class="required">*</span></label>
                        <input type="password" id="f_password2" placeholder="Repeat password" required>
                    </div>
                </div>

                <!-- Password strength bar -->
                <div style="margin-bottom:1rem;">
                    <div style="height:4px; background:rgba(255,255,255,0.1); border-radius:2px; overflow:hidden;">
                        <div id="strengthBar" style="height:100%; width:0%; border-radius:2px; transition:all 0.3s;"></div>
                    </div>
                    <div id="strengthLabel" style="font-size:0.72rem; color:var(--muted); margin-top:0.3rem;"></div>
                </div>

                <div id="pwError" style="color:#f87171; font-size:0.8rem; margin-bottom:0.75rem; display:none;">Passwords do not match.</div>

                <div class="btn-row">
                    <button type="button" class="btn-back" onclick="goStep(3,2)">← Back</button>
                    <button type="button" class="btn-next" onclick="goStep(3,4)">Review →</button>
                </div>
            </div>

            <!-- ══════════════════════════════════════
                 STEP 4 — Review & Submit
            ══════════════════════════════════════ -->
            <div id="step4" style="display:none;">
                <div class="card-title">Review Your Details</div>
                <div class="card-sub">Please confirm everything is correct before submitting</div>

                <div class="section-label">Personal Information</div>
                <div id="reviewPersonal"></div>

                <div class="section-label">Financial Information</div>
                <div id="reviewFinancial"></div>

                <div class="info-box" style="margin-top:1.25rem;">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>
                    By submitting, a <strong style="color:#fff;">Savings Account</strong> will be automatically opened for you and you can apply for loans immediately.
                </div>

                <div class="btn-row">
                    <button type="button" class="btn-back" onclick="goStep(4,3)">← Back</button>
                    <button type="submit" class="btn-next">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" style="display:inline;vertical-align:middle;margin-right:0.4rem;"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                        Open My Account
                    </button>
                </div>
            </div>

        </form>

        <p class="foot">Already have an account? <a href="<?= url('client/login') ?>">Sign In</a></p>
    </div>
</div>

<script>
function goStep(from, to) {
    // Validate before moving forward
    if (to > from) {
        if (from === 1) {
            const req = ['f_first_name','f_last_name','f_id_number','f_dob','f_gender','f_phone','f_email'];
            for (const id of req) {
                const el = document.getElementById(id);
                if (!el.value.trim()) { el.focus(); alert('Please fill all required fields (marked with *).'); return; }
            }
            // Basic email check
            const em = document.getElementById('f_email').value;
            if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(em)) { alert('Please enter a valid email address.'); return; }
        }
        if (from === 2) {
            const occ = document.getElementById('f_occupation');
            const inc = document.getElementById('f_income');
            if (!occ.value.trim()) { occ.focus(); alert('Please enter your occupation.'); return; }
            if (!inc.value || parseFloat(inc.value) < 0) { inc.focus(); alert('Please enter your monthly income.'); return; }
        }
        if (from === 3) {
            const p1 = document.getElementById('f_password').value;
            const p2 = document.getElementById('f_password2').value;
            if (p1.length < 8) { alert('Password must be at least 8 characters.'); return; }
            if (p1 !== p2) { document.getElementById('pwError').style.display = 'block'; return; }
            document.getElementById('pwError').style.display = 'none';
        }
        if (to === 4) buildReview();
    }

    document.getElementById('step' + from).style.display = 'none';
    document.getElementById('step' + to).style.display = 'block';

    // Update step indicators
    for (let i = 1; i <= 4; i++) {
        const si = document.getElementById('si' + i);
        si.classList.remove('active','done');
        if (i < to) si.classList.add('done');
        if (i === to) si.classList.add('active');
        // Update circle content
        const circle = si.querySelector('.step-circle');
        if (i < to) circle.innerHTML = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg>';
        else circle.textContent = i;
    }
    window.scrollTo({top:0, behavior:'smooth'});
}

function buildReview() {
    const personal = [
        ['Full Name', [document.getElementById('f_first_name').value, document.getElementById('f_middle_name').value, document.getElementById('f_last_name').value].filter(Boolean).join(' ')],
        ['National ID', document.getElementById('f_id_number').value],
        ['Date of Birth', document.getElementById('f_dob').value],
        ['Gender', document.getElementById('f_gender').value],
        ['Phone', document.getElementById('f_phone').value],
        ['Email', document.getElementById('f_email').value],
        ['Address', document.getElementById('f_address').value || '—'],
    ];
    const financial = [
        ['Occupation', document.getElementById('f_occupation').value],
        ['Employer', document.getElementById('f_employer').value || '—'],
        ['Monthly Income', 'TZS ' + parseFloat(document.getElementById('f_income').value || 0).toLocaleString()],
        ['Business Name', document.getElementById('f_biz_name').value || '—'],
        ['Business Type', document.getElementById('f_biz_type').value || '—'],
        ['Business Location', document.getElementById('f_biz_loc').value || '—'],
    ];
    const esc = s => String(s ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    document.getElementById('reviewPersonal').innerHTML = personal.map(([k,v]) =>
        `<div class="review-row"><span class="rk">${esc(k)}</span><span class="rv">${esc(v)}</span></div>`).join('');
    document.getElementById('reviewFinancial').innerHTML = financial.map(([k,v]) =>
        `<div class="review-row"><span class="rk">${esc(k)}</span><span class="rv">${esc(v)}</span></div>`).join('');
}

// Password strength meter
document.getElementById('f_password').addEventListener('input', function() {
    const v = this.value;
    let score = 0;
    if (v.length >= 8) score++;
    if (/[A-Z]/.test(v)) score++;
    if (/[0-9]/.test(v)) score++;
    if (/[^A-Za-z0-9]/.test(v)) score++;
    const bar = document.getElementById('strengthBar');
    const lbl = document.getElementById('strengthLabel');
    const colors = ['#ef4444','#f59e0b','#3b82f6','#10b981'];
    const labels = ['Weak','Fair','Good','Strong'];
    bar.style.width = (score * 25) + '%';
    bar.style.background = colors[score - 1] || '#ef4444';
    lbl.textContent = score > 0 ? 'Strength: ' + (labels[score - 1] || 'Weak') : '';
});
</script>
</body>
</html>
