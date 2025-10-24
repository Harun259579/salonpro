<?php
// public/partials/header.php
require_once $_SERVER['DOCUMENT_ROOT'] . '/salonpro/config/config.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/salonpro/config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

// -------------------------------
// Load dynamic site settings
// -------------------------------
// Fetch settings key/value pairs from DB for site-wide customization
$SITE_SETTINGS = [];
try {
    $stmtSettings = $pdo->query("SELECT `key`, `value` FROM settings");
    while ($row = $stmtSettings->fetch(PDO::FETCH_ASSOC)) {
        $SITE_SETTINGS[$row['key']] = $row['value'];
    }
} catch (Exception $e) {
    // if settings table not available or query fails, defaults will be used
}
// Provide sensible defaults for missing settings
$SITE_SETTINGS['primary_color'] = $SITE_SETTINGS['primary_color'] ?? '#6a11cb';
$SITE_SETTINGS['currency']      = $SITE_SETTINGS['currency']      ?? 'BDT';
$SITE_SETTINGS['logo']          = $SITE_SETTINGS['logo']          ?? 'logo3.png';
$SITE_SETTINGS['salon_name']    = $SITE_SETTINGS['salon_name']    ?? APP_NAME;
$SITE_SETTINGS['facebook']      = $SITE_SETTINGS['facebook']      ?? '#';
$SITE_SETTINGS['instagram']     = $SITE_SETTINGS['instagram']     ?? '#';
$SITE_SETTINGS['twitter']       = $SITE_SETTINGS['twitter']       ?? '#';
$SITE_SETTINGS['footer_text']   = $SITE_SETTINGS['footer_text']   ?? '';

// Helper to adjust a hex colour by a percentage (lighten positive, darken negative)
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

// Derive secondary colour for gradients
$primary_color   = $SITE_SETTINGS['primary_color'];
$secondary_color = adjustColor($primary_color, 40);
// Compute lighter and darker variations for CSS variables
$primary_light   = adjustColor($primary_color, 20);
$primary_dark    = adjustColor($primary_color, -20);

