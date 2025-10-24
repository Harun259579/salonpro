<?php
// admin/packages.php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_admin();

// Initialize errors array to avoid undefined variable notices when page loads via GET
$errors = [];

// Handle Add Package form submission first
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $imageName = null;
  $errors = [];

  $name        = trim($_POST['name'] ?? '');
  $description = trim($_POST['description'] ?? '');
  $price       = trim($_POST['price'] ?? '');
  $duration    = trim($_POST['duration'] ?? '');
  $status      = $_POST['status'] ?? 'inactive';

  // Basic validation
  if ($name === '' || $description === '' || $price === '' || $duration === '') {
    $errors[] = 'Please fill all required fields.';
  }

  // Handle image upload if provided securely
  if (!empty($_FILES['image']['name'])) {
    $uploadDir = __DIR__ . '/../assets/uploads/';
    if (!is_dir($uploadDir)) {
      mkdir($uploadDir, 0777, true);
    }
    $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg','jpeg','png','gif'];
    $tmpFile = $_FILES['image']['tmp_name'];
    $size    = $_FILES['image']['size'];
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
    $stmt = $pdo->prepare("INSERT INTO packages(name, description, price, duration, status, image) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([
      $name,
      $description,
      $price,
      $duration,
      $status,
      $imageName
    ]);
    header('Location: packages.php');
    exit;
  }
}

include __DIR__ . '/partials_top.php';

// Fetch all packages
$items = $pdo->query("SELECT * FROM packages ORDER BY id DESC")->fetchAll();
?>

<h3 class="mb-3">Packages</h3>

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
    <form method="post" enctype="multipart/form-data" class="row g-3">
      <div class="col-md-6">
        <div class="mb-2">
          <label class="form-label">Name</label>
          <input name="name" class="form-control" required>
        </div>
        <div class="mb-2">
          <label class="form-label">Description</label>
          <textarea name="description" class="form-control" rows="2" required></textarea>
        </div>
        <div class="mb-2">
          <label class="form-label">Price ($)</label>
          <input name="price" type="number" step="0.01" class="form-control" required>
        </div>
        <div class="mb-2">
          <label class="form-label">Duration</label>
          <input name="duration" class="form-control" placeholder="e.g. 2 hours" required>
        </div>
        <div class="mb-2">
          <label class="form-label">Status</label>
          <select name="status" class="form-select">
            <option value="active">Active</option>
            <option value="inactive">Inactive</option>
          </select>
        </div>
        <div class="mb-2">
          <label class="form-label">Image</label>
          <input type="file" name="image" class="form-control">
        </div>
        <button class="btn btn-primary">Add Package</button>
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
        <th>Duration</th>
        <th>Status</th>
        <th>Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($items as $it): ?>
        <tr>
          <td><?= $it['id'] ?></td>
          <td>
            <?php if (!empty($it['image'])): ?>
              <img src="../assets/uploads/<?= htmlspecialchars($it['image']) ?>" alt="" width="60" class="rounded">
            <?php else: ?>
              <span class="text-muted small">No Image</span>
            <?php endif; ?>
          </td>
          <td><?= htmlspecialchars($it['name']) ?></td>
          <td class="small text-muted"><?= htmlspecialchars(substr($it['description'], 0, 60)) ?>...</td>
          <td>$<?= number_format($it['price'], 2) ?></td>
          <td><?= htmlspecialchars($it['duration']) ?></td>
          <td>
            <?php if ($it['status'] === 'active'): ?>
              <span class="badge bg-success">Active</span>
            <?php else: ?>
              <span class="badge bg-secondary">Inactive</span>
            <?php endif; ?>
          </td>
          <td>
            <a href="package_edit.php?id=<?= $it['id'] ?>" class="btn btn-sm btn-warning">
              <i class="bi bi-pencil"></i> Edit
            </a>
            <a href="package_delete.php?id=<?= $it['id'] ?>" 
               class="btn btn-sm btn-danger"
               onclick="return confirm('Are you sure you want to delete this package?')">
              <i class="bi bi-trash"></i> Delete
            </a>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php include __DIR__ . '/partials_bottom.php'; ?>
