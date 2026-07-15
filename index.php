<?php
/**
 * Main Homepage
 */
require_once __DIR__ . '/config/helpers.php';

// Handle search
$searchQuery = $_GET['q'] ?? '';
$yt_videos = [];

if ($searchQuery) {
    // Search YouTube
    $results = searchYouTubeVideos($searchQuery, 12);
    foreach ($results as $item) {
        if (isset($item['id']['videoId'])) {
            $yt_videos[] = [
                'video_id' => 'yt_' . $item['id']['videoId'],
                'title' => $item['snippet']['title'],
                'thumbnail_url' => $item['snippet']['thumbnails']['medium']['url'],
                'category' => 'YouTube Search',
                'views' => 0,
                'duration' => '',
                'video_url' => 'https://www.youtube.com/watch?v=' . $item['id']['videoId']
            ];
        }
    }
} else {
    // Trending YouTube
    $results = getTrendingYouTubeVideos(12);
    foreach ($results as $item) {
        $yt_videos[] = [
            'video_id' => 'yt_' . $item['id'],
            'title' => $item['snippet']['title'],
            'thumbnail_url' => $item['snippet']['thumbnails']['medium']['url'],
            'category' => 'Trending',
            'views' => $item['statistics']['viewCount'] ?? 0,
            // Convert ISO 8601 duration to human readable if needed, or leave empty
            'duration' => '', 
            'video_url' => 'https://www.youtube.com/watch?v=' . $item['id']
        ];
    }
}

