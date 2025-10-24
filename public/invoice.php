<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_login();
// Get dynamic site currency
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

$orderId = (int)($_GET['id'] ?? 0);
$user_id = $_SESSION['user_id'];

if (!$orderId) {
    header("Location: dashboard.php");
    exit;
}

// ✅ Fetch order
$stmt = $pdo->prepare("
    SELECT o.*, u.name, u.email
    FROM orders o
    JOIN users u ON u.id = o.user_id
    WHERE o.id = ? AND o.user_id = ?
");
$stmt->execute([$orderId, $user_id]);
$order = $stmt->fetch();

if (!$order) {
    die("Order not found.");
}

// ✅ Fetch items
$stmtItems = $pdo->prepare("
    SELECT oi.*, p.name 
    FROM order_items oi
    JOIN products p ON p.id = oi.product_id
    WHERE oi.order_id = ?
");
$stmtItems->execute([$orderId]);
$items = $stmtItems->fetchAll();

include __DIR__ . '/partials/header.php';
?>

<div class="container my-4" id="invoice">
  <div class="card shadow-sm">
    <div class="card-body">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="fw-bold">Invoice #<?= $order['id'] ?></h3>
        <div>
          <button class="btn btn-outline-primary btn-sm" onclick="window.print()">Print</button>
          <a href="invoice_pdf.php?id=<?= $order['id'] ?>" class="btn btn-outline-success btn-sm">Download PDF</a>
        </div>
      </div>
      
      <p><strong>Date:</strong> <?= date("M d, Y H:i", strtotime($order['created_at'])) ?></p>
      <p><strong>Customer:</strong> <?= htmlspecialchars($order['name']) ?> (<?= htmlspecialchars($order['email']) ?>)</p>
      
      <p><strong>Payment Method:</strong> Cash on Delivery</p>
      <p><strong>Delivery Type:</strong> <?= ucfirst($order['delivery_type']) ?></p>
      <?php if ($order['delivery_type'] === 'home'): ?>
        <p><strong>Address:</strong> <?= htmlspecialchars($order['address'] ?? '') ?></p>
        <p><strong>Phone:</strong> <?= htmlspecialchars($order['phone'] ?? '') ?></p>
      <?php endif; ?>

      <hr>
      <table class="table table-bordered align-middle">
        <thead class="table-light">
          <tr>
            <th>Product</th>
            <th width="100">Qty</th>
            <th width="120">Price</th>
            <th width="120">Subtotal</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($items as $it): ?>
            <tr>
              <td><?= htmlspecialchars($it['name']) ?></td>
              <td><?= $it['qty'] ?></td>
              <td><?= htmlspecialchars($currency) ?><?= number_format($it['price'], 2) ?></td>
              <td><?= htmlspecialchars($currency) ?><?= number_format($it['price'] * $it['qty'], 2) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>

      <h4 class="text-end">Total: <?= htmlspecialchars($currency) ?><?= number_format($order['total_amount'], 2) ?></h4>
      <?php if ($order['discount'] > 0): ?>
        <p class="text-end text-success">Discount Applied: -<?= htmlspecialchars($currency) ?><?= number_format($order['discount'], 2) ?></p>
      <?php endif; ?>

      <div class="mt-4">
        <p class="text-muted">Thank you for shopping with <?= APP_NAME ?>!</p>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/partials/footer.php'; ?>
