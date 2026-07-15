<?php
require_once __DIR__ . '/config/database.php';

try {
    // Add current_plan to users if not exists
    try {
        $pdo->exec("ALTER TABLE `users` ADD COLUMN `current_plan` ENUM('free', 'bronze', 'silver', 'gold', 'admin') DEFAULT 'free'");
        echo "Added current_plan to users table.<br>";
    } catch (PDOException $e) {
        echo "Column current_plan may already exist.<br>";
    }

    // Create WatchHistory table
    $pdo->exec("CREATE TABLE IF NOT EXISTS `watch_history` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `user_id` INT NOT NULL,
        `video_id` INT NOT NULL,
        `watched_minutes` INT DEFAULT 0,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY `user_video` (`user_id`, `video_id`),
        FOREIGN KEY (`user_id`) REFERENCES `users`(`user_id`) ON DELETE CASCADE
    ) ENGINE=InnoDB");
    echo "Created watch_history table.<br>";

    // Update account_type logic or migrate existing 'premium' users to 'gold'
    $pdo->exec("UPDATE `users` SET `current_plan` = 'gold' WHERE `account_type` = 'premium'");
    $pdo->exec("UPDATE `users` SET `current_plan` = 'admin' WHERE `account_type` = 'admin'");

    echo "<h3>Database Upgrade Successful!</h3>";
} catch (PDOException $e) {
    echo "<h3>Error upgrading database: " . $e->getMessage() . "</h3>";
}
