<?php
require_once __DIR__ . '/../../../config/config.php';
session_name(SESSION_NAME);
session_start();
$data = json_decode(file_get_contents('php://input'), true);
if (!$data) $data = $_POST;
$id = (int)($data['id'] ?? 0);
$qty = max(0, (int)($data['qty'] ?? 0));
$_SESSION['cart'] = $_SESSION['cart'] ?? [];
if ($qty===0) { unset($_SESSION['cart'][$id]); }
else { $_SESSION['cart'][$id] = $qty; }
echo json_encode(['ok'=>true, 'count'=>array_sum($_SESSION['cart'])]);
