<?php

namespace App\Controllers;

use App\Models\Client;
use App\Models\Savings;
use Core\Auth;

class ClientController {
    private const MAX_UPLOAD_BYTES = 5242880; // 5 MB
    private const ALLOWED_UPLOAD_MIMES = [
        'image/jpeg'      => ['jpg', 'jpeg'],
        'image/png'       => ['png'],
        'application/pdf' => ['pdf'],
    ];

    private function handleUpload(string $field, string $prefix, string $uploadDir, bool $imagesOnly = false): ?string {
        if (!isset($_FILES[$field]) || $_FILES[$field]['error'] !== UPLOAD_ERR_OK) {
            return null;
        }
        $file = $_FILES[$field];
        if (($file['size'] ?? 0) <= 0 || $file['size'] > self::MAX_UPLOAD_BYTES) {
            throw new \RuntimeException("Uploaded file exceeds maximum allowed size (5 MB).");
        }
        $ext = strtolower(pathinfo(basename($file['name']), PATHINFO_EXTENSION));
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);

        $allowed = self::ALLOWED_UPLOAD_MIMES;
        if ($imagesOnly) {
            unset($allowed['application/pdf']);
        }
        if (!isset($allowed[$mime]) || !in_array($ext, $allowed[$mime], true)) {
            throw new \RuntimeException("Forbidden file type for {$field}.");
        }

