<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_login();

// Load settings for currency
$settings = [];
try {
    $stmtSite = $pdo->query("SELECT `key`,`value` FROM settings");
    while ($row = $stmtSite->fetch(PDO::FETCH_ASSOC)) {
        $settings[$row['key']] = $row['value'];
    }
} catch (Exception $e) {
    // ignore
}
$currency = $settings['currency'] ?? 'BDT';

// Make sure Dompdf is installed and autoload exists
require_once __DIR__ . '/../vendor/autoload.php';
use Dompdf\Dompdf;

$orderId = (int)($_GET['id'] ?? 0);
$user_id = $_SESSION['user_id'];

if (!$orderId) {
    header("Location: dashboard.php");
    exit;
}

// Fetch order
$stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ?");
$stmt->execute([$orderId, $user_id]);
$order = $stmt->fetch();
if (!$order) die("Order not found.");

// Fetch items
$stmtItems = $pdo->prepare("SELECT oi.*, p.name FROM order_items oi JOIN products p ON p.id = oi.product_id WHERE oi.order_id = ?");
$stmtItems->execute([$orderId]);
$items = $stmtItems->fetchAll();

// Build HTML
$html = '
<html>
<head>
    <meta charset="utf-8">
    <title>Invoice #' . $order['id'] . '</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 14px; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #333; padding: 8px; text-align: left; }
        th { background: #f2f2f2; }
        h2, h3 { text-align: center; margin: 0; padding: 5px; }
        .text-right { text-align: right; }
    </style>
</head>
<body>
    <h2>Invoice #' . $order['id'] . '</h2>
    <p><strong>Date:</strong> ' . date("M d, Y H:i", strtotime($order['created_at'])) . '</p>
    <p><strong>Customer:</strong> ' . htmlspecialchars($_SESSION['name'] ?? 'User') . '</p>
    <p><strong>Payment Method:</strong> Cash on Delivery</p>
    <p><strong>Delivery Type:</strong> ' . ucfirst($order['delivery_type']) . '</p>';

if ($order['delivery_type'] === 'home') {
    $html .= '<p><strong>Address:</strong> ' . htmlspecialchars($order['address']) . '</p>';
    $html .= '<p><strong>Phone:</strong> ' . htmlspecialchars($order['phone']) . '</p>';
}

$html .= '<table>
    <thead>
        <tr>
            <th>Product</th>
            <th>Qty</th>
        <th>Price</th>
            <th>Subtotal</th>
        </tr>
    </thead>
    <tbody>';

$totalAmount = 0;
foreach ($items as $it) {
    $subtotal = $it['price'] * $it['qty'];
    $totalAmount += $subtotal;
    $html .= '<tr>
        <td>' . htmlspecialchars($it['name']) . '</td>
        <td>' . $it['qty'] . '</td>
        <td>' . $currency . number_format($it['price'], 2) . '</td>
        <td>' . $currency . number_format($subtotal, 2) . '</td>
    </tr>';
}

$html .= '</tbody></table>';
$html .= '<h3 class="text-right">Total: ' . $currency . number_format($totalAmount, 2) . '</h3>';
$html .= '<p style="text-align:center; margin-top:30px;">Thank you for shopping with ' . APP_NAME . '!</p>';
$html .= '</body></html>';

// Generate PDF
$dompdf = new Dompdf();
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

// Output PDF for download
$dompdf->stream("invoice_{$order['id']}.pdf", ["Attachment" => true]);
exit;
