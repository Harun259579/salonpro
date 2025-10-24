<?php
include __DIR__ . '/partials_top.php';
$userId = $_SESSION['user_id'] ?? 0;

// Mark as read if viewed
if (isset($_GET['id'])) {
    $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
    $stmt->execute([(int)$_GET['id'], $userId]);
}

// Fetch all notifications
$stmt = $pdo->prepare("SELECT id, type, message, is_read, created_at FROM notifications WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$userId]);
$notes = $stmt->fetchAll();
?>

<h3 class="mb-4">Your Notifications</h3>
<div class="list-group">
  <?php foreach ($notes as $n): ?>
    <a href="notifications_user.php?id=<?= $n['id'] ?>" class="list-group-item list-group-item-action<?= $n['is_read'] ? '' : ' list-group-item-primary' ?>">
      <div class="d-flex w-100 justify-content-between">
        <strong><?= htmlspecialchars($n['type']) ?></strong>
        <small><?= htmlspecialchars(date('Y-m-d H:i', strtotime($n['created_at']))) ?></small>
      </div>
      <p class="mb-1"><?= htmlspecialchars($n['message']) ?></p>
    </a>
  <?php endforeach; ?>
  <?php if (empty($notes)): ?>
    <div class="list-group-item text-center text-muted">No notifications found.</div>
  <?php endif; ?>
</div>

<?php include __DIR__ . '/partials_bottom.php'; ?>
