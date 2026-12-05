<?php

namespace App\Controllers;

use App\Models\Loan;
use App\Models\Client;
use App\Services\LoanService;
use App\Services\NotificationService;
use App\Services\PaymentGatewayService;
use Core\Auth;
use Core\Settings;

class LoanController {
    private const MAX_UPLOAD_BYTES = 5242880; // 5 MB
    private const ALLOWED_UPLOAD_MIMES = [
        'image/jpeg'      => ['jpg', 'jpeg'],
        'image/png'       => ['png'],
        'application/pdf' => ['pdf'],
    ];

    private function validateUpload(array $file): ?string {
        if ($file['error'] !== UPLOAD_ERR_OK) {
            return null;
        }
        if (($file['size'] ?? 0) <= 0 || $file['size'] > self::MAX_UPLOAD_BYTES) {
            return null;
        }
        $ext = strtolower(pathinfo(basename($file['name']), PATHINFO_EXTENSION));
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        if (!isset(self::ALLOWED_UPLOAD_MIMES[$mime]) || !in_array($ext, self::ALLOWED_UPLOAD_MIMES[$mime], true)) {
            return null;
        }
        return $ext;
    }

    public function index() {
        Auth::requireLogin();

        $loanModel = new Loan();
        $loans = $loanModel->all();

        $pageTitle = "Loan Management";
        require __DIR__ . '/../../views/loans/index.php';
    }

    public function apply() {
        Auth::requireRole(['Admin', 'Manager', 'Loan Officer']);

        $clientModel = new Client();
        $clients = $clientModel->all();
        $db = \Core\Database::getInstance();
        $loanProducts = $db->query("SELECT * FROM loan_products WHERE status = 'Active' ORDER BY name ASC")->fetchAll();
        $error = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $clientId     = (int)($_POST['client_id'] ?? 0);
            $productId    = !empty($_POST['product_id']) ? (int)$_POST['product_id'] : null;
            $loanType     = trim($_POST['loan_type'] ?? 'Personal');
            $amount         = round((float)($_POST['amount'] ?? 0), 2);
            $originationFee = round(max(0.0, (float)($_POST['origination_fee'] ?? 0)), 2);
            $interestRate   = (float)($_POST['interest_rate'] ?? Settings::getFloat('default_interest_rate', 15.0));
            $termMonths     = (int)($_POST['term_months'] ?? 0);
            $purpose        = trim($_POST['purpose'] ?? '');
            $scheduleType   = ($_POST['schedule_type'] ?? 'flat') === 'reducing' ? 'reducing' : 'flat';
            $frequency      = 'Monthly';

            $minLoan = Settings::getFloat('min_loan_amount', 10000);
            $maxLoan = Settings::getFloat('max_loan_amount', 10000000);

            if ($productId) {
                $pStmt = $db->prepare("SELECT * FROM loan_products WHERE id = ? AND status = 'Active'");
                $pStmt->execute([$productId]);
                $prod = $pStmt->fetch();
                if ($prod) {
                    $minLoan   = (float)$prod['min_amount'];
                    $maxLoan   = (float)$prod['max_amount'];
                    $frequency = (string)($prod['repayment_frequency'] ?? 'Monthly');
                } else {
                    $productId = null;
                }
            }

            $client = $clientModel->find($clientId);
            if (!$client || ($client['status'] ?? 'Active') !== 'Active') {
                $error = "Please select an active client.";
            } elseif ($amount < $minLoan || $amount > $maxLoan) {
                $error = "Loan amount must be between " . number_format($minLoan) . " and " . number_format($maxLoan) . " TZS.";
            } elseif ($interestRate < 0 || $interestRate > 200) {
                $error = "Interest rate must be between 0% and 200%.";
            } elseif ($termMonths < 1 || $termMonths > 120) {
                $error = "Loan term must be between 1 and 120 months.";
            } else {
                $loanModel = new Loan();
                $data = [
                    'client_id'       => $clientId,
                    'product_id'      => $productId,
                    'loan_type'       => $loanType,
                    'amount'          => $amount,
                    'origination_fee' => $originationFee,
                    'interest_rate'   => $interestRate,
                    'term_months'     => $termMonths,
                    'schedule_type'   => $scheduleType,
                    'purpose'         => $purpose,
                    'status'          => 'Requested',
                ];

                $loanId = $loanModel->create($data);

                if ($loanId) {
                    $schedule = ($scheduleType === 'reducing')
                        ? LoanService::generateReducingSchedule($amount, $interestRate, $termMonths, $frequency)
                        : LoanService::generateFlatSchedule($amount, $interestRate, $termMonths, $frequency);

                    foreach ($schedule as $installment) {
                        $loanModel->createRepayment([
                            'loan_id'            => $loanId,
                            'installment_number' => $installment['installment_number'],
                            'principal_due'      => $installment['principal_due'],
                            'interest_due'       => $installment['interest_due'],
                            'amount_due'         => $installment['amount_due'],
                            'due_date'           => $installment['due_date'],
                            'status'             => 'Pending',
                        ]);
                    }

                    \App\Models\Audit::log('Loan Application', "Created loan application ID: $loanId");
                    header('Location: ' . url('loans/view?id=' . $loanId));
                    exit;
                }
                $error = "Failed to create loan application.";
            }
        }

