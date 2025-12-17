<?php
session_start();
include "db_connect.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT * FROM users WHERE id=? LIMIT 1");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

// Fetch user's orders
$orders = [];
$res = $conn->query("
    SELECT oi.*, o.status, o.order_date
    FROM order_items oi
    JOIN orders o ON oi.order_id = o.id
    WHERE o.user_id = $user_id
    ORDER BY o.order_date DESC, oi.id DESC
");
while ($row = $res->fetch_assoc()) {
    // Fetch toppings for each order item
    $topRes = $conn->query("SELECT topping_name, topping_price FROM order_toppings WHERE order_item_id=".$row['id']);
    $toppings = [];
    while($t = $topRes->fetch_assoc()){
        $toppings[] = $t;
    }
    $row['toppings'] = $toppings;
    $orders[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Orders - Hour Pizza</title>
<link rel="stylesheet" href="https://cdn-uicons.flaticon.com/uicons-regular-rounded/css/uicons-regular-rounded.css">
<style>
body{margin:0;font-family:Inter,Arial,sans-serif;background:#fff;color:#222}
.navbar{display:flex;justify-content:space-between;align-items:center;padding:14px 20px;border-bottom:1px solid #eee;position:sticky;top:0;background:#fff;z-index:100}
.logo{display:flex;align-items:center;gap:12px}
.logo img{width:46px;height:46px;border-radius:10px}
.logo h1{margin:0;font-size:20px;color:#8200da}
.nav-right{display:flex;align-items:center;gap:12px;position:relative}
.nav-right button{padding:8px 12px;border-radius:8px;border:none;background:#8200da;color:#fff;cursor:pointer}
.dropdown{position:absolute;top:56px;right:0;background:#fff;border-radius:14px;box-shadow:0 12px 40px rgba(0,0,0,.14);padding:12px;min-width:220px;z-index:200;display:none}
.dropdown .label{font-size:12px;color:#777}
.dropdown .email{font-weight:700;margin:4px 0 10px}
.dropdown button{width:100%;background:none;border:none;padding:12px;border-radius:10px;text-align:left;font-weight:600;cursor:pointer}
.dropdown button:hover{background:#f3e8ff}
.orders{display:flex;flex-wrap:wrap;gap:20px;justify-content:center;padding:24px;max-width:1200px;margin:auto}
.card{width:300px;background:#fff;border-radius:14px;box-shadow:0 6px 20px rgba(0,0,0,.06);overflow:hidden;display:flex;flex-direction:column}
.card-content{padding:16px}
.card-content h3{margin:0 0 6px 0;font-size:18px;color:#8200da}
.card-content p{margin:0;font-size:14px;color:#555;margin-bottom:4px}
.card-content .topping{font-size:13px;color:#8200da}
.card-content .status{font-weight:700;margin-top:6px;color:#f6329a}
</style>
</head>
<body>

<header class="navbar">
  <div class="logo">
    <img src="https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcRNhCZhxY_K0CUa6tZZOInH-FJuVklhurd0lA&s">
    <h1>Hour Pizza</h1>
  </div>
  <div class="nav-right">
    <button onclick="window.location.href='home.php'">Home</button>
    <button id="profileBtn"><i class="fi fi-ss-user"></i></button>
    <div id="profileDropdown" class="dropdown">
      <p class="label">Logged in as</p>
      <p class="email"><?= htmlspecialchars($user['email']) ?></p>
      <button onclick="window.location.href='profile.php'">Profile Settings</button>
      <button onclick="window.location.href='logout.php'">Logout</button>
    </div>
  </div>
</header>

<section style="padding:40px;text-align:center">
  <h2><?= htmlspecialchars($user['first_name']) ?>'s Orders 👋</h2>
  <p>All your pizza orders in one place.</p>
</section>

<section class="orders">
<?php if(empty($orders)): ?>
  <p style="text-align:center;color:#777;width:100%">No orders yet.</p>
<?php else: ?>
  <?php foreach($orders as $order): ?>
  <article class="card">
    <div class="card-content">
      <h3><?= htmlspecialchars($order['product_name']) ?></h3>
      <p>Size: <?= htmlspecialchars($order['size_name']) ?></p>
      <p>Quantity: <?= $order['quantity'] ?></p>
      <p>Unit Price: ₱<?= number_format($order['unit_price'],2) ?></p>
      <p>Total: ₱<?= number_format($order['total_price'],2) ?></p>
      <?php if(!empty($order['toppings'])): ?>
        <p class="topping">Toppings:</p>
        <ul>
          <?php foreach($order['toppings'] as $t): ?>
            <li><?= htmlspecialchars($t['topping_name']) ?> +₱<?= $t['topping_price'] ?></li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
      <p class="status">Status: <?= htmlspecialchars($order['status']) ?> | Ordered: <?= $order['order_date'] ?></p>
    </div>
  </article>
  <?php endforeach; ?>
<?php endif; ?>
</section>

<script>
const profileBtn = document.getElementById('profileBtn');
const profileDropdown = document.getElementById('profileDropdown');
profileBtn.onclick = e=>{ e.stopPropagation(); profileDropdown.style.display = profileDropdown.style.display==='block'?'none':'block'; };
document.addEventListener('click',()=>profileDropdown.style.display='none');
</script>

</body>
</html>
