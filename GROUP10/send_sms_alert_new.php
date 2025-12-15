<?php
/**
 * send_sms_alert_new.php
 * Sends SMS alerts to all active recipients
 */

header('Content-Type: application/json');

require_once __DIR__ . '/functions.php';

// Start session to get active user
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$input = json_decode(file_get_contents('php://input'), true);

$message = trim($input['message'] ?? '');
$noise_level = is_numeric($input['noise_level'] ?? null) ? (int)$input['noise_level'] : 0;
$zone_name = trim($input['zone_name'] ?? '');
$alert_time = $input['alert_time'] ?? null; // optional ISO/locale string from client
// Clamp impossible dB readings to sane range
if ($noise_level < 0 || $noise_level > 150) {
    $noise_level = 0;
}
// Default message if empty — include zone and time if provided
if ($message === '') {
    $when = $alert_time ? $alert_time : date('Y-m-d H:i:s');
    if (!empty($zone_name)) {
        $message = ($noise_level >= 75)
            ? "Loud noise detected in {$zone_name} at {$when}"
            : "Noise update in {$zone_name} at {$when}";
    } else {
        $message = ($noise_level >= 75)
            ? "Loud noise detected at {$when}"
            : "Noise update at {$when}";
    }
}

// Fetch recipients for the currently logged-in user only
$active_user_id = $_SESSION['user_id'] ?? null;
$recipients = getAllSMSRecipients($active_user_id);
if (!$recipients) {
    echo json_encode([
        'status' => 'error',
        'message' => 'No SMS recipients found'
    ]);
    exit;
}

$results = [];

foreach ($recipients as $r) {
    $phone = $r['phone_number'];
    $api_key = $r['api_key'];
    $enabled = isset($r['enabled']) ? (int)$r['enabled'] : 1;
    
    // Validate recipient config (sender_id not required)
    if ($enabled !== 1 || empty($phone) || empty($api_key)) {
        $skip_entry = date('Y-m-d H:i:s') . " | SKIP recipient: missing config or disabled | Phone: $phone\n";
        file_put_contents(__DIR__ . '/sms_alerts.log', $skip_entry, FILE_APPEND);
        $results[] = [ 'phone' => $phone, 'status' => 'skipped', 'message' => 'Recipient disabled or misconfigured' ];
        continue;
    }
    
    // Prepare payload for your SMS provider
    // Compose final message with sanitized dB
    $final_message = $message . (($noise_level > 0) ? " (" . $noise_level . "dB)" : "");
    
    $payload = http_build_query([
        'api_token'    => $api_key,
        'message'      => $final_message,
        'phone_number' => $phone
    ]);
    
    $ch = curl_init('https://www.iprogsms.com/api/v1/sms_messages');
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/x-www-form-urlencoded'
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
    
    // Log for debugging
    $log_entry = date('Y-m-d H:i:s') . " | Noise: " . $noise_level . "dB | Sending to: $phone | HTTP Code: $http_code | cURL Error: $curl_error | Response: " . substr((string)$response, 0, 200) . "\n";
    file_put_contents(__DIR__ . '/sms_alerts.log', $log_entry, FILE_APPEND);
    error_log("send_sms_alert_new.php - " . trim($log_entry));

    // Prepare result per recipient
    if ($curl_error) {
        $results[] = [
            'phone' => $phone,
            'status' => 'error',
            'message' => $curl_error
        ];
    } else {
        $result_data = json_decode($response, true);
        if (is_array($result_data)) {
            $results[] = [
                'phone' => $phone,
                'status' => $result_data['status'] ?? 'sent',
                'message' => $result_data['message'] ?? 'Sent'
            ];
        } else {
            $results[] = [
                'phone' => $phone,
                'status' => 'error',
                'message' => 'Invalid response from SMS API'
            ];
        }
    }
}

// Return JSON response for all recipients
echo json_encode($results);
exit;
