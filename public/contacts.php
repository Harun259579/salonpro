<?php
// public/contacts.php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php'; 
require_once __DIR__ . '/../config/settings.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$error = '';
$success = '';

// Theming / settings
$primaryColor = setting('primary_color', '#0d6efd');
$secondary    = setting('secondary_color', '') ?: $primaryColor;

$salonName    = trim((string) setting('salon_name', ''));
$address      = trim((string) setting('address', ''));
$phone        = trim((string) setting('phone', ''));
$siteEmail    = trim((string) setting('email', ''));
$facebook     = trim((string) setting('facebook', ''));
$instagram    = trim((string) setting('instagram', ''));
$twitter      = trim((string) setting('twitter', ''));
$workingHours = trim((string) setting('working_hours', ''));

$mapEnabled   = setting('map_enabled', '1') === '1';
$mapZoom      = (int) setting('map_zoom', 15);
if ($mapZoom < 1 || $mapZoom > 20) $mapZoom = 15;

// Handle form submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name    = trim($_POST['name'] ?? '');
    $email   = trim($_POST['email'] ?? '');
    $message = trim($_POST['message'] ?? '');
    $userId  = $_SESSION['user_id'] ?? null;

    if ($name === '' || $email === '' || $message === '') {
        $error = 'Please fill in all fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email address.';
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO notifications (user_id, type, message, is_read, created_at)
            VALUES (?, 'contact', ?, 0, NOW())
        ");
        if ($stmt->execute([$userId, $message])) {
            $success = 'Thank you for contacting us! We will reply soon.';
            $name = $email = $message = '';
        } else {
            $error = 'Failed to send your message. Try again later.';
        }
    }
}

include __DIR__ . '/partials/header.php';
?>
<style>
  :root {
    --primary-color: <?= e($primaryColor) ?>;
    --secondary-color: <?= e($secondary) ?>;
  }
  .btn-gradient {
    background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
    border: none;
    color: #fff;
    font-weight: 600;
    border-radius: 30px;
    padding: 0.6rem 1.5rem;
    transition: all 0.3s ease;
  }
  .btn-gradient:hover { transform: translateY(-2px); opacity: 0.9; }
  .contact-card { border-radius: 16px; box-shadow: 0 6px 20px rgba(0,0,0,0.06); }
  .contact-label { font-weight: 600; color: #555; min-width: 140px; }
  .contact-title { font-weight: 700; }
  .social-links a { text-decoration: none; }
</style>

<div class="container py-5">
  <h1 class="mb-2 contact-title">Contact Us</h1>
  <?php if ($salonName): ?>
    <p class="text-muted mb-4"><?= e($salonName) ?></p>
  <?php endif; ?>

  <?php if ($error): ?>
    <div class="alert alert-danger"><?= e($error) ?></div>
  <?php elseif ($success): ?>
    <div class="alert alert-success"><?= e($success) ?></div>
  <?php endif; ?>

  <div class="card contact-card mb-4">
    <div class="card-body">
      <?php if ($address !== ''): ?>
        <div class="d-flex flex-wrap align-items-center mb-2">
          <div class="contact-label">Address</div>
          <div><?= e($address) ?></div>
        </div>
      <?php endif; ?>

      <?php if ($phone !== ''): ?>
        <div class="d-flex flex-wrap align-items-center mb-2">
          <div class="contact-label">Phone</div>
          <div><a href="tel:<?= e($phone) ?>"><?= e($phone) ?></a></div>
        </div>
      <?php endif; ?>

      <?php if ($siteEmail !== ''): ?>
        <div class="d-flex flex-wrap align-items-center mb-2">
          <div class="contact-label">Email</div>
          <div><a href="mailto:<?= e($siteEmail) ?>"><?= e($siteEmail) ?></a></div>
        </div>
      <?php endif; ?>

      <?php if ($workingHours !== ''): ?>
        <div class="d-flex flex-wrap align-items-center mb-2">
          <div class="contact-label">Working Hours</div>
          <div><?= nl2br(e($workingHours)) ?></div>
        </div>
      <?php endif; ?>

      <div class="d-flex gap-3 mt-3 social-links">
        <?php if ($facebook): ?>
          <a href="<?= e($facebook) ?>" target="_blank" rel="noopener">Facebook</a>
        <?php endif; ?>
        <?php if ($instagram): ?>
          <a href="<?= e($instagram) ?>" target="_blank" rel="noopener">Instagram</a>
        <?php endif; ?>
        <?php if ($twitter): ?>
          <a href="<?= e($twitter) ?>" target="_blank" rel="noopener">Twitter/X</a>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <?php if ($mapEnabled && $address !== ''): ?>
    <div class="ratio ratio-16x9 mb-4">
      <iframe
        src="https://www.google.com/maps?q=<?= urlencode($address) ?>&z=<?= (int)$mapZoom ?>&output=embed"
        width="100%" height="100%" style="border:0;" allowfullscreen="" loading="lazy"
        referrerpolicy="no-referrer-when-downgrade"></iframe>
    </div>
  <?php endif; ?>

  <form method="POST" action="" class="card contact-card">
    <div class="card-body">
      <div class="mb-3">
        <label class="form-label">Name</label>
        <input type="text" name="name" class="form-control" required
               value="<?= e($name ?? '') ?>">
      </div>

      <div class="mb-3">
        <label class="form-label">Email</label>
        <input type="email" name="email" class="form-control" required
               value="<?= e($email ?? '') ?>">
      </div>

      <div class="mb-3">
        <label class="form-label">Message</label>
        <textarea name="message" class="form-control" rows="5" required><?= e($message ?? '') ?></textarea>
      </div>

      <button type="submit" class="btn btn-gradient">Send Message</button>
    </div>
  </form>
</div>

<?php include __DIR__ . '/partials/footer.php'; ?>
