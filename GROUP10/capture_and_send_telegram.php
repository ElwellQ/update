<?php
/**
 * Capture Image from ESP32 Camera and Send to Telegram
 * Triggered when loud noise is detected for 10+ seconds
 */

session_start();
require_once 'db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$zone_id = $input['zone_id'] ?? null;
$noise_level = is_numeric($input['noise_level'] ?? null) ? (int)$input['noise_level'] : 0;
if ($noise_level < 0 || $noise_level > 150) {
    $noise_level = 0;
}
$zone_name = $input['zone_name'] ?? 'Unknown Zone';

if (!$zone_id) {
    echo json_encode(['success' => false, 'message' => 'Zone ID required']);
    exit;
}

// Get Telegram settings
try {
    $stmt = $pdo->query("SELECT chat_id, bot_token FROM telegram_settings LIMIT 1");
    $telegram = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$telegram || !$telegram['chat_id'] || !$telegram['bot_token']) {
        echo json_encode(['success' => false, 'message' => 'Telegram not configured']);
        exit;
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Database error']);
    exit;
}

$esp32_ip = '10.16.88.136';
$chat_id = $telegram['chat_id'];
$bot_token = $telegram['bot_token'];

// Capture image from ESP32 camera stream
$image_data = null;
$image_url = "http://$esp32_ip/stream";

// Try to get a frame from the MJPEG stream
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $image_url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 5);
curl_setopt($ch, CURLOPT_BINARYTRANSFER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

$response = curl_exec($ch);
$error = curl_error($ch);
curl_close($ch);

if ($error || !$response) {
    echo json_encode(['success' => false, 'message' => 'Failed to capture image from ESP32']);
    exit;
}

// Parse MJPEG stream to extract first frame
// MJPEG frames are separated by boundary markers
$boundary_pos = strpos($response, "\r\n\r\n");
if ($boundary_pos === false) {
    $boundary_pos = strpos($response, "\n\n");
}

if ($boundary_pos !== false) {
    $frame_start = $boundary_pos + 4;
    $frame_end = strpos($response, "\r\n--", $frame_start);
    if ($frame_end === false) {
        $frame_end = strpos($response, "\n--", $frame_start);
    }
    
    if ($frame_end !== false) {
        $image_data = substr($response, $frame_start, $frame_end - $frame_start);
    }
}

// Fallback: if we couldn't extract, use the entire response
if (!$image_data) {
    $image_data = $response;
}

// Save image temporarily
$temp_file = sys_get_temp_dir() . '/esp32_snapshot_' . time() . '.jpg';
file_put_contents($temp_file, $image_data);

// Send to Telegram
$message = "🚨 *Loud Noise Alert!*\n";
$message .= "Zone: " . htmlspecialchars($zone_name) . "\n";
$message .= "Noise Level: " . $noise_level . "dB\n";
$message .= "Time: " . date('Y-m-d H:i:s');

$telegram_url = "https://api.telegram.org/bot$bot_token/sendPhoto";

$post_data = [
    'chat_id' => $chat_id,
    'caption' => $message,
    'parse_mode' => 'Markdown'
];

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $telegram_url);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, array_merge($post_data, ['photo' => new CURLFile($temp_file)]));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 10);

$response = curl_exec($ch);
$error = curl_error($ch);
curl_close($ch);

// Clean up temp file
@unlink($temp_file);

if ($error) {
    echo json_encode(['success' => false, 'message' => 'Failed to send to Telegram: ' . $error]);
    exit;
}

$result = json_decode($response, true);
if ($result && $result['ok']) {
    echo json_encode(['success' => true, 'message' => 'Image sent to Telegram']);
} else {
    echo json_encode(['success' => false, 'message' => 'Telegram API error']);
}
?>
