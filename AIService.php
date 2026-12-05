<?php

namespace App\Services;

use Core\Database;
use Core\Settings;
use App\Models\Audit;
use PDO;

/**
 * MMS AI & Data Science Engine
 *
 * Provides trainable Logistic Regression credit risk scoring, statistical anomaly detection,
 * smart automated/anomaly-triggered database backups with SHA-256 integrity verification,
 * OLS time-series portfolio forecasting, and K-Means client segmentation.
 */
class AIService {
    public const FEATURES = [
        'monthly_income',
        'loan_amount',
        'debt_to_income',
        'savings_balance',
        'savings_to_loan',
        'term_months',
        'kyc_verified',
        'past_late_ratio',
    ];

    /** Heavy-tailed currency features transformed with log1p() before Z-score standardization. */
    public const LOG_FEATURES = [
        'monthly_income',
        'loan_amount',
        'savings_balance',
    ];

    private static function transformFeatureValue(string $fname, float $val, array $logFeatures): float {
        if (in_array($fname, $logFeatures, true)) {
            return log(1.0 + max(0.0, $val));
        }
        return $val;
    }

    private static function hasColumn(PDO $db, string $table, string $column): bool {
        try {
            $stmt = $db->prepare("SHOW COLUMNS FROM `{$table}` LIKE ?");
            $stmt->execute([$column]);
            return (bool)$stmt->fetch();
        } catch (\Throwable $e) {
            return false;
        }
    }

    public static function storageDir(): string {
        $dir = __DIR__ . '/../../storage/ml';
        if (!is_dir($dir)) {
            mkdir($dir, 0750, true);
        }
        return $dir;
    }

    public static function trainingDataPath(): string {
        return self::storageDir() . '/training_data.json';
    }

    public static function modelPath(): string {
        return self::storageDir() . '/credit_model.json';
    }

    public static function backupManifestPath(): string {
        return self::storageDir() . '/backup_manifest.json';
    }

    // ──────────────────────────────────────────────────────────────────────────
    // 1. DATA INGESTION ("FEED DATA")
    // ──────────────────────────────────────────────────────────────────────────

    public static function loadTrainingData(): array {
        $path = self::trainingDataPath();
        if (!is_file($path)) {
            return [];
        }
        $decoded = json_decode((string)file_get_contents($path), true);
        return is_array($decoded) ? $decoded : [];
    }

    public static function saveTrainingData(array $records): void {
        file_put_contents(
            self::trainingDataPath(),
            json_encode(array_values($records), JSON_PRETTY_PRINT)
        );
    }

    public static function clearTrainingData(): void {
        self::saveTrainingData([]);
    }

    /**
     * Extract leak-free, seasoned labeled feature vectors from live MySQL operational tables.
     *
     * Key data-science safeguards:
     * 1. Zero target leakage: `past_late_ratio` only aggregates PRIOR loans (`l2.id <> l.id AND l2.created_at < l.created_at`).
     * 2. No row duplication: savings balances are summed per client instead of raw LEFT JOIN.
     * 3. Survival / seasoning guard: still-active `Disbursed` loans are only labeled Performing (0) once they have
     *    at least 3 paid installments OR >= 90 days elapsed since disbursement without >30d delinquency.
     */
    public static function feedFromDatabase(): array {
        $db = Database::getInstance();

        $sql = "SELECT
                    l.id as loan_id,
                    l.client_id,
                    l.amount as loan_amount,
                    l.term_months,
                    l.status as loan_status,
                    l.disbursement_date,
                    l.created_at as loan_created_at,
                    COALESCE(c.monthly_income, 0) as monthly_income,
                    c.kyc_status,
                    COALESCE((SELECT SUM(sa.balance) FROM savings_accounts sa WHERE sa.client_id = c.id), 0) as savings_balance,
                    (SELECT COUNT(*)
                       FROM repayments r2
                       JOIN loans l2 ON r2.loan_id = l2.id
                      WHERE l2.client_id = l.client_id
                        AND l2.id <> l.id
                        AND l2.created_at < l.created_at) as prior_total_reps,
                    (SELECT COUNT(*)
                       FROM repayments r2
                       JOIN loans l2 ON r2.loan_id = l2.id
                      WHERE l2.client_id = l.client_id
                        AND l2.id <> l.id
                        AND l2.created_at < l.created_at
                        AND (r2.status IN ('Late', 'Defaulted') OR r2.days_overdue > 0)) as prior_late_reps,
                    (SELECT COUNT(*) FROM repayments r WHERE r.loan_id = l.id AND r.status = 'Paid') as cur_paid_reps,
                    (SELECT COALESCE(MAX(r.days_overdue), 0) FROM repayments r WHERE r.loan_id = l.id) as max_days_overdue
                FROM loans l
                JOIN clients c ON l.client_id = c.id
                WHERE l.status IN ('Paid', 'Disbursed', 'Defaulted', 'Written Off')";

        $rows = $db->query($sql)->fetchAll();
        $existing = self::loadTrainingData();

        // Remove previous live_db entries so re-feeding refreshes cleanly without duplicating
        $existing = array_values(array_filter($existing, fn($r) => ($r['source'] ?? '') !== 'live_db'));

        $added = 0;
        $skippedUnseasoned = 0;
        $nowTs = time();

        foreach ($rows as $row) {
            $isDefaulted = (
                in_array($row['loan_status'], ['Defaulted', 'Written Off'], true)
                || (int)$row['max_days_overdue'] > 30
            );

            // Prevent right-censored survival bias on newly disbursed loans
            if (!$isDefaulted && $row['loan_status'] === 'Disbursed') {
                $disbTs = !empty($row['disbursement_date']) ? strtotime((string)$row['disbursement_date']) : 0;
                $daysElapsed = $disbTs > 0 ? (int)floor(($nowTs - $disbTs) / 86400) : 0;
                $paidReps = (int)$row['cur_paid_reps'];
                if ($paidReps < 3 && $daysElapsed < 90) {
                    $skippedUnseasoned++;
                    continue;
                }
            }

            $income    = max(0.0, (float)$row['monthly_income']);
            $loanAmt   = max(1.0, (float)$row['loan_amount']);
            $term      = max(1, (int)$row['term_months']);
            $savings   = max(0.0, (float)$row['savings_balance']);
            $priorTot  = (int)$row['prior_total_reps'];
            $priorLate = (int)$row['prior_late_reps'];

            $dti          = $income > 0 ? round($loanAmt / ($income * $term), 4) : 2.0;
            $savToLoan    = round($savings / $loanAmt, 4);
            $kycVerified  = ($row['kyc_status'] === 'Verified') ? 1.0 : 0.0;
            $pastLate     = $priorTot > 0 ? round($priorLate / $priorTot, 4) : 0.0;

            $existing[] = [
                'source'          => 'live_db',
                'record_ref'      => 'LOAN-' . $row['loan_id'],
                'monthly_income'  => $income,
                'loan_amount'     => $loanAmt,
                'debt_to_income'  => $dti,
                'savings_balance' => $savings,
                'savings_to_loan' => $savToLoan,
                'term_months'     => (float)$term,
                'kyc_verified'    => $kycVerified,
                'past_late_ratio' => $pastLate,
                'defaulted'       => $isDefaulted ? 1 : 0,
                'fed_at'          => date('Y-m-d H:i:s'),
            ];
            $added++;
        }

        self::saveTrainingData($existing);
        Audit::log(
            'AI Data Fed (Database)',
            "Ingested {$added} leak-free seasoned loan records (skipped {$skippedUnseasoned} unseasoned active loans; total: " . count($existing) . ")."
        );

        return ['added' => $added, 'skipped_unseasoned' => $skippedUnseasoned, 'total' => count($existing)];
    }

    /**
     * Feed external historical CSV training dataset uploaded by the Data Science user.
     * Expected columns: monthly_income, loan_amount, savings_balance, term_months, kyc_verified, past_late_ratio, defaulted
     */
    public static function feedFromCsv(string $tmpFilePath, string $originalFilename = 'upload.csv'): array {
        $handle = fopen($tmpFilePath, 'r');
        if ($handle === false) {
            throw new \RuntimeException("Unable to read uploaded CSV file.");
        }

        $header = fgetcsv($handle, 4096, ',');
        if (!$header) {
            fclose($handle);
            throw new \RuntimeException("CSV file is empty.");
        }

        // Normalize column names
        $colMap = [];
        foreach ($header as $idx => $col) {
            $clean = strtolower(trim((string)preg_replace('/^\xEF\xBB\xBF/', '', $col)));
            $colMap[$clean] = $idx;
        }

        $required = ['monthly_income', 'loan_amount', 'savings_balance', 'term_months', 'defaulted'];
        foreach ($required as $req) {
            if (!array_key_exists($req, $colMap)) {
                fclose($handle);
                throw new \InvalidArgumentException("CSV missing required column: '{$req}'. Download the sample CSV template for the expected format.");
            }
        }

        $existing = self::loadTrainingData();
        $added = 0;
        $skipped = 0;

        while (($row = fgetcsv($handle, 4096, ',')) !== false) {
            if (count($row) < count($required)) {
                $skipped++;
                continue;
            }

            $income   = max(0.0, (float)($row[$colMap['monthly_income']] ?? 0));
            $loanAmt  = (float)($row[$colMap['loan_amount']] ?? 0);
            $savings  = max(0.0, (float)($row[$colMap['savings_balance']] ?? 0));
            $term     = max(1, (int)($row[$colMap['term_months']] ?? 1));
            $kyc      = isset($colMap['kyc_verified']) ? ((float)$row[$colMap['kyc_verified']] >= 0.5 ? 1.0 : 0.0) : 1.0;
            $pastLate = isset($colMap['past_late_ratio']) ? min(1.0, max(0.0, (float)$row[$colMap['past_late_ratio']])) : 0.0;
            $rawLabel = strtolower(trim((string)($row[$colMap['defaulted']] ?? '')));

            if ($loanAmt <= 0 || !in_array($rawLabel, ['0', '1', 'true', 'false', 'yes', 'no'], true)) {
                $skipped++;
                continue;
            }

            $defaulted = in_array($rawLabel, ['1', 'true', 'yes'], true) ? 1 : 0;
            $dti       = $income > 0 ? round($loanAmt / ($income * $term), 4) : 2.0;
            $savToLoan = round($savings / $loanAmt, 4);

            $existing[] = [
                'source'          => 'csv:' . basename($originalFilename),
                'record_ref'      => 'CSV-' . ($added + 1),
                'monthly_income'  => $income,
                'loan_amount'     => $loanAmt,
                'debt_to_income'  => $dti,
                'savings_balance' => $savings,
                'savings_to_loan' => $savToLoan,
                'term_months'     => (float)$term,
                'kyc_verified'    => $kyc,
                'past_late_ratio' => $pastLate,
                'defaulted'       => $defaulted,
                'fed_at'          => date('Y-m-d H:i:s'),
            ];
            $added++;
        }
        fclose($handle);

        self::saveTrainingData($existing);
        Audit::log('AI Data Fed (CSV)', "Fed {$added} records (skipped {$skipped}) from {$originalFilename} into AI dataset.");

        return ['added' => $added, 'skipped' => $skipped, 'total' => count($existing)];
    }

    /**
     * Generate realistic Tanzanian microfinance synthetic benchmark records so data science
     * experiments & model training can be evaluated immediately alongside real records.
     */
    public static function seedSyntheticDataset(int $count = 200): array {
        $existing = self::loadTrainingData();
        $existing = array_values(array_filter($existing, fn($r) => ($r['source'] ?? '') !== 'synthetic_benchmark'));

        for ($i = 1; $i <= $count; $i++) {
            $income   = (float)(random_int(15, 250) * 10000); // TZS 150k - 2.5M
            $term     = [3, 6, 12, 18, 24][random_int(0, 4)];
            $loanAmt  = (float)(random_int(5, 400) * 10000);  // TZS 50k - 4M
            $savings  = (float)(random_int(0, 150) * 10000);  // TZS 0 - 1.5M
            $kyc      = (random_int(1, 100) <= 75) ? 1.0 : 0.0;
            $pastLate = round(random_int(0, 100) / 100, 2);
            if (random_int(1, 100) <= 55) {
                $pastLate = round(random_int(0, 15) / 100, 2);
            }

            $dti       = round($loanAmt / max(1.0, $income * $term), 4);
            $savToLoan = round($savings / max(1.0, $loanAmt), 4);

            // Latent default logit reflecting realistic microfinance credit dynamics + noise
            $noise = (random_int(-100, 100) / 100.0) * 0.65;
            $logit = -1.35
                + 2.4 * $dti
                - 1.6 * min(1.5, $savToLoan)
                - 0.75 * $kyc
                + 3.2 * $pastLate
                + 0.02 * ($term - 12)
                + $noise;
            $prob = 1.0 / (1.0 + exp(-$logit));
            $defaulted = (random_int(1, 1000) / 1000.0) < $prob ? 1 : 0;

            $existing[] = [
                'source'          => 'synthetic_benchmark',
                'record_ref'      => 'SYN-' . str_pad((string)$i, 4, '0', STR_PAD_LEFT),
                'monthly_income'  => $income,
                'loan_amount'     => $loanAmt,
                'debt_to_income'  => $dti,
                'savings_balance' => $savings,
                'savings_to_loan' => $savToLoan,
                'term_months'     => (float)$term,
                'kyc_verified'    => $kyc,
                'past_late_ratio' => $pastLate,
                'defaulted'       => $defaulted,
                'fed_at'          => date('Y-m-d H:i:s'),
            ];
        }

        self::saveTrainingData($existing);
        Audit::log('AI Synthetic Benchmark Fed', "Added {$count} synthetic microfinance records to AI training dataset.");

        return ['added' => $count, 'total' => count($existing)];
    }

