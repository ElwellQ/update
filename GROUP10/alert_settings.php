<?php
session_start();
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/sms_config.php';
require_once __DIR__ . '/telegram_config.php';

if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin', 'user'])) {
    header("Location: index.php");
    exit();
}

$is_admin = $_SESSION['role'] === 'admin';
$user_phone = $_SESSION['user_phone'] ?? null;
$user_id = $_SESSION['user_id'] ?? null;

// User SMS/Phone update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_sms'])) {
    $phone = $_POST['phone_number'] ?? '';
    $sms_enabled = isset($_POST['sms_enabled']) ? 1 : 0;
    
    // Auto-format Philippine numbers: convert to 63xxx format
    $phone = trim($phone);
    // Remove leading + if present
    $phone = ltrim($phone, '+');
    // Convert 09xx or 9xx to 639xx
    if (strpos($phone, '63') !== 0) {
        if (strpos($phone, '0') === 0) {
            $phone = '63' . substr($phone, 1);
        } else {
            $phone = '63' . $phone;
        }
    }

    try {
        if ($is_admin) {
            $api_key = $_POST['api_key'] ?? '';
            $sender_id = $_POST['sender_id'] ?? '';
            updateSMSSettings($phone, $api_key, $sender_id, $sms_enabled);
        } else {
            // User: update their phone number in users table AND create/update their SMS settings
            $stmt = $pdo->prepare("UPDATE users SET phone_number = ? WHERE id = ?");
            $stmt->execute([$phone, $user_id]);
            $_SESSION['user_phone'] = $phone;
            
            // Get admin's API key for this user (sender_id not needed)
            $admin_settings = getSMSSettings();
            $api_key = $admin_settings['api_key'] ?? '';
            
            // Use fallback default if admin hasn't configured
            if (empty($api_key)) {
                $api_key = '272610012b89e1aae1c87bb86a16acdf3521fc3b'; // Default token
            }
            
            // Create/update user-specific SMS settings row (empty sender_id)
            updateSMSSettings($phone, $api_key, '', $sms_enabled, $user_id);

            // Handle password change
            $current_password = $_POST['current_password'] ?? '';
            $new_password = $_POST['new_password'] ?? '';
            $confirm_password = $_POST['confirm_password'] ?? '';
            if ($current_password && $new_password && $confirm_password) {
                if ($new_password === $confirm_password) {
                    if (changeUserPassword($user_id, $current_password, $new_password)) {
                        $password_success_msg = "Password changed successfully!";
                    } else {
                        $password_error_msg = "Current password is incorrect!";
                    }
                } else {
                    $password_error_msg = "New passwords do not match!";
                }
            }
        }
        $sms_success_msg = "Settings updated successfully!";
    } catch (Exception $e) {
        $sms_error_msg = "Error updating settings!";
    }
}

// Telegram update (admin only)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_telegram']) && $is_admin) {
    $bot_token = $_POST['bot_token'] ?? '';
    $chat_id = $_POST['chat_id'] ?? '';
    $telegram_enabled = isset($_POST['telegram_enabled']) ? 1 : 0;

    try {
        updateTelegramSettings($bot_token, $chat_id, $telegram_enabled);
        $telegram_success_msg = "Telegram settings updated successfully!";
    } catch (Exception $e) {
        $telegram_error_msg = "Error updating Telegram settings!";
    }
}

// Get settings - user-specific for non-admin, global for admin
$sms_settings = $is_admin ? getSMSSettings() : getSMSSettings($user_id);
$telegram_settings = getTelegramSettings();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Alert Settings</title>
<link rel="stylesheet" href="styles.css">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<style>
.settings-card { width: 100%; }
.card-header h2 { margin-bottom: 5px; }
.card-body { margin-top: 20px; }

.settings-section {
    margin-bottom: 30px;
    padding-bottom: 25px;
    border-bottom: 1px solid #eee;
}

.settings-section:last-of-type {
    border-bottom: none;
}

.password-wrapper { position: relative; }
.password-wrapper input { width: 100%; padding-right: 40px; }
.toggle-password { position: absolute; right: 10px; top: 50%; transform: translateY(-50%); border: none; background: transparent; cursor: pointer; font-size: 18px; }

