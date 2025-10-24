<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_admin();

// Load site settings for dynamic currency
$site_currency = 'BDT';
try {
    $settings = [];
    $stmtSite = $pdo->query("SELECT `key`,`value` FROM settings");
    while ($row = $stmtSite->fetch(PDO::FETCH_ASSOC)) {
        $settings[$row['key']] = $row['value'];
    }
    if (!empty($settings['currency'])) {
        $site_currency = $settings['currency'];
    }
} catch (Exception $e) {
    // ignore errors and fall back to default currency
}
// Initialize errors array to avoid undefined variable notices
$errors = [];

// ---------------------
// Handle Add Service
// ---------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name        = trim($_POST["name"] ?? '');
    $description = trim($_POST["description"] ?? '');
    $price       = trim($_POST["price"] ?? '');
    // Use dynamic currency from settings
    $currency    = $site_currency;
    $imageName   = null;
    $errors      = [];

    // Basic validation
    if ($name === '' || $description === '' || $price === '') {
        $errors[] = 'Please fill all required fields.';
    }

    // handle image upload securely
    if (!empty($_FILES['image']['name'])) {
        $uploadDir = __DIR__ . '/../assets/uploads/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg','jpeg','png','gif'];
        $tmpFile = $_FILES['image']['tmp_name'];
        $size    = $_FILES['image']['size'];
        // Validate extension and verify file is an actual image
        if (!in_array($ext, $allowed) || @getimagesize($tmpFile) === false) {
            $errors[] = 'Invalid image file. Allowed types: jpg, jpeg, png, gif.';
        } elseif ($size > 2 * 1024 * 1024) {
            $errors[] = 'Image size must be under 2MB.';
        } else {
            $imageName = time() . '_' . uniqid() . '.' . $ext;
            move_uploaded_file($tmpFile, $uploadDir . $imageName);
        }
    }

    if (!$errors) {
        $stmt = $pdo->prepare("INSERT INTO services(name, description, price, currency, image) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$name, $description, $price, $currency, $imageName]);
        header('Location: services.php');
        exit;
    }
}

// ---------------------
// Fetch all services
// ---------------------
$items = $pdo->query("SELECT * FROM services ORDER BY id DESC")->fetchAll();

// Include header AFTER logic
include __DIR__ . '/partials_top.php';
?>

<h3 class="mb-3">Services</h3>

<?php if (!empty($errors)): ?>
  <div class="alert alert-danger">
    <ul class="mb-0">
      <?php foreach ($errors as $err): ?>
        <li><?= htmlspecialchars($err) ?></li>
      <?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>

<div class="card mb-3">
  <div class="card-body">
    <form method="post" enctype="multipart/form-data" class="row">
      <div class="col-md-6">
        <div class="mb-2">
          <label class="form-label">Name</label>
          <input name="name" class="form-control" required>
        </div>
        <div class="mb-2">
          <label class="form-label">Description</label>
          <input name="description" class="form-control" required>
        </div>
        <div class="mb-2">
          <label class="form-label">Price (<?= htmlspecialchars($site_currency) ?>)</label>
          <input name="price" type="number" step="0.01" class="form-control" required>
        </div>
        <div class="mb-2">
          <label class="form-label">Image</label>
          <input type="file" name="image" class="form-control">
        </div>
        <button class="btn btn-primary">Add Service</button>
      </div>
    </form>
  </div>
</div>

<div class="table-responsive">
  <table class="table align-middle table-striped">
    <thead class="table-dark">
      <tr>
        <th>#</th>
        <th>Image</th>
        <th>Name</th>
        <th>Description</th>
        <th>Price</th>
        <th>Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($items as $it): ?>
        <tr>
          <td><?= $it['id'] ?></td>
          <td>
            <?php if (!empty($it['image'])): ?>
              <img src="../assets/uploads/<?= htmlspecialchars($it['image']) ?>" alt="Service" width="60" class="img-thumbnail">
            <?php else: ?>
              <span class="text-muted">No image</span>
            <?php endif; ?>
          </td>
          <td><?= htmlspecialchars($it['name']) ?></td>
          <td><?= htmlspecialchars($it['description']) ?></td>
          <td><?= htmlspecialchars($site_currency) ?> <?= number_format($it['price'], 2) ?></td>
          <td>
            <a href="service_edit.php?id=<?= $it['id'] ?>" class="btn btn-sm btn-warning">Edit</a>
            <a href="service_delete.php?id=<?= $it['id'] ?>" class="btn btn-sm btn-danger"
               onclick="return confirm('Are you sure you want to delete this service?')">Delete</a>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php include __DIR__ . '/partials_bottom.php'; ?>
