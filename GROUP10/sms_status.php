<?php
/**
 * SMS Status & Configuration Guide
 * Shows what's needed for SMS alerts to work
 */

session_start();
require_once __DIR__ . '/functions.php';

if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin', 'user'])) {
    header("Location: index.php");
    exit();
}

$is_admin = $_SESSION['role'] === 'admin';
$sms_settings = getSMSSettings();

// Check configuration status
$checks = [
    'api_key' => [
        'status' => !empty($sms_settings['api_key']),
        'label' => 'API Key Configured',
        'fix' => 'Admin must enter API key in Settings → SMS Alerts'
    ],
    'admin_phone' => [
        'status' => !empty($sms_settings['phone_number']),
        'label' => 'Admin Phone Number',
        'fix' => 'Admin must enter phone in Settings → SMS Alerts'
    ],
    'user_phone' => [
        'status' => !empty($_SESSION['user_phone']),
        'label' => 'Your Phone Number',
        'fix' => 'You must enter your phone in Settings → Phone & Password'
    ],
    'sms_enabled' => [
        'status' => !empty($sms_settings['enabled']),
        'label' => 'SMS Enabled',
        'fix' => 'Admin must check "Enable SMS" in Settings → SMS Alerts'
    ]
];

$all_configured = count(array_filter(array_column($checks, 'status'))) === count($checks);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SMS Status</title>
    <link rel="stylesheet" href="styles.css">
    <style>
        body { font-family: Arial, sans-serif; background: #f5f5f5; }
        .container { max-width: 800px; margin: 100px auto 30px; padding: 20px; }
        .status-card { background: white; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); padding: 30px; margin-bottom: 20px; }
        .status-card h2 { margin-top: 0; color: #0fa47f; }
        .check-list { list-style: none; padding: 0; }
        .check-list li { padding: 12px; margin: 8px 0; border-radius: 6px; display: flex; align-items: center; gap: 10px; }
        .check-list li.pass { background: #d4edda; border-left: 4px solid #28a745; }
        .check-list li.fail { background: #f8d7da; border-left: 4px solid #dc3545; }
        .check-list li.pass::before { content: "✓"; color: #28a745; font-weight: bold; font-size: 18px; }
        .check-list li.fail::before { content: "✗"; color: #dc3545; font-weight: bold; font-size: 18px; }
        .check-list strong { flex: 1; }
        .fix-text { font-size: 12px; color: #666; margin-top: 5px; }
        .warning { background: #fff3cd; border-left: 4px solid #ffc107; padding: 15px; border-radius: 6px; margin-bottom: 20px; }
        .success { background: #d4edda; border-left: 4px solid #28a745; padding: 15px; border-radius: 6px; margin-bottom: 20px; }
        .button-group { margin-top: 20px; text-align: center; }
        .button { display: inline-block; padding: 10px 20px; background: #0fa47f; color: white; text-decoration: none; border-radius: 6px; cursor: pointer; border: none; margin: 5px; }
        .button:hover { background: #0d8b6f; }
    </style>
</head>
<body>

<div class="container">
    <div class="status-card">
        <h2>📱 SMS Alert Configuration Status</h2>
        
        <?php if (!$all_configured): ?>
            <div class="warning">
                ⚠️ SMS is not fully configured. Some alerts may not be sent.
            </div>
        <?php else: ?>
            <div class="success">
                ✅ SMS is fully configured! Alerts should work.
            </div>
        <?php endif; ?>
        
        <h3>Configuration Checklist</h3>
        <ul class="check-list">
            <?php foreach ($checks as $key => $check): ?>
                <li class="<?= $check['status'] ? 'pass' : 'fail' ?>">
                    <strong><?= $check['label'] ?></strong>
                    <?php if (!$check['status']): ?>
                        <div class="fix-text">→ <?= $check['fix'] ?></div>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
        
        <h3 style="margin-top: 30px;">Current Configuration</h3>
        <table style="width: 100%; border-collapse: collapse;">
            <tr style="background: #f9f9f9;">
                <td style="padding: 10px; border: 1px solid #ddd;"><strong>API Key</strong></td>
                <td style="padding: 10px; border: 1px solid #ddd;">
                    <?= !empty($sms_settings['api_key']) ? '✓ Configured (' . strlen($sms_settings['api_key']) . ' chars)' : '✗ Not configured' ?>
                </td>
            </tr>
            <tr>
                <td style="padding: 10px; border: 1px solid #ddd;"><strong>Admin Phone</strong></td>
                <td style="padding: 10px; border: 1px solid #ddd;">
                    <?= !empty($sms_settings['phone_number']) ? '✓ ' . $sms_settings['phone_number'] : '✗ Not configured' ?>
                </td>
            </tr>
            <tr style="background: #f9f9f9;">
                <td style="padding: 10px; border: 1px solid #ddd;"><strong>Your Phone</strong></td>
                <td style="padding: 10px; border: 1px solid #ddd;">
                    <?= !empty($_SESSION['user_phone']) ? '✓ ' . $_SESSION['user_phone'] : '✗ Not configured' ?>
                </td>
            </tr>
            <tr>
                <td style="padding: 10px; border: 1px solid #ddd;"><strong>SMS Enabled</strong></td>
                <td style="padding: 10px; border: 1px solid #ddd;">
                    <?= !empty($sms_settings['enabled']) ? '✓ Yes' : '✗ No (disabled)' ?>
                </td>
            </tr>
        </table>
        
        <h3 style="margin-top: 30px;">📋 How to Fix</h3>
        <ol>
            <li><strong>If you're the ADMIN:</strong>
                <ul>
                    <li>Go to <a href="alert_settings.php">Settings → SMS Alerts</a></li>
                    <li>Enter your API Token from iProGtech SMS provider</li>
                    <li>Enter your phone number</li>
                    <li>Check "Enable SMS notifications"</li>
                    <li>Click "Save SMS"</li>
                </ul>
            </li>
            <li><strong>If you're a USER:</strong>
                <ul>
                    <li>Go to <a href="alert_settings.php">Settings → Phone & Password</a></li>
                    <li>Enter your phone number</li>
                    <li>Click "Update Settings"</li>
                </ul>
            </li>
        </ol>
        
        <div class="button-group">
            <a href="alert_settings.php" class="button">⚙️ Go to Settings</a>
            <?php if ($is_admin): ?>
                <a href="test_sms.php" class="button">🔍 View Diagnostics</a>
            <?php endif; ?>
        </div>
    </div>
</div>

</body>
</html>
