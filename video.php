<?php
/**
 * Video Player & Download Page (Database Driven)
 */
require_once __DIR__ . '/config/helpers.php';

$video_id = $_GET['id'] ?? null;
$action = $_GET['action'] ?? null;

if (!$video_id) {
    redirect('index.php', 'Video not found.', 'error');
}

// Check if it's a dynamic YouTube video
if (strpos($video_id, 'yt_') === 0) {
    $actual_yt_id = substr($video_id, 3);
    
    // Check if it's already in our database by URL
    $yt_url = 'https://www.youtube.com/watch?v=' . $actual_yt_id;
    $stmt = $pdo->prepare("SELECT * FROM videos WHERE video_url = ? LIMIT 1");
    $stmt->execute([$yt_url]);
    $video = $stmt->fetch();
    
    // If not in database, fetch from API and save it
    if (!$video) {
        $yt_data = getYouTubeVideoDetails($actual_yt_id);
        if ($yt_data) {
            $title = $yt_data['snippet']['title'];
            $desc = $yt_data['snippet']['description'];
            $thumb = $yt_data['snippet']['thumbnails']['high']['url'] ?? '';
            $views = $yt_data['statistics']['viewCount'] ?? 0;
            
            $stmt = $pdo->prepare("INSERT INTO videos (title, description, video_url, thumbnail_url, category, views) VALUES (?, ?, ?, ?, 'YouTube', ?)");
            $stmt->execute([$title, $desc, $yt_url, $thumb, $views]);
            
            // Now fetch it so we have the proper local video_id
            $stmt = $pdo->prepare("SELECT * FROM videos WHERE video_url = ? LIMIT 1");
            $stmt->execute([$yt_url]);
            $video = $stmt->fetch();
        } else {
            redirect('index.php', 'YouTube video could not be loaded.', 'error');
        }
    }
    
    // Set the $video_id to our local database ID for the rest of the script
    $video_id = $video['video_id'];
    
} else {
    // Normal database fetch for local videos
    $stmt = $pdo->prepare("SELECT * FROM videos WHERE video_id = ? AND is_active = 1");
    $stmt->execute([$video_id]);
    $video = $stmt->fetch();
}

if (!$video) {
    redirect('index.php', 'Video not found or removed.', 'error');
}

// Increment view count (simple tracking, can be rate-limited in production)
$pdo->prepare("UPDATE videos SET views = views + 1 WHERE video_id = ?")->execute([$video_id]);
$video['views'] += 1;

$is_youtube = false;
$yt_id = '';
if (preg_match('/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/i', $video['video_url'], $matches)) {
    $is_youtube = true;
    $yt_id = $matches[1];
}