    // ──────────────────────────────────────────────────────────────────────────
    // 2. MACHINE LEARNING TRAINING (L2-REGULARIZED LOGISTIC REGRESSION)
    // ──────────────────────────────────────────────────────────────────────────

    private static function sigmoid(float $z): float {
        $z = max(-30.0, min(30.0, $z));
        return 1.0 / (1.0 + exp(-$z));
    }

    public static function loadModel(): ?array {
        $path = self::modelPath();
        if (!is_file($path)) {
            return null;
        }
        $decoded = json_decode((string)file_get_contents($path), true);
        return is_array($decoded) ? $decoded : null;
    }

    /**
     * Exact ROC-AUC via rank / Mann-Whitney U statistic (handles ties accurately).
     * @param float[] $probs
     * @param int[]   $labels
     */
    private static function computeRocAuc(array $probs, array $labels): ?float {
        $n = count($probs);
        $pos = 0; $neg = 0;
        $pairs = [];
        for ($i = 0; $i < $n; $i++) {
            $y = (int)$labels[$i];
            if ($y === 1) $pos++; else $neg++;
            $pairs[] = ['p' => (float)$probs[$i], 'y' => $y];
        }
        if ($pos === 0 || $neg === 0) {
            return null;
        }
        usort($pairs, fn($a, $b) => $a['p'] <=> $b['p']);
        $rankSumPos = 0.0;
        $i = 0;
        while ($i < $n) {
            $j = $i;
            while ($j + 1 < $n && abs($pairs[$j + 1]['p'] - $pairs[$i]['p']) < 1e-12) {
                $j++;
            }
            $avgRank = (($i + 1) + ($j + 1)) / 2.0;
            for ($k = $i; $k <= $j; $k++) {
                if ($pairs[$k]['y'] === 1) {
                    $rankSumPos += $avgRank;
                }
            }
            $i = $j + 1;
        }
        $u = $rankSumPos - ($pos * ($pos + 1)) / 2.0;
        return round(($u / ($pos * $neg)) * 100.0, 1);
    }

    /**
     * Kolmogorov-Smirnov (KS) Statistic: max vertical separation between cumulative
     * default (TPR) and performing (FPR) distributions (banking scorecard standard).
     */
    private static function computeKsStatistic(array $probs, array $labels): float {
        $n = count($probs);
        $pos = array_sum($labels);
        $neg = $n - $pos;
        if ($pos === 0 || $neg === 0) {
            return 0.0;
        }
        $pairs = [];
        for ($i = 0; $i < $n; $i++) {
            $pairs[] = ['p' => (float)$probs[$i], 'y' => (int)$labels[$i]];
        }
        usort($pairs, fn($a, $b) => $b['p'] <=> $a['p']);

        $cumPos = 0; $cumNeg = 0; $maxKs = 0.0;
        foreach ($pairs as $row) {
            if ($row['y'] === 1) $cumPos++; else $cumNeg++;
            $ks = abs(($cumPos / $pos) - ($cumNeg / $neg));
            if ($ks > $maxKs) $maxKs = $ks;
        }
        return round($maxKs * 100.0, 1);
    }

    /**
     * Fit balanced L2-regularized Logistic Regression with log1p + Z-score scaling on a training split.
     */
    private static function fitLogisticRegression(
        array $trainSet,
        int $epochs,
        float $learningRate,
        float $l2Lambda,
        array $logFeatures
    ): array {
        $fCount = count(self::FEATURES);
        $mTrain = count($trainSet);
        $means  = array_fill(0, $fCount, 0.0);
        $stds   = array_fill(0, $fCount, 1.0);

        $rawTrain = [];
        $ytrain   = [];
        foreach ($trainSet as $row) {
            $vec = [];
            foreach (self::FEATURES as $j => $fname) {
                $val = self::transformFeatureValue($fname, (float)($row[$fname] ?? 0.0), $logFeatures);
                $vec[$j] = $val;
                $means[$j] += $val;
            }
            $rawTrain[] = $vec;
            $ytrain[]   = (int)$row['defaulted'];
        }
        for ($j = 0; $j < $fCount; $j++) {
            $means[$j] /= max(1, $mTrain);
        }

        $vars = array_fill(0, $fCount, 0.0);
        foreach ($rawTrain as $vec) {
            for ($j = 0; $j < $fCount; $j++) {
                $diff = $vec[$j] - $means[$j];
                $vars[$j] += $diff * $diff;
            }
        }
        for ($j = 0; $j < $fCount; $j++) {
            $std = sqrt($vars[$j] / max(1, $mTrain));
            $stds[$j] = $std > 1e-8 ? $std : 1.0;
        }

        $Xtrain = [];
        foreach ($rawTrain as $vec) {
            $x = [];
            for ($j = 0; $j < $fCount; $j++) {
                $x[$j] = ($vec[$j] - $means[$j]) / $stds[$j];
            }
            $Xtrain[] = $x;
        }

        // Balanced class weights so rare defaults are not overwhelmed by performing loans
        $posCount = max(1, array_sum($ytrain));
        $negCount = max(1, $mTrain - $posCount);
        $wPos = $mTrain / (2.0 * $posCount);
        $wNeg = $mTrain / (2.0 * $negCount);

        $weights = array_fill(0, $fCount, 0.0);
        $bias    = 0.0;

        for ($ep = 0; $ep < $epochs; $ep++) {
            $gradW = array_fill(0, $fCount, 0.0);
            $gradB = 0.0;

            for ($i = 0; $i < $mTrain; $i++) {
                $z = $bias;
                for ($j = 0; $j < $fCount; $j++) {
                    $z += $weights[$j] * $Xtrain[$i][$j];
                }
                $pred = self::sigmoid($z);
                $sw   = ($ytrain[$i] === 1) ? $wPos : $wNeg;
                $err  = ($pred - $ytrain[$i]) * $sw;
                $gradB += $err;
                for ($j = 0; $j < $fCount; $j++) {
                    $gradW[$j] += $err * $Xtrain[$i][$j];
                }
            }

            $bias -= $learningRate * ($gradB / $mTrain);
            for ($j = 0; $j < $fCount; $j++) {
                $weights[$j] -= $learningRate * (($gradW[$j] / $mTrain) + $l2Lambda * $weights[$j]);
            }
        }

        return [
            'means'   => $means,
            'stds'    => $stds,
            'weights' => $weights,
            'bias'    => $bias,
            'class_weights' => ['performing' => round($wNeg, 3), 'defaulted' => round($wPos, 3)],
        ];
    }

    private static function predictProbsForRows(array $rows, array $fit, array $logFeatures): array {
        $fCount = count(self::FEATURES);
        $probs  = [];
        foreach ($rows as $row) {
            $z = $fit['bias'];
            foreach (self::FEATURES as $j => $fname) {
                $val = self::transformFeatureValue($fname, (float)($row[$fname] ?? 0.0), $logFeatures);
                $z += $fit['weights'][$j] * (($val - $fit['means'][$j]) / $fit['stds'][$j]);
            }
            $probs[] = self::sigmoid($z);
        }
        return $probs;
    }

