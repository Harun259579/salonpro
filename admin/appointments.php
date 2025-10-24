<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';

/**
 * Optional one-time migrations if not present:
 *   ALTER TABLE appointments ADD COLUMN amount DECIMAL(10,2) NULL AFTER status;
 *   ALTER TABLE appointments ADD COLUMN order_id INT NULL AFTER amount;
 */

// ---------------- Helpers ----------------
$error = null;

function e($v){ return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8'); }
function fetchOne(PDO $pdo, string $sql, array $params = []): ?array {
    $st = $pdo->prepare($sql); $st->execute($params);
    $r = $st->fetch(PDO::FETCH_ASSOC);
    return $r !== false ? $r : null;
}
function fetchVal(PDO $pdo, string $sql, array $params = []) {
    $st = $pdo->prepare($sql); $st->execute($params);
    return $st->fetchColumn();
}
function servicePrice(PDO $pdo, ?int $id): ?float {
    if (!$id) return null;
    $v = fetchVal($pdo, "SELECT price FROM services WHERE id=?", [$id]);
    return $v !== false ? (float)$v : null;
}
function packagePrice(PDO $pdo, ?int $id): ?float {
    if (!$id) return null;
    $v = fetchVal($pdo, "SELECT price FROM packages WHERE id=?", [$id]);
    return $v !== false ? (float)$v : null;
}

/**
 * Create or reuse a single “Walk-in Customer” so user_id is never NULL.
 * Schema-aware: inserts only columns that exist (e.g., name, email, created_at).
 */
function getOrMakeWalkInUserId(PDO $pdo): int {
    // Discover columns in users table
    $cols = [];
    foreach ($pdo->query("SHOW COLUMNS FROM users") as $c) {
        $cols[strtolower($c['Field'])] = true;
    }
    $hasEmail     = isset($cols['email']);
    $hasName      = isset($cols['name']);
    $hasCreatedAt = isset($cols['created_at']);

    // Reuse if exists
    if ($hasEmail) {
        $found = fetchVal($pdo, "SELECT id FROM users WHERE email = ? LIMIT 1", ['walkin@local']);
        if ($found) return (int)$found;
    }
    if ($hasName) {
        $found = fetchVal($pdo, "SELECT id FROM users WHERE name = ? LIMIT 1", ['Walk-in Customer']);
        if ($found) return (int)$found;
    }

    // Build INSERT with available columns only (no password)
    $insertCols = [];
    $placeholders = [];
    $values = [];

    if ($hasName) {
        $insertCols[]   = 'name';
        $placeholders[] = '?';
        $values[]       = 'Walk-in Customer';
    }
    if ($hasEmail) {
        $insertCols[]   = 'email';
        $placeholders[] = '?';
        $values[]       = 'walkin@local';
    }
    if ($hasCreatedAt) {
        $insertCols[]   = 'created_at';
        $placeholders[] = 'NOW()';
    }

    if (empty($insertCols)) {
        // Safety net: we need at least 1 insertable column
        throw new RuntimeException("Cannot create Walk-in user: no compatible columns in `users` table.");
    }

    $sql = "INSERT INTO users (" . implode(',', $insertCols) . ") VALUES (" . implode(',', $placeholders) . ")";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($values);
    return (int)$pdo->lastInsertId();
}

/**
 * Ensure an order exists for a DONE appointment, and link it via appointments.order_id.
 * - Fills appointments.amount if missing (from service/package price)
 * - Uses appointment date+time for orders.created_at
 * - Returns order_id
 */
function ensureOrderForDoneAppointment(PDO $pdo, array $app): ?int {
    if (!empty($app['order_id'])) return (int)$app['order_id'];

    // 1) Amount: prefer stored; else derive and persist
    $amount = isset($app['amount']) ? (float)$app['amount'] : 0.0;
    if ($amount <= 0) {
        if (($app['item_type'] ?? '') === 'service' && !empty($app['service_id'])) {
            $p = servicePrice($pdo, (int)$app['service_id']);
            if ($p !== null) $amount = (float)$p;
        } elseif (($app['item_type'] ?? '') === 'package' && !empty($app['package_id'])) {
            $p = packagePrice($pdo, (int)$app['package_id']);
            if ($p !== null) $amount = (float)$p;
        }
        $pdo->prepare("UPDATE appointments SET amount=? WHERE id=?")->execute([$amount, (int)$app['id']]);
    }

    // 2) user_id: ensure value (walk-in if empty)
    $userId = !empty($app['user_id']) ? (int)$app['user_id'] : getOrMakeWalkInUserId($pdo);

    // 3) Use appointment date+time for orders.created_at (aligns with reporting)
    $apptDT = trim(($app['date'] ?? '') . ' ' . ($app['time'] ?? ''));
    if (!$apptDT || strlen($apptDT) < 8) $apptDT = date('Y-m-d H:i:s');

    // 4) Insert order
    $ins = $pdo->prepare("INSERT INTO orders (user_id, total_amount, created_at) VALUES (?,?,?)");
    $ins->execute([$userId, $amount, $apptDT]);
    $orderId = (int)$pdo->lastInsertId();

    // 5) Link back
    $pdo->prepare("UPDATE appointments SET order_id=? WHERE id=?")->execute([$orderId, (int)$app['id']]);

    return $orderId;
}

// ---------------- Actions ----------------

// Confirm
if (isset($_GET['confirm'])) {
    $id = (int)$_GET['confirm'];
    $pdo->prepare("UPDATE appointments SET status='confirmed' WHERE id=?")->execute([$id]);
    header('Location: appointments.php'); exit;
}

// Mark as Done (also ensures order)
if (isset($_GET['done'])) {
    $id = (int)$_GET['done'];
    $pdo->prepare("UPDATE appointments SET status='done' WHERE id=?")->execute([$id]);
    $app = fetchOne($pdo, "SELECT * FROM appointments WHERE id=?", [$id]);
    if ($app) ensureOrderForDoneAppointment($pdo, $app);
    header('Location: appointments.php'); exit;
}

// Delete
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $pdo->prepare("DELETE FROM appointments WHERE id=?")->execute([$id]);
    header('Location: appointments.php'); exit;
}

