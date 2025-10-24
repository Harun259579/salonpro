<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_admin();

// Handle manual sale or stock addition BEFORE any output
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $product_id = (int)($_POST['product_id'] ?? 0);
    $quantity = (int)($_POST['quantity'] ?? 0);
    $action_type = $_POST['action_type'] ?? '';

    if ($product_id && $quantity) {
        if ($action_type === 'manual_sale') {
            // Subtract stock
            $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id=?")->execute([$quantity, $product_id]);
            // Record in stock history
            $pdo->prepare("INSERT INTO stock_history (product_id, change_quantity, action_type, created_at) VALUES (?, ?, ?, NOW())")
                ->execute([$product_id, -$quantity, 'manual_sale']);
        } elseif ($action_type === 'add_stock') {
            // Add stock
            $pdo->prepare("UPDATE products SET stock = stock + ? WHERE id=?")->execute([$quantity, $product_id]);
            // Record in stock history
            $pdo->prepare("INSERT INTO stock_history (product_id, change_quantity, action_type, created_at) VALUES (?, ?, ?, NOW())")
                ->execute([$product_id, $quantity, 'added']);
        }
        header("Location: stock.php");
        exit; // exit after redirect
    }
}

// Include top partial now
include __DIR__ . '/partials_top.php';

// Fetch all products
$products = $pdo->query("SELECT * FROM products ORDER BY id DESC")->fetchAll();

// Fetch stock history
$history = $pdo->query("SELECT sh.*, p.name AS product_name 
                        FROM stock_history sh 
                        JOIN products p ON p.id = sh.product_id 
                        ORDER BY sh.created_at DESC")->fetchAll();
?>

<h3 class="mb-4 fw-bold text-primary">📦 Product Stock Management</h3>

<!--<div class="mb-3">
    <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addStockModal">Add Stock</button>
    <button class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#manualSaleModal">Manual Sale</button>
</div>-->

<table class="table table-bordered table-hover">
    <thead class="table-primary text-center">
        <tr>
            <th>#</th>
            <th>Product</th>
            <th>Price</th>
            <th>Stock</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($products as $p): ?>
        <tr class="text-center">
            <td><?= $p['id'] ?></td>
            <td><?= htmlspecialchars($p['name']) ?></td>
            <td>৳<?= number_format($p['price'], 2) ?></td>
            <td><?= $p['stock'] ?></td>
            <td>
                <button class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#addStockModal" data-id="<?= $p['id'] ?>" data-name="<?= htmlspecialchars($p['name']) ?>">Add</button>
                <button class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#manualSaleModal" data-id="<?= $p['id'] ?>" data-name="<?= htmlspecialchars($p['name']) ?>">Sold</button>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<h4 class="mt-5">📜 Stock History</h4>
<table class="table table-bordered table-striped">
    <thead class="table-secondary text-center">
        <tr>
            <th>#</th>
            <th>Product</th>
            <th>Change Quantity</th>
            <th>Action Type</th>
            <th>Date</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($history as $h): ?>
        <tr class="text-center">
            <td><?= $h['id'] ?></td>
            <td><?= htmlspecialchars($h['product_name']) ?></td>
            <td><?= $h['change_quantity'] ?></td>
            <td><?= htmlspecialchars(ucfirst(str_replace('_', ' ', $h['action_type']))) ?></td>
            <td><?= date('M d, Y h:i A', strtotime($h['created_at'])) ?></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<!-- Add Stock Modal -->
<div class="modal fade" id="addStockModal" tabindex="-1" aria-labelledby="addStockModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <form method="POST">
      <input type="hidden" name="product_id" id="addStockProductId">
      <input type="hidden" name="action_type" value="add_stock">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="addStockModalLabel">Add Stock</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <p>Product: <strong id="addStockProductName"></strong></p>
          <div class="mb-3">
            <label>Quantity</label>
            <input type="number" name="quantity" class="form-control" min="1" required>
          </div>
        </div>
        <div class="modal-footer">
          <button type="submit" class="btn btn-success">Add</button>
        </div>
      </div>
    </form>
  </div>
</div>

<!-- Manual Sale Modal -->
<div class="modal fade" id="manualSaleModal" tabindex="-1" aria-labelledby="manualSaleModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <form method="POST">
      <input type="hidden" name="product_id" id="manualSaleProductId">
      <input type="hidden" name="action_type" value="manual_sale">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="manualSaleModalLabel">Manual Sale</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <p>Product: <strong id="manualSaleProductName"></strong></p>
          <div class="mb-3">
            <label>Quantity Sold</label>
            <input type="number" name="quantity" class="form-control" min="1" required>
          </div>
        </div>
        <div class="modal-footer">
          <button type="submit" class="btn btn-warning">Record Sale</button>
        </div>
      </div>
    </form>
  </div>
</div>

<script>
    // Fill modals with product data
    const addStockModal = document.getElementById('addStockModal');
    addStockModal.addEventListener('show.bs.modal', event => {
        const button = event.relatedTarget;
        document.getElementById('addStockProductId').value = button.getAttribute('data-id');
        document.getElementById('addStockProductName').textContent = button.getAttribute('data-name');
    });

    const manualSaleModal = document.getElementById('manualSaleModal');
    manualSaleModal.addEventListener('show.bs.modal', event => {
        const button = event.relatedTarget;
        document.getElementById('manualSaleProductId').value = button.getAttribute('data-id');
        document.getElementById('manualSaleProductName').textContent = button.getAttribute('data-name');
    });
</script>

<?php include __DIR__ . '/partials_bottom.php'; ?>
