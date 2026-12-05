<?php
namespace App\Controllers;

use Core\Auth;
use App\Models\Client;
use App\Models\Loan;
use App\Models\Savings;

class ClientPortalController {
    private const MAX_UPLOAD_BYTES = 5242880; // 5 MB
    private const ALLOWED_UPLOAD_MIMES = [
        'image/jpeg'      => ['jpg', 'jpeg'],
        'image/png'       => ['png'],
        'application/pdf' => ['pdf'],
    ];

    private static function csvSafe($value): string {
        $str = (string)($value ?? '');
        if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $str;
        }
        return $str;
    }

    private function validateUpload(array $file): ?string {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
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

    public function dashboard() {
        Auth::requireClientLogin();

        $clientId    = $_SESSION['client_id'];
        $clientModel = new Client();
        $loanModel   = new Loan();

        $clientInfo = $clientModel->find($clientId);
        $loans      = $clientModel->getClientLoans($clientId);

        $loanRepayments = [];
        if (is_array($loans)) {
            foreach ($loans as $loan) {
                if (isset($loan['id'])) {
                    $loanRepayments[$loan['id']] = $loanModel->getRepayments($loan['id']);
                }
            }
        }

        $savings     = $clientModel->getClientSavings($clientId);
        $investments = $clientModel->getClientInvestments($clientId);

        $pageTitle = "Client Dashboard";
        $view = 'dashboard.php';
        require __DIR__ . '/../../views/client/layout.php';
    }

    public function viewLoan() {
        Auth::requireClientLogin();

        $clientId = $_SESSION['client_id'];
        $loanId   = (int)($_GET['id'] ?? 0);

        if ($loanId <= 0) {
            header('Location: ' . url('client/dashboard'));
            exit;
        }

        $loanModel = new Loan();
        $loan = $loanModel->findWithClient($loanId);

        if (!$loan || (int)$loan['client_id'] !== (int)$clientId) {
            http_response_code(403);
            die("Unauthorized access to this loan.");
        }

        $repayments = $loanModel->getRepayments($loanId);

        $totalDue  = 0.0;
        $totalPaid = 0.0;
        foreach ($repayments as $rep) {
            $totalDue  += (float)$rep['amount_due'] + (float)($rep['penalty_amount'] ?? 0);
            $totalPaid += (float)($rep['amount_paid'] ?? 0);
        }
        $amountRemaining = max(0.0, $totalDue - $totalPaid);

        $pageTitle = "Loan Details - " . $loan['loan_number'];
        $view = 'loan_view.php';
        require __DIR__ . '/../../views/client/layout.php';
    }

    public function loanStatus() {
        Auth::requireClientLogin();

        $clientId = $_SESSION['client_id'];
        $loanId   = (int)($_GET['id'] ?? 0);

        if ($loanId <= 0) {
            header('Location: ' . url('client/dashboard'));
            exit;
        }

        $loanModel = new Loan();
        $loan = $loanModel->findWithClient($loanId);

        if (!$loan || (int)$loan['client_id'] !== (int)$clientId) {
            http_response_code(403);
            die("Unauthorized access.");
        }

        $pageTitle = "Application Status - " . ($loan['loan_number'] ?? 'Loan');
        $view = 'loan_status.php';
        require __DIR__ . '/../../views/client/layout.php';
    }

    public function receipt() {
        Auth::requireClientLogin();

        $clientId = $_SESSION['client_id'];
        $txnId    = (int)($_GET['txn'] ?? 0);

        if ($txnId <= 0) {
            header('Location: ' . url('client/dashboard'));
            exit;
        }

        $db = \Core\Database::getInstance();

        $stmt = $db->prepare(
            "SELECT pt.*, r.loan_id, r.installment_number, r.due_date,
                    l.loan_number, l.loan_type, l.client_id,
                    c.first_name, c.last_name, c.id_number
             FROM payment_transactions pt
             JOIN repayments r ON pt.repayment_id = r.id
             JOIN loans l ON r.loan_id = l.id
             JOIN clients c ON l.client_id = c.id
             WHERE pt.id = ?"
        );
        $stmt->execute([$txnId]);
        $transaction = $stmt->fetch();

        if (!$transaction || (int)$transaction['client_id'] !== (int)$clientId) {
            http_response_code(403);
            die("Receipt not found or access denied.");
        }

        $pageTitle = "Payment Receipt";
        $view = 'receipt.php';
        require __DIR__ . '/../../views/client/layout.php';
    }

    public function viewSavings() {
        Auth::requireClientLogin();

        $clientId = $_SESSION['client_id'];
        $db = \Core\Database::getInstance();

        $stmt = $db->prepare("SELECT * FROM savings_accounts WHERE client_id = ?");
        $stmt->execute([$clientId]);
        $account = $stmt->fetch();

        if (!$account) {
            header('Location: ' . url('client/dashboard'));
            exit;
        }

        $stmt = $db->prepare(
            "SELECT * FROM savings_transactions WHERE account_id = ? ORDER BY created_at DESC LIMIT 50"
        );
        $stmt->execute([$account['id']]);
        $transactions = $stmt->fetchAll();

        $stmt = $db->prepare(
            "SELECT COALESCE(SUM(amount), 0) as total_interest FROM savings_transactions WHERE account_id = ? AND transaction_type = 'Interest'"
        );
        $stmt->execute([$account['id']]);
        $totalInterest = $stmt->fetch()['total_interest'];

        $pageTitle = "My Savings Account";
        $view = 'savings_view.php';
        require __DIR__ . '/../../views/client/layout.php';
    }

    /**
     * Initiate a client loan repayment request.
     * Security: Verifies repayment ownership (prevents IDOR) and NEVER self-credits ledger balances
     * before verified gateway callback or staff reconciliation.
     */
    public function payLoan() {
        Auth::requireClientLogin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . url('client/dashboard'));
            exit;
        }

        $clientId       = (int)$_SESSION['client_id'];
        $repaymentId    = (int)($_POST['repayment_id'] ?? 0);
        $loanId         = (int)($_POST['loan_id'] ?? 0);
        $amount         = round((float)($_POST['amount'] ?? 0), 2);
        $paymentMethod  = trim($_POST['payment_method'] ?? '');
        $transactionRef = trim($_POST['transaction_ref'] ?? '');

        if ($repaymentId <= 0 || $loanId <= 0 || $amount <= 0) {
            header('Location: ' . url('client/loan?id=' . $loanId . '&error=InvalidInput'));
            exit;
        }

        $db = \Core\Database::getInstance();

        // Ownership & state check joining repayments -> loans (fixes IDOR on repayment_id)
        $stmt = $db->prepare(
            "SELECT r.*, l.client_id, l.status as loan_status, c.phone
             FROM repayments r
             JOIN loans l ON r.loan_id = l.id
             JOIN clients c ON l.client_id = c.id
             WHERE r.id = ? AND r.loan_id = ? AND l.client_id = ?"
        );
        $stmt->execute([$repaymentId, $loanId, $clientId]);
        $rep = $stmt->fetch();

        if (!$rep) {
            http_response_code(403);
            die("Unauthorized payment attempt.");
        }
        if (!in_array($rep['loan_status'], ['Disbursed', 'Defaulted'], true) || $rep['status'] === 'Paid') {
            header('Location: ' . url('client/loan?id=' . $loanId . '&error=RepaymentNotPayable'));
            exit;
        }

        if (array_key_exists($paymentMethod, \App\Services\PaymentGatewayService::PROVIDERS)) {
            $phone = trim($_POST['phone'] ?? '');
            if ($phone === '') {
                $phone = $rep['phone'] ?? '';
            }
            try {
                $pushResponse = \App\Services\PaymentGatewayService::initiatePush($paymentMethod, $phone, $amount, "REP-{$repaymentId}");
                $ref = $pushResponse['transaction_id'];
                $prModel = new \App\Models\PaymentRequest();
                $prModel->create([
                    'client_id'             => $clientId,
                    'request_type'          => 'Loan Repayment',
                    'loan_id'               => $loanId,
                    'repayment_id'          => $repaymentId,
                    'amount'                => $amount,
                    'payment_method'        => $paymentMethod,
                    'transaction_reference' => $ref,
                    'phone'                 => $phone,
                ]);
                \App\Models\Audit::log(
                    'Client Payment Push Initiated',
                    "Client ID: {$clientId} initiated {$paymentMethod} STK Push ({$amount}) for REP-{$repaymentId}. Ref: {$ref} (queued for verification)"
                );
                header('Location: ' . url('client/loan?id=' . $loanId . '&pending=1&ref=' . urlencode($ref)));
                exit;
            } catch (\Exception $e) {
                \App\Models\Audit::log('Client Payment Error', $e->getMessage());
                header('Location: ' . url('client/loan?id=' . $loanId . '&error=PaymentGatewayError'));
                exit;
            }
        }

        // Non-STK methods (e.g. Bank Transfer): queue in pending_payment_requests for cashier verification
        $prModel = new \App\Models\PaymentRequest();
        $prModel->create([
            'client_id'             => $clientId,
            'request_type'          => 'Loan Repayment',
            'loan_id'               => $loanId,
            'repayment_id'          => $repaymentId,
            'amount'                => $amount,
            'payment_method'        => $paymentMethod ?: 'Bank Transfer',
            'transaction_reference' => $transactionRef ?: null,
            'phone'                 => $rep['phone'] ?? null,
        ]);
        \App\Models\Audit::log(
            'Client Payment Submitted',
            "Client ID: {$clientId} submitted {$paymentMethod} payment notice ({$amount}) for REP-{$repaymentId}. Ref: {$transactionRef} (queued for cashier verification)"
        );
        header('Location: ' . url('client/loan?id=' . $loanId . '&pending=1'));
        exit;
    }

    /**
     * Allow a client to pay their own active loan directly from their own unlocked savings balance.
     */
    public function payLoanFromSavings() {
        Auth::requireClientLogin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . url('client/dashboard'));
            exit;
        }

        $clientId    = (int)$_SESSION['client_id'];
        $loanId      = (int)($_POST['loan_id'] ?? 0);
        $repaymentId = (int)($_POST['repayment_id'] ?? 0);
        $amount      = round((float)($_POST['amount'] ?? 0), 2);

        $db = \Core\Database::getInstance();
        $chk = $db->prepare(
            "SELECT r.id FROM repayments r JOIN loans l ON r.loan_id = l.id
             WHERE r.id = ? AND r.loan_id = ? AND l.client_id = ? AND l.status IN ('Disbursed','Defaulted')"
        );
        $chk->execute([$repaymentId, $loanId, $clientId]);
        if (!$chk->fetch()) {
            http_response_code(403);
            die("Unauthorized payment attempt.");
        }

        $loanModel = new Loan();
        if ($loanModel->payFromSavings($loanId, $repaymentId, $amount, null)) {
            \App\Models\Audit::log('Client Paid Loan From Savings', "Client ID: {$clientId} paid TZS {$amount} toward Loan ID: {$loanId} from savings.");
            header('Location: ' . url('client/loan?id=' . $loanId . '&paid_savings=1'));
            exit;
        }

        header('Location: ' . url('client/loan?id=' . $loanId . '&error=InsufficientSavings'));
        exit;
    }

    public function applyLoan() {
        Auth::requireClientLogin();

        $clientId    = (int)$_SESSION['client_id'];
        $error       = null;
        $clientModel = new Client();
        $db          = \Core\Database::getInstance();

        $client = $clientModel->find($clientId);

        $productsStmt = $db->query("SELECT * FROM loan_products WHERE status = 'Active'");
        $loanProducts = $productsStmt->fetchAll();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $firstName  = trim($_POST['first_name']  ?? '');
            $middleName = trim($_POST['middle_name'] ?? '');
            $lastName   = trim($_POST['last_name']   ?? '');
            $phone      = trim($_POST['phone']       ?? '');
            $email      = trim($_POST['email']       ?? '');
            $address    = trim($_POST['address']     ?? '');

            $loanProductId = (int)($_POST['loan_product_id'] ?? 0);
            $amount        = round((float)($_POST['amount'] ?? 0), 2);
            $purpose       = trim($_POST['purpose'] ?? '');

            $prodStmt = $db->prepare("SELECT * FROM loan_products WHERE id = ? AND status = 'Active'");
            $prodStmt->execute([$loanProductId]);
            $product = $prodStmt->fetch();

            if (!$product) {
                $error = "Invalid loan product selected.";
            } elseif ($amount < (float)$product['min_amount'] || $amount > (float)$product['max_amount']) {
                $error = "Requested amount is outside the allowed range for this product (" . number_format((float)$product['min_amount']) . " to " . number_format((float)$product['max_amount']) . " TZS).";
            } elseif ($amount <= 0 || $purpose === '' || $firstName === '' || $lastName === '') {
                $error = "Please fill out all required fields with valid values.";
            } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = "Please enter a valid email address.";
            } else {
                // Check email uniqueness if client changed email
                if ($email !== '' && strcasecmp($email, (string)($client['email'] ?? '')) !== 0) {
                    $dupEmail = $db->prepare("SELECT id FROM clients WHERE email = ? AND id != ?");
                    $dupEmail->execute([$email, $clientId]);
                    if ($dupEmail->fetch()) {
                        $error = "That email address is already registered to another account.";
                    }
                }
            }

            if ($error === null) {
                // Honor the selected loan product's configured terms (rate, term, frequency)
                $loanType     = Loan::normalizeLoanType(str_replace(' Loan', '', (string)$product['name']));
                $interestRate = (float)$product['interest_rate'];
                $termMonths   = max(1, (int)$product['term_months']);
                $frequency    = (string)($product['repayment_frequency'] ?? 'Monthly');

                try {
                    $db->beginTransaction();

                    $tinNumber = trim($_POST['tin_number'] ?? '');
                    // Do NOT allow self-overwriting id_number after registration
                    $updateClientStmt = $db->prepare(
                        "UPDATE clients SET first_name=?, middle_name=?, last_name=?, tin_number=?, phone=?, email=?, address=? WHERE id=?"
                    );
                    $updateClientStmt->execute([
                        $firstName,
                        $middleName ?: null,
                        $lastName,
                        $tinNumber ?: null,
                        $phone,
                        $email ?: $client['email'],
                        $address,
                        $clientId,
                    ]);

                    $uploadDir = __DIR__ . '/../../public/uploads/kyc/';
                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0755, true);
                    }

                    $processUpload = function(string $fileInputName, string $docType) use ($clientId, $uploadDir, $db) {
                        if (isset($_FILES[$fileInputName]) && $_FILES[$fileInputName]['error'] === UPLOAD_ERR_OK) {
                            $ext = $this->validateUpload($_FILES[$fileInputName]);
                            if ($ext !== null) {
                                $origName    = basename($_FILES[$fileInputName]['name']);
                                $newFileName = $clientId . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
                                $dest        = $uploadDir . $newFileName;
                                if (move_uploaded_file($_FILES[$fileInputName]['tmp_name'], $dest)) {
                                    $stmt = $db->prepare("INSERT INTO client_documents (client_id, document_type, document_name, file_path) VALUES (?, ?, ?, ?)");
                                    $stmt->execute([$clientId, $docType, $origName, '/uploads/kyc/' . $newFileName]);
                                }
                            }
                        }
                    };

                    $processUpload('id_document', 'Identity Proof');
                    $processUpload('business_document', 'Business Facility');

                    $loanModel = new Loan();

                    $data = [
                        'client_id'     => $clientId,
                        'product_id'    => $product['id'],
                        'loan_type'     => $loanType,
                        'amount'        => $amount,
                        'interest_rate' => $interestRate,
                        'term_months'   => $termMonths,
                        'purpose'       => $purpose,
                        'status'        => 'Requested',
                    ];

                    $loanId = $loanModel->create($data);

                    if ($loanId) {
                        $updateStmt = $db->prepare("UPDATE loans SET applied_online = 1 WHERE id = ?");
                        $updateStmt->execute([$loanId]);

                        // Generate provisional schedule matching the selected loan product's terms
                        // (re-anchored to disbursement_date automatically when disbursed)
                        $schedule = \App\Services\LoanService::generateFlatSchedule($amount, $interestRate, $termMonths, $frequency);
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

                        $guarantorName         = trim($_POST['guarantor_name']         ?? '');
                        $guarantorIdNumber     = trim($_POST['guarantor_id_number']    ?? '');
                        $guarantorPhone        = trim($_POST['guarantor_phone']        ?? '');
                        $guarantorRelationship = trim($_POST['guarantor_relationship'] ?? '');
                        $guarantorAddress      = trim($_POST['guarantor_address']      ?? '');
                        $guarantorOccupation   = trim($_POST['guarantor_occupation']   ?? '');

                        if ($guarantorName && $guarantorIdNumber) {
                            $loanModel->addGuarantor($loanId, [
                                'guarantor_name'      => $guarantorName,
                                'guarantor_id_number' => $guarantorIdNumber,
                                'guarantor_phone'     => $guarantorPhone,
                                'guarantor_address'   => $guarantorAddress . ($guarantorOccupation ? ' | Kazi: ' . $guarantorOccupation : ''),
                                'relationship'        => $guarantorRelationship,
                            ]);
                        }

                        $collateralType        = trim($_POST['collateral_type'] ?? '');
                        $collateralValue       = max(0.0, floatval($_POST['collateral_value'] ?? 0));
                        $collateralDescription = trim($_POST['collateral_description'] ?? '');

                        if ($collateralType) {
                            $collateralDocPath = '';
                            if (isset($_FILES['collateral_document']) && $_FILES['collateral_document']['error'] === UPLOAD_ERR_OK) {
                                $ext = $this->validateUpload($_FILES['collateral_document']);
                                if ($ext !== null) {
                                    $newFileName = 'coll_' . $loanId . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
                                    $dest = $uploadDir . $newFileName;
                                    if (move_uploaded_file($_FILES['collateral_document']['tmp_name'], $dest)) {
                                        $collateralDocPath = 'uploads/kyc/' . $newFileName;
                                    }
                                }
                            }
                            $loanModel->addCollateral($loanId, $collateralType, $collateralDescription, $collateralValue, $collateralDocPath);
                        }

                        \App\Models\Audit::log('Online Loan Application', "Client ID: $clientId submitted online loan application ID: $loanId (Product ID: {$product['id']})");

                        $db->commit();

                        $client = $clientModel->find($clientId);
                        if ($client) {
                            \App\Services\NotificationService::notifyLoanApplicationReceived($client, $amount);
                        }

                        header('Location: ' . url('client/dashboard?success=1'));
                        exit;
                    } else {
                        $db->rollBack();
                        $error = "Failed to submit loan application. Please try again.";
                    }
                } catch (\Exception $e) {
                    $db->rollBack();
                    error_log("Online loan application error: " . $e->getMessage());
                    $error = "System error during application. Please try again.";
                }
            }
        }

        $pageTitle = "Apply for Loan";
        $view = 'apply_loan.php';
        require __DIR__ . '/../../views/client/layout.php';
    }

    public function myLoans() {
        Auth::requireClientLogin();

        $clientId = $_SESSION['client_id'];
        $clientModel = new Client();

        $clientInfo = $clientModel->find($clientId);
        $loans = $clientModel->getClientLoans($clientId);

        $pageTitle = "My Loans";
        $view = 'my_loans.php';
        require __DIR__ . '/../../views/client/layout.php';
    }

    public function paymentHistory() {
        Auth::requireClientLogin();

        $clientId = $_SESSION['client_id'];
        $db = \Core\Database::getInstance();

        $stmt = $db->prepare(
            "SELECT pt.*, r.loan_id, r.installment_number, l.loan_number, l.loan_type
             FROM payment_transactions pt
             JOIN repayments r ON pt.repayment_id = r.id
             JOIN loans l ON r.loan_id = l.id
             WHERE l.client_id = ?
             ORDER BY pt.created_at DESC"
        );
        $stmt->execute([$clientId]);
        $payments = $stmt->fetchAll();

        $clientModel = new Client();
        $clientInfo = $clientModel->find($clientId);

        $pageTitle = "Payment History";
        $view = 'payment_history.php';
        require __DIR__ . '/../../views/client/layout.php';
    }

    public function profile() {
        Auth::requireClientLogin();

        $clientId = (int)$_SESSION['client_id'];
        $clientModel = new Client();
        $clientInfo = $clientModel->find($clientId);
        $success = null;
        $error = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $firstName  = trim($_POST['first_name']  ?? '');
            $middleName = trim($_POST['middle_name'] ?? '');
            $lastName   = trim($_POST['last_name']   ?? '');
            $phone      = trim($_POST['phone']       ?? '');
            $email      = trim($_POST['email']       ?? '');
            $address    = trim($_POST['address']     ?? '');

            if ($firstName === '' || $lastName === '') {
                $error = "First name and last name are required.";
            } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = "Please enter a valid email address.";
            } else {
                $db = \Core\Database::getInstance();
                if ($email !== '') {
                    $dup = $db->prepare("SELECT id FROM clients WHERE email = ? AND id != ?");
                    $dup->execute([$email, $clientId]);
                    if ($dup->fetch()) {
                        $error = "That email address is already in use by another account.";
                    }
                }

                if ($error === null) {
                    $stmt = $db->prepare(
                        "UPDATE clients SET first_name=?, middle_name=?, last_name=?, phone=?, email=?, address=? WHERE id=?"
                    );
                    if ($stmt->execute([$firstName, $middleName ?: null, $lastName, $phone, $email ?: null, $address, $clientId])) {
                        $success = "Profile updated successfully!";
                        $clientInfo = $clientModel->find($clientId);
                    } else {
                        $error = "Failed to update profile.";
                    }
                }
            }
        }

        $pageTitle = "My Profile";
        $view = 'profile.php';
        require __DIR__ . '/../../views/client/layout.php';
    }

    public function support() {
        Auth::requireClientLogin();

        $clientId = $_SESSION['client_id'];
        $clientModel = new Client();
        $clientInfo = $clientModel->find($clientId);

        $pageTitle = "Help & Support";
        $view = 'support.php';
        require __DIR__ . '/../../views/client/layout.php';
    }

    /**
     * Initiate a client savings deposit request.
     * Security: NEVER self-credits savings balance directly; funds are credited only
     * upon verified gateway callback (SAV-<accountId>) or teller confirmation.
     */
    public function depositSavings() {
        Auth::requireClientLogin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . url('client/savings'));
            exit;
        }

        $clientId       = (int)$_SESSION['client_id'];
        $amount         = round((float)($_POST['amount'] ?? 0), 2);
        $paymentMethod  = trim($_POST['payment_method'] ?? '');
        $transactionRef = trim($_POST['transaction_ref'] ?? '');
        $phone          = trim($_POST['phone'] ?? '');

        if ($amount <= 0 || $paymentMethod === '') {
            header('Location: ' . url('client/savings?error=InvalidInput'));
            exit;
        }

        $db = \Core\Database::getInstance();

        $stmt = $db->prepare(
            "SELECT sa.*, c.phone as client_phone
             FROM savings_accounts sa
             JOIN clients c ON sa.client_id = c.id
             WHERE sa.client_id = ?"
        );
        $stmt->execute([$clientId]);
        $account = $stmt->fetch();

        if (!$account || $account['status'] !== 'Active') {
            header('Location: ' . url('client/dashboard?error=NoSavingsAccount'));
            exit;
        }

        $accountId = (int)$account['id'];

        if (array_key_exists($paymentMethod, \App\Services\PaymentGatewayService::PROVIDERS)) {
            if ($phone === '') {
                $phone = $account['client_phone'] ?? '';
            }
            try {
                $pushResponse = \App\Services\PaymentGatewayService::initiatePush($paymentMethod, $phone, $amount, "SAV-{$accountId}");
                $ref = $pushResponse['transaction_id'];
                $prModel = new \App\Models\PaymentRequest();
                $prModel->create([
                    'client_id'             => $clientId,
                    'request_type'          => 'Savings Deposit',
                    'savings_account_id'    => $accountId,
                    'amount'                => $amount,
                    'payment_method'        => $paymentMethod,
                    'transaction_reference' => $ref,
                    'phone'                 => $phone,
                ]);
                \App\Models\Audit::log(
                    'Client Savings Deposit Push Initiated',
                    "Client ID: {$clientId} initiated {$paymentMethod} STK Push ({$amount}) for SAV-{$accountId}. Ref: {$ref} (queued for verification)"
                );
                header('Location: ' . url('client/savings?pending=1&ref=' . urlencode($ref)));
                exit;
            } catch (\Exception $e) {
                \App\Models\Audit::log('Client Savings Deposit Error', $e->getMessage());
                header('Location: ' . url('client/savings?error=PaymentGatewayError'));
                exit;
            }
        }

        // Bank Transfer or manual deposit notice — queued in pending_payment_requests for cashier verification
        $prModel = new \App\Models\PaymentRequest();
        $prModel->create([
            'client_id'             => $clientId,
            'request_type'          => 'Savings Deposit',
            'savings_account_id'    => $accountId,
            'amount'                => $amount,
            'payment_method'        => $paymentMethod ?: 'Bank Transfer',
            'transaction_reference' => $transactionRef ?: null,
            'phone'                 => $account['client_phone'] ?? null,
        ]);
        \App\Models\Audit::log(
            'Client Savings Deposit Submitted',
            "Client ID: {$clientId} submitted {$paymentMethod} deposit notice ({$amount}) for SAV-{$accountId}. Ref: {$transactionRef} (queued for verification)"
        );
        header('Location: ' . url('client/savings?pending=1'));
        exit;
    }

    public function downloadStatement() {
        Auth::requireClientLogin();

        $clientId = $_SESSION['client_id'];
        $db = \Core\Database::getInstance();

        $stmt = $db->prepare(
            "SELECT st.created_at, 'Savings Account' as source, sa.account_number as reference,
                    st.transaction_type as type, st.amount, st.balance_after as balance, st.remarks
             FROM savings_transactions st
             JOIN savings_accounts sa ON st.account_id = sa.id
             WHERE sa.client_id = ?
             ORDER BY st.created_at DESC"
        );
        $stmt->execute([$clientId]);
        $savingsTxns = $stmt->fetchAll();

        $stmt = $db->prepare(
            "SELECT pt.created_at, 'Loan Account' as source, l.loan_number as reference,
                    CONCAT('Repayment Installment #', r.installment_number) as type,
                    pt.amount, NULL as balance, CONCAT('Via ', pt.payment_method) as remarks
             FROM payment_transactions pt
             JOIN repayments r ON pt.repayment_id = r.id
             JOIN loans l ON r.loan_id = l.id
             WHERE l.client_id = ?
             ORDER BY pt.created_at DESC"
        );
        $stmt->execute([$clientId]);
        $loanTxns = $stmt->fetchAll();

        $allTxns = array_merge($savingsTxns, $loanTxns);
        usort($allTxns, function($a, $b) {
            return strcmp($b['created_at'], $a['created_at']);
        });

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="statement_' . date('Y-m-d') . '.csv"');

        $output = fopen('php://output', 'w');
        fputcsv($output, ['Date', 'Account Source', 'Reference / Account #', 'Transaction Type', 'Amount (TZS)', 'Savings Balance (TZS)', 'Remarks']);

        foreach ($allTxns as $t) {
            fputcsv($output, [
                self::csvSafe(date('Y-m-d H:i:s', strtotime($t['created_at']))),
                self::csvSafe($t['source']),
                self::csvSafe($t['reference']),
                self::csvSafe($t['type']),
                number_format((float)$t['amount'], 2),
                $t['balance'] !== null ? number_format((float)$t['balance'], 2) : '—',
                self::csvSafe($t['remarks'] ?? '—'),
            ]);
        }
        fclose($output);
        exit;
    }

    public function settings() {
        Auth::requireClientLogin();

        $clientId = $_SESSION['client_id'];
        $clientModel = new Client();
        $clientInfo = $clientModel->find($clientId);
        $success = null;
        $error = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $currentPassword = $_POST['current_password'] ?? '';
            $newPassword     = $_POST['new_password'] ?? '';
            $confirmPassword = $_POST['confirm_password'] ?? '';

            if (!empty($currentPassword) && !empty($newPassword) && !empty($confirmPassword)) {
                if (password_verify($currentPassword, $clientInfo['password'])) {
                    if ($newPassword === $confirmPassword) {
                        if (strlen($newPassword) >= 8) {
                            $db = \Core\Database::getInstance();
                            $hashed = password_hash($newPassword, PASSWORD_DEFAULT);
                            $stmt = $db->prepare("UPDATE clients SET password = ?, remember_token = NULL WHERE id = ?");
                            if ($stmt->execute([$hashed, $clientId])) {
                                $success = "Password updated successfully!";
                                $clientInfo = $clientModel->find($clientId);
                                \App\Models\Audit::log('Client Password Change', "Client ID: {$clientId} changed password.");
                            } else {
                                $error = "Failed to update password. Try again.";
                            }
                        } else {
                            $error = "New password must be at least 8 characters long.";
                        }
                    } else {
                        $error = "New password and confirmation do not match.";
                    }
                } else {
                    $error = "Incorrect current password.";
                }
            } else {
                $error = "All password fields are required.";
            }
        }

        $pageTitle = "Account Settings";
        $view = 'settings.php';
        require __DIR__ . '/../../views/client/layout.php';
    }

    public function aiChat() {
        Auth::requireClientLogin();
        header('Content-Type: application/json; charset=UTF-8');

        $clientId = (int)($_SESSION['client_id'] ?? 0);
        $message  = trim((string)($_POST['message'] ?? ''));

        if ($clientId <= 0) {
            http_response_code(401);
            echo json_encode(['success' => false, 'error' => 'Session expired. Please sign in again.']);
            exit;
        }
        if ($message === '' || mb_strlen($message, 'UTF-8') > 500) {
            http_response_code(422);
            echo json_encode(['success' => false, 'error' => 'Please enter a message (up to 500 characters).']);
            exit;
        }

        try {
            $data = \App\Services\AIService::clientAssistantReply($clientId, $message);
            $actions = [];
            foreach ($data['actions'] ?? [] as $act) {
                $actions[] = [
                    'label' => (string)$act['label'],
                    'url'   => url((string)$act['url']),
                ];
            }
            echo json_encode([
                'success'     => true,
                'reply'       => $data['reply'] ?? '',
                'actions'     => $actions,
                'suggestions' => $data['suggestions'] ?? [],
            ]);
        } catch (\Throwable $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Assistant is temporarily unavailable. Please try again.']);
        }
        exit;
    }
}
