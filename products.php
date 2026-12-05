<?php require __DIR__ . '/../partials/header.php'; ?>

<header>
    <h1>Investment Products</h1>
    <a href="<?= url('investments') ?>" class="btn" style="background: var(--surface-subtle);color:var(--text-main);">← Back to Investments</a>
</header>

<div class="card">
    <div class="table-responsive"><table>
        <thead>
            <tr>
                <th>Product Name</th>
                <th>Type</th>
                <th>Interest Rate</th>
                <th>Min Amount</th>
                <th>Max Amount</th>
                <th>Term</th>
                <th>Status</th>
                <th>Description</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($products)): ?>
                <tr><td colspan="8" style="text-align:center;padding:2rem;color:var(--text-muted);">No investment products found.</td></tr>
            <?php else: ?>
                <?php foreach ($products as $p): ?>
                <tr>
                    <td style="font-weight:600;"><?= htmlspecialchars($p['product_name']) ?></td>
                    <td>
                        <span style="background: var(--info-bg);color:#2563eb;font-size:0.72rem;font-weight:700;padding:0.2rem 0.6rem;border-radius:2rem;">
                            <?= htmlspecialchars($p['product_type']) ?>
                        </span>
                    </td>
                    <td style="font-weight:700;color:#10b981;"><?= number_format($p['interest_rate'],2) ?>% p.a.</td>
                    <td>TZS <?= number_format($p['min_amount'],0) ?></td>
                    <td><?= $p['max_amount'] ? 'TZS '.number_format($p['max_amount'],0) : 'No limit' ?></td>
                    <td><?= $p['term_months'] ?> months</td>
                    <td>
                        <span style="background:<?= $p['status']==='Active'?'#ecfdf5':'#f1f5f9' ?>;color:<?= $p['status']==='Active'?'#059669':'#64748b' ?>;font-size:0.72rem;font-weight:700;padding:0.2rem 0.6rem;border-radius:2rem;">
                            <?= htmlspecialchars($p['status']) ?>
                        </span>
                    </td>
                    <td style="color:var(--text-muted);font-size:0.82rem;max-width:200px;"><?= htmlspecialchars($p['description'] ?? '—') ?></td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table></div>
</div>

<?php require __DIR__ . '/../partials/footer.php'; ?>
