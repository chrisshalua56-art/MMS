<?php

/**
 * AI-Driven Automated Database Backup & Anomaly Guard Cron Script
 *
 * Schedule daily via Windows Task Scheduler or crontab:
 *   0 2 * * * /usr/bin/php /path/to/MMS/cron/auto_backup.php >> /path/to/MMS/logs/backup_cron.log 2>&1
 */

$composerAutoload = __DIR__ . '/../vendor/autoload.php';
if (file_exists($composerAutoload)) {
    require_once $composerAutoload;
}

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

use Core\Settings;
use App\Services\AIService;

try {
    if (!Settings::getBool('backup_enabled', true)) {
        echo "[" . date('Y-m-d H:i:s') . "] Automatic backups are disabled in system_settings.\n";
        if (PHP_SAPI === 'cli') {
            exit(0);
        }
        return;
    }

    $anomalies = AIService::detectAnomalies();
    $highCount = count(array_filter($anomalies, fn($a) => $a['severity'] === 'High'));

    $reason = $highCount > 0
        ? "Scheduled Auto-Backup + Anomaly Guard ({$highCount} high-severity alerts)"
        : "Scheduled Daily Auto-Backup";

    $entry = AIService::runSmartBackup($reason, 14);

    echo "[" . date('Y-m-d H:i:s') . "] AI Smart Backup succeeded.\n";
    echo "File: {$entry['filename']}\n";
    echo "Tables: {$entry['tables']} | Rows: {$entry['total_rows']} | Size: {$entry['size_kb']} KB\n";
    echo "SHA-256: {$entry['sha256']}\n";
    echo "Old backups pruned: {$entry['pruned']} | High anomalies detected: {$highCount}\n";
} catch (\Throwable $e) {
    echo "Fatal Error: " . $e->getMessage() . "\n";
    if (PHP_SAPI === 'cli') {
        exit(1);
    }
}

