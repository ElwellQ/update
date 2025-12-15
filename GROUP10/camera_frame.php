<?php
/**
 * Simple Camera Frame Capture
 * Captures one frame from ESP32 stream
 */

header('Content-Type: image/jpeg');
header('Cache-Control: no-cache');

$esp32_url = 'http://10.16.88.136/stream';
$ctx = stream_context_create(['http' => ['timeout' => 5]]);

$stream_data = @file_get_contents($esp32_url, false, $ctx);

if ($stream_data === false) {
    // Send error image (1x1 transparent PNG)
    header('Content-Type: image/png');
    echo base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
    exit;
}

// Extract JPEG frame from multipart stream
$parts = explode('--frame', $stream_data);
foreach ($parts as $part) {
    if (strpos($part, 'image/jpeg') !== false) {
        $start = strpos($part, "\r\n\r\n") + 4;
        $end = strpos($part, "\r\n", $start);
        if ($end === false) $end = strlen($part);
        
        $jpeg = substr($part, $start, $end - $start);
        if (!empty($jpeg)) {
            echo $jpeg;
            exit;
        }
    }
}

// Fallback - send whatever we got
echo $stream_data;
?>
