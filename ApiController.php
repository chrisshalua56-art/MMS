<?php
namespace App\Controllers;

use App\Services\PaymentGatewayService;
use Core\Auth;

class ApiController {
    /**
     * Authenticated webhook callback for mobile-money / payment gateways.
     * Requires X-Webhook-Secret or X-Webhook-Signature (HMAC-SHA256) header.
     */
    public function callback() {
        header('Content-Type: application/json');

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            http_response_code(405);
            echo json_encode(['status' => 'ERROR', 'message' => 'Method Not Allowed']);
            return;
        }

        $rawBody = file_get_contents('php://input') ?: '';
        if (!PaymentGatewayService::verifyWebhookSignature($rawBody)) {
            http_response_code(401);
            \App\Models\Audit::log('Webhook Auth Failed', 'Rejected unauthenticated /api/callback request.');
            echo json_encode(['status' => 'ERROR', 'message' => 'Unauthorized webhook request']);
            return;
        }

        $payload = json_decode($rawBody, true);
        if (!is_array($payload)) {
            http_response_code(400);
            echo json_encode(['status' => 'ERROR', 'message' => 'Invalid JSON payload']);
            return;
        }

        $provider = trim((string)($_GET['provider'] ?? 'AfricasTalking'));

        try {
            $result = PaymentGatewayService::processCallback($provider, $payload);

            if ($result['status'] === 'SUCCESS') {
                $reference = $result['reference'];
                $amount    = round((float)$result['amount'], 2);
                $receipt   = trim((string)$result['provider_receipt']);

                if ($amount <= 0 || $receipt === '') {
                    http_response_code(400);
                    echo json_encode(['status' => 'ERROR', 'message' => 'Missing positive amount or provider receipt']);
                    return;
                }

                $db = \Core\Database::getInstance();

                if (str_starts_with($reference, 'REP-')) {
                    $repaymentId = (int)substr($reference, 4);
                    $loanModel = new \App\Models\Loan();

                    $stmt = $db->prepare("SELECT loan_id FROM repayments WHERE id = ?");
                    $stmt->execute([$repaymentId]);
                    $rep = $stmt->fetch();

                    if ($rep) {
                        $loanId = $rep['loan_id'];
                        $success = $loanModel->recordPayment($repaymentId, $amount, $provider, $receipt, null);

                        if ($success) {
                            \App\Models\Audit::log('Payment Callback', "Auto-recorded payment of $amount for repayment ID: $repaymentId via {$provider}. Ref: {$receipt}");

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
                        }
                    }
                } elseif (str_starts_with($reference, 'SAV-')) {
                    $accountId = (int)substr($reference, 4);
                    $savingsModel = new \App\Models\Savings();

                    // Idempotency check on savings deposit receipt reference
                    $refMarker = "(Ref: {$receipt})";
                    $dupStmt = $db->prepare("SELECT id FROM savings_transactions WHERE account_id = ? AND remarks LIKE ? LIMIT 1");
                    $dupStmt->execute([$accountId, '%' . $refMarker . '%']);
                    if (!$dupStmt->fetch()) {
                        $remarks = "Verified mobile money deposit via {$provider} {$refMarker}";
                        if ($savingsModel->recordTransaction($accountId, 'Deposit', $amount, $remarks)) {
                            \App\Models\Audit::log('Savings Callback', "Auto-credited {$amount} to savings account ID: {$accountId} via {$provider}. Ref: {$receipt}");
                            $account = $savingsModel->find($accountId);
                            if ($account) {
                                $clientModel = new \App\Models\Client();
                                $client = $clientModel->find($account['client_id']);
                                if ($client) {
                                    \App\Services\NotificationService::notifySavingsDeposit($client, $amount, $account['balance']);
                                }
                            }
                        }
                    }
                }
            }

            echo json_encode(['status' => 'OK', 'message' => 'Callback processed']);
        } catch (\Exception $e) {
            http_response_code(400);
            echo json_encode(['status' => 'ERROR', 'message' => $e->getMessage()]);
        }
    }

    /**
     * Require authenticated session (staff or client) and avoid global srand() side effects.
     */
    private function requireAuthenticatedCaller(): void {
        if (!Auth::isLoggedIn() && !Auth::isClientLoggedIn()) {
            http_response_code(401);
            echo json_encode(['status' => 'ERROR', 'message' => 'Authentication required']);
            exit;
        }
    }

    public function verifyNida() {
        header('Content-Type: application/json');
        $this->requireAuthenticatedCaller();

        $nida = trim($_GET['nida'] ?? '');
        if (empty($nida)) {
            echo json_encode(['status' => 'ERROR', 'message' => 'NIDA number is required']);
            exit;
        }

        $cleanNida = str_replace('-', '', $nida);
        if (strlen($cleanNida) !== 20 || !ctype_digit($cleanNida)) {
            echo json_encode(['status' => 'ERROR', 'message' => 'Invalid NIDA format. Must be 20 digits.']);
            exit;
        }

        $year = substr($cleanNida, 0, 4);
        if (intval($year) < 1920 || intval($year) > 2010) {
            $year = '1990';
        }
        $month = substr($cleanNida, 4, 2);
        if (intval($month) < 1 || intval($month) > 12) {
            $month = '05';
        }
        $day = substr($cleanNida, 6, 2);
        if (intval($day) < 1 || intval($day) > 28) {
            $day = '18';
        }

        $firstNames = ['Juma', 'Amani', 'Neema', 'Baraka', 'Rehema', 'Emanuel', 'Fatuma', 'Mussa', 'Halima', 'Said'];
        $lastNames  = ['Mushi', 'Kassim', 'Saria', 'Komba', 'Shabani', 'Lema', 'Mwita', 'Chambo', 'Kazi', 'Temu'];
        $genders    = ['Male', 'Female'];

        // Pure deterministic hash indexing without mutating global PRNG state
        $hash = abs(crc32($cleanNida));
        $fName  = $firstNames[$hash % count($firstNames)];
        $lName  = $lastNames[(int)($hash / 10) % count($lastNames)];
        $mName  = $lastNames[(int)($hash / 100) % count($lastNames)];
        $gender = $genders[$hash % 2];
        $dob    = "{$year}-{$month}-{$day}";

        echo json_encode([
            'status'       => 'SUCCESS',
            'sandbox_mock' => true,
            'data'         => [
                'first_name'    => $fName,
                'middle_name'   => $mName,
                'last_name'     => $lName,
                'date_of_birth' => $dob,
                'gender'        => $gender,
                'address'       => 'Kariakoo, Dar es Salaam',
            ],
        ]);
        exit;
    }

    public function verifyTin() {
        header('Content-Type: application/json');
        $this->requireAuthenticatedCaller();

        $tin = trim($_GET['tin'] ?? '');
        if (empty($tin)) {
            echo json_encode(['status' => 'ERROR', 'message' => 'TIN number is required']);
            exit;
        }

        $cleanTin = str_replace('-', '', $tin);
        if (strlen($cleanTin) !== 9 || !ctype_digit($cleanTin)) {
            echo json_encode(['status' => 'ERROR', 'message' => 'Invalid TIN format. Must be 9 digits.']);
            exit;
        }

        $businessNames = ['Juma General Traders', 'Chakula Kwanza Cafe', 'Mwanza Hardware Store', 'Lindi Agri-Business', 'Pwani Fish Supply', 'Temeke Auto Spares'];
        $types         = ['Retail', 'Restaurant', 'Hardware', 'Agriculture', 'Wholesale', 'Services'];
        $locations     = ['Dar es Salaam', 'Mwanza', 'Arusha', 'Dodoma', 'Mbeya', 'Morogoro'];

        $hash    = abs(crc32($cleanTin));
        $bizName = $businessNames[$hash % count($businessNames)];
        $bizType = $types[(int)($hash / 7) % count($types)];
        $bizLoc  = $locations[(int)($hash / 49) % count($locations)] . ', Tanzania';

        echo json_encode([
            'status'       => 'SUCCESS',
            'sandbox_mock' => true,
            'data'         => [
                'business_name'     => $bizName,
                'business_type'     => $bizType,
                'business_location' => $bizLoc,
                'status'            => 'Active',
            ],
        ]);
        exit;
    }
}