    /**
     * Train a balanced L2-regularized Logistic Regression model with log1p + Z-score scaling,
     * stratified 80/20 split, 5-fold stratified cross-validation, cost-sensitive threshold tuning,
     * and banking scorecard metrics (ROC-AUC, KS Statistic, Brier Score, Log-Loss, Precision/Recall/F1).
     */
    public static function trainCreditModel(int $epochs = 700, float $learningRate = 0.08, float $l2Lambda = 0.01): array {
        $records = self::loadTrainingData();
        $n = count($records);
        if ($n < 10) {
            throw new \RuntimeException("At least 10 training records are required to train the model (currently {$n}). Feed live DB data, upload a CSV, or seed benchmark data first.");
        }

        // Separate classes for deterministic stratified splitting (preserves default rate in train & val)
        $posRows = [];
        $negRows = [];
        foreach ($records as $r) {
            if ((int)($r['defaulted'] ?? 0) === 1) {
                $posRows[] = $r;
            } else {
                $negRows[] = $r;
            }
        }
        $positives = count($posRows);
        $negatives = count($negRows);
        if ($positives === 0 || $negatives === 0) {
            throw new \RuntimeException("Training dataset needs both performing (0) and defaulted (1) examples to learn risk patterns.");
        }

        $detSort = fn($a, $b) => strcmp(md5(json_encode($a)), md5(json_encode($b)));
        usort($posRows, $detSort);
        usort($negRows, $detSort);

        if ($n >= 20 && $positives >= 2 && $negatives >= 2) {
            $posSplit = max(1, min($positives - 1, (int)floor($positives * 0.8)));
            $negSplit = max(1, min($negatives - 1, (int)floor($negatives * 0.8)));
            $trainSet = array_merge(array_slice($posRows, 0, $posSplit), array_slice($negRows, 0, $negSplit));
            $valSet   = array_merge(array_slice($posRows, $posSplit), array_slice($negRows, $negSplit));
        } else {
            $trainSet = array_merge($posRows, $negRows);
            $valSet   = $trainSet;
        }
        usort($trainSet, $detSort);
        usort($valSet, $detSort);

        $logFeatures = self::LOG_FEATURES;
        $fit = self::fitLogisticRegression($trainSet, $epochs, $learningRate, $l2Lambda, $logFeatures);

        $valProbs  = self::predictProbsForRows($valSet, $fit, $logFeatures);
        $valLabels = array_map(fn($r) => (int)$r['defaulted'], $valSet);

        // Threshold tuning: optimize F1 across [0.25 .. 0.75] (step 0.05) on validation set
        $bestThresh = 0.50;
        $bestF1 = -1.0;
        for ($tInt = 25; $tInt <= 75; $tInt += 5) {
            $th = $tInt / 100.0;
            $tpT = 0; $fpT = 0; $fnT = 0;
            foreach ($valProbs as $idx => $p) {
                $pred = $p >= $th ? 1 : 0;
                $act  = $valLabels[$idx];
                if ($pred === 1 && $act === 1) $tpT++;
                elseif ($pred === 1 && $act === 0) $fpT++;
                elseif ($pred === 0 && $act === 1) $fnT++;
            }
            $prT = ($tpT + $fpT) > 0 ? ($tpT / ($tpT + $fpT)) : 0.0;
            $rcT = ($tpT + $fnT) > 0 ? ($tpT / ($tpT + $fnT)) : 0.0;
            $f1T = ($prT + $rcT) > 0 ? (2.0 * $prT * $rcT) / ($prT + $rcT) : 0.0;
            if ($f1T > $bestF1 || (abs($f1T - $bestF1) < 1e-9 && abs($th - 0.50) < abs($bestThresh - 0.50))) {
                $bestF1 = $f1T;
                $bestThresh = $th;
            }
        }

        // Confusion matrix + calibration scores at optimal threshold
        $tp = 0; $fp = 0; $tn = 0; $fn = 0;
        $brierSum = 0.0;
        $logLossSum = 0.0;
        foreach ($valProbs as $idx => $p) {
            $actual    = $valLabels[$idx];
            $predClass = $p >= $bestThresh ? 1 : 0;
            if ($predClass === 1 && $actual === 1) $tp++;
            elseif ($predClass === 1 && $actual === 0) $fp++;
            elseif ($predClass === 0 && $actual === 0) $tn++;
            else $fn++;

            $brierSum += ($p - $actual) ** 2;
            $pClip = max(1e-7, min(1.0 - 1e-7, $p));
            $logLossSum += -($actual * log($pClip) + (1 - $actual) * log(1.0 - $pClip));
        }

        $valTotal   = max(1, count($valLabels));
        $accuracy   = round((($tp + $tn) / $valTotal) * 100, 1);
        $precision  = ($tp + $fp) > 0 ? round(($tp / ($tp + $fp)) * 100, 1) : 0.0;
        $recall     = ($tp + $fn) > 0 ? round(($tp / ($tp + $fn)) * 100, 1) : 0.0;
        $f1         = ($precision + $recall) > 0 ? round((2 * $precision * $recall) / ($precision + $recall), 1) : 0.0;
        $rocAuc     = self::computeRocAuc($valProbs, $valLabels);
        $ksStat     = self::computeKsStatistic($valProbs, $valLabels);
        $brierScore = round($brierSum / $valTotal, 4);
        $logLoss    = round($logLossSum / $valTotal, 4);

        // 5-Fold Stratified Cross-Validation (when enough samples exist)
        $cvSummary = null;
        $kFolds = ($positives >= 5 && $negatives >= 5 && $n >= 25) ? 5 : (($positives >= 3 && $negatives >= 3 && $n >= 15) ? 3 : 0);
        if ($kFolds >= 3) {
            $folds = array_fill(0, $kFolds, []);
            foreach ($posRows as $i => $row) { $folds[$i % $kFolds][] = $row; }
            foreach ($negRows as $i => $row) { $folds[$i % $kFolds][] = $row; }

            $cvAucs = [];
            $cvF1s  = [];
            for ($f = 0; $f < $kFolds; $f++) {
                $fVal = $folds[$f];
                $fTrain = [];
                for ($g = 0; $g < $kFolds; $g++) {
                    if ($g !== $f) {
                        $fTrain = array_merge($fTrain, $folds[$g]);
                    }
                }
                $fFit   = self::fitLogisticRegression($fTrain, 400, $learningRate, $l2Lambda, $logFeatures);
                $fProbs = self::predictProbsForRows($fVal, $fFit, $logFeatures);
                $fLabs  = array_map(fn($r) => (int)$r['defaulted'], $fVal);
                $fAuc   = self::computeRocAuc($fProbs, $fLabs);
                if ($fAuc !== null) $cvAucs[] = $fAuc;

                $ftp = 0; $ffp = 0; $ffn = 0;
                foreach ($fProbs as $idx => $p) {
                    $pr = $p >= $bestThresh ? 1 : 0;
                    $ac = $fLabs[$idx];
                    if ($pr === 1 && $ac === 1) $ftp++;
                    elseif ($pr === 1 && $ac === 0) $ffp++;
                    elseif ($pr === 0 && $ac === 1) $ffn++;
                }
                $fpr = ($ftp + $ffp) > 0 ? $ftp / ($ftp + $ffp) : 0.0;
                $frc = ($ftp + $ffn) > 0 ? $ftp / ($ftp + $ffn) : 0.0;
                $cvF1s[] = ($fpr + $frc) > 0 ? round(((2 * $fpr * $frc) / ($fpr + $frc)) * 100, 1) : 0.0;
            }
            $cvSummary = [
                'folds'    => $kFolds,
                'mean_auc' => !empty($cvAucs) ? round(array_sum($cvAucs) / count($cvAucs), 1) : null,
                'mean_f1'  => !empty($cvF1s)  ? round(array_sum($cvF1s) / count($cvF1s), 1) : 0.0,
            ];
        }

        $weights = $fit['weights'];
        $means   = $fit['means'];
        $stds    = $fit['stds'];
        $bias    = $fit['bias'];

        $featureWeights = [];
        $importance = [];
        $weightSum = array_sum(array_map('abs', $weights)) ?: 1.0;
        foreach (self::FEATURES as $j => $fname) {
            $featureWeights[$fname] = round($weights[$j], 5);
            $importance[$fname] = round((abs($weights[$j]) / $weightSum) * 100, 1);
        }
        arsort($importance);

        $existingModel = self::loadModel();
        $history = $existingModel['history'] ?? [];
        $history[] = [
            'trained_at' => date('Y-m-d H:i:s'),
            'samples'    => $n,
            'accuracy'   => $accuracy,
            'f1_score'   => $f1,
            'roc_auc'    => $rocAuc,
            'engine'     => 'PHP Balanced LogisticRegression (L2 + log1p)',
        ];
        $history = array_slice($history, -10);

        $model = [
            'engine'             => 'PHP Balanced LogisticRegression (L2 + log1p)',
            'trained_at'         => date('Y-m-d H:i:s'),
            'samples_total'      => $n,
            'samples_train'      => count($trainSet),
            'samples_val'        => count($valSet),
            'class_balance'      => ['performing' => $negatives, 'defaulted' => $positives],
            'class_weights'      => $fit['class_weights'],
            'decision_threshold' => $bestThresh,
            'features'           => self::FEATURES,
            'log_features'       => $logFeatures,
            'means'              => array_combine(self::FEATURES, array_map(fn($v) => round($v, 5), $means)),
            'stds'               => array_combine(self::FEATURES, array_map(fn($v) => round($v, 5), $stds)),
            'weights'            => $featureWeights,
            'bias'               => round($bias, 5),
            'feature_importance' => $importance,
            'metrics'            => [
                'accuracy'         => $accuracy,
                'precision'        => $precision,
                'recall'           => $recall,
                'f1_score'         => $f1,
                'roc_auc'          => $rocAuc,
                'ks_statistic'     => $ksStat,
                'brier_score'      => $brierScore,
                'log_loss'         => $logLoss,
                'threshold'        => $bestThresh,
                'cv'               => $cvSummary,
                'confusion_matrix' => ['tp' => $tp, 'fp' => $fp, 'tn' => $tn, 'fn' => $fn],
            ],
            'history'            => $history,
        ];

        file_put_contents(self::modelPath(), json_encode($model, JSON_PRETTY_PRINT));
        Audit::log(
            'AI Model Trained',
            "Trained balanced L2 credit risk model on {$n} samples (ROC-AUC: " . ($rocAuc ?? 'N/A') . "%, KS: {$ksStat}%, F1: {$f1}%, Threshold: {$bestThresh})."
        );

        return $model;
    }

    // ──────────────────────────────────────────────────────────────────────────
    // 3. EXPLAINABLE RISK INFERENCE & CLIENT CREDIT SCORING
    // ──────────────────────────────────────────────────────────────────────────

    public static function predictFromFeatures(array $feat): array {
        $model = self::loadModel();

        $contributions = [];
        $threshold = 0.50;
        if ($model && !empty($model['weights'])) {
            $logFeatures = is_array($model['log_features'] ?? null) ? $model['log_features'] : [];
            $threshold = (float)($model['decision_threshold'] ?? $model['metrics']['threshold'] ?? 0.50);
            $z = (float)$model['bias'];
            foreach (self::FEATURES as $fname) {
                $mean = (float)($model['means'][$fname] ?? 0.0);
                $std  = (float)($model['stds'][$fname] ?? 1.0);
                if ($std <= 1e-8) $std = 1.0;
                $w    = (float)($model['weights'][$fname] ?? 0.0);
                $val  = self::transformFeatureValue($fname, (float)($feat[$fname] ?? 0.0), $logFeatures);
                $c    = $w * (($val - $mean) / $std);
                $z   += $c;
                $contributions[$fname] = round($c, 3);
            }
            $defaultProb = self::sigmoid($z);
            $source = $model['engine'] ?? 'Trained ML Model';
        } else {
            // Transparent baseline heuristic until the first model is trained
            $dti      = (float)($feat['debt_to_income'] ?? 0.5);
            $savRatio = (float)($feat['savings_to_loan'] ?? 0.0);
            $kyc      = (float)($feat['kyc_verified'] ?? 0.0);
            $late     = (float)($feat['past_late_ratio'] ?? 0.0);

            $contributions = [
                'debt_to_income'  => round(1.8 * ($dti - 0.35), 3),
                'savings_to_loan' => round(-1.4 * min(1.5, $savRatio), 3),
                'kyc_verified'    => round(-0.7 * $kyc, 3),
                'past_late_ratio' => round(2.8 * $late, 3),
            ];
            $z = -0.8 + array_sum($contributions);
            $defaultProb = self::sigmoid($z);
            $source = 'Baseline Heuristic (Train ML model to calibrate)';
        }

        $defaultPct  = round($defaultProb * 100, 1);
        // Map default probability [0..1] to standard 300–850 credit score scale
        $creditScore = (int)round(max(300, min(850, 850 - ($defaultProb * 550))));

        $highCutoff = round($threshold * 100, 1);
        $lowCutoff  = round(min(25.0, $highCutoff * 0.5), 1);
        if ($defaultPct < $lowCutoff) {
            $riskRating = 'Low';
            $decision   = 'Approve Recommended';
        } elseif ($defaultPct < $highCutoff) {
            $riskRating = 'Medium';
            $decision   = 'Review / Collateral Advised';
        } else {
            $riskRating = 'High';
            $decision   = 'High Default Risk — Caution';
        }

        // Top 3 explainable drivers sorted by absolute contribution
        $sorted = $contributions;
        uasort($sorted, fn($a, $b) => abs($b) <=> abs($a));
        $drivers = [];
        $labels = [
            'monthly_income'  => 'Monthly Income',
            'loan_amount'     => 'Loan Size',
            'debt_to_income'  => 'Debt-to-Income Ratio',
            'savings_balance' => 'Savings Balance',
            'savings_to_loan' => 'Savings-to-Loan Coverage',
            'term_months'     => 'Loan Term Length',
            'kyc_verified'    => 'KYC Verification Status',
            'past_late_ratio' => 'Historical Late Payment Ratio',
        ];
        foreach (array_slice($sorted, 0, 4, true) as $k => $v) {
            $drivers[] = [
                'feature'   => $labels[$k] ?? $k,
                'impact'    => $v > 0 ? 'Increases Risk' : 'Reduces Risk',
                'magnitude' => abs($v),
            ];
        }

        return [
            'default_probability' => $defaultPct,
            'credit_score'        => $creditScore,
            'risk_rating'         => $riskRating,
            'decision'            => $decision,
            'model_source'        => $source,
            'drivers'             => $drivers,
        ];
    }

    public static function predictLoanRisk(int $loanId): ?array {
        $db = Database::getInstance();
        $stmt = $db->prepare(
            "SELECT l.*, c.monthly_income, c.kyc_status,
                    COALESCE((SELECT SUM(sa.balance) FROM savings_accounts sa WHERE sa.client_id = c.id), 0) as savings_balance,
                    (SELECT COUNT(*) FROM repayments r JOIN loans l2 ON r.loan_id = l2.id WHERE l2.client_id = c.id AND l2.id <> l.id) as total_reps,
                    (SELECT COUNT(*) FROM repayments r JOIN loans l2 ON r.loan_id = l2.id WHERE l2.client_id = c.id AND l2.id <> l.id AND (r.status IN ('Late','Defaulted') OR r.days_overdue > 0)) as late_reps
             FROM loans l
             JOIN clients c ON l.client_id = c.id
             WHERE l.id = ?"
        );
        $stmt->execute([$loanId]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }

        $income   = max(0.0, (float)($row['monthly_income'] ?? 0));
        $loanAmt  = max(1.0, (float)$row['amount']);
        $term     = max(1, (int)$row['term_months']);
        $savings  = max(0.0, (float)$row['savings_balance']);
        $totReps  = (int)$row['total_reps'];
        $lateReps = (int)$row['late_reps'];

        $features = [
            'monthly_income'  => $income,
            'loan_amount'     => $loanAmt,
            'debt_to_income'  => $income > 0 ? round($loanAmt / ($income * $term), 4) : 2.0,
            'savings_balance' => $savings,
            'savings_to_loan' => round($savings / $loanAmt, 4),
            'term_months'     => (float)$term,
            'kyc_verified'    => ($row['kyc_status'] === 'Verified') ? 1.0 : 0.0,
            'past_late_ratio' => $totReps > 0 ? round($lateReps / $totReps, 4) : 0.0,
        ];

        $result = self::predictFromFeatures($features);
        $result['recommended_max_loan'] = LoanService::calculateMaxLoanAmount($income, (float)$row['interest_rate'], $term);
        return $result;
    }

    /**
     * Recalculate & persist AI credit_score and risk_rating for every client in `clients`.
     */
    public static function scoreAllClients(): array {
        $db = Database::getInstance();
        $clients = $db->query(
            "SELECT c.id, c.first_name, c.last_name, COALESCE(c.monthly_income, 0) as monthly_income, c.kyc_status,
                    COALESCE((SELECT SUM(sa.balance) FROM savings_accounts sa WHERE sa.client_id = c.id), 0) as savings_balance,
                    COALESCE((SELECT AVG(l.amount) FROM loans l WHERE l.client_id = c.id), 100000) as avg_loan,
                    COALESCE((SELECT AVG(l.term_months) FROM loans l WHERE l.client_id = c.id), 12) as avg_term,
                    (SELECT COUNT(*) FROM repayments r JOIN loans l ON r.loan_id = l.id WHERE l.client_id = c.id) as total_reps,
                    (SELECT COUNT(*) FROM repayments r JOIN loans l ON r.loan_id = l.id WHERE l.client_id = c.id AND (r.status IN ('Late','Defaulted') OR r.days_overdue > 0)) as late_reps
             FROM clients c"
        )->fetchAll();

        $updateStmt = $db->prepare("UPDATE clients SET credit_score = ?, risk_rating = ? WHERE id = ?");
        $scored = [];

        foreach ($clients as $c) {
            $income  = max(0.0, (float)$c['monthly_income']);
            $loanAmt = max(1.0, (float)$c['avg_loan']);
            $term    = max(1.0, (float)$c['avg_term']);
            $savings = max(0.0, (float)$c['savings_balance']);
            $tot     = (int)$c['total_reps'];
            $late    = (int)$c['late_reps'];

            $pred = self::predictFromFeatures([
                'monthly_income'  => $income,
                'loan_amount'     => $loanAmt,
                'debt_to_income'  => $income > 0 ? round($loanAmt / ($income * $term), 4) : 1.5,
                'savings_balance' => $savings,
                'savings_to_loan' => round($savings / $loanAmt, 4),
                'term_months'     => $term,
                'kyc_verified'    => ($c['kyc_status'] === 'Verified') ? 1.0 : 0.0,
                'past_late_ratio' => $tot > 0 ? round($late / $tot, 4) : 0.0,
            ]);

            $updateStmt->execute([$pred['credit_score'], $pred['risk_rating'], $c['id']]);
            $scored[] = array_merge($pred, [
                'client_id' => $c['id'],
                'name'      => $c['first_name'] . ' ' . $c['last_name'],
            ]);
        }

        Audit::log('AI Client Scoring', 'Recalculated AI credit scores and risk ratings for ' . count($scored) . ' clients.');
        return $scored;
    }

