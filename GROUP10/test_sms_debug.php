<?php
/**
 * SMS Debug & Test Tool
 * Checks configuration and sends a test SMS
 */

session_start();
require_once __DIR__ . '/functions.php';

if (!isset($_SESSION['user_id'])) {
    die("Please login first");
}

$user_id = $_SESSION['user_id'];
$is_admin = $_SESSION['role'] === 'admin';

echo "<h1>SMS Debug Tool</h1>";
echo "<style>body{font-family:Arial;padding:20px;} .box{background:#f5f5f5;padding:15px;margin:10px 0;border-radius:5px;} .error{color:red;} .success{color:green;}</style>";

// Get user's SMS settings
$user_settings = getSMSSettings($user_id);
$admin_settings = getSMSSettings();

echo "<div class='box'><h2>Your SMS Settings (User ID: $user_id)</h2>";
echo "<pre>" . print_r($user_settings, true) . "</pre></div>";

if ($is_admin) {
    echo "<div class='box'><h2>Admin SMS Settings</h2>";
    echo "<pre>" . print_r($admin_settings, true) . "</pre></div>";
}

// Check recipients
$recipients = getAllSMSRecipients($user_id);
echo "<div class='box'><h2>Recipients for User ID: $user_id</h2>";
if (empty($recipients)) {
    echo "<p class='error'>❌ No active recipients found for this user!</p>";
    echo "<p>Please configure your phone number and API settings in <a href='alert_settings.php'>Settings</a></p>";
} else {
    echo "<pre>" . print_r($recipients, true) . "</pre>";
}
echo "</div>";

// Test send button
if (isset($_POST['send_test'])) {
    echo "<div class='box'><h2>Test SMS Result</h2>";
    
    if (empty($recipients)) {
        echo "<p class='error'>Cannot send: No recipients configured</p>";
    } else {
        foreach ($recipients as $r) {
            $phone = $r['phone_number'];
            $api_key = $r['api_key'];
            
            echo "<p>Testing SMS to: <strong>$phone</strong></p>";
            echo "<p>Token: " . substr($api_key, 0, 10) . "..." . substr($api_key, -5) . "</p>";
            
            $test_message = "TEST: Your noise monitoring SMS is configured correctly! Time: " . date('H:i:s');
            $final_message = $test_message . " (85dB)";
            
            $payload = json_encode([
                'to' => $phone,
                'message' => $final_message,
                'api_token' => $api_key
            ]);
            
            echo "<p>Payload:</p><pre>" . htmlspecialchars($payload) . "</pre>";
            
            $ch = curl_init('https://sms.iprogtech.com/api/v1/sms_messages');
            curl_setopt($ch, CURLOPT_POST, 1);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Content-Type: application/json',
                'Content-Length: ' . strlen($payload)
            ]);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
            curl_setopt($ch, CURLOPT_TIMEOUT, 15);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
            
            $response = curl_exec($ch);
            $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curl_error = curl_error($ch);
            curl_close($ch);
            
            echo "<p>HTTP Code: <strong>$http_code</strong></p>";
            if ($curl_error) {
                echo "<p class='error'>cURL Error: $curl_error</p>";
            }
            echo "<p>Response:</p><pre>" . htmlspecialchars($response) . "</pre>";
            
            $result = json_decode($response, true);
            if ($result && isset($result['status'])) {
                if ($result['status'] == 200) {
                    echo "<p class='success'>✅ SMS queued successfully!</p>";
                } else if ($result['status'] == 500) {
                    echo "<p class='error'>❌ Error: {$result['message']}</p>";
                    echo "<p><strong>Common issues:</strong></p>";
                    echo "<ul>";
                    echo "<li>Invalid API key - check your settings</li>";
                    echo "<li>Insufficient balance in your iProGtech account</li>";
                    echo "<li>API token not activated</li>";
                    echo "</ul>";
                }
            }
        }
    }
    echo "</div>";
}
?>

<div class='box'>
    <h2>Send Test SMS</h2>
    <form method="POST">
        <button type="submit" name="send_test" style="padding:10px 20px; background:#0fa47f; color:white; border:none; border-radius:5px; cursor:pointer;">
            📱 Send Test SMS Now
        </button>
    </form>
    <p style="margin-top:15px;"><a href="alert_settings.php">← Back to Settings</a></p>
</div>

<div class='box'>
    <h2>Troubleshooting Checklist</h2>
    <ul>
        <li>✓ Check that "Enable SMS notifications" is checked in Settings</li>
        <li>✓ Verify phone number is in correct format (e.g., 09171234567 or +639171234567)</li>
        <li>✓ Ensure API Key is valid from iProGtech</li>
        <li>✓ Verify Sender ID is registered with iProGtech</li>
        <li>✓ Check iProGtech account has sufficient balance</li>
        <li>✓ View recent logs: <a href="view_sms_logs.php">SMS Logs</a></li>
    </ul>
</div>
