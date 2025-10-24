<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
// Load site settings to determine currency for totals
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

include __DIR__ . '/partials/header.php';

// Prepare and execute query
$stmt = $pdo->prepare("SELECT id, total_amount, status, created_at FROM orders WHERE user_id=? ORDER BY created_at DESC");
$stmt->execute([$_SESSION['user_id']]);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Debug output — uncomment if needed
// echo '<pre>';
// print_r($orders);
// echo '</pre>';
?>

<h3 class="mb-3">My Orders</h3>

<div class="table-responsive">
<table class="table align-middle">
  <thead>
    <tr>
      <th>#</th>
      <th>Total</th>
      <th>Status</th>
      <th>Date</th>
    </tr>
  </thead>
  <tbody>
    <?php if (count($orders) > 0): ?>
      <?php foreach ($orders as $o): ?>
        <tr>
          <td><?= htmlspecialchars($o['id']) ?></td>
          <td><?= htmlspecialchars($currency) ?> <?= number_format($o['total_amount'], 2) ?></td>
          <td><span class="badge bg-secondary"><?= htmlspecialchars($o['status']) ?></span></td>
          <td><?= htmlspecialchars($o['created_at']) ?></td>
        </tr>
      <?php endforeach; ?>
    <?php else: ?>
      <tr>
        <td colspan="4" class="text-muted">No orders yet.</td>
      </tr>
    <?php endif; ?>
  </tbody>
</table>
</div>

<?php include __DIR__ . '/partials/footer.php'; ?>
