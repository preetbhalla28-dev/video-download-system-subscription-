<?php
require_once __DIR__ . '/config/helpers.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Premium Plans — VidVault</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .pricing-hero{text-align:center;padding:60px 0 40px}
        .pricing-hero h1{font-size:2.5rem;font-weight:800;margin-bottom:12px;background:linear-gradient(135deg,#667eea,#764ba2);-webkit-background-clip:text;-webkit-text-fill-color:transparent}
        .pricing-hero p{color:var(--text-secondary);font-size:1.1rem;max-width:500px;margin:0 auto}
        .pricing-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:24px;max-width:800px;margin:40px auto 0}
        .price-card{background:rgba(255,255,255,.03);border:1px solid rgba(255,255,255,.08);border-radius:20px;padding:40px 32px;position:relative;transition:all .3s}
        .price-card:hover{transform:translateY(-4px);box-shadow:0 12px 30px rgba(0,0,0,.3)}
        .price-card.featured{border-color:rgba(102,126,234,.4);background:rgba(102,126,234,.06)}
        .price-card.featured::before{content:'⭐ POPULAR';position:absolute;top:-12px;left:50%;transform:translateX(-50%);background:linear-gradient(135deg,#667eea,#764ba2);color:#fff;padding:4px 16px;border-radius:20px;font-size:.7rem;font-weight:700;letter-spacing:1px}
        .price-name{font-size:1.2rem;font-weight:600;margin-bottom:8px}
        .price-amount{font-size:3rem;font-weight:800;margin:16px 0;color:#fff}
        .price-amount span{font-size:1rem;font-weight:400;color:var(--text-muted)}
        .price-features{list-style:none;margin:24px 0;padding:0}
        .price-features li{padding:8px 0;font-size:.95rem;color:var(--text-secondary);display:flex;align-items:center;gap:10px}
        .price-features li::before{content:'✓';color:var(--success);font-weight:700}
        .price-features li.x{color:var(--text-muted);text-decoration:line-through;opacity:.5}
        .price-features li.x::before{content:'✗';color:var(--text-muted)}
        .price-btn{display:block;width:100%;text-align:center;padding:16px;border-radius:12px;font-size:1rem;font-weight:600;text-decoration:none;transition:all .3s;cursor:pointer;border:none}
        .price-btn-free{background:rgba(255,255,255,.05);color:var(--text-secondary);border:1px solid rgba(255,255,255,.1)}
        .price-btn-premium{background:linear-gradient(135deg,#667eea,#764ba2);color:#fff}
        .price-btn-premium:hover{transform:translateY(-2px);box-shadow:0 8px 20px rgba(102,126,234,.3)}
        
        /* Modal CSS */
        .modal-overlay { position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.85); backdrop-filter: blur(5px); z-index: 1000; display: flex; align-items: center; justify-content: center; }
        .payment-modal { background: #1e293b; border: 1px solid rgba(255,255,255,0.1); border-radius: 24px; width: 90%; max-width: 420px; position: relative; overflow: hidden; box-shadow: 0 20px 40px rgba(0,0,0,0.5); }
        .close-modal { position: absolute; top: 15px; right: 20px; background: none; border: none; color: #fff; font-size: 28px; cursor: pointer; opacity: 0.7; }
        .close-modal:hover { opacity: 1; }
        .modal-header { text-align: center; padding: 30px 20px 20px; border-bottom: 1px solid rgba(255,255,255,0.05); }
        .modal-header h3 { font-size: 1.5rem; margin-bottom: 5px; color: #fff; }
        .modal-header p { color: #94a3b8; font-size: 0.95rem; }
        .modal-body { padding: 25px 30px 30px; text-align: center; }
        .qr-container { background: #fff; padding: 15px; border-radius: 16px; display: inline-block; margin-bottom: 20px; }
        .qr-container img { width: 180px; height: 180px; display: block; }
        .payment-details { background: rgba(255,255,255,0.03); padding: 15px; border-radius: 12px; margin-bottom: 20px; font-size: 0.95rem; text-align: left; border: 1px solid rgba(255,255,255,0.05); }
        .payment-details p { margin: 8px 0; color: #cbd5e1; display: flex; justify-content: space-between; }
        .payment-details strong { color: #fff; font-weight: 600; }
        .timer-container { font-size: 1.1rem; margin-bottom: 25px; color: #cbd5e1; }
        .utr-input-group { text-align: left; margin-bottom: 25px; }
        .utr-input-group label { display: block; font-size: 0.85rem; color: #94a3b8; margin-bottom: 8px; }
        .utr-input-group input { width: 100%; padding: 14px 15px; border-radius: 12px; border: 1px solid rgba(255,255,255,0.1); background: rgba(0,0,0,0.3); color: #fff; outline: none; font-size: 1.1rem; text-align: center; letter-spacing: 2px; transition: border 0.3s; }
        .utr-input-group input:focus { border-color: #667eea; }
        .spinner { display: inline-block; width: 16px; height: 16px; border: 2px solid rgba(255,255,255,0.3); border-radius: 50%; border-top-color: #fff; animation: spin 1s ease-in-out infinite; margin-left: 10px; vertical-align: middle; }
        @keyframes spin { to { transform: rotate(360deg); } }
    </style>
</head>
<body>
    <nav class="navbar">
        <a href="index.php" class="nav-brand">🎬 VidVault</a>
        <div class="nav-links">
            <a href="index.php" class="nav-link">Home</a>
            <a href="pricing.php" class="nav-link active">Pricing</a>
        </div>
        <div class="nav-user">
            <?php if (isLoggedIn()): ?>
                <a href="profile.php" class="nav-avatar"><?= strtoupper(substr($_SESSION['user_name'],0,1)) ?></a>
            <?php else: ?>
                <a href="auth.php?action=login" class="btn btn-outline btn-sm">Sign In</a>
            <?php endif; ?>
        </div>
    </nav>
    <main class="main-content">
        <div class="container">
            <div class="pricing-hero">
                <h1>Choose Your Plan</h1>
                <p>Unlock unlimited downloads with VidVault Premium.</p>
            </div>
            <div class="pricing-grid">
                <!-- Free Plan -->
                <div class="price-card">
                    <div class="price-name">Free Plan</div>
                    <div class="price-amount">₹0 <span>/ forever</span></div>
                    <ul class="price-features">
                        <li>5 Minutes Watch Time</li>
                        <li>Browse all videos</li>
                        <li class="x">Unlimited Watch Time</li>
                        <li class="x">Unlimited Downloads</li>
                    </ul>
                    <?php if (isLoggedIn()): ?>
                        <span class="price-btn price-btn-free"><?= getCurrentPlan() === 'free' ? 'Current Plan' : 'Free' ?></span>
                    <?php else: ?>
                        <a href="auth.php?action=register" class="price-btn price-btn-free">Get Started Free</a>
                    <?php endif; ?>
                </div>

                <!-- Bronze Plan -->
                <div class="price-card">
                    <div class="price-name">Bronze Plan</div>
                    <div class="price-amount">₹<?= PLAN_BRONZE_PRICE ?> <span>/ month</span></div>
                    <ul class="price-features">
                        <li>7 Minutes Watch Time</li>
                        <li>Browse all videos</li>
                        <li>Basic Support</li>
                        <li class="x">Unlimited Watch Time</li>
                    </ul>
                    <?php if (!isLoggedIn()): ?>
                        <a href="auth.php?action=register" class="price-btn price-btn-premium">Sign Up & Upgrade</a>
                    <?php elseif (getCurrentPlan() === 'bronze'): ?>
                        <span class="price-btn price-btn-free" style="opacity:.6;cursor:default">Current Plan</span>
                    <?php else: ?>
                        <button class="price-btn price-btn-premium" onclick="subscribe('bronze')">Upgrade to Bronze</button>
                    <?php endif; ?>
                </div>

                <!-- Silver Plan -->
                <div class="price-card featured">
                    <div class="price-name">Silver Plan</div>
                    <div class="price-amount">₹<?= PLAN_SILVER_PRICE ?> <span>/ month</span></div>
                    <ul class="price-features">
                        <li>10 Minutes Watch Time</li>
                        <li>Browse all videos</li>
                        <li>Priority Support</li>
                        <li class="x">Unlimited Watch Time</li>
                    </ul>
                    <?php if (!isLoggedIn()): ?>
                        <a href="auth.php?action=register" class="price-btn price-btn-premium">Sign Up & Upgrade</a>
                    <?php elseif (getCurrentPlan() === 'silver'): ?>
                        <span class="price-btn price-btn-free" style="opacity:.6;cursor:default">Current Plan</span>
                    <?php else: ?>
                        <button class="price-btn price-btn-premium" onclick="subscribe('silver')">Upgrade to Silver</button>
                    <?php endif; ?>
                </div>

                <!-- Gold Plan -->
                <div class="price-card" style="border-color:rgba(255, 215, 0, 0.4); background:rgba(255, 215, 0, 0.05)">
                    <div class="price-name" style="color: gold;">Gold Plan</div>
                    <div class="price-amount">₹<?= PLAN_GOLD_PRICE ?> <span>/ month</span></div>
                    <ul class="price-features">
                        <li>Unlimited Watch Time</li>
                        <li>Unlimited Downloads</li>
                        <li>Browse all videos</li>
                        <li>24/7 Premium Support</li>
                    </ul>
                    <?php if (!isLoggedIn()): ?>
                        <a href="auth.php?action=register" class="price-btn price-btn-premium" style="background: linear-gradient(135deg, #FFD700, #FDB931); color: #000;">Sign Up & Upgrade</a>
                    <?php elseif (getCurrentPlan() === 'gold'): ?>
                        <span class="price-btn price-btn-free" style="opacity:.6;cursor:default;border-color:gold;color:gold;">Current Plan ⭐</span>
                    <?php else: ?>
                        <button class="price-btn price-btn-premium" style="background: linear-gradient(135deg, #FFD700, #FDB931); color: #000;" onclick="subscribe('gold')">Upgrade to Gold</button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

    <!-- Manual UPI Payment Modal -->
    <div id="paymentModal" class="modal-overlay" style="display:none;">
        <div class="payment-modal animate-pop-in">
            <button class="close-modal" onclick="closePayment()">&times;</button>
            <div class="modal-header">
                <h3>Complete Payment</h3>
                <p>Scan the QR code below using any UPI App</p>
            </div>
            <div class="modal-body">
                <div class="qr-container">
                    <img id="qrImage" src="" alt="UPI QR Code">
                </div>
                <div class="payment-details">
                    <p>Plan: <strong id="modalPlanName">Silver</strong></p>
                    <p>Amount: <strong id="modalAmount">₹50</strong></p>
                </div>
                
                <div class="timer-container">
                    Time remaining: <span id="paymentTimer" style="color: #ef4444; font-weight: bold;">05:00</span>
                </div>

                <div class="utr-input-group">
                    <label>Enter 12-Digit UTR / Ref No. after payment:</label>
                    <input type="text" id="utrInput" placeholder="e.g. 312345678901" maxlength="12" onkeypress="return event.charCode >= 48 && event.charCode <= 57">
                </div>
                
                <button id="verifyBtn" class="btn btn-primary btn-block" style="border-radius:12px; padding:14px; font-size:1rem;" onclick="verifyManualPayment()">Verify Payment & Activate</button>
            </div>
        </div>
    </div>

    <script>
    let currentPlan = '';
    let currentPrice = 0;
    let timerInterval;

    function subscribe(plan) {
        currentPlan = plan;
        currentPrice = plan === 'bronze' ? <?= PLAN_BRONZE_PRICE ?> : (plan === 'silver' ? <?= PLAN_SILVER_PRICE ?> : <?= PLAN_GOLD_PRICE ?>);
        
        document.getElementById('modalPlanName').innerText = plan.charAt(0).toUpperCase() + plan.slice(1) + ' Plan';
        document.getElementById('modalAmount').innerText = '₹' + currentPrice;
        
        // Generate dynamic clean UPI QR Code via qrserver (more reliable)
        const upiLink = `upi://pay?pa=9098828380@fam&pn=PUSHPENDR&am=${currentPrice}&cu=INR`;
        document.getElementById('qrImage').src = `https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=${encodeURIComponent(upiLink)}`;
        
        document.getElementById('paymentModal').style.display = 'flex';
        document.getElementById('utrInput').value = '';
        
        startTimer(5, 0); // Start 5 mins countdown
    }

    function closePayment() {
        document.getElementById('paymentModal').style.display = 'none';
        clearInterval(timerInterval);
    }

    function startTimer(minutes, seconds) {
        clearInterval(timerInterval);
        let time = minutes * 60 + seconds;
        const display = document.getElementById('paymentTimer');
        
        timerInterval = setInterval(() => {
            let min = parseInt(time / 60, 10);
            let sec = parseInt(time % 60, 10);
            
            min = min < 10 ? "0" + min : min;
            sec = sec < 10 ? "0" + sec : sec;
            
            display.textContent = min + ":" + sec;
            
            if (--time < 0) {
                clearInterval(timerInterval);
                alert("Payment session expired. Please try again.");
                closePayment();
            }
        }, 1000);
    }

    function verifyManualPayment() {
        const utr = document.getElementById('utrInput').value.trim();
        if (utr.length !== 12) {
            alert("Please enter a valid 12-digit UTR/Reference number from your payment app.");
            return;
        }
        
        const btn = document.getElementById('verifyBtn');
        btn.innerHTML = 'Verifying with Bank... <span class="spinner"></span>';
        btn.disabled = true;
        btn.style.opacity = '0.8';
        
        // Simulate bank verification delay for realism
        setTimeout(() => {
            fetch('process_payment.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({
                    action: 'verify_manual',
                    plan: currentPlan,
                    utr: utr
                })
            }).then(r => r.json()).then(res => {
                if (res.success) {
                    btn.innerHTML = 'Payment Verified! ✅';
                    btn.style.background = '#10b981';
                    btn.style.opacity = '1';
                    
                    setTimeout(() => {
                        window.location.href = 'profile.php?tab=subscription&msg=subscription_success';
                    }, 1500);
                } else {
                    alert(res.error || 'Verification failed. Invalid UTR.');
                    btn.innerHTML = 'Verify Payment & Activate';
                    btn.disabled = false;
                    btn.style.opacity = '1';
                }
            });
        }, 3000); // 3 second delay
    }
    </script>
</body>
</html>
