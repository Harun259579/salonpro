<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_admin();

// ---------- FLASH (query string) ----------
$flash = $_GET['flash'] ?? '';

// ---------- HANDLE POST: UPDATE STATUS ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    try {
        $orderId = (int)($_POST['order_id'] ?? 0);
        if ($orderId <= 0) {
            throw new RuntimeException('Invalid order ID.');
        }

        // Whitelist statuses you actually support
        $allowedStatuses = ['placed','confirmed','completed','cancelled'];
        $status = strtolower(trim((string)($_POST['status'] ?? 'placed')));
        if (!in_array($status, $allowedStatuses, true)) {
            $status = 'placed';
        }

        // delivery_man_id is optional; if blank, store NULL
        $deliveryManId = $_POST['delivery_man_id'] ?? '';
        $deliveryManId = ($deliveryManId === '' ? null : (int)$deliveryManId);

        $stmt = $pdo->prepare("UPDATE orders SET status = ?, delivery_man_id = ? WHERE id = ?");
        $stmt->execute([$status, $deliveryManId, $orderId]);

        // Verify we actually updated one row
        if ($stmt->rowCount() === 0) {
            // Could be same status re-submitted; still consider it OK
            header('Location: orders.php?flash=' . urlencode('Status saved.'));
            exit;
        }

        header('Location: orders.php?flash=' . urlencode('Status updated successfully.'));
        exit;
    } catch (Throwable $e) {
        header('Location: orders.php?flash=' . urlencode('Update failed: '.$e->getMessage()));
        exit;
    }
}

// ---------- HANDLE GET: DELETE ----------
if (isset($_GET['delete_id'])) {
    try {
        $orderId = (int)$_GET['delete_id'];
        if ($orderId <= 0) throw new RuntimeException('Invalid order ID.');

        // delete items first (FK integrity)
        $stmt = $pdo->prepare("DELETE FROM order_items WHERE order_id = ?");
        $stmt->execute([$orderId]);

        $stmt = $pdo->prepare("DELETE FROM orders WHERE id = ?");
        $stmt->execute([$orderId]);

        header('Location: orders.php?flash=' . urlencode('Order deleted.'));
        exit;
    } catch (Throwable $e) {
        header('Location: orders.php?flash=' . urlencode('Delete failed: '.$e->getMessage()));
        exit;
    }
}

// ---------- FETCH DELIVERY MEN ----------
$delivery_men = $pdo->query("SELECT id, name, phone FROM delivery_men ORDER BY name")->fetchAll();

// ---------- FETCH ORDERS (ONLY PRODUCT ORDERS) ----------
// We keep ONLY those orders that have at least one product line item.
// This excludes walk-in / appointment records that don’t have product rows.
$sqlOrders = "
    SELECT 
        o.*,
        u.name  AS user_name,
        u.email AS user_email,
        o.phone AS user_phone,
        dm.name  AS delivery_man_name,
        dm.phone AS delivery_man_phone
    FROM orders o
    LEFT JOIN users u ON u.id = o.user_id
    LEFT JOIN delivery_men dm ON dm.id = o.delivery_man_id
    WHERE EXISTS (
        SELECT 1
        FROM order_items oi
        JOIN products p ON p.id = oi.product_id
        WHERE oi.order_id = o.id
    )
    ORDER BY o.id DESC
";
$orders = $pdo->query($sqlOrders)->fetchAll();

include __DIR__ . '/partials_top.php';
?>

<h3 class="mb-4 fw-bold text-primary">🧾 All Product Orders</h3>

<?php if ($flash): ?>
  <div class="alert alert-info"><?= htmlspecialchars($flash) ?></div>
<?php endif; ?>

