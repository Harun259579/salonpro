<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
include __DIR__ . '/partials/header.php';

$stmt = $pdo->query("SELECT pa.*, p.name AS package_name
                     FROM package_appointments pa
                     JOIN packages p ON pa.package_id = p.id
                     ORDER BY pa.created_at DESC");
$appointments = $stmt->fetchAll();
?>

<div class="container py-5">
    <h2 class="mb-4">Package Appointments</h2>

    <?php if (count($appointments)): ?>
    <div class="table-responsive">
        <table class="table table-bordered align-middle">
            <thead class="table-light">
                <tr>
                    <th>#</th>
                    <th>Package</th>
                    <th>Name</th>
                    <th>Phone</th>
                    <th>Date</th>
                    <th>Note</th>
                    <th>Booked On</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($appointments as $a): ?>
                <tr>
                    <td><?= $a['id'] ?></td>
                    <td><?= htmlspecialchars($a['package_name']) ?></td>
                    <td><?= htmlspecialchars($a['name']) ?></td>
                    <td><?= htmlspecialchars($a['phone']) ?></td>
                    <td><?= $a['appointment_date'] ?></td>
                    <td><?= nl2br(htmlspecialchars($a['note'])) ?></td>
                    <td><?= $a['created_at'] ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
        <p class="text-muted">No appointments yet.</p>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/partials/footer.php'; ?>
