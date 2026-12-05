<?php require __DIR__ . '/../partials/header.php'; ?>

<div class="page-narrow"><div class="page-header">
    <h1 class="page-title">Edit Loan Product</h1>
</div>

<div class="card">
    <form method="POST" action="<?= url('loan-products/edit?id=' . $product['id']) ?>">
        <?= csrf_field() ?>
        
        <div class="form-section">
            <h3 class="form-section-title">Basic Information</h3>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Product Name <span class="required">*</span></label>
                    <input type="text" name="name" value="<?= htmlspecialchars($product['name']) ?>" required maxlength="150">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" rows="3"><?= htmlspecialchars($product['description']) ?></textarea>
                </div>
            </div>
        </div>

        <div class="form-section">
            <h3 class="form-section-title">Financial Terms</h3>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Interest Rate (% p.a.) <span class="required">*</span></label>
                    <input type="number" name="interest_rate" step="0.01" min="0" max="100" value="<?= $product['interest_rate'] ?>" required>
                </div>
                
                <div class="form-group">
                    <label>Default Term (months) <span class="required">*</span></label>
                    <input type="number" name="term_months" min="1" max="120" value="<?= $product['term_months'] ?>" required>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Minimum Amount (TZS) <span class="required">*</span></label>
                    <input type="number" name="min_amount" step="1000" min="0" value="<?= $product['min_amount'] ?>" required>
                </div>
                
                <div class="form-group">
                    <label>Maximum Amount (TZS) <span class="required">*</span></label>
                    <input type="number" name="max_amount" step="1000" min="0" value="<?= $product['max_amount'] ?>" required>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Repayment Frequency <span class="required">*</span></label>
                    <select name="repayment_frequency" required>
                        <option value="Daily" <?= $product['repayment_frequency'] === 'Daily' ? 'selected' : '' ?>>Daily</option>
                        <option value="Weekly" <?= $product['repayment_frequency'] === 'Weekly' ? 'selected' : '' ?>>Weekly</option>
                        <option value="Biweekly" <?= $product['repayment_frequency'] === 'Biweekly' ? 'selected' : '' ?>>Biweekly</option>
                        <option value="Monthly" <?= $product['repayment_frequency'] === 'Monthly' ? 'selected' : '' ?>>Monthly</option>
                        <option value="Quarterly" <?= $product['repayment_frequency'] === 'Quarterly' ? 'selected' : '' ?>>Quarterly</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Grace Period (days)</label>
                    <input type="number" name="grace_period_days" min="0" max="365" value="<?= $product['grace_period_days'] ?>">
                    <small style="color:var(--muted);font-size:0.75rem;">Days before first repayment is due</small>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Penalty Rate (% per day)</label>
                    <input type="number" name="penalty_rate" step="0.01" min="0" max="10" value="<?= $product['penalty_rate'] ?>">
                    <small style="color:var(--muted);font-size:0.75rem;">Applied on late payments</small>
                </div>
                
                <div class="form-group">
                    <label>Status</label>
                    <select name="status">
                        <option value="Active" <?= $product['status'] === 'Active' ? 'selected' : '' ?>>Active</option>
                        <option value="Inactive" <?= $product['status'] === 'Inactive' ? 'selected' : '' ?>>Inactive</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="form-section">
            <h3 class="form-section-title">Requirements</h3>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Collateral Requirements</label>
                    <textarea name="collateral_required" rows="3"><?= htmlspecialchars($product['collateral_required']) ?></textarea>
                    <small style="color:var(--muted);font-size:0.75rem;">Describe what documents/collateral are required</small>
                </div>
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>
                Update Product
            </button>
            <a href="<?= url('loan-products') ?>" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div></div>

<?php require __DIR__ . '/../partials/footer.php'; ?>
