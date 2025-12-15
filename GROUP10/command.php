<?php
$esp32_ip = '10.16.88.136'; // ESP32 IP

// Set header for no caching
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

/**
 * Fetch from ESP32 with curl (more reliable than file_get_contents)
 */
function fetchFromESP32($path, $timeout = 3) {  // 3 second timeout for faster response
    global $esp32_ip;
    
    if (!function_exists('curl_init')) {
        return "0"; // curl not available
    }
    
    $url = "http://$esp32_ip" . $path;
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, $timeout);
    curl_setopt($ch, CURLOPT_FAILONERROR, false);
    curl_setopt($ch, CURLOPT_NOSIGNAL, 1);  // Prevent signals
    curl_setopt($ch, CURLOPT_TCP_KEEPALIVE, 1);  // Keep connection alive
    curl_setopt($ch, CURLOPT_TCP_KEEPIDLE, 2);
    curl_setopt($ch, CURLOPT_TCP_KEEPINTVL, 2);
    
    $response = curl_exec($ch);
    $error = curl_error($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($error || $response === false) {
        return "0"; // Return 0 on error for sound, or error message for servo
    }
    
    return $response;
}

// Servo control
if(isset($_GET['servo'])){
    $servo = intval($_GET['servo']);
    $servo = max(0, min(180, $servo));
    
    $response = fetchFromESP32("/servo?pos=$servo", 3);  // 3 second timeout
    echo ($response === "0") ? "ESP32 not reachable" : "Servo moved to " . $servo . "°";
    exit;
}

// Sound sensor with 10-second detection
if(isset($_GET['sound_check'])){
    header('Content-Type: application/json');
    
    // Session storage for tracking noise duration
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    // Fetch sound directly from ESP32 each time for real-time detection
    $now = time();
    $sound = intval(fetchFromESP32("/sound", 2));  // 2 second timeout, always fresh
    $threshold = 75;
    
    // Initialize session variables if not set
    if (!isset($_SESSION['noise_start_time'])) {
        $_SESSION['noise_start_time'] = 0;
        $_SESSION['noise_alert_sent'] = false;
        $_SESSION['last_quiet_time'] = $now;
    }
    
    if ($sound > $threshold) {
        // Noise detected
        if ($_SESSION['noise_start_time'] == 0) {
            // Start of loud noise period
            $_SESSION['noise_start_time'] = $now;
            $_SESSION['noise_alert_sent'] = false;
        }
        
        $duration = $now - $_SESSION['noise_start_time'];
        
        // Alert if 10+ seconds of continuous noise
        if ($duration >= 10 && !$_SESSION['noise_alert_sent']) {
            $_SESSION['noise_alert_sent'] = true;
            error_log("Sound Alert Triggered: {$sound}dB for {$duration}s");
            echo json_encode([
                'alert' => true,
                'sound' => $sound,
                'duration' => $duration,
                'message' => 'ALERT: 10+ seconds loud noise detected'
            ]);
            exit;
        }
        
        // Return current reading (no alert yet)
        echo json_encode([
            'alert' => false,
            'sound' => $sound,
            'duration' => $duration,
            'message' => 'Loud noise detected'
        ]);
    } else {
        // No noise - reset timer
        $_SESSION['noise_start_time'] = 0;
        $_SESSION['noise_alert_sent'] = false;
        $_SESSION['last_quiet_time'] = $now;
        
        echo json_encode([
            'alert' => false,
            'sound' => $sound,
            'duration' => 0,
            'message' => 'Quiet'
        ]);
    }
    exit;
}

// Sound reading (analog) - returns 0 if timeout/unreachable
if(isset($_GET['sound'])){
    $response = fetchFromESP32("/sound", 10);  // 10 seconds for real-time sound with weak WiFi
    echo ($response === "0") ? "0" : trim($response);
    exit;
}

echo "No command received";
?>
