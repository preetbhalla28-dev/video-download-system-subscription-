<?php
/**
 * Database Configuration
 * Video Download System with Premium Subscription
 */

// Auto-detect environment
$is_local = (strpos($_SERVER['HTTP_HOST'] ?? 'localhost', 'localhost') !== false || 
             strpos($_SERVER['HTTP_HOST'] ?? '127.0.0.1', '127.0.0.1') !== false);

if ($is_local) {
    define('DB_HOST', 'localhost');
    define('DB_NAME', 'vidvault');
    define('DB_USER', 'root');
    define('DB_PASS', '');
} else {
    define('DB_HOST', 'sql306.infinityfree.com');
    define('DB_NAME', 'if0_42112543_vidvault');
    define('DB_USER', 'if0_42112543');
    define('DB_PASS', 'rmIcxXjlSSua');
}

// Razorpay Test Keys
define('RAZORPAY_KEY_ID', 'rzp_test_XXXXXXXXXXXXXX');
define('RAZORPAY_KEY_SECRET', 'XXXXXXXXXXXXXXXXXXXXXXXX');

// YouTube Data API Key
define('YOUTUBE_API_KEY', 'AIzaSyAr3IZZB5k0OlMDFGNg9uSQKMyWT_5dr_o');

// Application Settings
define('SITE_NAME', 'VidVault');

// Auto-detect environment (localhost vs InfinityFree)
$is_local = (strpos($_SERVER['HTTP_HOST'] ?? 'localhost', 'localhost') !== false || 
             strpos($_SERVER['HTTP_HOST'] ?? '127.0.0.1', '127.0.0.1') !== false);

$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
$domain = $_SERVER['HTTP_HOST'] ?? 'localhost';

if ($is_local) {
    define('SITE_URL', $protocol . "://" . $domain . "/Video%20Download%20System%20with%20Premium%20Subscription/vidvalt");
} else {
    define('SITE_URL', $protocol . "://" . $domain);
}

define('UPLOAD_DIR', __DIR__ . '/../uploads/');
define('VIDEO_DIR', __DIR__ . '/../uploads/videos/');
define('THUMB_DIR', __DIR__ . '/../uploads/thumbnails/');

// Subscription Plans (Prices in INR)
define('PLAN_BRONZE_PRICE', 10);
define('PLAN_SILVER_PRICE', 50);
define('PLAN_GOLD_PRICE', 100);

// Video Watch Time Limits (in minutes)
define('PLAN_FREE_LIMIT_MIN', 5);
define('PLAN_BRONZE_LIMIT_MIN', 7);
define('PLAN_SILVER_LIMIT_MIN', 10);
define('PLAN_GOLD_LIMIT_MIN', -1); // Unlimited

// Free User Download Limit
define('FREE_DAILY_LIMIT', 1);

// Session Configuration
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database Connection
try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $e) {
    // During setup, we may not have the DB yet
    $pdo = null;
}

// Timezone
date_default_timezone_set('Asia/Kolkata');
