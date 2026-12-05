<?php require __DIR__ . '/../partials/header.php'; ?>

<div class="page-narrow"><div class="page-header">
    <h1 class="page-title">Create Loan Product</h1>
</div>

<div class="card">
    <form method="POST" action="<?= url('loan-products/create') ?>">
        <?= csrf_field() ?>
        
        <div class="form-section">
            <h3 class="form-section-title">Basic Information</h3>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Product Name <span class="required">*</span></label>
                    <input type="text" name="name" required maxlength="150" placeholder="e.g., Personal Loan">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" rows="3" placeholder="Brief description of the loan product"></textarea>
                </div>
            </div>
        </div>

        <div class="form-section">
            <h3 class="form-section-title">Financial Terms</h3>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Interest Rate (% p.a.) <span class="required">*</span></label>
                    <input type="number" name="interest_rate" step="0.01" min="0" max="100" required placeholder="e.g., 15.00">
                </div>
                
                <div class="form-group">
                    <label>Default Term (months) <span class="required">*</span></label>
                    <input type="number" name="term_months" min="1" max="120" required placeholder="e.g., 12">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Minimum Amount (TZS) <span class="required">*</span></label>
                    <input type="number" name="min_amount" step="1000" min="0" required placeholder="e.g., 50000">
                </div>
                
                <div class="form-group">
                    <label>Maximum Amount (TZS) <span class="required">*</span></label>
                    <input type="number" name="max_amount" step="1000" min="0" required placeholder="e.g., 5000000">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Repayment Frequency <span class="required">*</span></label>
                    <select name="repayment_frequency" required>
                        <option value="Daily">Daily</option>
                        <option value="Weekly">Weekly</option>
                        <option value="Biweekly">Biweekly</option>
                        <option value="Monthly" selected>Monthly</option>
                        <option value="Quarterly">Quarterly</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Grace Period (days)</label>
                    <input type="number" name="grace_period_days" value="0" min="0" max="365" placeholder="e.g., 7">
                    <small style="color:var(--muted);font-size:0.75rem;">Days before first repayment is due</small>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Penalty Rate (% per day)</label>
                    <input type="number" name="penalty_rate" step="0.01" value="0" min="0" max="10" placeholder="e.g., 2.00">
                    <small style="color:var(--muted);font-size:0.75rem;">Applied on late payments</small>
                </div>
                
                <div class="form-group">
                    <label>Status</label>
                    <select name="status">
                        <option value="Active">Active</option>
                        <option value="Inactive">Inactive</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="form-section">
            <h3 class="form-section-title">Requirements</h3>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Collateral Requirements</label>
                    <textarea name="collateral_required" rows="3" placeholder="e.g., National ID and two guarantors, or business registration"></textarea>
                    <small style="color:var(--muted);font-size:0.75rem;">Describe what documents/collateral are required</small>
                </div>
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>
                Create Product
            </button>
            <a href="<?= url('loan-products') ?>" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div></div>

<?php require __DIR__ . '/../partials/footer.php'; ?>
