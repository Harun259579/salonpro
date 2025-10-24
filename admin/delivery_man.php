<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_admin();

// Handle Add/Edit/Delete actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add') {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $status = ($_POST['status'] ?? 'inactive') === 'active' ? 'active' : 'inactive';

        if ($name && $email) {
            $stmt = $pdo->prepare("INSERT INTO delivery_men (name, email, phone, status, created_at) 
                                   VALUES (?, ?, ?, ?, NOW())");
            $stmt->execute([$name, $email, $phone, $status]);
        }
    }

    if ($action === 'edit') {
        $id = (int)($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $status = ($_POST['status'] ?? 'inactive') === 'active' ? 'active' : 'inactive';

        if ($id && $name && $email) {
            $stmt = $pdo->prepare("UPDATE delivery_men SET name=?, email=?, phone=?, status=? WHERE id=?");
            $stmt->execute([$name, $email, $phone, $status, $id]);
        }
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id) {
            $stmt = $pdo->prepare("DELETE FROM delivery_men WHERE id=?");
            $stmt->execute([$id]);
        }
    }

    // Redirect to avoid form resubmission
    header('Location: delivery_man.php');
    exit;
}

// Fetch all delivery men
$delivery_men = $pdo->query("SELECT * FROM delivery_men ORDER BY id DESC")->fetchAll();
?>

<?php include __DIR__ . '/partials_top.php'; ?>

<h3 class="mb-4 fw-bold text-primary">🚚 Delivery Men</h3>

<!-- Add Delivery Man Button -->
<button class="btn btn-primary mb-3" data-bs-toggle="modal" data-bs-target="#addDeliveryModal">
    <i class="bi bi-plus-circle"></i> Add Delivery Man
</button>

<!-- Delivery Men Table -->
<div class="table-responsive">
    <table class="table table-hover table-bordered align-middle shadow-sm">
        <thead class="table-primary text-center">
            <tr>
                <th>#</th>
                <th>Name</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Status</th>
                <th>Created At</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody class="table-group-divider">
            <?php foreach ($delivery_men as $dm): ?>
                <tr>
                    <td class="text-center"><?= $dm['id'] ?></td>
                    <td><?= htmlspecialchars($dm['name']) ?></td>
                    <td><?= htmlspecialchars($dm['email']) ?></td>
                    <td><?= htmlspecialchars($dm['phone']) ?></td>
                    <td>
                        <span class="badge bg-<?= $dm['status'] === 'active' ? 'success' : 'secondary' ?>">
                            <?= htmlspecialchars(ucfirst($dm['status'])) ?>
                        </span>
                    </td>
                    <td><?= date('M d, Y h:i A', strtotime($dm['created_at'])) ?></td>
                    <td class="text-center">
                        <!-- Edit Button -->
                        <button class="btn btn-sm btn-warning" data-bs-toggle="modal" 
                                data-bs-target="#editDeliveryModal<?= $dm['id'] ?>">
                            <i class="bi bi-pencil"></i>
                        </button>
                        <!-- Delete Button -->
                        <form method="post" class="d-inline">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= $dm['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-danger" 
                                    onclick="return confirm('Are you sure?')">
                                <i class="bi bi-trash"></i>
                            </button>
                        </form>
                    </td>
                </tr>

                <!-- Edit Modal -->
                <div class="modal fade" id="editDeliveryModal<?= $dm['id'] ?>" tabindex="-1">
                  <div class="modal-dialog">
                    <form method="post" class="modal-content">
                        <input type="hidden" name="action" value="edit">
                        <input type="hidden" name="id" value="<?= $dm['id'] ?>">
                        <div class="modal-header">
                            <h5 class="modal-title">Edit Delivery Man</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <div class="mb-3">
                                <label>Name</label>
                                <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($dm['name']) ?>" required>
                            </div>
                            <div class="mb-3">
                                <label>Email</label>
                                <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($dm['email']) ?>" required>
                            </div>
                            <div class="mb-3">
                                <label>Phone</label>
                                <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($dm['phone']) ?>">
                            </div>
                            <div class="mb-3">
                                <label>Status</label>
                                <select name="status" class="form-select">
                                    <option value="active" <?= $dm['status']==='active'?'selected':'' ?>>Active</option>
                                    <option value="inactive" <?= $dm['status']==='inactive'?'selected':'' ?>>Inactive</option>
                                </select>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                            <button type="submit" class="btn btn-warning">Update</button>
                        </div>
                    </form>
                  </div>
                </div>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Add Modal -->
<div class="modal fade" id="addDeliveryModal" tabindex="-1">
  <div class="modal-dialog">
    <form method="post" class="modal-content">
        <input type="hidden" name="action" value="add">
        <div class="modal-header">
            <h5 class="modal-title">Add Delivery Man</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
            <div class="mb-3">
                <label>Name</label>
                <input type="text" name="name" class="form-control" required>
            </div>
            <div class="mb-3">
                <label>Email</label>
                <input type="email" name="email" class="form-control" required>
            </div>
            <div class="mb-3">
                <label>Phone</label>
                <input type="text" name="phone" class="form-control">
            </div>
            <div class="mb-3">
                <label>Status</label>
                <select name="status" class="form-select">
                    <option value="active">Active</option>
                    <option value="inactive" selected>Inactive</option>
                </select>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            <button type="submit" class="btn btn-primary">Add</button>
        </div>
    </form>
  </div>
</div>

<?php include __DIR__ . '/partials_bottom.php'; ?>
