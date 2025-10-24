<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
// Load settings for dynamic currency
$settings = [];
try {
    $stmtSite = $pdo->query("SELECT `key`, `value` FROM settings");
    while ($row = $stmtSite->fetch(PDO::FETCH_ASSOC)) {
        $settings[$row['key']] = $row['value'];
    }
} catch (Exception $e) {
    // ignore
}
$currency = $settings['currency'] ?? 'BDT';

require_login();

$order_id = (int)($_GET['id'] ?? 0);
if (!$order_id) {
    header('Location: index.php');
    exit;
}

// Fetch order with customer info
$stmt = $pdo->prepare("
    SELECT o.*, u.name AS customer_name
    FROM orders o
    JOIN users u ON u.id = o.user_id
    WHERE o.id = ?
");
$stmt->execute([$order_id]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    echo "<div class='alert alert-danger'>Order not found.</div>";
    exit;
}

// Fetch order items
$stmt = $pdo->prepare("
    SELECT oi.*, p.name
    FROM order_items oi
    JOIN products p ON p.id = oi.product_id
    WHERE oi.order_id=?
");
$stmt->execute([$order_id]);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

include __DIR__ . '/partials/header.php';
?>

<div class="container my-4">
    <div class="card p-4 shadow-sm">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h3 class="text-success">✅ Order Confirmed!</h3>
            <button onclick="window.print()" class="btn btn-outline-primary">Print Invoice</button>
        </div>

        <h5><strong>Customer:</strong> <?= htmlspecialchars($order['customer_name']) ?></h5>
        <h5><strong>Order ID:</strong> <?= $order['id'] ?></h5>
        <h5><strong>Order Date:</strong> <?= date("M d, Y H:i", strtotime($order['created_at'])) ?></h5>
        <h5><strong>Payment Method:</strong> <?= strtoupper(htmlspecialchars($order['method'])) ?></h5>
        <h5><strong>Delivery Type:</strong> <?= htmlspecialchars($order['delivery_type']) ?></h5>

        <?php if($order['delivery_type'] === 'Home Delivery'): ?>
            <h5><strong>Address:</strong> <?= htmlspecialchars($order['address']) ?></h5>
            <h5><strong>Phone:</strong> <?= htmlspecialchars($order['phone']) ?></h5>
        <?php endif; ?>

        <div class="table-responsive my-3">
            <table class="table table-bordered align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Product</th>
                        <th width="120">Price</th>
                        <th width="100">Qty</th>
                        <th width="120">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($items as $item): ?>
                    <tr>
                        <td><?= htmlspecialchars($item['name']) ?></td>
                        <td><?= htmlspecialchars($currency) ?> <?= number_format($item['price'],2) ?></td>
                        <td><?= $item['quantity'] ?></td>
                        <td><?= htmlspecialchars($currency) ?> <?= number_format($item['quantity'] * $item['price'],2) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="text-end mt-3">
            <h5>Subtotal: <?= htmlspecialchars($currency) ?> <?= number_format($order['total'],2) ?></h5>
            <h5>Delivery: <?= htmlspecialchars($currency) ?> <?= number_format($order['delivery_charge'],2) ?> (<?= htmlspecialchars($order['delivery_type']) ?>)</h5>
            <?php if($order['discount'] > 0): ?>
                <h5>Discount: <?= htmlspecialchars($currency) ?> <?= number_format($order['discount'],2) ?> (<?= htmlspecialchars($order['coupon_code']) ?>)</h5>
            <?php endif; ?>
            <h4 class="fw-bold">Grand Total: <?= htmlspecialchars($currency) ?> <?= number_format($order['total_amount'],2) ?></h4>
        </div>

        <div class="mt-3">
            <a href="shop.php" class="btn btn-primary">Continue Shopping</a>
        </div>
    </div>
</div>

<?php include __DIR__ . '/partials/footer.php'; ?>
