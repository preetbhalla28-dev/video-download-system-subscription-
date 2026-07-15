<?php
/**
 * Admin Dashboard
 */
require_once __DIR__ . '/config/helpers.php';

if (!isAdmin()) {
    redirect('index.php', 'Access denied. Admins only.', 'error');
}

$tab = $_GET['tab'] ?? 'dashboard';

// Fetch stats for dashboard
if ($tab === 'dashboard') {
    $stats = [
        'users' => $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn(),
        'premium' => $pdo->query("SELECT COUNT(*) FROM users WHERE account_type = 'premium'")->fetchColumn(),
        'videos' => $pdo->query("SELECT COUNT(*) FROM videos")->fetchColumn(),
        'downloads' => $pdo->query("SELECT COUNT(*) FROM downloads")->fetchColumn(),
        'revenue' => $pdo->query("SELECT SUM(amount) FROM payments WHERE status = 'successful'")->fetchColumn() ?? 0,
    ];
    
    $recentDownloads = $pdo->query("
        SELECT d.*, u.name as user_name, v.title as video_title 
        FROM downloads d 
        JOIN users u ON d.user_id = u.user_id 
        JOIN videos v ON d.video_id = v.video_id 
        ORDER BY d.download_time DESC LIMIT 10
    ")->fetchAll();
}

// Fetch users
if ($tab === 'users') {
    $users = $pdo->query("SELECT * FROM users ORDER BY created_at DESC")->fetchAll();
}

// Handle POST requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'add_video') {
        $title = trim($_POST['title']);
        $video_url = trim($_POST['video_url']);
        $category = trim($_POST['category']);
        $description = trim($_POST['description']);
        $duration = trim($_POST['duration'] ?? '00:00');
        
        if ($title && $video_url) {
            $stmt = $pdo->prepare("INSERT INTO videos (title, description, video_url, category, duration) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$title, $description, $video_url, $category, $duration]);
            redirect('admin.php?tab=videos', 'Video added successfully!', 'success');
        } else {
            redirect('admin.php?tab=videos', 'Title and URL are required.', 'error');
        }
    }
}

// Fetch videos
if ($tab === 'videos') {
    $videos = $pdo->query("SELECT * FROM videos ORDER BY created_at DESC")->fetchAll();
}

