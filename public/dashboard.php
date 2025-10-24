<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_login();
// Load site settings for dynamic theming
$settings = [];
try {
    $stmtSite = $pdo->query("SELECT `key`,`value` FROM settings");
    while ($row = $stmtSite->fetch(PDO::FETCH_ASSOC)) {
        $settings[$row['key']] = $row['value'];
    }
} catch (Exception $e) {
    // ignore errors
}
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
$primary_color   = $settings['primary_color'] ?? '#6c63ff';
$secondary_color = adjustColor($primary_color, 30);

include __DIR__ . '/partials/header.php';

$user_id = (int) $_SESSION['user_id'];
$user_name = $_SESSION['name'];
$user_role = $_SESSION['role'] ?? 'customer';

$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Helper for counts
function pdoCount(PDO $pdo, string $sql, array $params = []): int {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return (int)$stmt->fetchColumn();
}

// Counts
$appointment_count = pdoCount($pdo, "SELECT COUNT(*) FROM appointments WHERE user_id = ?", [$user_id]);
$order_count       = pdoCount($pdo, "SELECT COUNT(*) FROM orders WHERE user_id = ?", [$user_id]);
$package_count     = pdoCount($pdo, "SELECT COUNT(*) FROM packages");
$coupon_count      = pdoCount($pdo, "SELECT COUNT(*) FROM coupons");

