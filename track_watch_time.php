<?php
require_once __DIR__ . '/config/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die(json_encode(['error' => 'Invalid request']));
}

if (!isLoggedIn()) {
    die(json_encode(['error' => 'Not logged in']));
}

$data = json_decode(file_get_contents('php://input'), true);
$videoId = $data['video_id'] ?? 0;
$action = $data['action'] ?? '';

if (!$videoId) {
    die(json_encode(['error' => 'No video ID']));
}

$limit = getWatchLimit();

// Calculate total watched minutes across all videos
$stmt = $pdo->prepare("SELECT SUM(watched_minutes) FROM watch_history WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$totalWatched = (int) $stmt->fetchColumn();

if ($action === 'ping') {
    if ($limit !== -1 && $totalWatched >= $limit) {
        echo json_encode(['stop' => true, 'message' => "You have reached your global {$limit} minutes viewing limit. Upgrade your plan to continue watching."]);
    } else {
        echo json_encode(['stop' => false]);
    }
    exit;
}

if ($action === 'update') {
    if ($limit !== -1 && $totalWatched >= $limit) {
        echo json_encode(['stop' => true, 'message' => "You have reached your global {$limit} minutes viewing limit. Upgrade your plan to continue watching."]);
        exit;
    }
    
    // Add 1 minute to history for this video
    $stmt = $pdo->prepare("INSERT INTO watch_history (user_id, video_id, watched_minutes) VALUES (?, ?, 1) ON DUPLICATE KEY UPDATE watched_minutes = watched_minutes + 1");
    $stmt->execute([$_SESSION['user_id'], $videoId]);
    
    // Check if newly updated hit limit
    if ($limit !== -1 && ($totalWatched + 1) >= $limit) {
        echo json_encode(['stop' => true, 'message' => "You have reached your global {$limit} minutes viewing limit. Upgrade your plan to continue watching."]);
    } else {
        echo json_encode(['stop' => false]);
    }
    exit;
}

echo json_encode(['error' => 'Unknown action']);
