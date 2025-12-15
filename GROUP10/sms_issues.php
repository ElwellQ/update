<?php
/**
 * SMS Troubleshooting & Solutions
 */

session_start();
require_once __DIR__ . '/functions.php';

if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin', 'user'])) {
    header("Location: index.php");
    exit;
}

$is_admin = $_SESSION['role'] === 'admin';
$sms_settings = getSMSSettings();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SMS Issues & Solutions</title>
    <link rel="stylesheet" href="styles.css">
    <style>
        .container { max-width: 900px; margin: 100px auto 30px; padding: 20px; }
        .card { background: white; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); padding: 25px; margin-bottom: 20px; }
        .card h2 { margin-top: 0; color: #0fa47f; }
        .card h3 { color: #333; border-bottom: 2px solid #0fa47f; padding-bottom: 10px; }
        .issue { background: #fff3cd; border-left: 4px solid #ffc107; padding: 15px; margin: 15px 0; border-radius: 4px; }
        .solution { background: #d4edda; border-left: 4px solid #28a745; padding: 15px; margin: 10px 0; border-radius: 4px; }
        .code { background: #f5f5f5; padding: 10px; border-radius: 4px; font-family: monospace; overflow-x: auto; }
        .list { padding-left: 20px; }
        .list li { margin: 10px 0; }
        strong { color: #0fa47f; }
    </style>
</head>
<body>

<div class="container">
    <div class="card">
        <h2>🚨 SMS Not Working? - Complete Solution Guide</h2>
        
        <h3>Step 1: Verify API Token is Valid</h3>
        <p>The most common issue is an <strong>invalid or expired API token</strong>.</p>
        
        <div class="issue">
            <strong>Error in logs:</strong><br>
            <code>{"status":500,"message":"Invalid api token or no load balance"}</code>
        </div>
        
        <div class="solution">
            <strong>✅ Solution:</strong>
            <ol class="list">
                <li>Go to your iProGtech SMS provider account (https://sms.iprogtech.com)</li>
                <li>Login with your credentials</li>
                <li>Find your API Token in settings</li>
                <li>Copy the <strong>exact</strong> API token</li>
                <li>Go to <a href="alert_settings.php">Noise Monitoring Settings → SMS Alerts</a></li>
                <li>Paste the token in "API Token" field</li>
                <li>Check "Enable SMS notifications"</li>
                <li>Click "Save SMS"</li>
                <li>Test with <a href="test_sms_manual.php">SMS Test Page</a></li>
            </ol>
        </div>

        <h3>Step 2: Check Account Load Balance</h3>
        <p>The API token might be valid, but your account has no credit for sending SMS.</p>
        
        <div class="issue">
            <strong>This happens when:</strong><br>
            ❌ Your iProGtech account has no SMS balance/load<br>
            ❌ No payment method is set up<br>
            ❌ Trial period has expired
        </div>
        
        <div class="solution">
            <strong>✅ Solution:</strong>
            <ol class="list">
                <li>Login to iProGtech account (https://sms.iprogtech.com)</li>
                <li>Check your "Account Balance" or "Load"</li>
                <li>Add credit/load to your account</li>
                <li>Use a payment method (e.g., credit card, GCash)</li>
                <li>Once balance is updated, SMS should work immediately</li>
            </ol>
        </div>

        <h3>Step 3: Test SMS Manually</h3>
        <p>Use the test page to verify everything works before relying on alerts.</p>
        
        <a href="test_sms_manual.php" style="display: inline-block; background: #0fa47f; color: white; padding: 10px 20px; border-radius: 4px; text-decoration: none; margin: 15px 0;">📱 Go to SMS Test Page</a>

        <h3>Step 4: Check Configuration</h3>
        <p>Ensure all required settings are in place:</p>
        
        <table style="width: 100%; border-collapse: collapse; margin: 15px 0;">
            <tr style="background: #f9f9f9;">
                <td style="padding: 10px; border: 1px solid #ddd;"><strong>✓ Item</strong></td>
                <td style="padding: 10px; border: 1px solid #ddd;"><strong>Status</strong></td>
                <td style="padding: 10px; border: 1px solid #ddd;"><strong>What to Do</strong></td>
            </tr>
            <tr>
                <td style="padding: 10px; border: 1px solid #ddd;">API Token</td>
                <td style="padding: 10px; border: 1px solid #ddd;">
                    <?= !empty($sms_settings['api_key']) ? '<span style="color: green;">✅ Set</span>' : '<span style="color: red;">❌ Missing</span>' ?>
                </td>
                <td style="padding: 10px; border: 1px solid #ddd;">Get from iProGtech account & paste in Settings</td>
            </tr>
            <tr style="background: #f9f9f9;">
                <td style="padding: 10px; border: 1px solid #ddd;">SMS Enabled</td>
                <td style="padding: 10px; border: 1px solid #ddd;">
                    <?= !empty($sms_settings['enabled']) ? '<span style="color: green;">✅ Yes</span>' : '<span style="color: red;">❌ No</span>' ?>
                </td>
                <td style="padding: 10px; border: 1px solid #ddd;">Check the enable checkbox in Settings</td>
            </tr>
            <tr>
                <td style="padding: 10px; border: 1px solid #ddd;">Your Phone</td>
                <td style="padding: 10px; border: 1px solid #ddd;">
                    <?= !empty($_SESSION['user_phone']) ? '<span style="color: green;">✅ Set</span>' : '<span style="color: red;">❌ Missing</span>' ?>
                </td>
                <td style="padding: 10px; border: 1px solid #ddd;">Enter phone in Settings → Phone & Password</td>
            </tr>
            <tr style="background: #f9f9f9;">
                <td style="padding: 10px; border: 1px solid #ddd;">Admin Phone (Fallback)</td>
                <td style="padding: 10px; border: 1px solid #ddd;">
                    <?= !empty($sms_settings['phone_number']) ? '<span style="color: green;">✅ Set</span>' : '<span style="color: red;">❌ Missing</span>' ?>
                </td>
                <td style="padding: 10px; border: 1px solid #ddd;">Enter in Settings → SMS Alerts</td>
            </tr>
        </table>

        <h3>🔍 Debug Information</h3>
        <p>Recent SMS logs from your system:</p>
        <div class="code" style="max-height: 300px; overflow-y: auto;">
            <?php
            $log_file = __DIR__ . '/sms_alerts.log';
            if (file_exists($log_file)) {
                $logs = array_slice(file($log_file), -10);
                foreach (array_reverse($logs) as $line) {
                    echo htmlspecialchars(trim($line)) . "\n";
                }
            } else {
                echo "No logs yet";
            }
            ?>
        </div>

        <h3>Need More Help?</h3>
        <ul class="list">
            <li>👤 Check the <a href="sms_status.php">SMS Status Page</a> for configuration overview</li>
            <li>🔧 Use <a href="test_sms_manual.php">SMS Test Page</a> to debug issues</li>
            <li>📧 Contact iProGtech support for API issues</li>
            <li>💳 Ensure your iProGtech account has sufficient load/balance</li>
        </ul>
    </div>
</div>

</body>
</html>
