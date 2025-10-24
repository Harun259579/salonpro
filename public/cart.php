<?php
// public/cart.php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/settings.php'; // <- get setting(), money(), e()

// Start session with custom name (if set)
if (session_status() === PHP_SESSION_NONE) {
    if (defined('SESSION_NAME')) {
        session_name(SESSION_NAME);
    }
    session_start();
}

/* ---------------------------------------------------
| Bootstrap session cart
|----------------------------------------------------*/
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

/* ---------------------------------------------------
| Settings-driven values
|----------------------------------------------------*/
$currency_code   = (string) setting('currency', 'BDT');           // e.g., "TK" or "BDT"
$delivery_default = (float) setting('delivery_charge', 100);      // use settings if present
$delivery_label   = 'Home Delivery (Dhaka only + ' . money($delivery_default, 0) . ')';

/* ---------------------------------------------------
| Cart actions
|----------------------------------------------------*/
$action = $_GET['action'] ?? '';
$id     = (int)($_GET['id'] ?? 0);

if ($action === 'add' && $id > 0 && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $qty = max(1, (int)($_POST['quantity'] ?? 1));
    $_SESSION['cart'][$id] = ($_SESSION['cart'][$id] ?? 0) + $qty;
    header("Location: cart.php");
    exit;
}

if ($action === 'remove' && $id > 0) {
    unset($_SESSION['cart'][$id]);
    header("Location: cart.php");
    exit;
}

/* ---------------------------------------------------
| Apply coupon
|----------------------------------------------------*/
$coupon_message = '';
if (isset($_POST['apply_coupon']) && !empty($_POST['coupon_code'])) {
    $code = trim((string)$_POST['coupon_code']);

    $stmt = $pdo->prepare("SELECT * FROM coupons WHERE code = ? LIMIT 1");
    $stmt->execute([$code]);
    $coupon = $stmt->fetch();

    if ($coupon) {
        // Calculate current subtotal based on cart
        $subtotal_tmp = 0.0;
        if (!empty($_SESSION['cart'])) {
            $idsArray = array_map('intval', array_keys($_SESSION['cart']));
            if (!empty($idsArray)) {
                $placeholders = rtrim(str_repeat('?,', count($idsArray)), ',');
                $stmt2 = $pdo->prepare("SELECT id, price FROM products WHERE id IN ($placeholders)");
                $stmt2->execute($idsArray);
                $products = $stmt2->fetchAll(PDO::FETCH_ASSOC);

                $index = [];
                foreach ($products as $p) $index[(int)$p['id']] = (float)$p['price'];

                foreach ($_SESSION['cart'] as $pid => $qty) {
                    if (isset($index[$pid])) {
                        $subtotal_tmp += $index[$pid] * max(1, (int)$qty);
                    }
                }
            }
        }

        $min_order = (float)($coupon['min_order'] ?? 0);
        if ($subtotal_tmp >= $min_order) {
            $_SESSION['applied_coupon'] = $coupon;
            $coupon_message = 'Coupon applied: ' . e($coupon['code']);
        } else {
            $coupon_message = 'Coupon not applicable. Minimum order ' . e(money($min_order, 2));
        }
    } else {
        $coupon_message = "Invalid coupon code";
    }
}

/* ---------------------------------------------------
| Save delivery info
|----------------------------------------------------*/
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_delivery'])) {
    $_SESSION['delivery_type'] = $_POST['delivery_type'] ?? 'Pickup';
    if ($_SESSION['delivery_type'] === 'Home Delivery') {
        $_SESSION['delivery_address'] = (string)($_POST['delivery_address'] ?? '');
        $_SESSION['delivery_phone']   = (string)($_POST['delivery_phone'] ?? '');
    } else {
        unset($_SESSION['delivery_address'], $_SESSION['delivery_phone']);
    }
}

/* ---------------------------------------------------
| Fetch cart items
|----------------------------------------------------*/
$cartItems = [];
$subtotal  = 0.0;

if (!empty($_SESSION['cart'])) {
    $idsArray = array_map('intval', array_keys($_SESSION['cart']));
    if (!empty($idsArray)) {
        $placeholders = rtrim(str_repeat('?,', count($idsArray)), ',');
        $stmt = $pdo->prepare("SELECT id, name, price FROM products WHERE id IN ($placeholders)");
        $stmt->execute($idsArray);
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $indexed = [];
        foreach ($products as $p) {
            $pid = (int)$p['id'];
            $indexed[$pid] = [
                'id'    => $pid,
                'name'  => (string)$p['name'],
                'price' => (float)$p['price'],
            ];
        }

        foreach ($_SESSION['cart'] as $pid => $qty) {
            $pid = (int)$pid;
            $qty = max(1, (int)$qty);
            if (isset($indexed[$pid])) {
                $item = $indexed[$pid];
                $item['qty']      = $qty;
                $item['subtotal'] = $item['price'] * $qty;
                $cartItems[] = $item;
                $subtotal += $item['subtotal'];
            }
        }
    }
}

