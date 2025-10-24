<?php
require_once __DIR__ . '/../../../config/config.php';
session_name(SESSION_NAME);
session_start();
$id = (int)($_POST['id'] ?? 0);
if ($id) {
  $_SESSION['cart'] = $_SESSION['cart'] ?? [];
  $_SESSION['cart'][$id] = ($_SESSION['cart'][$id] ?? 0) + 1;
}
echo json_encode(['ok'=>true, 'count'=>array_sum($_SESSION['cart'] ?? [])]);