    /**
     * Population Stability Index (PSI) data-drift monitor comparing live portfolio features
     * against the training dataset distribution (standard banking model-monitoring metric).
     * PSI < 0.10 = Stable | 0.10-0.25 = Moderate Shift | > 0.25 = Significant Drift (retrain!)
     */
    public static function computeDataDrift(): array {
        $trainData = self::loadTrainingData();
        if (count($trainData) < 20) {
            return ['ready' => false, 'status' => 'Insufficient Data', 'psi' => null, 'features' => [], 'message' => 'Feed at least 20 training records to activate PSI drift monitoring.'];
        }

        $db = Database::getInstance();
        $liveLoans = $db->query(
            "SELECT l.amount as loan_amount, l.term_months, COALESCE(c.monthly_income, 0) as monthly_income
             FROM loans l
             JOIN clients c ON l.client_id = c.id
             ORDER BY l.created_at DESC LIMIT 200"
        )->fetchAll();

        if (count($liveLoans) < 5) {
            return ['ready' => false, 'status' => 'Waiting for Live Loans', 'psi' => null, 'features' => [], 'message' => 'At least 5 live loans are needed to measure distribution drift against training data.'];
        }

        $liveRows = [];
        foreach ($liveLoans as $l) {
            $inc = max(0.0, (float)$l['monthly_income']);
            $amt = max(1.0, (float)$l['loan_amount']);
            $trm = max(1, (int)$l['term_months']);
            $liveRows[] = [
                'loan_amount'    => $amt,
                'debt_to_income' => $inc > 0 ? round($amt / ($inc * $trm), 4) : 2.0,
            ];
        }

        $calcPsi = function(array $expected, array $actual, int $bins = 5): float {
            sort($expected);
            $nExp = count($expected);
            $nAct = count($actual);
            if ($nExp < $bins || $nAct === 0) return 0.0;

            $edges = [-INF];
            for ($b = 1; $b < $bins; $b++) {
                $edges[] = $expected[(int)floor(($b * $nExp) / $bins)];
            }
            $edges[] = INF;

            $psi = 0.0;
            for ($b = 0; $b < $bins; $b++) {
                $lo = $edges[$b];
                $hi = $edges[$b + 1];
                $eCnt = 0; $aCnt = 0;
                foreach ($expected as $v) { if ($v >= $lo && $v < $hi) $eCnt++; }
                foreach ($actual as $v)   { if ($v >= $lo && $v < $hi) $aCnt++; }
                $ePct = max(0.0001, $eCnt / $nExp);
                $aPct = max(0.0001, $aCnt / $nAct);
                $psi += ($aPct - $ePct) * log($aPct / $ePct);
            }
            return round($psi, 4);
        };

        $featurePsi = [];
        foreach (['loan_amount' => 'Loan Amount', 'debt_to_income' => 'Debt-to-Income'] as $key => $label) {
            $expVals = array_map(fn($r) => (float)($r[$key] ?? 0.0), $trainData);
            $actVals = array_map(fn($r) => (float)($r[$key] ?? 0.0), $liveRows);
            $val = $calcPsi($expVals, $actVals, 5);
            $featurePsi[$label] = $val;
        }

        $maxPsi = max($featurePsi);
        if ($maxPsi < 0.10) {
            $status = 'Stable';
            $msg = 'Live borrower distributions match the training baseline cleanly (PSI < 0.10).';
        } elseif ($maxPsi < 0.25) {
            $status = 'Moderate Shift';
            $msg = 'Moderate portfolio shift detected (0.10 <= PSI < 0.25). Consider feeding recent DB loans and retraining soon.';
        } else {
            $status = 'Significant Drift';
            $msg = 'Significant data drift detected (PSI >= 0.25). Retrain the credit risk model on recent live loans.';
        }

        return [
            'ready'        => true,
            'status'       => $status,
            'psi'          => $maxPsi,
            'live_samples' => count($liveRows),
            'features'     => $featurePsi,
            'message'      => $msg,
        ];
    }

    // ──────────────────────────────────────────────────────────────────────────
    // 4. STATISTICAL ANOMALY & FRAUD DETECTION (Z-SCORE + RULE GUARD)
    // ──────────────────────────────────────────────────────────────────────────

    public static function detectAnomalies(): array {
        $db = Database::getInstance();
        $alerts = [];

        // A. Savings transaction outliers using Robust Modified Z-Score (Median + MAD, immune to masking effect)
        $savTxns = $db->query(
            "SELECT st.*, sa.account_number, c.first_name, c.last_name
             FROM savings_transactions st
             JOIN savings_accounts sa ON st.account_id = sa.id
             JOIN clients c ON sa.client_id = c.id
             ORDER BY st.created_at DESC LIMIT 200"
        )->fetchAll();

        if (!empty($savTxns)) {
            $amounts = array_map(fn($r) => (float)$r['amount'], $savTxns);
            $sorted  = $amounts;
            sort($sorted);
            $cnt = count($sorted);
            $median = ($cnt % 2 === 0)
                ? ($sorted[(int)($cnt / 2) - 1] + $sorted[(int)($cnt / 2)]) / 2.0
                : $sorted[(int)floor($cnt / 2)];
            $absDevs = array_map(fn($v) => abs($v - $median), $sorted);
            sort($absDevs);
            $mad = ($cnt % 2 === 0)
                ? ($absDevs[(int)($cnt / 2) - 1] + $absDevs[(int)($cnt / 2)]) / 2.0
                : $absDevs[(int)floor($cnt / 2)];

            foreach ($savTxns as $t) {
                $amt  = (float)$t['amount'];
                $modZ = $mad > 1.0 ? (0.6745 * ($amt - $median)) / $mad : 0.0;
                if ($modZ >= 3.5 || $amt >= 5000000) {
                    $alerts[] = [
                        'severity'    => ($modZ >= 5.0 || $amt >= 5000000) ? 'High' : 'Medium',
                        'category'    => 'Savings Outlier (MAD)',
                        'reference'   => $t['account_number'],
                        'client'      => $t['first_name'] . ' ' . $t['last_name'],
                        'amount'      => $amt,
                        'z_score'     => round($modZ, 2),
                        'description' => "Unusually large {$t['transaction_type']} of TZS " . number_format($amt, 2) . ($modZ >= 3.5 ? " (Modified Z-score: " . round($modZ, 2) . ", median: TZS " . number_format($median, 0) . ")" : " (exceeds TZS 5M threshold)"),
                        'detected_at' => $t['created_at'],
                    ];
                }

                // After-hours high-value withdrawal check (22:00 - 05:59)
                $hour = (int)date('G', strtotime((string)$t['created_at']));
                if ($t['transaction_type'] === 'Withdrawal' && ($hour >= 22 || $hour < 6) && $amt >= 100000) {
                    $alerts[] = [
                        'severity'    => 'Medium',
                        'category'    => 'After-Hours Withdrawal',
                        'reference'   => $t['account_number'],
                        'client'      => $t['first_name'] . ' ' . $t['last_name'],
                        'amount'      => $amt,
                        'z_score'     => null,
                        'description' => "Withdrawal of TZS " . number_format($amt, 2) . " posted outside branch hours (" . date('H:i', strtotime((string)$t['created_at'])) . ").",
                        'detected_at' => $t['created_at'],
                    ];
                }
            }

            // Rapid withdrawal velocity (possible split-structuring: >= 3 withdrawals in 24h on one account)
            $velocityRows = $db->query(
                "SELECT sa.account_number, c.first_name, c.last_name,
                        COUNT(*) as wd_count, SUM(st.amount) as wd_total, MAX(st.created_at) as latest_at
                 FROM savings_transactions st
                 JOIN savings_accounts sa ON st.account_id = sa.id
                 JOIN clients c ON sa.client_id = c.id
                 WHERE st.transaction_type = 'Withdrawal'
                   AND st.created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
                 GROUP BY st.account_id
                 HAVING wd_count >= 3"
            )->fetchAll();
            foreach ($velocityRows as $vr) {
                $alerts[] = [
                    'severity'    => 'High',
                    'category'    => 'Withdrawal Velocity',
                    'reference'   => $vr['account_number'],
                    'client'      => $vr['first_name'] . ' ' . $vr['last_name'],
                    'amount'      => (float)$vr['wd_total'],
                    'z_score'     => null,
                    'description' => "{$vr['wd_count']} withdrawals totaling TZS " . number_format((float)$vr['wd_total'], 2) . " within 24 hours — check for split-structuring.",
                    'detected_at' => $vr['latest_at'],
                ];
            }
        }

        // A2. Teller reversal spike detection (>= 2 payment reversals by one staff member within 7 days)
        if (self::hasColumn($db, 'payment_transactions', 'is_reversed')) {
            $revRows = $db->query(
                "SELECT u.name as staff_name, COUNT(*) as rev_count, SUM(pt.amount) as rev_total, MAX(pt.payment_date) as latest_at
                 FROM payment_transactions pt
                 LEFT JOIN users u ON pt.reversed_by = u.id
                 WHERE pt.is_reversed = 1
                   AND pt.payment_date >= DATE_SUB(NOW(), INTERVAL 7 DAY)
                 GROUP BY pt.reversed_by
                 HAVING rev_count >= 2"
            )->fetchAll();
            foreach ($revRows as $rr) {
                $alerts[] = [
                    'severity'    => 'High',
                    'category'    => 'Teller Reversal Spike',
                    'reference'   => 'GL-REV',
                    'client'      => $rr['staff_name'] ?: 'Staff User',
                    'amount'      => (float)$rr['rev_total'],
                    'z_score'     => null,
                    'description' => "{$rr['rev_count']} payment reversals (TZS " . number_format((float)$rr['rev_total'], 2) . ") in the past 7 days — internal audit review recommended.",
                    'detected_at' => $rr['latest_at'],
                ];
            }
        }

        // B. Loan-to-income outliers & KYC-unverified high-value loans
        $loans = $db->query(
            "SELECT l.*, c.first_name, c.last_name, COALESCE(c.monthly_income, 0) as monthly_income, c.kyc_status
             FROM loans l
             JOIN clients c ON l.client_id = c.id
             WHERE l.status IN ('Requested', 'Appraised', 'Approved', 'Disbursed', 'Defaulted')
             ORDER BY l.created_at DESC LIMIT 200"
        )->fetchAll();

        foreach ($loans as $l) {
            $amt    = (float)$l['amount'];
            $income = (float)$l['monthly_income'];
            $term   = max(1, (int)$l['term_months']);

            if ($income > 0 && $amt > ($income * $term * 0.8)) {
                $alerts[] = [
                    'severity'    => 'High',
                    'category'    => 'Affordability Breach',
                    'reference'   => $l['loan_number'],
                    'client'      => $l['first_name'] . ' ' . $l['last_name'],
                    'amount'      => $amt,
                    'z_score'     => null,
                    'description' => "Loan principal exceeds 80% of client's entire term income (Income: TZS " . number_format($income, 0) . "/mo).",
                    'detected_at' => $l['created_at'],
                ];
            }
            if ($l['kyc_status'] !== 'Verified' && $amt >= 500000) {
                $alerts[] = [
                    'severity'    => 'Medium',
                    'category'    => 'Unverified KYC Exposure',
                    'reference'   => $l['loan_number'],
                    'client'      => $l['first_name'] . ' ' . $l['last_name'],
                    'amount'      => $amt,
                    'z_score'     => null,
                    'description' => "Active/requested loan >= TZS 500,000 for client with KYC status '{$l['kyc_status']}'.",
                    'detected_at' => $l['created_at'],
                ];
            }
        }

        // C. Corrupted/anomalous repayment records or high-overdue spikes
        $severeOverdue = $db->query(
            "SELECT r.*, l.loan_number, c.first_name, c.last_name
             FROM repayments r
             JOIN loans l ON r.loan_id = l.id
             JOIN clients c ON l.client_id = c.id
             WHERE l.status IN ('Disbursed', 'Defaulted') AND r.days_overdue >= 30
             ORDER BY r.days_overdue DESC LIMIT 20"
        )->fetchAll();

        foreach ($severeOverdue as $r) {
            $alerts[] = [
                'severity'    => 'High',
                'category'    => 'Severe Delinquency',
                'reference'   => $r['loan_number'],
                'client'      => $r['first_name'] . ' ' . $r['last_name'],
                'amount'      => (float)$r['amount_due'] - (float)$r['amount_paid'],
                'z_score'     => null,
                'description' => "Installment #{$r['installment_number']} is {$r['days_overdue']} days overdue — default risk critical.",
                'detected_at' => $r['due_date'],
            ];
        }

        return $alerts;
    }

