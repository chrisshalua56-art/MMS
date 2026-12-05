<?php

// CLI & in-process script to calculate daily interest for active savings accounts
// Run daily at midnight via crontab or Task Scheduler:
// 0 0 * * * /usr/bin/php /path/to/MMS/cron/calculate_interest.php >> /path/to/MMS/logs/cron.log 2>&1

$composerAutoload = __DIR__ . '/../vendor/autoload.php';
if (file_exists($composerAutoload)) {
    require_once $composerAutoload;
}

// Register case-safe PSR-4 autoloader when executed standalone via CLI
spl_autoload_register(function ($class) {
    $baseDir = __DIR__ . '/../';
    $prefixes = [
        'Core\\'             => 'core/',
        'App\\Controllers\\' => 'app/controllers/',
        'App\\Models\\'      => 'app/models/',
        'App\\Services\\'    => 'app/services/',
        'App\\'              => 'app/',
    ];
    foreach ($prefixes as $prefix => $dir) {
        $len = strlen($prefix);
        if (strncmp($prefix, $class, $len) === 0) {
            $file = $baseDir . $dir . str_replace('\\', '/', substr($class, $len)) . '.php';
            if (file_exists($file)) {
                require_once $file;
                return;
            }
        }
    }
});

try {
    $db = \Core\Database::getInstance();
    $currency = (string)\Core\Settings::get('currency_symbol', 'TZS');

    // Fetch all active savings accounts with positive balance
    $stmt = $db->query("SELECT id FROM savings_accounts WHERE status = 'Active' AND balance > 0");
    $accounts = $stmt->fetchAll();

    $processedCount = 0;
    $skippedCount = 0;
    $totalInterestPaid = 0.0;
    $annualRate = 5.00;

    foreach ($accounts as $acctRow) {
        $accountId = (int)$acctRow['id'];

        $db->beginTransaction();
        try {
            // Idempotency guard: skip if daily interest was already credited today
            $checkStmt = $db->prepare(
                "SELECT id FROM savings_transactions
                 WHERE account_id = ? AND transaction_type = 'Interest' AND DATE(created_at) = CURDATE()
                 LIMIT 1"
            );
            $checkStmt->execute([$accountId]);
            if ($checkStmt->fetch()) {
                $db->rollBack();
                $skippedCount++;
                continue;
            }

            // Lock account row to prevent lost updates with concurrent deposits/withdrawals
            $lockStmt = $db->prepare("SELECT balance, status FROM savings_accounts WHERE id = ? FOR UPDATE");
            $lockStmt->execute([$accountId]);
            $account = $lockStmt->fetch();

            if (!$account || $account['status'] !== 'Active' || (float)$account['balance'] <= 0) {
                $db->rollBack();
                continue;
            }

            $balance = (float)$account['balance'];
            // Round to 2 decimal places matching DECIMAL(15,2) schema precision
            $dailyInterest = round(($balance * ($annualRate / 100)) / 365, 2);

            if ($dailyInterest <= 0.0) {
                $db->rollBack();
                continue;
            }

            $newBalance = round($balance + $dailyInterest, 2);

            $updateStmt = $db->prepare("UPDATE savings_accounts SET balance = ? WHERE id = ?");
            $updateStmt->execute([$newBalance, $accountId]);

            $txnStmt = $db->prepare(
                "INSERT INTO savings_transactions (account_id, transaction_type, amount, balance_after, remarks, created_at)
                 VALUES (?, 'Interest', ?, ?, 'Daily accrued interest', NOW())"
            );
            $txnStmt->execute([$accountId, $dailyInterest, $newBalance]);

            \App\Services\LedgerService::postSavingsInterest($accountId, $dailyInterest);

            $db->commit();
            $processedCount++;
            $totalInterestPaid += $dailyInterest;
        } catch (\Exception $e) {
            $db->rollBack();
            echo "Error processing Account ID {$accountId}: " . $e->getMessage() . "\n";
        }
    }

    echo "[" . date('Y-m-d H:i:s') . "] Interest calculation complete.\n";
    echo "Accounts processed: $processedCount (Skipped already credited today: $skippedCount)\n";
    echo "Total interest paid out: {$currency} " . number_format($totalInterestPaid, 2) . "\n";

} catch (\Exception $e) {
    echo "Fatal Error: " . $e->getMessage() . "\n";
    if (PHP_SAPI === 'cli') {
        exit(1);
    }
}
