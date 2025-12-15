<?php
/**
 * Camera Activator
 * Activates ESP32 camera by accessing /manual endpoint
 */

$esp32_url = 'http://10.16.88.136/manual';

$context = stream_context_create([
    'http' => [
        'timeout' => 3,
        'method' => 'GET',
    ]
]);

// Try to activate camera
$result = @file_get_contents($esp32_url, false, $context);

// Return success/fail
header('Content-Type: application/json');
echo json_encode([
    'success' => $result !== false,
    'message' => $result !== false ? 'Camera activated' : 'Failed to activate'
]);
?>
