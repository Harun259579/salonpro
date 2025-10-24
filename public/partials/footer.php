<?php
// public/partials/footer.php
// This footer uses site settings to dynamically apply colours, logos and links.

// Attempt to reuse settings loaded in header; otherwise fetch from DB
if (!isset($SITE_SETTINGS) || !is_array($SITE_SETTINGS)) {
    $SITE_SETTINGS = [];
    try {
        $stmt = $pdo->query("SELECT `key`, `value` FROM settings");
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $SITE_SETTINGS[$row['key']] = $row['value'];
        }
    } catch (Exception $e) {
        // ignore failures; defaults below will be used
    }
    // Provide sensible fallbacks
    $SITE_SETTINGS['primary_color'] = $SITE_SETTINGS['primary_color'] ?? '#6a11cb';
    $SITE_SETTINGS['currency']      = $SITE_SETTINGS['currency']      ?? 'BDT';
    $SITE_SETTINGS['logo']          = $SITE_SETTINGS['logo']          ?? 'logo3.png';
    $SITE_SETTINGS['salon_name']    = $SITE_SETTINGS['salon_name']    ?? (defined('APP_NAME') ? APP_NAME : 'Salon');
    $SITE_SETTINGS['facebook']      = $SITE_SETTINGS['facebook']      ?? '#';
    $SITE_SETTINGS['instagram']     = $SITE_SETTINGS['instagram']     ?? '#';
    $SITE_SETTINGS['twitter']       = $SITE_SETTINGS['twitter']       ?? '#';
    $SITE_SETTINGS['footer_text']   = $SITE_SETTINGS['footer_text']   ?? '';
}

// Helper functions for colour manipulation
if (!function_exists('adjustColor')) {
    function adjustColor($color, $percent) {
        $color = ltrim($color, '#');
        $r = hexdec(substr($color, 0, 2));
        $g = hexdec(substr($color, 2, 2));
        $b = hexdec(substr($color, 4, 2));
        if ($percent >= 0) {
            $r = (int)($r + (255 - $r) * ($percent / 100));
            $g = (int)($g + (255 - $g) * ($percent / 100));
            $b = (int)($b + (255 - $b) * ($percent / 100));
        } else {
            $r = (int)($r * (100 + $percent) / 100);
            $g = (int)($g * (100 + $percent) / 100);
            $b = (int)($b * (100 + $percent) / 100);
        }
        return sprintf('#%02x%02x%02x', max(0, min(255, $r)), max(0, min(255, $g)), max(0, min(255, $b)));
    }
}
if (!function_exists('hexToRgba')) {
    function hexToRgba($color, $alpha) {
        $color = ltrim($color, '#');
        $r = hexdec(substr($color, 0, 2));
        $g = hexdec(substr($color, 2, 2));
        $b = hexdec(substr($color, 4, 2));
        return "rgba($r,$g,$b,$alpha)";
    }
}

$primary_color   = $SITE_SETTINGS['primary_color'];
$secondary_color = adjustColor($primary_color, 40);
$primary_rgba    = hexToRgba($primary_color, 0.85);
$secondary_rgba  = hexToRgba($secondary_color, 0.85);

?>

</main>

<!-- Dynamic footer -->
<footer class="mt-auto py-5" style="background: linear-gradient(135deg, <?= $primary_rgba ?>, <?= $secondary_rgba ?>), url('https://images.unsplash.com/photo-1522335786673-9f013803b3ca?ixlib=rb-4.0.3&auto=format&fit=crop&w=1920&q=80') no-repeat center center/cover; background-blend-mode: overlay; color:#fff;">
  <div class="container">
    <div class="row g-4">

      <!-- Logo & About -->
      <div class="col-md-4 mb-4 text-center text-md-start">
        <img src="<?= UPLOADS_URL ?>/<?= htmlspecialchars($SITE_SETTINGS['logo']) ?>" alt="<?= htmlspecialchars($SITE_SETTINGS['salon_name']) ?>" class="mb-3" style="max-width: 180px;">
        <p class="text-light">
          <?= htmlspecialchars($SITE_SETTINGS['footer_text'] ?: 'Transform your beauty routine with our premium services and products. Glow up with confidence!') ?>
        </p>
      </div>

      <!-- Quick Links -->
      <div class="col-md-4 mb-4">
        <h5 class="footer-title mb-3">Quick Links</h5>
        <ul class="list-unstyled">
          <li><a href="<?= APP_URL ?>/index.php#services" class="footer-link"><i class="bi bi-caret-right-fill me-2"></i>Services</a></li>
          <li><a href="<?= APP_URL ?>/shop.php" class="footer-link"><i class="bi bi-caret-right-fill me-2"></i>Shop</a></li>
          <li><a href="<?= APP_URL ?>/appointments.php" class="footer-link"><i class="bi bi-caret-right-fill me-2"></i>Appointments</a></li>
          <li><a href="<?= ADMIN_URL ?>" class="footer-link"><i class="bi bi-shield-lock me-2"></i>Admin</a></li>
        </ul>
      </div>

      <!-- Newsletter & Social -->
      <div class="col-md-4 mb-4 text-center text-md-start">
        <h5 class="footer-title mb-3">Stay Connected</h5>
        <p>Subscribe to our newsletter for exclusive offers and updates.</p>
        <form id="newsletterForm" class="d-flex mb-3">
          <input type="email" class="form-control me-2" placeholder="Enter your email" required>
          <button type="submit" class="btn btn-light">Subscribe</button>
        </form>
        <div class="mt-2">
          <a href="<?= htmlspecialchars($SITE_SETTINGS['facebook']) ?>" class="social-icon me-3"><i class="bi bi-facebook fs-5"></i></a>
          <a href="<?= htmlspecialchars($SITE_SETTINGS['instagram']) ?>" class="social-icon me-3"><i class="bi bi-instagram fs-5"></i></a>
          <a href="<?= htmlspecialchars($SITE_SETTINGS['twitter']) ?>" class="social-icon me-3"><i class="bi bi-twitter fs-5"></i></a>
        </div>
      </div>

    </div>

    <hr class="border-light mt-4">

    <div class="text-center small">
      &copy; <?= date('Y') ?> <?= htmlspecialchars($SITE_SETTINGS['salon_name']) ?>, All rights reserved.
    </div>
  </div>
</footer>

<script>
// Newsletter AJAX / validation
document.getElementById('newsletterForm')?.addEventListener('submit', function (e) {
  e.preventDefault();
  const email = this.querySelector('input[type="email"]').value;
  if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
    alert('Please enter a valid email address.');
    return;
  }
  alert('Thank you for subscribing!');
  this.reset();
});
</script>

<style>
/* Footer Titles with Gradient Underline */
.footer-title {
  position: relative;
  font-size: 1.25rem;
  font-weight: 700;
}
.footer-title::after {
  content: '';
  display: block;
  width: 50px;
  height: 3px;
  background: linear-gradient(90deg, <?= $primary_color ?>, <?= $secondary_color ?>);
  margin-top: 5px;
  border-radius: 2px;
}

/* Links */
.footer-link {
  color: #fff;
  text-decoration: none;
  transition: all 0.3s ease;
}
.footer-link:hover {
  color: #ffccf2;
  text-decoration: underline;
}

/* Social Icons */
.social-icon {
  color: #fff;
  transition: transform 0.3s, color 0.3s;
}
.social-icon:hover {
  transform: translateY(-3px);
  color: #ffccf2;
}

/* Responsive */
@media(max-width:768px){
  .footer-title::after { width: 40px; }
  .social-icon { font-size:1.25rem; }
}
</style>