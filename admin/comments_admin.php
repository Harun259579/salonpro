<?php include 'partials_top.php'; ?>
<?php
// Fetch all comments with no reply yet
$comments = $pdo->query("SELECT * FROM comments WHERE admin_reply IS NULL ORDER BY created_at DESC")->fetchAll();

// Handle reply
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reply_submit'])) {
  $stmt = $pdo->prepare("UPDATE comments SET admin_reply = ?, replied_at = NOW() WHERE id = ?");
  $stmt->execute([$_POST['admin_reply'], $_POST['comment_id']]);

  // Insert notification
  $userId = $_POST['comment_user_id'];
  $msg = "Your comment received a reply: " . substr($_POST['admin_reply'], 0, 50) . '...';
  $pdo->prepare("INSERT INTO notifications (user_id, type, message) VALUES (?, 'reply', ?)")
      ->execute([$userId, $msg]);

  header('Location: comments_admin.php');
  exit;
}
?>
<h3>Pending Comments</h3>
<?php foreach ($comments as $c): ?>
  <div class="border rounded p-3 mb-3">
    <div><strong><?= htmlspecialchars($c['content']) ?></strong></div>
    <small>Posted on <?= $c['created_at'] ?> by User ID <?= $c['user_id'] ?></small>

    <form method="post" class="mt-2">
      <input type="hidden" name="comment_id" value="<?= $c['id'] ?>">
      <input type="hidden" name="comment_user_id" value="<?= $c['user_id'] ?>">
      <textarea name="admin_reply" class="form-control" rows="2" required placeholder="Type your reply..."></textarea>
      <button type="submit" name="reply_submit" class="btn btn-success mt-2">Reply</button>
    </form>
  </div>
<?php endforeach; ?>
<?php include 'partials_bottom.php'; ?>