.alert { 
    padding: 12px 15px; 
    border-radius: 6px; 
    margin-bottom: 15px;
    border-left: 4px solid;
}
.alert-success { 
    background-color: #d4edda; 
    color: #155724;
    border-left-color: #28a745;
}
.alert-error { 
    background-color: #f8d7da; 
    color: #721c24;
    border-left-color: #dc3545;
}

.info-box { 
    background-color: #f0f7ff; 
    padding: 12px 15px; 
    margin-bottom: 15px; 
    border-left: 4px solid #0fa47f;
    border-radius: 4px;
}

.form-group { 
    margin-bottom: 18px; 
}

.form-group label {
    display: block;
    margin-bottom: 6px;
    font-weight: 500;
    color: #333;
}

.form-group input[type=text], 
.form-group input[type=password] { 
    width: 100%; 
    padding: 10px;
    border-radius: 6px; 
    border: 1px solid #ddd;
    font-size: 14px;
    box-sizing: border-box;
}

.form-group input[type=text]:focus, 
.form-group input[type=password]:focus {
    outline: none;
    border-color: #0fa47f;
    box-shadow: 0 0 5px rgba(15, 164, 127, 0.3);
}

.form-group-checkbox {
    display: flex;
    align-items: center;
    margin-bottom: 15px;
}

.form-group-checkbox input[type=checkbox] {
    width: 18px;
    height: 18px;
    margin-right: 10px;
    cursor: pointer;
}

.form-group-checkbox label {
    margin: 0;
    cursor: pointer;
}

.btn-group { 
    margin-top: 20px;
    display: flex;
    gap: 10px;
}

.btn { 
    padding: 10px 25px; 
    border: none; 
    border-radius: 6px; 
    cursor: pointer;
    font-weight: 500;
    transition: all 0.3s ease;
}

.btn-save { 
    background-color: #0fa47f; 
    color: white;
}

.btn-save:hover {
    background-color: #0d8a68;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(15, 164, 127, 0.4);
}

.btn-back { 
    background-color: #f0f0f0; 
    color: #333; 
    text-decoration: none; 
    display: inline-block;
}

.btn-back:hover {
    background-color: #e0e0e0;
}

.section-title { 
    font-weight: 600; 
    margin-bottom: 15px; 
    font-size: 16px;
    color: #333;
}

hr {
    border: none;
    border-top: 1px solid #eee;
    margin: 25px 0;
}
</style>
</head>
<body class="admin-page">
<!-- Sidebar -->
<button class="menu-toggle" id="menuToggle" onclick="toggleMenu()">
  <span></span><span></span><span></span>
</button>
<div class="sidebar" id="sidebar">
    <div class="sidebar-brand"><span>Noise Monitoring</span></div>
    <?php if ($is_admin): ?>
        <a href="admindashboard.php" class="sidebar-link">Dashboard</a>
        <a href="zones.php" class="sidebar-link">Zones</a>
        <a href="logs.php" class="sidebar-link">Accounts</a>
        <a href="alert_settings.php" class="sidebar-link active">Settings</a>
    <?php else: ?>
        <a href="userdashboard.php" class="sidebar-link">Dashboard</a>
        <a href="zones.php" class="sidebar-link">Zones</a>
        <a href="logs.php" class="sidebar-link">Logs</a>
        <a href="alert_settings.php" class="sidebar-link active">Settings</a>
    <?php endif; ?>
    <div class="sidebar-bottom">
        <span class="sidebar-user">👤 <?= htmlspecialchars($_SESSION['username']) ?></span>
        <a href="#" onclick="return confirmLogout();" class="sidebar-link logout">Logout</a>
    </div>
</div>

<header>
    <div class="brand-wrapper">
        <div class="brand">
            <div class="brand-text">
                <div class="brand-name">Settings</div>
                <div class="brand-sub">Configure alerts and account info</div>
            </div>
        </div>
    </div>
</header>

