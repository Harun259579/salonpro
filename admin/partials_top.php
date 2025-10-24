<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_admin();

// Load site settings dynamically
$stmt = $pdo->query("SELECT `key`, `value` FROM settings");
$SITE_SETTINGS = [];
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $SITE_SETTINGS[$row['key']] = $row['value'];
}

// Defaults
$SITE_SETTINGS['primary_color'] = $SITE_SETTINGS['primary_color'] ?? '#0d6efd';
$SITE_SETTINGS['theme'] = $SITE_SETTINGS['theme'] ?? 'light';
$SITE_SETTINGS['currency'] = $SITE_SETTINGS['currency'] ?? 'BDT';
$SITE_SETTINGS['logo'] = $SITE_SETTINGS['logo'] ?? 'logo3.png';
$SITE_SETTINGS['favicon'] = $SITE_SETTINGS['favicon'] ?? 'favicon.png';

// Theme colors
$theme = $SITE_SETTINGS['theme'];
$bg_color = ($theme === 'dark') ? '#121212' : '#f8f9fa';
$text_color = ($theme === 'dark') ? '#ffffff' : '#000000';
$card_bg = ($theme === 'dark') ? '#1e1e1e' : '#ffffff';
$sidebar_bg = ($theme === 'dark') ? '#1b1b1b' : '#ffffff';
$sidebar_text = ($theme === 'dark') ? '#cccccc' : '#000000';

$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Admin - <?= htmlspecialchars($SITE_SETTINGS['salon_name'] ?? 'SalonPro') ?></title>

  <!-- Favicon -->
  <link rel="icon" href="<?= UPLOADS_URL ?>/<?= htmlspecialchars($SITE_SETTINGS['favicon']) ?>" />

  <!-- Bootstrap CSS & Icons -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet" />
  <link href="<?= ADMIN_URL ?>/assets/admin.css" rel="stylesheet" />

  <!-- Custom Styles -->
  <style>
    body {
      background-color: <?= $bg_color ?>;
      color: <?= $text_color ?>;
    }
    .sidebar {
      background-color: <?= $sidebar_bg ?>;
      color: <?= $sidebar_text ?>;
    }
    .sidebar .list-group-item {
      border: none;
      border-radius: 0;
      transition: background 0.2s, color 0.2s;
      color: <?= $sidebar_text ?>;
    }
    .sidebar .list-group-item:hover {
      background-color: <?= $theme === 'dark' ? '#2a2a2a' : '#e9ecef' ?>;
      color: <?= $theme === 'dark' ? '#fff' : '#000' ?>;
    }
    .sidebar .list-group-item.active {
      background-color: <?= $SITE_SETTINGS['primary_color'] ?>;
      color: #fff;
      font-weight: bold;
    }
    .admin-card img {
      object-fit: cover;
    }
    .card {
      background-color: <?= $card_bg ?>;
      color: <?= $text_color ?>;
    }
    a {
      color: <?= $SITE_SETTINGS['primary_color'] ?>;
    }
    a:hover {
      color: darken(<?= $SITE_SETTINGS['primary_color'] ?>, 10%);
    }
  </style>

  <!-- Bootstrap JS Bundle -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</head>

<body>

<!-- Navbar -->
<nav class="navbar navbar-expand-lg shadow-sm" style="background-color: <?= $SITE_SETTINGS['primary_color'] ?>;">
  <div class="container-fluid">
    <a class="navbar-brand d-flex align-items-center" href="dashboard.php">
      <img src="<?= UPLOADS_URL ?>/<?= htmlspecialchars($SITE_SETTINGS['logo']) ?>" alt="Logo" style="height:60px; margin-left:30px;">
    </a>

    <div class="d-flex align-items-center" style="color:white;">
      Hello, <?= htmlspecialchars($_SESSION['name']) ?> |
      <a class="ms-2 text-warning text-decoration-none" href="logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a>
    </div>
  </div>
</nav>

<!-- Main Container -->
<div class="container-fluid">
  <div class="row">
    <!-- Sidebar -->
    <div class="col-md-3 col-lg-2 border-end py-3 sidebar">
      
      <!-- Admin Info Card -->
      <div class="d-flex flex-column align-items-center text-center py-4">
        <div class="rounded-circle bg-light text-secondary border d-flex justify-content-center align-items-center shadow"
             style="width: 100px; height: 100px; font-size: 48px;">
          <i class="bi bi-person-fill"></i>
        </div>
        <h6 class="mt-3 mb-0"><?= htmlspecialchars($_SESSION['name']) ?></h6>
        <small class="text-muted">Administrator</small>
      </div>

      <!-- Navigation Menu -->
      <div class="list-group">
        <?php
        $menu = [
    'dashboard.php'        => ['Dashboard', 'bi-speedometer2'],
    'services.php'         => ['Services', 'bi-scissors'],
    'products.php'         => ['Products', 'bi-bag'],
    'packages.php'         => ['Packages', 'bi-gift'],
    'coupons.php'          => ['Coupons', 'bi-ticket-perforated'],
    'appointments.php'     => ['Appointments', 'bi-calendar-check'],
    'orders.php'           => ['Orders', 'bi-receipt'],
    'stock.php'            => ['Stock Management', 'bi-box-seam'],         // <-- Stock
    'delivery_man.php'     => ['Delivery Man', 'bi-truck'],               // <-- Delivery Man
    'users.php'            => ['Users', 'bi-people'],
    'staff.php'            => ['Staff', 'bi-person-badge'],
    'notifications_admin.php' => ['Notifications', 'bi-bell'],
    'reports.php'          => ['Reports', 'bi-bar-chart-line'],
    'settings.php'         => ['Settings', 'bi-gear'],
    'ticker.php'           => ['Ticker Messages', 'bi-megaphone']
];


        foreach ($menu as $file => [$label, $icon]) {
            $active = ($currentPage === $file) ? 'active' : '';
            echo "<a href=\"$file\" class=\"list-group-item list-group-item-action $active\">
                    <i class=\"bi $icon me-2\"></i> $label
                  </a>";
        }
        ?>
      </div>
    </div>

    <!-- Page Content -->
    <div class="col-md-9 col-lg-10 py-4 px-4">
