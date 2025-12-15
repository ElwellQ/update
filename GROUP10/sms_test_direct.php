<?php
/**
 * Direct SMS Test - Simple and Direct
 * No curl complications, just send and show result
 */

session_start();
require_once __DIR__ . '/functions.php';

// Allow access even if session might not be perfectly loaded
$user_phone = $_SESSION['user_phone'] ?? '';
$is_logged_in = !empty($_SESSION['user_id']) || !empty($_SESSION['username']);

$sms_settings = getSMSSettings();

$result = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $phone = trim($_POST['phone'] ?? '');
    
    if (empty($phone)) {
        $result = ['status' => 'error', 'message' => 'Phone number required'];
    } else {
        // Normalize phone
        $phone = preg_replace('/[^0-9+]/', '', $phone);
        if (strpos($phone, '+') === false && strlen($phone) == 10) {
            $phone = '+63' . substr($phone, 1);
        } elseif (strpos($phone, '+') === false && strpos($phone, '63') === 0) {
            $phone = '+' . $phone;
        } elseif (strpos($phone, '+') === false) {
            $phone = '+' . $phone;
        }
        
        // Prepare payload
        $api_token = !empty($sms_settings['api_key']) ? $sms_settings['api_key'] : 'c2cd365b1761722d7de88bc70fd9915d53b4f929';
        
        $payload = [
            'api_token' => $api_token,
            'phone_number' => $phone,
            'message' => '✅ Test SMS - Noise Monitoring System'
        ];
        
        // Send to iProGtech
        $url = "https://sms.iprogtech.com/api/v1/sms_messages";
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        
        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        // Log attempt
        $log_file = __DIR__ . '/sms_alerts.log';
        $log_entry = date('Y-m-d H:i:s') . " - DIRECT TEST - Phone: $phone - Token: " . substr($api_token, 0, 10) . "... - HTTP: $http_code\n";
        file_put_contents($log_file, $log_entry, FILE_APPEND);
        
        if ($error) {
            $result = ['status' => 'error', 'message' => "Connection error: $error"];
        } else {
            $response_data = json_decode($response, true);
            
            if ($http_code >= 200 && $http_code < 300) {
                $result = [
                    'status' => 'sent',
                    'message' => 'SMS sent successfully!',
                    'phone' => $phone,
                    'http_code' => $http_code,
                    'response' => $response_data
                ];
            } else {
                $result = [
                    'status' => 'error',
                    'message' => $response_data['message'] ?? "HTTP $http_code error",
                    'phone' => $phone,
                    'http_code' => $http_code,
                    'response' => $response
                ];
            }
        }
    }
}

// Get recent logs
$log_file = __DIR__ . '/sms_alerts.log';
$recent_logs = [];
if (file_exists($log_file)) {
    $lines = file($log_file);
    $recent_logs = array_slice($lines, -10);
}

?>
<!DOCTYPE html>
<html>
<head>
    <title>SMS Direct Test</title>
    <style>
        body { font-family: Arial; background: #f5f5f5; padding: 20px; }
        .container { max-width: 700px; margin: 80px auto; }
        .card { background: white; padding: 25px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); margin-bottom: 20px; }
        .card h2 { margin-top: 0; color: #0fa47f; }
        .alert { padding: 15px; border-radius: 4px; margin-bottom: 15px; }
        .alert-success { background: #d4edda; color: #155724; border-left: 4px solid #28a745; }
        .alert-error { background: #f8d7da; color: #721c24; border-left: 4px solid #dc3545; }
        .alert-info { background: #d1ecf1; color: #0c5460; border-left: 4px solid #17a2b8; }
        input { width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 4px; box-sizing: border-box; margin: 10px 0; font-size: 14px; }
        .btn { background: #0fa47f; color: white; padding: 12px 24px; border: none; border-radius: 4px; cursor: pointer; font-size: 16px; width: 100%; }
        .btn:hover { background: #0d8b6f; }
        .log-box { background: #f9f9f9; padding: 15px; border-radius: 4px; max-height: 300px; overflow-y: auto; font-family: monospace; font-size: 11px; border: 1px solid #ddd; }
        .log-line { padding: 5px 0; border-bottom: 1px solid #eee; }
        .log-line:last-child { border-bottom: none; }
        .success { color: green; }
        .error { color: red; }
        table { width: 100%; border-collapse: collapse; margin: 15px 0; }
        table td { padding: 10px; border: 1px solid #ddd; }
        table tr:nth-child(even) { background: #f9f9f9; }
    </style>
</head>
<body>

<div class="container">
    <div class="card">
        <h2>📱 SMS Direct Test</h2>
        
        <?php if (!$is_logged_in): ?>
            <div class="alert alert-error">
                ⚠️ Session may not be active. Please make sure you're logged in from the dashboard.
            </div>
        <?php endif; ?>
        
        <div class="alert alert-info">
            <strong>Status:</strong> System configured with token<br>
            Testing direct SMS sending to iProGtech API
        </div>

        <?php if ($result): ?>
            <div class="alert alert-<?= $result['status'] === 'sent' ? 'success' : 'error' ?>">
                <strong><?= $result['status'] === 'sent' ? '✅ SUCCESS!' : '❌ FAILED' ?></strong><br>
                <strong>Message:</strong> <?= htmlspecialchars($result['message']) ?><br>
                <strong>Phone:</strong> <?= htmlspecialchars($result['phone'] ?? 'N/A') ?><br>
                <strong>HTTP Code:</strong> <?= $result['http_code'] ?? 'N/A' ?>
                
                <?php if (isset($result['response']) && is_array($result['response'])): ?>
                    <br><strong>API Response:</strong> <pre style="background: #fff; padding: 10px; border-radius: 4px; overflow-x: auto;"><?= json_encode($result['response'], JSON_PRETTY_PRINT) ?></pre>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <h3>Send Test SMS</h3>
        <form method="POST">
            <label for="phone"><strong>Phone Number:</strong></label>
            <input type="text" id="phone" name="phone" value="<?= htmlspecialchars($user_phone) ?>" placeholder="09XXXXXXXXX or +639XXXXXXXXX" required>
            <button type="submit" class="btn">📤 Send Test SMS Now</button>
        </form>

        <h3>Configuration Check</h3>
        <table>
            <tr>
                <td><strong>API Token</strong></td>
                <td><?= !empty($sms_settings['api_key']) ? '✅ Custom token set' : '✅ System default token' ?></td>
            </tr>
            <tr>
                <td><strong>Your Phone</strong></td>
                <td><?= !empty($user_phone) ? htmlspecialchars($user_phone) : '❌ Not set' ?></td>
            </tr>
            <tr>
                <td><strong>SMS Enabled</strong></td>
                <td><?= !empty($sms_settings['enabled']) ? '✅ Yes' : '❌ No' ?></td>
            </tr>
        </table>

        <h3>Recent Attempts</h3>
        <?php if (!empty($recent_logs)): ?>
            <div class="log-box">
                <?php foreach (array_reverse($recent_logs) as $log): ?>
                    <div class="log-line <?= strpos($log, 'HTTP: 200') !== false ? 'success' : 'error' ?>">
                        <?= htmlspecialchars(trim($log)) ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p style="color: #999;">No test attempts yet</p>
        <?php endif; ?>
    </div>
</div>

</body>
</html>
