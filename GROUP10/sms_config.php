<?php
require_once __DIR__ . '/db.php';

// Initialize SMS settings table if not exists
function initializeSMSSettingsTable() {
    global $pdo;

    try {
        $query = "CREATE TABLE IF NOT EXISTS sms_settings (
            id INT PRIMARY KEY AUTO_INCREMENT,
            user_id INT NULL,
            phone_number VARCHAR(20) NOT NULL,
            api_key VARCHAR(255) NOT NULL,
            sender_id VARCHAR(50) NOT NULL,
            enabled BOOLEAN DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            KEY idx_user_id (user_id)
        )";

        $pdo->exec($query);
        
        // Add user_id column if it doesn't exist (for existing tables)
        try {
            $pdo->exec("ALTER TABLE sms_settings ADD COLUMN user_id INT NULL AFTER id");
        } catch (PDOException $e) {
            // Column already exists, ignore
        }
        
        return true;
    } catch (PDOException $e) {
        error_log("SMS Settings Table Creation Error: " . $e->getMessage());
        return false;
    }
}

// Initialize table on first load
initializeSMSSettingsTable();
?>
