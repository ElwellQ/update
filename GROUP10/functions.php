<?php
require_once __DIR__ . '/db.php'; // make sure $pdo is your PDO connection

/* -------------------- Alerts -------------------- */
function create_alert_if_needed($zone, $db_value) {
    global $pdo;
    $threshold = 75; // hardcoded threshold

    if ($db_value >= $threshold) {
        $stmt = $pdo->prepare("INSERT INTO alerts (zone, db_value) VALUES (?, ?)");
        $stmt->execute([$zone, $db_value]);
        return $pdo->lastInsertId();
    }
    return null;
}

/* -------------------- Zones Functions -------------------- */
function get_zones() {
    global $pdo;
    $stmt = $pdo->query("SELECT * FROM zones ORDER BY id DESC");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function get_zone_name($id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT location FROM zones WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetchColumn();
}

function get_all_zone_noise() {
    global $pdo;
    $stmt = $pdo->query("SELECT id, location, current_db FROM zones ORDER BY id DESC");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/* -------------------- SMS Settings -------------------- */
/* -------------------- SMS Settings -------------------- */

// Get SMS settings for a specific user or global admin settings
function getSMSSettings($user_id = null) {
    global $pdo;
    $defaultToken = '272610012b89e1aae1c87bb86a16acdf3521fc3b';
    
    // If user_id provided, try to get user-specific settings first
    if ($user_id !== null) {
        $stmt = $pdo->prepare("SELECT * FROM sms_settings WHERE user_id = ? LIMIT 1");
        $stmt->execute([$user_id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            return $row;
        }
    }
    
    // Fallback to global admin settings (user_id IS NULL)
    $stmt = $pdo->query("SELECT * FROM sms_settings WHERE user_id IS NULL ORDER BY id ASC LIMIT 1");
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        return [
            'phone_number' => '',
            'api_key' => $defaultToken,
            'sender_id' => '',
            'enabled' => 0
        ];
    }
    if (empty($row['api_key'])) {
        $row['api_key'] = $defaultToken;
    }
    return $row;
}

// Update or create SMS settings for a user or admin
function updateSMSSettings($phone, $api_key, $sender_id, $enabled = 1, $user_id = null) {
    global $pdo;
    
    // Check if a row exists for this user
    if ($user_id !== null) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM sms_settings WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $exists = (int)$stmt->fetchColumn() > 0;
    } else {
        $stmt = $pdo->query("SELECT COUNT(*) FROM sms_settings WHERE user_id IS NULL");
        $exists = (int)$stmt->fetchColumn() > 0;
    }
    
    if ($exists) {
        if ($user_id !== null) {
            $stmt = $pdo->prepare("UPDATE sms_settings SET phone_number = ?, api_key = ?, sender_id = ?, enabled = ?, updated_at = NOW() WHERE user_id = ?");
            return $stmt->execute([$phone, $api_key, $sender_id, (int)$enabled, $user_id]);
        } else {
            $stmt = $pdo->prepare("UPDATE sms_settings SET phone_number = ?, api_key = ?, sender_id = ?, enabled = ?, updated_at = NOW() WHERE user_id IS NULL");
            return $stmt->execute([$phone, $api_key, $sender_id, (int)$enabled]);
        }
    } else {
        $stmt = $pdo->prepare("INSERT INTO sms_settings (user_id, phone_number, api_key, sender_id, enabled) VALUES (?, ?, ?, ?, ?)");
        return $stmt->execute([$user_id, $phone, $api_key, $sender_id, (int)$enabled]);
    }
}

// Get active SMS recipients - optionally filtered by user_id
function getAllSMSRecipients($user_id = null) {
    global $pdo;
    
    if ($user_id !== null) {
        // Get only this user's settings
        $stmt = $pdo->prepare("SELECT * FROM sms_settings WHERE user_id = ? AND enabled = 1 LIMIT 1");
        $stmt->execute([$user_id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ? [$result] : [];
    } else {
        // Get global admin settings (for backwards compatibility)
        $stmt = $pdo->query("SELECT * FROM sms_settings WHERE user_id IS NULL AND enabled = 1 ORDER BY id ASC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

// Update a recipient by ID (optional)
function updateSMSRecipient($id, $phone, $api_key, $sender_id, $enabled) {
    global $pdo;
    $stmt = $pdo->prepare("UPDATE sms_settings SET phone_number = ?, api_key = ?, sender_id = ?, enabled = ? WHERE id = ?");
    return $stmt->execute([$phone, $api_key, $sender_id, (int)$enabled, $id]);
}

// Fetch a single recipient by ID
function getSMSRecipient($id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM sms_settings WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}


/* -------------------- Telegram Settings -------------------- */
function getTelegramSettings() {
    global $pdo;
    $stmt = $pdo->query("SELECT * FROM telegram_settings LIMIT 1");
    $settings = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$settings) {
        return [
            'bot_token' => '',
            'chat_id' => '',
            'enabled' => 0
        ];
    }
    return $settings;
}

function updateTelegramSettings($bot_token, $chat_id, $enabled) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM telegram_settings");
    $stmt->execute();
    $exists = $stmt->fetchColumn() > 0;

    if ($exists) {
        $stmt = $pdo->prepare("UPDATE telegram_settings SET bot_token = ?, chat_id = ?, enabled = ?");
        return $stmt->execute([$bot_token, $chat_id, $enabled]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO telegram_settings (bot_token, chat_id, enabled) VALUES (?, ?, ?)");
        return $stmt->execute([$bot_token, $chat_id, $enabled]);
    }
}

/* -------------------- User Password -------------------- */
function changeUserPassword($user_id, $current_password, $new_password) {
    global $pdo;

    // Fetch current password hash
    $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$result || !password_verify($current_password, $result['password'])) {
        return false; // current password is incorrect
    }

    // Hash new password and update
    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
    return $stmt->execute([$hashed_password, $user_id]);
}
