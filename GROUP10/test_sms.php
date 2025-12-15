<?php
/**
 * SMS Configuration Diagnostic Tool
 * Test if SMS settings are properly configured and API is reachable
 */

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

$diagnostics = [];

// 1. Check if SMS settings table exists
try {
    $stmt = $pdo->query("SELECT * FROM sms_settings LIMIT 1");
    $diagnostics['database_table'] = "✓ SMS settings table exists";
} catch (Exception $e) {
    $diagnostics['database_table'] = "✗ ERROR: " . $e->getMessage();
}

// 2. Get SMS settings
$settings = getSMSSettings();
$diagnostics['phone_configured'] = !empty($settings['phone_number']) ? "✓ Phone: " . $settings['phone_number'] : "✗ NO phone number configured";
$diagnostics['api_key_configured'] = !empty($settings['api_key']) ? "✓ API Key configured (length: " . strlen($settings['api_key']) . ")" : "✗ NO API key configured";
$diagnostics['sender_id_configured'] = !empty($settings['sender_id']) ? "✓ Sender ID: " . $settings['sender_id'] : "✗ NO sender ID configured";
$diagnostics['sms_enabled'] = !empty($settings['enabled']) ? "✓ SMS is enabled" : "✗ SMS is disabled";

// 3. Test API connectivity
$url = "https://sms.iprogtech.com/api/v1/sms_messages";
$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 5);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_NOBODY, true);

$result = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);
curl_close($ch);

if ($error) {
    $diagnostics['api_connectivity'] = "✗ Cannot reach API: " . $error;
} else {
    $diagnostics['api_connectivity'] = "✓ API is reachable (HTTP: " . $http_code . ")";
}

// 4. Check user phone numbers in database
try {
    $stmt = $pdo->query("SELECT id, username, phone_number FROM users WHERE role = 'user' LIMIT 5");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (!empty($users)) {
        $diagnostics['user_phones'] = "✓ Found " . count($users) . " users:\n";
        foreach ($users as $user) {
            $diagnostics['user_phones'] .= "  - " . $user['username'] . ": " . ($user['phone_number'] ? $user['phone_number'] : "NO PHONE");
        }
    } else {
        $diagnostics['user_phones'] = "✗ No users found in database";
    }
} catch (Exception $e) {
    $diagnostics['user_phones'] = "✗ ERROR: " . $e->getMessage();
}

?>
<!DOCTYPE html>
<html>
<head>
    <title>SMS Diagnostic</title>
    <style>
        body { font-family: monospace; background: #f5f5f5; padding: 20px; }
        .diagnostic { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
        .diagnostic h2 { color: #0fa47f; margin-top: 0; }
        .check { padding: 10px; border-bottom: 1px solid #eee; }
        .check:last-child { border-bottom: none; }
        .checkmark { color: green; font-weight: bold; }
        .error { color: red; font-weight: bold; }
        pre { background: #f0f0f0; padding: 10px; overflow-x: auto; }
    </style>
</head>
<body>

<div class="diagnostic">
    <h2>📊 SMS Configuration Diagnostic</h2>
    
    <?php foreach ($diagnostics as $key => $value): ?>
        <div class="check">
            <strong><?= ucfirst(str_replace('_', ' ', $key)) ?>:</strong><br>
            <?= nl2br(htmlspecialchars($value)) ?>
        </div>
    <?php endforeach; ?>
    
    <h3 style="margin-top: 30px; color: #0fa47f;">Raw SMS Settings</h3>
    <pre><?= json_encode($settings, JSON_PRETTY_PRINT) ?></pre>
    
    <h3 style="margin-top: 30px; color: #0fa47f;">📋 What to Check</h3>
    <ul>
        <li><strong>Phone must be configured:</strong> Go to Settings → SMS Alerts → fill in phone number</li>
        <li><strong>API Key must be entered:</strong> Get from iProGtech SMS provider</li>
        <li><strong>Users need phone numbers:</strong> Users must enter phone in their account settings</li>
        <li><strong>SMS must be enabled:</strong> Check the "Enable SMS" checkbox in Settings</li>
        <li><strong>API must be reachable:</strong> Check your internet connection to https://sms.iprogtech.com</li>
    </ul>
</div>

</body>
</html>
