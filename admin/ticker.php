<?php
// admin/ticker.php
include __DIR__ . '/partials_top.php';

// Handle Add
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add'])) {
  $stmt = $pdo->prepare("INSERT INTO ticker_messages (message, is_active) VALUES (?, ?)");
  $stmt->execute([$_POST['message'], $_POST['is_active'] ?? 0]);
  header("Location: ticker.php?success=1"); exit;
}

// Handle Delete
if (isset($_GET['delete'])) {
  $stmt = $pdo->prepare("DELETE FROM ticker_messages WHERE id = ?");
  $stmt->execute([$_GET['delete']]);
  header("Location: ticker.php?deleted=1"); exit;
}

// Handle Toggle Status
if (isset($_GET['toggle'])) {
  $stmt = $pdo->prepare("UPDATE ticker_messages SET is_active = NOT is_active WHERE id = ?");
  $stmt->execute([$_GET['toggle']]);
  header("Location: ticker.php?updated=1"); exit;
}

// Fetch all messages
$items = $pdo->query("SELECT * FROM ticker_messages ORDER BY created_at DESC")->fetchAll();
?>

<h3 class="mb-3">Manage Ticker Messages</h3>

<?php if (isset($_GET['success'])): ?>
  <div class="alert alert-success">Message added successfully!</div>
<?php elseif (isset($_GET['deleted'])): ?>
  <div class="alert alert-danger">Message deleted.</div>
<?php elseif (isset($_GET['updated'])): ?>
  <div class="alert alert-info">Status updated.</div>
<?php endif; ?>

<div class="card mb-3">
  <div class="card-body">
    <form method="post" class="row g-3">
      <div class="col-md-8">
        <label class="form-label">Message</label>
        <input type="text" name="message" class="form-control" required>
      </div>
      <div class="col-md-2">
        <label class="form-label">Status</label>
        <select name="is_active" class="form-select">
          <option value="1">Active</option>
          <option value="0">Inactive</option>
        </select>
      </div>
      <div class="col-md-2 d-flex align-items-end">
        <button type="submit" name="add" class="btn btn-primary w-100">Add</button>
      </div>
    </form>
  </div>
</div>

<div class="table-responsive">
  <table class="table table-striped align-middle">
    <thead class="table-dark">
      <tr>
        <th>#</th>
        <th>Message</th>
        <th>Status</th>
        <th>Created</th>
        <th>Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($items as $it): ?>
        <tr>
          <td><?= $it['id'] ?></td>
          <td><?= htmlspecialchars($it['message']) ?></td>
          <td>
            <?php if ($it['is_active']): ?>
              <span class="badge bg-success">Active</span>
            <?php else: ?>
              <span class="badge bg-secondary">Inactive</span>
            <?php endif; ?>
          </td>
          <td><?= $it['created_at'] ?></td>
          <td>
            <a href="?toggle=<?= $it['id'] ?>" class="btn btn-sm btn-warning">Toggle</a>
            <a href="?delete=<?= $it['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this message?')">Delete</a>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php include __DIR__ . '/partials_bottom.php'; ?>
