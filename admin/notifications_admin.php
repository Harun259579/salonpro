<?php
// admin/notifications_admin.php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_admin();

include __DIR__ . '/partials_top.php';

// Mark as read
if (isset($_POST['mark_read_id'])) {
    $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE id = ?")
        ->execute([(int)$_POST['mark_read_id']]);
    header('Location: notifications_admin.php');
    exit;
}

// Delete
if (isset($_POST['delete_id'])) {
    $pdo->prepare("DELETE FROM notifications WHERE id = ?")
        ->execute([(int)$_POST['delete_id']]);
    header('Location: notifications_admin.php');
    exit;
}

// Reply
if (isset($_POST['reply_id'], $_POST['reply'])) {
    $id = (int)$_POST['reply_id'];
    $reply = trim($_POST['reply']);
    if ($reply) {
        $pdo->prepare("UPDATE notifications SET reply = ?, replied_at = NOW() WHERE id = ?")
            ->execute([$reply, $id]);

        // Optional: email reply to user if available
        $stmt = $pdo->prepare("SELECT u.email FROM notifications n 
                               LEFT JOIN users u ON u.id = n.user_id 
                               WHERE n.id = ?");
        $stmt->execute([$id]);
        $user = $stmt->fetch();
        if ($user && !empty($user['email'])) {
            mail($user['email'], "Reply from SalonPro", $reply, "From: support@salonpro.com\r\n");
        }

        header('Location: notifications_admin.php');
        exit;
    }
}

// Fetch notifications
$notes = $pdo->query("
  SELECT n.id,
         u.name AS user_name,
         u.email AS user_email,
         n.type,
         n.message,
         n.reply,
         n.is_read,
         n.created_at,
         n.replied_at
  FROM notifications n
  LEFT JOIN users u ON n.user_id = u.id
  ORDER BY n.created_at DESC
")->fetchAll();
?>

<h3 class="mb-4">Admin Notifications</h3>
<table class="table table-hover align-middle">
  <thead>
    <tr>
      <th>ID</th>
      <th>User</th>
      <th>Message</th>
      <th>Reply</th>
      <th>Status</th>
      <th>Time</th>
      <th class="text-end">Actions</th>
    </tr>
  </thead>
  <tbody>
    <?php if ($notes): ?>
      <?php foreach ($notes as $n): ?>
        <tr>
          <td><?= $n['id'] ?></td>
          <td>
            <?= htmlspecialchars($n['user_name'] ?? 'Guest') ?><br>
            <small class="text-muted"><?= htmlspecialchars($n['user_email'] ?? '-') ?></small>
          </td>
          <td><?= nl2br(htmlspecialchars($n['message'])) ?></td>
          <td>
            <?php if ($n['reply']): ?>
              <span class="text-success"><?= nl2br(htmlspecialchars($n['reply'])) ?></span><br>
              <small class="text-muted"><?= $n['replied_at'] ? date('Y-m-d H:i', strtotime($n['replied_at'])) : '' ?></small>
            <?php else: ?>
              <form method="post">
                <input type="hidden" name="reply_id" value="<?= $n['id'] ?>">
                <textarea name="reply" class="form-control form-control-sm mb-2" rows="2" required></textarea>
                <button class="btn btn-sm btn-primary">Send Reply</button>
              </form>
            <?php endif; ?>
          </td>
          <td>
            <span class="badge <?= $n['is_read'] ? 'bg-secondary' : 'bg-primary' ?>">
              <?= $n['is_read'] ? 'Read' : 'Unread' ?>
            </span>
          </td>
          <td><?= date('Y-m-d H:i', strtotime($n['created_at'])) ?></td>
          <td class="text-end">
            <?php if (!$n['is_read']): ?>
              <form method="post" class="d-inline">
                <input type="hidden" name="mark_read_id" value="<?= $n['id'] ?>">
                <button class="btn btn-sm btn-success">Mark Read</button>
              </form>
            <?php endif; ?>
            <form method="post" class="d-inline">
              <input type="hidden" name="delete_id" value="<?= $n['id'] ?>">
              <button class="btn btn-sm btn-danger">Delete</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    <?php else: ?>
      <tr><td colspan="7" class="text-center text-muted">No notifications yet.</td></tr>
    <?php endif; ?>
  </tbody>
</table>

<?php include __DIR__ . '/partials_bottom.php'; ?>
