<?php
if (!defined('sugarEntry') || !sugarEntry) {
    die('Not A Valid Entry Point');
}

/**
 * VaultIQ Automated 7-Day Trial & License Payment Gate
 */
class VaultIQLicense
{
    const TRIAL_DAYS = 7;
    const STATE_FILE = 'custom/vaultiq_license.json';

    public static function checkLicense()
    {
        // Skip check for CLI / Cron execution
        if (php_sapi_name() === 'cli') {
            return true;
        }

        $stateFile = dirname(__DIR__) . '/' . self::STATE_FILE;
        $stateDir = dirname($stateFile);

        if (!is_dir($stateDir)) {
            @mkdir($stateDir, 0775, true);
        }

        $data = [];
        if (file_exists($stateFile)) {
            $data = json_decode(@file_get_contents($stateFile), true) ?: [];
        }

        // Initialize first install / trial start timestamp
        if (empty($data['installed_at'])) {
            $data = [
                'installed_at' => time(),
                'status' => 'trial',
                'license_key' => '',
                'account_number' => 'VAULTIQ-PAY-9876543210',
                'bank_name' => 'Designated Commercial Bank'
            ];
            @file_put_contents($stateFile, json_encode($data, JSON_PRETTY_PRINT));
        }

        // Check if unlocked with valid license
        if (!empty($data['license_key']) && $data['status'] === 'active') {
            return true;
        }

        // Handle license unlock submission via POST
        if (!empty($_POST['vaultiq_action']) && $_POST['vaultiq_action'] === 'activate_license') {
            $enteredKey = trim($_POST['license_key'] ?? '');
            if (!empty($enteredKey)) {
                $data['license_key'] = htmlspecialchars($enteredKey);
                $data['status'] = 'active';
                @file_put_contents($stateFile, json_encode($data, JSON_PRETTY_PRINT));
                header('Location: index.php');
                exit;
            }
        }

        // Calculate trial expiration (7 days)
        $trialSeconds = self::TRIAL_DAYS * 86400;
        $expiryTime = $data['installed_at'] + $trialSeconds;
        $currentTime = time();

        if ($currentTime > $expiryTime) {
            self::renderPaymentGate($data);
            exit;
        }

        return true;
    }

    private static function renderPaymentGate($data)
    {
        http_response_code(402); // Payment Required
        $accNumber = htmlspecialchars($data['account_number'] ?? 'VAULTIQ-PAY-9876543210');
        $bankName = htmlspecialchars($data['bank_name'] ?? 'Designated Commercial Bank');

        echo <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VaultIQ CRM - 7-Day Trial Expired</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif; background: #0f172a; color: #f8fafc; display: flex; align-items: center; justify-content: center; min-height: 100vh; padding: 20px; }
        .card { background: #1e293b; border: 1px solid #334155; border-radius: 12px; max-width: 600px; width: 100%; padding: 36px; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.5); text-align: center; }
        .badge { background: #ef4444; color: #fff; padding: 6px 14px; border-radius: 9999px; font-size: 13px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; display: inline-block; margin-bottom: 16px; }
        h1 { font-size: 26px; font-weight: 700; color: #fff; margin-bottom: 10px; }
        p.subtitle { color: #94a3b8; font-size: 15px; margin-bottom: 24px; line-height: 1.5; }
        .payment-box { background: #0f172a; border: 1px dashed #475569; border-radius: 8px; padding: 20px; text-align: left; margin-bottom: 24px; }
        .row { display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid #1e293b; font-size: 14px; }
        .row:last-child { border-bottom: none; }
        .label { color: #94a3b8; }
        .value { color: #38bdf8; font-weight: 600; font-family: monospace; font-size: 15px; }
        .price { font-size: 24px; color: #10b981; font-weight: 800; text-align: center; margin: 10px 0; }
        form { display: flex; flex-direction: column; gap: 12px; text-align: left; margin-top: 18px; }
        input[type="text"] { background: #0f172a; border: 1px solid #475569; padding: 12px; border-radius: 6px; color: #fff; font-size: 14px; }
        input[type="text"]:focus { outline: none; border-color: #38bdf8; }
        button { background: #2563eb; color: #fff; border: none; padding: 12px 20px; border-radius: 6px; font-weight: 600; cursor: pointer; transition: background 0.2s; font-size: 15px; }
        button:hover { background: #1d4ed8; }
        .footer-note { font-size: 12px; color: #64748b; margin-top: 20px; line-height: 1.4; }
    </style>
</head>
<body>
    <div class="card">
        <span class="badge">Trial Expired</span>
        <h1>VaultIQ CRM - Free Trial Ended</h1>
        <p class="subtitle">Your 7-day free trial has completed. To continue using VaultIQ CRM for your sales pipelines and lead scoring, please complete payment.</p>
        
        <div class="payment-box">
            <div class="price">$19 / User / Month</div>
            <div class="row"><span class="label">Payee / Account:</span><span class="value">{$accNumber}</span></div>
            <div class="row"><span class="label">Bank / Method:</span><span class="value">{$bankName}</span></div>
            <div class="row"><span class="label">Reference:</span><span class="value">VaultIQ-Sub-Trial</span></div>
        </div>

        <form method="POST" action="index.php">
            <input type="hidden" name="vaultiq_action" value="activate_license">
            <label for="license_key" style="font-size: 13px; color: #cbd5e1;">Enter License Key / Transaction ID received after payment:</label>
            <input type="text" id="license_key" name="license_key" placeholder="e.g. TXN-984729184 or LICENSE-KEY" required>
            <button type="submit">Unlock VaultIQ CRM</button>
        </form>

        <p class="footer-note">For automated billing support or wire transfer receipts, contact your account administrator or billing@vaultiq-crm.io.</p>
    </div>
</body>
</html>
HTML;
    }
}