<div class="table-responsive">
  <table class="table table-hover table-bordered align-middle shadow-sm">
    <thead class="table-primary text-center">
      <tr>
        <th>#</th>
        <th>User</th>
        <th>Products</th>
        <th>Subtotal</th>
        <th>Delivery</th>
        <th>Discount</th>
        <th>Grand Total</th>
        <th>Delivery Type</th>
        <th>Address & Phone</th>
        <th>Delivery Man</th>
        <th>Status</th>
        <th>Date</th>
        <th>Actions</th>
      </tr>
    </thead>
    <tbody class="table-group-divider">
      <?php foreach ($orders as $o): ?>
        <?php
          // Fetch product lines for this order
          $stmt = $pdo->prepare("
              SELECT oi.*, p.name 
              FROM order_items oi
              JOIN products p ON p.id = oi.product_id
              WHERE oi.order_id = ?
          ");
          $stmt->execute([$o['id']]);
          $items = $stmt->fetchAll();

          $status_class = match(strtolower((string)$o['status'])) {
            'placed'    => 'info',
            'confirmed' => 'primary',
            'completed' => 'success',
            'cancelled' => 'danger',
            default     => 'secondary',
          };

          // Normalize delivery type for home delivery checks (accepts 'home', 'Home Delivery', etc.)
          $isHomeDelivery = false;
          $dType = strtolower(trim((string)$o['delivery_type']));
          if ($dType === 'home' || $dType === 'home delivery' || str_contains($dType, 'home')) {
              $isHomeDelivery = true;
          }
        ?>
        <tr>
          <td class="text-center"><?= (int)$o['id'] ?></td>
          <td>
            <strong><?= htmlspecialchars($o['user_name'] ?? '-') ?></strong><br>
            <small class="text-muted"><?= htmlspecialchars($o['user_email'] ?? '-') ?></small><br>
            <small class="text-muted"><?= htmlspecialchars($o['user_phone'] ?? '-') ?></small>
          </td>
          <td>
            <ul class="mb-0 ps-3">
              <?php foreach ($items as $item): ?>
                <li>
                  <?= htmlspecialchars($item['name']) ?>
                  - ৳<?= number_format((float)$item['price'], 2) ?>
                  × <?= (int)$item['quantity'] ?>
                  = ৳<?= number_format((float)$item['price'] * (int)$item['quantity'], 2) ?>
                </li>
              <?php endforeach; ?>
            </ul>
          </td>
          <td>৳<?= number_format((float)$o['total'], 2) ?></td>
          <td>৳<?= number_format((float)$o['delivery_charge'], 2) ?></td>
          <td>
            <?php if (!empty($o['discount']) && (float)$o['discount'] > 0): ?>
              ৳<?= number_format((float)$o['discount'], 2) ?>
              <?php if (!empty($o['coupon_code'])): ?>
                (<?= htmlspecialchars($o['coupon_code']) ?>)
              <?php endif; ?>
            <?php else: ?>
              -
            <?php endif; ?>
          </td>
          <td class="fw-bold text-success">৳<?= number_format((float)$o['total_amount'], 2) ?></td>
          <td><?= htmlspecialchars(ucfirst((string)$o['delivery_type'])) ?></td>
          <td>
            <?= htmlspecialchars($o['address'] ?? '-') ?><br>
            <small class="text-muted"><?= htmlspecialchars($o['user_phone'] ?? '-') ?></small>
          </td>
          <td>
            <?= htmlspecialchars($o['delivery_man_name'] ?? '-') ?><br>
            <small class="text-muted"><?= htmlspecialchars($o['delivery_man_phone'] ?? '-') ?></small>
          </td>
          <td>
            <form method="post" class="d-flex flex-column align-items-start">
              <input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>">
              <select class="form-select form-select-sm mb-1" name="status">
                <?php
                  $opts = ['placed'=>'Placed','confirmed'=>'Confirmed','completed'=>'Completed','cancelled'=>'Cancelled'];
                  $cur  = strtolower((string)$o['status']);
                  foreach ($opts as $val=>$label):
                ?>
                  <option value="<?= $val ?>" <?= $cur===$val ? 'selected' : '' ?>><?= $label ?></option>
                <?php endforeach; ?>
              </select>

              <?php if ($isHomeDelivery): ?>
                <select class="form-select form-select-sm mb-1" name="delivery_man_id">
                  <option value="">Assign Delivery</option>
                  <?php foreach($delivery_men as $dm): ?>
                    <option value="<?= (int)$dm['id'] ?>" <?= ((int)$o['delivery_man_id']===(int)$dm['id'])?'selected':'' ?>>
                      <?= htmlspecialchars($dm['name']) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              <?php endif; ?>

              <button type="submit" name="update_status" class="btn btn-sm btn-success">Update</button>
            </form>
          </td>
          <td><?= htmlspecialchars(date('M d, Y h:i A', strtotime($o['created_at']))) ?></td>
          <td class="text-center">
            <a href="?delete_id=<?= (int)$o['id'] ?>" class="btn btn-sm btn-danger"
               onclick="return confirm('Are you sure?')"><i class="bi bi-trash"></i></a>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php include __DIR__ . '/partials_bottom.php'; ?>