// Edit (from modal)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_id'])) {
    $id     = (int)$_POST['edit_id'];
    $date   = $_POST['edit_date'] ?? '';
    $time   = $_POST['edit_time'] ?? '';
    $status = $_POST['edit_status'] ?? '';
    $amount = ($_POST['edit_amount'] ?? '') !== '' ? (float)$_POST['edit_amount'] : null;

    if ($date && $time && in_array($status, ['pending','confirmed','done'], true)) {
        $pdo->prepare("UPDATE appointments SET date=?, time=?, status=?, amount=? WHERE id=?")
            ->execute([$date, $time, $status, $amount, $id]);

        if ($status === 'done') {
            $app = fetchOne($pdo, "SELECT * FROM appointments WHERE id=?", [$id]);
            if ($app) ensureOrderForDoneAppointment($pdo, $app);
        }
        header('Location: appointments.php'); exit;
    } else {
        $error = "Please fill in all fields correctly.";
    }
}

// Create (manual/walk-in)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_appointment'])) {
    // If no user selected, use Walk-in Customer so appointments.user_id never NULL
    try {
        $fallbackUserId = getOrMakeWalkInUserId($pdo);
    } catch (Throwable $t) {
        $fallbackUserId = 0; // last resort (shouldn't happen if users has name column)
    }

    $user_id    = ($_POST['new_user_id'] ?? '') !== '' ? (int)$_POST['new_user_id'] : $fallbackUserId;
    $item_type  = $_POST['new_item_type'] ?? '';
    $service_id = ($_POST['new_service_id'] ?? '') !== '' ? (int)$_POST['new_service_id'] : null;
    $package_id = ($_POST['new_package_id'] ?? '') !== '' ? (int)$_POST['new_package_id'] : null;
    $date       = $_POST['new_date'] ?? '';
    $time       = $_POST['new_time'] ?? '';
    $status     = $_POST['new_status'] ?? 'pending';
    $amount     = ($_POST['new_amount'] ?? '') !== '' ? (float)$_POST['new_amount'] : null;

    $validType = in_array($item_type, ['service','package'], true);
    $hasPicker = ($item_type === 'service' && $service_id) || ($item_type === 'package' && $package_id);

    if (!$validType || !$hasPicker || !$date || !$time || !in_array($status, ['pending','confirmed','done'], true)) {
        $error = "Please fill out all required fields correctly for the new appointment.";
    } else {
        if ($amount === null || $amount <= 0) {
            $amount = $item_type === 'service' ? (servicePrice($pdo, $service_id) ?? 0.0)
                                               : (packagePrice($pdo, $package_id) ?? 0.0);
        }

        $pdo->prepare("
            INSERT INTO appointments (user_id, service_id, package_id, date, time, status, amount, item_type, created_at)
            VALUES (?,?,?,?,?,?,?,?,NOW())
        ")->execute([
            $user_id,
            $item_type === 'service' ? $service_id : null,
            $item_type === 'package' ? $package_id : null,
            $date,
            $time,
            $status,
            $amount,
            $item_type
        ]);

        $newId = (int)$pdo->lastInsertId();

        if ($status === 'done') {
            $app = fetchOne($pdo, "SELECT * FROM appointments WHERE id=?", [$newId]);
            if ($app) ensureOrderForDoneAppointment($pdo, $app);
        }
        header('Location: appointments.php'); exit;
    }
}

