<?php
namespace App\Services;

use Core\Settings;

class NotificationService {
    private static function getLogDir() {
        $dir = __DIR__ . '/../../logs';
        if (!is_dir($dir)) {
            mkdir($dir, 0750, true);
        }
        return $dir;
    }

    private static function currencySymbol(): string {
        return (string)Settings::get('currency_symbol', 'TZS');
    }

    /**
     * Send an SMS notification using Africa's Talking (respects sms_enabled setting and timeout).
     */
    public static function sendSMS($phone, $message) {
        if (empty($phone)) {
            return false;
        }
        if (!Settings::getBool('sms_enabled', false)) {
            return false;
        }

        $logFile = self::getLogDir() . '/sms.log';
        $timestamp = date('Y-m-d H:i:s');
        $logEntry = "[$timestamp] TO: {$phone} | MESSAGE: {$message}" . PHP_EOL;
        file_put_contents($logFile, $logEntry, FILE_APPEND);

        $username = getenv('AT_USERNAME') ?: 'sandbox';
        $apiKey   = getenv('AT_API_KEY') ?: '';

        if ($apiKey === '') {
            file_put_contents($logFile, "[$timestamp] Skipped API call: AT_API_KEY not configured." . PHP_EOL, FILE_APPEND);
            return false;
        }

        try {
            if (!str_starts_with($phone, '+')) {
                $phone = '+255' . ltrim($phone, '0');
            }

            $url = ($username === 'sandbox')
                ? 'https://api.sandbox.africastalking.com/version1/messaging'
                : 'https://api.africastalking.com/version1/messaging';

            $data = http_build_query([
                'username' => $username,
                'to'       => $phone,
                'message'  => $message
            ]);

            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
            curl_setopt($ch, CURLOPT_TIMEOUT, 5);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Accept: application/json',
                'apiKey: ' . $apiKey
            ]);

            $response = curl_exec($ch);
            $error = curl_error($ch);
            curl_close($ch);

            if ($error) {
                file_put_contents($logFile, "[$timestamp] cURL Error: " . $error . PHP_EOL, FILE_APPEND);
                return false;
            }

            file_put_contents($logFile, "[$timestamp] AT Response: " . $response . PHP_EOL, FILE_APPEND);
            return true;
        } catch (\Exception $e) {
            file_put_contents($logFile, "[$timestamp] Internal Error: " . $e->getMessage() . PHP_EOL, FILE_APPEND);
            return false;
        }
    }

    /**
     * Send an Email notification (redacts sensitive reset tokens in log output).
     */
    public static function sendEmail($email, $subject, $message, bool $containsSensitiveToken = false) {
        if (empty($email)) {
            return false;
        }
        if (!Settings::getBool('email_enabled', true)) {
            return false;
        }

        $logFile = self::getLogDir() . '/email.log';
        $timestamp = date('Y-m-d H:i:s');
        $loggedBody = $containsSensitiveToken ? '[REDACTED - SENSITIVE TOKEN]' : $message;
        $logEntry = "[$timestamp] TO: {$email} | SUBJECT: {$subject} | MESSAGE: {$loggedBody}" . PHP_EOL;
        file_put_contents($logFile, $logEntry, FILE_APPEND);

        // Attempt PHP mail() if configured (silently falls back to log in local dev)
        $from = (string)Settings::get('institution_email', 'no-reply@mms.com');
        $headers = "From: {$from}\r\nContent-Type: text/plain; charset=UTF-8\r\n";
        @mail($email, $subject, $message, $headers);

        return true;
    }

    public static function notifyLoanApproval($client, $loanAmount) {
        $cur = self::currencySymbol();
        $msg = "Dear {$client['first_name']}, your loan of {$cur} " . number_format((float)$loanAmount, 2) . " has been approved.";
        self::sendSMS($client['phone'] ?? '', $msg);
        self::sendEmail($client['email'] ?? '', "Loan Approved", $msg);
    }

    public static function notifyLoanDisbursement($client, $loanAmount) {
        $cur = self::currencySymbol();
        $msg = "Dear {$client['first_name']}, your loan of {$cur} " . number_format((float)$loanAmount, 2) . " has been disbursed to your account.";
        self::sendSMS($client['phone'] ?? '', $msg);
        self::sendEmail($client['email'] ?? '', "Loan Disbursed", $msg);
    }

    public static function notifyOverduePayment($client, $loanId, $amount) {
        $cur = self::currencySymbol();
        $msg = "URGENT: Dear {$client['first_name']}, your payment of {$cur} " . number_format((float)$amount, 2) . " for Loan #{$loanId} is overdue. Please make a payment immediately to avoid penalties.";
        self::sendSMS($client['phone'] ?? '', $msg);
        self::sendEmail($client['email'] ?? '', "Overdue Payment Alert", $msg);
    }

    public static function notifyLoanRepayment($client, $amount, $balance) {
        $cur = self::currencySymbol();
        $msg = "Thank you {$client['first_name']}. We received your payment of {$cur} " . number_format((float)$amount, 2) . ". New loan balance is {$cur} " . number_format((float)$balance, 2) . ".";
        self::sendSMS($client['phone'] ?? '', $msg);
        self::sendEmail($client['email'] ?? '', "Payment Received", $msg);
    }

    public static function notifySavingsDeposit($client, $amount, $balance) {
        $cur = self::currencySymbol();
        $msg = "Dear {$client['first_name']}, a deposit of {$cur} " . number_format((float)$amount, 2) . " was added to your savings. New balance: {$cur} " . number_format((float)$balance, 2) . ".";
        self::sendSMS($client['phone'] ?? '', $msg);
        self::sendEmail($client['email'] ?? '', "Savings Deposit", $msg);
    }

    public static function notifyLoanRejection($client, $loanAmount, $feedback) {
        $cur = self::currencySymbol();
        $msg = "Dear {$client['first_name']}, your loan request of {$cur} " . number_format((float)$loanAmount, 2) . " has been rejected. Reason/Feedback: " . $feedback;
        self::sendSMS($client['phone'] ?? '', $msg);
        self::sendEmail($client['email'] ?? '', "Loan Application Rejected", $msg);
    }

    public static function notifyLoanApplicationReceived($client, $loanAmount) {
        $cur = self::currencySymbol();
        $msg = "Dear {$client['first_name']}, your loan application of {$cur} " . number_format((float)$loanAmount, 2) . " has been received. A Loan Officer will review your request shortly. You can track the status in your portal.";
        self::sendSMS($client['phone'] ?? '', $msg);
        self::sendEmail($client['email'] ?? '', "Loan Application Received", $msg);
    }

    public static function notifyUpcomingRepayment($client, $amount, $dueDate, $loanNumber) {
        $cur = self::currencySymbol();
        $msg = "Reminder: Dear {$client['first_name']}, your loan repayment of {$cur} " . number_format((float)$amount, 2) . " for Loan {$loanNumber} is due on {$dueDate}. Please ensure funds are available.";
        self::sendSMS($client['phone'] ?? '', $msg);
        self::sendEmail($client['email'] ?? '', "Repayment Reminder - " . $loanNumber, $msg);
    }

    public static function notifySavingsWithdrawal($client, $amount, $balance) {
        $cur = self::currencySymbol();
        $msg = "Dear {$client['first_name']}, a withdrawal of {$cur} " . number_format((float)$amount, 2) . " was processed from your savings. New balance: {$cur} " . number_format((float)$balance, 2) . ".";
        self::sendSMS($client['phone'] ?? '', $msg);
        self::sendEmail($client['email'] ?? '', "Savings Withdrawal", $msg);
    }
}
