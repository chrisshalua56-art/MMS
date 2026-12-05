<?php require __DIR__ . '/../partials/header.php'; ?>

<div class="page-narrow">
<header>
    <h1>New Loan Application</h1>
    <a href="<?= url('loans') ?>" class="btn btn-secondary">Back to List</a>
</header>

<div class="card">
    <?php if (!empty($error)): ?>
        <div style="background: rgba(239, 68, 68, 0.1); color: #dc2626; border: 1px solid rgba(239, 68, 68, 0.25); padding: 0.75rem 1rem; border-radius: 0.5rem; margin-bottom: 1rem;">
            ⚠ <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>
    <form action="<?= url('loans/apply') ?>" method="POST" class="grid-2" style="gap: 1.35rem;">
        <?= csrf_field() ?>
        <div class="form-group" style="grid-column: 1 / -1; margin-bottom: 0;">
            <label for="client_id" style="display: block; font-size: 0.875rem; font-weight: 600; margin-bottom: 0.5rem;">Select Client</label>
            <select id="client_id" name="client_id" required style="width: 100%; padding: 0.75rem; border: 1px solid var(--border); border-radius: 0.5rem;">
                <option value="">-- Choose a Client --</option>
                <?php foreach ($clients as $client): ?>
                    <option value="<?= (int)$client['id'] ?>"><?= htmlspecialchars($client['first_name'] . ' ' . $client['last_name']) ?> (<?= htmlspecialchars($client['id_number']) ?>)</option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group" style="grid-column: 1 / -1; margin-bottom: 0;">
            <label for="product_id" style="display: block; font-size: 0.875rem; font-weight: 600; margin-bottom: 0.5rem;">Loan Product (Optional — Auto-fills Terms)</label>
            <select id="product_id" name="product_id" onchange="applyLoanProduct(this)" style="width: 100%; padding: 0.75rem; border: 1px solid var(--border); border-radius: 0.5rem;">
                <option value="">-- Custom Loan Terms --</option>
                <?php foreach ($loanProducts ?? [] as $lp): ?>
                    <option value="<?= (int)$lp['id'] ?>"
                        data-name="<?= htmlspecialchars($lp['name']) ?>"
                        data-rate="<?= htmlspecialchars($lp['interest_rate']) ?>"
                        data-term="<?= (int)$lp['term_months'] ?>"
                        data-min="<?= (float)$lp['min_amount'] ?>"
                        data-max="<?= (float)$lp['max_amount'] ?>">
                        <?= htmlspecialchars($lp['name']) ?> — <?= number_format((float)$lp['interest_rate'], 2) ?>% p.a., <?= (int)$lp['term_months'] ?>m (TZS <?= number_format((float)$lp['min_amount']) ?>–<?= number_format((float)$lp['max_amount']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group" style="margin-bottom: 0;">
            <label for="loan_type" style="display: block; font-size: 0.875rem; font-weight: 600; margin-bottom: 0.5rem;">Loan Type</label>
            <select id="loan_type" name="loan_type" required style="width: 100%; padding: 0.75rem; border: 1px solid var(--border); border-radius: 0.5rem;">
                <option value="Personal">Personal</option>
                <option value="Business">Business</option>
                <option value="Emergency">Emergency</option>
                <option value="Agricultural">Agricultural</option>
                <option value="Education">Education</option>
            </select>
        </div>
        <div class="form-group" style="margin-bottom: 0;">
            <label for="amount" style="display: block; font-size: 0.875rem; font-weight: 600; margin-bottom: 0.5rem;">Loan Amount (TZS)</label>
            <input type="number" step="0.01" min="1" id="amount" name="amount" required style="width: 100%; padding: 0.75rem; border: 1px solid var(--border); border-radius: 0.5rem;">
            <div id="productRangeHint" style="font-size: 0.75rem; color: var(--muted); margin-top: 0.25rem;"></div>
        </div>
        <div class="form-group" style="margin-bottom: 0;">
            <label for="interest_rate" style="display: block; font-size: 0.875rem; font-weight: 600; margin-bottom: 0.5rem;">Annual Interest Rate (%)</label>
            <input type="number" step="0.01" min="0" max="200" id="interest_rate" name="interest_rate" required style="width: 100%; padding: 0.75rem; border: 1px solid var(--border); border-radius: 0.5rem;" value="<?= htmlspecialchars((string)\Core\Settings::getFloat('default_interest_rate', 15.0)) ?>">
        </div>
        <div class="form-group" style="margin-bottom: 0;">
            <label for="term_months" style="display: block; font-size: 0.875rem; font-weight: 600; margin-bottom: 0.5rem;">Term (Installments / Months)</label>
            <input type="number" min="1" max="120" id="term_months" name="term_months" required style="width: 100%; padding: 0.75rem; border: 1px solid var(--border); border-radius: 0.5rem;" value="12">
        </div>
        <div class="form-group" style="margin-bottom: 0;">
            <label for="schedule_type" style="display: block; font-size: 0.875rem; font-weight: 600; margin-bottom: 0.5rem;">Schedule Type</label>
            <select id="schedule_type" name="schedule_type" required style="width: 100%; padding: 0.75rem; border: 1px solid var(--border); border-radius: 0.5rem;">
                <option value="flat">Flat Rate</option>
                <option value="reducing">Reducing Balance</option>
            </select>
        </div>
        <div class="form-group" style="margin-bottom: 0;">
            <label for="origination_fee" style="display: block; font-size: 0.875rem; font-weight: 600; margin-bottom: 0.5rem;">Origination / Processing Fee (TZS)</label>
            <input type="number" step="0.01" min="0" id="origination_fee" name="origination_fee" value="0" style="width: 100%; padding: 0.75rem; border: 1px solid var(--border); border-radius: 0.5rem;">
        </div>
        <div class="form-group" style="grid-column: 1 / -1; margin-bottom: 0;">
            <label for="purpose" style="display: block; font-size: 0.875rem; font-weight: 600; margin-bottom: 0.5rem;">Purpose</label>
            <textarea id="purpose" name="purpose" rows="3" placeholder="Describe the purpose of this loan..." style="width: 100%; padding: 0.75rem; border: 1px solid var(--border); border-radius: 0.5rem; font-family: inherit; resize: vertical;"></textarea>
        </div>
        <div style="grid-column: 1 / -1; display: flex; justify-content: flex-end; gap: 1rem; margin-top: 1rem;">
            <button type="submit" class="btn btn-primary" style="padding: 0.75rem 2rem;">Submit Application</button>
        </div>
    </form>
</div>
</div>

<script>
function applyLoanProduct(sel) {
    const opt = sel.options[sel.selectedIndex];
    const hint = document.getElementById('productRangeHint');
    if (!opt || !opt.value) {
        hint.textContent = '';
        return;
    }
    document.getElementById('interest_rate').value = opt.dataset.rate;
    document.getElementById('term_months').value = opt.dataset.term;
    const min = parseFloat(opt.dataset.min) || 0;
    const max = parseFloat(opt.dataset.max) || 0;
    const amtInput = document.getElementById('amount');
    if (min > 0) amtInput.min = min;
    if (max > 0) amtInput.max = max;
    hint.textContent = 'Allowed range: TZS ' + min.toLocaleString() + ' – TZS ' + max.toLocaleString();

    const name = (opt.dataset.name || '').toLowerCase();
    const typeSel = document.getElementById('loan_type');
    for (const o of typeSel.options) {
        if (name.includes(o.value.toLowerCase())) {
            typeSel.value = o.value;
            break;
        }
    }
}
</script>

<?php require __DIR__ . '/../partials/footer.php'; ?>
