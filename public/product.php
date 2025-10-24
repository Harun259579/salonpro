<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
// Fetch settings for dynamic currency before header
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
include __DIR__ . '/partials/header.php';
//include __DIR__ . '/partials/hero.php';

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    echo "<div class='alert alert-danger'>Product not found.</div>";
    include __DIR__ . '/partials/footer.php';
    exit;
}
?>

<div class="container my-4">
  <div class="row g-4">
    <div class="col-md-6">
      <?php if (!empty($product['image'])): ?>
        <img src="<?= UPLOADS_URL . '/../assets/uploads/' .  htmlspecialchars($product['image']) ?>" class="img-fluid rounded shadow-sm" alt="<?= htmlspecialchars($product['name']) ?>">
      <?php else: ?>
        <div class="bg-light d-flex align-items-center justify-content-center text-muted" style="height:300px;">No Image</div>
      <?php endif; ?>
    </div>
    <div class="col-md-6">
      <h3 class="fw-bold"><?= htmlspecialchars($product['name']) ?></h3>
      <p class="text-muted"><?= htmlspecialchars($product['description'] ?? '') ?></p>
      <h4 class="text-primary mb-3"><?= htmlspecialchars($currency) ?> <?= number_format($product['price'], 2) ?></h4>

      <form method="post" action="cart.php?action=add&id=<?= $product['id'] ?>">
        <div class="mb-3">
          <label for="quantity" class="form-label">Quantity</label>
          <input type="number" id="quantity" name="quantity" value="1" min="1" class="form-control" style="width:120px;">
        </div>
        <button type="submit" class="btn btn-success"><i class="bi bi-bag-plus"></i> Add to Cart</button>
      </form>
    </div>
  </div>
</div>

<?php include __DIR__ . '/partials/footer.php'; ?>
