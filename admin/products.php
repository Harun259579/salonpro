<?php
ob_start();
include __DIR__ . '/partials_top.php';

// Determine site currency from settings for consistent price display
$site_currency = $SITE_SETTINGS['currency'] ?? 'BDT';

// Set PDO error mode
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Correct paths
$uploadDir = __DIR__ . '/../assets/uploads/'; // server path
$uploadUrl = '../assets/uploads/';           // URL for <img>

// Handle Delete
if (isset($_POST['delete_id'])) {
    $delId = (int)$_POST['delete_id'];

    // Delete image file first
    $stmt = $pdo->prepare("SELECT image FROM products WHERE id = ?");
    $stmt->execute([$delId]);
    $img = $stmt->fetchColumn();
    if ($img && file_exists($uploadDir . $img)) {
        unlink($uploadDir . $img);
    }

    // Delete product
    $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
    $stmt->execute([$delId]);
    header('Location: products.php');
    ob_end_flush();
    exit;
}

// Handle Add
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_product'])) {
    $imageName = null;
    if (!empty($_FILES['image']['name'])) {
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg','jpeg','png','gif'];
        if (in_array($ext, $allowed)) {
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
            $imageName = uniqid() . '.' . $ext;
            move_uploaded_file($_FILES['image']['tmp_name'], $uploadDir . $imageName);
        }
    }

    $stmt = $pdo->prepare("INSERT INTO products(name, category_id, price, image) VALUES (?, ?, ?, ?)");
    $stmt->execute([$_POST["name"], $_POST["category_id"], $_POST["price"], $imageName]);
    header('Location: products.php');
    ob_end_flush();
    exit;
}

// Fetch all products with category name
$items = $pdo->query("
    SELECT p.id, p.name, c.name AS category_name, p.price, p.image
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    ORDER BY p.id DESC
")->fetchAll();

// Fetch categories for form
$cats = $pdo->query("SELECT id, name FROM categories ORDER BY name")->fetchAll();
?>

<h3 class="mb-3">Products</h3>

<!-- Add Product Form -->
<div class="card mb-3">
  <div class="card-body">
    <form method="post" enctype="multipart/form-data" class="row g-3">
      <input type="hidden" name="add_product" value="1">
      <div class="col-md-3">
        <label class="form-label">Name</label>
        <input name="name" class="form-control" required>
      </div>
      <div class="col-md-3">
        <label class="form-label">Category</label>
        <select name="category_id" class="form-select" required>
          <?php foreach($cats as $c): ?>
            <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2">
        <label class="form-label">Price (<?= htmlspecialchars($site_currency) ?>)</label>
        <input name="price" type="number" step="0.01" class="form-control" required>
      </div>
      <div class="col-md-3">
        <label class="form-label">Image</label>
        <input name="image" type="file" accept="image/*" class="form-control">
      </div>
      <div class="col-md-1 d-flex align-items-end">
        <button class="btn btn-primary w-100">Add</button>
      </div>
    </form>
  </div>
</div>

<!-- Products Table -->
<div class="table-responsive">
  <table class="table align-middle table-hover">
    <thead>
      <tr>
        <th>#</th>
        <th>Image</th>
        <th>Name</th>
        <th>Category</th>
        <th>Price (<?= htmlspecialchars($site_currency) ?>)</th>
        <th class="text-end">Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($items as $it): ?>
        <tr>
          <td><?= $it['id'] ?></td>
          <td>
            <?php if (!empty($it['image']) && file_exists($uploadDir . $it['image'])): ?>
              <img src="<?= $uploadUrl . htmlspecialchars($it['image']) ?>" alt="Image" style="height:50px; object-fit:cover; border-radius:4px;">
            <?php else: ?>
              <span class="text-muted">No Image</span>
            <?php endif; ?>
          </td>
          <td><?= htmlspecialchars($it['name']) ?></td>
          <td><?= htmlspecialchars($it['category_name'] ?? 'N/A') ?></td>
          <td><?= htmlspecialchars($site_currency) ?> <?= number_format($it['price'], 2) ?></td>
          <td class="text-end">
            <a href="product_edit.php?id=<?= $it['id'] ?>" class="btn btn-sm btn-warning me-1">
              <i class="bi bi-pencil"></i> Edit
            </a>
            <form method="post" action="products.php" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this product?');">
              <input type="hidden" name="delete_id" value="<?= $it['id'] ?>">
              <button type="submit" class="btn btn-sm btn-danger">
                <i class="bi bi-trash"></i> Delete
              </button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php
include __DIR__ . '/partials_bottom.php';
ob_end_flush();
?>
