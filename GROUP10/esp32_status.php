<?php
/**
 * ESP32 Status Checker
 * Tests all endpoints to diagnose issues
 */

$esp32_ip = '10.16.88.136';
$endpoints = [
    'Stream' => '/stream',
    'Sound' => '/sound',
    'Buzzer' => '/buzzer?state=on',
    'Servo' => '/servo?pos=90',
    'Manual' => '/manual'
];

$status = [];

foreach ($endpoints as $name => $path) {
    $url = "http://$esp32_ip" . $path;
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 5);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
    curl_setopt($ch, CURLOPT_FAILONERROR, false);
    
    $startTime = microtime(true);
    $response = curl_exec($ch);
    $elapsed = (microtime(true) - $startTime) * 1000; // Convert to ms
    
    $error = curl_error($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    $status[$name] = [
        'url' => $url,
        'http_code' => $http_code,
        'response' => substr($response, 0, 100),
        'error' => $error,
        'time_ms' => round($elapsed, 1),
        'working' => ($http_code === 200 || $http_code === '200') && !$error
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ESP32 Status Checker</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 900px;
            margin: 20px auto;
            padding: 20px;
            background: #f5f5f5;
        }
        h1 {
            color: #333;
            text-align: center;
        }
        .status-grid {
            display: grid;
            gap: 15px;
        }
        .endpoint {
            background: white;
            padding: 15px;
            border-radius: 8px;
            border-left: 5px solid #ccc;
        }
        .endpoint.working {
            border-left-color: #28a745;
            background: #f0f8f4;
        }
        .endpoint.error {
            border-left-color: #dc3545;
            background: #f8f0f0;
        }
        .endpoint h3 {
            margin: 0 0 10px 0;
            color: #333;
        }
        .endpoint.working h3 {
            color: #28a745;
        }
        .endpoint.error h3 {
            color: #dc3545;
        }
        .info {
            font-size: 14px;
            color: #666;
            margin: 5px 0;
            font-family: monospace;
        }
        .response {
            background: #f9f9f9;
            padding: 10px;
            border-radius: 4px;
            margin-top: 10px;
            font-size: 12px;
            max-height: 100px;
            overflow-y: auto;
            color: #666;
        }
        .badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: bold;
            margin-right: 5px;
        }
        .badge.success {
            background: #d4edda;
            color: #155724;
        }
        .badge.error {
            background: #f8d7da;
            color: #721c24;
        }
        .summary {
            background: white;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
        }
        .summary h2 {
            margin: 0;
        }
    </style>
</head>
<body>
    <h1>🔍 ESP32 Endpoint Status Checker</h1>
    
    <div class="summary">
        <h2>ESP32 IP: <?= $esp32_ip ?></h2>
        <?php
            $working = array_filter($status, fn($s) => $s['working']);
            $total = count($status);
        ?>
        <p><strong><?= count($working) ?>/<?= $total ?></strong> endpoints responding</p>
    </div>
    
    <div class="status-grid">
        <?php foreach ($status as $name => $info): ?>
            <div class="endpoint <?= $info['working'] ? 'working' : 'error' ?>">
                <h3>
                    <?= $name ?>
                    <span class="badge <?= $info['working'] ? 'success' : 'error' ?>">
                        <?= $info['working'] ? '✓ OK' : '✗ Failed' ?>
                    </span>
                </h3>
                <div class="info">
                    <strong>URL:</strong> <?= htmlspecialchars($info['url']) ?>
                </div>
                <div class="info">
                    <strong>HTTP Code:</strong> <?= $info['http_code'] ?>
                </div>
                <div class="info">
                    <strong>Response Time:</strong> <?= $info['time_ms'] ?>ms
                </div>
                <?php if ($info['error']): ?>
                    <div class="info" style="color: #dc3545;">
                        <strong>Error:</strong> <?= htmlspecialchars($info['error']) ?>
                    </div>
                <?php endif; ?>
                <?php if ($info['response'] && strlen($info['response']) > 0): ?>
                    <div class="response">
                        <strong>Response:</strong><br><?= htmlspecialchars($info['response']) ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
    
    <div style="text-align: center; margin-top: 30px;">
        <a href="userdashboard.php" style="color: #0fa47f; text-decoration: none; font-weight: bold;">← Back to Dashboard</a>
    </div>
</body>
</html>
