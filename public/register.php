<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

// ✅ Redirect if already logged in
if (is_logged_in()) {
    if (is_admin()) {
        header("Location: ../admin/dashboard.php");
    } else {
        header("Location: dashboard.php");
    }
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim($_POST['name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    if ($name === '' || $email === '' || $password === '' || $confirm === '') {
        $error = "All fields are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format.";
    } elseif ($password !== $confirm) {
        $error = "Passwords do not match.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters.";
    } else {
        try {
            // check duplicate email
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $error = "This email is already registered.";
            } else {
                // create user
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, 'customer')");
                $stmt->execute([$name, $email, $hash]);

                // auto-login new user
                $user_id = $pdo->lastInsertId();
                $_SESSION['user_id'] = $user_id;
                $_SESSION['name']    = $name;
                $_SESSION['role']    = 'customer';

                header("Location: dashboard.php");
                exit;
            }
        } catch (PDOException $e) {
            $error = "Something went wrong. Please try again later.";
        }
    }
}
?>
<?php
// Load settings for dynamic theming (colours, logo)
$settings = [];
try {
    $stmtSite = $pdo->query("SELECT `key`,`value` FROM settings");
    while ($row = $stmtSite->fetch(PDO::FETCH_ASSOC)) {
        $settings[$row['key']] = $row['value'];
    }
} catch (Exception $e) {
    // ignore errors
}
// Helper function
if (!function_exists('adjustColor')) {
    function adjustColor($color, $percent) {
        $color = ltrim($color, '#');
        $r = hexdec(substr($color, 0, 2));
        $g = hexdec(substr($color, 2, 2));
        $b = hexdec(substr($color, 4, 2));
        if ($percent >= 0) {
            $r = (int)($r + (255 - $r) * ($percent / 100));
            $g = (int)($g + (255 - $g) * ($percent / 100));
            $b = (int)($b + (255 - $b) * ($percent / 100));
        } else {
            $r = (int)($r * (100 + $percent) / 100);
            $g = (int)($g * (100 + $percent) / 100);
            $b = (int)($b * (100 + $percent) / 100);
        }
        return sprintf('#%02x%02x%02x', max(0, min(255, $r)), max(0, min(255, $g)), max(0, min(255, $b)));
    }
}
$primary_color   = $settings['primary_color'] ?? '#6a11cb';
$secondary_color = adjustColor($primary_color, 40);
$logo_file       = $settings['logo'] ?? 'logo3.png';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars(APP_NAME) ?> - Register</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
  <style>
    body {
      font-family: 'Poppins', sans-serif;
      margin: 0;
      /* Dynamic gradient based on site settings */
      background: linear-gradient(135deg, <?= $primary_color ?>, <?= $secondary_color ?>);
      background-size: 300% 300%;
      animation: gradientShift 15s ease infinite;
    }
    @keyframes gradientShift {
      0% { background-position: 0% 50%; }
      50% { background-position: 100% 50%; }
      100% { background-position: 0% 50%; }
    }
    .register-wrapper {
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 1rem;
    }
    .register-card {
      border-radius: 1rem;
      padding: 2.5rem 2rem;
      width: 100%;
      max-width: 450px;
      background: rgba(255,255,255,0.15);
      backdrop-filter: blur(12px);
      border: 1px solid rgba(255,255,255,0.25);
      box-shadow: 0 8px 40px rgba(0,0,0,0.25);
      color: #fff;
    }
    .register-card img {
      height: 60px;
      display: block;
      margin: 0 auto 1rem;
    }
    .register-card h3 {
      font-weight: 700;
      text-align: center;
      margin-bottom: 1.5rem;
      color: #fff;
    }
    .form-control {
      border-radius: 30px;
      padding: 0.7rem 1rem;
      border: 1px solid rgba(255,255,255,0.4);
      background: rgba(255,255,255,0.2);
      color: #fff;
    }
    .form-control:focus {
      border-color: #ff80ab;
      box-shadow: 0 0 0 0.2rem rgba(255,128,171,0.25);
      background: rgba(255,255,255,0.3);
      color: #fff;
    }
    .form-label { font-weight: 500; }
    .register-btn {
      background: linear-gradient(135deg, <?= $primary_color ?>, <?= $secondary_color ?>);
      border: none;
      color: #fff;
      font-weight: 600;
      border-radius: 30px;
      padding: 0.7rem;
      transition: all 0.3s ease;
    }
    .register-btn:hover {
      background: linear-gradient(135deg, <?= $secondary_color ?>, <?= $primary_color ?>);
      transform: translateY(-2px);
      box-shadow: 0 6px 20px rgba(0,0,0,0.2);
    }
    .login-link {
      display: block;
      text-align: center;
      margin-top: 1rem;
      font-size: 0.9rem;
      color: #fff;
    }
    .login-link:hover { text-decoration: underline; }
    .footer-note {
      text-align: center;
      font-size: 0.8rem;
      margin-top: 1.5rem;
      opacity: 0.8;
      color: #eee;
    }
  </style>
</head>
<body>

<div class="register-wrapper">
  <div class="register-card">
    <!-- ✅ Logo -->
    <img src="<?= UPLOADS_URL ?>/<?= htmlspecialchars($logo_file) ?>" alt="Logo">
    <h3>Create Account</h3>

    <?php if ($error): ?>
      <div class="alert alert-danger text-center"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="post" action="">
      <div class="mb-3">
        <label class="form-label">Full Name</label>
        <input 
          type="text" 
          name="name" 
          class="form-control" 
          required 
          value="<?= htmlspecialchars($_POST['name'] ?? '') ?>">
      </div>
      <div class="mb-3">
        <label class="form-label">Email</label>
        <input 
          type="email" 
          name="email" 
          class="form-control" 
          required 
          value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
      </div>
      <div class="mb-3">
        <label class="form-label">Password</label>
        <input 
          type="password" 
          name="password" 
          class="form-control" 
          required>
      </div>
      <div class="mb-3">
        <label class="form-label">Confirm Password</label>
        <input 
          type="password" 
          name="confirm_password" 
          class="form-control" 
          required>
      </div>
      <div class="d-grid">
        <button class="btn register-btn">Register</button>
      </div>
      <a href="login.php" class="login-link">Already have an account? Login</a>
    </form>
    <div class="footer-note">&copy; <?= date('Y') ?> Blossom, All rights reserved.</div>
  </div>
</div>

</body>
</html>
