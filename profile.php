<?php
/**
 * User Profile & Downloads
 */
require_once __DIR__ . '/config/helpers.php';

if (!isLoggedIn()) {
    redirect('auth.php?action=login');
}

$user = getCurrentUser();
$tab = $_GET['tab'] ?? 'account';

if (isset($_GET['success'])) {
    $_SESSION['flash_message'] = "Premium subscription activated successfully!";
    $_SESSION['flash_type'] = "success";
    header("Location: profile.php");
    exit;
}

// Fetch user downloads
$stmt = $pdo->prepare("
    SELECT d.*, v.title, v.thumbnail_url, v.category, v.video_url
    FROM downloads d 
    JOIN videos v ON d.video_id = v.video_id 
    WHERE d.user_id = ? 
    ORDER BY d.download_time DESC
");
$stmt->execute([$_SESSION['user_id']]);
$downloads = $stmt->fetchAll();

// Fetch payment history
$stmt = $pdo->prepare("SELECT * FROM payments WHERE user_id = ? ORDER BY payment_date DESC");
$stmt->execute([$_SESSION['user_id']]);
$payments = $stmt->fetchAll();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile — VidVault</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <nav class="navbar">
        <a href="index.php" class="nav-brand">🎬 VidVault</a>
        <div class="nav-links">
            <a href="index.php" class="nav-link">Videos</a>
            <a href="pricing.php" class="nav-link">Pricing</a>
            <a href="profile.php?tab=downloads" class="nav-link <?= $tab === 'downloads' ? 'active' : '' ?>">My Downloads</a>
        </div>
        <div class="nav-user">
            <?php if (isPremium()): ?><span class="premium-badge">⭐ Premium</span><?php endif; ?>
            <a href="profile.php" class="nav-avatar"><?= strtoupper(substr($user['name'], 0, 1)) ?></a>
            <a href="auth.php?action=logout" class="nav-link" style="font-size:0.8rem;">Logout</a>
        </div>
    </nav>

    <main class="main-content">
        <?= flashMessage() ?>
        <div class="container">
            <div class="profile-layout">
                <!-- Sidebar -->
                <aside class="profile-sidebar">
                    <div class="profile-avatar"><?= strtoupper(substr($user['name'], 0, 1)) ?></div>
                    <div class="profile-name">
                        <?= e($user['name']) ?>
                        <?php if (isPremium()): ?>
                            <div style="margin-top:4px;"><span class="premium-badge">⭐ Premium</span></div>
                        <?php endif; ?>
                    </div>
                    <div class="profile-email"><?= e($user['email']) ?></div>
                    
                    <ul class="profile-nav">
                        <li><a href="profile.php?tab=account" class="<?= $tab === 'account' ? 'active' : '' ?>">👤 Account Overview</a></li>
                        <li><a href="profile.php?tab=downloads" class="<?= $tab === 'downloads' ? 'active' : '' ?>">📥 Download History</a></li>
                        <li><a href="profile.php?tab=subscription" class="<?= $tab === 'subscription' ? 'active' : '' ?>">⭐ Subscription</a></li>
                    </ul>
                </aside>

                <!-- Content -->
                <div class="profile-content">
                    <?php if ($tab === 'account'): ?>
                        <div class="section-header">
                            <h2 class="section-title">Account Overview</h2>
                        </div>
                        <div class="card mb-6">
                            <div class="card-body">
                                <div class="form-group">
                                    <label class="form-label">Full Name</label>
                                    <input type="text" class="form-input" value="<?= e($user['name']) ?>" readonly>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Email Address</label>
                                    <input type="text" class="form-input" value="<?= e($user['email']) ?>" readonly>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Member Since</label>
                                    <input type="text" class="form-input" value="<?= date('F j, Y', strtotime($user['created_at'])) ?>" readonly>
                                </div>
                            </div>
                        </div>

                    <?php elseif ($tab === 'downloads'): ?>
                        <div class="section-header">
                            <h2 class="section-title">Download History</h2>
                        </div>
                        <?php if (empty($downloads)): ?>
                            <div class="card"><div class="card-body"><div class="empty-state">
                                <div class="empty-icon">📥</div>
                                <h3>No downloads yet</h3>
                                <p>You haven't downloaded any videos yet.</p>
                                <a href="index.php" class="btn btn-primary mt-4">Browse Videos</a>
                            </div></div></div>
                        <?php else: ?>
                            <div class="table-wrapper">
                                <table class="data-table">
                                    <thead>
                                        <tr>
                                            <th>Video Title</th>
                                            <th>Date & Time</th>
                                            <th>Status</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($downloads as $d): ?>
                                            <tr>
                                                <td style="font-weight:500;">
                                                    <a href="video.php?id=<?= $d['video_id'] ?>" style="color:var(--text-primary);"><?= e($d['title']) ?></a>
                                                </td>
                                                <td><?= date('M j, Y g:i A', strtotime($d['download_time'])) ?></td>
                                                <td><span class="status-badge status-<?= $d['status'] ?>"><?= ucfirst($d['status']) ?></span></td>
                                                <td><a href="video.php?id=<?= $d['video_id'] ?>" class="btn btn-outline btn-sm">View</a></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>

                    <?php elseif ($tab === 'subscription'): ?>
                        <div class="section-header">
                            <h2 class="section-title">Subscription & Billing</h2>
                        </div>
                        
                        <div class="card mb-6">
                            <div class="card-body">
                                <h3>Current Plan</h3>
                                <?php 
                                    $plan = getCurrentPlan();
                                    $limit = getWatchLimit();
                                    
                                    $stmt = $pdo->prepare("SELECT SUM(watched_minutes) FROM watch_history WHERE user_id = ?");
                                    $stmt->execute([$_SESSION['user_id']]);
                                    $totalWatched = (int) $stmt->fetchColumn();
                                    $remaining = ($limit === -1) ? 'Unlimited' : max(0, $limit - $totalWatched);
                                ?>
                                <?php if ($plan === 'gold'): ?>
                                    <div style="margin:16px 0;padding:16px;background:rgba(255, 215, 0, 0.1);border-radius:var(--radius-md);border:1px solid rgba(255, 215, 0, 0.3);">
                                        <div style="display:flex;justify-content:space-between;align-items:center;">
                                            <div>
                                                <h4 style="color:gold;margin-bottom:4px;">Gold Plan</h4>
                                                <p style="font-size:0.85rem;color:var(--text-secondary);">Unlimited Access Enabled.</p>
                                            </div>
                                            <div style="text-align:right;">
                                                <div style="font-size:0.8rem;color:var(--text-muted);">Valid until</div>
                                                <div style="font-weight:600;"><?= $user['premium_expiry'] ? date('M j, Y', strtotime($user['premium_expiry'])) : 'Lifetime (Admin)' ?></div>
                                            </div>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <div style="margin:16px 0;padding:16px;background:var(--bg-secondary);border-radius:var(--radius-md);">
                                        <h4 style="margin-bottom:4px; text-transform: capitalize;"><?= $plan ?> Plan</h4>
                                        <p style="font-size:0.85rem;color:var(--text-secondary);">
                                            Remaining Viewing Time: <strong><?= $remaining ?> <?= $remaining === 'Unlimited' ? '' : 'Minutes' ?></strong>
                                        </p>
                                    </div>
                                    <a href="pricing.php" class="btn btn-primary" style="background: linear-gradient(135deg, #FFD700, #FDB931); color: #000; border: none;">Upgrade Plan</a>
                                <?php endif; ?>
                            </div>
                        </div>

                        <?php if (!empty($payments)): ?>
                            <div class="card">
                                <div class="card-body">
                                    <h3 style="margin-bottom:16px;">Payment History</h3>
                                    <div class="table-wrapper">
                                        <table class="data-table">
                                            <thead>
                                                <tr>
                                                    <th>Date</th>
                                                    <th>Amount</th>
                                                    <th>Order ID</th>
                                                    <th>Status</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($payments as $p): ?>
                                                    <tr>
                                                        <td><?= date('M j, Y', strtotime($p['payment_date'])) ?></td>
                                                        <td style="font-weight:600;">₹<?= number_format($p['amount'], 2) ?></td>
                                                        <td style="font-family:monospace;font-size:0.8rem;"><?= e($p['razorpay_order_id']) ?></td>
                                                        <td><span class="status-badge status-<?= $p['status'] ?>"><?= ucfirst($p['status']) ?></span></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>

                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>
</body>
</html>
