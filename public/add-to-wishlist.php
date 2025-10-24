<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

header('Content-Type: application/json');

// Check login
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Login required']);
    exit;
}

$user_id = $_SESSION['user_id'];
$product_id = intval($_POST['product_id'] ?? 0);

if ($product_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid product']);
    exit;
}

// Insert or ignore duplicate
$stmt = $pdo->prepare("INSERT IGNORE INTO wishlist (user_id, product_id) VALUES (?, ?)");
$success = $stmt->execute([$user_id, $product_id]);

// Count wishlist items
$count = $pdo->prepare("SELECT COUNT(*) FROM wishlist WHERE user_id = ?");
$count->execute([$user_id]);
$wishlistCount = $count->fetchColumn();

echo json_encode(['success' => $success, 'wishlistCount' => $wishlistCount]);