    // ──────────────────────────────────────────────────────────────────────────
    // 5. SMART AUTOMATED & ANOMALY-TRIGGERED DATABASE BACKUPS
    // ──────────────────────────────────────────────────────────────────────────

    public static function getBackupManifest(): array {
        $path = self::backupManifestPath();
        if (!is_file($path)) {
            return [];
        }
        $decoded = json_decode((string)file_get_contents($path), true);
        return is_array($decoded) ? $decoded : [];
    }

    public static function getBackupHealth(): array {
        $backupDir = __DIR__ . '/../../backups';
        $files = is_dir($backupDir) ? (glob($backupDir . '/backup_*.sql') ?: []) : [];
        $latestTime = null;
        $latestFile = null;
        $totalSize = 0;

        foreach ($files as $f) {
            $mtime = filemtime($f);
            $totalSize += filesize($f);
            if ($latestTime === null || $mtime > $latestTime) {
                $latestTime = $mtime;
                $latestFile = basename($f);
            }
        }

        $hoursSince = $latestTime ? round((time() - $latestTime) / 3600, 1) : null;
        $anomalies  = self::detectAnomalies();
        $highRiskAnomalies = count(array_filter($anomalies, fn($a) => $a['severity'] === 'High'));

        $status = 'Healthy';
        $recommendation = 'Backup coverage is up to date.';
        if ($latestTime === null) {
            $status = 'Critical';
            $recommendation = 'No backup files exist yet. Run an immediate smart backup.';
        } elseif ($hoursSince > 24) {
            $status = 'Warning';
            $recommendation = "Last backup is {$hoursSince} hours old (>24h policy). Schedule or run a smart backup now.";
        }
        if ($highRiskAnomalies > 0) {
            $status = ($status === 'Critical') ? 'Critical' : 'Attention';
            $recommendation = "{$highRiskAnomalies} high-severity financial anomaly alert(s) detected. Recommend capturing a verified snapshot backup immediately.";
        }

        return [
            'status'              => $status,
            'recommendation'      => $recommendation,
            'backup_enabled'      => Settings::getBool('backup_enabled', true),
            'backup_count'        => count($files),
            'total_size_kb'       => round($totalSize / 1024, 2),
            'latest_file'         => $latestFile,
            'latest_at'           => $latestTime ? date('Y-m-d H:i:s', $latestTime) : 'Never',
            'hours_since_backup'  => $hoursSince,
            'high_risk_anomalies' => $highRiskAnomalies,
            'manifest'            => array_slice(array_reverse(self::getBackupManifest()), 0, 10),
        ];
    }

    /**
     * Execute a verified SQL backup with SHA-256 checksum, table row counts, and automatic retention pruning.
     */
    public static function runSmartBackup(string $reason = 'Manual AI Smart Backup', int $keepLast = 10): array {
        $db = Database::getInstance();
        $backupDir = __DIR__ . '/../../backups';
        if (!is_dir($backupDir)) {
            mkdir($backupDir, 0750, true);
        }

        $config = require __DIR__ . '/../../config/database.php';

        $tables = [];
        $res = $db->query("SHOW TABLES");
        while ($row = $res->fetch(PDO::FETCH_NUM)) {
            $tables[] = $row[0];
        }

        $totalRows = 0;
        $sqlContent = "-- MMS AI-Verified Smart Database Backup\n";
        $sqlContent .= "-- Reason: {$reason}\n";
        $sqlContent .= "-- Generated on: " . date('Y-m-d H:i:s') . "\n";
        $sqlContent .= "-- Database: " . $config['db_name'] . "\n\n";
        $sqlContent .= "SET FOREIGN_KEY_CHECKS=0;\n\n";

        foreach ($tables as $table) {
            $sqlContent .= "DROP TABLE IF EXISTS `{$table}`;\n";
            $createRow = $db->query("SHOW CREATE TABLE `{$table}`")->fetch(PDO::FETCH_NUM);
            $sqlContent .= $createRow[1] . ";\n\n";

            $stmt = $db->query("SELECT * FROM `{$table}`");
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $totalRows++;
                $vals = [];
                foreach ($row as $val) {
                    $vals[] = ($val === null) ? "NULL" : $db->quote((string)$val);
                }
                $sqlContent .= "INSERT INTO `{$table}` VALUES(" . implode(',', $vals) . ");\n";
            }
            $sqlContent .= "\n";
        }
        $sqlContent .= "SET FOREIGN_KEY_CHECKS=1;\n";

        $filename = 'backup_' . date('Y-m-d_H-i-s') . '_ai_' . bin2hex(random_bytes(4)) . '.sql';
        $filePath = $backupDir . '/' . $filename;
        file_put_contents($filePath, $sqlContent);

        $sha256 = hash_file('sha256', $filePath);
        $sizeKb = round(filesize($filePath) / 1024, 2);

        // Enforce retention policy (prune oldest backup_*.sql beyond $keepLast)
        $pruned = 0;
        $allBackups = glob($backupDir . '/backup_*.sql') ?: [];
        usort($allBackups, fn($a, $b) => filemtime($b) <=> filemtime($a));
        if (count($allBackups) > $keepLast) {
            foreach (array_slice($allBackups, $keepLast) as $oldFile) {
                if (@unlink($oldFile)) {
                    $pruned++;
                }
            }
        }

        $entry = [
            'filename'   => $filename,
            'created_at' => date('Y-m-d H:i:s'),
            'reason'     => $reason,
            'tables'     => count($tables),
            'total_rows' => $totalRows,
            'size_kb'    => $sizeKb,
            'sha256'     => $sha256,
            'pruned'     => $pruned,
        ];

        $manifest = self::getBackupManifest();
        $manifest[] = $entry;
        $manifest = array_slice($manifest, -50);
        file_put_contents(self::backupManifestPath(), json_encode($manifest, JSON_PRETTY_PRINT));

        Audit::log('AI Smart Backup Created', "File: {$filename} | Rows: {$totalRows} | Reason: {$reason} | SHA256: " . substr($sha256, 0, 12));

