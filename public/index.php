<?php
// public/index.php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
include __DIR__ . '/partials/header.php';
include __DIR__ . '/partials/hero.php';

// Pull site settings to determine currency dynamically
$settings  = [];
try {
    $stmtSite = $pdo->query("SELECT `key`, `value` FROM settings");
    while ($row = $stmtSite->fetch(PDO::FETCH_ASSOC)) {
        $settings[$row['key']] = $row['value'];
    }
} catch (Exception $e) {
    // ignore errors
}
$currency = $settings['currency'] ?? 'BDT';

// Fetch data from database
$services = $pdo->query("SELECT id, name, description, price, image, currency FROM services ORDER BY id DESC")->fetchAll();
// Use dynamic currency for packages to ensure consistent display
$packages = $pdo->query("SELECT id, name, description, price, duration, image, '" . $currency . "' AS currency FROM packages ORDER BY id DESC LIMIT 6")->fetchAll();
$products = $pdo->query("SELECT p.id, p.name, p.price, p.image, c.name AS category 
                         FROM products p 
                         JOIN categories c ON c.id = p.category_id 
                         ORDER BY p.id DESC LIMIT 8")->fetchAll();
?>

<!-- Services Section -->
<section id="services" class="py-5">
  <div class="container">
    <div class="text-center mb-4">
      <h2 class="section-title">Popular Services</h2>
      <div class="section-underline mx-auto mb-4"></div>
    </div>
    <div id="servicesCarousel" class="carousel slide" data-bs-ride="carousel">
      <div class="carousel-inner">
        <?php foreach (array_chunk($services, 3) as $index => $serviceChunk): ?>
          <div class="carousel-item <?= $index === 0 ? 'active' : '' ?>">
            <div class="row g-3">
              <?php foreach ($serviceChunk as $s): ?>
                <div class="col-md-4">
                  <div class="card h-100 shadow-sm">
                    <img src="<?= UPLOADS_URL ?>/../assets/uploads/<?= htmlspecialchars($s['image']) ?>" 
                         class="card-img-top" 
                         alt="<?= htmlspecialchars($s['name']) ?>" 
                         loading="lazy">
                    <div class="card-body">
                      <h5 class="card-title"><?= htmlspecialchars($s['name']) ?></h5>
                      <p class="card-text text-muted"><?= htmlspecialchars($s['description']) ?></p>
                      <span class="fw-bold text-primary"><?= htmlspecialchars($s['currency']) ?> <?= number_format($s['price'], 2) ?></span>
                      <a href="appointments.php?service_id=<?= $s['id'] ?>" class="btn btn-gradient btn-sm mt-2">Book Now</a>
                    </div>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
      <button class="carousel-control-prev" type="button" data-bs-target="#servicesCarousel" data-bs-slide="prev">
        <span class="carousel-control-prev-icon"></span>
      </button>
      <button class="carousel-control-next" type="button" data-bs-target="#servicesCarousel" data-bs-slide="next">
        <span class="carousel-control-next-icon"></span>
      </button>
    </div>
    <div class="text-center mt-4">
      <a href="services.php" class="btn btn-outline-secondary btn-lg">View All Services</a>
    </div>
  </div>
</section>

<!-- Packages Section -->
<section id="packages" class="py-5 bg-light">
  <div class="container">
    <div class="text-center mb-4">
      <h2 class="section-title">Our Exclusive Packages</h2>
      <div class="section-underline mx-auto mb-4"></div>
    </div>
    <div class="row g-4">
      <?php foreach ($packages as $p): ?>
        <div class="col-md-4">
          <div class="card h-100 shadow border-0 hover-raise">
            <img src="<?= UPLOADS_URL ?>/../assets/uploads/<?= htmlspecialchars($p['image']) ?>" 
                 class="card-img-top" 
                 alt="<?= htmlspecialchars($p['name']) ?>">
            <div class="card-body d-flex flex-column">
              <h5 class="card-title fw-bold"><?= htmlspecialchars($p['name']) ?></h5>
              <p class="card-text text-muted"><?= htmlspecialchars($p['description']) ?></p>
              <p class="fw-bold text-primary mb-3"><?= htmlspecialchars($p['currency']) ?> <?= number_format($p['price'], 2) ?> • <?= htmlspecialchars($p['duration']) ?></p>
              <a href="package_book.php?id=<?= $p['id'] ?>" class="btn btn-gradient mt-auto">Book Now</a>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
    <div class="text-center mt-4">
      <a href="packages.php" class="btn btn-outline-primary btn-lg">View All Packages</a>
    </div>
  </div>
</section>

<!-- Products Section -->
<section class="py-5">
  <div class="container">
    <div class="text-center mb-4">
      <h2 class="section-title">New Arrivals</h2>
      <div class="section-underline mx-auto mb-4"></div>
    </div>
    <div class="d-flex justify-content-between align-items-center mb-4">
      <a href="shop.php" class="btn btn-outline-secondary btn-sm">View All</a>
    </div>
    <div class="row g-3">
      <?php foreach ($products as $p): ?>
        <div class="col-6 col-md-3">
          <div class="card shadow-sm h-100 hover-raise fade-in">
            <img src="<?= UPLOADS_URL ?>/../assets/uploads/<?= htmlspecialchars($p['image']) ?>" 
                 class="card-img-top" 
                 alt="<?= htmlspecialchars($p['name']) ?>">
            <div class="card-body">
              <div class="small text-muted"><?= htmlspecialchars($p['category']) ?></div>
              <h6 class="fw-semibold"><?= htmlspecialchars($p['name']) ?></h6>
              <div class="d-flex justify-content-between align-items-center">
                <span class="fw-bold text-primary"><?= htmlspecialchars($currency) ?> <?= number_format($p['price'], 2) ?></span>
                <button class="btn btn-gradient btn-sm add-to-wishlist" data-id="<?= $p['id'] ?>">
                  <i class="bi bi-heart"></i>
                </button>
              </div>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<script>
// Add to wishlist functionality
document.querySelectorAll('.add-to-wishlist').forEach(button => {
  button.addEventListener('click', async function () {
    const productId = this.getAttribute('data-id');
    try {
      const response = await fetch('<?= APP_URL ?>/add-to-wishlist.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `product_id=${productId}`
      });
      const data = await response.json();
      if (data.success) {
        // Update badge
        let badge = document.getElementById('wishlist-count');
        if (!badge) {
          badge = document.createElement('span');
          badge.id = 'wishlist-count';
          badge.className = 'position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger';
          document.querySelector('a[href$="wishlist.php"]').appendChild(badge);
        }
        badge.textContent = data.wishlistCount;

        alert('Product added to wishlist!');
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

<style>
.section-title {
  font-size: 2rem;
  font-weight: 700;
  color: #333;
  text-align: center;
  margin-bottom: 0.5rem;
}

  .section-underline {
  width: 60px;
  height: 4px;
  /* Use dynamic colours via CSS variables defined in header */
  background: linear-gradient(90deg, var(--primary-color), var(--secondary-color));
  border-radius: 2px;
  margin-bottom: 1.5rem;
}

/* Gradient Button */
.btn-gradient {
  background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
  color: #fff;
  border: none;
}
.btn-gradient:hover {
  opacity: 0.9;
  color: #fff;
}

/* Hover Raise */
.hover-raise {
  transition: transform 0.3s ease, box-shadow 0.3s ease;
}
.hover-raise:hover {
  transform: translateY(-5px);
  box-shadow: 0 8px 16px rgba(0,0,0,0.15) !important;
}

/* Fade-in Animation */
.fade-in {
  animation: fadeIn 1s ease-in-out;
}
@keyframes fadeIn {
  from { opacity: 0; transform: translateY(20px); }
  to { opacity: 1; transform: translateY(0); }
}

/* Uniform Card Images */
.card-img-top {
  width: 100%;
  height: 220px;
  object-fit: cover;
  object-position: center;
  border-top-left-radius: 0.375rem;
  border-top-right-radius: 0.375rem;
}

@media (max-width: 768px) {
  .card-img-top {
    height: 180px;
  }
}
</style>
