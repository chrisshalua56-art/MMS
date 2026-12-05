<?php
namespace App\Services;

class PaymentGatewayService {

    const PROVIDERS = [
        'M-Pesa'       => 'Vodacom',
        'Halopesa'     => 'Halotel',
        'Airtel Money' => 'Airtel',
        'T-Pesa'       => 'TTCL',
        'Mixx by Yass' => 'Mixx',
    ];

    /**
     * Initiate a push payment (e.g. STK push) to a client's phone.
     * Note: Push requests are asynchronous and MUST NOT immediately settle ledger balances.
     */
    public static function initiatePush($provider, $phoneNumber, $amount, $reference) {
        if (!array_key_exists($provider, self::PROVIDERS)) {
            throw new \Exception("Unsupported payment provider: {$provider}");
        }
        if ((float)$amount <= 0) {
            throw new \Exception("Invalid payment amount.");
        }

        $transactionId = strtoupper(bin2hex(random_bytes(6)));

        error_log("Initiating {$provider} push for {$phoneNumber} | Amount: {$amount} | Ref: {$reference} | Txn: {$transactionId}");

        return [
            'status'         => 'PENDING',
            'transaction_id' => $transactionId,
            'provider'       => $provider,
            'message'        => "Payment request sent to {$provider}. Your account will update once payment is confirmed.",
        ];
    }

    /**
     * Verify incoming webhook request using shared secret or HMAC-SHA256 signature.
     */
    public static function verifyWebhookSignature(string $rawBody): bool {
        $config = require __DIR__ . '/../../config/database.php';
        $secret = $config['webhook_secret'] ?? '';
        if ($secret === '') {
            return false;
        }

        $providedSecret = $_SERVER['HTTP_X_WEBHOOK_SECRET'] ?? '';
        if ($providedSecret !== '' && hash_equals($secret, $providedSecret)) {
            return true;
        }

        $providedSig = $_SERVER['HTTP_X_WEBHOOK_SIGNATURE'] ?? '';
        if ($providedSig !== '') {
            $expected = hash_hmac('sha256', $rawBody, $secret);
            if (hash_equals($expected, $providedSig)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Process an incoming authenticated API callback from a payment provider.
     */
    public static function processCallback($provider, $payload) {
        if (!is_array($payload)) {
            throw new \Exception("Invalid JSON payload.");
        }

        $logFile = __DIR__ . '/../../logs/webhook.log';
        if (!is_dir(dirname($logFile))) {
            mkdir(dirname($logFile), 0750, true);
        }
        $timestamp = date('Y-m-d H:i:s');
        file_put_contents($logFile, "[$timestamp] Received callback from {$provider}: " . json_encode($payload) . PHP_EOL, FILE_APPEND);

        if ($provider === 'AfricasTalking') {
            $rawStatus = strtolower((string)($payload['status'] ?? ''));
            $status = ($rawStatus === 'success') ? 'SUCCESS' : 'FAILED';

            $amountRaw = (string)($payload['value'] ?? '0');
            $amount = floatval(preg_replace('/[^0-9.]/', '', $amountRaw));
            $reference = (string)($payload['clientAccount'] ?? ($payload['metadata']['reference'] ?? ''));

            return [
                'status'           => $status,
                'amount'           => $amount,
                'reference'        => $reference,
                'provider_receipt' => (string)($payload['transactionId'] ?? ''),
                'raw_payload'      => $payload,
            ];
        }

        // Generic provider format — honor the actual payload status (never hardcode SUCCESS)
        $rawStatus = strtoupper(trim((string)($payload['status'] ?? 'FAILED')));
        $status = in_array($rawStatus, ['SUCCESS', 'COMPLETED', 'PAID'], true) ? 'SUCCESS' : 'FAILED';

        return [
            'status'           => $status,
            'amount'           => floatval($payload['amount'] ?? 0),
            'reference'        => trim((string)($payload['reference'] ?? '')),
            'provider_receipt' => trim((string)($payload['receipt'] ?? '')),
            'raw_payload'      => $payload,
        ];
    }
}
