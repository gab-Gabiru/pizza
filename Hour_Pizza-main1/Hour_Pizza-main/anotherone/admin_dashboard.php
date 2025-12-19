<?php
session_start();
include "db_connect.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit;
}

$users = $conn->query("SELECT id, first_name, email FROM users WHERE role = 'user'")->fetch_all(MYSQLI_ASSOC);
$pizzas = $conn->query("SELECT * FROM products")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard</title>
    <style>
        body { font-family: Inter, sans-serif; background: #f8f9fa; margin: 0; }
        .nav { background: #fff; padding: 15px 30px; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #ddd; }
        .hero { background: linear-gradient(160deg, #59168b, #e50076); color: #fff; padding: 40px; text-align: center; margin: 20px; border-radius: 20px; }
        .container { display: flex; gap: 20px; padding: 20px; }
        .box { background: #fff; padding: 20px; border-radius: 15px; flex: 1; box-shadow: 0 5px 15px rgba(0,0,0,0.05); }
        .btn-add { background: #8200da; color: #fff; border: none; padding: 10px 20px; border-radius: 10px; cursor: pointer; }
        .modal { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); align-items: center; justify-content: center; }
        input, textarea, select { width: 100%; padding: 12px; margin: 8px 0; border: 1px solid #ddd; border-radius: 10px; box-sizing: border-box; }
    </style>
</head>
<body>

<div class="nav">
    <h2>Hour Pizza Admin</h2>
    <span>Welcome, <strong>Gabiru</strong> <a href="logout.php" style="color:red; margin-left:10px;">Logout</a></span>
</div>

<div class="hero">
    <h1>Management Dashboard</h1>
    <p>Add new flavors and manage your users.</p>
</div>

<div class="container">
    <div class="box">
        <h3>Menu Items <button class="btn-add" onclick="document.getElementById('m').style.display='flex'">+ Add New</button></h3>
        <?php foreach($pizzas as $p): ?>
            <div style="display:flex; justify-content:space-between; padding:10px; border-bottom:1px solid #eee;">
                <span><?= htmlspecialchars($p['name']) ?> (<?= htmlspecialchars($p['tag']) ?>)</span>
                <strong>₱<?= $p['base_price'] ?></strong>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<div class="modal" id="m">
    <div style="background:#fff; padding:30px; border-radius:20px; width:400px;">
        <h3>Add New Pizza</h3>
        <form action="admin_actions.php" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" value="add_pizza">
            <input type="text" name="name" placeholder="Pizza Name" required>
            <textarea name="description" placeholder="Description (e.g. Traditional pepperoni...)" required></textarea>
            <select name="tag">
                <option value="Classic">Classic</option>
                <option value="Best Seller">Best Seller</option>
                <option value="New">New</option>
            </select>
            <input type="number" name="price" placeholder="Price" required>
            <input type="file" name="image" required>
            <button type="submit" class="btn-add" style="width:100%; margin-top:10px;">Save Pizza</button>
            <button type="button" onclick="document.getElementById('m').style.display='none'" style="width:100%; background:none; border:none; color:gray; cursor:pointer;">Cancel</button>
        </form>
    </div>
</div>

</body>
</html>