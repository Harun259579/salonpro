<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_login();
// Fetch site settings to use dynamic currency in display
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

include __DIR__ . '/partials/header.php';

// ✅ Fetch coupons from database
$stmt = $pdo->query("
    SELECT id, code, type, amount, min_order, active, expires_at
    FROM coupons
    ORDER BY expires_at ASC
");
$coupons = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="container my-4">
  <h3 class="fw-bold mb-3"><i class="bi bi-ticket-perforated me-2"></i>My Coupons</h3>

  <div class="card shadow-sm">
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th>Code</th>
              <th>Discount</th>
              <th>Min. Order</th>
              <th>Expiry</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($coupons as $c): ?>
              <tr>
                <td><span class="fw-bold"><?= htmlspecialchars($c['code']) ?></span></td>
                
                <td>
                  <?php if ($c['type'] === 'percent'): ?>
                    <?= $c['amount'] ?>%
                  <?php else: ?>
                    <?= htmlspecialchars($currency) ?><?= number_format($c['amount'], 2) ?>
                  <?php endif; ?>
                </td>

                <td><?= htmlspecialchars($currency) ?><?= number_format($c['min_order'], 2) ?></td>

                <td>
                  <?= $c['expires_at'] 
                      ? date("M d, Y", strtotime($c['expires_at'])) 
                      : '<span class="text-muted">No expiry</span>' ?>
                </td>

                <td>
                  <?php
                    $status = $c['active'] ? 'active' : 'inactive';
                    if ($c['expires_at'] && strtotime($c['expires_at']) < time()) {
                        $status = 'expired';
                    }
                    $statusClass = match ($status) {
                      'active'   => 'success',
                      'inactive' => 'secondary',
                      'expired'  => 'danger',
                      default    => 'warning'
                    };
                  ?>
                  <span class="badge bg-<?= $statusClass ?>"><?= ucfirst($status) ?></span>
                </td>
              </tr>
            <?php endforeach; ?>

            <?php if (!count($coupons)): ?>
              <tr><td colspan="5" class="text-muted text-center">No coupons available.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/partials/footer.php'; ?>
