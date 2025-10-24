<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/csrf.php';
// Fetch settings to use dynamic currency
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

if (!is_logged_in()) {
    header('Location: login.php');
    exit;
}

// Fetch services and packages
$services = $pdo->query("SELECT id, name, price FROM services ORDER BY name")->fetchAll();
$packages = $pdo->query("SELECT id, name, price FROM packages ORDER BY name")->fetchAll();

$type = $_GET['type'] ?? 'service';
$item_id = (int)($_GET['item_id'] ?? 0);
$error = $success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $type = $_POST['type'] ?? 'service';
    $item_id = (int)($_POST['item_id'] ?? 0);
    $date = $_POST['date'] ?? '';
    $time = $_POST['time'] ?? '';

    if (!$type || !$item_id || !$date || !$time) {
        $error = "Please fill all fields.";
    } else {
        // Convert to DateTime for validation
        $bookingTime = DateTime::createFromFormat('H:i', $time);
        $open = DateTime::createFromFormat('H:i', '10:00');
        $close = DateTime::createFromFormat('H:i', '22:00');

        if ($bookingTime < $open || $bookingTime > $close) {
            $error = "Appointments are only available between 10:00 AM and 10:00 PM.";
        } else {
            // Check if user already has 2 active appointments
            $stmt = $pdo->prepare("
                SELECT COUNT(*) 
                FROM appointments 
                WHERE user_id = ? 
                  AND status IN ('pending','confirmed')
            ");
            $stmt->execute([$_SESSION['user_id']]);
            $activeCount = $stmt->fetchColumn();

            if ($activeCount >= 2) {
                $error = "You can only have 2 active appointments at a time.";
            } else {
                // Check if time slot already has 3 bookings
                $stmt = $pdo->prepare("
                    SELECT COUNT(*) 
                    FROM appointments 
                    WHERE date = ? AND time = ? 
                      AND status IN ('pending','confirmed')
                ");
                $stmt->execute([$date, $time]);
                $slotTaken = $stmt->fetchColumn();

                if ($slotTaken >= 3) {
                    $error = "This time slot already has 3 bookings. Please choose another.";
                } else {
                    // Insert the appointment
                    if ($type === 'service') {
                        $stmt = $pdo->prepare("
                            INSERT INTO appointments(user_id, service_id, package_id, date, time, status, item_type)
                            VALUES (?, ?, NULL, ?, ?, 'pending', 'service')
                        ");
                        $stmt->execute([$_SESSION['user_id'], $item_id, $date, $time]);
                    } elseif ($type === 'package') {
                        $stmt = $pdo->prepare("
                            INSERT INTO appointments(user_id, service_id, package_id, date, time, status, item_type)
                            VALUES (?, NULL, ?, ?, ?, 'pending', 'package')
                        ");
                        $stmt->execute([$_SESSION['user_id'], $item_id, $date, $time]);
                    }

                    $success = "Appointment requested! We'll confirm shortly.";
                }
            }
        }
    }
}

// Fetch appointments for this user only
$stmt = $pdo->prepare("
    SELECT a.id, a.date, a.time, a.status, a.item_type,
           s.name AS service_name,
           p.name AS package_name
    FROM appointments a
    LEFT JOIN services s ON a.service_id = s.id
    LEFT JOIN packages p ON a.package_id = p.id
    WHERE a.user_id = ?
    ORDER BY a.date, a.time
");
$stmt->execute([$_SESSION['user_id']]);
$appointments = $stmt->fetchAll();

include __DIR__ . '/partials/header.php';
?>

<div class="row">
  <div class="col-md-8">
    <div class="card shadow-sm">
      <div class="card-body">
        <h3 class="mb-3">Book an Appointment</h3>

        <?php if ($error): ?>
          <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
          <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <form method="post">
          <?php csrf_field(); ?>
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Type</label>
              <select name="type" class="form-select" required onchange="this.form.submit()">
                <option value="service" <?= $type === 'service' ? 'selected' : '' ?>>Service</option>
                <option value="package" <?= $type === 'package' ? 'selected' : '' ?>>Package</option>
              </select>
            </div>

            <div class="col-md-6">
              <label class="form-label"><?= ucfirst($type) ?></label>
              <select name="item_id" class="form-select" required>
                <option value="">Select <?= $type ?></option>
                <?php
                $items = ($type === 'service') ? $services : $packages;
                foreach ($items as $i):
                ?>
                  <option value="<?= $i['id'] ?>" <?= $item_id === (int)$i['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($i['name']) ?> - <?= htmlspecialchars($currency) ?> <?= number_format($i['price'], 2) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="col-md-3">
              <label class="form-label">Date</label>
              <input type="date" name="date" class="form-control" required value="<?= htmlspecialchars($_POST['date'] ?? '') ?>">
            </div>

            <div class="col-md-3">
              <label class="form-label">Time (10:00 - 22:00)</label>
              <input type="time" name="time" class="form-control" required min="10:00" max="22:00" value="<?= htmlspecialchars($_POST['time'] ?? '') ?>">
            </div>
          </div>

          <button class="btn btn-primary mt-3">Request Booking</button>
        </form>
      </div>
    </div>

    <!-- Appointment List -->
    <div class="card shadow-sm mt-4">
      <div class="card-body">
        <h4 class="mb-3">My Appointments</h4>
        <?php if (empty($appointments)): ?>
          <p class="text-muted">No appointments yet.</p>
        <?php else: ?>
          <table class="table table-striped">
            <thead>
              <tr>
                <th>Date</th>
                <th>Time</th>
                <th>Type</th>
                <th>Item</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($appointments as $app): ?>
                <tr>
                  <td><?= htmlspecialchars($app['date']) ?></td>
                  <td><?= htmlspecialchars(date("h:i A", strtotime($app['time']))) ?></td>
                  <td><?= ucfirst($app['item_type']) ?></td>
                  <td>
                    <?php if ($app['item_type'] === 'service'): ?>
                      <?= htmlspecialchars($app['service_name']) ?>
                    <?php else: ?>
                      <?= htmlspecialchars($app['package_name']) ?>
                    <?php endif; ?>
                  </td>
                  <td><?= ucfirst($app['status']) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="col-md-4">
    <div class="card shadow-sm">
      <div class="card-body">
        <h5>Why book with us?</h5>
        <ul class="small text-muted mb-0">
          <li>Certified stylists & hygienic studio</li>
          <li>Free rescheduling up to 24 hours</li>
          <li>Earn loyalty points on every visit</li>
        </ul>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/partials/footer.php'; ?>
