<?php
// admin/settings.php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/settings.php';
require_admin();

// Load current settings
$settings = settings_load($pdo);

// Handle form submit BEFORE any output
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // all keys that we allow to be saved
    $fields = [
        'salon_name', 'address', 'phone', 'email',
        'currency', 'currency_position',
        'tax_percent', 'working_hours',
        'facebook', 'instagram', 'twitter',
        'primary_color', 'secondary_color', 'footer_text', 'theme',
        'map_enabled', 'map_zoom'
    ];

    foreach ($fields as $field) {
        $val = trim($_POST[$field] ?? '');

        // Normalize checkbox
        if ($field === 'map_enabled') {
            $val = isset($_POST['map_enabled']) ? '1' : '0';
        }

        // Email validation
        if ($field === 'email' && $val !== '' && !filter_var($val, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Invalid email format.";
        }

        // Tax validation
        if ($field === 'tax_percent') {
            if ($val === '' || !is_numeric($val)) $val = '0';
            $val = (string) (float) $val;
        }

        // Map zoom validation
        if ($field === 'map_zoom') {
            if ($val === '' || !is_numeric($val)) $val = '15';
            $val = (string) max(1, min(20, (int)$val));
        }

        // Social URL validation (simple)
        if (in_array($field, ['facebook','instagram','twitter'], true) && $val !== '') {
            if (!filter_var($val, FILTER_VALIDATE_URL)) {
                $errors[] = ucfirst($field) . " URL is invalid.";
            }
        }

        // Persist (upsert)
        $stmt = $pdo->prepare("
            INSERT INTO settings (`key`,`value`)
            VALUES (?,?)
            ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)
        ");
        $stmt->execute([$field, $val]);

        // Keep local cache in sync for re-render
        $settings[$field] = $val;
    }

    // Logo upload
    if (!empty($_FILES['logo']['name'])) {
        $ext = strtolower(pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg','jpeg','png','gif','svg'];
        if (in_array($ext, $allowed, true)) {
            $logoName = 'logo.' . $ext;
            $dest = __DIR__ . '/uploads/' . $logoName;
            if (is_uploaded_file($_FILES['logo']['tmp_name']) && move_uploaded_file($_FILES['logo']['tmp_name'], $dest)) {
                $stmt = $pdo->prepare("
                    INSERT INTO settings (`key`,`value`)
                    VALUES (?,?)
                    ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)
                ");
                $stmt->execute(['logo', $logoName]);
                $settings['logo'] = $logoName;
            } else {
                $errors[] = "Failed to upload logo.";
            }
        } else {
            $errors[] = "Invalid logo file type. Allowed: jpg, jpeg, png, gif, svg.";
        }
    }

    // Favicon upload
    if (!empty($_FILES['favicon']['name'])) {
        $ext = strtolower(pathinfo($_FILES['favicon']['name'], PATHINFO_EXTENSION));
        $allowedFav = ['ico','png'];
        if (in_array($ext, $allowedFav, true)) {
            $favName = 'favicon.' . $ext;
            $dest = __DIR__ . '/uploads/' . $favName;
            if (is_uploaded_file($_FILES['favicon']['tmp_name']) && move_uploaded_file($_FILES['favicon']['tmp_name'], $dest)) {
                $stmt = $pdo->prepare("
                    INSERT INTO settings (`key`,`value`)
                    VALUES (?,?)
                    ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)
                ");
                $stmt->execute(['favicon', $favName]);
                $settings['favicon'] = $favName;
            } else {
                $errors[] = "Failed to upload favicon.";
            }
        } else {
            $errors[] = "Favicon must be .ico or .png format.";
        }
    }

    if (empty($errors)) {
        // refresh page
        header('Location: settings.php?success=1');
        exit;
    }
}

// Output HTML
include __DIR__ . '/partials_top.php';
?>

<h3 class="mb-4">Salon Settings</h3>

<?php if (!empty($errors)): ?>
  <div class="alert alert-danger">
    <ul class="mb-0">
      <?php foreach ($errors as $err): ?>
        <li><?= e($err) ?></li>
      <?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>

<?php if (isset($_GET['success'])): ?>
  <div class="alert alert-success">Settings saved successfully!</div>
<?php endif; ?>

<form method="post" enctype="multipart/form-data" class="row g-4">

  <!-- Salon Info -->
  <div class="col-md-6">
    <label class="form-label">Salon Name <span class="text-danger">*</span></label>
    <input type="text" name="salon_name" class="form-control" required
           value="<?= e($settings['salon_name'] ?? '') ?>">
  </div>

  <div class="col-md-6">
    <label class="form-label">Phone</label>
    <input type="tel" name="phone" class="form-control"
           value="<?= e($settings['phone'] ?? '') ?>">
  </div>

  <div class="col-md-6">
    <label class="form-label">Email</label>
    <input type="email" name="email" class="form-control"
           value="<?= e($settings['email'] ?? '') ?>">
  </div>

  <div class="col-md-6">
    <label class="form-label">Address</label>
    <textarea name="address" class="form-control" rows="3"><?= e($settings['address'] ?? '') ?></textarea>
  </div>

  <!-- Appearance -->
  <div class="col-md-6">
    <label class="form-label">Primary Color</label>
    <input type="color" name="primary_color" class="form-control form-control-color"
           value="<?= e($settings['primary_color'] ?? '#0d6efd') ?>">
  </div>

  <div class="col-md-6">
    <label class="form-label">Secondary Color (optional)</label>
    <input type="color" name="secondary_color" class="form-control form-control-color"
           value="<?= e($settings['secondary_color'] ?? '') ?>">
  </div>

  <div class="col-md-6">
    <label class="form-label">Theme</label>
    <select name="theme" class="form-select">
      <option value="light" <?= (($settings['theme'] ?? '') === 'light') ? 'selected' : '' ?>>Light</option>
      <option value="dark"  <?= (($settings['theme'] ?? '') === 'dark')  ? 'selected' : '' ?>>Dark</option>
    </select>
  </div>

  <!-- Currency & Tax -->
  <div class="col-md-6">
    <label class="form-label">Currency Symbol</label>
    <input type="text" name="currency" class="form-control"
           value="<?= e($settings['currency'] ?? 'TK') ?>">
  </div>

  <div class="col-md-6">
    <label class="form-label">Currency Position</label>
    <?php $cp = $settings['currency_position'] ?? 'before'; ?>
    <select name="currency_position" class="form-select">
      <option value="before" <?= $cp==='before'?'selected':''; ?>>Before amount (e.g., TK 100)</option>
      <option value="after"  <?= $cp==='after'?'selected':''; ?>>After amount (e.g., 100 TK)</option>
    </select>
  </div>

  <div class="col-md-6">
    <label class="form-label">Tax Percentage (%)</label>
    <input type="number" name="tax_percent" step="0.01" min="0" class="form-control"
           value="<?= e($settings['tax_percent'] ?? '0') ?>">
  </div>

  <div class="col-md-6">
    <label class="form-label">Working Hours</label>
    <input type="text" name="working_hours" class="form-control" placeholder="e.g. Mon-Fri 10:00-22:00"
           value="<?= e($settings['working_hours'] ?? '') ?>">
  </div>

  <!-- Social -->
  <div class="col-md-4">
    <label class="form-label">Facebook URL</label>
    <input type="url" name="facebook" class="form-control"
           value="<?= e($settings['facebook'] ?? '') ?>">
  </div>

  <div class="col-md-4">
    <label class="form-label">Instagram URL</label>
    <input type="url" name="instagram" class="form-control"
           value="<?= e($settings['instagram'] ?? '') ?>">
  </div>

  <div class="col-md-4">
    <label class="form-label">Twitter URL</label>
    <input type="url" name="twitter" class="form-control"
           value="<?= e($settings['twitter'] ?? '') ?>">
  </div>

  <!-- Logo & Favicon -->
  <div class="col-md-6">
    <label class="form-label">Logo</label><br>
    <?php if (!empty($settings['logo']) && file_exists(__DIR__ . '/uploads/' . $settings['logo'])): ?>
      <img src="uploads/<?= e($settings['logo']) ?>" alt="Logo" class="img-thumbnail mb-2" style="height:80px;">
    <?php endif; ?>
    <input type="file" name="logo" accept="image/*" class="form-control">
  </div>

  <div class="col-md-6">
    <label class="form-label">Favicon</label><br>
    <?php if (!empty($settings['favicon']) && file_exists(__DIR__ . '/uploads/' . $settings['favicon'])): ?>
      <img src="uploads/<?= e($settings['favicon']) ?>" alt="Favicon" class="img-thumbnail mb-2" style="height:48px; width:48px;">
    <?php endif; ?>
    <input type="file" name="favicon" accept=".ico,.png" class="form-control">
  </div>

  <!-- Footer -->
  <div class="col-12">
    <label class="form-label">Footer Text</label>
    <textarea name="footer_text" class="form-control" rows="2"><?= e($settings['footer_text'] ?? '') ?></textarea>
  </div>

  <!-- Map Controls -->
  <div class="col-md-6">
    <label class="form-label d-block">Show Map on Contact Page</label>
    <div class="form-check form-switch">
      <input class="form-check-input" type="checkbox" name="map_enabled" id="map_enabled"
             <?= (($settings['map_enabled'] ?? '1') === '1') ? 'checked' : '' ?>>
      <label class="form-check-label" for="map_enabled">Enable Google Map embed</label>
    </div>
  </div>

  <div class="col-md-6">
    <label class="form-label">Map Zoom (1–20)</label>
    <input type="number" name="map_zoom" min="1" max="20" class="form-control"
           value="<?= e($settings['map_zoom'] ?? '15') ?>">
  </div>

  <!-- Map Preview -->
  <?php $addrPreview = trim((string)($settings['address'] ?? '')); ?>
  <?php if ($addrPreview !== ''): ?>
    <div class="col-12">
      <label class="form-label d-block">Map Preview</label>
      <div class="ratio ratio-16x9">
        <iframe
          src="https://www.google.com/maps?q=<?= urlencode($addrPreview) ?>&z=<?= (int)($settings['map_zoom'] ?? 15) ?>&output=embed"
          width="100%" height="100%" style="border:0;" loading="lazy"
          referrerpolicy="no-referrer-when-downgrade"></iframe>
      </div>
      <small class="text-muted">Preview updates after saving settings.</small>
    </div>
  <?php endif; ?>

  <div class="col-12">
    <button class="btn btn-primary">Save Settings</button>
  </div>

</form>

<?php include __DIR__ . '/partials_bottom.php'; ?>
