<?php
/**
 * Camera Display Wrapper
 * Loads ESP32 /manual page and returns it for direct display
 */

// Fetch the ESP32 manual page
$esp32_url = 'http://10.16.88.136/manual';
$context = stream_context_create([
    'http' => [
        'timeout' => 5,
        'method' => 'GET',
    ]
]);

$content = @file_get_contents($esp32_url, false, $context);

if ($content === false) {
    // If direct access fails, show loading message
    header('Content-Type: text/html; charset=utf-8');
    echo '<div style="background:#000; color:#0fa47f; display:flex; align-items:center; justify-content:center; height:240px; margin:0; font-family:Arial; font-weight:bold;">
            📷 Connecting to camera...
          </div>';
} else {
    // Successfully fetched, output the content
    header('Content-Type: text/html; charset=utf-8');
    echo $content;
}
?>
