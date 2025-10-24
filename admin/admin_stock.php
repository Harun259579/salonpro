<?php
include __DIR__ . '/../config/config.php';
include __DIR__ . '/../config/db.php';
include __DIR__ . '/partials_top.php';

require_admin(); // Make sure only admin can access

// Handle Add / Subtract Stock
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $product_id = (int)$_POST['product_id'];
    $quantity = (int)$_POST['quantity'];
    $action = $_POST['action']; // add or subtract
    $note = trim($_POST['note'] ?? '');

    if ($quantity > 0) {
        if ($action === 'add') {
            // Update product stock
            $stmt = $pdo->prepare("UPDATE products SET stock = stock + ? WHERE id = ?");
            $stmt->execute([$quantity, $product_id]);

            // Log in stock_history
            $stmt = $pdo->prepare("INSERT INTO stock_history (product_id, quantity, type, note) VALUES (?, ?, 'manual_add', ?)");
            $stmt->execute([$product_id, $quantity, $note]);
        } elseif ($action === 'subtract') {
            // Check current stock
            $stmt = $pdo->prepare("SELECT stock FROM products WHERE id = ?");
            $stmt->execute([$product_id]);
            $current_stock = (int)$stmt->fetchColumn();

            if ($current_stock >= $quantity) {
                $stmt = $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");
                $stmt->execute([$quantity, $product_id]);

                $stmt = $pdo->prepare("INSERT INTO stock_history (product_id, quantity, type, note) VALUES (?, ?, 'manual_subtract', ?)");
                $stmt->execute([$product_id, $quantity, $note]);
            } else {
                $error = "Cannot subtract more than available stock ($current_stock).";
            }
        }
    } else {
        $error = "Quantity must be greater than 0.";
    }
}

// Fetch products with stock
$products = $pdo->query("SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON c.id = p.category_id ORDER BY p.name")->fetchAll();

// Fetch stock history
$stock_history = $pdo->query("SELECT sh.*, p.name AS product_name FROM stock_history sh JOIN products p ON p.id = sh.product_id ORDER BY sh.created_at DESC LIMIT 50")->fetchAll();
?>

<h3 class="mb-4 fw-bold text-primary">📦 Product Stock Management</h3>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<!-- Products Table -->
<div class="table-responsive mb-5">
    <table class="table table-bordered table-hover align-middle">
        <thead class="table-primary text-center">
            <tr>
                <th>#</th>
                <th>Product</th>
                <th>Category</th>
                <th>Price</th>
                <th>Stock</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($products as $p): ?>
            <tr>
                <td class="text-center"><?= $p['id'] ?></td>
                <td><?= htmlspecialchars($p['name']) ?></td>
                <td><?= htmlspecialchars($p['category_name'] ?? '-') ?></td>
                <td>৳<?= number_format($p['price'],2) ?></td>
                <td class="fw-bold text-center"><?= $p['stock'] ?></td>
                <td class="text-center">
                    <button class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#addStockModal" data-id="<?= $p['id'] ?>" data-name="<?= htmlspecialchars($p['name']) ?>">Add</button>
                    <button class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#subtractStockModal" data-id="<?= $p['id'] ?>" data-name="<?= htmlspecialchars($p['name']) ?>">Subtract</button>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Stock History -->
<h4 class="mb-3 fw-bold text-secondary">📜 Stock History (Last 50)</h4>
<div class="table-responsive">
    <table class="table table-striped table-bordered align-middle">
        <thead class="table-light text-center">
            <tr>
                <th>#</th>
                <th>Product</th>
                <th>Quantity</th>
                <th>Type</th>
                <th>Note</th>
                <th>Date</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($stock_history as $sh): ?>
            <tr>
                <td class="text-center"><?= $sh['id'] ?></td>
                <td><?= htmlspecialchars($sh['product_name']) ?></td>
                <td class="text-center"><?= $sh['quantity'] ?></td>
                <td class="text-center"><?= ucfirst(str_replace('_',' ',$sh['type'])) ?></td>
                <td><?= htmlspecialchars($sh['note']) ?></td>
                <td><?= date('M d, Y h:i A', strtotime($sh['created_at'])) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Add Stock Modal -->
<div class="modal fade" id="addStockModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <form method="post" class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Add Stock</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="product_id" id="addProductId">
        <div class="mb-3">
            <label>Product</label>
            <input type="text" class="form-control" id="addProductName" disabled>
        </div>
        <div class="mb-3">
            <label>Quantity</label>
            <input type="number" name="quantity" class="form-control" min="1" required>
        </div>
        <div class="mb-3">
            <label>Note</label>
            <input type="text" name="note" class="form-control" placeholder="Optional">
        </div>
        <input type="hidden" name="action" value="add">
      </div>
      <div class="modal-footer">
        <button type="submit" class="btn btn-success">Add Stock</button>
      </div>
    </form>
  </div>
</div>

<!-- Subtract Stock Modal -->
<div class="modal fade" id="subtractStockModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <form method="post" class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Subtract Stock</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="product_id" id="subtractProductId">
        <div class="mb-3">
            <label>Product</label>
            <input type="text" class="form-control" id="subtractProductName" disabled>
        </div>
        <div class="mb-3">
            <label>Quantity</label>
            <input type="number" name="quantity" class="form-control" min="1" required>
        </div>
        <div class="mb-3">
            <label>Note</label>
            <input type="text" name="note" class="form-control" placeholder="Optional">
        </div>
        <input type="hidden" name="action" value="subtract">
      </div>
      <div class="modal-footer">
        <button type="submit" class="btn btn-warning">Subtract Stock</button>
      </div>
    </form>
  </div>
</div>

<script>
var addModal = document.getElementById('addStockModal')
addModal.addEventListener('show.bs.modal', function (event) {
  var button = event.relatedTarget
  document.getElementById('addProductId').value = button.getAttribute('data-id')
  document.getElementById('addProductName').value = button.getAttribute('data-name')
})

var subtractModal = document.getElementById('subtractStockModal')
subtractModal.addEventListener('show.bs.modal', function (event) {
  var button = event.relatedTarget
  document.getElementById('subtractProductId').value = button.getAttribute('data-id')
  document.getElementById('subtractProductName').value = button.getAttribute('data-name')
})
</script>

<?php include __DIR__ . '/partials_bottom.php'; ?>
