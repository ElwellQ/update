<?php
/**
 * Buzzer Control Proxy
 * Routes buzzer commands from dashboard to ESP32
 */

session_start();

if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin', 'user'])) {
    echo json_encode(['success' => false, 'message' => 'Access denied']);
    exit;
}

// Accept both 'state' and 'action' parameters for compatibility
$state = $_GET['state'] ?? $_GET['action'] ?? '';

if (!in_array($state, ['on', 'off'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid state']);
    exit;
}

// Call ESP32 buzzer endpoint
$url = "http://10.38.111.136/buzzer?state=" . $state;

if (!function_exists('curl_init')) {
    echo json_encode(['success' => false, 'message' => 'cURL not available']);
    exit;
}

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 5);  // Increased to 5 seconds
curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
curl_setopt($ch, CURLOPT_FAILONERROR, false);

$response = curl_exec($ch);
$error = curl_error($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if (!$error && $http_code == 200) {
    echo json_encode([
        'success' => true,
        'state' => $state,
        'message' => 'Buzzer ' . strtoupper($state)
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Failed to control buzzer: ' . ($error ?: 'HTTP ' . $http_code)
    ]);
}
?>
