<?php include 'partials_top.php'; ?>
<?php
$userId = $_SESSION['user_id']; // assume user logged in
// Handle comment submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['comment_submit'])) {
  $stmt = $pdo->prepare("INSERT INTO comments (user_id, content) VALUES (?, ?)");
  $stmt->execute([$userId, $_POST['content']]);
  header('Location: comments.php');
  exit;
}

// Fetch user’s comments
$comments = $pdo->prepare("SELECT * FROM comments WHERE user_id = ? ORDER BY created_at DESC");
$comments->execute([$userId]);
$comments = $comments->fetchAll();

// Fetch notifications
$notes = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? AND is_read = 0 ORDER BY created_at DESC");
$notes->execute([$userId]);
$notes = $notes->fetchAll();
?>
<h3>Comments</h3>

<?php if ($notes): ?>
  <div class="alert alert-info">
    <h5>Notifications</h5>
    <ul class="mb-0">
      <?php foreach ($notes as $n): ?>
        <li><?= htmlspecialchars($n['message']) ?></li>
      <?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>

<form method="post">
  <textarea name="content" class="form-control" rows="3" required placeholder="Say something..."></textarea>
  <button type="submit" name="comment_submit" class="btn btn-primary mt-2">Comment</button>
</form>

<hr>

<?php foreach ($comments as $c): ?>
  <div class="mb-4">
    <div><strong>Commented:</strong> <?= htmlspecialchars($c['content']) ?></div>
    <small class="text-muted"><?= $c['created_at'] ?></small>
    <?php if ($c['admin_reply']): ?>
      <div class="card mt-2">
        <div class="card-body bg-light">
          <strong>Admin replied:</strong> <?= htmlspecialchars($c['admin_reply']) ?>
          <br><small class="text-muted"><?= $c['replied_at'] ?></small>
        </div>
      </div>
    <?php endif; ?>
  </div>
<?php endforeach; ?>

<?php include 'partials_bottom.php'; ?>