// Recent Appointments
$bookings = $pdo->prepare("
    SELECT a.id, s.name AS service, a.date, a.time, a.status
    FROM appointments a
    JOIN services s ON s.id = a.service_id
    WHERE a.user_id = ?
    ORDER BY a.date DESC, a.time DESC
    LIMIT 5
");
$bookings->execute([$user_id]);
$bookings = $bookings->fetchAll();

// Recent Orders
$orders = $pdo->prepare("
    SELECT id, total_amount, status, created_at
    FROM orders
    WHERE user_id = ?
    ORDER BY created_at DESC
    LIMIT 5
");
$orders->execute([$user_id]);
$orders = $orders->fetchAll();
?>

<style>
/* --- LIGHT PROFESSIONAL DASHBOARD STYLES --- */

/* Body background */
body {
  background: #f5f6fa;
  min-height: 100vh;
  font-family: 'Segoe UI', sans-serif;
  color: #333;
}

/* Welcome Card */
.user-gradient {
  background: rgba(255,255,255,0.85);
  backdrop-filter: blur(10px);
  border-radius: 1rem;
  padding: 2rem;
  text-align: center;
  box-shadow: 0 4px 15px rgba(0,0,0,0.1);
  border: 1px solid rgba(200,200,200,0.3);
}

/* Stat / Explore / Activity Cards */
.stat-card, .explore-card, .activity-card {
  border-radius: 1rem;
  background: rgba(255,255,255,0.9);
  box-shadow: 0 6px 18px rgba(0,0,0,0.08);
  transition: transform 0.3s ease, box-shadow 0.3s ease;
  border: 1px solid rgba(220,220,220,0.4);
}
.stat-card:hover, .explore-card:hover, .activity-card:hover {
  transform: translateY(-4px);
  box-shadow: 0 10px 25px rgba(0,0,0,0.12);
}

/* Stat Icon */
/* Use dynamic primary colour from CSS variables defined in the header. */
.stat-icon {
  font-size: 2.2rem;
  color: var(--primary-color);
}

/* Activity Items */
.activity-card {
  padding: 1.5rem;
}
.activity-item {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 0.75rem 0;
  border-bottom: 1px solid rgba(220,220,220,0.4);
}
.activity-item:last-child { border-bottom: none; }
/* Use the secondary colour for icons in the activity list */
.activity-icon {
  font-size: 1.5rem;
  margin-right: 1rem;
  color: var(--secondary-color);
}

/* Explore Card */
.explore-card {
  text-align: center;
  padding: 1.5rem;
  color: #333;
}
/* Use the secondary colour for explore icons */
.explore-card i {
  font-size: 2rem;
  color: var(--secondary-color);
}
.explore-card p {
  margin-top: 0.75rem;
  font-weight: 600;
}

/* Profile Card (Right Column) */
.profile-card {
  background: rgba(255,255,255,0.95);
  backdrop-filter: blur(10px);
  border-radius: 1.5rem;
  padding: 2rem;
  box-shadow: 0 8px 25px rgba(0,0,0,0.12);
  text-align: center;
  border: 1px solid rgba(200,200,200,0.3);
  transition: transform 0.3s ease, box-shadow 0.3s ease;
}
.profile-card:hover {
  transform: translateY(-3px);
  box-shadow: 0 12px 30px rgba(0,0,0,0.15);
}

/* Avatar */
/* Set avatar background to the primary colour for a cohesive theme */
.profile-card .avatar {
  width: 100px;
  height: 100px;
  border-radius: 50%;
  background: var(--primary-color);
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 3rem;
  margin: 0 auto 1rem;
  color: #fff;
  box-shadow: 0 4px 15px rgba(0,0,0,0.15);
}

/* Stats inside profile card */
.profile-card .stats {
  display: flex;
  justify-content: space-between;
  margin-bottom: 1.5rem;
}
.profile-card .stats div h5 {
  font-size: 1.25rem;
  margin-bottom: 0.25rem;
  color: #333;
}
.profile-card .stats div small {
  color: #555;
}

/* Buttons */
/* Gradient button using the dynamic primary and secondary colours */
.profile-card .btn-gradient {
  background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
  border: none;
  font-weight: 600;
  width: 100%;
  margin-bottom: 0.5rem;
  color: #fff;
  transition: all 0.3s ease;
}
.profile-card .btn-gradient:hover {
  transform: translateY(-2px);
  opacity: 0.9;
}
/* Outline button uses the primary colour from settings */
.profile-card .btn-outline-primary {
  width: 100%;
  margin-bottom: 0.5rem;
  border: 1px solid var(--primary-color);
  color: var(--primary-color);
}
.profile-card .btn-outline-primary:hover {
  background: var(--primary-light);
  border-color: var(--primary-color);
}
/* Danger button remains unchanged except width full */
.profile-card .btn-danger {
  width: 100%;
}
</style>

<div class="container my-4">
  <!-- Welcome Section -->
  <div class="user-gradient mb-4">
    <h3 class="fw-bold mb-1">Welcome, <?= htmlspecialchars($user_name) ?> 👋</h3>
    <p class="mb-0 small">Your personal space to manage appointments, orders, and more</p>
  </div>

  <div class="row g-4">
    <!-- Left Column -->
    <div class="col-lg-8">
      <!-- Recent Appointments -->
      <div class="activity-card mb-4">
        <h5 class="fw-bold mb-3"><i class="bi bi-calendar-event me-2"></i>Recent Appointments</h5>
        <?php if ($bookings): ?>
          <?php foreach ($bookings as $b): ?>
            <div class="activity-item">
              <div>
                <i class="bi bi-scissors activity-icon"></i>
                <strong><?= htmlspecialchars($b['service']) ?></strong><br>
                <small><?= htmlspecialchars($b['date']) ?> at <?= htmlspecialchars($b['time']) ?></small>
              </div>
              <span class="badge bg-<?= $b['status'] === 'confirmed' ? 'success' : ($b['status'] === 'pending' ? 'warning' : 'secondary') ?>">
                <?= htmlspecialchars($b['status']) ?>
              </span>
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <p class="text-center mb-0">No appointments yet.</p>
        <?php endif; ?>
      </div>

      <!-- Recent Orders -->
      <div class="activity-card mb-4">
        <h5 class="fw-bold mb-3"><i class="bi bi-bag-check me-2"></i>Recent Orders</h5>
        <?php if ($orders): ?>
          <?php foreach ($orders as $o): ?>
            <div class="activity-item">
              <div>
                <i class="bi bi-bag activity-icon"></i>
                <strong>Order #<?= $o['id'] ?></strong><br>
                <small><?= date("M d, Y", strtotime($o['created_at'])) ?></small>
              </div>
              <span class="badge bg-<?= $o['status'] === 'paid' ? 'success' : ($o['status'] === 'pending' ? 'warning' : 'secondary') ?>">
                <?= htmlspecialchars($o['status']) ?>
              </span>
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <p class="text-center mb-0">No orders yet.</p>
        <?php endif; ?>
      </div>

      <!-- Explore Section -->
      <div class="row g-3">
        <div class="col-md-3">
          <a href="packages.php" class="text-decoration-none">
            <div class="explore-card">
              <i class="bi bi-box-seam"></i>
              <p>Packages</p>
            </div>
          </a>
        </div>
        <div class="col-md-3">
          <a href="services.php" class="text-decoration-none">
            <div class="explore-card">
              <i class="bi bi-scissors"></i>
              <p>Services</p>
            </div>
          </a>
        </div>
        <div class="col-md-3">
          <a href="coupons.php" class="text-decoration-none">
            <div class="explore-card">
              <i class="bi bi-ticket-perforated"></i>
              <p>Coupons</p>
            </div>
          </a>
        </div>
        <div class="col-md-3">
          <a href="shop.php" class="text-decoration-none">
            <div class="explore-card">
              <i class="bi bi-bag"></i>
              <p>Shop</p>
            </div>
          </a>
        </div>
      </div>
    </div>

    <!-- Right Column (Profile Card) -->
    <div class="col-lg-4">
      <div class="profile-card">
        <div class="avatar">
          <i class="bi bi-person-fill"></i>
        </div>
        <h4><?= htmlspecialchars($user_name) ?></h4>
        <span class="badge bg-primary text-white mb-3"><?= ucfirst($user_role) ?></span>

        <!-- Stats -->
        <div class="stats">
          <div>
            <h5><?= $appointment_count ?></h5>
            <small>Appointments</small>
          </div>
          <div>
            <h5><?= $order_count ?></h5>
            <small>Orders</small>
          </div>
          <div>
            <h5><?= $package_count ?></h5>
            <small>Packages</small>
          </div>
          <div>
            <h5><?= $coupon_count ?></h5>
            <small>Coupons</small>
          </div>
        </div>

        <!-- Buttons -->
        <a href="appointments.php" class="btn btn-gradient btn-lg"><i class="bi bi-calendar-plus me-1"></i> Book Appointment</a>
        <a href="shop.php" class="btn btn-outline-primary btn-lg"><i class="bi bi-bag me-1"></i> Shop Now</a>
        <a href="logout.php" class="btn btn-danger btn-lg mt-2"><i class="bi bi-box-arrow-right me-1"></i> Logout</a>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/partials/footer.php'; ?>
