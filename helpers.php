<?php
/**
 * Helper Functions
 * Video Download System
 */

require_once __DIR__ . '/database.php';

// Prevent 500 Error if Database isn't setup
if ($pdo === null && basename($_SERVER['PHP_SELF']) !== 'setup.php' && basename($_SERVER['PHP_SELF']) !== 'update_db.php') {
    die("<h2>Database Connection Failed.</h2><p>Please check your config or run <a href='setup.php'>setup.php</a> to install the database locally.</p>");
}

/**
 * Check if user is logged in
 */
function isLoggedIn(): bool {
    return isset($_SESSION['user_id']);
}

/**
 * Check if user is admin
 */
function isAdmin(): bool {
    return isset($_SESSION['account_type']) && $_SESSION['account_type'] === 'admin';
}

/**
 * Get current user plan details
 */
function getCurrentPlan(): string {
    if (!isLoggedIn()) return 'free';
    
    global $pdo;
    $stmt = $pdo->prepare("SELECT current_plan, premium_expiry, account_type FROM users WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    
    if (!$user) return 'free';
    if ($user['current_plan'] === 'admin' || $user['account_type'] === 'admin') return 'gold'; // Admin gets everything
    
    // Check if subscription expired
    if ($user['premium_expiry'] && strtotime($user['premium_expiry']) < time()) {
        // Expired, revert to free
        $pdo->prepare("UPDATE users SET current_plan = 'free' WHERE user_id = ?")->execute([$_SESSION['user_id']]);
        return 'free';
    }
    
    return $user['current_plan'] ?? 'free';
}

/**
 * Check if user is premium (any paid plan)
 */
function isPremium(): bool {
    $plan = getCurrentPlan();
    return in_array($plan, ['bronze', 'silver', 'gold']);
}

/**
 * Get Video Watch Limit in Minutes for the current user
 */
function getWatchLimit(): int {
    $plan = getCurrentPlan();
    switch ($plan) {
        case 'bronze': return PLAN_BRONZE_LIMIT_MIN;
        case 'silver': return PLAN_SILVER_LIMIT_MIN;
        case 'gold': return PLAN_GOLD_LIMIT_MIN;
        default: return PLAN_FREE_LIMIT_MIN;
    }
}

/**
 * Get watched minutes for a specific video
 */
function getWatchedMinutes(int $videoId): int {
    if (!isLoggedIn()) return 0;
    
    global $pdo;
    $stmt = $pdo->prepare("SELECT watched_minutes FROM watch_history WHERE user_id = ? AND video_id = ?");
    $stmt->execute([$_SESSION['user_id'], $videoId]);
    return (int) $stmt->fetchColumn();
}

/**
 * Get remaining downloads for today (free users)
 */
function getRemainingDownloads(): int {
    if (!isLoggedIn()) return 0;
    if (isPremium()) return -1; // unlimited
    
    global $pdo;
    $today = date('Y-m-d');
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM downloads WHERE user_id = ? AND DATE(download_time) = ? AND status = 'completed'");
    $stmt->execute([$_SESSION['user_id'], $today]);
    $count = $stmt->fetchColumn();
    
    return max(0, FREE_DAILY_LIMIT - $count);
}

/**
 * Get current user data
 */
function getCurrentUser(): ?array {
    if (!isLoggedIn()) return null;
    
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch() ?: null;
}

/**
 * Redirect with message
 */
function redirect(string $url, string $message = '', string $type = 'success'): void {
    if ($message) {
        $_SESSION['flash_message'] = $message;
        $_SESSION['flash_type'] = $type;
    }
    // Using JS/Meta refresh instead of HTTP header to bypass InfinityFree WAF redirect loops
    echo "<!DOCTYPE html><html><head>";
    echo "<meta http-equiv='refresh' content='0;url={$url}'>";
    echo "<script>window.location.replace('{$url}');</script>";
    echo "</head><body>Redirecting...</body></html>";
    exit;
}

/**
 * Display flash message
 */
function flashMessage(): string {
    if (!isset($_SESSION['flash_message'])) return '';
    
    $message = $_SESSION['flash_message'];
    $type = $_SESSION['flash_type'] ?? 'success';
    
    unset($_SESSION['flash_message'], $_SESSION['flash_type']);
    
    $icons = ['success' => '✅', 'error' => '❌', 'warning' => '⚠️', 'info' => 'ℹ️'];
    $icon = $icons[$type] ?? '';
    
    return "<div class='flash-message flash-{$type}' id='flashMsg'>
        <span>{$icon} {$message}</span>
        <button onclick='this.parentElement.remove()'>×</button>
    </div>";
}

/**
 * Format file size
 */
function formatFileSize(int $bytes): string {
    if ($bytes >= 1073741824) return number_format($bytes / 1073741824, 2) . ' GB';
    if ($bytes >= 1048576) return number_format($bytes / 1048576, 2) . ' MB';
    if ($bytes >= 1024) return number_format($bytes / 1024, 2) . ' KB';
    return $bytes . ' B';
}

/**
 * Format relative time
 */
function timeAgo(string $datetime): string {
    $now = new DateTime();
    $ago = new DateTime($datetime);
    $diff = $now->diff($ago);

    if ($diff->y > 0) return $diff->y . ' year' . ($diff->y > 1 ? 's' : '') . ' ago';
    if ($diff->m > 0) return $diff->m . ' month' . ($diff->m > 1 ? 's' : '') . ' ago';
    if ($diff->d > 0) return $diff->d . ' day' . ($diff->d > 1 ? 's' : '') . ' ago';
    if ($diff->h > 0) return $diff->h . ' hour' . ($diff->h > 1 ? 's' : '') . ' ago';
    if ($diff->i > 0) return $diff->i . ' minute' . ($diff->i > 1 ? 's' : '') . ' ago';
    return 'Just now';
}

/**
 * Sanitize output
 */
function e(string $str): string {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

/**
 * Generate CSRF token
 */
function csrfToken(): string {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF token
 */
function verifyCsrf(string $token): bool {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Create notification
 */
function createNotification(int $userId, string $title, string $message, string $type = 'system'): void {
    global $pdo;
    $stmt = $pdo->prepare("INSERT INTO notifications (user_id, title, message, type) VALUES (?, ?, ?, ?)");
    $stmt->execute([$userId, $title, $message, $type]);
}

/**
 * YouTube API Functions
 */
function fetchYouTubeAPI(string $endpoint, array $params = []) {
    $params['key'] = YOUTUBE_API_KEY;
    $url = "https://www.googleapis.com/youtube/v3/" . $endpoint . "?" . http_build_query($params);
    
    // Simple file cache (1 hour)
    $cacheDir = __DIR__ . '/../uploads/yt_cache';
    if (!is_dir($cacheDir)) @mkdir($cacheDir, 0777, true);
    $cacheFile = $cacheDir . '/yt_cache_' . md5($url) . '.json';
    
    if (file_exists($cacheFile) && (time() - filemtime($cacheFile)) < 3600) {
        return json_decode(file_get_contents($cacheFile), true);
    }
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    $response = curl_exec($ch);
    curl_close($ch);
    
    if ($response) {
        @file_put_contents($cacheFile, $response);
        return json_decode($response, true);
    }
    return null;
}

function getTrendingYouTubeVideos($max = 12) {
    $data = fetchYouTubeAPI('videos', [
        'part' => 'snippet,contentDetails,statistics',
        'chart' => 'mostPopular',
        'regionCode' => 'US',
        'maxResults' => $max
    ]);
    return $data['items'] ?? [];
}

function searchYouTubeVideos($query, $max = 12) {
    $data = fetchYouTubeAPI('search', [
        'part' => 'snippet',
        'q' => $query,
        'type' => 'video',
        'maxResults' => $max
    ]);
    return $data['items'] ?? [];
}

function getYouTubeVideoDetails($videoId) {
    $data = fetchYouTubeAPI('videos', [
        'part' => 'snippet,contentDetails,statistics',
        'id' => $videoId
    ]);
    return $data['items'][0] ?? null;
}
