<?php
/**
 * Manual Camera Control Proxy
 * Routes camera commands from dashboard to ESP32
 */

session_start();

if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin', 'user'])) {
    echo json_encode(['success' => false, 'message' => 'Access denied']);
    exit;
}

// Call ESP32 manual endpoint
$url = "http://10.16.88.136/manual";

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
        'message' => $response
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Failed to control camera: ' . ($error ?: 'HTTP ' . $http_code)
    ]);
}
?>
