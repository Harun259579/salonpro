<?php
// Start output buffering to prevent "headers already sent" issues
ob_start();

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
include __DIR__ . '/partials_top.php';

// Check ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: products.php');
    exit;
}
$id = (int)$_GET['id'];

// Paths
$uploadDir = __DIR__ . '/../assets/uploads/'; // server path
$uploadUrl = '../assets/uploads/';           // URL for <img>

// Fetch product
$stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    echo "<div class='alert alert-danger'>Product not found.</div>";
    include __DIR__ . '/partials_bottom.php';
    ob_end_flush();
    exit;
}

// Fetch categories
$cats = $pdo->query("SELECT id, name FROM categories ORDER BY name")->fetchAll();

// Handle POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $category_id = (int)($_POST['category_id'] ?? 0);
    $price = (float)($_POST['price'] ?? 0);
    $imageName = $product['image']; // default

    // Handle image upload
    if (!empty($_FILES['image']['name'])) {
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg','jpeg','png','gif'];
        if (in_array($ext, $allowed)) {
            // Delete old image if exists
            if ($imageName && file_exists($uploadDir . $imageName)) {
                @unlink($uploadDir . $imageName);
            }
            $imageName = uniqid() . '.' . $ext;
            if (!move_uploaded_file($_FILES['image']['tmp_name'], $uploadDir . $imageName)) {
                echo "<div class='alert alert-danger'>Failed to upload the image.</div>";
            }
        } else {
            echo "<div class='alert alert-danger'>Invalid image type. Allowed: jpg, jpeg, png, gif.</div>";
        }
    }

    // Validate inputs
    if (!$name || $category_id <= 0 || $price <= 0) {
        echo "<div class='alert alert-danger'>Please fill all required fields with valid data.</div>";
    } else {
        $stmt = $pdo->prepare("UPDATE products SET name = ?, category_id = ?, price = ?, image = ? WHERE id = ?");
        $stmt->execute([$name, $category_id, $price, $imageName, $id]);
        header('Location: products.php');
        ob_end_flush();
        exit;
    }
}
?>

<a href="products.php" class="btn btn-link mb-3">&larr; Back to Products</a>

<h3 class="mb-3">Edit Product #<?= $id ?></h3>

<div class="card">
  <div class="card-body">
    <form method="post" enctype="multipart/form-data" class="row g-3">
      <div class="col-md-6">
        <label class="form-label">Name</label>
        <input name="name" class="form-control" required value="<?= htmlspecialchars($product['name']) ?>">
      </div>
      <div class="col-md-4">
        <label class="form-label">Category</label>
        <select name="category_id" class="form-select" required>
          <?php foreach ($cats as $c): ?>
            <option value="<?= $c['id'] ?>" <?= $c['id'] == $product['category_id'] ? 'selected' : '' ?>>
              <?= htmlspecialchars($c['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2">
        <label class="form-label">Price</label>
        <input name="price" type="number" step="0.01" class="form-control" required value="<?= htmlspecialchars($product['price']) ?>">
      </div>

      <div class="col-md-4">
        <label class="form-label">Current Image</label><br>
        <?php if (!empty($product['image']) && file_exists($uploadDir . $product['image'])): ?>
          <img src="<?= $uploadUrl . htmlspecialchars($product['image']) ?>" alt="Product Image" style="height:80px; object-fit:cover; border-radius:4px;">
        <?php else: ?>
          <span class="text-muted">No Image</span>
        <?php endif; ?>
      </div>

      <div class="col-md-8">
        <label class="form-label">Change Image</label>
        <input name="image" type="file" accept="image/*" class="form-control">
      </div>

      <div class="col-12">
        <button class="btn btn-success">Save Changes</button>
        <a href="products.php" class="btn btn-secondary ms-2">Cancel</a>
      </div>
    </form>
  </div>
</div>

<?php
include __DIR__ . '/partials_bottom.php';
ob_end_flush();
?>
