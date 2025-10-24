<?php
// admin/package_edit.php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';

// Get package ID
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    header("Location: packages.php");
    exit;
}

// Fetch existing package
$stmt = $pdo->prepare("SELECT * FROM packages WHERE id = ?");
$stmt->execute([$id]);
$package = $stmt->fetch();

if (!$package) {
    header("Location: packages.php");
    exit;
}

// Initialize errors array to avoid undefined variable notices on initial page load
$errors = [];

// Handle update form BEFORE any output
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST["name"]);
    $description = trim($_POST["description"]);
    $price = trim($_POST["price"]);
    $duration = trim($_POST["duration"]);
    $status = $_POST["status"];

    $imageName = $package['image']; // keep old image by default
    $errors    = [];

    // Basic validation
    if ($name === '' || $description === '' || $price === '' || $duration === '') {
        $errors[] = 'Please fill all required fields.';
    }

    // If a new image is uploaded
    if (!empty($_FILES['image']['name'])) {
        $uploadDir = __DIR__ . '/../assets/uploads/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }
        // Delete old image if exists
        if (!empty($package['image']) && file_exists($uploadDir . $package['image'])) {
            unlink($uploadDir . $package['image']);
        }
        $ext     = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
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
        // Update database
        $stmt = $pdo->prepare("
            UPDATE packages 
            SET name=?, description=?, price=?, duration=?, status=?, image=? 
            WHERE id=?
        ");
        $stmt->execute([$name, $description, $price, $duration, $status, $imageName, $id]);

        // Redirect immediately after processing POST
        header("Location: packages.php");
        exit;
    }
}

// Only now include header and show the form
include __DIR__ . '/partials_top.php';
?>

<h3 class="mb-3">Edit Package</h3>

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
          <input name="name" class="form-control" value="<?= htmlspecialchars($package['name']) ?>" required>
        </div>
        <div class="mb-2">
          <label class="form-label">Description</label>
          <textarea name="description" class="form-control" rows="3" required><?= htmlspecialchars($package['description']) ?></textarea>
        </div>
        <div class="mb-2">
          <label class="form-label">Price ($)</label>
          <input name="price" type="number" step="0.01" class="form-control" value="<?= htmlspecialchars($package['price']) ?>" required>
        </div>
        <div class="mb-2">
          <label class="form-label">Duration</label>
          <input name="duration" class="form-control" value="<?= htmlspecialchars($package['duration']) ?>" required>
        </div>
        <div class="mb-2">
          <label class="form-label">Status</label>
          <select name="status" class="form-select">
            <option value="active" <?= $package['status']==='active'?'selected':'' ?>>Active</option>
            <option value="inactive" <?= $package['status']==='inactive'?'selected':'' ?>>Inactive</option>
          </select>
        </div>
        <div class="mb-2">
          <label class="form-label">Image</label>
          <input type="file" name="image" class="form-control">
          <?php if (!empty($package['image'])): ?>
            <div class="mt-2">
              <img src="../assets/uploads/<?= htmlspecialchars($package['image']) ?>" alt="Package Image" width="150" class="img-thumbnail">
            </div>
          <?php endif; ?>
        </div>
        <button class="btn btn-success">Update Package</button>
        <a href="packages.php" class="btn btn-secondary">Cancel</a>
      </div>
    </form>
  </div>
</div>

<?php include __DIR__ . '/partials_bottom.php'; ?>
