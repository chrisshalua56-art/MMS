<?php

/**
 * Repayment Reminder, Overdue Tracker & Penalty Accrual Cron Script
 *
 * Recommended cron schedule (run daily at 8:00 AM):
 *   0 8 * * * /usr/bin/php /path/to/MMS/cron/send_repayment_reminders.php >> /path/to/MMS/logs/reminders.log 2>&1
 */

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

use Core\Database;
use Core\Settings;
use App\Services\NotificationService;

try {
    $db       = Database::getInstance();
    $today    = date('Y-m-d');
    $in3Days  = date('Y-m-d', strtotime('+3 days'));
    $currency = (string)Settings::get('currency_symbol', 'TZS');
    $defaultPenaltyRate = Settings::getFloat('penalty_rate', 2.0);

    $sent = 0;
    $overdueUpdated = 0;
    $penaltiesApplied = 0;

    // -------------------------------------------------------
    // 1. Update ALL overdue repayments (Pending, Partial, and already-Late)
    //    on active/defaulted loans, apply grace-period penalty once, and alert clients
    // -------------------------------------------------------
    $overdueStmt = $db->prepare(
        "SELECT r.*, l.loan_number, l.client_id,
                COALESCE(lp.grace_period_days, 0) as grace_period_days,
                COALESCE(lp.penalty_rate, ?) as effective_penalty_rate,
                c.first_name, c.last_name, c.phone, c.email
         FROM repayments r
         JOIN loans l ON r.loan_id = l.id
         LEFT JOIN loan_products lp ON l.product_id = lp.id
         JOIN clients c ON l.client_id = c.id
         WHERE r.status IN ('Pending', 'Partial', 'Late')
           AND r.due_date < ?
           AND l.status IN ('Disbursed', 'Defaulted')"
    );
    $overdueStmt->execute([$defaultPenaltyRate, $today]);
    $overdueRepayments = $overdueStmt->fetchAll();

    foreach ($overdueRepayments as $rep) {
        $wasAlreadyLate = ($rep['status'] === 'Late');
        $daysOverdue = max(1, (int)((strtotime($today) - strtotime($rep['due_date'])) / 86400));
        $graceDays   = (int)$rep['grace_period_days'];
        $penaltyRate = (float)$rep['effective_penalty_rate'];

        $penaltyAmount = (float)$rep['penalty_amount'];
        if ($penaltyAmount <= 0 && $penaltyRate > 0 && $daysOverdue > $graceDays) {
            $unpaidInstallment = max(0.0, (float)$rep['amount_due'] - (float)$rep['amount_paid']);
            $penaltyAmount = round($unpaidInstallment * ($penaltyRate / 100), 2);
            $penaltiesApplied++;
        }

        $newRepStatus = ($daysOverdue >= 90) ? 'Defaulted' : 'Late';

        $updateStmt = $db->prepare(
            "UPDATE repayments
             SET status = ?,
                 days_overdue = ?,
                 penalty_amount = ?
             WHERE id = ?"
        );
        $updateStmt->execute([$newRepStatus, $daysOverdue, $penaltyAmount, $rep['id']]);
        $overdueUpdated++;

        // Automatically escalate loan to Defaulted when >= 90 days overdue (BoT Loss tier)
        if ($daysOverdue >= 90) {
            $escStmt = $db->prepare("UPDATE loans SET status = 'Defaulted' WHERE id = ? AND status = 'Disbursed'");
            $escStmt->execute([$rep['loan_id']]);
            if ($escStmt->rowCount() > 0) {
                \App\Models\Audit::log('Loan Auto-Defaulted', "Loan {$rep['loan_number']} automatically escalated to Defaulted ({$daysOverdue} days overdue).");
                echo "[" . date('Y-m-d H:i:s') . "] DEFAULT ESCALATION: Loan {$rep['loan_number']} marked Defaulted ({$daysOverdue}d overdue).\n";
            }
        }

        // Send alert on first transition to Late or every 7 days overdue to avoid daily spam
        if (!$wasAlreadyLate || ($daysOverdue % 7 === 0)) {
            $client = [
                'first_name' => $rep['first_name'],
                'last_name'  => $rep['last_name'],
                'phone'      => $rep['phone'],
                'email'      => $rep['email'],
            ];
            $amountOwed = max(0.0, ((float)$rep['amount_due'] + $penaltyAmount) - (float)($rep['amount_paid'] ?? 0));
            NotificationService::notifyOverduePayment($client, $rep['loan_number'], $amountOwed);
            $sent++;

            echo "[" . date('Y-m-d H:i:s') . "] OVERDUE alert sent to {$rep['first_name']} {$rep['last_name']} "
               . "for Loan {$rep['loan_number']} ({$daysOverdue}d overdue) — Amount: {$currency} " . number_format($amountOwed, 2) . "\n";
        }
    }

    // -------------------------------------------------------
    // 2. Upcoming reminders: due today or within 3 days
    // -------------------------------------------------------
    $upcomingStmt = $db->prepare(
        "SELECT r.*, l.loan_number, l.client_id,
                c.first_name, c.last_name, c.phone, c.email
         FROM repayments r
         JOIN loans l ON r.loan_id = l.id
         JOIN clients c ON l.client_id = c.id
         WHERE r.status IN ('Pending', 'Partial')
           AND r.due_date BETWEEN ? AND ?
           AND l.status = 'Disbursed'"
    );
    $upcomingStmt->execute([$today, $in3Days]);
    $upcomingRepayments = $upcomingStmt->fetchAll();

    foreach ($upcomingRepayments as $rep) {
        $client = [
            'first_name' => $rep['first_name'],
            'last_name'  => $rep['last_name'],
            'phone'      => $rep['phone'],
            'email'      => $rep['email'],
        ];
        $amountDue = max(0.0, (float)$rep['amount_due'] - (float)($rep['amount_paid'] ?? 0));
        $dueDateFormatted = date('M d, Y', strtotime($rep['due_date']));

        NotificationService::notifyUpcomingRepayment($client, $amountDue, $dueDateFormatted, $rep['loan_number']);
        $sent++;

        echo "[" . date('Y-m-d H:i:s') . "] REMINDER sent to {$rep['first_name']} {$rep['last_name']} "
           . "for Loan {$rep['loan_number']} due {$dueDateFormatted} — Amount: {$currency} " . number_format($amountDue, 2) . "\n";
    }

    echo "\n[" . date('Y-m-d H:i:s') . "] Done. Overdue updated: $overdueUpdated. Penalties applied: $penaltiesApplied. Notifications sent: $sent.\n";

} catch (\Exception $e) {
    echo "Fatal Error: " . $e->getMessage() . "\n";
    if (PHP_SAPI === 'cli') {
        exit(1);
    }
}