        $pageTitle = "Loan Application";
        require __DIR__ . '/../../views/loans/apply.php';
    }

    public function view() {
        Auth::requireLogin();

        $id = $_GET['id'] ?? null;
        if (!$id) {
            header('Location: ' . url('loans'));
            exit;
        }

        $loanModel = new Loan();
        $loan = $loanModel->findWithClient($id);

        if (!$loan) {
            http_response_code(404);
            die("Loan not found");
        }

        $repayments = $loanModel->getRepayments($id);
        $collateral = $loanModel->getCollateral($id);
        $guarantors = $loanModel->getGuarantors($id);
        $payments   = $loanModel->getLoanPayments($id);
        $payoffQuote = $loanModel->getEarlyPayoffQuote($id);

        $savingsModel  = new \App\Models\Savings();
        $clientSavings = $savingsModel->getByClientId($loan['client_id']);

        $noteModel = new \App\Models\LoanNote();
        $notes = $noteModel->getByLoanId($id);

        $aiRisk = \App\Services\AIService::predictLoanRisk((int)$id);

        $pageTitle = "Loan Details - " . $loan['loan_number'];
        require __DIR__ . '/../../views/loans/view.php';
    }

    public function appraise() {
        Auth::requireRole(['Admin', 'Manager', 'Loan Officer']);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . url('loans'));
            exit;
        }

        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $loanModel = new Loan();
            if ($loanModel->updateStatus($id, 'Appraised', $_SESSION['user_id'] ?? null)) {
                \App\Models\Audit::log('Loan Appraisal', "Appraised loan ID: $id");
            }
        }

        header('Location: ' . url('loans/view?id=' . $id));
        exit;
    }

    public function approve() {
        // Segregation of duties: only Manager or Admin may approve loans
        Auth::requireRole(['Manager', 'Admin']);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . url('loans'));
            exit;
        }

        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $loanModel = new Loan();
            $loan = $loanModel->findWithClient($id);
            if ($loan && ($loan['kyc_status'] ?? 'Pending') !== 'Verified') {
                header('Location: ' . url('loans/view?id=' . $id . '&error=kyc_unverified'));
                exit;
            }
            if ($loanModel->updateStatus($id, 'Approved', $_SESSION['user_id'] ?? null)) {
                \App\Models\Audit::log('Loan Approval', "Approved loan ID: $id");

                if ($loan) {
                    $clientModel = new Client();
                    $client = $clientModel->find($loan['client_id']);
                    if ($client) {
                        NotificationService::notifyLoanApproval($client, $loan['amount']);
                    }
                }
            }
        }

        header('Location: ' . url('loans/view?id=' . $id));
        exit;
    }

    public function reject() {
        Auth::requireRole(['Admin', 'Manager']);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . url('loans'));
            exit;
        }

        $id = (int)($_POST['id'] ?? 0);
        $feedback = trim($_POST['feedback'] ?? '');

        if ($id > 0) {
            $loanModel = new Loan();
            if ($loanModel->updateStatus($id, 'Rejected', $_SESSION['user_id'] ?? null)) {
                $db = \Core\Database::getInstance();
                $stmt = $db->prepare("UPDATE loans SET officer_feedback = ? WHERE id = ?");
                $stmt->execute([$feedback, $id]);

                \App\Models\Audit::log('Loan Rejection', "Rejected loan ID: $id. Feedback: $feedback");

                $loan = $loanModel->findWithClient($id);
                if ($loan) {
                    $clientModel = new Client();
                    $client = $clientModel->find($loan['client_id']);
                    if ($client) {
                        NotificationService::notifyLoanRejection($client, $loan['amount'], $feedback);
                    }
                }
            }
        }

        header('Location: ' . url('loans/view?id=' . $id));
        exit;
    }

    public function disburse() {
        // Segregation of duties: disbursement limited to Cashier, Manager, or Admin
        Auth::requireRole(['Manager', 'Admin', 'Cashier']);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . url('loans'));
            exit;
        }

        $id        = (int)($_POST['id'] ?? 0);
        $channel   = trim($_POST['disbursement_channel'] ?? 'Cash');
        $reference = trim($_POST['disbursement_reference'] ?? '');
        $feeInput  = isset($_POST['origination_fee']) && $_POST['origination_fee'] !== '' ? round(max(0.0, (float)$_POST['origination_fee']), 2) : null;

        if ($id > 0) {
            $loanModel = new Loan();
            $loan = $loanModel->findWithClient($id);
            if ($loan && ($loan['kyc_status'] ?? 'Pending') !== 'Verified') {
                header('Location: ' . url('loans/view?id=' . $id . '&error=kyc_unverified'));
                exit;
            }
            if ($loanModel->disburse($id, date('Y-m-d'), $_SESSION['user_id'] ?? null, $channel, $reference, $feeInput)) {
                \App\Models\Audit::log('Loan Disbursement', "Disbursed loan ID: $id via {$channel}" . ($reference ? " (Ref: {$reference})" : ''));

                if ($loan) {
                    $clientModel = new Client();
                    $client = $clientModel->find($loan['client_id']);
                    if ($client) {
                        NotificationService::notifyLoanDisbursement($client, $loan['amount']);
                    }
                }
                header('Location: ' . url('loans/view?id=' . $id . '&msg=disbursed'));
                exit;
            }
            header('Location: ' . url('loans/view?id=' . $id . '&error=disburse_failed'));
            exit;
        }

        header('Location: ' . url('loans/view?id=' . $id));
        exit;
    }

    public function pay() {
        Auth::requireRole(['Admin', 'Manager', 'Cashier']);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . url('loans'));
            exit;
        }

        $repaymentId    = (int)($_POST['repayment_id'] ?? 0);
        $loanId         = (int)($_POST['loan_id'] ?? 0);
        $amount         = round((float)($_POST['amount'] ?? 0), 2);
        $paymentMethod  = trim($_POST['payment_method'] ?? 'Cash');
        $transactionRef = trim($_POST['transaction_ref'] ?? '');

        if ($repaymentId > 0 && $loanId > 0 && $amount > 0) {
            $loanModel = new Loan();
            $userId = $_SESSION['user_id'] ?? null;

            // Verify repayment belongs to the requested loan
            $db = \Core\Database::getInstance();
            $checkStmt = $db->prepare("SELECT id FROM repayments WHERE id = ? AND loan_id = ?");
            $checkStmt->execute([$repaymentId, $loanId]);
            if (!$checkStmt->fetch()) {
                header('Location: ' . url('loans/view?id=' . $loanId . '&error=InvalidRepayment'));
                exit;
            }

            // If teller initiated an async Mobile Money STK push without an existing external receipt,
            // initiate push and wait for authenticated gateway callback (do NOT falsely mark paid upfront).
            if (array_key_exists($paymentMethod, PaymentGatewayService::PROVIDERS) && $transactionRef === '') {
                $loan = $loanModel->findWithClient($loanId);
                $phone = $loan['phone'] ?? '';
                try {
                    $pushResponse = PaymentGatewayService::initiatePush($paymentMethod, $phone, $amount, "REP-{$repaymentId}");
                    $pushRef = $pushResponse['transaction_id'];
                    \App\Models\Audit::log('Payment Push Initiated', "{$paymentMethod} STK Push sent to {$phone}. Ref: {$pushRef} (awaiting callback confirmation)");
                    header('Location: ' . url('loans/view?id=' . $loanId . '&msg=push_sent'));
                    exit;
                } catch (\Exception $e) {
                    \App\Models\Audit::log('Payment Error', $e->getMessage());
                    header('Location: ' . url('loans/view?id=' . $loanId . '&error=PaymentGatewayError'));
                    exit;
                }
            }

            $success = $loanModel->recordPayment($repaymentId, $amount, $paymentMethod, $transactionRef, $userId);

            if ($success) {
                \App\Models\Audit::log('Loan Payment', "Recorded payment of $amount for repayment ID: $repaymentId via {$paymentMethod}");

                $loan = $loanModel->findWithClient($loanId);
                if ($loan) {
                    $clientModel = new Client();
                    $client = $clientModel->find($loan['client_id']);
                    if ($client) {
                        $repayments = $loanModel->getRepayments($loanId);
                        $balance = 0.0;
                        foreach ($repayments as $r) {
                            if ($r['status'] !== 'Paid') {
                                $balance += max(0.0, ((float)$r['amount_due'] + (float)$r['penalty_amount']) - (float)$r['amount_paid']);
                            }
                        }
                        NotificationService::notifyLoanRepayment($client, $amount, $balance);
                    }
                }
            }
        }

        header('Location: ' . url('loans/view?id=' . $loanId));
        exit;
    }

    public function payFromSavings() {
        Auth::requireRole(['Admin', 'Manager', 'Cashier']);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . url('loans'));
            exit;
        }

        $loanId      = (int)($_POST['loan_id'] ?? 0);
        $repaymentId = (int)($_POST['repayment_id'] ?? 0);
        $amount      = round((float)($_POST['amount'] ?? 0), 2);
        $userId      = $_SESSION['user_id'] ?? null;

        if ($loanId > 0 && $repaymentId > 0 && $amount > 0) {
            $loanModel = new Loan();
            if ($loanModel->payFromSavings($loanId, $repaymentId, $amount, $userId ? (int)$userId : null)) {
                \App\Models\Audit::log('Loan Payment From Savings', "Paid TZS {$amount} for Loan ID: {$loanId} from client savings.");
                header('Location: ' . url('loans/view?id=' . $loanId . '&msg=paid_savings'));
                exit;
            }
        }

        header('Location: ' . url('loans/view?id=' . $loanId . '&error=savings_payment_failed'));
        exit;
    }

    public function reversePayment() {
        Auth::requireRole(['Admin', 'Manager']);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . url('loans'));
            exit;
        }

        $txnId  = (int)($_POST['transaction_id'] ?? 0);
        $loanId = (int)($_POST['loan_id'] ?? 0);
        $reason = trim($_POST['reason'] ?? 'Erroneous entry');
        $userId = $_SESSION['user_id'] ?? null;

        if ($txnId > 0 && $loanId > 0) {
            $loanModel = new Loan();
            if ($loanModel->reversePayment($txnId, $reason, $userId ? (int)$userId : null)) {
                header('Location: ' . url('loans/view?id=' . $loanId . '&msg=payment_reversed'));
                exit;
            }
        }

        header('Location: ' . url('loans/view?id=' . $loanId . '&error=reverse_failed'));
        exit;
    }

    public function writeOff() {
        Auth::requireRole(['Admin', 'Manager']);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . url('loans'));
            exit;
        }

        $loanId = (int)($_POST['loan_id'] ?? 0);
        $reason = trim($_POST['reason'] ?? '');
        $userId = $_SESSION['user_id'] ?? null;

        if ($loanId > 0 && $reason !== '') {
            $loanModel = new Loan();
            if ($loanModel->writeOff($loanId, $reason, $userId ? (int)$userId : null)) {
                header('Location: ' . url('loans/view?id=' . $loanId . '&msg=written_off'));
                exit;
            }
        }

        header('Location: ' . url('loans/view?id=' . $loanId . '&error=writeoff_failed'));
        exit;
    }

    public function addCollateral() {
        Auth::requireRole(['Admin', 'Manager', 'Loan Officer']);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $loanId = (int)($_POST['loan_id'] ?? 0);
            $loanModel = new Loan();

            $docPath = '';
            if (isset($_FILES['collateral_document']) && $_FILES['collateral_document']['error'] === UPLOAD_ERR_OK) {
                $ext = $this->validateUpload($_FILES['collateral_document']);
                if ($ext !== null) {
                    $uploadDir = __DIR__ . '/../../public/uploads/kyc/';
                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0755, true);
                    }
                    $newFileName = 'coll_staff_' . $loanId . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
                    if (move_uploaded_file($_FILES['collateral_document']['tmp_name'], $uploadDir . $newFileName)) {
                        $docPath = 'uploads/kyc/' . $newFileName;
                    }
                }
            }

            $success = $loanModel->addCollateral(
                $loanId,
                trim($_POST['collateral_type'] ?? ''),
                trim($_POST['description'] ?? ''),
                max(0.0, (float)($_POST['estimated_value'] ?? 0)),
                $docPath
            );

            if ($success) {
                \App\Models\Audit::log('Collateral Added', "Added collateral to loan ID: $loanId");
            }

            header('Location: ' . url('loans/view?id=' . $loanId));
            exit;
        }

        header('Location: ' . url('loans'));
        exit;
    }

    public function addGuarantor() {
        Auth::requireRole(['Admin', 'Manager', 'Loan Officer']);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $loanId = (int)($_POST['loan_id'] ?? 0);
            $loanModel = new Loan();

            $data = [
                'guarantor_name'      => trim($_POST['guarantor_name'] ?? ''),
                'guarantor_id_number' => trim($_POST['guarantor_id_number'] ?? ''),
                'guarantor_phone'     => trim($_POST['guarantor_phone'] ?? ''),
                'guarantor_address'   => trim($_POST['guarantor_address'] ?? ''),
                'relationship'        => trim($_POST['relationship'] ?? ''),
            ];

            if ($loanId > 0 && $data['guarantor_name'] !== '' && $data['guarantor_id_number'] !== '') {
                if ($loanModel->addGuarantor($loanId, $data)) {
                    \App\Models\Audit::log('Guarantor Added', "Added guarantor to loan ID: $loanId");
                }
            }

            header('Location: ' . url('loans/view?id=' . $loanId));
            exit;
        }

        header('Location: ' . url('loans'));
        exit;
    }

    public function restructure() {
        Auth::requireRole(['Manager', 'Admin']);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $loanId          = (int)($_POST['loan_id'] ?? 0);
            $newInterestRate = (float)($_POST['new_interest_rate'] ?? 0);
            $newTermMonths   = (int)($_POST['new_term_months'] ?? 0);
            $scheduleType    = $_POST['schedule_type'] ?? 'flat';

            $success = LoanService::restructureLoan($loanId, $newInterestRate, $newTermMonths, $scheduleType);

            if ($success) {
                header('Location: ' . url('loans/view?id=' . $loanId . '&msg=restructured'));
            } else {
                header('Location: ' . url('loans/view?id=' . $loanId . '&error=restructure_failed'));
            }
            exit;
        }
    }

    public function addNote() {
        Auth::requireLogin();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $loanId   = (int)($_POST['loan_id'] ?? 0);
            $noteType = trim($_POST['note_type'] ?? 'General');
            $note     = trim($_POST['note'] ?? '');
            $userId   = $_SESSION['user_id'] ?? null;

            if ($loanId > 0 && $note !== '') {
                $noteModel = new \App\Models\LoanNote();
                $success = $noteModel->create([
                    'loan_id'   => $loanId,
                    'user_id'   => $userId,
                    'note_type' => $noteType,
                    'note'      => $note,
                ]);

                if ($success) {
                    \App\Models\Audit::log('Loan Note Added', "Added $noteType note to loan ID: $loanId");
                }
            }

            header('Location: ' . url('loans/view?id=' . $loanId));
            exit;
        }
    }
}
