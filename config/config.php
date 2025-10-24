<?php
// ==========================
// Error Reporting (DEV ONLY)
// ==========================
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// ==========================
// Database Configuration
// ==========================
define('DB_HOST', 'localhost');
define('DB_NAME', 'salonpro_db');
define('DB_USER', 'root');
define('DB_PASS', '');

// ==========================
// App Settings
// ==========================
define('APP_NAME', 'SalonPro');
define('APP_URL', 'http://localhost/salonpro/public');
define('ADMIN_URL', 'http://localhost/salonpro/admin');
define('SESSION_NAME', 'salonpro_session');

// ==========================
// Shared Uploads Settings
// ==========================
define('UPLOADS_URL', 'http://localhost/salonpro/uploads'); // URL used in <img src="">
define('UPLOADS_PATH', __DIR__ . '/../uploads');             // Server file path used in PHP

// ==========================
// Security Settings
// ==========================
define('PASSWORD_ALGO', PASSWORD_DEFAULT);
define('CSRF_TOKEN_KEY', 'csrf_token');

// ==========================
// PDO Database Connection
// ==========================
try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS
    );
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}
?>
