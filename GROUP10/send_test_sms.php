<?php
/**
 * Send Test SMS - Manual SMS Test Trigger
 */

session_start();
require_once __DIR__ . '/functions.php';

// Only allow authorized users
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Not authorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $test_phone = $input['phone'] ?? ($_SESSION['user_phone'] ?? '');
    
    if (empty($test_phone)) {
        http_response_code(400);
        echo json_encode([
            'status' => 'error',
            'message' => 'No phone number provided. Please set your phone in Settings.'
        ]);
        exit;
    }
    
    // Call the SMS sender with test message
    $ch = curl_init('send_sms_alert_new.php');
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
        'message' => '🔔 Test SMS from Noise Monitoring System - If you received this, SMS alerts are working!',
        'noise_level' => 85
    ]));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    
    $response = curl_exec($ch);
    $info = curl_getinfo($ch);
    curl_close($ch);
    
    header('Content-Type: application/json');
    echo $response;
}
?>
