<?php
/**
 * Direct Camera Stream Proxy - Simple Version
 * Just proxies the ESP32 stream directly through PHP
 */

// Critical: Don't buffer output
ini_set('output_buffering', 0);
ini_set('default_socket_timeout', 300);

// Headers for MJPEG
header('Content-Type: multipart/x-mixed-replace; boundary=frame');
header('Connection: keep-alive');
header('Cache-Control: no-cache');

// Set error handling
error_reporting(0);
ini_set('display_errors', 0);

// Activate camera via /manual endpoint
$activate_url = 'http://10.16.88.136/manual';
$opts = array(
    'http' => array(
        'method' => 'GET',
        'timeout' => 5
    )
);
@file_get_contents($activate_url, false, stream_context_create($opts));
sleep(1);

// Open stream from ESP32
$stream_url = 'http://192.168.1.11/stream';
$opts = array(
    'http' => array(
        'timeout' => 300
    )
);

$fp = @fopen($stream_url, 'r', false, stream_context_create($opts));
if (!$fp) {
    echo "Error: Could not connect to camera stream";
    exit;
}

// Stream data directly
while (!feof($fp)) {
    $data = fread($fp, 8192);
    if ($data === false) break;
    echo $data;
    flush();
    
    // Check if client disconnected
    if (connection_status() !== 0) break;
}

fclose($fp);
?>

