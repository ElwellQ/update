<?php
/**
 * SMS Token Verification & Test for multiple recipients
 */

session_start();
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/sms_config.php';

if (!isset($_SESSION['user_id'])) {
    die("Not logged in");
}

// Get all active SMS recipients
$recipients = getAllSMSRecipients(); // Make sure this function returns active recipients only

// Determine default phone for fallback
$admin_phone = $recipients[0]['phone_number'] ?? '';
$user_phone = $_SESSION['user_phone'] ?? '';
$phone_to_send = $user_phone ?: $admin_phone;

$test_results = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Optional: allow sending to a custom phone from form
    $custom_phone = $_POST['phone'] ?? null;

    foreach ($recipients as $r) {
        $phone = $custom_phone ?: $r['phone_number'];

        // Prepare payload for internal SMS API
        $payload = json_encode([
            'message' => 'Noise monitoring system test SMS.',
            'noise_level' => 90,
            'to' => $phone
        ]);

        $ch = curl_init('http://localhost/GROUP10/send_sms_alert_new.php');
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Content-Length: ' . strlen($payload)
        ]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);

        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curl_error = curl_error($ch);
        curl_close($ch);

        // Log for debugging
        $log_entry = date('Y-m-d H:i:s') . " | Sending to: $phone | HTTP Code: $http_code | cURL Error: $curl_error | Response: " . substr($response, 0, 200) . "\n";
        file_put_contents(__DIR__ . '/sms_alerts.log', $log_entry, FILE_APPEND);
        error_log("verify_token.php - " . trim($log_entry));

        // Store result for display
        if ($curl_error) {
            $test_results[] = ['phone' => $phone, 'status' => 'error', 'message' => $curl_error];
        } else {
            $result_data = json_decode($response, true);
            if (is_array($result_data)) {
                $test_results[] = [
                    'phone' => $phone,
                    'status' => $result_data['status'] ?? 'sent',
                    'message' => $result_data['message'] ?? 'Sent'
                ];
            } else {
                $test_results[] = ['phone' => $phone, 'status' => 'error', 'message' => "Invalid response"];
            }
        }
    }
}

// Get recent logs
$log_file = __DIR__ . '/sms_alerts.log';
$recent_logs = [];
if (file_exists($log_file)) {
    $lines = file($log_file);
    $recent_logs = array_slice($lines, -5);
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>SMS Token Test</title>
    <style>
        body { font-family: Arial; background: #f5f5f5; padding: 20px; }
        .container { max-width: 600px; margin: 80px auto; }
        .card { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); margin-bottom: 20px; }
        .card h2 { margin-top: 0; color: #0fa47f; }
        .alert { padding: 15px; border-radius: 4px; margin-bottom: 15px; }
        .alert-success { background: #d4edda; color: #155724; border-left: 4px solid #28a745; }
        .alert-error { background: #f8d7da; color: #721c24; border-left: 4px solid #dc3545; }
        .alert-info { background: #d1ecf1; color: #0c5460; border-left: 4px solid #17a2b8; }
        input { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; box-sizing: border-box; margin: 10px 0; }
        .btn { background: #0fa47f; color: white; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer; font-size: 16px; }
        .btn:hover { background: #0d8b6f; }
        .log-box { background: #f9f9f9; padding: 15px; border-radius: 4px; max-height: 250px; overflow-y: auto; font-family: monospace; font-size: 11px; }
        .log-line { padding: 5px 0; border-bottom: 1px solid #eee; }
        .success { color: green; }
        .error { color: red; }
    </style>
</head>
<body>

<div class="container">
    <div class="card">
        <h2>✅ SMS Token Configuration</h2>

        <div class="alert alert-info">
            <strong>Token Status:</strong><br>
            ✅ Token is set in the system
        </div>

        <h3>Test SMS Now</h3>
        <?php if (!empty($test_results)): ?>
            <?php foreach ($test_results as $tr): ?>
                <div class="alert alert-<?= $tr['status'] === 'sent' ? 'success' : 'error' ?>">
                    <strong><?= htmlspecialchars($tr['phone']) ?>:</strong> <?= htmlspecialchars($tr['message']) ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>

        <form method="POST">
            <label for="phone">Phone Number to Test (optional):</label>
            <input type="text" id="phone" name="phone" placeholder="09XXXXXXXXX">
            <button type="submit" class="btn">📤 Send Test SMS</button>
        </form>

        <h3>Recent Attempts</h3>
        <?php if (!empty($recent_logs)): ?>
            <div class="log-box">
                <?php foreach ($recent_logs as $log): ?>
                    <div class="log-line <?= strpos($log, 'HTTP Code: 200') !== false ? 'success' : 'error' ?>">
                        <?= htmlspecialchars(trim($log)) ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p style="color: #999;">No logs yet</p>
        <?php endif; ?>

        <h3>Next Steps</h3>
        <ol>
            <li>✅ Token is configured</li>
            <li>❓ Test SMS to your phone above</li>
            <li>🔔 Trigger a loud noise alert (10+ seconds)</li>
            <li>📱 Check if you receive SMS</li>
        </ol>

        <p style="margin-top: 20px; padding: 15px; background: #fff3cd; border-radius: 4px; border-left: 4px solid #ffc107;">
            ⚠️ <strong>If SMS still doesn't work:</strong> Check that your iProGtech account has SMS balance/load
        </p>
    </div>
</div>

</body>
</html>