// Fetch active ticker messages
function getActiveTickerMessages($pdo) {
    $stmt = $pdo->prepare("SELECT message FROM ticker_messages WHERE is_active = 1 ORDER BY created_at DESC");
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

try {
    $tickerItems = getActiveTickerMessages($pdo);
    if (empty($tickerItems)) {
        throw new Exception("No active ticker messages");
    }
} catch (Exception $e) {
    // Use fallback ticker messages when none are active. Use dynamic currency symbol from settings for price-related message.
    $currencyCode = $SITE_SETTINGS['currency'] ?? 'BDT';
    $tickerItems = [
        "🎉 10% off on all skincare products this week only!",
        "💇‍♀️ Book 2 services and get 1 free haircut!",
        "🚚 Free shipping on orders above {$currencyCode} 499!",
        "🔥 New arrivals in the Shop section – Check now!",
        "📅 Next available appointment slots filling fast!",
        "🪷 Call us- 02354756855",
    ];
}

$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <!-- Use salon_name from settings for page title -->
  <title><?= htmlspecialchars($SITE_SETTINGS['salon_name']) ?></title>

  <!-- Bootstrap / Icons / Fonts -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">

  <!-- Custom CSS -->
  <link href="<?= APP_URL ?>/assets/css/style.css" rel="stylesheet" />
  <style>
    /* Define CSS variables based on dynamic site colours */
    :root {
      --primary-color: <?= $primary_color ?>;
      --secondary-color: <?= $secondary_color ?>;
      --primary-light: <?= $primary_light ?>;
      --primary-dark: <?= $primary_dark ?>;
    }
    body { font-family: 'Poppins', sans-serif; background-color: #fdfdfd; }
    /* Use dynamic primary and secondary colours for navbar gradient */
    .navbar { background: linear-gradient(135deg, <?= $primary_color ?> 0%, <?= $secondary_color ?> 100%); padding: 0.8rem 1rem; }
    .navbar-brand img { height: 50px; }
    .nav-link { color: #fff !important; font-weight: 500; margin: 0 0.4rem; transition: all 0.3s; }
    .nav-link:hover { color: #e0e0e0 !important; }
    .nav-link.active { color: #ffe082 !important; font-weight: 600; border-bottom: 2px solid #ffe082; }
    .btn-login {
      background: #fff;
      color: var(--primary-color);
      font-weight: 600;
      border-radius: 30px;
      padding: 6px 16px;
      transition: all 0.3s;
    }
    .btn-login:hover {
      background: var(--primary-color);
      color: #fff;
    }
    .cart-badge, .wishlist-badge { font-size: 0.75rem; padding: 0.25rem 0.5rem; }
    .ticker-bar { background: #fff5f8; border-top: 1px solid #f1d4dc; border-bottom: 1px solid #f1d4dc; height: 40px; display: flex; align-items: center; font-size: 0.9rem; position: relative; overflow: hidden; }
    .ticker-label { background: #ff4081; color: #fff; font-weight: 600; padding: 0 1rem; height: 100%; display: flex; align-items: center; justify-content: center; z-index: 2; flex-shrink: 0; }
    .ticker-wrapper { overflow: hidden; flex: 1; height: 100%; display: flex; align-items: center; position: relative; }
    .ticker-content { display: inline-flex; white-space: nowrap; animation: ticker-scroll 20s linear infinite; }
    .ticker-content:hover { animation-play-state: paused; }
    .ticker-item { flex: 0 0 auto; margin-right: 3rem; font-weight: 500; color: #555; }
    @keyframes ticker-scroll { 0% { transform: translateX(0); } 100% { transform: translateX(-50%); } }
    .navbar .dropdown-menu { background-color: #fff; }
    .navbar .dropdown-item:hover { background-color: #f0f0f0; }
  </style>
</head>
<body>

<!-- Navbar -->
<nav class="navbar navbar-expand-lg navbar-dark shadow-sm">
  <div class="container">
    <a class="navbar-brand" href="<?= APP_URL ?>/index.php">
      <!-- Use dynamic logo file from settings -->
      <img src="<?= UPLOADS_URL ?>/<?= htmlspecialchars($SITE_SETTINGS['logo']) ?>" alt="<?= htmlspecialchars($SITE_SETTINGS['salon_name']) ?>">
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="nav">
      <ul class="navbar-nav me-auto">
        <li class="nav-item"><a class="nav-link <?= $currentPage === 'packages.php' ? 'active' : '' ?>" href="<?= APP_URL ?>/packages.php">Packages</a></li>
        <li class="nav-item"><a class="nav-link <?= $currentPage === 'services.php' ? 'active' : '' ?>" href="<?= APP_URL ?>/services.php">Services</a></li>
        <li class="nav-item"><a class="nav-link <?= $currentPage === 'shop.php' ? 'active' : '' ?>" href="<?= APP_URL ?>/shop.php">Shop</a></li>
        <li class="nav-item"><a class="nav-link <?= $currentPage === 'appointments.php' ? 'active' : '' ?>" href="<?= APP_URL ?>/appointments.php">Appointments</a></li>
        <li class="nav-item"><a class="nav-link <?= $currentPage === 'contacts.php' ? 'active' : '' ?>" href="<?= APP_URL ?>/contacts.php">Contacts</a></li>
      </ul>

      <ul class="navbar-nav ms-auto">
        <!-- Wishlist -->
        <li class="nav-item me-2">
          <a class="btn btn-outline-light position-relative" href="<?= isset($_SESSION['user_id']) ? APP_URL . '/wishlist.php' : APP_URL . '/login.php' ?>">
            <i class="bi bi-heart"></i>
            <?php if (isset($_SESSION['user_id'], $_SESSION['wishlist']) && !empty($_SESSION['wishlist'])): ?>
              <span id="wishlist-count" class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                <?= count($_SESSION['wishlist']) ?>
              </span>
            <?php endif; ?>
          </a>
        </li>

        <!-- Cart -->
        <li class="nav-item me-2">
          <a class="btn btn-outline-light position-relative" href="<?= isset($_SESSION['user_id']) ? APP_URL . '/cart.php' : APP_URL . '/login.php' ?>">
            <i class="bi bi-bag"></i>
            <?php if (isset($_SESSION['user_id'], $_SESSION['cart']) && !empty($_SESSION['cart'])): ?>
              <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger cart-badge">
                <?= count($_SESSION['cart']) ?>
              </span>
            <?php endif; ?>
          </a>
        </li>

        <!-- User Dropdown -->
        <?php if (isset($_SESSION['user_id'], $_SESSION['name']) && !empty($_SESSION['name'])): ?>
          <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle text-white" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
              <i class="bi bi-person-circle me-1"></i><?= htmlspecialchars($_SESSION['name']) ?>
            </a>
            <ul class="dropdown-menu dropdown-menu-end">
              <li><a class="dropdown-item" href="<?= APP_URL ?>/dashboard.php"><i class="bi bi-speedometer2 me-2"></i>Dashboard</a></li>
              <li><a class="dropdown-item" href="<?= APP_URL ?>/orders.php"><i class="bi bi-receipt me-2"></i>Orders</a></li>
              <li><hr class="dropdown-divider"></li>
              <li><a class="dropdown-item" href="<?= APP_URL ?>/logout.php"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
            </ul>
          </li>
        <?php else: ?>
          <li class="nav-item"><a class="btn btn-login" href="<?= APP_URL ?>/login.php">Login</a></li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>

<!-- Ticker -->
<div class="ticker-bar">
  <div class="ticker-label"><i class="bi bi-megaphone-fill me-2"></i>Latest</div>
  <div class="ticker-wrapper">
    <div class="ticker-content">
      <?php foreach ($tickerItems as $item): ?>
        <div class="ticker-item"><?= htmlspecialchars($item) ?></div>
      <?php endforeach; ?>
      <?php foreach ($tickerItems as $item): ?>
        <div class="ticker-item"><?= htmlspecialchars($item) ?></div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
