<?php

namespace App\Controllers;

use Core\Auth;
use Core\Database;
use Core\Settings;

class SystemSettingsController {

    private $db;

    private const BOOLEAN_KEYS = ['sms_enabled', 'email_enabled', 'backup_enabled', 'maintenance_mode'];
    private const ALLOWED_KEYS = [
        'institution_name', 'institution_email', 'institution_phone', 'institution_address',
        'currency_code', 'currency_symbol',
        'default_interest_rate', 'penalty_rate', 'min_loan_amount', 'max_loan_amount',
        'sms_enabled', 'email_enabled', 'backup_enabled', 'maintenance_mode'
    ];

    public function __construct() {
        $this->db = Database::getInstance();
    }

    public function index() {
        Auth::requireLogin();
        Auth::requireRole('Admin');

        $stmt = $this->db->query("SELECT * FROM system_settings ORDER BY setting_key");
        $settings = $stmt->fetchAll();

        $grouped = [
            'general'       => [],
            'financial'     => [],
            'notifications' => [],
            'system'        => [],
        ];

        foreach ($settings as $setting) {
            $key = $setting['setting_key'];
            if (in_array($key, ['institution_name', 'institution_email', 'institution_phone', 'institution_address', 'currency_code', 'currency_symbol'], true)) {
                $grouped['general'][] = $setting;
            } elseif (in_array($key, ['default_interest_rate', 'penalty_rate', 'min_loan_amount', 'max_loan_amount'], true)) {
                $grouped['financial'][] = $setting;
            } elseif (in_array($key, ['sms_enabled', 'email_enabled'], true)) {
                $grouped['notifications'][] = $setting;
            } else {
                $grouped['system'][] = $setting;
            }
        }

        $pageTitle = "System Settings";
        $successMsg = $_SESSION['success_msg'] ?? null;
        $errorMsg = $_SESSION['error_msg'] ?? null;
        unset($_SESSION['success_msg'], $_SESSION['error_msg']);

        require __DIR__ . '/../../views/settings/index.php';
    }

    public function update() {
        Auth::requireLogin();
        Auth::requireRole('Admin');
        \Core\CSRF::validateRequest();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . url('settings'));
            exit;
        }

        try {
            $updateStmt = $this->db->prepare(
                "UPDATE system_settings SET setting_value = ? WHERE setting_key = ?"
            );

            // Explicitly process all boolean toggles (unchecked checkboxes are omitted from $_POST)
            foreach (self::BOOLEAN_KEYS as $boolKey) {
                $val = isset($_POST[$boolKey]) ? '1' : '0';
                $updateStmt->execute([$val, $boolKey]);
            }

            // Process non-boolean whitelisted keys
            foreach (self::ALLOWED_KEYS as $key) {
                if (in_array($key, self::BOOLEAN_KEYS, true)) {
                    continue;
                }
                if (array_key_exists($key, $_POST)) {
                    $value = trim((string)$_POST[$key]);
                    $updateStmt->execute([$value, $key]);
                }
            }

            Settings::clearCache();
            \App\Models\Audit::log('System Settings Updated', 'Updated system configuration');

            $_SESSION['success_msg'] = 'System settings updated successfully!';
        } catch (\Exception $e) {
            error_log("System settings update failed: " . $e->getMessage());
            $_SESSION['error_msg'] = 'Failed to update settings.';
        }

        header('Location: ' . url('settings'));
        exit;
    }
}
