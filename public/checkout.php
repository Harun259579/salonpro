<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
// Load site settings for dynamic currency
$settings = [];
try {
    $stmtSite = $pdo->query("SELECT `key`, `value` FROM settings");
    while ($row = $stmtSite->fetch(PDO::FETCH_ASSOC)) {
        $settings[$row['key']] = $row['value'];
    }
} catch (Exception $e) {
    // ignore errors
}
$currency = $settings['currency'] ?? 'BDT';

require_login();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Redirect if cart is empty
if (empty($_SESSION['cart'])) {
    header('Location: cart.php');
    exit;
}

// Fetch cart items
$cartItems = [];
$subtotal = 0;

// Build an array of product IDs and use a prepared statement to prevent SQL injection
$idsArray = array_map('intval', array_keys($_SESSION['cart']));
if ($idsArray) {
    $placeholders = rtrim(str_repeat('?,', count($idsArray)), ',');
    $stmt = $pdo->prepare("SELECT id, name, price FROM products WHERE id IN ($placeholders)");
    $stmt->execute($idsArray);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $indexed = [];
    foreach ($products as $p) {
        $indexed[$p['id']] = $p;
    }
    foreach ($_SESSION['cart'] as $pid => $qty) {
        if (isset($indexed[$pid])) {
            $item = $indexed[$pid];
            $item['qty'] = $qty;
            $item['subtotal'] = $item['price'] * $qty;
            $cartItems[] = $item;
            $subtotal += $item['subtotal'];
        }
    }
}

// Coupon
$applied_coupon = $_SESSION['applied_coupon'] ?? null;
$coupon_discount = 0;
$coupon_code = '';
if ($applied_coupon && $subtotal >= $applied_coupon['min_order']) {
    $coupon_discount = ($applied_coupon['type'] === 'percent') 
        ? ($subtotal * $applied_coupon['amount'] / 100) 
        : $applied_coupon['amount'];
    $coupon_code = $applied_coupon['code'];
}

// Delivery info
$delivery_type    = $_POST['delivery_type'] ?? $_SESSION['delivery_type'] ?? 'Pickup';
$delivery_address = $_POST['delivery_address'] ?? $_SESSION['delivery_address'] ?? '';
$delivery_phone   = $_POST['delivery_phone'] ?? $_SESSION['delivery_phone'] ?? '';
$delivery_charge  = ($delivery_type === 'Home Delivery') ? 100 : 0;

// Save delivery info in session
$_SESSION['delivery_type']    = $delivery_type;
$_SESSION['delivery_address'] = $delivery_address;
$_SESSION['delivery_phone']   = $delivery_phone;

// Grand total
$total_amount = max(0, $subtotal - $coupon_discount + $delivery_charge);

$order_message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    $user_id = $_SESSION['user_id'] ?? 0;
    $payment_method = $_POST['payment_method'] ?? 'cod';

    $pdo->beginTransaction();
    try {
        // Insert order
        $stmt = $pdo->prepare("
            INSERT INTO orders
            (user_id, total_amount, discount, method, status, created_at, delivery_type, delivery_charge, address, phone, total, coupon_code)
            VALUES (?, ?, ?, ?, ?, NOW(), ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $user_id,
            $total_amount,
            $coupon_discount,
            $payment_method,
            'placed',
            $delivery_type,
            $delivery_charge,
            $delivery_address,
            $delivery_phone,
            $subtotal,
            $coupon_code
        ]);
        $order_id = $pdo->lastInsertId();

        // Insert order items
        $stmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
        foreach ($cartItems as $item) {
            $stmt->execute([$order_id, $item['id'], $item['qty'], $item['price']]);
        }

        $pdo->commit();

        // Clear cart
        unset($_SESSION['cart'], $_SESSION['applied_coupon'], $_SESSION['delivery_type'], $_SESSION['delivery_address'], $_SESSION['delivery_phone']);

        header("Location: order_success.php?id=$order_id");
        exit;

    } catch (Exception $e) {
        $pdo->rollBack();
        $order_message = "Order failed: " . $e->getMessage();
    }
}

include __DIR__ . '/partials/header.php';
?>

<div class="container my-4">
    <h3 class="fw-bold mb-3">Checkout</h3>

    <?php if ($order_message): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($order_message) ?></div>
    <?php endif; ?>

    <table class="table table-bordered align-middle">
        <thead class="table-light">
            <tr>
                <th>Product</th>
                <th>Price</th>
                <th>Qty</th>
                <th>Subtotal</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($cartItems as $item): ?>
            <tr>
                <td><?= htmlspecialchars($item['name']) ?></td>
                <td><?= htmlspecialchars($currency) ?> <?= number_format($item['price'],2) ?></td>
                <td><?= $item['qty'] ?></td>
                <td><?= htmlspecialchars($currency) ?> <?= number_format($item['subtotal'],2) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="mb-3">
        <h5>Subtotal: <?= htmlspecialchars($currency) ?> <?= number_format($subtotal,2) ?></h5>
        <h5>Delivery: <?= htmlspecialchars($currency) ?> <?= number_format($delivery_charge,2) ?> (<?= htmlspecialchars($delivery_type) ?>)</h5>
        <?php if ($coupon_discount > 0): ?>
            <h5>Discount: <?= htmlspecialchars($currency) ?> <?= number_format($coupon_discount,2) ?> (<?= htmlspecialchars($coupon_code) ?>)</h5>
        <?php endif; ?>
        <h4>Grand Total: <?= htmlspecialchars($currency) ?> <?= number_format($total_amount,2) ?></h4>
    </div>

    <form method="post">
        <div class="mb-3">
            <label class="form-label">Payment Method</label>
            <select name="payment_method" class="form-select">
                <option value="cod">Cash on Delivery</option>
            </select>
        </div>

        <div class="mb-3">
            <label class="form-label">Delivery Type</label>
            <select name="delivery_type" class="form-select" required onchange="this.form.submit()">
                <option value="Pickup" <?= $delivery_type === 'Pickup' ? 'selected' : '' ?>>Pickup from Salon</option>
                <option value="Home Delivery" <?= $delivery_type === 'Home Delivery' ? 'selected' : '' ?>>Home Delivery (<?= htmlspecialchars($currency) ?> 100)</option>
            </select>
        </div>

        <?php if($delivery_type === 'Home Delivery'): ?>
            <div class="mb-2">
                <input type="text" name="delivery_address" class="form-control" placeholder="Delivery Address" required value="<?= htmlspecialchars($delivery_address) ?>">
            </div>
            <div class="mb-2">
                <input type="text" name="delivery_phone" class="form-control" placeholder="Phone Number" required value="<?= htmlspecialchars($delivery_phone) ?>">
            </div>
        <?php endif; ?>

        <button type="submit" name="place_order" class="btn btn-success btn-lg">Place Order</button>
    </form>
</div>

<?php include __DIR__ . '/partials/footer.php'; ?>
