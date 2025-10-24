<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
include __DIR__ . '/partials/header.php';

$package_id = $_GET['id'] ?? null;
if (!$package_id) {
    echo '<p class="text-danger">Invalid package selected.</p>';
    include __DIR__ . '/partials/footer.php';
    exit;
}

// Fetch package details
$stmt = $pdo->prepare("SELECT * FROM packages WHERE id = ?");
$stmt->execute([$package_id]);
$package = $stmt->fetch();

if (!$package) {
    echo '<p class="text-danger">Package not found.</p>';
    include __DIR__ . '/partials/footer.php';
    exit;
}

// If form is submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $appointment_date = $_POST['appointment_date'] ?? '';
    $note = $_POST['note'] ?? '';

    // Basic validation
    if ($name && $phone && $appointment_date) {
        $insert = $pdo->prepare("INSERT INTO package_appointments (package_id, name, phone, appointment_date, note, created_at)
                                 VALUES (?, ?, ?, ?, ?, NOW())");
        $insert->execute([$package_id, $name, $phone, $appointment_date, $note]);

        echo '<div class="alert alert-success">Appointment booked successfully!</div>';
    } else {
        echo '<div class="alert alert-danger">Please fill all required fields.</div>';
    }
}
?>

<div class="container py-5">
    <h2 class="mb-4">Book Package: <?= htmlspecialchars($package['name']) ?></h2>

    <form method="POST" class="row g-3">
        <div class="col-md-6">
            <label class="form-label">Your Name *</label>
            <input type="text" name="name" required class="form-control">
        </div>

        <div class="col-md-6">
            <label class="form-label">Phone Number *</label>
            <input type="text" name="phone" required class="form-control">
        </div>

        <div class="col-md-6">
            <label class="form-label">Appointment Date *</label>
            <input type="date" name="appointment_date" required class="form-control">
        </div>

        <div class="col-12">
            <label class="form-label">Note (Optional)</label>
            <textarea name="note" class="form-control" rows="4"></textarea>
        </div>

        <div class="col-12">
            <button class="btn btn-primary">Confirm Appointment</button>
        </div>
    </form>
</div>

<?php include __DIR__ . '/partials/footer.php'; ?>
