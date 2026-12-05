<?php
namespace App\Controllers;

use Core\Auth;
use Core\Database;
use App\Models\Audit;
use PDO;

class UtilityController {

    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    public function index() {
        Auth::requireLogin();
        Auth::requireRole('Admin');

        $pageTitle = "System Utilities";

        $stmt = $this->db->query(
            "SELECT r.id as repayment_id, r.installment_number, r.amount_due, r.amount_paid, r.due_date,
                    l.loan_number, l.id as loan_id,
                    c.first_name, c.last_name, c.id as client_id
             FROM repayments r
             JOIN loans l ON r.loan_id = l.id
             JOIN clients c ON l.client_id = c.id
             WHERE r.status IN ('Pending', 'Partial', 'Late')
               AND l.status IN ('Disbursed', 'Defaulted')
             ORDER BY c.last_name, c.first_name, l.loan_number, r.installment_number ASC"
        );
        $pendingRepayments = $stmt->fetchAll();

        $backupDir = __DIR__ . '/../../backups';
        if (!is_dir($backupDir)) {
            mkdir($backupDir, 0750, true);
        }

        $backups = [];
        $files = glob($backupDir . '/backup_*.sql');
        if ($files) {
            foreach ($files as $file) {
                $backups[] = [
                    'filename'   => basename($file),
                    'size'       => filesize($file),
                    'created_at' => date('Y-m-d H:i:s', filemtime($file)),
                ];
            }
        }
        usort($backups, function($a, $b) {
            return strcmp($b['created_at'], $a['created_at']);
        });

        $stmt = $this->db->query(
            "SELECT a.*, u.name as user_name
             FROM audit_logs a
             LEFT JOIN users u ON a.user_id = u.id
             WHERE a.action IN ('Database Backup Created', 'Database Backup Deleted', 'Cron Run Manual', 'Payment Callback Simulation')
             ORDER BY a.created_at DESC LIMIT 10"
        );
        $utilityLogs = $stmt->fetchAll();

        $successMsg = $_SESSION['utility_success'] ?? null;
        $errorMsg = $_SESSION['utility_error'] ?? null;
        unset($_SESSION['utility_success'], $_SESSION['utility_error']);

        require __DIR__ . '/../../views/utilities/index.php';
    }

    private function isValidBackupFilename(string $filename): bool {
        return $filename !== ''
            && basename($filename) === $filename
            && (bool)preg_match('/^backup_[0-9A-Za-z_\-]+\.sql$/', $filename);
    }

