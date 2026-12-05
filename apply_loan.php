<style>
    :root {
        --primary: var(--primary);
        --primary-dark: var(--primary-hover);
        --bg: var(--bg-primary);
        --card: var(--bg-secondary);
        --text: var(--text-primary);
        --muted: var(--text-secondary);
        --border: var(--border);
        --success: var(--success);
        --danger: var(--danger);
        --warning: var(--warning);
    }
    
    /* Layout */
    .container { max-width:720px; margin:0 auto; padding:2rem 1rem 4rem; }

    /* Progress */
    .steps { display:flex; align-items:center; margin-bottom:2rem; }
    .step-item { flex:1; display:flex; flex-direction:column; align-items:center; position:relative; }
    .step-item:not(:last-child)::after {
        content:''; position:absolute; top:18px; left:50%; width:100%; height:2px;
        background:var(--border); z-index:0;
    }
    .step-item.done:not(:last-child)::after { background:var(--primary); }
    .step-circle {
        width:36px; height:36px; border-radius:50%; display:flex; align-items:center; justify-content:center;
        font-size:0.8rem; font-weight:800; z-index:1;
        border:2px solid var(--border); background:var(--card); color:var(--muted); transition:all 0.3s;
    }
    .step-item.active .step-circle { border-color:var(--primary); color:var(--primary); background:rgba(20,184,166,0.1); }
    .step-item.done .step-circle { background:var(--primary); border-color:var(--primary); color:#fff; }
    .step-label { font-size:0.65rem; font-weight:700; color:var(--muted); margin-top:0.4rem; text-transform:uppercase; letter-spacing:0.05em; text-align:center; }
    .step-item.active .step-label, .step-item.done .step-label { color:var(--primary); }

    /* Card */
    .card {
        background:var(--card); backdrop-filter:blur(16px);
        border:1px solid var(--border); border-radius:1.25rem;
        padding:2rem; box-shadow:0 10px 30px rgba(0,0,0,0.05);
    }
    .card-title { font-family:'Outfit',sans-serif; font-size:1.4rem; font-weight:700; margin-bottom:0.3rem; }
    .card-sub { color:var(--muted); font-size:0.875rem; margin-bottom:1.5rem; }
    .section-label {
        font-size:0.7rem; font-weight:800; text-transform:uppercase; letter-spacing:0.08em;
        color:var(--primary); border-bottom:1px solid rgba(20,184,166,0.2);
        padding-bottom:0.5rem; margin:1.5rem 0 1rem;
    }
    .section-label:first-of-type { margin-top:0; }

    /* Form */
    .grid2 { display:grid; grid-template-columns:1fr 1fr; gap:1rem; }
    .grid3 { display:grid; grid-template-columns:1fr 1fr 1fr; gap:1rem; }
    .span2 { grid-column:1 / -1; }
    @media(max-width:560px) {
        .grid2,.grid3,.calc-grid { grid-template-columns:1fr; }
        .span2 { grid-column:1 / -1; }
    }
    .fg { }
    .fg label { display:block; font-size:0.72rem; font-weight:700; color:var(--muted); margin-bottom:0.35rem; text-transform:uppercase; letter-spacing:0.05em; }
    .fg input, .fg select, .fg textarea {
        width:100%; padding:0.75rem 0.9rem;
        background:var(--bg); border:1px solid var(--border);
        color:var(--text); border-radius:0.65rem; font-size:0.9rem; font-family:inherit; transition:all 0.2s;
    }
    .fg select option { background:var(--card); color:var(--text); }
    .fg input::placeholder, .fg textarea::placeholder { color:var(--muted); opacity: 0.5; }
    .fg input:focus, .fg select:focus, .fg textarea:focus {
        outline:none; border-color:var(--primary);
        box-shadow:0 0 0 3px rgba(20,184,166,0.2); background:var(--card);
    }
    .fg textarea { height:80px; resize:none; }
    .required { color:var(--danger); }

    /* Calculator */
    .calc-box {
        background:rgba(20,184,166,0.06); border:1px solid rgba(20,184,166,0.2);
        border-radius:0.75rem; padding:1.25rem; margin-top:1rem;
    }
    .calc-box .calc-title { font-size:0.7rem; font-weight:800; text-transform:uppercase; letter-spacing:0.06em; color:var(--primary); margin-bottom:1rem; }
    .calc-grid { display:grid; grid-template-columns:repeat(2,1fr); gap:0.75rem; }
    .calc-item .cl { font-size:0.72rem; color:var(--muted); margin-bottom:0.2rem; }
    .calc-item .cv { font-family:'Outfit',sans-serif; font-size:1.3rem; font-weight:700; }

    /* Guarantor box */
    .guarantor-box {
        background:rgba(251,191,36,0.05); border:1px solid rgba(251,191,36,0.2);
        border-radius:0.75rem; padding:1.5rem; margin-top:1rem;
    }
    .guarantor-box .g-title {
        display:flex; align-items:center; gap:0.5rem;
        font-family:'Outfit',sans-serif; font-size:1.1rem; font-weight:700;
        color:var(--warning); margin-bottom:0.3rem;
    }
    .guarantor-box .g-sub { font-size:0.82rem; color:var(--muted); margin-bottom:1.25rem; }

    /* Review */
    .review-section { margin-bottom:1.25rem; }
    .review-section h4 { font-size:0.72rem; font-weight:800; text-transform:uppercase; letter-spacing:0.06em; color:var(--primary); margin-bottom:0.75rem; }
    .review-row { display:flex; justify-content:space-between; padding:0.45rem 0; border-bottom:1px solid var(--border); font-size:0.85rem; }
    .review-row:last-child { border-bottom:none; }
    .review-row .rk { color:var(--muted); }
    .review-row .rv { font-weight:600; text-align:right; max-width:60%; }

    /* Buttons */
    .btn-row { display:flex; gap:0.75rem; margin-top:1.75rem; }
    .btn-next {
        flex:1; padding:0.875rem; border:none; border-radius:0.75rem;
        font-size:0.95rem; font-weight:700; cursor:pointer;
        background:linear-gradient(135deg,var(--primary),var(--primary-dark));
        color:#fff; box-shadow:0 4px 12px rgba(20,184,166,0.2); transition:all 0.2s;
    }
    .btn-next:hover { transform:translateY(-2px); box-shadow:0 8px 20px rgba(20,184,166,0.3); }
    .btn-back {
        padding:0.875rem 1.5rem; border:1px solid var(--border);
        background:transparent; color:var(--muted); border-radius:0.75rem;
        font-size:0.9rem; font-weight:600; cursor:pointer; transition:all 0.2s;
        text-align: center; text-decoration: none;
    }
    .btn-back:hover { background:var(--bg); color:var(--text); }

    .error {
        background:rgba(239,68,68,0.1); border:1px solid rgba(239,68,68,0.25);
        color:var(--danger); padding:0.875rem; border-radius:0.75rem;
        font-size:0.875rem; margin-bottom:1.25rem; text-align:center;
    }
    .info-box {
        background:rgba(20,184,166,0.06); border:1px solid rgba(20,184,166,0.2);
        border-radius:0.75rem; padding:1rem; font-size:0.82rem; color:var(--muted);
        margin-bottom:1.25rem; display:flex; gap:0.6rem; align-items:flex-start;
    }
    .info-box svg { flex-shrink:0; color:var(--primary); margin-top:1px; }
</style>

<div class="container">

    <!-- Progress Steps -->
    <div class="steps" id="stepsBar">
        <div class="step-item active" id="si1"><div class="step-circle">1</div><div class="step-label">Loan Details</div></div>
        <div class="step-item" id="si2"><div class="step-circle">2</div><div class="step-label">Personal Info</div></div>
        <div class="step-item" id="si3"><div class="step-circle">3</div><div class="step-label">Mdhamini</div></div>
        <div class="step-item" id="si4"><div class="step-circle">4</div><div class="step-label">Review</div></div>
    </div>

    <div class="card">
        <?php if (!empty($error)): ?>
            <div class="error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form id="loanForm" action="<?= url('client/loan/apply') ?>" method="POST" enctype="multipart/form-data">
            <?= csrf_field() ?>

            <!-- STEP 1 — Loan Details -->
            <div id="step1">
                <div class="card-title">Loan Request Details</div>
                <div class="card-sub">Tell us about the loan you need</div>

                <div class="section-label">Loan Information</div>
                <div class="grid2">
                    <div class="fg">
                        <label>Loan Type <span class="required">*</span></label>
                        <select name="loan_product_id" id="f_loan_product_id" required>
                            <?php foreach ($loanProducts as $prod): ?>
                                <option value="<?= $prod['id'] ?>"><?= htmlspecialchars($prod['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="fg">
                        <label>Repayment Term</label>
                        <input type="text" id="display_term" readonly style="background: var(--bg); color: var(--muted); cursor: not-allowed; border-color: var(--border);">
                        <input type="hidden" name="term_months" id="f_term">
                    </div>
                    <div class="fg span2">
                        <label>Requested Amount (TZS) <span class="required">*</span></label>
                        <input type="number" name="amount" id="f_amount" min="50000" max="50000000" step="1000" required placeholder="e.g. 1,000,000">
                    </div>
                    <div class="fg span2">
                        <label>Purpose of Loan / Madhumuni <span class="required">*</span></label>
                        <textarea name="purpose" id="f_purpose" required placeholder="Describe briefly what you will use this loan for..."></textarea>
                    </div>
                </div>

                <!-- Live Calculator -->
                <div class="calc-box" id="calcBox" style="display:none;">
                    <div class="calc-title">Estimated Repayment Summary</div>
                    <div class="calc-grid">
                        <div class="calc-item"><div class="cl" id="cMonthlyLabel">Monthly Installment</div><div class="cv" id="cMonthly" style="color:var(--success);">—</div></div>
                        <div class="calc-item"><div class="cl">Total Repayable</div><div class="cv" id="cTotal">—</div></div>
                        <div class="calc-item"><div class="cl">Total Interest</div><div class="cv" id="cInterest" style="color:var(--warning);">—</div></div>
                        <div class="calc-item"><div class="cl">Interest Rate</div><div class="cv" id="cRateLabel" style="font-size:1rem;color:var(--muted);">12% p.a.</div></div>
                    </div>
                </div>

                <div class="btn-row">
                    <a href="<?= url('client/dashboard') ?>" class="btn-back">Cancel</a>
                    <button type="button" class="btn-next" onclick="goStep(1,2)">Next: Personal Info →</button>
                </div>
            </div>

            <!-- STEP 2 — Personal Information -->
            <div id="step2" style="display:none;">
                <div class="card-title">Personal Information</div>
                <div class="card-sub">Confirm or update your personal details for this application</div>

                <div class="section-label">Identity</div>
                <div class="grid2">
                    <div class="fg">
                        <label>First Name <span class="required">*</span></label>
                        <input type="text" name="first_name" id="f_first_name" value="<?= htmlspecialchars($client['first_name'] ?? '') ?>" required placeholder="Juma">
                    </div>
                    <div class="fg">
                        <label>Middle Name</label>
                        <input type="text" name="middle_name" id="f_middle_name" value="<?= htmlspecialchars($client['middle_name'] ?? '') ?>" placeholder="Ali">
                    </div>
                    <div class="fg">
                        <label>Last Name <span class="required">*</span></label>
                        <input type="text" name="last_name" id="f_last_name" value="<?= htmlspecialchars($client['last_name'] ?? '') ?>" required placeholder="Mwangi">
                    </div>
                    <div class="fg">
                        <label>National ID / NIDA <span class="required">*</span></label>
                        <div style="display: flex; gap: 0.5rem;">
                            <input type="text" name="id_number" id="f_id_number" value="<?= htmlspecialchars($client['id_number'] ?? '') ?>" required placeholder="e.g. 19850101-12345-00001-2" style="flex: 1;">
                            <button type="button" onclick="verifyNidaBtn()" style="background: var(--primary); color: white; border: none; border-radius: 8px; padding: 0 1rem; font-weight: 600; cursor: pointer; font-size: 0.8rem; height: 42px;">Verify</button>
                        </div>
                        <span id="nida_badge" style="display: none; font-size: 0.75rem; font-weight: 600; margin-top: 0.25rem;"></span>
                    </div>
                    <div class="fg">
                        <label>Date of Birth</label>
                        <input type="date" name="date_of_birth" value="<?= htmlspecialchars($client['date_of_birth'] ?? '') ?>">
                    </div>
                    <div class="fg">
                        <label>Gender</label>
                        <select name="gender">
                            <option value="">-- Select --</option>
                            <option value="Male" <?= ($client['gender'] ?? '') === 'Male' ? 'selected' : '' ?>>Male</option>
                            <option value="Female" <?= ($client['gender'] ?? '') === 'Female' ? 'selected' : '' ?>>Female</option>
                        </select>
                    </div>
                </div>

                <div class="section-label">Contact</div>
                <div class="grid2">
                    <div class="fg">
                        <label>Phone <span class="required">*</span></label>
                        <input type="tel" name="phone" value="<?= htmlspecialchars($client['phone'] ?? '') ?>" required placeholder="+255 712 345 678">
                    </div>
                    <div class="fg">
                        <label>Email</label>
                        <input type="email" name="email" value="<?= htmlspecialchars($client['email'] ?? '') ?>" placeholder="juma@example.com">
                    </div>
                    <div class="fg span2">
                        <label>Home Address / Makazi</label>
                        <input type="text" name="address" value="<?= htmlspecialchars($client['address'] ?? '') ?>" placeholder="e.g. Kariakoo, Dar es Salaam">
                    </div>
                </div>

                <div class="section-label">Employment & Income</div>
                <div class="grid2">
                    <div class="fg">
                        <label>Occupation / Kazi <span class="required">*</span></label>
                        <input type="text" name="occupation" id="f_occupation" value="<?= htmlspecialchars($client['occupation'] ?? '') ?>" required placeholder="e.g. Mfanyabiashara">
                    </div>
                    <div class="fg">
                        <label>Employer / Mwajiri</label>
                        <input type="text" name="employer" id="f_employer" value="<?= htmlspecialchars($client['employer'] ?? '') ?>" placeholder="e.g. Self-employed">
                    </div>
                    <div class="fg">
                        <label>Monthly Income (TZS) <span class="required">*</span></label>
                        <input type="number" name="monthly_income" id="f_monthly_income" value="<?= htmlspecialchars($client['monthly_income'] ?? '') ?>" required min="0" placeholder="e.g. 500000">
                    </div>
                    <div class="fg">
                        <label>Business Name</label>
                        <input type="text" name="business_name" id="f_business_name" value="<?= htmlspecialchars($client['business_name'] ?? '') ?>" placeholder="e.g. Juma Traders">
                    </div>
                    <div class="fg span2">
                        <label>TIN Number</label>
                        <div style="display: flex; gap: 0.5rem;">
                            <input type="text" name="tin_number" id="f_tin_number" value="<?= htmlspecialchars($client['tin_number'] ?? '') ?>" placeholder="e.g. 123-456-789" style="flex: 1;">
                            <button type="button" onclick="verifyTinBtn()" style="background: var(--primary); color: white; border: none; border-radius: 8px; padding: 0 1rem; font-weight: 600; cursor: pointer; font-size: 0.8rem; height: 42px;">Verify TIN</button>
                        </div>
                        <span id="tin_badge" style="display: none; font-size: 0.75rem; font-weight: 600; margin-top: 0.25rem;"></span>
                    </div>
                </div>

                <div class="section-label">Supporting Documents (Optional)</div>
                <div class="grid2">
                    <div class="fg">
                        <label>ID Document (Photo/PDF)</label>
                        <input type="file" name="id_document" accept=".jpg,.jpeg,.png,.pdf">
                    </div>
                    <div class="fg">
                        <label>Business Document (Optional)</label>
                        <input type="file" name="business_document" accept=".jpg,.jpeg,.png,.pdf">
                    </div>
                </div>

                <div class="btn-row">
                    <button type="button" class="btn-back" onclick="goStep(2,1)">← Back</button>
                    <button type="button" class="btn-next" onclick="goStep(2,3)">Next: Mdhamini →</button>
                </div>
            </div>

            <!-- STEP 3 — Guarantor & Collateral -->
            <div id="step3" style="display:none;">
                <div class="card-title">Guarantor & Collateral Details</div>
                <div class="card-sub">Provide guarantor details and optional collateral security</div>

                <div class="guarantor-box">
                    <div class="g-title">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                        Guarantor / Mdhamini
                    </div>
                    <div class="g-sub">The guarantor must be a person who knows you well and agrees to be responsible if you fail to repay the loan.</div>

                    <div class="grid2">
                        <div class="fg">
                            <label>Full Name <span class="required">*</span></label>
                            <input type="text" name="guarantor_name" id="g_name" required placeholder="e.g. Amina Hassan">
                        </div>
                        <div class="fg">
                            <label>National ID / NIDA <span class="required">*</span></label>
                            <input type="text" name="guarantor_id_number" id="g_id" required placeholder="e.g. 19850101-12345-00001-2">
                        </div>
                        <div class="fg">
                            <label>Phone Number <span class="required">*</span></label>
                            <input type="tel" name="guarantor_phone" id="g_phone" required placeholder="+255 754 000 000">
                        </div>
                        <div class="fg">
                            <label>Relationship / Uhusiano <span class="required">*</span></label>
                            <select name="guarantor_relationship" id="g_rel" required>
                                <option value="">-- Select --</option>
                                <option value="Spouse">Spouse / Mwenzi</option>
                                <option value="Parent">Parent / Mzazi</option>
                                <option value="Sibling">Sibling / Ndugu</option>
                                <option value="Friend">Friend / Rafiki</option>
                                <option value="Colleague">Colleague / Mwenzake</option>
                                <option value="Employer">Employer / Mwajiri</option>
                                <option value="Other">Other / Nyingine</option>
                            </select>
                        </div>
                        <div class="fg span2">
                            <label>Home Address / Makazi</label>
                            <input type="text" name="guarantor_address" placeholder="e.g. Mwanza, Tanzania">
                        </div>
                        <div class="fg span2">
                            <label>Occupation / Kazi</label>
                            <input type="text" name="guarantor_occupation" placeholder="e.g. Teacher / Mwalimu">
                        </div>
                    </div>
                </div>

                <div class="guarantor-box" style="margin-top: 1.5rem;">
                    <div class="g-title">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                        Collateral / Dhamana (Security)
                    </div>
                    <div class="g-sub">Provide security collateral if required or to improve your loan approval rating.</div>

                    <div class="grid2">
                        <div class="fg">
                            <label>Collateral Type / Aina ya Dhamana</label>
                            <select name="collateral_type" id="f_collateral_type">
                                <option value="">-- Choose Collateral --</option>
                                <option value="Car Card / Kadi ya Gari">Car Card / Kadi ya Gari</option>
                                <option value="Land Title / Hati ya Kiwanja">Land Title / Hati ya Kiwanja</option>
                                <option value="Business Equipment">Business Equipment</option>
                                <option value="Household Items">Household Items</option>
                                <option value="Other">Other / Nyingine</option>
                            </select>
                        </div>
                        <div class="fg">
                            <label>Estimated Value (TZS) / Thamani</label>
                            <input type="number" name="collateral_value" id="f_collateral_value" min="0" placeholder="e.g. 5000000">
                        </div>
                        <div class="fg span2">
                            <label>Collateral Description / Maelezo ya Dhamana</label>
                            <input type="text" name="collateral_description" id="f_collateral_description" placeholder="e.g. Toyota IST Registration T123 ABC, Chassis No. ...">
                        </div>
                        <div class="fg span2">
                            <label>Upload Collateral Document (Photo/PDF) / Nyaraka za Dhamana</label>
                            <input type="file" name="collateral_document" accept=".jpg,.jpeg,.png,.pdf">
                        </div>
                    </div>
                </div>

                <div class="btn-row">
                    <button type="button" class="btn-back" onclick="goStep(3,2)">← Back</button>
                    <button type="button" class="btn-next" onclick="goStep(3,4)">Review Application →</button>
                </div>
            </div>

            <!-- STEP 4 — Review & Submit -->
            <div id="step4" style="display:none;">
                <div class="card-title">Review & Submit</div>
                <div class="card-sub">Please review all details before submitting your application</div>

                <div class="review-section">
                    <h4>Loan Details</h4>
                    <div id="reviewLoan"></div>
                </div>
                <div class="review-section">
                    <h4>Personal Information</h4>
                    <div id="reviewPersonal"></div>
                </div>
                <div class="review-section">
                    <h4>Guarantor / Mdhamini</h4>
                    <div id="reviewGuarantor"></div>
                </div>
                <div class="review-section">
                    <h4>Collateral / Dhamana</h4>
                    <div id="reviewCollateral"></div>
                </div>

                <div class="info-box">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    After submission, a Loan Officer will review your application. You will receive an SMS and email notification with the decision.
                </div>

                <div class="btn-row">
                    <button type="button" class="btn-back" onclick="goStep(4,3)">← Back</button>
                    <button type="submit" class="btn-next">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" style="display:inline;vertical-align:middle;margin-right:0.4rem;"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                        Submit Loan Application
                    </button>
                </div>
            </div>

        </form>
    </div>
</div>

<script>
function goStep(from, to) {
    if (to > from) {
        if (from === 1) {
            const amt = parseFloat(document.getElementById('f_amount').value);
            const pur = document.getElementById('f_purpose').value.trim();
            if (!amt || amt < 50000) { alert('Please enter a valid loan amount (minimum TZS 50,000).'); return; }
            if (!pur) { alert('Please describe the purpose of the loan.'); return; }
        }
        if (from === 2) {
            const req = ['f_first_name','f_last_name','f_id_number'];
            for (const id of req) {
                const el = document.getElementById(id);
                if (!el.value.trim()) { el.focus(); alert('Please fill all required fields.'); return; }
            }
        }
        if (from === 3) {
            const req = ['g_name','g_id','g_phone','g_rel'];
            for (const id of req) {
                const el = document.getElementById(id);
                if (!el.value.trim()) { el.focus(); alert('Please fill all required guarantor fields.'); return; }
            }
        }
        if (to === 4) buildReview();
    }

    document.getElementById('step' + from).style.display = 'none';
    document.getElementById('step' + to).style.display = 'block';

    for (let i = 1; i <= 4; i++) {
        const si = document.getElementById('si' + i);
        si.classList.remove('active','done');
        if (i < to) si.classList.add('done');
        if (i === to) si.classList.add('active');
        const circle = si.querySelector('.step-circle');
        if (i < to) circle.innerHTML = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg>';
        else circle.textContent = i;
    }
    window.scrollTo({top:0, behavior:'smooth'});
}

const loanProducts = <?= json_encode($loanProducts) ?>;

function fmt(n) { return 'TZS ' + parseFloat(n||0).toLocaleString('en-US', {minimumFractionDigits:2, maximumFractionDigits:2}); }

function getMicroTermDays(amount) {
    if (amount <= 20000) return 5;
    if (amount <= 50000) return 10;
    if (amount <= 100000) return 15;
    if (amount <= 200000) return 20;
    if (amount <= 500000) return 25;
    return 30; // Max 1 month
}

function getDynamicInterestRate(amount) {
    if (amount <= 20000) return 10.00;
    if (amount <= 50000) return 10.00;
    if (amount <= 100000) return 10.00;
    if (amount <= 200000) return 7.00;
    if (amount <= 500000) return 4.00;
    if (amount <= 1000000) return 20.00;
    if (amount <= 2000000) return 10.00;
    return 5.00;
}

function updateProductDetails() {
    const select = document.getElementById('f_loan_product_id');
    const prodId = parseInt(select.value);
    const product = loanProducts.find(p => p.id === prodId);
    
    if (product) {
        // Update amount limits input attributes
        const amountInput = document.getElementById('f_amount');
        amountInput.min = product.min_amount;
        amountInput.max = product.max_amount;
        amountInput.placeholder = 'Allowed: ' + parseFloat(product.min_amount).toLocaleString() + ' - ' + parseFloat(product.max_amount).toLocaleString();

        // Update rate text in estimated repayment box
        const rateLabel = document.getElementById('cRateLabel');
        if (rateLabel) {
            const currentAmount = parseFloat(document.getElementById('f_amount').value) || 0;
            const dynamicRate = getDynamicInterestRate(currentAmount);
            rateLabel.textContent = dynamicRate + '% p.a. (Lump Sum)';
        }
        
        calcLoan();
    }
}

function calcLoan() {
    const amount = parseFloat(document.getElementById('f_amount').value) || 0;
    const select = document.getElementById('f_loan_product_id');
    const prodId = parseInt(select.value);
    const product = loanProducts.find(p => parseInt(p.id) === prodId);
    const box = document.getElementById('calcBox');

    if (amount > 0 && product) {
        const term = Math.max(1, parseInt(product.term_months) || 12);
        const interestRate = Math.max(0, parseFloat(product.interest_rate) || 0);
        const freq = product.repayment_frequency || 'Monthly';

        const periodsPerYear = freq === 'Daily' ? 365 : (freq === 'Weekly' ? 52 : (freq === 'Biweekly' ? 26 : (freq === 'Quarterly' ? 4 : 12)));
        const durationYears = term / periodsPerYear;
        const interest = amount * (interestRate / 100) * durationYears;
        const total = amount + interest;
        const perInstallment = total / term;

        document.getElementById('display_term').value = term + ' ' + freq + ' Installment' + (term > 1 ? 's' : '');
        document.getElementById('f_term').value = term;

        document.getElementById('cMonthlyLabel').textContent = freq + ' Installment';
        document.getElementById('cMonthly').textContent = fmt(perInstallment);
        document.getElementById('cTotal').textContent = fmt(total);
        document.getElementById('cInterest').textContent = fmt(interest);

        const rateLabel = document.getElementById('cRateLabel');
        if (rateLabel) {
            rateLabel.textContent = interestRate.toFixed(2) + '% p.a. (' + freq + ')';
        }

        box.style.display = 'block';
    } else {
        box.style.display = 'none';
        document.getElementById('display_term').value = '—';
    }
}

document.getElementById('f_amount').addEventListener('input', calcLoan);
document.getElementById('f_loan_product_id').addEventListener('change', updateProductDetails);
window.addEventListener('DOMContentLoaded', updateProductDetails);

function buildReview() {
    const v = id => document.getElementById(id)?.value || '—';
    const qv = name => document.querySelector('[name="'+name+'"]')?.value || '—';

    const select = document.getElementById('f_loan_product_id');
    const prodName = select.options[select.selectedIndex]?.text || '—';

    const loan = [
        ['Loan Product', prodName],
        ['Amount', fmt(v('f_amount'))],
        ['Term', document.getElementById('display_term').value],
        ['Purpose', v('f_purpose')],
    ];
    const personal = [
        ['Full Name', [v('f_first_name'), v('f_middle_name'), v('f_last_name')].filter(s=>s&&s!=='—').join(' ')],
        ['National ID', v('f_id_number')],
        ['Phone', qv('phone')],
        ['Email', qv('email')],
        ['Occupation', qv('occupation')],
        ['Monthly Income', fmt(qv('monthly_income'))],
        ['TIN Number', v('f_tin_number') || '—'],
    ];
    const guarantor = [
        ['Full Name', v('g_name')],
        ['National ID', v('g_id')],
        ['Phone', v('g_phone')],
        ['Relationship', v('g_rel')],
    ];
    const collateral = [
        ['Collateral Type', v('f_collateral_type') || '—'],
        ['Estimated Value', v('f_collateral_value') ? fmt(v('f_collateral_value')) : '—'],
        ['Description', v('f_collateral_description') || '—'],
    ];

    const esc = s => String(s ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    const rows = arr => arr.map(([k,v]) =>
        `<div class="review-row"><span class="rk">${esc(k)}</span><span class="rv">${esc(v)}</span></div>`
    ).join('');

    document.getElementById('reviewLoan').innerHTML = rows(loan);
    document.getElementById('reviewPersonal').innerHTML = rows(personal);
    document.getElementById('reviewGuarantor').innerHTML = rows(guarantor);
    document.getElementById('reviewCollateral').innerHTML = rows(collateral);
}

function verifyNidaBtn() {
    const nidaInput = document.getElementById('f_id_number');
    const badge = document.getElementById('nida_badge');
    const val = nidaInput.value.trim();
    if (!val) { alert('Please enter a NIDA number first.'); return; }
    
    badge.style.display = 'inline-block';
    badge.style.color = 'var(--warning)';
    badge.textContent = 'Verifying with NIDA...';
    
    fetch('<?= url("api/verify-nida") ?>?nida=' + encodeURIComponent(val))
        .then(r => r.json())
        .then(res => {
            if (res.status === 'SUCCESS') {
                badge.style.color = 'var(--success)';
                badge.innerHTML = '✓ NIDA Verified (Valid)';
                document.getElementById('f_first_name').value = res.data.first_name;
                document.getElementById('f_middle_name').value = res.data.middle_name;
                document.getElementById('f_last_name').value = res.data.last_name;
                document.querySelector('[name="gender"]').value = res.data.gender;
                document.querySelector('[name="date_of_birth"]').value = res.data.date_of_birth;
                document.querySelector('[name="address"]').value = res.data.address;
            } else {
                badge.style.color = 'var(--danger)';
                badge.textContent = '⚠ ' + res.message;
            }
        })
        .catch(err => {
            badge.style.color = 'var(--danger)';
            badge.textContent = 'Error contacting NIDA service.';
        });
}

function verifyTinBtn() {
    const tinInput = document.getElementById('f_tin_number');
    const badge = document.getElementById('tin_badge');
    const val = tinInput.value.trim();
    if (!val) { alert('Please enter a TIN number first.'); return; }
    
    badge.style.display = 'inline-block';
    badge.style.color = 'var(--warning)';
    badge.textContent = 'Verifying with TRA TIN...';
    
    fetch('<?= url("api/verify-tin") ?>?tin=' + encodeURIComponent(val))
        .then(r => r.json())
        .then(res => {
            if (res.status === 'SUCCESS') {
                badge.style.color = 'var(--success)';
                badge.textContent = '✓ TIN Verified (Active - ' + (res.data.business_name || '') + ')';
                document.getElementById('f_business_name').value = res.data.business_name;
                document.getElementById('f_occupation').value = res.data.business_type;
                document.getElementById('f_employer').value = 'Self-employed / ' + res.data.business_name;
            } else {
                badge.style.color = 'var(--danger)';
                badge.textContent = '⚠ ' + res.message;
            }
        })
        .catch(err => {
            badge.style.color = 'var(--danger)';
            badge.textContent = 'Error contacting TIN service.';
        });
}
</script>
