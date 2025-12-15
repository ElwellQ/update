<?php
require_once __DIR__ . '/db.php';

// Initialize Telegram settings table if not exists
function initializeTelegramSettingsTable() {
    global $pdo;

    try {
        $query = "CREATE TABLE IF NOT EXISTS telegram_settings (
            id INT PRIMARY KEY AUTO_INCREMENT,
            bot_token VARCHAR(255) NOT NULL,
            chat_id VARCHAR(255) NOT NULL,
            enabled BOOLEAN DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )";

        return $pdo->exec($query);
    } catch (PDOException $e) {
        error_log("Telegram Settings Table Creation Error: " . $e->getMessage());
        return false;
    }
}

// Initialize table on first load
initializeTelegramSettingsTable();
?>