// Fetch payments
if ($tab === 'payments') {
    $payments = $pdo->query("
        SELECT p.*, u.name as user_name, u.email 
        FROM payments p 
        JOIN users u ON p.user_id = u.user_id 
        ORDER BY p.payment_date DESC
    ")->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard — VidVault</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .admin-nav { position:sticky; top:88px; }
    </style>
</head>
<body>
    <nav class="navbar">
        <a href="index.php" class="nav-brand">🎬 VidVault Admin</a>
        <div class="nav-links">
            <a href="index.php" class="nav-link">Main Site</a>
        </div>
        <div class="nav-user">
            <span class="premium-badge">Admin</span>
            <a href="profile.php" class="nav-avatar">A</a>
            <a href="auth.php?action=logout" class="nav-link" style="font-size:0.8rem;">Logout</a>
        </div>
    </nav>

    <main class="main-content">
        <?= flashMessage() ?>
        <div class="container" style="max-width:1400px;">
            <div class="profile-layout">
                <aside class="profile-sidebar admin-nav">
                    <h3 style="margin-bottom:16px;font-size:0.9rem;text-transform:uppercase;color:var(--text-muted);letter-spacing:1px;">Management</h3>
                    <ul class="profile-nav">
                        <li><a href="admin.php?tab=dashboard" class="<?= $tab === 'dashboard' ? 'active' : '' ?>">📊 Dashboard</a></li>
                        <li><a href="admin.php?tab=users" class="<?= $tab === 'users' ? 'active' : '' ?>">👥 Users</a></li>
                        <li><a href="admin.php?tab=videos" class="<?= $tab === 'videos' ? 'active' : '' ?>">🎬 Videos</a></li>
                        <li><a href="admin.php?tab=payments" class="<?= $tab === 'payments' ? 'active' : '' ?>">💳 Payments</a></li>
                    </ul>
                </aside>

                <div class="profile-content">
                    <?php if ($tab === 'dashboard'): ?>
                        <div class="section-header">
                            <h2 class="section-title">Overview</h2>
                        </div>
                        
                        <div class="stats-grid">
                            <div class="stat-card">
                                <div class="stat-icon" style="background:rgba(59,130,246,0.1);color:var(--info);">👥</div>
                                <div class="stat-value"><?= number_format($stats['users']) ?></div>
                                <div class="stat-label">Total Users</div>
                            </div>
                            <div class="stat-card">
                                <div class="stat-icon" style="background:rgba(245,158,11,0.1);color:var(--warning);">⭐</div>
                                <div class="stat-value"><?= number_format($stats['premium']) ?></div>
                                <div class="stat-label">Premium Members</div>
                            </div>
                            <div class="stat-card">
                                <div class="stat-icon" style="background:rgba(124,58,237,0.1);color:var(--accent-light);">🎬</div>
                                <div class="stat-value"><?= number_format($stats['videos']) ?></div>
                                <div class="stat-label">Total Videos</div>
                            </div>
                            <div class="stat-card">
                                <div class="stat-icon" style="background:rgba(16,185,129,0.1);color:var(--success);">📥</div>
                                <div class="stat-value"><?= number_format($stats['downloads']) ?></div>
                                <div class="stat-label">Total Downloads</div>
                            </div>
                        </div>

                        <div class="card mb-8">
                            <div class="card-body">
                                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px;">
                                    <h3 style="font-size:1.1rem;font-weight:600;">Total Revenue</h3>
                                    <div style="font-size:1.5rem;font-weight:800;color:var(--success);">₹<?= number_format($stats['revenue'], 2) ?></div>
                                </div>
                            </div>
                        </div>

                        <div class="section-header">
                            <h2 class="section-title">Recent Downloads</h2>
                        </div>
                        <div class="card">
                            <div class="table-wrapper">
                                <table class="data-table">
                                    <thead>
                                        <tr>
                                            <th>User</th>
                                            <th>Video</th>
                                            <th>Date & Time</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recentDownloads as $d): ?>
                                            <tr>
                                                <td><?= e($d['user_name']) ?></td>
                                                <td><?= e($d['video_title']) ?></td>
                                                <td><?= date('M j, g:i A', strtotime($d['download_time'])) ?></td>
                                                <td><span class="status-badge status-<?= $d['status'] ?>"><?= ucfirst($d['status']) ?></span></td>
                                            </tr>
                                        <?php endforeach; ?>
                                        <?php if (empty($recentDownloads)): ?>
                                            <tr><td colspan="4" class="text-center" style="padding:24px;">No downloads yet.</td></tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                    <?php elseif ($tab === 'users'): ?>
                        <div class="section-header">
                            <h2 class="section-title">Manage Users</h2>
                        </div>
                        <div class="card">
                            <div class="table-wrapper">
                                <table class="data-table">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Name</th>
                                            <th>Email</th>
                                            <th>Type</th>
                                            <th>Joined</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($users as $u): ?>
                                            <tr>
                                                <td>#<?= $u['user_id'] ?></td>
                                                <td style="font-weight:500;"><?= e($u['name']) ?></td>
                                                <td><?= e($u['email']) ?></td>
                                                <td>
                                                    <?php if ($u['account_type'] === 'premium'): ?>
                                                        <span class="status-badge status-pending">Premium</span>
                                                    <?php elseif ($u['account_type'] === 'admin'): ?>
                                                        <span class="status-badge" style="background:rgba(124,58,237,0.1);color:var(--accent-light);">Admin</span>
                                                    <?php else: ?>
                                                        <span class="status-badge" style="background:rgba(255,255,255,0.05);color:var(--text-secondary);">Free</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?= date('M j, Y', strtotime($u['created_at'])) ?></td>
                                                <td>
                                                    <?= $u['is_active'] ? '<span class="status-badge status-completed">Active</span>' : '<span class="status-badge status-failed">Suspended</span>' ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                    <?php elseif ($tab === 'videos'): ?>
                        <div class="section-header">
                            <h2 class="section-title">Manage Videos</h2>
                            <button class="btn btn-primary btn-sm" onclick="document.getElementById('addVideoForm').style.display='block'">+ Add Video</button>
                        </div>
                        
                        <div class="card mb-6" id="addVideoForm" style="display:none;">
                            <div class="card-body">
                                <h3 style="margin-bottom:16px;">Add New Video</h3>
                                <form method="POST" action="admin.php?tab=videos">
                                    <input type="hidden" name="action" value="add_video">
                                    <div class="form-group">
                                        <label class="form-label">Video Title</label>
                                        <input type="text" name="title" class="form-input" required>
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">YouTube URL or MP4 Link</label>
                                        <input type="url" name="video_url" class="form-input" placeholder="https://youtube.com/watch?v=..." required>
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">Category</label>
                                        <input type="text" name="category" class="form-input" value="General">
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">Description</label>
                                        <textarea name="description" class="form-input"></textarea>
                                    </div>
                                    <button type="submit" class="btn btn-success">Save Video</button>
                                    <button type="button" class="btn btn-outline" onclick="document.getElementById('addVideoForm').style.display='none'">Cancel</button>
                                </form>
                            </div>
                        </div>

                        <div class="card">
                            <div class="table-wrapper">
                                <table class="data-table">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Title</th>
                                            <th>Category</th>
                                            <th>Views</th>
                                            <th>Downloads</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($videos as $v): ?>
                                            <tr>
                                                <td>#<?= $v['video_id'] ?></td>
                                                <td style="font-weight:500;max-width:200px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                                                    <a href="video.php?id=<?= $v['video_id'] ?>" target="_blank"><?= e($v['title']) ?></a>
                                                </td>
                                                <td><?= e($v['category']) ?></td>
                                                <td><?= number_format($v['views']) ?></td>
                                                <td><?= number_format($v['download_count']) ?></td>
                                                <td>
                                                    <?= $v['is_active'] ? '<span class="status-badge status-completed">Active</span>' : '<span class="status-badge status-failed">Hidden</span>' ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                    <?php elseif ($tab === 'payments'): ?>
                        <div class="section-header">
                            <h2 class="section-title">Payment History</h2>
                        </div>
                        <div class="card">
                            <div class="table-wrapper">
                                <table class="data-table">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>User</th>
                                            <th>Amount</th>
                                            <th>Razorpay Order ID</th>
                                            <th>Date</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($payments as $p): ?>
                                            <tr>
                                                <td>#<?= $p['payment_id'] ?></td>
                                                <td>
                                                    <div style="font-weight:500;"><?= e($p['user_name']) ?></div>
                                                    <div style="font-size:0.75rem;color:var(--text-muted);"><?= e($p['email']) ?></div>
                                                </td>
                                                <td style="font-weight:600;">₹<?= number_format($p['amount'], 2) ?></td>
                                                <td style="font-family:monospace;font-size:0.8rem;"><?= e($p['razorpay_order_id']) ?></td>
                                                <td><?= date('M j, Y H:i', strtotime($p['payment_date'])) ?></td>
                                                <td><span class="status-badge status-<?= $p['status'] ?>"><?= ucfirst($p['status']) ?></span></td>
                                            </tr>
                                        <?php endforeach; ?>
                                        <?php if (empty($payments)): ?>
                                            <tr><td colspan="6" class="text-center" style="padding:24px;">No payments found.</td></tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>
</body>
</html>
