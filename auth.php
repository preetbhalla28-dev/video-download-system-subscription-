<?php
/**
 * Authentication — Login / Register / Logout
 */
require_once __DIR__ . '/config/helpers.php';

$action = $_GET['action'] ?? 'login';

// Handle logout
if ($action === 'logout') {
    session_destroy();
    // Restart session for flash message
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    redirect('index.php', 'You have been logged out.', 'info');
}

// Redirect if already logged in
if (isLoggedIn()) {
    redirect('profile.php');
}

$errors = [];

// Process form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'register') {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        // Validation
        if (empty($name)) $errors[] = 'Name is required.';
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required.';
        if (strlen($password) < 6) $errors[] = 'Password must be at least 6 characters.';
        if ($password !== $confirm) $errors[] = 'Passwords do not match.';

        // Check if email exists
        if (empty($errors)) {
            $stmt = $pdo->prepare("SELECT user_id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $errors[] = 'An account with this email already exists.';
            }
        }

        // Create account
        if (empty($errors)) {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (name, email, password, account_type) VALUES (?, ?, ?, 'free')");
            $stmt->execute([$name, $email, $hash]);

            $userId = $pdo->lastInsertId();

            // Auto login
            $_SESSION['user_id'] = $userId;
            $_SESSION['user_name'] = $name;
            $_SESSION['user_email'] = $email;
            $_SESSION['account_type'] = 'free';

            createNotification($userId, 'Welcome to VidVault!', 'Your account has been created. Enjoy 1 free download per day or upgrade to Premium for unlimited access.', 'system');

            redirect('index.php', 'Welcome to VidVault, ' . $name . '! 🎉', 'success');
        }

    } elseif ($action === 'login') {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($email) || empty($password)) {
            $errors[] = 'Email and password are required.';
        }

        if (empty($errors)) {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND is_active = 1");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['account_type'] = $user['account_type'];

                redirect('index.php', 'Welcome back, ' . $user['name'] . '!', 'success');
            } else {
                $errors[] = 'Invalid email or password.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $action === 'register' ? 'Create Account' : 'Sign In' ?> — VidVault</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .auth-wrapper {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
            background: linear-gradient(135deg, #0f0c29, #302b63, #24243e);
        }
        .auth-card {
            background: rgba(255,255,255,0.04);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255,255,255,0.08);
            border-radius: 24px;
            padding: 48px;
            max-width: 480px;
            width: 100%;
            box-shadow: 0 25px 50px rgba(0,0,0,0.3);
        }
        .auth-logo {
            text-align: center;
            margin-bottom: 32px;
        }
        .auth-logo a {
            font-size: 1.8rem;
            font-weight: 800;
            text-decoration: none;
            color: white;
        }
        .auth-logo p {
            color: var(--text-muted);
            margin-top: 8px;
            font-size: 0.95rem;
        }
        .auth-title {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 24px;
            text-align: center;
            background: linear-gradient(135deg, #667eea, #764ba2);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .auth-input {
            width: 100%;
            padding: 14px 18px;
            background: rgba(255,255,255,0.05);
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 12px;
            color: white;
            font-size: 1rem;
            margin-bottom: 16px;
            transition: all 0.2s;
        }
        .auth-input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.2);
        }
        .auth-input::placeholder { color: rgba(255,255,255,0.3); }
        .auth-label {
            display: block;
            font-size: 0.85rem;
            font-weight: 500;
            color: var(--text-secondary);
            margin-bottom: 6px;
        }
        .auth-btn {
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 1.05rem;
            font-weight: 600;
            cursor: pointer;
            margin-top: 8px;
            transition: all 0.3s ease;
        }
        .auth-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.35);
        }
        .auth-footer {
            text-align: center;
            margin-top: 24px;
            font-size: 0.9rem;
            color: var(--text-muted);
        }
        .auth-footer a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 500;
        }
        .auth-footer a:hover { text-decoration: underline; }
        .auth-errors {
            background: rgba(239, 68, 68, 0.1);
            border: 1px solid rgba(239, 68, 68, 0.2);
            border-radius: 12px;
            padding: 16px;
            margin-bottom: 20px;
        }
        .auth-errors li {
            color: #f87171;
            font-size: 0.85rem;
            margin: 4px 0;
            list-style: none;
        }
        .auth-tabs {
            display: flex;
            gap: 0;
            margin-bottom: 32px;
            background: rgba(255,255,255,0.04);
            border-radius: 14px;
            padding: 4px;
        }
        .auth-tab {
            flex: 1;
            text-align: center;
            padding: 12px;
            border-radius: 10px;
            text-decoration: none;
            color: var(--text-muted);
            font-weight: 500;
            font-size: 0.95rem;
            transition: all 0.2s;
        }
        .auth-tab.active {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
        }
    </style>
</head>
<body>
    <div class="auth-wrapper">
        <div class="auth-card animate-pop-in">
            <div class="auth-logo">
                <a href="index.php">🎬 VidVault</a>
                <p>Premium Video Downloads</p>
            </div>

            <div class="auth-tabs">
                <a href="auth.php?action=login" class="auth-tab <?= $action === 'login' ? 'active' : '' ?>">Sign In</a>
                <a href="auth.php?action=register" class="auth-tab <?= $action === 'register' ? 'active' : '' ?>">Create Account</a>
            </div>

            <?php if (!empty($errors)): ?>
                <ul class="auth-errors">
                    <?php foreach ($errors as $err): ?>
                        <li>❌ <?= e($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <?php if ($action === 'login'): ?>
                <form method="POST" action="auth.php?action=login">
                    <label class="auth-label">Email Address</label>
                    <input type="email" name="email" class="auth-input" placeholder="you@example.com" value="<?= e($_POST['email'] ?? '') ?>" required>

                    <label class="auth-label">Password</label>
                    <input type="password" name="password" class="auth-input" placeholder="Enter your password" required>

                    <button type="submit" class="auth-btn">Sign In</button>
                </form>
                <div class="auth-footer">
                    Don't have an account? <a href="auth.php?action=register">Create one</a>
                </div>

            <?php elseif ($action === 'register'): ?>
                <form method="POST" action="auth.php?action=register">
                    <label class="auth-label">Full Name</label>
                    <input type="text" name="name" class="auth-input" placeholder="Your name" value="<?= e($_POST['name'] ?? '') ?>" required>

                    <label class="auth-label">Email Address</label>
                    <input type="email" name="email" class="auth-input" placeholder="you@example.com" value="<?= e($_POST['email'] ?? '') ?>" required>

                    <label class="auth-label">Password</label>
                    <input type="password" name="password" class="auth-input" placeholder="Min 6 characters" required>

                    <label class="auth-label">Confirm Password</label>
                    <input type="password" name="confirm_password" class="auth-input" placeholder="Repeat password" required>

                    <button type="submit" class="auth-btn">Create Account</button>
                </form>
                <div class="auth-footer">
                    Already have an account? <a href="auth.php?action=login">Sign in</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
