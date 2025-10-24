<?php
// admin/package_delete.php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';

// Get package ID
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id > 0) {
    // Fetch package to check if it exists & get image
    $stmt = $pdo->prepare("SELECT image FROM packages WHERE id = ?");
    $stmt->execute([$id]);
    $package = $stmt->fetch();

    if ($package) {
        // Delete image if exists
        if (!empty($package['image'])) {
            $imagePath = __DIR__ . '/../assets/uploads/' . $package['image'];
            if (file_exists($imagePath)) {
                unlink($imagePath);
            }
        }

        // Delete from database
        $deleteStmt = $pdo->prepare("DELETE FROM packages WHERE id = ?");
        $deleteStmt->execute([$id]);
    }
}

// Redirect back to packages page
header("Location: packages.php");
exit;
