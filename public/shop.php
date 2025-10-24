<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
// Load dynamic settings for currency before rendering header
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

$cat = (int)($_GET['cat'] ?? 0);
$cats = $pdo->query("SELECT id, name FROM categories ORDER BY name")->fetchAll();

if ($cat) {
    $stmt = $pdo->prepare("SELECT id, name, price, image FROM products WHERE category_id=? ORDER BY id DESC");
    $stmt->execute([$cat]);
    $products = $stmt->fetchAll();
} else {
    $products = $pdo->query("SELECT id, name, price, image FROM products ORDER BY id DESC")->fetchAll();
}

// Fetch user's wishlist product IDs if logged in
$wishlist_ids = [];
if (isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("SELECT product_id FROM wishlist WHERE user_id=?");
    $stmt->execute([$_SESSION['user_id']]);
    $wishlist_ids = $stmt->fetchAll(PDO::FETCH_COLUMN);
}
?>

<div class="container py-5">
  <div class="row g-3">
    <!-- Sidebar Categories -->
    <div class="col-md-3">
      <div class="list-group shadow-sm">
        <a class="list-group-item list-group-item-action <?= $cat ? '' : 'active' ?>" href="shop.php">All</a>
        <?php foreach ($cats as $c): ?>
          <a class="list-group-item list-group-item-action <?= $cat === $c['id'] ? 'active' : '' ?>" 
             href="shop.php?cat=<?= $c['id'] ?>">
            <?= htmlspecialchars($c['name']) ?>
          </a>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- Product Grid -->
    <div class="col-md-9">
      <div class="row g-4">
        <?php foreach ($products as $p): ?>
          <div class="col-6 col-md-4">
            <div class="card shadow-sm h-100 hover-raise">
              <a href="product.php?id=<?= $p['id'] ?>">
                <div class="ratio ratio-1x1">
                  <?php if (!empty($p['image'])): ?>
                    <img src="<?= UPLOADS_URL . '/../assets/uploads/' . htmlspecialchars($p['image']) ?>" 
                         class="card-img-top object-fit-cover rounded-top" 
                         alt="<?= htmlspecialchars($p['name']) ?>">
                  <?php else: ?>
                    <div class="bg-light d-flex align-items-center justify-content-center text-muted">
                      No Image
                    </div>
                  <?php endif; ?>
                </div>
              </a>
              <div class="card-body d-flex flex-column">
                <h6 class="fw-semibold"><?= htmlspecialchars($p['name']) ?></h6>
                <div class="mt-auto d-flex justify-content-between align-items-center gap-2">
                  <span class="fw-bold"><?= htmlspecialchars($currency) ?> <?= number_format($p['price'], 2) ?></span>

                  <!-- Add to Cart Form -->
                  <form action="cart.php?action=add&id=<?= $p['id'] ?>" method="post" class="d-inline">
                    <input type="hidden" name="quantity" value="1">
                    <button type="submit" class="btn btn-primary btn-sm">
                      <i class="bi bi-bag-plus"></i>
                    </button>
                  </form>

                  <!-- Add to Wishlist Button -->
                  <button type="button" class="btn btn-outline-danger btn-sm add-to-wishlist" data-id="<?= $p['id'] ?>">
                    <i class="bi <?= in_array($p['id'], $wishlist_ids) ? 'bi-heart-fill' : 'bi-heart' ?>"></i>
                  </button>
                </div>
              </div>
            </div>
          </div>
        <?php endforeach; ?>

        <?php if (!count($products)): ?>
          <p class="text-muted">No products found.</p>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<!-- Wishlist JS -->
<script>
document.querySelectorAll('.add-to-wishlist').forEach(button => {
  button.addEventListener('click', async function () {
    const productId = this.getAttribute('data-id');
    const icon = this.querySelector('i');
    try {
      const response = await fetch('<?= APP_URL ?>/add-to-wishlist.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `product_id=${productId}`
      });
      const data = await response.json();
      if (data.success) {
        // Toggle heart icon fill
        if (icon.classList.contains('bi-heart')) {
          icon.classList.remove('bi-heart');
          icon.classList.add('bi-heart-fill');
        } else {
          icon.classList.remove('bi-heart-fill');
          icon.classList.add('bi-heart');
        }

        // Update wishlist badge
        const badge = document.getElementById('wishlist-count');
        if (badge) {
          badge.textContent = data.wishlistCount;
        }
      } else {
        alert(data.message || 'Failed to add product to wishlist.');
      }
    } catch (error) {
      console.error('Error:', error);
      alert('An error occurred.');
    }
  });
});
</script>

<?php include __DIR__ . '/partials/footer.php'; ?>