// Combine database videos with YouTube videos (if you want local videos too)
// For now, let's just use the YouTube videos to make the site fully dynamic!
$videos = $yt_videos;

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VidVault — Premium Video Downloads</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .hero {
            background: linear-gradient(to right, rgba(15,23,42,0.9), rgba(15,23,42,0.8)), url('https://images.unsplash.com/photo-1574717024653-61fd2cf4d44d?ixlib=rb-1.2.1&auto=format&fit=crop&w=2000&q=80');
            background-size: cover;
            background-position: center;
            padding: 80px 0;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.05);
        }
        .hero h1 {
            font-size: 3rem;
            margin-bottom: 16px;
            background: linear-gradient(to right, var(--primary), var(--accent-light));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .hero p {
            font-size: 1.2rem;
            color: var(--text-secondary);
            max-width: 600px;
            margin: 0 auto 32px auto;
        }
        .search-bar {
            max-width: 600px;
            margin: 0 auto;
            position: relative;
        }
        .search-input {
            width: 100%;
            padding: 16px 24px;
            border-radius: 30px;
            border: 1px solid rgba(255,255,255,0.1);
            background: rgba(0,0,0,0.5);
            color: white;
            font-size: 1.1rem;
            padding-right: 60px;
        }
        .search-input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.3);
        }
        .search-btn {
            position: absolute;
            right: 8px;
            top: 8px;
            bottom: 8px;
            background: var(--primary);
            border: none;
            border-radius: 20px;
            padding: 0 20px;
            color: white;
            cursor: pointer;
            transition: all 0.2s;
        }
        .search-btn:hover {
            background: var(--primary-dark);
        }
        
        .video-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 24px;
            margin-top: 40px;
        }
        .video-card {
            background: rgba(255,255,255,0.03);
            border: 1px solid rgba(255,255,255,0.05);
            border-radius: 12px;
            overflow: hidden;
            transition: all 0.3s ease;
            display: flex;
            flex-direction: column;
            text-decoration: none;
            color: inherit;
        }
        .video-card:hover {
            transform: translateY(-5px);
            border-color: rgba(255,255,255,0.2);
            box-shadow: 0 10px 20px rgba(0,0,0,0.3);
        }
        .video-thumb {
            width: 100%;
            height: 180px;
            background: #222;
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--text-muted);
            font-size: 2rem;
        }
        .video-thumb img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .video-duration {
            position: absolute;
            bottom: 8px;
            right: 8px;
            background: rgba(0,0,0,0.8);
            color: white;
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 0.8rem;
            font-weight: 500;
        }
        .video-info {
            padding: 16px;
            flex: 1;
            display: flex;
            flex-direction: column;
        }
        .video-title {
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 8px;
            line-height: 1.4;
            color: var(--text-light);
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        .video-meta {
            display: flex;
            justify-content: space-between;
            color: var(--text-muted);
            font-size: 0.85rem;
            margin-top: auto;
        }
        .category-badge {
            background: rgba(59, 130, 246, 0.2);
            color: var(--info);
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 600;
            display: inline-block;
            margin-bottom: 8px;
        }
        .play-icon {
            position: absolute;
            background: rgba(255,255,255,0.2);
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            backdrop-filter: blur(4px);
            opacity: 0;
            transition: opacity 0.2s;
        }
        .video-card:hover .play-icon {
            opacity: 1;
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
                <a href="auth.php?action=register" class="btn btn-primary btn-sm">Sign Up</a>
            <?php endif; ?>
        </div>
    </nav>

    <div class="hero animate-fade-up">
        <div class="container">
            <h1 class="animate-fade-up delay-100">Discover & Download Premium Videos</h1>
            <p class="animate-fade-up delay-200">Access high-quality video content. Free users get 1 download per day. Upgrade to Premium for unlimited access.</p>
            
            <form class="search-bar animate-fade-up delay-300" method="GET" action="index.php">
                <input type="text" name="q" class="search-input" placeholder="Search videos by title or category..." value="<?= e($searchQuery) ?>">
                <button type="submit" class="search-btn">Search</button>
            </form>
        </div>
    </div>

    <main class="main-content">
        <div class="container">
            <?= flashMessage() ?>
            
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:24px;">
                <h2 style="font-size:1.5rem; font-weight:600;">
                    <?= $searchQuery ? 'Search Results for "' . e($searchQuery) . '"' : 'Latest Videos' ?>
                </h2>
                <div style="color:var(--text-muted); font-size:0.9rem;">
                    <?= count($videos) ?> videos found
                </div>
            </div>

            <?php if (empty($videos)): ?>
                <div class="empty-state">
                    <div class="empty-icon">🔍</div>
                    <h3>No videos found</h3>
                    <p>We couldn't find any videos matching your search.</p>
                    <a href="index.php" class="btn btn-outline" style="margin-top:16px;">Clear Search</a>
                </div>
            <?php else: ?>
                <div class="video-grid">
                    <?php $delay = 100; foreach ($videos as $v): ?>
                        <a href="video.php?id=<?= $v['video_id'] ?>" class="video-card animate-fade-up" style="animation-delay: <?= $delay ?>ms;">
                            <div class="video-thumb">
                                <?php if (!empty($v['thumbnail_url'])): ?>
                                    <img src="<?= e($v['thumbnail_url']) ?>" alt="<?= e($v['title']) ?>">
                                <?php else: ?>
                                    <!-- Attempt to extract YouTube ID for thumbnail -->
                                    <?php 
                                        $yt_id = '';
                                        if (preg_match('/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/i', $v['video_url'], $matches)) {
                                            $yt_id = $matches[1];
                                            echo "<img src='https://img.youtube.com/vi/{$yt_id}/mqdefault.jpg' alt='Thumbnail'>";
                                        } else {
                                            echo "🎬";
                                        }
                                    ?>
                                <?php endif; ?>
                                
                                <div class="play-icon">▶</div>
                                <?php if (!empty($v['duration']) && $v['duration'] !== '00:00'): ?>
                                    <div class="video-duration"><?= e($v['duration']) ?></div>
                                <?php endif; ?>
                            </div>
                            <div class="video-info">
                                <div><span class="category-badge"><?= e($v['category'] ?? 'General') ?></span></div>
                                <div class="video-title"><?= e($v['title']) ?></div>
                                <div class="video-meta">
                                    <span>👁 <?= number_format($v['views'] ?? 0) ?> views</span>
                                    <span>⬇️ <?= number_format($v['download_count'] ?? 0) ?> DLs</span>
                                </div>
                            </div>
                        </a>
                    <?php $delay += 100; endforeach; ?>
                </div>
            <?php endif; ?>
            
        </div>
    </main>

    <?php if (isLoggedIn() && getCurrentPlan() === 'free' && !isset($_SESSION['promo_shown'])): ?>
        <?php $_SESSION['promo_shown'] = true; ?>
        <div id="promoModal" style="position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.85); backdrop-filter: blur(5px); z-index: 2000; display: flex; align-items: center; justify-content: center;">
            <div class="animate-pop-in" style="background: linear-gradient(135deg, #1e293b, #0f172a); border: 1px solid rgba(255,255,255,0.1); border-radius: 24px; padding: 40px; text-align: center; max-width: 450px; width: 90%; position: relative; box-shadow: 0 25px 50px rgba(0,0,0,0.5);">
                <button onclick="document.getElementById('promoModal').style.display='none'" style="position: absolute; top: 15px; right: 20px; background: none; border: none; color: #fff; font-size: 28px; cursor: pointer; opacity: 0.6; transition: opacity 0.3s;">&times;</button>
                
                <div style="font-size: 50px; margin-bottom: 20px;">🚀</div>
                <h2 style="font-size: 2rem; margin-bottom: 12px; background: linear-gradient(135deg, #FFD700, #FDB931); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">Unlock Premium Access!</h2>
                
                <p style="color: #cbd5e1; margin-bottom: 25px; font-size: 1.1rem; line-height: 1.5;">
                    Upgrade your plan today and enjoy <strong>unlimited HD downloads</strong>, unrestricted watch time, and premium support.
                </p>
                
                <a href="pricing.php" class="btn" style="background: linear-gradient(135deg, #667eea, #764ba2); color: #fff; font-size: 1.2rem; padding: 15px; border-radius: 12px; border: none; text-decoration: none; display: block; width: 100%; box-shadow: 0 8px 20px rgba(102,126,234,0.3); font-weight: 600; transition: transform 0.2s;">
                    View Premium Plans
                </a>
            </div>
        </div>
    <?php endif; ?>

</body>
</html>
