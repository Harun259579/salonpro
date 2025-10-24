<?php
/**
 * admin/reports.php — PHP 8.1+ safe, dynamic period charts
 * - Daily, weekly, monthly charts (toggleable in UI)
 * - Metric switcher: Orders/Appts counts + 4 revenue modes (Orders / Services / Packages / Total)
 * - Shows 2 new KPIs: Done Appointments Amount, Orders Amount (date-range aware)
 * - Currency & colors pulled from settings; prepared statements; robust date handling; null-safe escaping
 */

include __DIR__ . '/partials_top.php'; // brings $pdo + auth

// ---------- Helpers ----------
if (!function_exists('e')) {
    /** Safe escape that tolerates nulls */
    function e($v): string {
        return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
    }
}
if (!function_exists('valid_ymd')) {
    /** Validate YYYY-MM-DD using DateTime */
    function valid_ymd(string $s): bool {
        $dt = DateTime::createFromFormat('Y-m-d', $s);
        return $dt && $dt->format('Y-m-d') === $s;
    }
}
if (!function_exists('hexToRgba')) {
    /** Convert #rrggbb (or #rgb) to rgba(r,g,b,alpha) */
    function hexToRgba(string $hex, float $alpha = 1.0): string {
        $hex = ltrim($hex, '#');
        if (strlen($hex) === 3) {
            $r = hexdec(str_repeat(substr($hex,0,1),2));
            $g = hexdec(str_repeat(substr($hex,1,1),2));
            $b = hexdec(str_repeat(substr($hex,2,1),2));
        } else {
            $r = hexdec(substr($hex,0,2));
            $g = hexdec(substr($hex,2,2));
            $b = hexdec(substr($hex,4,2));
        }
        $alpha = max(0, min(1, $alpha));
        return "rgba($r,$g,$b,$alpha)";
    }
}

// ---------- Site settings (currency + color) ----------
$SITE_SETTINGS = [];
try {
    $stmtS = $pdo->query("SELECT `key`, `value` FROM settings");
    while ($row = $stmtS->fetch(PDO::FETCH_ASSOC)) {
        $SITE_SETTINGS[$row['key']] = $row['value'];
    }
} catch (Throwable $t) {
    // ignore and keep defaults
}
$currency     = $SITE_SETTINGS['currency']      ?? 'BDT';
$primaryColor = $SITE_SETTINGS['primary_color'] ?? '#0d6efd';
$borderColor  = hexToRgba($primaryColor, 0.95);
$fillColor    = hexToRgba($primaryColor, 0.18);

// ---------- Date range (default: last 6 months) ----------
$startDate = $_GET['start_date'] ?? date('Y-m-d', strtotime('-6 months'));
$endDate   = $_GET['end_date']   ?? date('Y-m-d');

if (!valid_ymd($startDate)) $startDate = date('Y-m-d', strtotime('-6 months'));
if (!valid_ymd($endDate))   $endDate   = date('Y-m-d');
if ($startDate > $endDate)  [$startDate, $endDate] = [$endDate, $startDate];

// Build half-open datetime bounds [start, end) for orders (created_at)
$startDT = $startDate . ' 00:00:00';
$endDT   = date('Y-m-d', strtotime($endDate . ' +1 day')) . ' 00:00:00';

// ---------- Topline stats ----------
$stats = [
    'users'        => 0,
    'orders'       => 0,
    'appointments' => 0,
    'revenue'      => 0.0, // orders revenue in range (for the big card)
];

// Users — all-time
$stats['users'] = (int)($pdo->query("SELECT COUNT(*) FROM users")->fetchColumn() ?: 0);

// Orders — in range
$stmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE created_at >= ? AND created_at < ?");
$stmt->execute([$startDT, $endDT]);
$stats['orders'] = (int)$stmt->fetchColumn();

// Appointments — ALL rows (your explicit request; always dynamic from DB)
$stats['appointments'] = (int)($pdo->query("SELECT COUNT(*) FROM appointments")->fetchColumn() ?: 0);

// Revenue (orders) — in range
$stmt = $pdo->prepare("SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE created_at >= ? AND created_at < ?");
$stmt->execute([$startDT, $endDT]);
$stats['revenue'] = (float)$stmt->fetchColumn();