/* ---------------------------------------------------
| Coupon discount (from session)
|----------------------------------------------------*/
$coupon_discount = 0.0;
$coupon_code     = '';
if (isset($_SESSION['applied_coupon'])) {
    $c = $_SESSION['applied_coupon'];

    $type   = (string)($c['type'] ?? 'percent'); // 'percent' or 'fixed'
    $amount = (float)($c['amount'] ?? 0);

    if ($type === 'percent') {
        $coupon_discount = max(0.0, $subtotal * $amount / 100.0);
    } else {
        $coupon_discount = max(0.0, $amount);
    }

    // Don’t exceed the subtotal
    $coupon_discount = min($coupon_discount, $subtotal);
    $coupon_code     = (string)($c['code'] ?? '');
}

/* ---------------------------------------------------
| Delivery
|----------------------------------------------------*/
$delivery_type    = $_SESSION['delivery_type'] ?? 'Pickup';
$delivery_address = $_SESSION['delivery_address'] ?? '';
$delivery_phone   = $_SESSION['delivery_phone'] ?? '';
$delivery_charge  = ($delivery_type === 'Home Delivery') ? $delivery_default : 0.0;

/* ---------------------------------------------------
| Grand total
|----------------------------------------------------*/
$grand_total = max(0.0, $subtotal - $coupon_discount + $delivery_charge);

include __DIR__ . '/partials/header.php';
?>
<div class="container my-4">
    <h3 class="mb-3">Shopping Cart</h3>

    <?php if ($coupon_message): ?>
        <div class="alert alert-info"><?= e($coupon_message) ?></div>
    <?php endif; ?>

    <?php if (!$cartItems): ?>
        <p class="text-muted">Your cart is empty. <a href="shop.php">Shop now</a></p>
    <?php else: ?>

        <!-- Coupon Form -->
        <form method="post" class="mb-3 row g-2 align-items-center">
            <div class="col-md-4">
                <input type="text" name="coupon_code" class="form-control"
                       placeholder="Enter coupon code"
                       value="<?= e($_POST['coupon_code'] ?? '') ?>">
            </div>
            <div class="col-md-2">
                <button type="submit" name="apply_coupon" class="btn btn-primary w-100">Apply Coupon</button>
            </div>
        </form>

        <!-- Cart Table -->
        <div class="table-responsive shadow-sm">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Product</th>
                        <th width="140">Price</th>
                        <th width="100">Qty</th>
                        <th width="160">Subtotal</th>
                        <th width="60"></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($cartItems as $item): ?>
                        <tr>
                            <td><?= e($item['name']) ?></td>
                            <td><?= e(money($item['price'], 2)) ?></td>
                            <td><?= (int)$item['qty'] ?></td>
                            <td><?= e(money($item['subtotal'], 2)) ?></td>
                            <td>
                                <a href="cart.php?action=remove&id=<?= (int)$item['id'] ?>"
                                   class="btn btn-sm btn-danger" aria-label="Remove">&times;</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Delivery Form -->
        <form method="post" class="mb-3 mt-3">
            <input type="hidden" name="save_delivery" value="1">

            <label class="form-label">Delivery Type</label>
            <select name="delivery_type" class="form-select mb-2" onchange="this.form.submit()">
                <option value="Pickup" <?= $delivery_type === 'Pickup' ? 'selected' : '' ?>>Pickup from Salon</option>
                <option value="Home Delivery" <?= $delivery_type === 'Home Delivery' ? 'selected' : '' ?>><?= e($delivery_label) ?></option>
            </select>

            <?php if ($delivery_type === 'Home Delivery'): ?>
                <div class="mb-2">
                    <input type="text" name="delivery_address" class="form-control"
                           placeholder="Delivery Address" required value="<?= e($delivery_address) ?>">
                </div>
                <div class="mb-2">
                    <input type="text" name="delivery_phone" class="form-control"
                           placeholder="Phone Number" required value="<?= e($delivery_phone) ?>">
                </div>
                <button type="submit" class="btn btn-primary mt-2">Save Delivery Info</button>
            <?php endif; ?>
        </form>

        <!-- Totals -->
        <div class="mt-3 text-end">
            <h5>Subtotal: <?= e(money($subtotal, 2)) ?></h5>
            <?php if ($coupon_discount > 0): ?>
                <h5>Discount: <?= e(money($coupon_discount, 2)) ?><?= $coupon_code ? ' ('.e($coupon_code).')' : '' ?></h5>
            <?php endif; ?>
            <h5>Delivery: <?= e(money($delivery_charge, 2)) ?> (<?= e($delivery_type) ?>)</h5>
            <h4 class="fw-bold">Grand Total: <?= e(money($grand_total, 2)) ?></h4>
        </div>

        <!-- Checkout Button -->
        <div class="text-end mt-3">
            <a href="checkout.php" class="btn btn-success btn-lg">Proceed to Checkout</a>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/partials/footer.php'; ?>
