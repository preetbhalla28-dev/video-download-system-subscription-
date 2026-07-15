<?php
require_once __DIR__ . '/config/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die(json_encode(['error' => 'Invalid request']));
}

$data = json_decode(file_get_contents('php://input'), true);
$action = $data['action'] ?? '';

if (!isLoggedIn()) {
    die(json_encode(['error' => 'Please login to subscribe.']));
}

$userId = $_SESSION['user_id'];

if ($action === 'create_order') {
    $plan = $data['plan'] ?? '';
    
    // Determine price based on plan
    $priceInINR = 0;
    if ($plan === 'bronze') $priceInINR = PLAN_BRONZE_PRICE;
    elseif ($plan === 'silver') $priceInINR = PLAN_SILVER_PRICE;
    elseif ($plan === 'gold') $priceInINR = PLAN_GOLD_PRICE;
    else die(json_encode(['error' => 'Invalid plan']));
    
    $amountInPaise = $priceInINR * 100;
    
    // Create Razorpay order via cURL
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, "https://api.razorpay.com/v1/orders");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
        'amount' => $amountInPaise,
        'currency' => 'INR',
        'receipt' => 'receipt_' . $userId . '_' . time()
    ]));
    curl_setopt($ch, CURLOPT_USERPWD, RAZORPAY_KEY_ID . ":" . RAZORPAY_KEY_SECRET);
    $headers = array();
    $headers[] = "Content-Type: application/json";
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    
    $result = curl_exec($ch);
    if (curl_errno($ch)) {
        die(json_encode(['error' => 'Razorpay API Error: ' . curl_error($ch)]));
    }
    curl_close($ch);
    
    $order = json_decode($result, true);
    
    if (isset($order['id'])) {
        // Record pending payment
        $stmt = $pdo->prepare("INSERT INTO payments (user_id, razorpay_order_id, amount, status) VALUES (?, ?, ?, 'pending')");
        $stmt->execute([$userId, $order['id'], $priceInINR]);
        
        echo json_encode([
            'key' => RAZORPAY_KEY_ID,
            'amount' => $amountInPaise,
            'order_id' => $order['id']
        ]);
    } else {
        echo json_encode(['error' => 'Failed to create order', 'details' => $order]);
    }
    exit;
}

if ($action === 'verify_manual') {
    $plan = $data['plan'] ?? '';
    $utr = $data['utr'] ?? '';
    
    if (strlen($utr) < 12) {
        die(json_encode(['error' => 'Invalid UTR']));
    }
    
    // Determine price
    $priceInINR = 0;
    if ($plan === 'bronze') $priceInINR = PLAN_BRONZE_PRICE;
    elseif ($plan === 'silver') $priceInINR = PLAN_SILVER_PRICE;
    elseif ($plan === 'gold') $priceInINR = PLAN_GOLD_PRICE;
    
    // Simulate payment saving
    $stmt = $pdo->prepare("INSERT INTO payments (user_id, razorpay_order_id, razorpay_payment_id, amount, status) VALUES (?, ?, ?, ?, 'successful')");
    $stmt->execute([$userId, 'manual_' . time(), $utr, $priceInINR]);
    
    // Update user's plan
    $expiry = date('Y-m-d H:i:s', strtotime('+30 days'));
    $stmt = $pdo->prepare("UPDATE users SET current_plan = ?, premium_expiry = ? WHERE user_id = ?");
    $stmt->execute([$plan, $expiry, $userId]);
    
    createNotification($userId, 'Subscription Successful', "You have successfully upgraded to the {$plan} plan via manual payment.");
    
    // Send Email (Simplified)
    $user = getCurrentUser();
    $to = $user['email'];
    $subject = "Your Subscription Purchase Confirmation - VidVault";
    $message = "Your manual UPI payment (UTR: $utr) was successful and your account has been upgraded to " . ucfirst($plan) . " Plan.";
    $headers = "From: no-reply@vidvault.com\r\n";
    @mail($to, $subject, $message, $headers);
    
    echo json_encode(['success' => true]);
    exit;
}

echo json_encode(['error' => 'Invalid action']);