// ---------- New: KPI sums (date-range aware) ----------
$kpis = [
    'done_appt_amount' => 0.0, // sum of appointments.amount for done appointments in range
    'orders_amount'    => (float)$stats['revenue'], // same as orders revenue in range
];

// Done Appointments Amount (range by appointment date)
$stmt = $pdo->prepare("
    SELECT COALESCE(SUM(amount),0)
    FROM appointments
    WHERE status='done' AND date BETWEEN ? AND ?
");
$stmt->execute([$startDate, $endDate]);
$kpis['done_appt_amount'] = (float)$stmt->fetchColumn();

// ---------- Aggregations: daily / weekly / monthly ----------
//
// We will build parallel series for:
//   - revenue_orders      (from orders.created_at)
//   - revenue_services    (appointments.amount where status='done' AND item_type='service')
//   - revenue_packages    (appointments.amount where status='done' AND item_type='package')
//   - revenue_total       (services + packages)
//   - orders (count from orders)
//   - appointments (count from appointments)
//

// ---------- DAILY (YYYY-MM-DD) ----------
$daily = [
    'labels'            => [],
    'orders'            => [],
    'appointments'      => [],
    'revenue_orders'    => [],
    'revenue_services'  => [],
    'revenue_packages'  => [],
    'revenue_total'     => [],
];

// Orders (count + revenue) by DATE(created_at)
$stmt = $pdo->prepare("
    SELECT DATE(created_at) AS d,
           COALESCE(SUM(total_amount),0) AS rev,
           COUNT(*) AS cnt
    FROM orders
    WHERE created_at >= ? AND created_at < ?
    GROUP BY d
    ORDER BY d ASC
");
$stmt->execute([$startDT, $endDT]);
$oDaily = [];
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
    $oDaily[$r['d']] = ['rev'=>(float)$r['rev'], 'cnt'=>(int)$r['cnt']];
}

// Appointments (count) by DATE(date)
$stmt = $pdo->prepare("
    SELECT DATE(date) AS d, COUNT(*) AS appts
    FROM appointments
    WHERE date BETWEEN ? AND ?
    GROUP BY d
    ORDER BY d ASC
");
$stmt->execute([$startDate, $endDate]);
$aDaily = [];
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
    $aDaily[$r['d']] = (int)$r['appts'];
}

// Services revenue (done, service)
$stmt = $pdo->prepare("
    SELECT DATE(date) AS d, COALESCE(SUM(amount),0) AS amt
    FROM appointments
    WHERE status='done' AND item_type='service' AND date BETWEEN ? AND ?
    GROUP BY d
    ORDER BY d ASC
");
$stmt->execute([$startDate, $endDate]);
$sDaily = [];
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
    $sDaily[$r['d']] = (float)$r['amt'];
}

// Packages revenue (done, package)
$stmt = $pdo->prepare("
    SELECT DATE(date) AS d, COALESCE(SUM(amount),0) AS amt
    FROM appointments
    WHERE status='done' AND item_type='package' AND date BETWEEN ? AND ?
    GROUP BY d
    ORDER BY d ASC
");
$stmt->execute([$startDate, $endDate]);
$pDaily = [];
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
    $pDaily[$r['d']] = (float)$r['amt'];
}

// Build continuous daily labels
$period = new DatePeriod(new DateTime($startDate), new DateInterval('P1D'), (new DateTime($endDate))->modify('+1 day'));
foreach ($period as $dt) {
    $d = $dt->format('Y-m-d');
    $daily['labels'][]            = $d;
    $daily['orders'][]            = $oDaily[$d]['cnt'] ?? 0;
    $daily['appointments'][]      = $aDaily[$d]        ?? 0;
    $daily['revenue_orders'][]    = $oDaily[$d]['rev'] ?? 0.0;
    $daily['revenue_services'][]  = $sDaily[$d]        ?? 0.0;
    $daily['revenue_packages'][]  = $pDaily[$d]        ?? 0.0;
    $daily['revenue_total'][]     = ($sDaily[$d] ?? 0.0) + ($pDaily[$d] ?? 0.0);
}

// ---------- WEEKLY (ISO YYYY-Www) ----------
$weekly = [
    'labels'            => [],
    'orders'            => [],
    'appointments'      => [],
    'revenue_orders'    => [],
    'revenue_services'  => [],
    'revenue_packages'  => [],
    'revenue_total'     => [],
];

// Orders weekly
$stmt = $pdo->prepare("
    SELECT YEARWEEK(created_at, 3) AS yw,
           CONCAT(YEAR(created_at), '-W', LPAD(WEEK(created_at,3),2,'0')) AS wk,
           COALESCE(SUM(total_amount),0) AS rev,
           COUNT(*) AS cnt
    FROM orders
    WHERE created_at >= ? AND created_at < ?
    GROUP BY yw, wk
    ORDER BY yw ASC
");
$stmt->execute([$startDT, $endDT]);
$wOrderMap = [];
$wLabels = [];
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
    $wOrderMap[$r['wk']] = ['rev'=>(float)$r['rev'], 'cnt'=>(int)$r['cnt']];
    $wLabels[] = $r['wk'];
}

// Appointments weekly (count)
$stmt = $pdo->prepare("
    SELECT YEARWEEK(date, 3) AS yw,
           CONCAT(YEAR(date), '-W', LPAD(WEEK(date,3),2,'0')) AS wk,
           COUNT(*) AS appts
    FROM appointments
    WHERE date BETWEEN ? AND ?
    GROUP BY yw, wk
    ORDER BY yw ASC
");
$stmt->execute([$startDate, $endDate]);
$wApptMap = [];
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
    $wApptMap[$r['wk']] = (int)$r['appts'];
    if (!in_array($r['wk'], $wLabels, true)) $wLabels[] = $r['wk'];
}

// Services weekly
$stmt = $pdo->prepare("
    SELECT YEARWEEK(date, 3) AS yw,
           CONCAT(YEAR(date), '-W', LPAD(WEEK(date,3),2,'0')) AS wk,
           COALESCE(SUM(amount),0) AS amt
    FROM appointments
    WHERE status='done' AND item_type='service' AND date BETWEEN ? AND ?
    GROUP BY yw, wk
    ORDER BY yw ASC
");
$stmt->execute([$startDate, $endDate]);
$wSvcMap = [];
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
    $wSvcMap[$r['wk']] = (float)$r['amt'];
    if (!in_array($r['wk'], $wLabels, true)) $wLabels[] = $r['wk'];
}

// Packages weekly
$stmt = $pdo->prepare("
    SELECT YEARWEEK(date, 3) AS yw,
           CONCAT(YEAR(date), '-W', LPAD(WEEK(date,3),2,'0')) AS wk,
           COALESCE(SUM(amount),0) AS amt
    FROM appointments
    WHERE status='done' AND item_type='package' AND date BETWEEN ? AND ?
    GROUP BY yw, wk
    ORDER BY yw ASC
");
$stmt->execute([$startDate, $endDate]);
$wPkgMap = [];
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
    $wPkgMap[$r['wk']] = (float)$r['amt'];
    if (!in_array($r['wk'], $wLabels, true)) $wLabels[] = $r['wk'];
}
sort($wLabels);

foreach ($wLabels as $wk) {
    $weekly['labels'][]            = $wk;
    $weekly['orders'][]            = $wOrderMap[$wk]['cnt'] ?? 0;
    $weekly['appointments'][]      = $wApptMap[$wk]         ?? 0;
    $weekly['revenue_orders'][]    = $wOrderMap[$wk]['rev'] ?? 0.0;
    $weekly['revenue_services'][]  = $wSvcMap[$wk]          ?? 0.0;
    $weekly['revenue_packages'][]  = $wPkgMap[$wk]          ?? 0.0;
    $weekly['revenue_total'][]     = ($wSvcMap[$wk] ?? 0.0) + ($wPkgMap[$wk] ?? 0.0);
}

// ---------- MONTHLY (YYYY-MM) ----------
$monthly = [
    'labels'            => [],
    'orders'            => [],
    'appointments'      => [],
    'revenue_orders'    => [],
    'revenue_services'  => [],
    'revenue_packages'  => [],
    'revenue_total'     => [],
];

// Orders monthly
$stmt = $pdo->prepare("
    SELECT DATE_FORMAT(created_at, '%Y-%m') AS m,
           COALESCE(SUM(total_amount),0)   AS rev,
           COUNT(*)                        AS cnt
    FROM orders
    WHERE created_at >= ? AND created_at < ?
    GROUP BY m
    ORDER BY m ASC
");
$stmt->execute([$startDT, $endDT]);
$mOrderMap = []; $mLabels = [];
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
    $mOrderMap[$r['m']] = ['rev'=>(float)$r['rev'], 'cnt'=>(int)$r['cnt']];
    $mLabels[] = $r['m'];
}

// Appointments monthly (count)
$stmt = $pdo->prepare("
    SELECT DATE_FORMAT(date, '%Y-%m') AS m, COUNT(*) AS appts
    FROM appointments
    WHERE date BETWEEN ? AND ?
    GROUP BY m
    ORDER BY m ASC
");
$stmt->execute([$startDate, $endDate]);
$mApptMap = [];
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
    $mApptMap[$r['m']] = (int)$r['appts'];
    if (!in_array($r['m'], $mLabels, true)) $mLabels[] = $r['m'];
}

// Services monthly
$stmt = $pdo->prepare("
    SELECT DATE_FORMAT(date, '%Y-%m') AS m, COALESCE(SUM(amount),0) AS amt
    FROM appointments
    WHERE status='done' AND item_type='service' AND date BETWEEN ? AND ?
    GROUP BY m
    ORDER BY m ASC
");
$stmt->execute([$startDate, $endDate]);
$mSvcMap = [];
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
    $mSvcMap[$r['m']] = (float)$r['amt'];
    if (!in_array($r['m'], $mLabels, true)) $mLabels[] = $r['m'];
}

// Packages monthly
$stmt = $pdo->prepare("
    SELECT DATE_FORMAT(date, '%Y-%m') AS m, COALESCE(SUM(amount),0) AS amt
    FROM appointments
    WHERE status='done' AND item_type='package' AND date BETWEEN ? AND ?
    GROUP BY m
    ORDER BY m ASC
");
$stmt->execute([$startDate, $endDate]);
$mPkgMap = [];
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
    $mPkgMap[$r['m']] = (float)$r['amt'];
    if (!in_array($r['m'], $mLabels, true)) $mLabels[] = $r['m'];
}
sort($mLabels);

foreach ($mLabels as $m) {
    $monthly['labels'][]            = $m;
    $monthly['orders'][]            = $mOrderMap[$m]['cnt'] ?? 0;
    $monthly['appointments'][]      = $mApptMap[$m]         ?? 0;
    $monthly['revenue_orders'][]    = $mOrderMap[$m]['rev'] ?? 0.0;
    $monthly['revenue_services'][]  = $mSvcMap[$m]          ?? 0.0;
    $monthly['revenue_packages'][]  = $mPkgMap[$m]          ?? 0.0;
    $monthly['revenue_total'][]     = ($mSvcMap[$m] ?? 0.0) + ($mPkgMap[$m] ?? 0.0);
}

// ---------- Recent appointments (service or package) ----------
$recentAppointmentsStmt = $pdo->prepare("
  SELECT a.id, a.date, a.time, a.status,
         u.name AS user_name,
         COALESCE(s.name, p.name) AS item_name
  FROM appointments a
  LEFT JOIN users u    ON a.user_id    = u.id
  LEFT JOIN services s ON a.service_id = s.id
  LEFT JOIN packages p ON a.package_id = p.id
  WHERE a.date BETWEEN ? AND ?
  ORDER BY a.date DESC, a.time DESC
  LIMIT 5
");
$recentAppointmentsStmt->execute([$startDate, $endDate]);
$recentAppointments = $recentAppointmentsStmt->fetchAll(PDO::FETCH_ASSOC);

// ---------- Bundle datasets for JS ----------
$chartPayload = [
    'currency' => $currency,
    'style'    => ['borderColor' => $borderColor, 'fillColor' => $fillColor],
    'daily'    => $daily,
    'weekly'   => $weekly,
    'monthly'  => $monthly,
    'kpis'     => [
        'done_appt_amount' => $kpis['done_appt_amount'],
        'orders_amount'    => $kpis['orders_amount'],
    ]
];
?>

<style>
  .card-stats {
    border-radius: 14px;
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    cursor: default;
    color: #fff;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
  }
  .card-stats:hover { transform: translateY(-6px); box-shadow: 0 15px 30px rgba(0,0,0,0.2); }
  .icon-circle { width: 56px; height: 56px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: 28px; background-color: rgba(255,255,255,.2); }
  .bg-users, .bg-orders, .bg-appointments, .bg-revenue { background: linear-gradient(135deg, <?= e($primaryColor) ?>, <?= e($primaryColor) ?>); }

  .table-hover tbody tr:hover { background-color: #f1f3f5; transition: background-color .2s; }
  .form-control:focus { border-color: <?= e($primaryColor) ?>; box-shadow:0 0 0 .2rem <?= e(hexToRgba($primaryColor, .25)) ?>; }
  .chart-placeholder { display:flex; justify-content:center; align-items:center; height:100%; font-style:italic; color:#adb5bd; }

  .chart-toolbar .btn-check:checked + label,
  .chart-toolbar .btn.active {
    background: <?= e($primaryColor) ?>;
    border-color: <?= e($primaryColor) ?>;
    color: #fff;
  }
</style>

<h3 class="mb-4 text-center">Reports Dashboard</h3>

<!-- Date Filter -->
<div class="row mb-4 justify-content-center">
  <div class="col-lg-6">
    <form method="get" class="row g-2 align-items-end">
      <div class="col-sm-5">
        <label for="start_date" class="form-label fw-semibold">From</label>
        <input type="date" id="start_date" name="start_date" class="form-control" value="<?= e($startDate) ?>" required>
      </div>
      <div class="col-sm-5">
        <label for="end_date" class="form-label fw-semibold">To</label>
        <input type="date" id="end_date" name="end_date" class="form-control" value="<?= e($endDate) ?>" required>
      </div>
      <div class="col-sm-2 d-grid">
        <button class="btn btn-light-primary" type="submit" title="Filter Reports"><i class="bi bi-funnel-fill me-1"></i> Filter</button>
      </div>
    </form>
  </div>
</div>

<!-- Stats Cards -->
<div class="row g-4 mb-3 justify-content-center">
  <div class="col-sm-6 col-md-3">
    <div class="card card-stats p-3 d-flex flex-row align-items-center bg-users" title="Total registered users">
      <div class="icon-circle"><i class="bi bi-people-fill"></i></div>
      <div class="ms-3">
        <div class="fs-6 fw-semibold">Users</div>
        <div class="fs-3 fw-bold"><?= (int)$stats['users'] ?></div>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-md-3">
    <div class="card card-stats p-3 d-flex flex-row align-items-center bg-orders" title="Orders in date range">
      <div class="icon-circle"><i class="bi bi-basket3-fill"></i></div>
      <div class="ms-3">
        <div class="fs-6 fw-semibold">Orders</div>
        <div class="fs-3 fw-bold"><?= (int)$stats['orders'] ?></div>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-md-3">
    <div class="card card-stats p-3 d-flex flex-row align-items-center bg-appointments" title="Appointments (all-time)">
      <div class="icon-circle"><i class="bi bi-calendar-check-fill"></i></div>
      <div class="ms-3">
        <div class="fs-6 fw-semibold">Appointments</div>
        <div class="fs-3 fw-bold"><?= (int)$stats['appointments'] ?></div>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-md-3">
    <div class="card card-stats p-3 d-flex flex-row align-items-center bg-revenue" title="Orders Revenue in selected period">
      <div class="icon-circle fw-bold fs-4"><?= e($currency) ?></div>
      <div class="ms-3">
        <div class="fs-6 fw-semibold">Orders Revenue</div>
        <div class="fs-3 fw-bold"><span id="revenueCount"><?= number_format((float)($stats['revenue'] ?? 0), 2) ?></span></div>
      </div>
    </div>
  </div>
</div>

<!-- New KPI strip -->
<div class="row g-4 mb-5 justify-content-center">
  <div class="col-sm-6 col-md-4">
    <div class="card shadow-sm">
      <div class="card-body">
        <div class="d-flex justify-content-between align-items-center">
          <div>
            <div class="text-muted small">Done Appointments Amount</div>
            <div class="fs-4 fw-bold"><?= e($currency) ?> <?= number_format((float)$kpis['done_appt_amount'], 2) ?></div>
          </div>
          <i class="bi bi-check2-circle fs-3 text-success"></i>
        </div>
        <div class="text-muted small mt-1">Within <?= e($startDate) ?> to <?= e($endDate) ?></div>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-md-4">
    <div class="card shadow-sm">
      <div class="card-body">
        <div class="d-flex justify-content-between align-items-center">
          <div>
            <div class="text-muted small">Orders Amount</div>
            <div class="fs-4 fw-bold"><?= e($currency) ?> <?= number_format((float)$kpis['orders_amount'], 2) ?></div>
          </div>
          <i class="bi bi-cash-coin fs-3 text-primary"></i>
        </div>
        <div class="text-muted small mt-1">Within <?= e($startDate) ?> to <?= e($endDate) ?></div>
      </div>
    </div>
  </div>
</div>

<!-- Chart Card: Period & Metric switches -->
<div class="card shadow-sm mb-5">
  <div class="card-header bg-white d-flex flex-wrap gap-2 justify-content-between align-items-center">
    <div>
      <h5 class="mb-0">Performance</h5>
      <small class="text-muted">From <?= e($startDate) ?> to <?= e($endDate) ?></small>
    </div>

    <div class="chart-toolbar d-flex align-items-center gap-2">
      <!-- Period toggle -->
      <div class="btn-group" role="group" aria-label="Resolution">
        <input type="radio" class="btn-check" name="res" id="resDaily" autocomplete="off" checked>
        <label class="btn btn-outline-primary" for="resDaily">Daily</label>

        <input type="radio" class="btn-check" name="res" id="resWeekly" autocomplete="off">
        <label class="btn btn-outline-primary" for="resWeekly">Weekly</label>

        <input type="radio" class="btn-check" name="res" id="resMonthly" autocomplete="off">
        <label class="btn btn-outline-primary" for="resMonthly">Monthly</label>
      </div>

      <!-- Metric select -->
      <select id="metricSelect" class="form-select form-select-sm">
        <optgroup label="Revenue">
          <option value="revenue_orders" selected>Orders Revenue (<?= e($currency) ?>)</option>
          <option value="revenue_services">Services Revenue (<?= e($currency) ?>)</option>
          <option value="revenue_packages">Packages Revenue (<?= e($currency) ?>)</option>
          <option value="revenue_total">Total Revenue (<?= e($currency) ?>)</option>
        </optgroup>
        <optgroup label="Counts">
          <option value="orders">Orders (count)</option>
          <option value="appointments">Appointments (count)</option>
        </optgroup>
      </select>
    </div>
  </div>

  <div class="card-body" style="height:360px;">
    <canvas id="mainSeriesChart"></canvas>
  </div>
</div>

<!-- Appointments Table -->
<div class="card shadow-sm">
  <div class="card-header bg-white d-flex justify-content-between align-items-center">
    <h5 class="mb-0">Recent Appointments</h5>
    <small class="text-muted">Last 5 Appointments</small>
  </div>
  <div class="card-body p-0">
    <table id="appointmentsTable" class="table table-striped table-hover mb-0">
      <thead class="table-light">
        <tr>
          <th>ID</th>
          <th>Date & Time</th>
          <th>Status</th>
          <th>User</th>
          <th>Service/Package</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!empty($recentAppointments)): ?>
          <?php foreach ($recentAppointments as $app): ?>
            <tr>
              <td><?= (int)$app['id'] ?></td>
              <td><?= e(($app['date'] ?? '') . ' ' . ($app['time'] ?? '')) ?></td>
              <td><?= e(ucfirst((string)($app['status'] ?? ''))) ?></td>
              <td><?= e($app['user_name'] ?? 'Unknown') ?></td>
              <td><?= e($app['item_name'] ?? '—') ?></td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr>
            <td colspan="5" class="text-center text-muted py-4">
              <i class="bi bi-calendar-x fs-3 d-block mb-2"></i>
              No appointments found for selected date range.
            </td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- JS Libraries -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdn.jsdelivr.net/npm/simple-datatables@latest" defer></script>
<link href="https://cdn.jsdelivr.net/npm/simple-datatables@latest/dist/style.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/countup.js@2.6.2/dist/countUp.umd.js"></script>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">

<script>
  const payload = <?= json_encode($chartPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_NUMERIC_CHECK) ?>;
  const mainCanvas = document.getElementById('mainSeriesChart');

  // Revenue counter animation (Orders revenue)
  const revenueCounter = new countUp.CountUp("revenueCount", <?= json_encode((float)($stats['revenue'] ?? 0)) ?>, {
    separator: ',', decimal: '.', duration: 1.2
  });
  if (!revenueCounter.error) revenueCounter.start();

  // Build chart
  let seriesChart = null;
  function makeDataset(data, metricKey) {
    const currency = payload.currency || '';
    const borderColor = "<?= e($borderColor) ?>";
    const backgroundColor = "<?= e($fillColor) ?>";
    const labelMap = {
      revenue_orders:   `Orders Revenue (${currency})`,
      revenue_services: `Services Revenue (${currency})`,
      revenue_packages: `Packages Revenue (${currency})`,
      revenue_total:    `Total Revenue (${currency})`,
      orders:           'Orders',
      appointments:     'Appointments'
    };
    return {
      label: labelMap[metricKey] || 'Series',
      data,
      fill: true,
      backgroundColor,
      borderColor,
      borderWidth: 3,
      tension: 0.35,
      pointRadius: 3,
      pointHoverRadius: 6
    };
  }

  function renderChart(resolution = 'daily', metric = 'revenue_orders') {
    const pack = payload[resolution] || {labels:[]};
    const labels = pack.labels || [];
    const data   = (pack[metric] || []).map(Number);

    if (!labels.length) {
      mainCanvas.outerHTML = '<div class="chart-placeholder">No data for selected period.</div>';
      return;
    }

    const isRevenue = metric.startsWith('revenue_');
    const yTickCb = (v) => {
      if (isRevenue) return (payload.currency || '') + ' ' + Number(v).toLocaleString();
      return Number(v).toLocaleString();
    };

    if (seriesChart) seriesChart.destroy();
    seriesChart = new Chart(mainCanvas.getContext('2d'), {
      type: 'line',
      data: { labels, datasets: [ makeDataset(data, metric) ] },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
          y: { beginAtZero: true, ticks: { callback: yTickCb }, grid: { drawBorder: false } },
          x: { grid: { drawOnChartArea: false } }
        },
        plugins: {
          legend: { display: true, position: 'top' },
          tooltip: {
            callbacks: {
              label: (ctx) => {
                const val = Number(ctx.parsed.y);
                if (isRevenue) {
                  return (payload.currency || '') + ' ' + val.toLocaleString();
                }
                return val.toLocaleString();
              }
            }
          }
        },
        animation: { duration: 900, easing: 'easeOutQuart' }
      }
    });
  }

  // Controls
  const metricSelect = document.getElementById('metricSelect');
  const resDaily  = document.getElementById('resDaily');
  const resWeekly = document.getElementById('resWeekly');
  const resMonthly= document.getElementById('resMonthly');

  function currentResolution() {
    if (resWeekly.checked)  return 'weekly';
    if (resMonthly.checked) return 'monthly';
    return 'daily';
  }
  function refresh() { renderChart(currentResolution(), metricSelect.value); }

  resDaily.addEventListener('change', refresh);
  resWeekly.addEventListener('change', refresh);
  resMonthly.addEventListener('change', refresh);
  metricSelect.addEventListener('change', refresh);

  // Init
  renderChart('daily', 'revenue_orders');

  // DataTable
  window.addEventListener('DOMContentLoaded', () => {
    new simpleDatatables.DataTable("#appointmentsTable", { searchable: false, fixedHeight: true, perPage: 5 });
  });
</script>

<?php include __DIR__ . '/partials_bottom.php'; ?>
