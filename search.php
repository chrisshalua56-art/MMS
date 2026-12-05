<?php require __DIR__ . '/partials/header.php'; ?>

<header>
    <h1>Search Results</h1>
    <span style="font-size: 0.9rem; color: var(--muted);">Found matches for: "<strong><?= htmlspecialchars($q) ?></strong>"</span>
</header>

<div style="display: flex; flex-direction: column; gap: 2rem; margin-top: 1rem;">
    <!-- 1. Clients Section -->
    <div class="card">
        <h3 style="font-family: 'Outfit', sans-serif; margin-bottom: 1rem; color: var(--primary); display: flex; justify-content: space-between; align-items: center;">
            <span>Matched Clients</span>
            <span style="font-size: 0.8rem; background: #e2e8f0; color: var(--text); padding: 0.2rem 0.5rem; border-radius: 4px;"><?= count($clients) ?> Found</span>
        </h3>
        <?php if (empty($clients)): ?>
            <div style="padding: 1rem; color: var(--muted); font-style: italic; text-align: center;">No matching clients found.</div>
        <?php else: ?>
            <div class="table-responsive"><table>
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>NIDA Number</th>
                        <th>Phone</th>
                        <th>Email</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($clients as $c): ?>
                        <tr>
                            <td style="font-weight: 600;"><?= htmlspecialchars($c['first_name'] . ' ' . $c['last_name']) ?></td>
                            <td><?= htmlspecialchars($c['id_number']) ?></td>
                            <td><?= htmlspecialchars($c['phone'] ?? '—') ?></td>
                            <td><?= htmlspecialchars($c['email'] ?? '—') ?></td>
                            <td>
                                <span class="status-badge status-<?= strtolower($c['kyc_status']) ?>">
                                    <?= htmlspecialchars($c['kyc_status']) ?>
                                </span>
                            </td>
                            <td>
                                <a href="<?= url('clients/view?id=' . $c['id']) ?>" class="btn" style="padding: 0.25rem 0.75rem; font-size: 0.75rem; background: var(--primary); color: white;">View Profile</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table></div>
        <?php endif; ?>
    </div>

    <!-- 2. Loans Section -->
    <div class="card">
        <h3 style="font-family: 'Outfit', sans-serif; margin-bottom: 1rem; color: var(--primary); display: flex; justify-content: space-between; align-items: center;">
            <span>Matched Loans</span>
            <span style="font-size: 0.8rem; background: #e2e8f0; color: var(--text); padding: 0.2rem 0.5rem; border-radius: 4px;"><?= count($loans) ?> Found</span>
        </h3>
        <?php if (empty($loans)): ?>
            <div style="padding: 1rem; color: var(--muted); font-style: italic; text-align: center;">No matching loans found.</div>
        <?php else: ?>
            <div class="table-responsive"><table>
                <thead>
                    <tr>
                        <th>Loan #</th>
                        <th>Client</th>
                        <th>Type</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($loans as $l): ?>
                        <tr>
                            <td style="font-weight: 700; color: var(--primary);"><?= htmlspecialchars($l['loan_number']) ?></td>
                            <td><?= htmlspecialchars($l['first_name'] . ' ' . $l['last_name']) ?></td>
                            <td><?= htmlspecialchars($l['loan_type']) ?></td>
                            <td style="font-weight: 600;">TZS <?= number_format($l['amount'], 2) ?></td>
                            <td>
                                <span class="status-badge status-<?= strtolower($l['status']) ?>">
                                    <?= htmlspecialchars($l['status']) ?>
                                </span>
                            </td>
                            <td>
                                <a href="<?= url('loans/view?id=' . $l['id']) ?>" class="btn" style="padding: 0.25rem 0.75rem; font-size: 0.75rem; background: var(--primary); color: white;">View Details</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table></div>
        <?php endif; ?>
    </div>

    <!-- 3. Savings Accounts Section -->
    <div class="card">
        <h3 style="font-family: 'Outfit', sans-serif; margin-bottom: 1rem; color: var(--primary); display: flex; justify-content: space-between; align-items: center;">
            <span>Matched Savings Accounts</span>
            <span style="font-size: 0.8rem; background: #e2e8f0; color: var(--text); padding: 0.2rem 0.5rem; border-radius: 4px;"><?= count($savings) ?> Found</span>
        </h3>
        <?php if (empty($savings)): ?>
            <div style="padding: 1rem; color: var(--muted); font-style: italic; text-align: center;">No matching savings accounts found.</div>
        <?php else: ?>
            <div class="table-responsive"><table>
                <thead>
                    <tr>
                        <th>Account #</th>
                        <th>Client</th>
                        <th>Balance</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($savings as $s): ?>
                        <tr>
                            <td style="font-weight: 700; color: #0ea5e9;"><?= htmlspecialchars($s['account_number']) ?></td>
                            <td><?= htmlspecialchars($s['first_name'] . ' ' . $s['last_name']) ?></td>
                            <td style="font-weight: 600;">TZS <?= number_format($s['balance'], 2) ?></td>
                            <td>
                                <span class="status-badge" style="background: rgba(16, 185, 129, 0.1); color: var(--success);">
                                    <?= htmlspecialchars($s['status']) ?>
                                </span>
                            </td>
                            <td>
                                <a href="<?= url('savings/view?id=' . $s['id']) ?>" class="btn" style="padding: 0.25rem 0.75rem; font-size: 0.75rem; background: var(--primary); color: white;">Manage Account</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table></div>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/partials/footer.php'; ?>
