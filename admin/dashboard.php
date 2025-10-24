<?php
require_once __DIR__ . '/../config/db.php';
include __DIR__ . '/partials_top.php';

// Dashboard KPIs
$stats = [
    'users' => $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn() ?? 0,
    'orders' => $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn() ?? 0,
    'appointments' => $pdo->query("SELECT COUNT(*) FROM appointments")->fetchColumn() ?? 0,
    'revenue' => $pdo->query("SELECT COALESCE(SUM(total_amount),0) FROM orders")->fetchColumn() ?? 0,
    // Since no status field, just count all services
    'active_services' => $pdo->query("SELECT COUNT(*) FROM services")->fetchColumn() ?? 0,
   'pending_orders' => $pdo->query("SELECT COUNT(*) FROM orders WHERE status IN ('placed','confirmed')")->fetchColumn() ?? 0,
    'packages' => $pdo->query("SELECT COUNT(*) FROM packages")->fetchColumn() ?? 0,
    'staff' => $pdo->query("SELECT COUNT(*) FROM staff")->fetchColumn() ?? 0,
];


// Recent appointments - join with users, services and packages
try {
    $stmt = $pdo->query("
        SELECT 
            a.id,
            u.name AS user_name,
            a.item_type,
            s.name AS service_name,
            p.name AS package_name,
            a.date,
            a.time,
            a.status
        FROM appointments a
        LEFT JOIN users u ON a.user_id = u.id
        LEFT JOIN services s ON a.service_id = s.id
        LEFT JOIN packages p ON a.package_id = p.id
        ORDER BY a.created_at DESC
        LIMIT 6
    ");
    $recentAppointments = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $recentAppointments = [];
    error_log("Failed to fetch recent appointments: " . $e->getMessage());
}
?>

<style>
    /* Smaller uniform cards */
.card.animated-card {
    border-radius: 12px;
    padding: 0.75rem 1rem; /* less padding */
    box-shadow: 0 4px 10px rgba(0,0,0,0.04);
    background-clip: padding-box;
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    cursor: default;
    user-select: none;
    opacity: 0;
    animation: fadeInUp 0.6s ease forwards;
    height: 130px; /* fixed height for uniformity */
    display: flex;
    flex-direction: column;
    justify-content: center;
}

/* Card text sizes */
.card .small {
    font-weight: 600;
    font-size: 0.75rem; /* smaller */
    opacity: 0.75;
    margin-bottom: 0.3rem;
}

.card .fs-2 {
    font-size: 1.5rem !important; /* smaller than before */
    font-weight: 700;
    line-height: 1.2;
}

/* Specifically for revenue amount inside card */
.card.revenue .fs-2 {
    font-size: 1.25rem !important; /* smaller for revenue */
}

/* Icon size smaller */
.card i.bi {
    font-size: 1.8rem;
    margin-top: 0.3rem;
}

/* Pastel backgrounds with matching text colors */
.bg-light-primary {
    background-color: #d9e9ff !important; /* Light Blue */
    color: #1a73e8 !important;
}

.bg-light-success {
    background-color: #d6f5d6 !important; /* Light Green */
    color: #2e7d32 !important;
}

.bg-light-warning {
    background-color: #fff9db !important; /* Light Yellow */
    color: #f9a825 !important;
}

.bg-light-danger {
    background-color: #fbdada !important; /* Light Red */
    color: #d32f2f !important;
}

.bg-light-info {
    background-color: #d0f0f9 !important; /* Light Cyan */
    color: #0288d1 !important;
}

.bg-light-secondary {
    background-color: #f0f0f0 !important; /* Light Gray */
    color: #6c757d !important;
}

.bg-light-purple {
    background-color: #f3e8ff !important; /* Light Purple */
    color: #7b1fa2 !important;
}

.bg-light-dark {
    background-color: #e1e1e1 !important; /* Darker Gray */
    color: #424242 !important;
}

/* Purple text (Bootstrap 5 has no text-purple by default) */
.text-purple {
    color: #6f42c1 !important;
}

/* Floating animation */
@keyframes float {
    0%, 100% {
        transform: translateY(0);
        box-shadow: 0 8px 12px rgba(0,0,0,0.1);
    }
    50% {
        transform: translateY(-8px);
        box-shadow: 0 14px 20px rgba(0,0,0,0.15);
    }
}

/* Combined animations: fadeInUp on load and float infinite */
.animated-card {
    animation: fadeInUp 0.6s ease forwards, float 4s ease-in-out infinite;
    opacity: 0;
}

/* Fade In Up animation */
@keyframes fadeInUp {
    0% {
        opacity: 0;
        transform: translateY(20px);
    }
    100% {
        opacity: 1;
        transform: translateY(0);
    }
}

/* Stagger animation delays for fadeInUp and float */
.animated-card:nth-child(1) { animation-delay: 0.1s, 0.1s; }
.animated-card:nth-child(2) { animation-delay: 0.2s, 0.2s; }
.animated-card:nth-child(3) { animation-delay: 0.3s, 0.3s; }
.animated-card:nth-child(4) { animation-delay: 0.4s, 0.4s; }
.animated-card:nth-child(5) { animation-delay: 0.5s, 0.5s; }
.animated-card:nth-child(6) { animation-delay: 0.6s, 0.6s; }
.animated-card:nth-child(7) { animation-delay: 0.7s, 0.7s; }
.animated-card:nth-child(8) { animation-delay: 0.8s, 0.8s; }


</style>

<h3 class="mb-4"><i class="bi bi-speedometer2 text-primary"></i> Dashboard Overview</h3>

<!-- KPIs: 8 cards -->
<div class="row g-4 mb-5">
    <div class="col-md-3">
        <div class="card animated-card shadow-sm border-0 rounded-4 bg-light-primary text-primary text-center">
            <div class="card-body">
                <div class="small fw-semibold">Total Users</div>
                <div class="fs-2 fw-bold"><?= $stats['users'] ?></div>
                <i class="bi bi-people fs-3"></i>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card animated-card shadow-sm border-0 rounded-4 bg-light-success text-success text-center">
            <div class="card-body">
                <div class="small fw-semibold">Orders</div>
                <div class="fs-2 fw-bold"><?= $stats['orders'] ?></div>
                <i class="bi bi-bag-check fs-3"></i>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card animated-card shadow-sm border-0 rounded-4 bg-light-warning text-warning text-center">
            <div class="card-body">
                <div class="small fw-semibold">Appointments</div>
                <div class="fs-2 fw-bold"><?= $stats['appointments'] ?></div>
                <i class="bi bi-calendar-check fs-3"></i>
            </div>
        </div>
    </div>

   <div class="col-md-3">
    <div class="card animated-card shadow-sm border-0 rounded-4 bg-light-danger text-danger text-center revenue">
        <div class="card-body">
            <div class="small fw-semibold">Revenue</div>
            <div class="fs-2 fw-bold">
                <?= htmlspecialchars($SITE_SETTINGS['currency'] ?? 'BDT') ?> <?= number_format($stats['revenue'], 2) ?>
            </div>
            <i class="bi bi-cash-stack fs-3"></i>
        </div>
    </div>
</div>



    <!-- New KPIs below -->

    <div class="col-md-3">
        <div class="card animated-card shadow-sm border-0 rounded-4 bg-light-info text-info text-center">
            <div class="card-body">
                <div class="small fw-semibold">Active Services</div>
                <div class="fs-2 fw-bold"><?= $stats['active_services'] ?></div>
                <i class="bi bi-gear fs-3"></i>
            </div>
        </div>
    </div>

    <!-- Pending Orders -->
    <div class="col-md-3">
        <?php $pendingClass = $stats['pending_orders']>0?'bg-light-secondary text-dark animate-pulse':'bg-light-secondary text-secondary'; ?>
        <div class="card animated-card shadow-sm border-0 rounded-4 <?= $pendingClass ?> text-center">
            <div class="card-body">
                <div class="small fw-semibold">Pending Orders</div>
                <div class="fs-2 fw-bold"><?= $stats['pending_orders'] ?></div>
                <i class="bi bi-clock-history fs-3"></i>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card animated-card shadow-sm border-0 rounded-4 bg-light-purple text-purple text-center">
            <div class="card-body">
                <div class="small fw-semibold">Packages</div>
                <div class="fs-2 fw-bold"><?= $stats['packages'] ?></div>
                <i class="bi bi-box-seam fs-3"></i>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card animated-card shadow-sm border-0 rounded-4 bg-light-dark text-dark text-center">
            <div class="card-body">
                <div class="small fw-semibold">Staff</div>
                <div class="fs-2 fw-bold"><?= $stats['staff'] ?></div>
                <i class="bi bi-person-badge fs-3"></i>
            </div>
        </div>
    </div>
</div>

<!-- Recent Appointments -->
<div class="card shadow-sm border-0 rounded-4">
    <div class="card-header bg-white d-flex justify-content-between align-items-center border-bottom">
        <h5 class="mb-0 text-primary"><i class="bi bi-clock-history me-2"></i>Recent Appointments</h5>
        <a href="appointments.php" class="btn btn-sm btn-outline-primary">View All</a>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table mb-0 table-hover align-middle">
                <thead class="table-light text-uppercase text-secondary">
                    <tr>
                        <th>#ID</th>
                        <th>User</th>
                        <th>Item</th>
                        <th>Type</th>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($recentAppointments)): ?>
                        <?php foreach ($recentAppointments as $a): ?>
                            <?php
                            // Determine item name and type
                            $itemName = '-';
                            $itemType = ucfirst($a['item_type'] ?? '');
                            if ($a['item_type'] === 'service') {
                                $itemName = $a['service_name'] ?? 'Missing service';
                            } elseif ($a['item_type'] === 'package') {
                                $itemName = $a['package_name'] ?? 'Missing package';
                            }
                            // Status badge classes
                            $status = strtolower($a['status']);
                            $statusClasses = [
                                'confirmed' => 'bg-success',
                                'pending' => 'bg-warning text-dark',
                                'cancelled' => 'bg-danger',
                                'done' => 'bg-primary'
                            ];
                            $badgeClass = $statusClasses[$status] ?? 'bg-secondary';
                            ?>
                            <tr>
                                <td>#<?= htmlspecialchars($a['id']) ?></td>
                                <td><?= htmlspecialchars($a['user_name'] ?? 'Guest') ?></td>
                                <td>
                                    <i class="bi <?= $a['item_type'] === 'service' ? 'bi-gear-fill text-info' : 'bi-box-seam text-warning' ?>"
                                        title="<?= $itemType ?>" data-bs-toggle="tooltip" data-bs-placement="top"></i>
                                    <span class="ms-1"><?= htmlspecialchars($itemName) ?></span>
                                </td>
                                <td>
                                    <span class="badge <?= $a['item_type'] === 'service' ? 'bg-info' : 'bg-warning text-dark' ?>">
                                        <?= $itemType ?>
                                    </span>
                                </td>
                                <td><?= date('M d, Y', strtotime($a['date'])) ?></td>
                                <td><?= date("h:i A", strtotime($a['time'])) ?></td>
                                <td><span class="badge <?= $badgeClass ?>"><?= ucfirst($status) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="7" class="text-center text-muted py-3">No recent appointments found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    // Enable Bootstrap tooltips
    document.addEventListener('DOMContentLoaded', function () {
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
        tooltipTriggerList.forEach(function (tooltipTriggerEl) {
            new bootstrap.Tooltip(tooltipTriggerEl)
        })
    });
</script>

<?php include __DIR__ . '/partials_bottom.php'; ?>
