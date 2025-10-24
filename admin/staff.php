<?php
// admin/staff.php

// --- Bootstrap (protect actions before any output) ---
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_admin();

$uploadDir = __DIR__ . '/uploads/staff/';
$uploadUrl = 'uploads/staff/';

function e($v): string { return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8'); }

$errors = [];
$allowedExt = ['jpg','jpeg','png','gif'];
$maxSize    = 2 * 1024 * 1024; // 2MB

// ------------------ Handle Delete ------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $delId = (int)$_POST['delete_id'];

    // Delete image file if exists
    $stmt = $pdo->prepare("SELECT image FROM staff WHERE id = ?");
    $stmt->execute([$delId]);
    $img = $stmt->fetchColumn();

    if ($img && file_exists($uploadDir . $img)) {
        @unlink($uploadDir . $img);
    }

    // Delete staff from DB
    $stmt = $pdo->prepare("DELETE FROM staff WHERE id = ?");
    $stmt->execute([$delId]);

    header('Location: staff.php?deleted=1');
    exit;
}

// ------------------ Handle Add ------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_staff'])) {
    $name  = trim($_POST['name']  ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $role  = trim($_POST['role']  ?? '');
    $imageName = null;

    if ($name === '' || $email === '' || $role === '') {
        $errors[] = 'Name, email and role are required.';
    }

    // Image upload (optional)
    if (!empty($_FILES['image']['name'])) {
        if (!is_dir($uploadDir)) { mkdir($uploadDir, 0755, true); }

        $ext  = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        $size = (int)($_FILES['image']['size'] ?? 0);
        $tmp  = $_FILES['image']['tmp_name'];

        if (!in_array($ext, $allowedExt, true)) {
            $errors[] = 'Invalid image type. Allowed: ' . implode(', ', $allowedExt);
        } elseif ($size > $maxSize) {
            $errors[] = 'Image must be under 2MB.';
        } else {
            $imageName = uniqid('staff_', true) . '.' . $ext;
            if (!move_uploaded_file($tmp, $uploadDir . $imageName)) {
                $errors[] = 'Failed to upload the image.';
            }
        }
    }

    if (!$errors) {
        $stmt = $pdo->prepare("INSERT INTO staff (name, email, phone, role, image) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$name, $email, $phone, $role, $imageName]);

        header('Location: staff.php?added=1');
        exit;
    }
}

// ------------------ Handle Edit (in the same page) ------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_staff'])) {
    $id    = (int)($_POST['id'] ?? 0);
    $name  = trim($_POST['name']  ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $role  = trim($_POST['role']  ?? '');

    if ($id <= 0) { $errors[] = 'Invalid staff ID.'; }
    if ($name === '' || $email === '' || $role === '') {
        $errors[] = 'Name, email and role are required.';
    }

    // Fetch current image to keep/replace
    $stmt = $pdo->prepare("SELECT image FROM staff WHERE id = ?");
    $stmt->execute([$id]);
    $currentImage = $stmt->fetchColumn();
    $imageName = $currentImage;

    // Optional new image
    if (!empty($_FILES['image']['name'])) {
        if (!is_dir($uploadDir)) { mkdir($uploadDir, 0755, true); }

        $ext  = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        $size = (int)($_FILES['image']['size'] ?? 0);
        $tmp  = $_FILES['image']['tmp_name'];

        if (!in_array($ext, $allowedExt, true)) {
            $errors[] = 'Invalid image type. Allowed: ' . implode(', ', $allowedExt);
        } elseif ($size > $maxSize) {
            $errors[] = 'Image must be under 2MB.';
        } else {
            // Save new file
            $newName = uniqid('staff_', true) . '.' . $ext;
            if (!move_uploaded_file($tmp, $uploadDir . $newName)) {
                $errors[] = 'Failed to upload the image.';
            } else {
                // Delete old image if existed
                if ($currentImage && file_exists($uploadDir . $currentImage)) {
                    @unlink($uploadDir . $currentImage);
                }
                $imageName = $newName;
            }
        }
    }

    if (!$errors) {
        $stmt = $pdo->prepare("UPDATE staff SET name = ?, email = ?, phone = ?, role = ?, image = ? WHERE id = ?");
        $stmt->execute([$name, $email, $phone, $role, $imageName, $id]);

        // Redirect to avoid resubmission and to close modal cleanly on refresh
        header('Location: staff.php?updated=1');
        exit;
    }
}

// ------------------ Fetch Staff ------------------
$staffList = $pdo->query("SELECT * FROM staff ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);

// Render page
include __DIR__ . '/partials_top.php';
?>

<h3 class="mb-3">Staff Management</h3>

<?php if (!empty($errors)): ?>
  <div class="alert alert-danger">
    <ul class="mb-0">
      <?php foreach ($errors as $er): ?>
        <li><?= e($er) ?></li>
      <?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>

<!-- Add Staff Form -->
<div class="card mb-4 shadow-sm">
  <div class="card-body">
    <form method="post" enctype="multipart/form-data" class="row g-3">
      <input type="hidden" name="add_staff" value="1">
      <div class="col-md-3">
        <label class="form-label">Name</label>
        <input name="name" class="form-control" required>
      </div>
      <div class="col-md-3">
        <label class="form-label">Email</label>
        <input name="email" type="email" class="form-control" required>
      </div>
      <div class="col-md-2">
        <label class="form-label">Phone</label>
        <input name="phone" class="form-control">
      </div>
      <div class="col-md-2">
        <label class="form-label">Role</label>
        <input name="role" class="form-control" required>
      </div>
      <div class="col-md-2">
        <label class="form-label">Image</label>
        <input name="image" type="file" accept="image/*" class="form-control">
      </div>
      <div class="col-12 text-end">
        <button class="btn btn-primary">Add Staff</button>
      </div>
    </form>
  </div>
</div>

<!-- Staff Table -->
<div class="table-responsive">
  <table class="table table-hover align-middle shadow-sm">
    <thead class="table-light">
      <tr>
        <th>#</th>
        <th>Image</th>
        <th>Name</th>
        <th>Email</th>
        <th>Phone</th>
        <th>Role</th>
        <th>Created At</th>
        <th class="text-end">Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($staffList as $staff): ?>
        <tr>
          <td><?= (int)$staff['id'] ?></td>
          <td>
            <?php if (!empty($staff['image']) && file_exists($uploadDir . $staff['image'])): ?>
              <img src="<?= $uploadUrl . e($staff['image']) ?>" alt="Staff Image" style="height:50px; width:50px; object-fit:cover; border-radius:50%;">
            <?php else: ?>
              <span class="text-muted">No Image</span>
            <?php endif; ?>
          </td>
          <td><?= e($staff['name'] ?? '') ?></td>
          <td><?= e($staff['email'] ?? '') ?></td>
          <td><?= e($staff['phone'] ?? '') ?></td>
          <td><?= e($staff['role'] ?? '') ?></td>
          <td><?= e($staff['created_at'] ?? '') ?></td>
          <td class="text-end">
            <!-- Edit Button -->
            <button class="btn btn-sm btn-warning me-1" data-bs-toggle="modal" data-bs-target="#editModal<?= (int)$staff['id'] ?>">
              <i class="bi bi-pencil"></i> Edit
            </button>

            <!-- Delete Button -->
            <button class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#deleteModal<?= (int)$staff['id'] ?>">
              <i class="bi bi-trash"></i> Delete
            </button>
          </td>
        </tr>

        <!-- Edit Modal -->
        <div class="modal fade" id="editModal<?= (int)$staff['id'] ?>" tabindex="-1" aria-hidden="true">
          <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4 shadow-sm p-4">
              <form method="post" enctype="multipart/form-data" action="staff.php">
                <input type="hidden" name="edit_staff" value="1">
                <input type="hidden" name="id" value="<?= (int)$staff['id'] ?>">
                <div class="modal-header border-0 pb-0">
                  <h5 class="modal-title">Edit Staff - <?= e($staff['name'] ?? '') ?></h5>
                  <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body pt-2">
                  <div class="mb-3">
                    <label class="form-label">Name</label>
                    <input name="name" type="text" class="form-control" value="<?= e($staff['name'] ?? '') ?>" required>
                  </div>
                  <div class="mb-3">
                    <label class="form-label">Email</label>
                    <input name="email" type="email" class="form-control" value="<?= e($staff['email'] ?? '') ?>" required>
                  </div>
                  <div class="mb-3">
                    <label class="form-label">Phone</label>
                    <input name="phone" type="text" class="form-control" value="<?= e($staff['phone'] ?? '') ?>">
                  </div>
                  <div class="mb-3">
                    <label class="form-label">Role</label>
                    <input name="role" type="text" class="form-control" value="<?= e($staff['role'] ?? '') ?>" required>
                  </div>
                  <div class="mb-3">
                    <label class="form-label">Current Image</label><br>
                    <?php if (!empty($staff['image']) && file_exists($uploadDir . $staff['image'])): ?>
                      <img src="<?= $uploadUrl . e($staff['image']) ?>" alt="Staff Image" style="height:80px; width:80px; object-fit:cover; border-radius:50%;">
                    <?php else: ?>
                      <span class="text-muted">No Image</span>
                    <?php endif; ?>
                  </div>
                  <div class="mb-3">
                    <label class="form-label">Change Image</label>
                    <input name="image" type="file" accept="image/*" class="form-control">
                    <small class="text-muted d-block mt-1">Allowed: jpg, jpeg, png, gif. Max 2MB.</small>
                  </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                  <button type="submit" class="btn btn-success">Save Changes</button>
                  <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                </div>
              </form>
            </div>
          </div>
        </div>

        <!-- Delete Modal -->
        <div class="modal fade" id="deleteModal<?= (int)$staff['id'] ?>" tabindex="-1" aria-hidden="true">
          <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4 shadow-sm p-4">
              <form method="post" action="staff.php">
                <input type="hidden" name="delete_id" value="<?= (int)$staff['id'] ?>">
                <div class="modal-header border-0 pb-0">
                  <h5 class="modal-title">Confirm Delete</h5>
                  <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body pt-2">
                  Are you sure you want to delete staff: <strong><?= e($staff['name'] ?? '') ?></strong>?
                </div>
                <div class="modal-footer border-0 pt-0">
                  <button type="submit" class="btn btn-danger">Delete</button>
                  <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                </div>
              </form>
            </div>
          </div>
        </div>

      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php include __DIR__ . '/partials_bottom.php'; ?>
