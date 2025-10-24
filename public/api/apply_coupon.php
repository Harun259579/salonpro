<?php
require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../config/db.php';
$code = trim($_POST['code'] ?? '');
$total = (float)($_POST['total'] ?? 0);
$discount = 0;
if ($code) {
  $q = $pdo->prepare("SELECT type, amount, min_order FROM coupons WHERE code=? AND active=1 AND (expires_at IS NULL OR expires_at >= CURRENT_DATE()) LIMIT 1");
  $q->execute([$code]);
  if ($c = $q->fetch()) {
    if ($total >= (float)$c['min_order']) {
      $discount = $c['type']==='percent' ? $total * ((float)$c['amount']/100) : (float)$c['amount'];
    }
  }
}
echo json_encode(['discount'=>round($discount,2), 'grand'=>max($total - $discount,0)]);
