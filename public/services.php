<?php
// public/services.php
require_once __DIR__ . '/../config/config.php';
// Assuming your PDO connection is in config.php, no need to require db.php separately
// Pull site settings to get dynamic currency before rendering header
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

// Fetch all services with image column
$services = $pdo->query("SELECT id, name, description, price, image FROM services ORDER BY id DESC")->fetchAll();
?>

<style>
  /* Consistent image size for service cards */
  .service-img {
    width: 100%;               /* full width */
    height: 250px;             /* fixed height */
    object-fit: cover;         /* cover the area, cropping if needed */
    border-top-left-radius: 0.375rem;  /* match Bootstrap card radius */
    border-top-right-radius: 0.375rem;
  }
</style>

<div class="container py-5">
  <h2 class="section-title mb-4 text-center">All Services</h2>
  <div class="row g-4">
    <?php foreach ($services as $s): ?>
      <div class="col-12 col-md-6 col-lg-4">
        <div class="card shadow-sm h-100 hover-raise">
          <img 
            src="<?= !empty($s['image']) ? UPLOADS_URL . '/../assets/uploads/' . htmlspecialchars($s['image']) : 'https://images.unsplash.com/photo-1600334129128-4b9d0d5a1d3f?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80' ?>" 
            class="card-img-top service-img" 
            alt="<?= htmlspecialchars($s['name']) ?>" 
            loading="lazy"
          >
          <div class="card-body">
            <h5 class="card-title"><?= htmlspecialchars($s['name']) ?></h5>
            <p class="card-text text-muted"><?= htmlspecialchars($s['description']) ?></p>
           <div class="d-flex justify-content-between align-items-center">
  <span class="fw-bold"><?= htmlspecialchars($currency) ?> <?= number_format($s['price'], 2) ?></span>
  <a href="appointments.php?service_id=<?= $s['id'] ?>" class="btn btn-primary btn-sm">Book Now</a>
</div>

          </div>
        </div>
      </div>
    <?php endforeach; ?>
    <?php if (!count($services)) echo '<p class="text-muted text-center">No services available.</p>'; ?>
  </div>
</div>

<?php include __DIR__ . '/partials/footer.php'; ?>
