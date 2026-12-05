<?php

namespace App\Controllers;

use Core\Auth;
use App\Services\AIService;

class AIController {
    private static function csvSafe($value): string {
        $str = (string)($value ?? '');
        if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $str;
        }
        return $str;
    }

    public function index() {
        Auth::requireRole(['Admin', 'Manager', 'Loan Officer']);

        $trainingData  = AIService::loadTrainingData();
        $model         = AIService::loadModel();
        $anomalies     = AIService::detectAnomalies();
        $backupHealth  = AIService::getBackupHealth();
        $forecast      = AIService::forecastPortfolio(6);
        $segmentReport = AIService::segmentClients(3);
        $segments      = $segmentReport['clusters'] ?? [];
        $silhouette    = $segmentReport['silhouette_score'] ?? null;
        $clusterWcss   = $segmentReport['wcss'] ?? 0.0;
        $drift         = AIService::computeDataDrift();

        // Dataset breakdown by source & class
        $sourceCounts = [];
        $classCounts  = ['performing' => 0, 'defaulted' => 0];
        foreach ($trainingData as $r) {
            $src = $r['source'] ?? 'unknown';
            $sourceCounts[$src] = ($sourceCounts[$src] ?? 0) + 1;
            if ((int)($r['defaulted'] ?? 0) === 1) {
                $classCounts['defaulted']++;
            } else {
                $classCounts['performing']++;
            }
        }

        // Quick preview of latest 10 fed rows
        $sampleRows = array_slice(array_reverse($trainingData), 0, 10);

        $successMsg = $_SESSION['ai_success'] ?? null;
        $errorMsg   = $_SESSION['ai_error'] ?? null;
        unset($_SESSION['ai_success'], $_SESSION['ai_error']);

        $pageTitle = "AI & Data Lab";
        require __DIR__ . '/../../views/ai/index.php';
    }

    public function feedFromDatabase() {
        Auth::requireRole(['Admin', 'Manager']);
        try {
            $res = AIService::feedFromDatabase();
            $skipNote = !empty($res['skipped_unseasoned']) ? " (skipped {$res['skipped_unseasoned']} unseasoned active loans to prevent survival bias)" : '';
            $_SESSION['ai_success'] = "Fed {$res['added']} leak-free live database loan records{$skipNote} into the AI training store (Total dataset: {$res['total']} rows).";
        } catch (\Throwable $e) {
            $_SESSION['ai_error'] = "Failed to feed database data: " . $e->getMessage();
        }
        header('Location: ' . url('ai'));
        exit;
    }

    public function feedFromCsv() {
        Auth::requireRole(['Admin', 'Manager']);

        if (!isset($_FILES['dataset_csv']) || $_FILES['dataset_csv']['error'] !== UPLOAD_ERR_OK) {
            $_SESSION['ai_error'] = "Please select a valid CSV dataset file to upload.";
            header('Location: ' . url('ai'));
            exit;
        }

        $file = $_FILES['dataset_csv'];
        $ext  = strtolower(pathinfo(basename($file['name']), PATHINFO_EXTENSION));
        if ($ext !== 'csv' || ($file['size'] ?? 0) > 10485760) {
            $_SESSION['ai_error'] = "Only CSV files up to 10 MB are accepted.";
            header('Location: ' . url('ai'));
            exit;
        }

        try {
            $res = AIService::feedFromCsv($file['tmp_name'], basename($file['name']));
            $_SESSION['ai_success'] = "Fed {$res['added']} rows from CSV (skipped {$res['skipped']}). Total AI dataset: {$res['total']} rows.";
        } catch (\Throwable $e) {
            $_SESSION['ai_error'] = $e->getMessage();
        }

        header('Location: ' . url('ai'));
        exit;
    }

    public function seedSampleData() {
        Auth::requireRole(['Admin', 'Manager']);
        try {
            $res = AIService::seedSyntheticDataset(200);
            $_SESSION['ai_success'] = "Loaded {$res['added']} synthetic microfinance benchmark records (Total dataset: {$res['total']} rows). You can now train the ML model!";
        } catch (\Throwable $e) {
            $_SESSION['ai_error'] = $e->getMessage();
        }
        header('Location: ' . url('ai'));
        exit;
    }

    public function clearData() {
        Auth::requireRole('Admin');
        AIService::clearTrainingData();
        \App\Models\Audit::log('AI Dataset Cleared', 'Admin cleared stored AI training dataset.');
        $_SESSION['ai_success'] = "AI training dataset cleared.";
        header('Location: ' . url('ai'));
        exit;
    }

    public function train() {
        Auth::requireRole(['Admin', 'Manager']);
        try {
            $model = AIService::trainCreditModel();
            $m = $model['metrics'];
            $aucTxt = isset($m['roc_auc']) && $m['roc_auc'] !== null ? "ROC-AUC: {$m['roc_auc']}% | " : '';
            $ksTxt  = isset($m['ks_statistic']) ? "KS: {$m['ks_statistic']}% | " : '';
            $_SESSION['ai_success'] = "Balanced Credit Risk Model trained on {$model['samples_total']} rows! {$aucTxt}{$ksTxt}F1: {$m['f1_score']}% | Accuracy: {$m['accuracy']}% (Optimal Cutoff: " . round((float)($m['threshold'] ?? 0.5) * 100) . "%).";
        } catch (\Throwable $e) {
            $_SESSION['ai_error'] = $e->getMessage();
        }
        header('Location: ' . url('ai'));
        exit;
    }

    public function scoreClients() {
        Auth::requireRole(['Admin', 'Manager', 'Loan Officer']);
        try {
            $scored = AIService::scoreAllClients();
            $_SESSION['ai_success'] = "AI updated credit scores & risk ratings for " . count($scored) . " client(s) in the database.";
        } catch (\Throwable $e) {
            $_SESSION['ai_error'] = "Client scoring failed: " . $e->getMessage();
        }

        $redirect = $_POST['redirect'] ?? '';
        if ($redirect && str_starts_with($redirect, 'clients/view?id=')) {
            header('Location: ' . url($redirect));
            exit;
        }
        header('Location: ' . url('ai'));
        exit;
    }

    public function smartBackup() {
        Auth::requireRole('Admin');
        $keepLast = max(3, min(50, (int)($_POST['keep_last'] ?? 10)));
        try {
            $entry = AIService::runSmartBackup('Manual AI Smart Backup (UI)', $keepLast);
            $_SESSION['ai_success'] = "AI Smart Backup created: {$entry['filename']} ({$entry['tables']} tables, {$entry['total_rows']} rows, {$entry['size_kb']} KB, SHA-256: " . substr($entry['sha256'], 0, 12) . "...). Pruned old backups: {$entry['pruned']}.";
        } catch (\Throwable $e) {
            $_SESSION['ai_error'] = "Smart backup failed: " . $e->getMessage();
        }
        header('Location: ' . url('ai'));
        exit;
    }

    public function anomalyGuardBackup() {
        Auth::requireRole('Admin');
        try {
            $anomalies = AIService::detectAnomalies();
            $high = array_filter($anomalies, fn($a) => $a['severity'] === 'High');
            if (count($high) > 0) {
                $entry = AIService::runSmartBackup('Anomaly-Triggered Safety Snapshot (' . count($high) . ' high alerts)', 15);
                $_SESSION['ai_success'] = "Anomaly Guard detected " . count($high) . " high-severity alert(s) and automatically created verified safety backup: {$entry['filename']}.";
            } else {
                $_SESSION['ai_success'] = "Anomaly Guard scan complete: 0 high-severity financial anomalies found. No emergency backup required.";
            }
        } catch (\Throwable $e) {
            $_SESSION['ai_error'] = "Anomaly guard failed: " . $e->getMessage();
        }
        header('Location: ' . url('ai'));
        exit;
    }

    public function verifyBackup() {
        Auth::requireRole('Admin');
        $filename = trim((string)($_POST['file'] ?? ''));
        $res = AIService::verifyBackupIntegrity($filename);
        if ($res['valid']) {
            $_SESSION['ai_success'] = $res['message'];
        } else {
            $_SESSION['ai_error'] = $res['message'];
        }
        header('Location: ' . url('ai'));
        exit;
    }

    public function predict() {
        Auth::requireRole(['Admin', 'Manager', 'Loan Officer']);
        header('Content-Type: application/json');

        $income   = max(0.0, (float)($_POST['monthly_income'] ?? 0));
        $loanAmt  = max(1.0, (float)($_POST['loan_amount'] ?? 0));
        $savings  = max(0.0, (float)($_POST['savings_balance'] ?? 0));
        $term     = max(1, (int)($_POST['term_months'] ?? 12));
        $kyc      = !empty($_POST['kyc_verified']) ? 1.0 : 0.0;
        $pastLate = min(1.0, max(0.0, (float)($_POST['past_late_ratio'] ?? 0)));

        $features = [
            'monthly_income'  => $income,
            'loan_amount'     => $loanAmt,
            'debt_to_income'  => $income > 0 ? round($loanAmt / ($income * $term), 4) : 2.0,
            'savings_balance' => $savings,
            'savings_to_loan' => round($savings / $loanAmt, 4),
            'term_months'     => (float)$term,
            'kyc_verified'    => $kyc,
            'past_late_ratio' => $pastLate,
        ];

        $pred = AIService::predictFromFeatures($features);
        $pred['recommended_max_loan'] = \App\Services\LoanService::calculateMaxLoanAmount($income, 15.0, $term);
        $pred['debt_to_income'] = $features['debt_to_income'];

        echo json_encode(['success' => true, 'prediction' => $pred]);
        exit;
    }

    public function exportDataset() {
        Auth::requireRole(['Admin', 'Manager']);
        $records = AIService::loadTrainingData();

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="mms_ml_dataset_' . date('Y-m-d') . '.csv"');

        $out = fopen('php://output', 'w');
        $cols = array_merge(['source', 'record_ref'], AIService::FEATURES, ['defaulted', 'fed_at']);
        fputcsv($out, $cols);

        foreach ($records as $r) {
            $line = [];
            foreach ($cols as $c) {
                $line[] = self::csvSafe($r[$c] ?? '');
            }
            fputcsv($out, $line);
        }
        fclose($out);
        exit;
    }

    public function downloadSampleCsv() {
        Auth::requireRole(['Admin', 'Manager', 'Loan Officer']);

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="mms_ai_training_template.csv"');

        $out = fopen('php://output', 'w');
        fputcsv($out, ['monthly_income', 'loan_amount', 'savings_balance', 'term_months', 'kyc_verified', 'past_late_ratio', 'defaulted']);
        fputcsv($out, [800000, 500000, 350000, 12, 1, 0.00, 0]);
        fputcsv($out, [250000, 1500000, 10000, 6, 0, 0.65, 1]);
        fputcsv($out, [1200000, 1000000, 600000, 18, 1, 0.05, 0]);
        fputcsv($out, [300000, 2000000, 0, 12, 0, 0.80, 1]);
        fputcsv($out, [600000, 400000, 200000, 12, 1, 0.10, 0]);
        fclose($out);
        exit;
    }

    public function staffChat() {
        Auth::requireLogin();
        header('Content-Type: application/json; charset=UTF-8');

        $userId  = (int)($_SESSION['user_id'] ?? 0);
        $role    = (string)Auth::getRole();
        $message = trim((string)($_POST['message'] ?? ''));

        if ($message === '' || mb_strlen($message, 'UTF-8') > 500) {
            http_response_code(422);
            echo json_encode(['success' => false, 'error' => 'Please enter a question (up to 500 characters).']);
            exit;
        }

        try {
            $data = AIService::staffCopilotReply($userId, $role, $message);
            $actions = [];
            foreach ($data['actions'] ?? [] as $act) {
                $actions[] = ['label' => (string)$act['label'], 'url' => url((string)$act['url'])];
            }
            echo json_encode([
                'success'     => true,
                'reply'       => $data['reply'] ?? '',
                'actions'     => $actions,
                'suggestions' => $data['suggestions'] ?? [],
            ]);
        } catch (\Throwable $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Staff Copilot is temporarily unavailable.']);
        }
        exit;
    }
}

