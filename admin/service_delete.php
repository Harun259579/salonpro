<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id > 0) {
    // delete image too
    $stmt = $pdo->prepare("SELECT image FROM services WHERE id=?");
    $stmt->execute([$id]);
    $service = $stmt->fetch();
    if ($service && !empty($service['image'])) {
        $file = __DIR__ . '/../assets/uploads/' . $service['image'];
        if (file_exists($file)) {
            unlink($file);
        }
    }

    $pdo->prepare("DELETE FROM services WHERE id=?")->execute([$id]);
}
header("Location: services.php");
exit;
