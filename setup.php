<?php
/**
 * Database Setup Script
 * Creates all required tables and seeds sample data
 */

$is_local = (strpos($_SERVER['HTTP_HOST'] ?? 'localhost', 'localhost') !== false || 
             strpos($_SERVER['HTTP_HOST'] ?? '127.0.0.1', '127.0.0.1') !== false);

if ($is_local) {
    $host = 'localhost';
    $user = 'root';
    $pass = '';
    $dbname = 'vidvault';
} else {
    $host = 'sql306.infinityfree.com';
    $user = 'if0_42112543';
    $pass = 'rmIcxXjlSSua';
    $dbname = 'if0_42112543_vidvault';
}

try {
    // Connect without database to create it
    $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);

    // Create database
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbname` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `$dbname`");

    // Users Table
    $pdo->exec("CREATE TABLE IF NOT EXISTS `users` (
        `user_id` INT AUTO_INCREMENT PRIMARY KEY,
        `name` VARCHAR(100) NOT NULL,
        `email` VARCHAR(150) NOT NULL UNIQUE,
        `password` VARCHAR(255) NOT NULL,
        `avatar` VARCHAR(255) DEFAULT NULL,
        `account_type` ENUM('free', 'premium', 'admin') DEFAULT 'free',
        `current_plan` ENUM('free', 'bronze', 'silver', 'gold', 'admin') DEFAULT 'free',
        `premium_expiry` DATETIME DEFAULT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        `is_active` TINYINT(1) DEFAULT 1
    ) ENGINE=InnoDB");

    // Watch History Table
    $pdo->exec("CREATE TABLE IF NOT EXISTS `watch_history` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `user_id` INT NOT NULL,
        `video_id` INT NOT NULL,
        `watched_minutes` INT DEFAULT 0,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY `user_video` (`user_id`, `video_id`),
        FOREIGN KEY (`user_id`) REFERENCES `users`(`user_id`) ON DELETE CASCADE
    ) ENGINE=InnoDB");

    // Videos Table
    $pdo->exec("CREATE TABLE IF NOT EXISTS `videos` (
        `video_id` INT AUTO_INCREMENT PRIMARY KEY,
        `title` VARCHAR(255) NOT NULL,
        `description` TEXT,
        `video_url` VARCHAR(500) NOT NULL,
        `thumbnail_url` VARCHAR(500) DEFAULT NULL,
        `duration` VARCHAR(20) DEFAULT NULL,
        `file_size` BIGINT DEFAULT 0,
        `category` VARCHAR(100) DEFAULT 'General',
        `views` INT DEFAULT 0,
        `download_count` INT DEFAULT 0,
        `is_active` TINYINT(1) DEFAULT 1,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB");

    // Downloads Table
    $pdo->exec("CREATE TABLE IF NOT EXISTS `downloads` (
        `download_id` INT AUTO_INCREMENT PRIMARY KEY,
        `user_id` INT NOT NULL,
        `video_id` INT NOT NULL,
        `download_time` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        `status` ENUM('completed', 'failed', 'pending') DEFAULT 'completed',
        FOREIGN KEY (`user_id`) REFERENCES `users`(`user_id`) ON DELETE CASCADE,
        FOREIGN KEY (`video_id`) REFERENCES `videos`(`video_id`) ON DELETE CASCADE
    ) ENGINE=InnoDB");

    // Payments Table
    $pdo->exec("CREATE TABLE IF NOT EXISTS `payments` (
        `payment_id` INT AUTO_INCREMENT PRIMARY KEY,
        `user_id` INT NOT NULL,
        `razorpay_order_id` VARCHAR(255) DEFAULT NULL,
        `razorpay_payment_id` VARCHAR(255) DEFAULT NULL,
        `razorpay_signature` VARCHAR(255) DEFAULT NULL,
        `amount` DECIMAL(10,2) NOT NULL,
        `currency` VARCHAR(10) DEFAULT 'INR',
        `status` ENUM('pending', 'successful', 'failed', 'refunded') DEFAULT 'pending',
        `payment_date` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (`user_id`) REFERENCES `users`(`user_id`) ON DELETE CASCADE
    ) ENGINE=InnoDB");

    // Notifications Table
    $pdo->exec("CREATE TABLE IF NOT EXISTS `notifications` (
        `notification_id` INT AUTO_INCREMENT PRIMARY KEY,
        `user_id` INT NOT NULL,
        `title` VARCHAR(255) NOT NULL,
        `message` TEXT NOT NULL,
        `type` ENUM('download', 'payment', 'subscription', 'system') DEFAULT 'system',
        `is_read` TINYINT(1) DEFAULT 0,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (`user_id`) REFERENCES `users`(`user_id`) ON DELETE CASCADE
    ) ENGINE=InnoDB");

    // Insert Admin User (password: admin123)
    $adminPass = password_hash('admin123', PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT IGNORE INTO `users` (`name`, `email`, `password`, `account_type`) VALUES (?, ?, ?, 'admin')");
    $stmt->execute(['Admin', 'admin@vidvault.com', $adminPass]);

    $success = true;
    $message = "Database setup completed successfully! Demo data removed.";

} catch (PDOException $e) {
    $success = false;
    $message = "Setup failed: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setup — VidVault</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #0f0c29, #302b63, #24243e);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
        }
        .setup-card {
            background: rgba(255,255,255,0.05);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 24px;
            padding: 48px;
            max-width: 600px;
            width: 90%;
            text-align: center;
        }
        .setup-card h1 {
            font-size: 2rem;
            margin-bottom: 8px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .setup-card p { color: rgba(255,255,255,0.7); margin-bottom: 24px; }
        .status {
            padding: 20px;
            border-radius: 12px;
            margin: 24px 0;
            font-weight: 600;
        }
        .status.success {
            background: rgba(16, 185, 129, 0.15);
            border: 1px solid rgba(16, 185, 129, 0.3);
            color: #10b981;
        }
        .status.error {
            background: rgba(239, 68, 68, 0.15);
            border: 1px solid rgba(239, 68, 68, 0.3);
            color: #ef4444;
        }
        .credentials {
            background: rgba(255,255,255,0.05);
            border-radius: 12px;
            padding: 20px;
            text-align: left;
            margin: 20px 0;
        }
        .credentials h3 {
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: rgba(255,255,255,0.5);
            margin-bottom: 12px;
        }
        .cred-row {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid rgba(255,255,255,0.05);
        }
        .cred-row:last-child { border-bottom: none; }
        .cred-label { color: rgba(255,255,255,0.6); }
        .cred-value { color: #667eea; font-family: monospace; }
        .btn {
            display: inline-block;
            padding: 14px 32px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: #fff;
            text-decoration: none;
            border-radius: 12px;
            font-weight: 600;
            margin-top: 20px;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 30px rgba(102, 126, 234, 0.3);
        }
    </style>
</head>
<body>
    <div class="setup-card">
        <h1>🎬 VidVault Setup</h1>
        <p>Video Download System with Premium Subscription</p>

        <div class="status <?= $success ? 'success' : 'error' ?>">
            <?= $success ? '✅' : '❌' ?> <?= htmlspecialchars($message) ?>
        </div>

        <?php if ($success): ?>
        <div class="credentials">
            <h3>Admin Credentials</h3>
            <div class="cred-row">
                <span class="cred-label">Email:</span>
                <span class="cred-value">admin@vidvault.com</span>
            </div>
            <div class="cred-row">
                <span class="cred-label">Password:</span>
                <span class="cred-value">admin123</span>
            </div>
        </div>

        <a href="index.php" class="btn">🚀 Launch VidVault</a>
        <?php endif; ?>
    </div>
</body>
</html>
