<?php
/**
 * Camera Stream Proxy - Forwards ESP32 stream to browser
 * Uses curl with proper timeout handling for weak WiFi
 */

header('Content-Type: multipart/x-mixed-replace; boundary=BOUNDARY');
header('Cache-Control: no-cache');
header('Pragma: no-cache');
header('Connection: keep-alive');
header('Expires: 0');

$esp32_url = 'http://10.16.88.136/stream';

// Use curl to fetch the stream
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $esp32_url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, false);  // Output directly
curl_setopt($ch, CURLOPT_BINARYTRANSFER, true);   // Binary data
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);      // 5 sec connection timeout
curl_setopt($ch, CURLOPT_TIMEOUT, 120);            // 120 sec total timeout
curl_setopt($ch, CURLOPT_TCP_KEEPALIVE, 1);       // Keep connection alive
curl_setopt($ch, CURLOPT_TCP_KEEPIDLE, 60);
curl_setopt($ch, CURLOPT_TCP_KEEPINTVL, 60);
curl_setopt($ch, CURLOPT_HTTPHEADER, array(
    'Connection: keep-alive',
    'Cache-Control: no-cache',
));

// Custom stream context for better handling
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
curl_setopt($ch, CURLOPT_HEADER, false);

// Execute with stream context
$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($http_code === 200) {
    echo $response;
} else {
    // Fallback: serve static HTML page
    header('Content-Type: text/html; charset=utf-8');
    echo '<html><body style="background:#000; color:#fff; display:flex; align-items:center; justify-content:center; height:100vh; margin:0;">
            <div style="text-align:center;">
                <h3>📷 Camera</h3>
                <p>Stream temporarily unavailable</p>
                <p style="font-size:12px; color:#999;">Connecting to ESP32...</p>
            </div>
          </body></html>';
}
?>



