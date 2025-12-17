<?php
session_start();
include "db_connect.php";

// Error reporting to catch SQL issues
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

if(!isset($_SESSION['user_id'])){
    header("Location:index.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT * FROM users WHERE id=? LIMIT 1");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

// Fetch products
$products = $conn->query("SELECT * FROM products ORDER BY id DESC")->fetch_all(MYSQLI_ASSOC);

// Fetch toppings from database
$toppings = $conn->query("SELECT * FROM order_toppings ORDER BY topping_name ASC")->fetch_all(MYSQLI_ASSOC);

// --- AJAX Order Handler ---
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_order'){
    ob_clean();
    header('Content-Type: application/json');
    try {
        $p_id = intval($_POST['product_id']);
        $size_price = floatval($_POST['size_price']);
        $qty = intval($_POST['quantity']);
        $sel_tops = $_POST['toppings'] ?? [];

        // 1. Get Product Name
        $st = $conn->prepare("SELECT name FROM products WHERE id=?");
        $st->bind_param("i", $p_id); $st->execute();
        $p_data = $st->get_result()->fetch_assoc();

        // 2. Process Toppings & Final Total
        $top_total = 0; $top_names = [];
        $rec_map = [101=>['n'=>'Extra Cheese','p'=>50], 102=>['n'=>'Pepperoni','p'=>70], 103=>['n'=>'Mushrooms','p'=>40], 104=>['n'=>'Olives','p'=>30]];

        foreach($sel_tops as $tid) {
            if(isset($rec_map[$tid])) {
                $top_total += $rec_map[$tid]['p']; $top_names[] = $rec_map[$tid]['n'];
            } else {
                $st2 = $conn->prepare("SELECT topping_name, topping_price FROM order_toppings WHERE id=?");
                $st2->bind_param("i", $tid); $st2->execute();
                $tr = $st2->get_result()->fetch_assoc();
                if($tr) { $top_total += $tr['topping_price']; $top_names[] = $tr['topping_name']; }
            }
        }

        $unit_price = $size_price + $top_total;
        $final_total = $unit_price * $qty;
        $size_label = ($size_price >= 899) ? 'Large' : (($size_price >= 699) ? 'Medium' : 'Small');
        $full_product_name = $p_data['name'] . (count($top_names) > 0 ? " (" . implode(", ", $top_names) . ")" : "");

        // 3. Insert into 'orders'
        $stmt = $conn->prepare("INSERT INTO orders (user_id, order_date, status) VALUES (?, NOW(), 'Pending')");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $order_id = $conn->insert_id;

        // 4. Insert into 'order_items'
        $stmt_item = $conn->prepare("INSERT INTO order_items (order_id, product_id, product_name, size_name, quantity, unit_price, total_price) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt_item->bind_param("iissidd", $order_id, $p_id, $full_product_name, $size_label, $qty, $unit_price, $final_total);
        $stmt_item->execute();

        echo json_encode(['status'=>'success', 'message'=>'Order #'.$order_id.' placed successfully!']);
    } catch (Exception $e) {
        echo json_encode(['status'=>'error', 'message'=> $e->getMessage()]);
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Hour Pizza - Home</title>
    <link rel="stylesheet" href="https://cdn-uicons.flaticon.com/uicons-regular-rounded/css/uicons-regular-rounded.css">
    <style>
        body{margin:0;font-family:Inter,Arial,sans-serif;background:#fff;color:#222}
        .navbar{display:flex;justify-content:space-between;align-items:center;padding:14px 20px;border-bottom:1px solid #eee;position:sticky;top:0;background:#fff;z-index:100}
        .logo{display:flex;align-items:center;gap:12px}
        .logo img{width:46px;height:46px;border-radius:10px}
        .logo h1{margin:0;font-size:20px;color:#8200da}
        .products{display:flex;flex-wrap:wrap;gap:20px;justify-content:center;padding:24px;max-width:1200px;margin:auto}
        .card{width:300px;background:#fff;border-radius:14px;box-shadow:0 6px 20px rgba(0,0,0,.06);overflow:hidden;display:flex;flex-direction:column}
        .card .image{height:200px;background-size:cover;background-position:center}
        .card-content{padding:16px}
        .bottom{display:flex;justify-content:space-between;align-items:center;padding:0 16px 16px}
        .add-btn{background:linear-gradient(90deg,#ac46ff,#f6329a);border:none;color:#fff;padding:10px 14px;border-radius:10px;cursor:pointer;font-weight:600}
        .modal-overlay{position:fixed;inset:0;background:rgba(0,0,0,.45);display:none;align-items:center;justify-content:center;z-index:1000;padding:20px}
        .modal-overlay.show{display:flex}
        .custom-modal{background:#fff;border-radius:18px;max-width:440px;width:100%;padding:24px;max-height:85vh;overflow-y:auto}
        .section-title{margin:15px 0 8px;font-weight:700;color:#8200da;font-size:14px;text-transform:uppercase}
        .dropdown{position:absolute;top:56px;right:40px;background:#fff;border-radius:14px;box-shadow:0 12px 40px rgba(0,0,0,.14);padding:12px;min-width:220px;z-index:200;display:none}
        .nav-btn{background:none;border:none;font-size:16px;color:#8200da;cursor:pointer;font-weight:600}
    </style>
</head>
<body>

<header class="navbar">
    <div class="logo"><img src="https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcRNhCZhxY_K0CUa6tZZOInH-FJuVklhurd0lA&s"><h1>Hour Pizza</h1></div>
    <nav style="display:flex;gap:15px;align-items:center">
        <button class="nav-btn" onclick="location.href='orders.php'">My Orders</button>
        <button class="nav-btn" id="profileBtn">Hi, <?= htmlspecialchars($user['first_name']) ?> <i class="fi fi-rr-angle-small-down"></i></button>
        <div id="profileDropdown" class="dropdown">
            <p style="margin:0;font-size:12px;color:#777">Logged in as</p>
            <p style="margin:4px 0 10px;font-weight:bold"><?= htmlspecialchars($user['email']) ?></p>
            <button onclick="location.href='logout.php'" style="width:100%;text-align:left;padding:8px;border:none;background:none;cursor:pointer">Logout</button>
        </div>
    </nav>
</header>

<div class="products">
    <?php foreach($products as $p): ?>
    <div class="card">
        <div class="image" style="background-image:url('uploads/<?= $p['image_url'] ?>')"></div>
        <div class="card-content">
            <h3 style="margin:0;color:#8200da"><?= htmlspecialchars($p['name']) ?></h3>
            <p style="font-size:14px;color:#666;margin:8px 0"><?= htmlspecialchars($p['description']) ?></p>
        </div>
        <div class="bottom">
            <strong>₱<?= number_format($p['base_price'],2) ?></strong>
            <button class="add-btn" data-id="<?= $p['id'] ?>" data-name="<?= htmlspecialchars($p['name']) ?>">Add to Order</button>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<div class="modal-overlay" id="orderModal">
    <div class="custom-modal">
        <h2 id="modalName" style="margin:0 0 10px;color:#8200da"></h2>
        
        <div class="section-title">Step 1: Choose Size</div>
        <label><input type="radio" name="size" value="499" checked> Small - ₱499</label><br>
        <label><input type="radio" name="size" value="699"> Medium - ₱699</label><br>
        <label><input type="radio" name="size" value="899"> Large - ₱899</label>

        <div class="section-title">Step 2: Add Toppings</div>
        <label><input type="checkbox" name="topping" value="101" data-price="50"> Extra Cheese (+₱50)</label><br>
        <label><input type="checkbox" name="topping" value="102" data-price="70"> Pepperoni (+₱70)</label><br>
        <?php foreach($toppings as $t): ?>
            <label><input type="checkbox" name="topping" value="<?= $t['id'] ?>" data-price="<?= $t['topping_price'] ?>"> <?= $t['topping_name'] ?> (+₱<?= $t['topping_price'] ?>)</label><br>
        <?php endforeach; ?>

        <div class="section-title">Step 3: Quantity</div>
        <input type="number" id="modalQty" value="1" min="1" style="width:60px;padding:8px;border-radius:8px;border:1px solid #ddd">

        <div style="margin-top:25px;border-top:2px solid #f9f9f9;padding-top:15px">
            <h3 style="margin:0 0 15px">Order Total: ₱<span id="modalTotal">0.00</span></h3>
            <button id="placeOrderBtn" style="width:100%;padding:14px;background:linear-gradient(90deg,#ac46ff,#f6329a);color:#fff;border:none;border-radius:12px;font-weight:bold;cursor:pointer">PLACE ORDER</button>
            <button onclick="document.getElementById('orderModal').classList.remove('show')" style="width:100%;background:none;border:none;margin-top:10px;color:grey;cursor:pointer">Cancel</button>
        </div>
    </div>
</div>

<script>
// Navbar Dropdown
document.getElementById('profileBtn').onclick = (e) => {
    e.stopPropagation();
    const d = document.getElementById('profileDropdown');
    d.style.display = d.style.display === 'block' ? 'none' : 'block';
};
document.onclick = () => document.getElementById('profileDropdown').style.display = 'none';

// Order Modal Logic
const modal = document.getElementById('orderModal');
let curItem = {};

document.querySelectorAll('.add-btn').forEach(btn => {
    btn.onclick = () => {
        curItem = { id: btn.dataset.id, name: btn.dataset.name };
        document.getElementById('modalName').innerText = curItem.name;
        updateTotal();
        modal.classList.add('show');
    };
});

function updateTotal() {
    let base = parseFloat(document.querySelector('input[name="size"]:checked').value);
    let tops = 0;
    document.querySelectorAll('input[name="topping"]:checked').forEach(t => tops += parseFloat(t.dataset.price));
    let qty = parseInt(document.getElementById('modalQty').value) || 1;
    document.getElementById('modalTotal').innerText = ((base + tops) * qty).toFixed(2);
}

document.querySelectorAll('input, #modalQty').forEach(el => el.onchange = updateTotal);

// Final AJAX Submission
document.getElementById('placeOrderBtn').onclick = function() {
    this.disabled = true;
    this.innerText = "Processing...";

    const fd = new FormData();
    fd.append('action', 'add_order');
    fd.append('product_id', curItem.id);
    fd.append('size_price', document.querySelector('input[name="size"]:checked').value);
    fd.append('quantity', document.getElementById('modalQty').value);
    document.querySelectorAll('input[name="topping"]:checked').forEach(t => fd.append('toppings[]', t.value));

    fetch('', { method: 'POST', body: fd })
    .then(r => r.json())
    .then(res => {
        if(res.status === 'success') {
            alert(res.message);
            location.href = 'orders.php';
        } else {
            alert("Error: " + res.message);
            this.disabled = false;
            this.innerText = "PLACE ORDER";
        }
    })
    .catch(err => {
        alert("Server Error. Check your database connection.");
        this.disabled = false;
        this.innerText = "PLACE ORDER";
    });
};
</script>
</body>
</html>