<div class="container">
    <div class="settings-card">
        <div class="card-header">
            <h2>Alert Settings</h2>
            <p>Manage SMS/Telegram alerts and account info</p>
        </div>
        <div class="card-body">
            <!-- Alerts -->
            <?php if (isset($sms_success_msg)) echo '<div class="alert alert-success">'.$sms_success_msg.'</div>'; ?>
            <?php if (isset($sms_error_msg)) echo '<div class="alert alert-error">'.$sms_error_msg.'</div>'; ?>
            <?php if (isset($telegram_success_msg)) echo '<div class="alert alert-success">'.$telegram_success_msg.'</div>'; ?>
            <?php if (isset($telegram_error_msg)) echo '<div class="alert alert-error">'.$telegram_error_msg.'</div>'; ?>
            <?php if (isset($password_success_msg)) echo '<div class="alert alert-success">'.$password_success_msg.'</div>'; ?>
            <?php if (isset($password_error_msg)) echo '<div class="alert alert-error">'.$password_error_msg.'</div>'; ?>

            <div class="info-box">ℹ️ Notifications are sent when noise exceeds the threshold.</div>

            <!-- Admin SMS & Telegram -->
            <?php if ($is_admin): ?>
            <form method="POST">
                <div class="settings-section">
                    <div class="section-title">SMS Alerts</div>
                    <div class="form-group-checkbox"><input type="checkbox" id="sms_enabled" name="sms_enabled" <?= $sms_settings['enabled'] ?? 0 ? 'checked' : '' ?>><label for="sms_enabled">Enable SMS notifications</label></div>
                    <div class="form-group"><label>Default Phone Number</label><input type="text" name="phone_number" value="<?= htmlspecialchars($sms_settings['phone_number']) ?>"></div>
                    <div class="form-group"><label>API Token</label><input type="text" name="api_key" value="<?= htmlspecialchars($sms_settings['api_key']) ?>"></div>
                    <div class="form-group"><label>Sender ID (Optional)</label><input type="text" name="sender_id" value="<?= htmlspecialchars($sms_settings['sender_id']) ?>" placeholder="Leave blank if not required"></div>
                    <div class="btn-group"><button type="submit" name="submit_sms" class="btn btn-save">Save SMS</button></div>
                </div>
            </form>
            <form method="POST">
                <div class="settings-section">
                    <div class="section-title">Telegram Alerts</div>
                    <div class="form-group-checkbox"><input type="checkbox" id="telegram_enabled" name="telegram_enabled" <?= $telegram_settings['enabled'] ?? 0 ? 'checked' : '' ?>><label for="telegram_enabled">Enable Telegram</label></div>
                    <div class="form-group"><label>Bot Token</label><input type="text" name="bot_token" value="<?= htmlspecialchars($telegram_settings['bot_token']) ?>"></div>
                    <div class="form-group"><label>Chat ID</label><input type="text" name="chat_id" value="<?= htmlspecialchars($telegram_settings['chat_id']) ?>"></div>
                    <div class="btn-group"><button type="submit" name="submit_telegram" class="btn btn-save">Save Telegram</button></div>
                </div>
            </form>
            <?php else: ?>
            <!-- User phone and password -->
            <form method="POST">
                <div class="settings-section">
                    <div class="section-title">SMS Alerts & Phone</div>
                    <div class="info-box">ℹ️ SMS alerts will be sent to your phone number when noise is detected while you're logged in.</div>
                    <div class="form-group-checkbox"><input type="checkbox" id="sms_enabled" name="sms_enabled" <?= ($sms_settings['enabled'] ?? 0) ? 'checked' : '' ?>><label for="sms_enabled">Enable SMS notifications for my account</label></div>
                    <div class="form-group"><label>Phone Number</label><input type="text" name="phone_number" value="<?= htmlspecialchars($sms_settings['phone_number'] ?? $user_phone) ?>" placeholder="09171234567 or 639171234567" required></div>
                    <hr style="margin:20px 0;">
                    <div class="section-title">Change Password (Optional)</div>
                    <div class="form-group"><label>Current Password</label><input type="password" name="current_password" placeholder="Leave blank to keep current password"></div>
                    <div class="form-group"><label>New Password</label><input type="password" name="new_password" placeholder="Enter new password"></div>
                    <div class="form-group"><label>Confirm Password</label><input type="password" name="confirm_password" placeholder="Re-enter new password"></div>
                    <div class="btn-group">
                        <button type="submit" name="submit_sms" class="btn btn-save">Update Settings</button>
                    </div>
                </div>
            </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function toggleMenu() { document.getElementById('sidebar').classList.toggle('active'); }
function confirmLogout() {
    Swal.fire({title:'Logout?',text:'Are you sure?',icon:'warning',showCancelButton:true,confirmButtonText:'Yes',cancelButtonText:'Cancel'})
    .then(r=>{if(r.isConfirmed){window.location.href='index.php?logout=true';}});
}
</script>
</body>
</html>
