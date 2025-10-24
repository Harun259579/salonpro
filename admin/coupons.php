<?php
// Start output buffering to prevent "headers already sent" issues
ob_start();

include __DIR__ . '/partials_top.php';

// ----------------------
// Handle POST Actions
// ----------------------

// Handle Delete
if (isset($_POST['delete_id'])) {
    $delId = (int)$_POST['delete_id'];
    $stmt = $pdo->prepare("DELETE FROM coupons WHERE id = ?");
    $stmt->execute([$delId]);
    header('Location: coupons.php');
    exit;
}

// Handle Edit
if (isset($_POST['edit_id'])) {
    $editId = (int)$_POST['edit_id'];
    $stmt = $pdo->prepare("UPDATE coupons SET code = ?, type = ?, amount = ?, min_order = ? WHERE id = ?");
    $stmt->execute([
        $_POST['code'],
        $_POST['type'],
        $_POST['amount'],
        $_POST['min_order'],
        $editId
    ]);
    header('Location: coupons.php');
    exit;
}

// Handle Add
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_coupon'])) {
    $stmt = $pdo->prepare("INSERT INTO coupons (code, type, amount, min_order) VALUES (?, ?, ?, ?)");
    $stmt->execute([$_POST['code'], $_POST['type'], $_POST['amount'], $_POST['min_order']]);
    header('Location: coupons.php');
    exit;
}

// ----------------------
// Fetch coupons
// ----------------------
$items = $pdo->query("SELECT * FROM coupons ORDER BY id DESC")->fetchAll();
?>

<h3 class="mb-3">Coupons</h3>

<!-- Add Coupon Form -->
<div class="card mb-3">
  <div class="card-body">
    <form method="post" class="row g-3">
      <input type="hidden" name="add_coupon" value="1">
      <div class="col-md-3">
        <label class="form-label">Code</label>
        <input name="code" class="form-control" required>
      </div>
      <div class="col-md-3">
        <label class="form-label">Type (percent|fixed)</label>
        <input name="type" class="form-control" required placeholder="percent or fixed">
      </div>
      <div class="col-md-3">
        <label class="form-label">Amount</label>
        <input name="amount" type="number" step="0.01" class="form-control" required>
      </div>
      <div class="col-md-3">
        <label class="form-label">Min Order</label>
        <input name="min_order" type="number" step="0.01" class="form-control" required>
      </div>
      <div class="col-12 text-end">
        <button class="btn btn-primary">Add Coupon</button>
      </div>
    </form>
  </div>
</div>

<!-- Coupons Table -->
<div class="table-responsive">
  <table class="table align-middle table-hover">
    <thead>
      <tr>
        <th>#</th>
        <th>Code</th>
        <th>Type</th>
        <th>Amount</th>
        <th>Min Order</th>
        <th class="text-end">Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($items as $it): ?>
      <tr>
        <td><?= $it['id'] ?></td>
        <td><?= htmlspecialchars($it['code']) ?></td>
        <td><?= htmlspecialchars($it['type']) ?></td>
        <td><?= htmlspecialchars($it['amount']) ?></td>
        <td><?= htmlspecialchars($it['min_order']) ?></td>
        <td class="text-end">
          <!-- Edit button -->
          <button class="btn btn-sm btn-warning me-1" data-bs-toggle="modal" data-bs-target="#editModal<?= $it['id'] ?>">
            <i class="bi bi-pencil"></i> Edit
          </button>
          <!-- Delete button -->
          <button class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#deleteModal<?= $it['id'] ?>">
            <i class="bi bi-trash"></i> Delete
          </button>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<!-- Modals (placed outside table) -->
<?php foreach ($items as $it): ?>

<!-- Edit Modal -->
<div class="modal fade" id="editModal<?= $it['id'] ?>" tabindex="-1" aria-labelledby="editModalLabel<?= $it['id'] ?>" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form method="post" class="modal-content">
      <input type="hidden" name="edit_id" value="<?= $it['id'] ?>">
      <div class="modal-header">
        <h5 class="modal-title" id="editModalLabel<?= $it['id'] ?>">Edit Coupon #<?= $it['id'] ?></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div class="mb-3">
          <label class="form-label">Code</label>
          <input name="code" type="text" class="form-control" required value="<?= htmlspecialchars($it['code']) ?>">
        </div>
        <div class="mb-3">
          <label class="form-label">Type (percent|fixed)</label>
          <input name="type" type="text" class="form-control" required value="<?= htmlspecialchars($it['type']) ?>">
        </div>
        <div class="mb-3">
          <label class="form-label">Amount</label>
          <input name="amount" type="number" step="0.01" class="form-control" required value="<?= htmlspecialchars($it['amount']) ?>">
        </div>
        <div class="mb-3">
          <label class="form-label">Min Order</label>
          <input name="min_order" type="number" step="0.01" class="form-control" required value="<?= htmlspecialchars($it['min_order']) ?>">
        </div>
      </div>
      <div class="modal-footer">
        <button type="submit" class="btn btn-success">Save Changes</button>
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
      </div>
    </form>
  </div>
</div>

<!-- Delete Modal -->
<div class="modal fade" id="deleteModal<?= $it['id'] ?>" tabindex="-1" aria-labelledby="deleteModalLabel<?= $it['id'] ?>" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form method="post" class="modal-content">
      <input type="hidden" name="delete_id" value="<?= $it['id'] ?>">
      <div class="modal-header">
        <h5 class="modal-title" id="deleteModalLabel<?= $it['id'] ?>">Confirm Delete</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        Are you sure you want to delete coupon: <strong><?= htmlspecialchars($it['code']) ?></strong>?
      </div>
      <div class="modal-footer">
        <button type="submit" class="btn btn-danger">Delete</button>
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
      </div>
    </form>
  </div>
</div>

<?php endforeach; ?>

<?php
include __DIR__ . '/partials_bottom.php';
// Flush output buffer
ob_end_flush();
?>
