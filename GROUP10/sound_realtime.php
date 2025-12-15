<?php
/**
 * Real-time Sound Sensor Endpoint
 * Returns current sound level from ESP32 with minimal caching
 */

header('Cache-Control: no-cache, no-store, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');
header('Content-Type: text/plain; charset=UTF-8');

$esp32_ip = '10.38.111.136';

// Fetch sound with long timeout for weak WiFi
$url = "http://$esp32_ip/sound";
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 7);  // 7 second timeout
curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 7);
curl_setopt($ch, CURLOPT_FAILONERROR, false);
curl_setopt($ch, CURLOPT_NOSIGNAL, 1);
curl_setopt($ch, CURLOPT_TCP_KEEPALIVE, 1);
curl_setopt($ch, CURLOPT_TCP_KEEPIDLE, 2);
curl_setopt($ch, CURLOPT_TCP_KEEPINTVL, 2);

$response = curl_exec($ch);
$error = curl_error($ch);
curl_close($ch);

if ($error || $response === false) {
    echo "0";  // Return 0 if no response
} else {
    echo trim($response);  // Return actual sensor value
}
?>