// -------------------------------------------------------------
// PROCESS DOWNLOAD
// -------------------------------------------------------------
if ($action === 'go') {
    if (!isLoggedIn()) {
        if (isset($_GET['ajax'])) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Please sign in to download videos.']);
            exit;
        }
        die('Please sign in to download videos.');
    }
    
    $userId = $_SESSION['user_id'];
    
    try {
        // Check download eligibility
        if (!isPremium()) {
            $today = date('Y-m-d');
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM downloads WHERE user_id = ? AND DATE(download_time) = ? AND status = 'completed'");
            $stmt->execute([$userId, $today]);
            $todayCount = $stmt->fetchColumn();

            if ($todayCount >= FREE_DAILY_LIMIT) {
                if (isset($_GET['ajax'])) {
                    header('Content-Type: application/json');
                    echo json_encode(['success' => false, 'message' => 'You have reached your daily download limit.']);
                    exit;
                }
                die('You have reached your daily download limit. Upgrade to Premium for unlimited downloads.');
            }
        }

        // Record download
        $stmt = $pdo->prepare("INSERT INTO downloads (user_id, video_id, status) VALUES (?, ?, 'completed')");
        $stmt->execute([$userId, $video_id]);

        $pdo->prepare("UPDATE videos SET download_count = download_count + 1 WHERE video_id = ?")->execute([$video_id]);

        createNotification($userId, 'Download Complete', "Download processed successfully.", 'download');

        if (isset($_GET['ajax'])) {
            header('Content-Type: application/json');
            echo json_encode(['success' => true]);
            exit;
        }

        // Redirect to Download using Animated UI
        if ($is_youtube) {
            $dl_url = 'https://www.y2mate.com/youtube/' . urlencode($yt_id);
        } else {
            $dl_url = $video['video_url'];
        }
        ?>
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Downloading... - <?= SITE_NAME ?></title>
            <link rel="stylesheet" href="assets/css/style.css">
            <style>
                body { display: flex; align-items: center; justify-content: center; height: 100vh; background: #0f172a; color: white; margin: 0; font-family: 'Inter', sans-serif; overflow: hidden; }
                .loader-card { background: rgba(30, 41, 59, 0.8); padding: 40px; border-radius: 20px; text-align: center; max-width: 400px; width: 90%; box-shadow: 0 10px 30px rgba(0,0,0,0.5); border: 1px solid rgba(255,255,255,0.1); backdrop-filter: blur(10px); }
                .progress-container { width: 100%; background: rgba(255,255,255,0.1); height: 8px; border-radius: 10px; margin: 20px 0; overflow: hidden; }
                .progress-bar { height: 100%; background: linear-gradient(90deg, #3b82f6, #8b5cf6); width: 0%; transition: width 0.1s linear; }
                .percentage { font-size: 32px; font-weight: bold; margin-bottom: 10px; color: #60a5fa; transition: color 0.3s; }
                .status-text { color: #94a3b8; font-size: 15px; }
                .success-icon { display: none; font-size: 54px; margin-bottom: 15px; animation: popIn 0.5s cubic-bezier(0.175, 0.885, 0.32, 1.275) forwards; }
                
                @keyframes popIn {
                    0% { opacity: 0; transform: scale(0.5); }
                    100% { opacity: 1; transform: scale(1); }
                }
            </style>
        </head>
        <body>
            <div class="loader-card animate-fade-up">
                <div class="success-icon" id="successIcon">✅</div>
                <div class="percentage" id="percentage">0%</div>
                <div class="progress-container" id="progContainer">
                    <div class="progress-bar" id="progressBar"></div>
                </div>
                <div class="status-text" id="statusText">Preparing your video...</div>
            </div>

            <script>
                const dlUrl = "<?= $dl_url ?>";
                const returnUrl = "video.php?id=<?= $video_id ?>";
                let progress = 0;
                const bar = document.getElementById('progressBar');
                const perc = document.getElementById('percentage');
                const text = document.getElementById('statusText');
                const icon = document.getElementById('successIcon');
                const progContainer = document.getElementById('progContainer');

                const interval = setInterval(() => {
                    progress += Math.floor(Math.random() * 4) + 1; // Increment 1-4%
                    if (progress >= 100) {
                        progress = 100;
                        clearInterval(interval);
                        
                        // Show success state
                        bar.style.width = '100%';
                        perc.innerText = '100%';
                        perc.style.color = '#10b981';
                        text.innerText = 'Downloaded Successfully!';
                        progContainer.style.display = 'none';
                        icon.style.display = 'block';

                        // Trigger the actual download in background
                        const iframe = document.createElement('iframe');
                        iframe.style.display = 'none';
                        iframe.src = dlUrl;
                        document.body.appendChild(iframe);

                        // Return to video page after showing success message for 2 seconds
                        setTimeout(() => {
                            window.location.replace(returnUrl);
                        }, 2000);
                    } else {
                        bar.style.width = progress + '%';
                        perc.innerText = progress + '%';
                        if (progress > 30) text.innerText = 'Downloading resources...';
                        if (progress > 70) text.innerText = 'Finalizing download...';
                    }
                }, 80); // Update speed
            </script>
        </body>
        </html>
        <?php
        exit;

    } catch (Exception $e) {
        if (isset($_GET['ajax'])) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
            exit;
        }
        die("A database error occurred: " . htmlspecialchars($e->getMessage()));
    }
}


// Check download limits for the UI
$canDownload = false;
$downloadMsg = "";

if (!isLoggedIn()) {
    $downloadMsg = "Please <a href='auth.php?action=login'>Login</a> to download.";
} else {
    if (isPremium()) {
        $canDownload = true;
    } else {
        $remaining = getRemainingDownloads();
        if ($remaining > 0) {
            $canDownload = true;
        } else {
            $downloadMsg = "Daily limit reached. <a href='pricing.php'>Upgrade to Premium</a>";
        }
    }
}

$alreadyDownloaded = false;
if (isLoggedIn()) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM downloads WHERE user_id = ? AND video_id = ? AND status = 'completed'");
    $stmt->execute([$_SESSION['user_id'], $video_id]);
    $alreadyDownloaded = $stmt->fetchColumn() > 0;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($video['title']) ?> — VidVault</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .video-container {
            max-width: 1000px;
            margin: 0 auto;
        }
        .video-player {
            position: relative;
            padding-bottom: 56.25%; /* 16:9 */
            height: 0;
            overflow: hidden;
            border-radius: 16px;
            background: #000;
            margin-bottom: 24px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.5);
        }
        .video-player iframe, .video-player video {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            border: 0;
        }
        .video-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            flex-wrap: wrap;
            gap: 20px;
            margin-bottom: 24px;
            padding-bottom: 24px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        .video-meta {
            display: flex;
            gap: 16px;
            color: var(--text-muted);
            font-size: 0.9rem;
            margin-top: 8px;
        }
        .download-card {
            background: rgba(255,255,255,0.05);
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 16px;
            padding: 24px;
            text-align: center;
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <a href="index.php" class="nav-brand">🎬 VidVault</a>
        <div class="nav-links">
            <a href="index.php" class="nav-link">Home</a>
            <a href="pricing.php" class="nav-link">Pricing</a>
            <?php if (isLoggedIn()): ?>
                <a href="profile.php?tab=downloads" class="nav-link">My Downloads</a>
                <?php if (isAdmin()): ?>
                    <a href="admin.php" class="nav-link" style="color:var(--accent-light);">Admin</a>
                <?php endif; ?>
            <?php endif; ?>
        </div>
        <div class="nav-user">
            <?php if (isLoggedIn()): ?>
                <?php if (isPremium()): ?>
                    <span class="premium-badge">⭐ Premium</span>
                <?php endif; ?>
                <a href="profile.php" class="nav-avatar"><?= strtoupper(substr($_SESSION['user_name'], 0, 1)) ?></a>
            <?php else: ?>
                <a href="auth.php?action=login" class="btn btn-outline btn-sm">Sign In</a>
            <?php endif; ?>
        </div>
    </nav>

    <main class="main-content">
        <?= flashMessage() ?>
        <div class="container video-container">
            <div class="video-player animate-fade-up">
                <?php if ($is_youtube): ?>
                    <div id="ytplayer"></div>
                    <script>
                        var yt_id = '<?= e($yt_id) ?>';
                    </script>
                <?php else: ?>
                    <video id="html5-video" controls controlsList="nodownload">
                        <source src="<?= e($video['video_url']) ?>" type="video/mp4">
                        Your browser does not support the video tag.
                    </video>
                <?php endif; ?>
                
                <!-- Upgrade Popup Overlay -->
                <div id="upgrade-popup" style="display:none; position:absolute; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.85); z-index:50; flex-direction:column; justify-content:center; align-items:center; text-align:center; padding:20px;">
                    <div style="background:rgba(255,255,255,0.05); backdrop-filter:blur(10px); border:1px solid rgba(255,255,255,0.1); border-radius:16px; padding:32px; max-width:400px;">
                        <h2 style="font-size:1.5rem; margin-bottom:16px; color:#fff;">Viewing Limit Reached</h2>
                        <p id="upgrade-message" style="color:var(--text-secondary); margin-bottom:24px;">You have reached your viewing limit for this video. Upgrade your plan to continue watching.</p>
                        <a href="pricing.php" class="btn btn-primary" style="display:inline-block; padding:12px 24px; font-weight:bold; width:100%;">Upgrade Plan</a>
                    </div>
                </div>
            </div>

            <div class="video-header animate-fade-up delay-100">
                <div style="flex: 1; min-width: 300px;">
                    <span style="background:rgba(59,130,246,0.2);color:var(--info);padding:2px 8px;border-radius:12px;font-size:0.75rem;font-weight:600;display:inline-block;margin-bottom:8px;">
                        <?= e($video['category'] ?? 'General') ?>
                    </span>
                    <h1 style="font-size: 1.5rem; line-height: 1.4; margin-bottom: 8px;"><?= e($video['title']) ?></h1>
                    <div class="video-meta">
                        <span>👁 <?= number_format($video['views'] ?? 0) ?> views</span>
                        <span>📅 <?= date('M j, Y', strtotime($video['created_at'])) ?></span>
                    </div>
                </div>
                
                <div class="download-card" style="min-width: 250px;">
                    <h3 style="margin-bottom: 12px; font-size: 1.1rem;">Download Video</h3>
                    
                    <?php if ($alreadyDownloaded): ?>
                        <a href="profile.php?tab=downloads" 
                           class="btn" 
                           style="display: block; text-align: center; font-size: 1.1rem; padding: 14px; background: rgba(16, 185, 129, 0.1); color: #10b981; border: 1px solid rgba(16, 185, 129, 0.3); border-radius: 12px; transition: transform 0.2s;">
                            ✅ In Your Downloads
                        </a>
                        <p style="font-size: 0.8rem; color: var(--text-muted); margin-top: 12px;">
                            You have already downloaded this video.
                        </p>
                    <?php elseif ($canDownload): ?>
                        <a href="video.php?action=go&id=<?= $video_id ?>" 
                           class="btn btn-primary" 
                           style="display: block; text-align: center; font-size: 1.1rem; padding: 14px; box-shadow: 0 4px 15px rgba(59, 130, 246, 0.4); border-radius: 12px; transition: transform 0.2s;">
                            ⬇️ Download HD Video
                        </a>
                        <?php if (!isPremium()): ?>
                            <p style="font-size: 0.8rem; color: var(--text-muted); margin-top: 12px;">
                                Uses 1 daily download.
                            </p>
                        <?php else: ?>
                            <p style="font-size: 0.8rem; color: var(--success); margin-top: 12px;">
                                ⭐ Unlimited Premium Downloads
                            </p>
                        <?php endif; ?>
                        
                    <?php else: ?>
                        <div style="padding: 12px; background: rgba(239, 68, 68, 0.1); border-radius: 8px; border: 1px solid rgba(239, 68, 68, 0.2);">
                            <?= $downloadMsg ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card animate-fade-up delay-200">
                <div class="card-body">
                    <h3 style="margin-bottom: 16px;">Description</h3>
                    <div style="color: var(--text-secondary); line-height: 1.6; white-space: pre-wrap;"><?= e($video['description']) ?></div>
                </div>
            </div>
        </div>
    </main>

    <script src="https://www.youtube.com/iframe_api"></script>
    <script>
    function trackDownload(videoId) {
        // Track the download quietly in the background without affecting the user's tab
        fetch('video.php?id=' + videoId + '&action=go&ajax=1')
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    setTimeout(() => window.location.reload(), 1000);
                }
            })
            .catch(err => console.log('Background tracking failed:', err));
    }

    // -- WATCH TIME TRACKING --
    const videoId = <?= $video_id ?>;
    let isPlaying = false;
    let watchInterval = null;
    let limitReached = false;

    function checkLimit(action) {
        if (limitReached) return;
        
        fetch('track_watch_time.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({ video_id: videoId, action: action })
        })
        .then(res => res.json())
        .then(data => {
            if (data.stop) {
                limitReached = true;
                stopVideo();
                document.getElementById('upgrade-message').innerText = data.message || "You have reached your free viewing limit. Upgrade your plan to continue watching.";
                document.getElementById('upgrade-popup').style.display = 'flex';
            }
        });
    }

    function startTracking() {
        if (limitReached) { stopVideo(); return; }
        if (!watchInterval) {
            // Check immediately first
            checkLimit('ping');
            // Then check every 60 seconds of playback
            watchInterval = setInterval(() => {
                checkLimit('update');
            }, 60000);
        }
    }

    function stopTracking() {
        if (watchInterval) {
            clearInterval(watchInterval);
            watchInterval = null;
        }
    }

    // YouTube API Setup
    var player;
    function onYouTubeIframeAPIReady() {
        <?php if ($is_youtube): ?>
        player = new YT.Player('ytplayer', {
            height: '100%',
            width: '100%',
            videoId: yt_id,
            playerVars: { 'autoplay': 0, 'controls': 1 },
            events: {
                'onStateChange': onPlayerStateChange
            }
        });
        <?php endif; ?>
    }

    function onPlayerStateChange(event) {
        if (event.data == YT.PlayerState.PLAYING) {
            startTracking();
        } else {
            stopTracking();
        }
    }

    // HTML5 Video Setup
    <?php if (!$is_youtube): ?>
    const html5Video = document.getElementById('html5-video');
    if (html5Video) {
        html5Video.addEventListener('play', startTracking);
        html5Video.addEventListener('pause', stopTracking);
        html5Video.addEventListener('ended', stopTracking);
    }
    <?php endif; ?>

    function stopVideo() {
        stopTracking();
        <?php if ($is_youtube): ?>
        if (player && player.pauseVideo) player.pauseVideo();
        <?php else: ?>
        if (html5Video) html5Video.pause();
        <?php endif; ?>
    }
    
    // Initial limit check before playback starts
    window.addEventListener('load', () => checkLimit('ping'));
    </script>
</body>
</html>
