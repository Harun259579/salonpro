<?php
// Start output buffering to prevent "headers already sent" issues
ob_start();

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
include __DIR__ . '/partials_top.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    header("Location: services.php");
    exit;
}

// Check if 'currency' column exists
$hasCurrency = false;
try {
    $col = $pdo->query("SHOW COLUMNS FROM services LIKE 'currency'")->fetch(PDO::FETCH_ASSOC);
    $hasCurrency = ($col !== false);
} catch (PDOException $e) {
    $hasCurrency = false;
}

// Fetch service
$stmt = $pdo->prepare("SELECT * FROM services WHERE id = ?");
$stmt->execute([$id]);
$service = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$service) {
    echo "<div class='alert alert-danger'>Service not found.</div>";
    include __DIR__ . '/partials_bottom.php';
    exit;
}

// Initialize errors array to avoid undefined variable notices when page is first loaded
$errors = [];

// Handle update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name        = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price       = trim($_POST['price'] ?? '');
    $currency    = $hasCurrency ? (trim($_POST['currency'] ?? ($service['currency'] ?? 'USD'))) : null;
    $imageName   = $service['image'] ?? '';

    $errors = [];
    if ($name === '') $errors[] = "Name is required.";
    if ($price === '' || !is_numeric($price)) $errors[] = "Valid price is required.";

    // Image upload with validation
    if (!empty($_FILES['image']['name'])) {
        $uploadDir = __DIR__ . '/../assets/uploads/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
        // Remove old image if exists
        if (!empty($service['image']) && file_exists($uploadDir . $service['image'])) {
            @unlink($uploadDir . $service['image']);
        }
        $ext     = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg','jpeg','png','gif'];
        $tmpFile = $_FILES['image']['tmp_name'];
        $size    = $_FILES['image']['size'];
        if (!in_array($ext, $allowed) || @getimagesize($tmpFile) === false) {
            $errors[] = "Invalid image file. Allowed types: jpg, jpeg, png, gif.";
        } elseif ($size > 2 * 1024 * 1024) {
            $errors[] = "Image size must be under 2MB.";
        } else {
            $imageName = time() . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
            if (!move_uploaded_file($tmpFile, $uploadDir . $imageName)) {
                $errors[] = "Failed to upload image.";
            }
        }
    }

    if (empty($errors)) {
        try {
            if ($hasCurrency) {
                $sql = "UPDATE services SET name = ?, description = ?, price = ?, currency = ?, image = ? WHERE id = ?";
                $params = [$name, $description, $price, $currency, $imageName, $id];
            } else {
                $sql = "UPDATE services SET name = ?, description = ?, price = ?, image = ? WHERE id = ?";
                $params = [$name, $description, $price, $imageName, $id];
            }
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);

            header("Location: services.php");
            exit;
        } catch (PDOException $e) {
            $errors[] = "Database error: " . htmlspecialchars($e->getMessage());
        }
    }
}
?>

<h3 class="mb-3">Edit Service</h3>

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
          <input name="name" class="form-control" value="<?= htmlspecialchars($service['name'] ?? '') ?>" required>
        </div>

        <div class="mb-2">
          <label class="form-label">Description</label>
          <textarea name="description" class="form-control" rows="3" required><?= htmlspecialchars($service['description'] ?? '') ?></textarea>
        </div>

        <div class="mb-2">
          <label class="form-label">Price</label>
          <input name="price" type="number" step="0.01" class="form-control" value="<?= htmlspecialchars($service['price'] ?? '') ?>" required>
        </div>

        <?php if ($hasCurrency): ?>
          <div class="mb-2">
            <label class="form-label">Currency</label>
            <select name="currency" class="form-select">
              <?php
              $currencies = ['USD'=>'US Dollar','EUR'=>'Euro','BDT'=>'Taka','INR'=>'Rupee'];
              $currentCurrency = $service['currency'] ?? 'USD';
              foreach ($currencies as $code=>$label) {
                  $sel = ($currentCurrency === $code) ? 'selected' : '';
                  echo "<option value=\"" . htmlspecialchars($code) . "\" $sel>" . htmlspecialchars($label) . " ($code)</option>";
              }
              ?>
            </select>
          </div>
        <?php endif; ?>

        <div class="mb-2">
          <label class="form-label">Image</label>
          <input type="file" name="image" class="form-control">
          <?php if (!empty($service['image'])): ?>
            <div class="mt-2">
              <img src="<?= APP_URL ?>/assets/uploads/<?= htmlspecialchars($service['image']) ?>" alt="Service Image" width="150" class="img-thumbnail">
            </div>
          <?php endif; ?>
        </div>

        <div class="d-flex gap-2">
          <button class="btn btn-success">Update Service</button>
          <a href="services.php" class="btn btn-secondary">Cancel</a>
        </div>
      </div>
    </form>
  </div>
</div>

<?php include __DIR__ . '/partials_bottom.php'; ?>

<?php
// Flush output buffer at the very end
ob_end_flush();
?>