include __DIR__ . '/partials_top.php';

// Preload lists for Add modal
$users    = $pdo->query("SELECT id, name FROM users ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
$services = $pdo->query("SELECT id, name, price FROM services ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
$packages = $pdo->query("SELECT id, name, price FROM packages ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);

// Fetch all appointments
$apps = $pdo->query("
    SELECT 
        a.id, 
        a.user_id,
        u.name AS customer, 
        a.service_id,
        a.package_id,
        a.date, 
        a.time, 
        a.status, 
        a.item_type,
        a.amount,
        a.order_id,
        s.name  AS service_name,
        s.price AS service_price,
        p.name  AS package_name,
        p.price AS package_price
    FROM appointments a
    LEFT JOIN users    u ON u.id = a.user_id
    LEFT JOIN services s ON s.id = a.service_id
    LEFT JOIN packages p ON p.id = a.package_id
    ORDER BY a.date DESC, a.time DESC
")->fetchAll(PDO::FETCH_ASSOC);

// ---- Walk-in user summary (dynamic) ----
try {
    $walkinId = getOrMakeWalkInUserId($pdo);
} catch (Throwable $e) {
    // Fallback: try to find by name if helper failed
    $walkinId = (int)(fetchVal($pdo, "SELECT id FROM users WHERE name = ? LIMIT 1", ['Walk-in Customer']) ?: 0);
}
$walkin = [
    'user_id'            => $walkinId,
    'name'               => $walkinId ? (fetchVal($pdo, "SELECT name FROM users WHERE id = ?", [$walkinId]) ?: 'Walk-in Customer') : 'Walk-in Customer',
    'appointments_total' => 0,
    'pending'            => 0,
    'confirmed'          => 0,
    'done'               => 0,
    'revenue'            => 0.0,
    'recent'             => [],
];
if ($walkinId) {
    $walkin['appointments_total'] = (int)fetchVal($pdo, "SELECT COUNT(*) FROM appointments WHERE user_id = ?", [$walkinId]);
    $walkin['pending']   = (int)fetchVal($pdo, "SELECT COUNT(*) FROM appointments WHERE user_id = ? AND status = 'pending'",   [$walkinId]);
    $walkin['confirmed'] = (int)fetchVal($pdo, "SELECT COUNT(*) FROM appointments WHERE user_id = ? AND status = 'confirmed'", [$walkinId]);
    $walkin['done']      = (int)fetchVal($pdo, "SELECT COUNT(*) FROM appointments WHERE user_id = ? AND status = 'done'",      [$walkinId]);

    // Revenue from orders tied to the Walk-in user (aligns with your reports)
    $walkin['revenue'] = (float)(fetchVal($pdo, "SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE user_id = ?", [$walkinId]) ?: 0);

    // Recent walk-in appointments (latest 8)
    $st = $pdo->prepare("
        SELECT a.id, a.date, a.time, a.status, a.item_type, a.amount, a.order_id,
               COALESCE(s.name, p.name) AS item_name
        FROM appointments a
        LEFT JOIN services s ON s.id = a.service_id
        LEFT JOIN packages p ON p.id = a.package_id
        WHERE a.user_id = ?
        ORDER BY a.date DESC, a.time DESC
        LIMIT 8
    ");
    $st->execute([$walkinId]);
    $walkin['recent'] = $st->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!-- Header -->
<div class="bg-light-primary text-black p-4 rounded mb-4 shadow-sm d-flex justify-content-between align-items-center">
  <div>
    <h2 class="mb-0">Manage Appointments</h2>
    <small class="text-black-50">Review, add, edit, confirm or delete appointments (supports walk-ins)</small>
  </div>
  <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal">
    <i class="bi bi-plus-lg me-1"></i> Add Appointment
  </button>
</div>

<?php if (!empty($error)): ?>
  <div class="alert alert-danger"><?= e($error) ?></div>
<?php endif; ?>

<!-- Table -->
<div class="card shadow-sm">
  <div class="card-body p-3">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
          <tr>
            <th>#</th>
            <th>User</th>
            <th>Type</th>
            <th>Service/Package</th>
            <th>Date</th>
            <th>Time</th>
            <th>Status</th>
            <th>Amount</th>
            <th>Order#</th>
            <th class="text-center">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($apps as $a): 
            $isService = ($a['item_type']==='service');
            $titleName = $isService ? ($a['service_name'] ?? 'Missing service') : ($a['package_name'] ?? 'Missing package');
            $rowAmount = $a['amount'] !== null ? (float)$a['amount'] : ($isService ? (float)$a['service_price'] : (float)$a['package_price']);
          ?>
          <tr class="align-middle">
            <td><?= (int)$a['id'] ?></td>
            <td><?= e($a['customer'] ?: 'Walk-in') ?></td>
            <td><?= e(ucfirst($a['item_type'])) ?></td>
            <td><?= e($titleName) ?></td>
            <td><?= e($a['date']) ?></td>
            <td><?= e(date("h:i A", strtotime($a['time']))) ?></td>
            <td>
              <?php 
              switch($a['status']) {
                  case 'pending':   echo '<span class="badge bg-secondary">Pending</span>'; break;
                  case 'confirmed': echo '<span class="badge bg-info">Confirmed</span>';    break;
                  case 'done':      echo '<span class="badge bg-success">Done</span>';       break;
                  default:          echo '<span class="badge bg-dark">Unknown</span>';
              }
              ?>
            </td>
            <td><?= number_format((float)$rowAmount, 2) ?></td>
            <td><?= $a['order_id'] ? (int)$a['order_id'] : '—' ?></td>
            <td class="text-center" style="min-width: 190px;">
              <div class="btn-group btn-group-sm" role="group" aria-label="Actions">
                <?php if($a['status'] === 'pending'): ?>
                  <a href="?confirm=<?= (int)$a['id'] ?>" class="btn btn-success" title="Confirm Appointment">
                    <i class="bi bi-check2-circle"></i>
                  </a>
                <?php elseif($a['status'] === 'confirmed'): ?>
                  <a href="?done=<?= (int)$a['id'] ?>" class="btn btn-primary" title="Mark as Done">
                    <i class="bi bi-calendar-check"></i>
                  </a>
                <?php else: ?>
                  <button type="button" class="btn btn-outline-secondary" disabled title="Completed">
                    <i class="bi bi-check-lg"></i>
                  </button>
                <?php endif; ?>
                <button 
                  type="button" 
                  class="btn btn-warning edit-btn" 
                  data-id="<?= (int)$a['id'] ?>"
                  data-date="<?= e($a['date']) ?>"
                  data-time="<?= e($a['time']) ?>"
                  data-status="<?= e($a['status']) ?>"
                  data-amount="<?= e($a['amount']) ?>"
                  title="Edit Appointment"
                >
                  <i class="bi bi-pencil-square"></i>
                </button>
                <a href="?delete=<?= (int)$a['id'] ?>" onclick="return confirm('Are you sure you want to delete this appointment?');" class="btn btn-danger" title="Delete Appointment">
                  <i class="bi bi-trash"></i>
                </a>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Walk-in Summary Card -->
<div class="card shadow-sm mt-4">
  <div class="card-header bg-white d-flex justify-content-between align-items-center">
    <div>
      <h5 class="mb-0">Walk-in Summary</h5>
      <small class="text-muted">
        User: <?= e($walkin['name']) ?><?= $walkin['user_id'] ? ' (ID: '.(int)$walkin['user_id'].')' : '' ?>
      </small>
    </div>
  </div>
  <div class="card-body">
    <div class="row g-3 mb-3">
      <div class="col-6 col-md-3">
        <div class="p-3 rounded bg-light border">
          <div class="text-muted small">Total Appointments</div>
          <div class="fs-4 fw-bold"><?= (int)$walkin['appointments_total'] ?></div>
        </div>
      </div>
      <div class="col-6 col-md-3">
        <div class="p-3 rounded bg-light border">
          <div class="text-muted small">Pending</div>
          <div class="fs-4 fw-bold"><?= (int)$walkin['pending'] ?></div>
        </div>
      </div>
      <div class="col-6 col-md-3">
        <div class="p-3 rounded bg-light border">
          <div class="text-muted small">Confirmed</div>
          <div class="fs-4 fw-bold"><?= (int)$walkin['confirmed'] ?></div>
        </div>
      </div>
      <div class="col-6 col-md-3">
        <div class="p-3 rounded bg-light border">
          <div class="text-muted small">Done</div>
          <div class="fs-4 fw-bold"><?= (int)$walkin['done'] ?></div>
        </div>
      </div>
    </div>

    <div class="p-3 rounded bg-light border mb-4">
      <div class="d-flex justify-content-between align-items-center">
        <div class="text-muted small">Total Revenue (Walk-in)</div>
        <div class="fs-4 fw-bold"><?= number_format((float)$walkin['revenue'], 2) ?></div>
      </div>
    </div>

    <h6 class="mb-3">Recent Walk-in Appointments</h6>
    <div class="table-responsive">
      <table class="table table-sm table-hover align-middle mb-0">
        <thead class="table-light">
          <tr>
            <th>#</th>
            <th>Date</th>
            <th>Time</th>
            <th>Status</th>
            <th>Type</th>
            <th>Service/Package</th>
            <th class="text-end">Amount</th>
            <th>Order#</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!empty($walkin['recent'])): ?>
            <?php foreach ($walkin['recent'] as $w): ?>
              <tr>
                <td><?= (int)$w['id'] ?></td>
                <td><?= e($w['date']) ?></td>
                <td><?= e(date("h:i A", strtotime($w['time']))) ?></td>
                <td>
                  <?php 
                    $st = $w['status'];
                    $badge = 'bg-secondary';
                    if ($st === 'confirmed') $badge = 'bg-info';
                    elseif ($st === 'done')  $badge = 'bg-success';
                    echo '<span class="badge '.$badge.'">'.e(ucfirst($st)).'</span>';
                  ?>
                </td>
                <td><?= e(ucfirst($w['item_type'])) ?></td>
                <td><?= e($w['item_name'] ?? '—') ?></td>
                <td class="text-end"><?= number_format((float)($w['amount'] ?? 0), 2) ?></td>
                <td><?= $w['order_id'] ? (int)$w['order_id'] : '—' ?></td>
              </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr>
              <td colspan="8" class="text-center text-muted py-3">No walk-in appointments yet.</td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Add Modal -->
<div class="modal fade" id="addModal" tabindex="-1" aria-labelledby="addModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form method="post" class="modal-content needs-validation" novalidate>
      <input type="hidden" name="create_appointment" value="1">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title" id="addModalLabel"><i class="bi bi-plus-lg me-2"></i>Add Appointment</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">

        <div class="mb-3">
          <label class="form-label">User (optional)</label>
          <select name="new_user_id" class="form-select">
            <option value="">Walk-in (no user)</option>
            <?php foreach($users as $u): ?>
              <option value="<?= (int)$u['id'] ?>"><?= e($u['name']) ?> (ID: <?= (int)$u['id'] ?>)</option>
            <?php endforeach; ?>
          </select>
          <div class="form-text">Leave empty for walk-in clients.</div>
        </div>

        <div class="mb-3">
          <label class="form-label">Type</label>
          <select name="new_item_type" id="new_item_type" class="form-select" required>
            <option value="service">Service</option>
            <option value="package">Package</option>
          </select>
          <div class="invalid-feedback">Please choose Service or Package.</div>
        </div>

        <div class="mb-3" id="servicePicker">
          <label class="form-label">Service</label>
          <select name="new_service_id" id="new_service_id" class="form-select">
            <option value="">Select service</option>
            <?php foreach($services as $s): ?>
              <option value="<?= (int)$s['id'] ?>" data-price="<?= e($s['price']) ?>"><?= e($s['name']) ?> — <?= number_format((float)$s['price'],2) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="mb-3 d-none" id="packagePicker">
          <label class="form-label">Package</label>
          <select name="new_package_id" id="new_package_id" class="form-select">
            <option value="">Select package</option>
            <?php foreach($packages as $p): ?>
              <option value="<?= (int)$p['id'] ?>" data-price="<?= e($p['price']) ?>"><?= e($p['name']) ?> — <?= number_format((float)$p['price'],2) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="row">
          <div class="mb-3 col-sm-6">
            <label class="form-label">Date</label>
            <input type="date" name="new_date" class="form-control" required>
            <div class="invalid-feedback">Please select a date.</div>
          </div>
          <div class="mb-3 col-sm-6">
            <label class="form-label">Time</label>
            <input type="time" name="new_time" class="form-control" required>
            <div class="invalid-feedback">Please select a time.</div>
          </div>
        </div>

        <div class="mb-3">
          <label class="form-label">Status</label>
          <select name="new_status" class="form-select" required>
            <option value="pending" selected>Pending</option>
            <option value="confirmed">Confirmed</option>
            <option value="done">Done</option>
          </select>
        </div>

        <div class="mb-3">
          <label class="form-label">Amount (optional)</label>
          <input type="number" step="0.01" min="0" name="new_amount" id="new_amount" class="form-control" placeholder="Auto from service/package if left blank">
        </div>

      </div>
      <div class="modal-footer">
        <button type="submit" class="btn btn-primary fw-bold">Create Appointment</button>
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
      </div>
    </form>
  </div>
</div>

<!-- Edit Modal -->
<div class="modal fade" id="editModal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form method="post" class="modal-content needs-validation" novalidate>
      <div class="modal-header bg-warning text-dark">
        <h5 class="modal-title" id="editModalLabel"><i class="bi bi-pencil-square me-2"></i>Edit Appointment</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
          <input type="hidden" name="edit_id" id="edit_id" value="">
          <div class="mb-3">
              <label for="edit_date" class="form-label">Date</label>
              <input type="date" id="edit_date" name="edit_date" class="form-control" required>
              <div class="invalid-feedback">Please select a valid date.</div>
          </div>
          <div class="mb-3">
              <label for="edit_time" class="form-label">Time</label>
              <input type="time" id="edit_time" name="edit_time" class="form-control" required>
              <div class="invalid-feedback">Please select a valid time.</div>
          </div>
          <div class="mb-3">
              <label for="edit_status" class="form-label">Status</label>
              <select id="edit_status" name="edit_status" class="form-select" required>
                  <option value="pending">Pending</option>
                  <option value="confirmed">Confirmed</option>
                  <option value="done">Done</option>
              </select>
              <div class="invalid-feedback">Please select a status.</div>
          </div>
          <div class="mb-3">
              <label for="edit_amount" class="form-label">Amount (optional)</label>
              <input type="number" step="0.01" min="0" id="edit_amount" name="edit_amount" class="form-control" placeholder="Leave blank to auto-use service/package price">
          </div>
      </div>
      <div class="modal-footer">
        <button type="submit" class="btn btn-warning fw-bold">Update Appointment</button>
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
      </div>
    </form>
  </div>
</div>

<script>
// Bootstrap 5 form validation
(() => {
  'use strict';
  const forms = document.querySelectorAll('.needs-validation');
  Array.from(forms).forEach(form => {
    form.addEventListener('submit', event => {
      if (!form.checkValidity()) { event.preventDefault(); event.stopPropagation(); }
      form.classList.add('was-validated');
    }, false);
  });
})();

document.addEventListener('DOMContentLoaded', function() {
    // Edit modal setup
    const editButtons = document.querySelectorAll('.edit-btn');
    const editModal = new bootstrap.Modal(document.getElementById('editModal'));
    editButtons.forEach(button => {
        button.addEventListener('click', () => {
            document.getElementById('edit_id').value     = button.getAttribute('data-id');
            document.getElementById('edit_date').value   = button.getAttribute('data-date');
            document.getElementById('edit_time').value   = button.getAttribute('data-time');
            document.getElementById('edit_status').value = button.getAttribute('data-status');
            document.getElementById('edit_amount').value = button.getAttribute('data-amount') || '';
            editModal.show();
        });
    });

    // Add modal: toggle service/package pickers + auto-fill amount
    const typeSel  = document.getElementById('new_item_type');
    const svcPick  = document.getElementById('servicePicker');
    const pkgPick  = document.getElementById('packagePicker');
    const svcSel   = document.getElementById('new_service_id');
    const pkgSel   = document.getElementById('new_package_id');
    const amtInput = document.getElementById('new_amount');

    function refreshPickers() {
        const t = typeSel.value;
        if (t === 'package') {
            svcPick.classList.add('d-none');
            pkgPick.classList.remove('d-none');
            amtInput.value = pkgSel.selectedOptions[0]?.getAttribute('data-price') || '';
        } else {
            pkgPick.classList.add('d-none');
            svcPick.classList.remove('d-none');
            amtInput.value = svcSel.selectedOptions[0]?.getAttribute('data-price') || '';
        }
    }
    typeSel.addEventListener('change', refreshPickers);
    svcSel?.addEventListener('change', () => { amtInput.value = svcSel.selectedOptions[0]?.getAttribute('data-price') || ''; });
    pkgSel?.addEventListener('change', () => { amtInput.value = pkgSel.selectedOptions[0]?.getAttribute('data-price') || ''; });
    refreshPickers();
});
</script>

<?php include __DIR__ . '/partials_bottom.php'; ?>
