<?php
// public/packages.php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
// Load site settings to determine dynamic currency before rendering header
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
//include __DIR__ . '/partials/hero.php';

// Fetch all packages with image filename
$packages = $pdo->query("SELECT id, name, description, price, image FROM packages ORDER BY id DESC")->fetchAll();
?>

<style>
  /* Fixed size images with cropping */
  .card-img-top {
    height: 220px;
    width: 100%;
    object-fit: cover;
  }
</style>

<div class="container py-5">
  <h2 class="section-title mb-4 text-center">Our Packages</h2>
  <div class="row g-3">
    <?php foreach ($packages as $p): ?>
      <div class="col-12 col-md-6 col-lg-4">
        <div class="card shadow-sm h-100 hover-raise">
          <?php
            // Build image URL from your uploads folder + image filename from DB
            $imagePath = !empty($p['image']) ? UPLOADS_URL . '/../assets/uploads/' . $p['image'] : 'https://via.placeholder.com/500x220?text=No+Image';
          ?>
          <img src="<?= htmlspecialchars($imagePath) ?>" 
               class="card-img-top" 
               alt="<?= htmlspecialchars($p['name']) ?>" 
               loading="lazy">
          <div class="card-body">
            <h5 class="card-title"><?= htmlspecialchars($p['name']) ?></h5>
            <p class="card-text text-muted"><?= htmlspecialchars($p['description']) ?></p>
            <div class="d-flex justify-content-between align-items-center">
              <span class="fw-bold"><?= htmlspecialchars($currency) ?> <?= number_format($p['price'], 2) ?></span>
              <a href="package_book.php?id=<?= $p['id'] ?>" 
                 class="btn btn-primary btn-sm">Book Now</a>
            </div>
          </div>
        </div>
      </div>
    <?php endforeach; 
    if (!count($packages)) echo '<p class="text-muted text-center">No packages available.</p>'; 
    ?>
  </div>
</div>

<?php include __DIR__ . '/partials/footer.php'; ?>