        return $entry;
    }

    /**
     * Re-compute SHA-256 hash of a backup file on disk and verify against the stored manifest.
     */
    public static function verifyBackupIntegrity(string $filename): array {
        $filename = basename($filename);
        if (!preg_match('/^backup_[0-9A-Za-z_\-]+\.sql$/', $filename)) {
            return ['valid' => false, 'message' => 'Invalid backup filename.'];
        }
        $filePath = __DIR__ . '/../../backups/' . $filename;
        if (!is_file($filePath)) {
            return ['valid' => false, 'message' => "Backup file '{$filename}' not found on disk (may have been pruned or deleted)."];
        }

        $actualHash = hash_file('sha256', $filePath);
        $manifest   = self::getBackupManifest();
        $expected   = null;
        foreach ($manifest as $entry) {
            if (($entry['filename'] ?? '') === $filename) {
                $expected = $entry['sha256'] ?? null;
                break;
            }
        }

        if (!$expected) {
            return ['valid' => false, 'message' => "No manifest checksum recorded for '{$filename}'. Current SHA-256: " . substr($actualHash, 0, 16) . '…'];
        }

        $match = hash_equals($expected, $actualHash);
        Audit::log('Backup Integrity Check', "Verified {$filename}: " . ($match ? 'MATCH' : 'MISMATCH'));

        return [
            'valid'   => $match,
            'message' => $match
                ? "Integrity verified: '{$filename}' matches recorded SHA-256 (" . substr($actualHash, 0, 16) . "…)."
                : "WARNING: Checksum mismatch for '{$filename}'! File may have been modified or corrupted.",
        ];
    }

    // ──────────────────────────────────────────────────────────────────────────
    // 6. PORTFOLIO FORECASTING (HOLT DAMPED SMOOTHING + CI) & K-MEANS++ CLUSTERING
    // ──────────────────────────────────────────────────────────────────────────

    public static function forecastPortfolio(int $horizonMonths = 6): array {
        $db = Database::getInstance();

        $disbRows = $db->query(
            "SELECT DATE_FORMAT(disbursement_date, '%Y-%m') as ym, COALESCE(SUM(amount), 0) as total
             FROM loans
             WHERE disbursement_date IS NOT NULL AND status IN ('Disbursed', 'Paid', 'Defaulted', 'Written Off')
             GROUP BY ym ORDER BY ym ASC"
        )->fetchAll(\PDO::FETCH_KEY_PAIR);

        $revFilter = self::hasColumn($db, 'payment_transactions', 'is_reversed') ? 'WHERE is_reversed = 0' : '';
        $repRows = $db->query(
            "SELECT DATE_FORMAT(payment_date, '%Y-%m') as ym, COALESCE(SUM(amount), 0) as total
             FROM payment_transactions
             {$revFilter}
             GROUP BY ym ORDER BY ym ASC"
        )->fetchAll(\PDO::FETCH_KEY_PAIR);

        // Build contiguous 6-month history ending current month
        $histLabels = [];
        $histDisb   = [];
        $histRep    = [];
        for ($i = 5; $i >= 0; $i--) {
            $ym = date('Y-m', strtotime("-{$i} months"));
            $histLabels[] = date('M Y', strtotime($ym . '-01'));
            $histDisb[]   = (float)($disbRows[$ym] ?? 0.0);
            $histRep[]    = (float)($repRows[$ym] ?? 0.0);
        }

        // Holt's Double Exponential Smoothing with damping (phi = 0.85) + 90% confidence interval
        $holtDamped = function(array $series, int $steps, float $alpha = 0.45, float $beta = 0.25, float $phi = 0.85): array {
            $n = count($series);
            if ($n === 0) {
                return ['point' => array_fill(0, $steps, 0.0), 'upper' => array_fill(0, $steps, 0.0), 'lower' => array_fill(0, $steps, 0.0), 'rmse' => 0.0];
            }
            $level = $series[0];
            $trend = ($n >= 2) ? ($series[1] - $series[0]) : 0.0;
            $sqErr = 0.0;
            $errCnt = 0;

            for ($t = 1; $t < $n; $t++) {
                $oneStep = max(0.0, $level + $phi * $trend);
                $sqErr  += ($series[$t] - $oneStep) ** 2;
                $errCnt++;
                $prevLevel = $level;
                $level = $alpha * $series[$t] + (1.0 - $alpha) * ($prevLevel + $phi * $trend);
                $trend = $beta * ($level - $prevLevel) + (1.0 - $beta) * $phi * $trend;
            }
            $rmse = $errCnt > 0 ? sqrt($sqErr / $errCnt) : 0.0;

            $point = []; $upper = []; $lower = [];
            $phiSum = 0.0;
            for ($h = 1; $h <= $steps; $h++) {
                $phiSum += $phi ** $h;
                $val  = max(0.0, $level + $phiSum * $trend);
                $band = 1.645 * $rmse * sqrt($h); // 90% prediction interval widens with horizon
                $point[] = round($val, 2);
                $upper[] = round($val + $band, 2);
                $lower[] = round(max(0.0, $val - $band), 2);
            }
            return ['point' => $point, 'upper' => $upper, 'lower' => $lower, 'rmse' => round($rmse, 2)];
        };

        $fcLabels = [];
        for ($k = 1; $k <= $horizonMonths; $k++) {
            $fcLabels[] = date('M Y', strtotime("+{$k} months"));
        }

        $disbFc = $holtDamped($histDisb, $horizonMonths);
        $repFc  = $holtDamped($histRep, $horizonMonths);

        return [
            'method'                 => 'Holt Damped Exponential Smoothing (90% CI)',
            'history_labels'         => $histLabels,
            'history_disbursements'  => $histDisb,
            'history_repayments'     => $histRep,
            'forecast_labels'        => $fcLabels,
            'forecast_disbursements' => $disbFc['point'],
            'forecast_repayments'    => $repFc['point'],
            'repayments_upper_ci'    => $repFc['upper'],
            'repayments_lower_ci'    => $repFc['lower'],
            'repayments_rmse'        => $repFc['rmse'],
        ];
    }

    /**
     * K-Means++ client segmentation (k = 3) with log1p currency scaling & Silhouette Score evaluation.
     */
    public static function segmentClients(int $k = 3): array {
        $db = Database::getInstance();
        $rows = $db->query(
            "SELECT c.id, c.first_name, c.last_name,
                    COALESCE(c.monthly_income, 0) as monthly_income,
                    COALESCE(c.credit_score, 600) as credit_score,
                    COALESCE((SELECT SUM(sa.balance) FROM savings_accounts sa WHERE sa.client_id = c.id), 0) as savings_balance,
                    COALESCE((SELECT SUM(l.amount) FROM loans l WHERE l.client_id = c.id AND l.status IN ('Disbursed','Paid','Defaulted','Written Off')), 0) as total_borrowed
             FROM clients c"
        )->fetchAll();

        $n = count($rows);
        if ($n === 0) {
            return ['clusters' => [], 'silhouette_score' => null, 'wcss' => 0.0];
        }

        $k = min($k, $n);
        $dims = ['monthly_income', 'savings_balance', 'total_borrowed', 'credit_score'];
        $logDims = ['monthly_income', 'savings_balance', 'total_borrowed'];

        $rawMat = [];
        foreach ($rows as $i => $r) {
            $vec = [];
            foreach ($dims as $d) {
                $v = (float)$r[$d];
                $vec[$d] = in_array($d, $logDims, true) ? log(1.0 + max(0.0, $v)) : $v;
            }
            $rawMat[$i] = $vec;
        }

        // Standardize transformed features
        $means = []; $stds = [];
        foreach ($dims as $d) {
            $vals = array_column($rawMat, $d);
            $mean = array_sum($vals) / $n;
            $var  = array_sum(array_map(fn($v) => ($v - $mean) ** 2, $vals)) / $n;
            $means[$d] = $mean;
            $stds[$d]  = sqrt($var) > 1e-8 ? sqrt($var) : 1.0;
        }

        $points = [];
        foreach ($rawMat as $i => $vec) {
            $pt = [];
            foreach ($dims as $d) {
                $pt[] = ($vec[$d] - $means[$d]) / $stds[$d];
            }
            $points[$i] = $pt;
        }

        $sqDist = function(array $a, array $b): float {
            $s = 0.0;
            for ($d = 0; $d < count($a); $d++) {
                $diff = $a[$d] - $b[$d];
                $s += $diff * $diff;
            }
            return $s;
        };

        // Deterministic K-Means++ (furthest-point seeding from composite-score anchor)
        $compositeIdx = 0;
        $bestComp = -INF;
        foreach ($points as $i => $pt) {
            $comp = array_sum($pt);
            if ($comp > $bestComp) {
                $bestComp = $comp;
                $compositeIdx = $i;
            }
        }
        $centroids = [$points[$compositeIdx]];
        while (count($centroids) < $k) {
            $farthestIdx = 0;
            $farthestDist = -1.0;
            for ($i = 0; $i < $n; $i++) {
                $minD = INF;
                foreach ($centroids as $cent) {
                    $d = $sqDist($points[$i], $cent);
                    if ($d < $minD) $minD = $d;
                }
                if ($minD > $farthestDist) {
                    $farthestDist = $minD;
                    $farthestIdx = $i;
                }
            }
            $centroids[] = $points[$farthestIdx];
        }

        $assignments = array_fill(0, $n, 0);
        for ($iter = 0; $iter < 25; $iter++) {
            $changed = false;
            for ($i = 0; $i < $n; $i++) {
                $bestC = 0;
                $bestDist = INF;
                for ($c = 0; $c < $k; $c++) {
                    $dist = $sqDist($points[$i], $centroids[$c]);
                    if ($dist < $bestDist) {
                        $bestDist = $dist;
                        $bestC = $c;
                    }
                }
                if ($assignments[$i] !== $bestC) {
                    $assignments[$i] = $bestC;
                    $changed = true;
                }
            }
            if (!$changed) break;

            for ($c = 0; $c < $k; $c++) {
                $members = [];
                for ($i = 0; $i < $n; $i++) {
                    if ($assignments[$i] === $c) $members[] = $points[$i];
                }
                if (!empty($members)) {
                    $newC = array_fill(0, count($dims), 0.0);
                    foreach ($members as $m) {
                        for ($d = 0; $d < count($dims); $d++) $newC[$d] += $m[$d];
                    }
                    for ($d = 0; $d < count($dims); $d++) $newC[$d] /= count($members);
                    $centroids[$c] = $newC;
                }
            }
        }

        // Compute WCSS & Silhouette Score (-1 to +1)
        $wcss = 0.0;
        for ($i = 0; $i < $n; $i++) {
            $wcss += $sqDist($points[$i], $centroids[$assignments[$i]]);
        }

        $silhouette = null;
        $uniqueClusters = array_values(array_unique($assignments));
        if (count($uniqueClusters) >= 2 && $n > count($uniqueClusters)) {
            $silSum = 0.0;
            for ($i = 0; $i < $n; $i++) {
                $myC = $assignments[$i];
                $aSum = 0.0; $aCnt = 0;
                $bBest = INF;
                foreach ($uniqueClusters as $otherC) {
                    $dSum = 0.0; $dCnt = 0;
                    for ($j = 0; $j < $n; $j++) {
                        if ($i === $j || $assignments[$j] !== $otherC) continue;
                        $dSum += sqrt($sqDist($points[$i], $points[$j]));
                        $dCnt++;
                    }
                    if ($otherC === $myC) {
                        $aSum = $dSum; $aCnt = $dCnt;
                    } elseif ($dCnt > 0) {
                        $avgB = $dSum / $dCnt;
                        if ($avgB < $bBest) $bBest = $avgB;
                    }
                }
                $a = $aCnt > 0 ? ($aSum / $aCnt) : 0.0;
                if ($bBest < INF && max($a, $bBest) > 1e-9) {
                    $silSum += ($bBest - $a) / max($a, $bBest);
                }
            }
            $silhouette = round($silSum / $n, 3);
        }

        // Summarize clusters & assign human-readable microfinance segment labels
        $clusters = [];
        for ($c = 0; $c < $k; $c++) {
            $members = [];
            for ($i = 0; $i < $n; $i++) {
                if ($assignments[$i] === $c) $members[] = $rows[$i];
            }
            if (empty($members)) continue;

            $avgScore   = round(array_sum(array_column($members, 'credit_score')) / count($members), 0);
            $avgSavings = round(array_sum(array_column($members, 'savings_balance')) / count($members), 2);
            $avgIncome  = round(array_sum(array_column($members, 'monthly_income')) / count($members), 2);

            $clusters[] = [
                'count'       => count($members),
                'avg_score'   => $avgScore,
                'avg_savings' => $avgSavings,
                'avg_income'  => $avgIncome,
                'clients'     => array_map(fn($m) => $m['first_name'] . ' ' . $m['last_name'], $members),
            ];
        }

        usort($clusters, fn($a, $b) => ($b['avg_score'] + ($b['avg_savings'] > 0 ? 100 : 0)) <=> ($a['avg_score'] + ($a['avg_savings'] > 0 ? 100 : 0)));
        $names = ['Prime Savers & Low-Risk', 'Growing Core Clients', 'High-Risk Watchlist'];
        foreach ($clusters as $idx => &$cl) {
            $cl['segment_name'] = $names[$idx] ?? ('Segment #' . ($idx + 1));
        }

        return [
            'clusters'         => $clusters,
            'silhouette_score' => $silhouette,
            'wcss'             => round($wcss, 2),
        ];
    }

    // ──────────────────────────────────────────────────────────────────────────
    // 7. CLIENT PORTAL CONVERSATIONAL AI ASSISTANT (LIVE DATA + ML SCORE)
    // ──────────────────────────────────────────────────────────────────────────

    /**
     * Generate a secure, client-scoped conversational AI reply using live MySQL account data,
     * active loan products, LoanService amortization math, and the trained ML credit risk model.
     * Supports English & Swahili queries.
     */
    public static function clientAssistantReply(int $clientId, string $message): array {
        $db = Database::getInstance();
        $msg = trim($message);
        $lower = mb_strtolower($msg, 'UTF-8');

        $cStmt = $db->prepare("SELECT * FROM clients WHERE id = ? LIMIT 1");
        $cStmt->execute([$clientId]);
        $client = $cStmt->fetch();
        if (!$client) {
            return [
                'reply'       => "I couldn't load your profile right now. Please sign in again.",
                'actions'     => [],
                'suggestions' => [],
            ];
        }

        $firstName = trim((string)($client['first_name'] ?? 'Client'));
        $income    = max(0.0, (float)($client['monthly_income'] ?? 0));
        $kycStatus = (string)($client['kyc_status'] ?? 'Pending');

        // Savings summary (multi-account safe)
        $hasLocked = self::hasColumn($db, 'savings_accounts', 'locked_balance');
        $savSql = $hasLocked
            ? "SELECT id, account_number, balance, COALESCE(locked_balance, 0) as locked_balance, status FROM savings_accounts WHERE client_id = ?"
            : "SELECT id, account_number, balance, 0 as locked_balance, status FROM savings_accounts WHERE client_id = ?";
        $sStmt = $db->prepare($savSql);
        $sStmt->execute([$clientId]);
        $savingsAccounts = $sStmt->fetchAll();
        $totalSavings = 0.0;
        $lockedSavings = 0.0;
        foreach ($savingsAccounts as $sa) {
            $totalSavings  += (float)$sa['balance'];
            $lockedSavings += (float)$sa['locked_balance'];
        }
        $availSavings = max(0.0, $totalSavings - $lockedSavings);

        // Loans summary
        $lStmt = $db->prepare("SELECT * FROM loans WHERE client_id = ? ORDER BY created_at DESC");
        $lStmt->execute([$clientId]);
        $loans = $lStmt->fetchAll();

        $activeLoans = array_values(array_filter($loans, fn($l) => in_array($l['status'], ['Disbursed', 'Defaulted'], true)));
        $pendingLoans = array_values(array_filter($loans, fn($l) => in_array($l['status'], ['Requested', 'Appraised', 'Approved'], true)));

        // Next unpaid repayment
        $rStmt = $db->prepare(
            "SELECT r.*, l.loan_number, l.id as loan_id
             FROM repayments r
             JOIN loans l ON r.loan_id = l.id
             WHERE l.client_id = ?
               AND l.status IN ('Disbursed', 'Defaulted')
               AND r.status IN ('Pending', 'Partial', 'Late', 'Defaulted')
             ORDER BY r.due_date ASC, r.installment_number ASC
             LIMIT 1"
        );
        $rStmt->execute([$clientId]);
        $nextRep = $rStmt->fetch();

        // Repayment history stats for ML inference
        $hStmt = $db->prepare(
            "SELECT COUNT(*) as tot,
                    SUM(CASE WHEN r.status IN ('Late','Defaulted') OR r.days_overdue > 0 THEN 1 ELSE 0 END) as late_cnt
             FROM repayments r
             JOIN loans l ON r.loan_id = l.id
             WHERE l.client_id = ?"
        );
        $hStmt->execute([$clientId]);
        $histRow = $hStmt->fetch() ?: ['tot' => 0, 'late_cnt' => 0];
        $totReps = (int)($histRow['tot'] ?? 0);
        $lateReps = (int)($histRow['late_cnt'] ?? 0);
        $pastLateRatio = $totReps > 0 ? round($lateReps / $totReps, 4) : 0.0;

        $isSwahili = (bool)preg_match('/\b(habari|mambo|mkopo|mikopo|akiba|salio|malipo|riba|msaada|tarehe|kokotoa|kiwango|uhakiki|deni|lipa|bidhaa)\b/i', $lower);

        $defaultSuggestions = [
            'What is my next payment due?',
            'Check my savings balance',
            'How much loan can I qualify for?',
            'Show available loan products',
            'Calculate 500000 for 6 months',
            'Check my KYC status',
        ];

        // 1. Loan Calculator / Estimate (detects numbers + calculate/estimate/kokotoa/months/miezi)
        if (preg_match('/\b(calc|calculate|estimate|simulate|kokotoa|installment for|monthly payment for)\b/i', $lower)
            || (preg_match('/\b\d[\d,]{3,}\b/', $msg) && preg_match('/\b(month|months|m|miezi|term|loan|mkopo)\b/i', $lower))
        ) {
            preg_match_all('/\b(\d[\d,]*(?:\.\d+)?)\b/', $msg, $nums);
            $parsed = array_map(fn($v) => (float)str_replace(',', '', $v), $nums[1] ?? []);
            $amount = 500000.0;
            $months = 6;
            foreach ($parsed as $val) {
                if ($val >= 1000 && $amount === 500000.0) {
                    $amount = $val;
                } elseif ($val >= 1 && $val <= 120 && $val < 1000) {
                    $months = (int)$val;
                }
            }
            $rate = Settings::getFloat('default_interest_rate', 15.0);
            $sched = LoanService::generateReducingSchedule($amount, $rate, $months, 'Monthly', date('Y-m-d'));
            $totalDue = 0.0;
            $totalInt = 0.0;
            foreach ($sched as $row) {
                $totalDue += (float)$row['amount_due'];
                $totalInt += (float)$row['interest_due'];
            }
            $monthly = !empty($sched) ? (float)$sched[0]['amount_due'] : 0.0;
            $maxAfford = $income > 0 ? LoanService::calculateMaxLoanAmount($income, $rate, $months) : 0.0;

            $reply = "Loan Estimate (Reducing Balance at {$rate}% p.a.):\n"
                . "• Principal: TZS " . number_format($amount, 0) . "\n"
                . "• Term: {$months} months\n"
                . "• Est. Monthly Installment: TZS " . number_format($monthly, 0) . "\n"
                . "• Total Interest: TZS " . number_format($totalInt, 0) . "\n"
                . "• Total Repayable: TZS " . number_format($totalDue, 0);

            if ($income > 0) {
                $fit = ($amount <= $maxAfford)
                    ? "Fits cleanly within your estimated affordable limit (TZS " . number_format($maxAfford, 0) . ")."
                    : "Exceeds your estimated income-based limit (TZS " . number_format($maxAfford, 0) . ") — consider a smaller amount or longer term.";
                $reply .= "\n\nAffordability check: {$fit}";
            }

            return [
                'reply'       => $reply,
                'actions'     => [['label' => 'Apply for a Loan', 'url' => 'client/loan/apply']],
                'suggestions' => ['How much loan can I qualify for?', 'Show available loan products', 'Check my savings balance'],
            ];
        }

        // 2. AI Credit Score & Loan Eligibility
        if (preg_match('/\b(qualify|eligible|eligibility|credit score|my score|ai score|how much|limit|kiwango|risk|borrow)\b/i', $lower)) {
            $rate = Settings::getFloat('default_interest_rate', 15.0);
            $sampleLoan = max(100000.0, ($income > 0 ? $income * 3.0 : 500000.0));
            $term = 12;
            $pred = self::predictFromFeatures([
                'monthly_income'  => $income,
                'loan_amount'     => $sampleLoan,
                'debt_to_income'  => $income > 0 ? round($sampleLoan / ($income * $term), 4) : 1.5,
                'savings_balance' => $totalSavings,
                'savings_to_loan' => round($totalSavings / $sampleLoan, 4),
                'term_months'     => (float)$term,
                'kyc_verified'    => ($kycStatus === 'Verified') ? 1.0 : 0.0,
                'past_late_ratio' => $pastLateRatio,
            ]);
            $max12 = $income > 0 ? LoanService::calculateMaxLoanAmount($income, $rate, 12) : 0.0;
            $max6  = $income > 0 ? LoanService::calculateMaxLoanAmount($income, $rate, 6) : 0.0;

            $tips = [];
            if ($kycStatus !== 'Verified') $tips[] = 'Complete KYC verification to unlock loan disbursement and lower risk.';
            if ($income <= 0) $tips[] = 'Update your monthly income in Profile so our AI can compute your exact borrowing limit.';
            if ($totalSavings < 100000) $tips[] = 'Growing your savings balance improves your Savings-to-Loan ratio and credit score.';
            if ($pastLateRatio > 0) $tips[] = 'Paying upcoming installments on time directly boosts your AI credit score.';
            if (empty($tips)) $tips[] = 'Your profile is in great shape — keep paying on time and growing your savings!';

            $reply = "Your Live AI Credit Profile:\n"
                . "• AI Credit Score: {$pred['credit_score']} / 850 ({$pred['risk_rating']} Risk)\n"
                . "• Estimated Default Probability: {$pred['default_probability']}%\n"
                . "• KYC Status: {$kycStatus}\n"
                . ($income > 0
                    ? "• Estimated Borrowing Limit: up to TZS " . number_format($max6, 0) . " (6m) or TZS " . number_format($max12, 0) . " (12m)\n"
                    : "• Estimated Borrowing Limit: Update your Monthly Income in Profile to calculate.\n")
                . "\nTips to boost eligibility:\n• " . implode("\n• ", $tips);

            return [
                'reply'       => $reply,
                'actions'     => [
                    ['label' => 'Apply for Loan', 'url' => 'client/loan/apply'],
                    ['label' => 'Update Profile', 'url' => 'client/profile'],
                ],
                'suggestions' => ['Calculate 500000 for 6 months', 'Show available loan products', 'Check my KYC status'],
            ];
        }

        // 3. Next Payment / Due Date / Overdue
        if (preg_match('/\b(next payment|due|installment|overdue|late|penalty|tarehe|faini|when.*pay|repay)\b/i', $lower)) {
            if ($nextRep) {
                $dueAmt = max(0.0, ((float)$nextRep['amount_due'] + (float)($nextRep['penalty_amount'] ?? 0)) - (float)$nextRep['amount_paid']);
                $dueDate = date('M d, Y', strtotime((string)$nextRep['due_date']));
                $daysDiff = (int)floor((strtotime((string)$nextRep['due_date']) - strtotime(date('Y-m-d'))) / 86400);
                $timing = $daysDiff < 0
                    ? (abs($daysDiff) . " day(s) OVERDUE")
                    : ($daysDiff === 0 ? "DUE TODAY" : "due in {$daysDiff} day(s)");

                $reply = "Your Next Loan Payment:\n"
                    . "• Loan: {$nextRep['loan_number']} (Installment #{$nextRep['installment_number']})\n"
                    . "• Amount Due: TZS " . number_format($dueAmt, 2) . "\n"
                    . "• Due Date: {$dueDate} ({$timing})\n"
                    . "• Status: {$nextRep['status']}"
                    . ((float)($nextRep['penalty_amount'] ?? 0) > 0 ? "\n• Includes Late Penalty: TZS " . number_format((float)$nextRep['penalty_amount'], 2) : '')
                    . ($availSavings >= $dueAmt && $dueAmt > 0 ? "\n\nTip: You have TZS " . number_format($availSavings, 0) . " available in Savings — you can pay this installment instantly from Savings!" : '');

                return [
                    'reply'       => $reply,
                    'actions'     => [['label' => 'Open Loan & Pay Now', 'url' => 'client/loan?id=' . (int)$nextRep['loan_id']]],
                    'suggestions' => ['How do I pay my loan?', 'Check my savings balance', 'View my loan summary'],
                ];
            }

            return [
                'reply'       => "Good news, {$firstName}! You have no pending or overdue loan installments right now.",
                'actions'     => [['label' => 'View My Loans', 'url' => 'client/loans']],
                'suggestions' => ['How much loan can I qualify for?', 'Check my savings balance', 'Show available loan products'],
            ];
        }

        // 4. Savings Balance & Accounts
        if (preg_match('/\b(saving|savings|akiba|salio|deposit|withdraw|account balance)\b/i', $lower)) {
            if (empty($savingsAccounts)) {
                return [
                    'reply'       => "You don't have an active savings account yet. Contact your loan officer or visit Support to open one — having savings also improves your AI credit score!",
                    'actions'     => [['label' => 'Contact Support', 'url' => 'client/support']],
                    'suggestions' => ['How much loan can I qualify for?', 'Show available loan products'],
                ];
            }

            $lines = ["Your Savings Summary:"];
            foreach ($savingsAccounts as $sa) {
                $avail = max(0.0, (float)$sa['balance'] - (float)$sa['locked_balance']);
                $lines[] = "• {$sa['account_number']} ({$sa['status']}): TZS " . number_format((float)$sa['balance'], 2)
                    . ((float)$sa['locked_balance'] > 0 ? " (Locked: TZS " . number_format((float)$sa['locked_balance'], 2) . ", Available: TZS " . number_format($avail, 2) . ")" : '');
            }
            $lines[] = "Total Available Savings: TZS " . number_format($availSavings, 2);

            return [
                'reply'       => implode("\n", $lines),
                'actions'     => [
                    ['label' => 'Open Savings Account', 'url' => 'client/savings'],
                    ['label' => 'Download Statement (CSV)', 'url' => 'client/statement/download'],
                ],
                'suggestions' => ['What is my next payment due?', 'How much loan can I qualify for?'],
            ];
        }

        // 5. Available Loan Products & Rates
        if (preg_match('/\b(product|products|bidhaa|interest rate|rates|riba|offer|types of loan)\b/i', $lower)) {
            $prods = $db->query("SELECT name, interest_rate, min_amount, max_amount, term_months, repayment_frequency FROM loan_products WHERE status = 'Active' ORDER BY interest_rate ASC LIMIT 8")->fetchAll();
            if (empty($prods)) {
                $defRate = Settings::getFloat('default_interest_rate', 15.0);
                $reply = "Standard loans are currently offered at {$defRate}% p.a. (Flat or Reducing Balance). Visit Apply for Loan to view available options.";
            } else {
                $lines = ["Available Active Loan Products:"];
                foreach ($prods as $p) {
                    $lines[] = "• {$p['name']}: " . number_format((float)$p['interest_rate'], 1) . "% p.a. | {$p['term_months']} months ({$p['repayment_frequency']}) | TZS " . number_format((float)$p['min_amount'], 0) . " – " . number_format((float)$p['max_amount'], 0);
                }
                $reply = implode("\n", $lines);
            }

            return [
                'reply'       => $reply,
                'actions'     => [['label' => 'Apply for a Loan', 'url' => 'client/loan/apply']],
                'suggestions' => ['Calculate 500000 for 6 months', 'How much loan can I qualify for?'],
            ];
        }

        // 6. KYC & Profile Verification
        if (preg_match('/\b(kyc|verify|verification|nida|tin|document|profile|uhakiki)\b/i', $lower)) {
            $missing = [];
            if (empty($client['phone'])) $missing[] = 'Phone number';
            if (empty($client['address'])) $missing[] = 'Residential address';
            if ($income <= 0) $missing[] = 'Monthly income';
            if (empty($client['id_document_path'])) $missing[] = 'ID document upload';

            $reply = "Your KYC & Profile Status:\n"
                . "• KYC Status: {$kycStatus}\n"
                . "• Account Status: " . ($client['status'] ?? 'Active') . "\n"
                . ($kycStatus === 'Verified'
                    ? "• Great! Your identity is verified — you are cleared for loan disbursements."
                    : "• Note: KYC must be Verified by our staff before any approved loan can be disbursed.")
                . (!empty($missing) ? "\n\nRecommended profile updates: " . implode(', ', $missing) . "." : '');

            return [
                'reply'       => $reply,
                'actions'     => [['label' => 'Open My Profile', 'url' => 'client/profile']],
                'suggestions' => ['How much loan can I qualify for?', 'View my loan summary'],
            ];
        }

        // 7. Loan Summary / Status / Balance
        if (preg_match('/\b(loan|loans|mkopo|mikopo|balance|deni|status|summary|application)\b/i', $lower)) {
            if (empty($loans)) {
                return [
                    'reply'       => "You haven't applied for a loan yet, {$firstName}. You can explore our products or submit an online application anytime!",
                    'actions'     => [['label' => 'Apply for a Loan', 'url' => 'client/loan/apply']],
                    'suggestions' => ['Show available loan products', 'How much loan can I qualify for?', 'Calculate 500000 for 6 months'],
                ];
            }

            $lines = ["Your Loan Overview (" . count($loans) . " total):"];
            foreach (array_slice($loans, 0, 4) as $ln) {
                $balStmt = $db->prepare("SELECT COALESCE(SUM(amount_due + COALESCE(penalty_amount,0) - amount_paid), 0) FROM repayments WHERE loan_id = ? AND status <> 'Paid'");
                $balStmt->execute([$ln['id']]);
                $rem = max(0.0, (float)$balStmt->fetchColumn());
                $lines[] = "• {$ln['loan_number']} ({$ln['loan_type']}): TZS " . number_format((float)$ln['amount'], 0) . " — Status: {$ln['status']}"
                    . (in_array($ln['status'], ['Disbursed', 'Defaulted'], true) ? " | Remaining: TZS " . number_format($rem, 0) : '');
            }
            if (!empty($pendingLoans)) {
                $lines[] = "\nYou have " . count($pendingLoans) . " application(s) currently under review.";
            }

            return [
                'reply'       => implode("\n", $lines),
                'actions'     => [
                    ['label' => 'My Loans', 'url' => 'client/loans'],
                    ['label' => 'Payment History', 'url' => 'client/payments'],
                ],
                'suggestions' => ['What is my next payment due?', 'How do I pay my loan?'],
            ];
        }

        // 8. How to Pay / Mobile Money / Support
        if (preg_match('/\b(how.*pay|mpesa|m-pesa|tigo|airtel|lipa|payment method|support|help|msaada|contact|branch)\b/i', $lower)) {
            $reply = "How to Make a Payment:\n"
                . "1. Open your loan in My Loans → click Pay on your due installment.\n"
                . "2. Choose Mobile Money (M-Pesa, Tigo Pesa, Airtel Money), Bank Transfer, or Cash — your submission is verified by our teller and automatically receipted.\n"
                . "3. Instant Option: Use 'Pay from Savings' to settle an installment immediately from your available savings balance!\n\n"
                . "Need human assistance? Visit Support to reach our branch team directly.";

            return [
                'reply'       => $reply,
                'actions'     => [
                    ['label' => 'My Loans', 'url' => 'client/loans'],
                    ['label' => 'Support Center', 'url' => 'client/support'],
                ],
                'suggestions' => ['What is my next payment due?', 'Check my savings balance'],
            ];
        }

        // 9. Greeting or General Fallback (Personalized Account Snapshot)
        $greet = $isSwahili
            ? "Habari {$firstName}! Mimi ni Msaidizi wa AI wa MMS."
            : "Hi {$firstName}! I'm your MMS AI Assistant.";

        $reply = "{$greet} Here is your quick account snapshot:\n"
            . "• Active Loans: " . count($activeLoans) . (count($pendingLoans) > 0 ? " (" . count($pendingLoans) . " pending)" : '') . "\n"
            . "• Available Savings: TZS " . number_format($availSavings, 0) . "\n"
            . "• KYC Status: {$kycStatus}\n\n"
            . "Ask me anything about your next payment, savings balance, loan eligibility & AI credit score, loan products, KYC status, or type e.g. \"Calculate 500000 for 6 months\"!";

        return [
            'reply'       => $reply,
            'actions'     => [
                ['label' => 'My Loans', 'url' => 'client/loans'],
                ['label' => 'Savings', 'url' => 'client/savings'],
            ],
            'suggestions' => $defaultSuggestions,
        ];
    }

    // ──────────────────────────────────────────────────────────────────────────
    // 8. STAFF PORTAL AI COPILOT (LIVE PORTFOLIO, PAR, GL, FRAUD & BACKUP OPS)
    // ──────────────────────────────────────────────────────────────────────────

    public static function staffCopilotReply(int $userId, string $role, string $message): array {
        $db    = Database::getInstance();
        $lower = mb_strtolower(trim($message), 'UTF-8');

        $defaultChips = [
            'Executive daily summary',
            'Show PAR 30 & overdue loans',
            'Check General Ledger balance',
            'Pending payments & till status',
            'Show high-risk clients & ML metrics',
            'Scan anomalies & backup health',
        ];

        // 1. PAR 30 & Overdue Borrowers
        if (preg_match('/\b(par|overdue|arrears|late|default|delinquen|provision|bot)\b/i', $lower)) {
            $aging = LedgerService::getParAgingReport();
            $overRows = $db->query(
                "SELECT l.id, l.loan_number, c.first_name, c.last_name,
                        MAX(r.days_overdue) as max_days,
                        SUM(r.amount_due + COALESCE(r.penalty_amount,0) - r.amount_paid) as unpaid
                 FROM repayments r
                 JOIN loans l ON r.loan_id = l.id
                 JOIN clients c ON l.client_id = c.id
                 WHERE l.status IN ('Disbursed','Defaulted') AND r.status <> 'Paid' AND r.days_overdue > 0
                 GROUP BY l.id
                 ORDER BY max_days DESC LIMIT 5"
            )->fetchAll();

            $lines = [
                "Portfolio Quality & BoT PAR Report:",
                "• Gross Active Portfolio: TZS " . number_format((float)$aging['total_portfolio'], 0),
                "• PAR > 30 Days: " . number_format((float)$aging['par30_pct'], 2) . "% (TZS " . number_format((float)$aging['par30_balance'], 0) . ")",
                "• Required BoT Provision: TZS " . number_format((float)$aging['total_provision'], 0),
            ];
            if (!empty($overRows)) {
                $lines[] = "\nTop Overdue Loans:";
                foreach ($overRows as $o) {
                    $lines[] = "• {$o['loan_number']} — {$o['first_name']} {$o['last_name']}: {$o['max_days']}d overdue (Unpaid: TZS " . number_format((float)$o['unpaid'], 0) . ")";
                }
            } else {
                $lines[] = "\nNo overdue installments right now — portfolio is 100% current.";
            }

            return [
                'reply'       => implode("\n", $lines),
                'actions'     => [
                    ['label' => 'Accounting & PAR Aging', 'url' => 'accounting'],
                    ['label' => 'Portfolio Report', 'url' => 'reports/portfolio'],
                ],
                'suggestions' => ['Check General Ledger balance', 'Show high-risk clients & ML metrics', 'Scan anomalies & backup health'],
            ];
        }

        // 2. General Ledger & Trial Balance
        if (preg_match('/\b(ledger|gl|trial balance|debit|credit|journal|accounting|balanced)\b/i', $lower)) {
            if (!LedgerService::isReady()) {
                return [
                    'reply'       => "General Ledger tables are not initialized yet. Apply migration 002_money_flow_and_gl.sql first.",
                    'actions'     => [['label' => 'Open Accounting', 'url' => 'accounting']],
                    'suggestions' => $defaultChips,
                ];
            }
            $tb = LedgerService::getTrialBalance();
            $jeCount = (int)$db->query("SELECT COUNT(*) FROM journal_entries")->fetchColumn();
            $status = $tb['balanced'] ? 'BALANCED (Debits == Credits)' : 'IMBALANCE DETECTED — investigate journals!';

            $lines = [
                "Double-Entry General Ledger Status:",
                "• Integrity Check: {$status}",
                "• Total Debits: TZS " . number_format((float)$tb['total_debits'], 2),
                "• Total Credits: TZS " . number_format((float)$tb['total_credits'], 2),
                "• Posted Journal Entries: {$jeCount}",
            ];
            foreach ($tb['rows'] as $acc) {
                $bal = abs((float)$acc['net_balance']);
                if ($bal > 0.01 && in_array($acc['code'], ['1010', '1020', '1030', '1100', '2010', '4010'], true)) {
                    $lines[] = "• {$acc['code']} {$acc['name']}: TZS " . number_format($bal, 0);
                }
            }

            return [
                'reply'       => implode("\n", $lines),
                'actions'     => [['label' => 'Open Accounting & GL', 'url' => 'accounting']],
                'suggestions' => ['Pending payments & till status', 'Show PAR 30 & overdue loans'],
            ];
        }

        // 3. Pending Payments & Cash Till Status
        if (preg_match('/\b(pending|queue|till|cashier|teller|reconcile|approval|approve)\b/i', $lower)) {
            $pendingLoans = (int)$db->query("SELECT COUNT(*) FROM loans WHERE status IN ('Requested','Appraised')")->fetchColumn();
            $pendingPay = 0; $pendingPayAmt = 0.0;
            try {
                $pRow = $db->query("SELECT COUNT(*) as c, COALESCE(SUM(amount),0) as s FROM pending_payment_requests WHERE status = 'Pending'")->fetch();
                $pendingPay = (int)($pRow['c'] ?? 0);
                $pendingPayAmt = (float)($pRow['s'] ?? 0);
            } catch (\Throwable $e) {}
            $openTills = 0;
            try {
                $openTills = (int)$db->query("SELECT COUNT(*) FROM teller_sessions WHERE status = 'Open'")->fetchColumn();
            } catch (\Throwable $e) {}

            $reply = "Pending Approvals & Treasury Queue:\n"
                . "• Client Payment Submissions Pending Verification: {$pendingPay} (TZS " . number_format($pendingPayAmt, 0) . ")\n"
                . "• Loan Applications Awaiting Appraisal/Approval: {$pendingLoans}\n"
                . "• Currently Open Teller Cash Tills: {$openTills}";

            return [
                'reply'       => $reply,
                'actions'     => [
                    ['label' => 'Verify Payment Queue', 'url' => 'accounting'],
                    ['label' => 'Review Loans', 'url' => 'loans'],
                ],
                'suggestions' => ['Check General Ledger balance', 'Show PAR 30 & overdue loans'],
            ];
        }

        // 4. High-Risk Clients & ML Model Performance
        if (preg_match('/\b(risk|score|model|ml|auc|ks|drift|psi|credit|high-risk|high risk)\b/i', $lower)) {
            $model = self::loadModel();
            $drift = self::computeDataDrift();
            $risky = $db->query("SELECT id, first_name, last_name, credit_score, risk_rating, kyc_status FROM clients ORDER BY credit_score ASC LIMIT 5")->fetchAll();

            $lines = ["AI Credit Risk & Model Diagnostics:"];
            if ($model) {
                $m = $model['metrics'];
                $lines[] = "• Active Engine: {$model['engine']}";
                $lines[] = "• Validation ROC-AUC: " . ($m['roc_auc'] ?? 'N/A') . "% | KS: " . ($m['ks_statistic'] ?? 'N/A') . "% | F1: {$m['f1_score']}%";
                $lines[] = "• Data Drift (PSI): {$drift['status']}" . (isset($drift['psi']) && $drift['psi'] !== null ? " (PSI=" . number_format((float)$drift['psi'], 3) . ")" : '');
            } else {
                $lines[] = "• No trained ML model yet — open AI Lab to feed data and train.";
            }
            if (!empty($risky)) {
                $lines[] = "\nLowest-Scored Clients (Watchlist):";
                foreach ($risky as $c) {
                    $lines[] = "• {$c['first_name']} {$c['last_name']}: Score {$c['credit_score']}/850 ({$c['risk_rating']} Risk, KYC: {$c['kyc_status']})";
                }
            }

            return [
                'reply'       => implode("\n", $lines),
                'actions'     => [
                    ['label' => 'Open AI & Data Lab', 'url' => 'ai'],
                    ['label' => 'Clients Directory', 'url' => 'clients'],
                ],
                'suggestions' => ['Scan anomalies & backup health', 'Show PAR 30 & overdue loans'],
            ];
        }

        // 5. Anomalies, Fraud & Backup Health
        if (preg_match('/\b(anomal|fraud|alert|backup|health|snapshot|outlier|security)\b/i', $lower)) {
            $anomalies = self::detectAnomalies();
            $highCnt = count(array_filter($anomalies, fn($a) => $a['severity'] === 'High'));
            $bh = self::getBackupHealth();

            $lines = [
                "Fraud Guard & Backup Health:",
                "• Statistical Anomaly Alerts: " . count($anomalies) . " total ({$highCnt} High severity)",
                "• Backup Status: {$bh['status']} ({$bh['backup_count']} files, latest: {$bh['latest_at']})",
                "• Recommendation: {$bh['recommendation']}",
            ];
            foreach (array_slice($anomalies, 0, 3) as $a) {
                $lines[] = "• [{$a['severity']}] {$a['category']} — {$a['client']}: {$a['description']}";
            }

            return [
                'reply'       => implode("\n", $lines),
                'actions'     => [
                    ['label' => 'AI Anomaly & Backups', 'url' => 'ai'],
                    ['label' => 'System Utilities', 'url' => 'utilities'],
                ],
                'suggestions' => ['Executive daily summary', 'Check General Ledger balance'],
            ];
        }

        // 6. Executive Daily Summary / Fallback
        $clientsCnt  = (int)$db->query("SELECT COUNT(*) FROM clients")->fetchColumn();
        $activeLoans = (int)$db->query("SELECT COUNT(*) FROM loans WHERE status IN ('Disbursed','Defaulted')")->fetchColumn();
        $totSav      = (float)$db->query("SELECT COALESCE(SUM(balance),0) FROM savings_accounts WHERE status = 'Active'")->fetchColumn();
        $revWhere    = self::hasColumn($db, 'payment_transactions', 'is_reversed') ? 'AND is_reversed = 0' : '';
        $todayRep    = (float)$db->query("SELECT COALESCE(SUM(amount),0) FROM payment_transactions WHERE DATE(payment_date) = CURDATE() {$revWhere}")->fetchColumn();
        $aging       = LedgerService::getParAgingReport();
        $tb          = LedgerService::isReady() ? LedgerService::getTrialBalance() : null;

        $reply = "Executive Live Snapshot (Role: {$role}):\n"
            . "• Clients: {$clientsCnt} | Active Loans: {$activeLoans}\n"
            . "• Active Portfolio: TZS " . number_format((float)$aging['total_portfolio'], 0) . " (PAR 30: " . number_format((float)$aging['par30_pct'], 1) . "%)\n"
            . "• Total Active Savings: TZS " . number_format($totSav, 0) . "\n"
            . "• Repayments Collected Today: TZS " . number_format($todayRep, 0) . "\n"
            . ($tb ? "• General Ledger: " . ($tb['balanced'] ? 'Balanced ✓' : 'Imbalance ⚠') : '')
            . "\n\nTap a quick action below or ask about PAR 30, overdue borrowers, GL balance, pending approvals, high-risk clients, or anomalies.";

        return [
            'reply'       => $reply,
            'actions'     => [
                ['label' => 'Accounting & GL', 'url' => 'accounting'],
                ['label' => 'AI & Data Lab', 'url' => 'ai'],
            ],
            'suggestions' => $defaultChips,
        ];
    }
}

