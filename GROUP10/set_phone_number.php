<?php
session_start();
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/sms_config.php';

// Ensure user is logged in
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin', 'user'])) {
    die(json_encode([
        'success' => false,
        'message' => 'You must be logged in to update SMS settings.'
    ]));
}

// Get the user's phone from session
$user_phone = $_SESSION['user_phone'] ?? null;

// Load existing SMS settings
$sms_settings = getSMSSettings();

// Fallback: if user phone not set, use admin phone
$phone_to_set = $user_phone ?: $sms_settings['phone_number'];

// Keep existing API key or throw error if missing
$api_key = $sms_settings['api_key'] ?? '';
if (empty($api_key)) {
    die(json_encode([
        'success' => false,
        'message' => 'No API key configured. Admin must set it in SMS Settings.'
    ]));
}

// Sender ID and enabled flag
$sender_id = !empty($sms_settings['sender_id']) ? $sms_settings['sender_id'] : 'ALERT';
$enabled = 1;

// Update SMS settings
$result = updateSMSSettings($phone_to_set, $api_key, $sender_id, $enabled);

if ($result) {
    echo json_encode([
        'success' => true,
        'message' => 'SMS settings updated for phone: ' . $phone_to_set,
        'phone' => $phone_to_set,
        'api_key' => substr($api_key, 0, 10) . '...' . substr($api_key, -5),
        'sender_id' => $sender_id
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Failed to update SMS settings'
    ]);
}
