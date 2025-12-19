<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

// --- DATABASE CONNECTION ---
$host = 'localhost';
$dbname = 'hourpizza'; // Change to your database name
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Fetch all orders for this user, newest first
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC");
    $stmt->execute([$_SESSION['user_id']]);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

function formatPeso($amount) {
    return '₱' . number_format($amount, 2);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Orders - Hour Pizza</title>
<style>
    /* Your exact original CSS */
    body{ margin:0; font-family:Inter,Arial,sans-serif; background:#f6f0ff; color:#222; }
    .header{ background:#fff; padding:16px 20px; border-bottom:1px solid #eee; display:flex; justify-content:space-between; align-items:center; }
    .header h2{ margin:0; color:#8200da; }
    .back-btn{ background:none; border:none; color:#8200da; font-weight:700; cursor:pointer; }
    .container{ max-width:900px; margin:24px auto; padding:0 16px; }
    .order-card{ background:#fff; border-radius:16px; padding:16px; margin-bottom:16px; box-shadow:0 6px 20px rgba(0,0,0,.06); }
    .order-header{ display:flex; justify-content:space-between; align-items:center; margin-bottom:10px; }
    .order-id{ font-weight:700; }
    .order-date{ font-size:13px; color:#777; }
    .item{ background:#faf7ff; padding:10px; border-radius:12px; margin-bottom:8px; font-size:14px; }
    .total{ display:flex; justify-content:space-between; margin-top:12px; font-weight:700; }
    .status{ margin-top:10px; font-size:13px; font-weight:700; color:#e50076; }
    .status.cancelled{ color:#d60000; }
    .empty{ text-align:center; color:#777; margin-top:60px; }
    .cancel-btn{ margin-top:10px; background:#61154c; color:#fff; border:none; padding:8px 14px; border-radius:10px; font-weight:700; cursor:pointer; }
    .details-btn{ background:#f3e8ff; border:none; color:#8200da; padding:6px 12px; border-radius:8px; font-size:12px; cursor:pointer; font-weight:600; margin-bottom:10px;}
</style>
</head>
<body>

<div class="header">
  <button class="back-btn" onclick="window.location.href='home.php'">← Back</button>
  <h2>My Orders</h2>
</div>

<div class="container">
    <?php if (empty($orders)): ?>
        <p class="empty">You have no orders yet.</p>
    <?php else: ?>
        <?php foreach ($orders as $order): ?>
            <div class="order-card">
                <div class="order-header">
                    <div class="order-id">Order #<?= $order['id'] ?></div>
                    <div class="order-date"><?= date('M d, Y h:i A', strtotime($order['created_at'])) ?></div>
                </div>

                <button class="details-btn" onclick="toggleDetails(<?= $order['id'] ?>)">View Details</button>

                <div id="details-<?= $order['id'] ?>" class="order-items" style="display:none">
                    <?php
                    // Fetch items for this specific order
                    $itemStmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
                    $itemStmt->execute([$order['id']]);
                    $items = $itemStmt->fetchAll(PDO::FETCH_ASSOC);
                    
                    foreach ($items as $item): ?>
                        <div class="item">
                            <strong><?= htmlspecialchars($item['product_name']) ?></strong> (<?= htmlspecialchars($item['size_name']) ?>) × <?= $item['quantity'] ?><br>
                            <span style="font-size:13px;color:#555"><?= htmlspecialchars($item['toppings']) ?></span><br>
                            <strong><?= formatPeso($item['price']) ?></strong>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="total">
                    <span>Total (Inc. Delivery)</span>
                    <span><?= formatPeso($order['total_amount']) ?></span>
                </div>

                <div class="status <?= ($order['status'] === 'Cancelled' || $order['status'] === 'Deleted') ? 'cancelled' : '' ?>">
                    Status: <?= htmlspecialchars($order['status']) ?>
                </div>

                <?php if ($order['status'] === 'Pending'): ?>
                    <form method="POST" action="cancel_order.php" onsubmit="return confirm('Cancel this order?')">
                        <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                        <button type="submit" class="cancel-btn">Cancel Order</button>
                    </form>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<script>
function toggleDetails(id) {
    const el = document.getElementById('details-' + id);
    el.style.display = (el.style.display === 'none') ? 'block' : 'none';
}
</script>

</body>
</html>