    public function createBackup() {
        Auth::requireLogin();
        Auth::requireRole('Admin');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . url('utilities'));
            exit;
        }

        try {
            $backupDir = __DIR__ . '/../../backups';
            if (!is_dir($backupDir)) {
                mkdir($backupDir, 0750, true);
            }

            $config = require __DIR__ . '/../../config/database.php';

            $tables = [];
            $result = $this->db->query("SHOW TABLES");
            while ($row = $result->fetch(PDO::FETCH_NUM)) {
                $tables[] = $row[0];
            }

            $sqlContent = "-- Microfinance Management System (MMS) Database Dump\n";
            $sqlContent .= "-- Generated on: " . date('Y-m-d H:i:s') . "\n";
            $sqlContent .= "-- Database: " . $config['db_name'] . "\n\n";
            $sqlContent .= "SET FOREIGN_KEY_CHECKS=0;\n\n";

            foreach ($tables as $table) {
                $sqlContent .= "DROP TABLE IF EXISTS `$table`;\n";
                $createRow = $this->db->query("SHOW CREATE TABLE `$table`")->fetch(PDO::FETCH_NUM);
                $sqlContent .= $createRow[1] . ";\n\n";

                $stmt = $this->db->query("SELECT * FROM `$table`");
                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    $sqlContent .= "INSERT INTO `$table` VALUES(";
                    $vals = [];
                    foreach ($row as $val) {
                        $vals[] = ($val === null) ? "NULL" : $this->db->quote($val);
                    }
                    $sqlContent .= implode(',', $vals);
                    $sqlContent .= ");\n";
                }
                $sqlContent .= "\n\n";
            }

            $sqlContent .= "SET FOREIGN_KEY_CHECKS=1;\n";

            $filename = 'backup_' . date('Y-m-d_H-i-s') . '_' . bin2hex(random_bytes(6)) . '.sql';
            $filePath = $backupDir . '/' . $filename;

            file_put_contents($filePath, $sqlContent);

            Audit::log('Database Backup Created', "Created backup file: $filename");
            $_SESSION['utility_success'] = "Database backup created successfully: $filename";
        } catch (\Exception $e) {
            error_log("Backup creation failed: " . $e->getMessage());
            $_SESSION['utility_error'] = "Backup creation failed.";
        }

        header('Location: ' . url('utilities'));
        exit;
    }

    public function downloadBackup() {
        Auth::requireLogin();
        Auth::requireRole('Admin');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . url('utilities'));
            exit;
        }

        $filename = basename((string)($_POST['file'] ?? ''));
        $filePath = __DIR__ . '/../../backups/' . $filename;

        if ($this->isValidBackupFilename($filename) && is_file($filePath)) {
            header('Content-Description: File Transfer');
            header('Content-Type: application/octet-stream');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Expires: 0');
            header('Cache-Control: must-revalidate');
            header('Pragma: public');
            header('Content-Length: ' . filesize($filePath));
            readfile($filePath);
            exit;
        }

        $_SESSION['utility_error'] = "Backup file not found.";
        header('Location: ' . url('utilities'));
        exit;
    }

    public function deleteBackup() {
        Auth::requireLogin();
        Auth::requireRole('Admin');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . url('utilities'));
            exit;
        }

        $filename = basename((string)($_POST['file'] ?? ''));
        $filePath = __DIR__ . '/../../backups/' . $filename;

        if ($this->isValidBackupFilename($filename) && is_file($filePath)) {
            unlink($filePath);
            Audit::log('Database Backup Deleted', "Deleted backup file: $filename");
            $_SESSION['utility_success'] = "Backup file deleted successfully.";
        } else {
            $_SESSION['utility_error'] = "Invalid or missing backup file.";
        }

        header('Location: ' . url('utilities'));
        exit;
    }

    public function runCron() {
        Auth::requireLogin();
        Auth::requireRole('Admin');

        header('Content-Type: application/json');

        $job = $_POST['job'] ?? '';

        if ($job === 'interest') {
            $scriptPath = __DIR__ . '/../../cron/calculate_interest.php';
            $jobName = "Daily Savings Interest Calculation";
        } elseif ($job === 'reminders') {
            $scriptPath = __DIR__ . '/../../cron/send_repayment_reminders.php';
            $jobName = "Repayment Overdue & Reminder Notifications";
        } elseif ($job === 'auto_backup') {
            $scriptPath = __DIR__ . '/../../cron/auto_backup.php';
            $jobName = "AI Smart Backup & Anomaly Guard";
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid cron job requested.']);
            exit;
        }

        if (!file_exists($scriptPath)) {
            echo json_encode(['success' => false, 'message' => "Cron script not found: " . basename($scriptPath)]);
            exit;
        }

        $result = $this->executeCronScript($scriptPath);

        if ($result['success']) {
            Audit::log('Cron Run Manual', "Manually triggered job '$jobName' via {$result['method']}.");
            echo json_encode([
                'success' => true,
                'message' => "'$jobName' run completed successfully.",
                'method'  => $result['method'],
                'output'  => $result['output'],
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => "Cron run failed or produced errors.",
                'method'  => $result['method'],
                'output'  => $result['output'],
            ]);
        }
        exit;
    }

    public function simulatePayment() {
        Auth::requireLogin();
        Auth::requireRole('Admin');

        header('Content-Type: application/json');

        $repaymentId = (int)($_POST['repayment_id'] ?? 0);
        $amount      = round((float)($_POST['amount'] ?? 0), 2);
        $provider    = trim((string)($_POST['provider'] ?? 'M-Pesa'));
        $receipt     = trim((string)($_POST['receipt'] ?? ''));

        if ($repaymentId <= 0 || $amount <= 0 || $receipt === '') {
            echo json_encode(['success' => false, 'message' => 'Please provide repayment ID, positive amount, and receipt number.']);
            exit;
        }

        if ($provider === 'AfricasTalking') {
            $payload = [
                'status'        => 'Success',
                'value'         => 'TZS ' . number_format($amount, 2, '.', ''),
                'clientAccount' => 'REP-' . $repaymentId,
                'transactionId' => $receipt,
            ];
            $webhookUrlParams = '?provider=AfricasTalking';
        } else {
            $payload = [
                'status'    => 'SUCCESS',
                'amount'    => $amount,
                'reference' => 'REP-' . $repaymentId,
                'receipt'   => $receipt,
            ];
            $webhookUrlParams = '?provider=' . urlencode($provider);
        }

        $config = require __DIR__ . '/../../config/database.php';
        $webhookSecret = $config['webhook_secret'] ?? '';
        $jsonPayload = json_encode($payload);
        $signature = hash_hmac('sha256', $jsonPayload, $webhookSecret);

        // Use full_url() based on SERVER_NAME / APP_URL (avoids Host-header SSRF)
        $apiUrl = full_url('api/callback') . $webhookUrlParams;

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $apiUrl);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonPayload);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'User-Agent: MMS-Payment-Simulator/1.0',
            'X-Webhook-Signature: ' . $signature,
        ]);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error    = curl_error($ch);
        curl_close($ch);

        $success = false;
        $message = '';

        if ($error === '' && $httpCode === 200) {
            $respDecoded = json_decode((string)$response, true);
            if (isset($respDecoded['status']) && $respDecoded['status'] === 'OK') {
                $success = true;
                $message = "Simulator successfully sent authenticated webhook request to API callback endpoint.";
            } else {
                $message = "Webhook API returned failure response. Code: $httpCode";
            }
        } else {
            // Direct local fallback if loopback HTTP is unavailable
            try {
                $loanModel = new \App\Models\Loan();
                $stmt = $this->db->prepare("SELECT loan_id FROM repayments WHERE id = ?");
                $stmt->execute([$repaymentId]);
                $rep = $stmt->fetch();

                if ($rep) {
                    $loanId = $rep['loan_id'];
                    $recordSuccess = $loanModel->recordPayment($repaymentId, $amount, $provider, $receipt, null);

                    if ($recordSuccess) {
                        Audit::log('Payment Callback', "Auto-recorded payment of $amount for repayment ID: $repaymentId via {$provider}. Ref: {$receipt} (In-process fallback)");

                        $loan = $loanModel->findWithClient($loanId);
                        if ($loan) {
                            $clientModel = new \App\Models\Client();
                            $client = $clientModel->find($loan['client_id']);
                            if ($client) {
                                $repayments = $loanModel->getRepayments($loanId);
                                $balance = 0.0;
                                foreach ($repayments as $r) {
                                    if ($r['status'] !== 'Paid') {
                                        $balance += max(0.0, ((float)$r['amount_due'] + (float)$r['penalty_amount']) - (float)$r['amount_paid']);
                                    }
                                }
                                \App\Services\NotificationService::notifyLoanRepayment($client, $amount, $balance);
                            }
                        }
                        $success = true;
                        $message = "Payment recorded successfully via local direct processing fallback.";
                    } else {
                        $message = "Could not record payment (already paid, duplicate receipt, or invalid loan status).";
                    }
                } else {
                    $message = "Repayment record not found.";
                }
            } catch (\Exception $e) {
                $message = "Payment simulation failed: " . $e->getMessage();
            }
        }

        if ($success) {
            Audit::log('Payment Callback Simulation', "Simulated payment of $amount for repayment ID: $repaymentId via {$provider}. Ref: {$receipt}");
            echo json_encode([
                'success' => true,
                'message' => $message,
                'payload' => $payload,
                'url'     => $apiUrl,
            ]);
        } else {
            echo json_encode([
                'success'   => false,
                'message'   => $message,
                'error'     => $error,
                'http_code' => $httpCode ?: 0,
                'url'       => $apiUrl,
            ]);
        }
        exit;
    }

    private function executeCronScript($scriptPath) {
        $disabled = array_map('trim', explode(',', (string)ini_get('disable_functions')));
        if (!in_array('exec', $disabled, true)) {
            $lines = [];
            $exitCode = 1;
            $phpBin = (defined('PHP_BINARY') && PHP_BINARY && is_executable(PHP_BINARY)) ? PHP_BINARY : 'php';
            exec(escapeshellarg($phpBin) . ' ' . escapeshellarg($scriptPath) . ' 2>&1', $lines, $exitCode);
            if ($exitCode === 0) {
                return [
                    'success' => true,
                    'method'  => 'CLI (exec)',
                    'output'  => trim(implode("\n", $lines)),
                ];
            }
            // Fall through to in-process if CLI binary wasn't usable (e.g. Apache mod_php PHP_BINARY is httpd)
        }

        ob_start();
        try {
            $old_argv = $_SERVER['argv'] ?? null;
            $_SERVER['argv'] = [];

            include $scriptPath;

            $output = ob_get_clean();
            if ($old_argv !== null) {
                $_SERVER['argv'] = $old_argv;
            }

            return [
                'success' => true,
                'method'  => 'In-process (ob_start)',
                'output'  => trim((string)$output),
            ];
        } catch (\Throwable $e) {
            $output = ob_get_clean();
            return [
                'success' => false,
                'method'  => 'In-process (ob_start) failed',
                'output'  => trim((string)$output) . "\nException: " . $e->getMessage(),
            ];
        }
    }
}
