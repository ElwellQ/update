<?php
/**
 * SMS Test & Debugging Page
 * Manually test SMS sending with full logging
 */

session_start();
require_once __DIR__ . '/functions.php';

if (!isset($_SESSION['user_id'])) {
    die("Not logged in");
}

$is_admin = $_SESSION['role'] === 'admin';
$sms_settings = getSMSSettings();
$user_phone = $_SESSION['user_phone'] ?? '';

$test_result = null;
$test_message = '';

// Handle test SMS
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $test_phone = $_POST['phone'] ?? $user_phone;
    
    if (empty($test_phone)) {
        $test_result = 'error';
        $test_message = 'No phone number provided';
    } else {
        // Create test payload
        $payload = [
            'message' => '🔔 Test SMS from Noise Monitoring - If received, SMS is working!',
            'noise_level' => 85
        ];
        
        // Send via curl to our own send_sms_alert_new.php
        $ch = curl_init('http://localhost/GROUP10/send_sms_alert_new.php');
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        
        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        $result_data = json_decode($response, true);
        
        if ($http_code == 200 && isset($result_data['status'])) {
            $test_result = $result_data['status'];
            $test_message = $result_data['message'] ?? 'Check your phone';
        } else {
            $test_result = 'error';
            $test_message = "HTTP {$http_code}: " . ($result_data['message'] ?? $response);
        }
    }
}

// Get logs
$log_file = __DIR__ . '/sms_alerts.log';
$logs = [];
if (file_exists($log_file)) {
    $logs = array_slice(array_reverse(file($log_file)), 0, 20);
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SMS Test</title>
    <link rel="stylesheet" href="styles.css">
    <style>
        .container { max-width: 1000px; margin: 100px auto 30px; padding: 20px; }
        .card { background: white; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); padding: 20px; margin-bottom: 20px; }
        .card h2 { margin-top: 0; color: #0fa47f; }
        .form-group { margin: 15px 0; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 600; }
        .form-group input { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; box-sizing: border-box; }
        .btn { background: #0fa47f; color: white; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer; }
        .btn:hover { background: #0d8b6f; }
        .alert { padding: 15px; border-radius: 4px; margin-bottom: 15px; }
        .alert-success { background: #d4edda; color: #155724; border-left: 4px solid #28a745; }
        .alert-error { background: #f8d7da; color: #721c24; border-left: 4px solid #dc3545; }
        .config-table { width: 100%; border-collapse: collapse; margin: 15px 0; }
        .config-table td { padding: 10px; border: 1px solid #ddd; }
        .config-table tr:nth-child(odd) { background: #f9f9f9; }
        .log-box { background: #f5f5f5; padding: 15px; border-radius: 4px; max-height: 400px; overflow-y: auto; font-family: monospace; font-size: 12px; }
        .log-entry { padding: 5px 0; border-bottom: 1px solid #ddd; }
        .log-entry:last-child { border-bottom: none; }
        .success { color: green; font-weight: bold; }
        .error { color: red; font-weight: bold; }
    </style>
</head>
<body>

<div class="container">
    <div class="card">
        <h2>📱 SMS Test & Debugging</h2>
        
        <h3>Current Configuration</h3>
        <table class="config-table">
            <tr>
                <td><strong>Your Phone</strong></td>
                <td><?= !empty($user_phone) ? htmlspecialchars($user_phone) : '❌ NOT SET' ?></td>
            </tr>
            <tr>
                <td><strong>Admin API Token</strong></td>
                <td><?= !empty($sms_settings['api_key']) ? '✅ Configured (' . strlen($sms_settings['api_key']) . ' chars)' : '❌ NOT SET' ?></td>
            </tr>
            <tr>
                <td><strong>SMS Enabled</strong></td>
                <td><?= !empty($sms_settings['enabled']) ? '✅ Yes' : '❌ No' ?></td>
            </tr>
            <tr>
                <td><strong>Admin Phone</strong></td>
                <td><?= !empty($sms_settings['phone_number']) ? htmlspecialchars($sms_settings['phone_number']) : '❌ NOT SET' ?></td>
            </tr>
        </table>
        
        <?php if ($test_result): ?>
            <div class="alert alert-<?= $test_result === 'sent' ? 'success' : 'error' ?>">
                <strong><?= $test_result === 'sent' ? '✅ SMS Sent!' : '❌ SMS Failed' ?></strong><br>
                <?= htmlspecialchars($test_message) ?>
            </div>
        <?php endif; ?>
        
        <h3>Send Test SMS</h3>
        <form method="POST">
            <div class="form-group">
                <label for="phone">Phone Number:</label>
                <input type="text" id="phone" name="phone" value="<?= htmlspecialchars($user_phone) ?>" placeholder="Enter phone number">
            </div>
            <button type="submit" class="btn">📤 Send Test SMS</button>
        </form>
    </div>
    
    <div class="card">
        <h2>📋 Recent SMS Log</h2>
        <?php if (!empty($logs)): ?>
            <div class="log-box">
                <?php foreach ($logs as $log): ?>
                    <div class="log-entry">
                        <?php 
                        if (strpos($log, 'HTTP Code') !== false) {
                            echo '<span class="' . (strpos($log, 'HTTP Code: 200') !== false ? 'success' : 'error') . '">';
                        }
                        ?>
                        <?= htmlspecialchars(trim($log)) ?>
                        </span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p style="color: #999;">No SMS logs yet. Send a test to see logs.</p>
        <?php endif; ?>
        
        <p style="margin-top: 15px; font-size: 12px; color: #666;">
            📂 Log file: <code><?= $log_file ?></code>
        </p>
    </div>
    
    <div class="card">
        <h2>🔧 Troubleshooting</h2>
        <ul>
            <li><strong>Phone not set?</strong> → Go to Settings → Phone & Password</li>
            <li><strong>Admin API token missing?</strong> → Admin must set it in Settings → SMS Alerts</li>
            <li><strong>SMS disabled?</strong> → Admin must enable it in Settings → SMS Alerts</li>
            <li><strong>Still failing?</strong> → Check the log above for error details</li>
            <li><strong>HTTP Code 401?</strong> → API token is invalid</li>
            <li><strong>HTTP Code 400?</strong> → Invalid phone number format</li>
        </ul>
    </div>
</div>

</body>
</html>