        $safeName = $prefix . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
        if (!move_uploaded_file($file['tmp_name'], $uploadDir . $safeName)) {
            throw new \RuntimeException("Failed to store uploaded file.");
        }
        return $safeName;
    }

    public function index() {
        Auth::requireLogin();

        $clientModel = new Client();
        $clients = $clientModel->all();

        $pageTitle = "Client Management";
        require __DIR__ . '/../../views/clients/index.php';
    }

    public function create() {
        Auth::requireRole(['Admin', 'Manager', 'Loan Officer']);
        $error = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $clientModel = new Client();

            $firstName = trim($_POST['first_name'] ?? '');
            $lastName  = trim($_POST['last_name'] ?? '');
            $idNumber  = trim($_POST['id_number'] ?? '');
            $email     = trim($_POST['email'] ?? '');

            if ($firstName === '' || $lastName === '' || $idNumber === '') {
                $error = "First name, last name, and National ID are required.";
            } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = "Invalid email address format.";
            } elseif ($clientModel->findByIdNumber($idNumber)) {
                $error = "A client with this National ID already exists.";
            } elseif ($email !== '' && $clientModel->findByEmail($email)) {
                $error = "A client with this email address already exists.";
            } else {
                try {
                    $uploadDir = __DIR__ . '/../../public/uploads/';
                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0755, true);
                    }

                    $idDocPath    = $this->handleUpload('id_document', 'id', $uploadDir, false);
                    $bizPhotoPath = $this->handleUpload('business_photo', 'biz', $uploadDir, true);
                    $carCardPath  = $this->handleUpload('car_card', 'car', $uploadDir, false);

                    $data = [
                        'first_name'          => $firstName,
                        'last_name'           => $lastName,
                        'id_number'           => $idNumber,
                        'nida_number'         => !empty($_POST['nida_number']) ? trim($_POST['nida_number']) : null,
                        'tin_number'          => !empty($_POST['tin_number']) ? trim($_POST['tin_number']) : null,
                        'phone'               => trim($_POST['phone'] ?? ''),
                        'email'               => $email ?: null,
                        'address'             => trim($_POST['address'] ?? ''),
                        'date_of_birth'       => !empty($_POST['date_of_birth']) ? $_POST['date_of_birth'] : null,
                        'gender'              => !empty($_POST['gender']) ? $_POST['gender'] : null,
                        'occupation'          => trim($_POST['occupation'] ?? ''),
                        'employer'            => trim($_POST['employer'] ?? ''),
                        'monthly_income'      => !empty($_POST['monthly_income']) ? max(0.0, (float)$_POST['monthly_income']) : null,
                        'kyc_status'          => 'Pending',
                        'risk_rating'         => in_array($_POST['risk_rating'] ?? 'Medium', ['Low', 'Medium', 'High'], true) ? $_POST['risk_rating'] : 'Medium',
                        'business_name'       => !empty($_POST['business_name']) ? trim($_POST['business_name']) : null,
                        'business_type'       => !empty($_POST['business_type']) ? trim($_POST['business_type']) : null,
                        'business_location'   => !empty($_POST['business_location']) ? trim($_POST['business_location']) : null,
                        'id_document_path'    => $idDocPath,
                        'business_photo_path' => $bizPhotoPath,
                        'car_plate_number'    => !empty($_POST['car_plate_number']) ? trim($_POST['car_plate_number']) : null,
                        'car_model'           => !empty($_POST['car_model']) ? trim($_POST['car_model']) : null,
                        'car_chassis_number'  => !empty($_POST['car_chassis_number']) ? trim($_POST['car_chassis_number']) : null,
                        'car_card_path'       => $carCardPath,
                    ];

                    $clientId = $clientModel->create($data);
                    if ($clientId) {
                        // Auto-open savings account for consistency with online registration
                        $savingsModel = new Savings();
                        if (!$savingsModel->getByClientId($clientId)) {
                            $savingsModel->create($clientId);
                        }

                        \App\Models\Audit::log('Client Registered', "Registered new client: {$data['first_name']} {$data['last_name']} (ID: {$clientId})");
                        header('Location: ' . url('clients/view?id=' . $clientId));
                        exit;
                    }
                    $error = "Failed to register client.";
                } catch (\Throwable $e) {
                    error_log("Client creation failed: " . $e->getMessage());
                    $error = $e->getMessage();
                }
            }
        }

        $pageTitle = "Register New Client";
        require __DIR__ . '/../../views/clients/create.php';
    }

    public function import() {
        Auth::requireRole(['Admin', 'Manager', 'Loan Officer']);

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['csv_file'])) {
            $file = $_FILES['csv_file']['tmp_name'] ?? '';
            $ext = strtolower(pathinfo(basename($_FILES['csv_file']['name'] ?? ''), PATHINFO_EXTENSION));

            if ($ext === 'csv' && is_uploaded_file($file) && ($_FILES['csv_file']['size'] ?? 0) <= self::MAX_UPLOAD_BYTES) {
                $clientModel = new Client();
                $savingsModel = new Savings();
                $handle = fopen($file, "r");
                if ($handle !== false) {
                    fgetcsv($handle, 2000, ","); // Skip header
                    $successCount = 0;

                    while (($data = fgetcsv($handle, 2000, ",")) !== false) {
                        $firstName = trim($data[0] ?? '');
                        $lastName  = trim($data[1] ?? '');
                        $idNumber  = trim($data[2] ?? '');
                        $phone     = trim($data[3] ?? '');
                        $email     = trim($data[4] ?? '');
                        $address   = trim($data[5] ?? '');

                        if ($firstName === '' || $lastName === '' || $idNumber === '') {
                            continue;
                        }
                        if ($clientModel->findByIdNumber($idNumber)) {
                            continue;
                        }
                        if ($email !== '' && (!filter_var($email, FILTER_VALIDATE_EMAIL) || $clientModel->findByEmail($email))) {
                            continue;
                        }

                        $clientData = [
                            'first_name'  => $firstName,
                            'last_name'   => $lastName,
                            'id_number'   => $idNumber,
                            'phone'       => $phone ?: null,
                            'email'       => $email ?: null,
                            'address'     => $address ?: null,
                            'kyc_status'  => 'Pending',
                            'risk_rating' => 'Medium',
                        ];

                        $clientId = $clientModel->create($clientData);
                        if ($clientId) {
                            $savingsModel->create($clientId);
                            $successCount++;
                        }
                    }
                    fclose($handle);
                    \App\Models\Audit::log('Bulk Client Import', "Successfully imported $successCount clients via CSV.");
                }
            }
        }

        header('Location: ' . url('clients'));
        exit;
    }

    public function view() {
        Auth::requireLogin();

        $id = $_GET['id'] ?? null;
        if (!$id) {
            header('Location: ' . url('clients'));
            exit;
        }

        $clientModel = new Client();
        $client = $clientModel->find($id);

        if (!$client) {
            header('Location: ' . url('clients?error=not_found'));
            exit;
        }

        $summary     = $clientModel->getClientSummary($id);
        $loans       = $clientModel->getClientLoans($id);
        $savings     = $clientModel->getClientSavings($id);
        $investments = $clientModel->getClientInvestments($id);

        $pageTitle = "Client Details - " . htmlspecialchars($client['first_name'] . ' ' . $client['last_name']);
        require __DIR__ . '/../../views/clients/view.php';
    }

    public function updateKyc() {
        Auth::requireRole(['Admin', 'Manager']);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id         = (int)($_POST['id'] ?? 0);
            $kycStatus  = $_POST['kyc_status'] ?? 'Pending';
            $riskRating = $_POST['risk_rating'] ?? null;
            $status     = $_POST['status'] ?? null;

            if ($id > 0) {
                $clientModel = new Client();
                if ($clientModel->updateKycStatus($id, $kycStatus, $riskRating, $status)) {
                    \App\Models\Audit::log('Client KYC Updated', "Updated client ID: $id (KYC: {$kycStatus}, Risk: {$riskRating}, Status: {$status})");
                    header('Location: ' . url('clients/view?id=' . $id . '&success=kyc_updated'));
                    exit;
                }
            }
            header('Location: ' . url('clients/view?id=' . $id . '&error=kyc_failed'));
            exit;
        }

        header('Location: ' . url('clients'));
        exit;
    }

    public function resetPassword() {
        Auth::requireRole(['Admin', 'Manager']);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id = (int)($_POST['id'] ?? 0);
            $newPassword = $_POST['new_password'] ?? '';

            if (strlen($newPassword) < 8) {
                header('Location: ' . url('clients/view?id=' . $id . '&error=password_too_short'));
                exit;
            }

            $hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT);

            $db = \Core\Database::getInstance();
            $stmt = $db->prepare("UPDATE clients SET password = ?, remember_token = NULL, reset_token = NULL, reset_expires = NULL WHERE id = ?");
            if ($stmt->execute([$hashedPassword, $id])) {
                \App\Models\Audit::log('Client Password Reset', "Admin/Manager reset password for client ID: $id");
                header('Location: ' . url('clients/view?id=' . $id . '&success=password_reset'));
                exit;
            }
        }

        header('Location: ' . url('clients'));
        exit;
    }
}
