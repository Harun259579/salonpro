<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

// Load site settings for dynamic currency
$settings = [];
try {
    $stmtSite = $pdo->query("SELECT `key`, `value` FROM settings");
    while ($row = $stmtSite->fetch(PDO::FETCH_ASSOC)) {
        $settings[$row['key']] = $row['value'];
    }
} catch (Exception $e) {
    // ignore errors
}
$currency = $settings['currency'] ?? 'BDT';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// ===== Handle AJAX requests =====
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'remove' && isset($_POST['product_id'])) {
        $stmt = $pdo->prepare("DELETE FROM wishlist WHERE user_id=? AND product_id=?");
        $stmt->execute([$user_id, $_POST['product_id']]);
        echo json_encode(['success'=>true]);
        exit;
    }

    if ($action === 'move_to_cart' && isset($_POST['product_ids'])) {
        $product_ids = explode(',', $_POST['product_ids']);
        foreach ($product_ids as $pid) {
            // Add to cart
            $stmt = $pdo->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, 1)
                                   ON DUPLICATE KEY UPDATE quantity=quantity+1");
            $stmt->execute([$user_id, $pid]);

            // Remove from wishlist
            $stmt = $pdo->prepare("DELETE FROM wishlist WHERE user_id=? AND product_id=?");
            $stmt->execute([$user_id, $pid]);
        }

        // Updated cart count
        $count = $pdo->prepare("SELECT COUNT(*) FROM cart WHERE user_id=?");
        $count->execute([$user_id]);
        $cartCount = $count->fetchColumn();

        echo json_encode(['success'=>true,'cartCount'=>$cartCount]);
        exit;
    }

    // Return wishlist items
    $stmt = $pdo->prepare("
        SELECT w.product_id, p.name, p.price, p.image, c.name AS category
        FROM wishlist w
        JOIN products p ON p.id = w.product_id
        JOIN categories c ON c.id = p.category_id
        WHERE w.user_id=?
        ORDER BY w.created_at DESC
    ");
    $stmt->execute([$user_id]);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['success'=>true,'items'=>$items]);
    exit;
}

// ===== Normal page load =====
include __DIR__ . '/partials/header.php';
?>

<div class="container py-5">
    <h2 class="mb-4">My Wishlist</h2>
    <div id="wishlist-container">
        <?php
        // Fallback: show wishlist items directly if JS fails
        $stmt = $pdo->prepare("
            SELECT w.product_id, p.name, p.price, p.image, c.name AS category
            FROM wishlist w
            JOIN products p ON p.id = w.product_id
            JOIN categories c ON c.id = p.category_id
            WHERE w.user_id=?
            ORDER BY w.created_at DESC
        ");
        $stmt->execute([$user_id]);
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($items)) {
            echo '<p class="text-muted">Your wishlist is empty.</p>';
        } else {
            echo '<form id="wishlistForm"><div class="row g-3">';
            foreach ($items as $item) {
                echo '
                <div class="col-12 col-md-4">
                    <div class="card h-100 shadow-sm">
                        <img src="'.UPLOADS_URL.'/../assets/uploads/'.htmlspecialchars($item['image']).'" class="card-img-top" alt="'.htmlspecialchars($item['name']).'">
                        <div class="card-body d-flex flex-column">
                            <h6 class="fw-semibold">'.htmlspecialchars($item['name']).'</h6>
                            <div class="text-muted">'.htmlspecialchars($item['category']).'</div>
                            <span class="fw-bold mt-2">'.htmlspecialchars($currency).' '.number_format($item['price'],2).'</span>
                            <div class="mt-auto d-flex justify-content-between align-items-center">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="selected_products[]" value="'.htmlspecialchars($item['product_id']).'">
                                </div>
                                <button type="button" class="btn btn-danger btn-sm" onclick="removeWishlist('.$item['product_id'].')">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>';
            }
            echo '</div><div class="mt-4"><button type="button" class="btn btn-primary" onclick="moveToCart()">Move Selected to Cart</button></div></form>';
        }
        ?>
    </div>
</div>

<script>
async function removeWishlist(productId){
    const res = await fetch('wishlist.php',{
        method:'POST',
        headers:{'Content-Type':'application/x-www-form-urlencoded'},
        body:`action=remove&product_id=${productId}`
    });
    const data = await res.json();
    if(data.success) location.reload();
}

async function moveToCart(){
    const form = document.getElementById('wishlistForm');
    const selected = Array.from(form.querySelectorAll('input[name="selected_products[]"]:checked')).map(cb=>cb.value);
    if(selected.length===0) return alert('Select at least one product.');

    const res = await fetch('wishlist.php',{
        method:'POST',
        headers:{'Content-Type':'application/x-www-form-urlencoded'},
        body:'action=move_to_cart&product_ids='+selected.join(',')
    });
    const data = await res.json();
    if(data.success){
        location.reload();
        if(document.getElementById('cart-count')) document.getElementById('cart-count').textContent = data.cartCount;
        alert('Selected products moved to cart!');
    }
}
</script>

<?php include __DIR__ . '/partials/footer.php'; ?>
