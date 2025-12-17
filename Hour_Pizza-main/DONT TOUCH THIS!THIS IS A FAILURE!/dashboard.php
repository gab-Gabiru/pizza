<?php
session_start();
include("db_connect.php");

if(!isset($_SESSION['admin'])){
    header("Location: admin_login.php");
    exit();
}

// Add product
if(isset($_POST['add_product'])){
    $name = $_POST['name'];
    $description = $_POST['description'];
    $price = $_POST['price'];
    
    // Handle image upload
    $image = $_FILES['image']['name'];
    $target = "uploads/".basename($image);
    move_uploaded_file($_FILES['image']['tmp_name'], $target);

    $stmt = $conn->prepare("INSERT INTO products (name, description, price, image) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssds", $name, $description, $price, $image);
    $stmt->execute();
    $success = "Product added successfully!";
}

// Fetch existing products
$products = $conn->query("SELECT * FROM products");
?>

<h2>Admin Dashboard</h2>
<a href="logout.php">Logout</a>

<h3>Add Product</h3>
<form method="POST" enctype="multipart/form-data">
    <input type="text" name="name" placeholder="Product Name" required /><br/>
    <textarea name="description" placeholder="Description"></textarea><br/>
    <input type="number" step="0.01" name="price" placeholder="Price" required /><br/>
    <input type="file" name="image" required /><br/>
    <button type="submit" name="add_product">Add Product</button>
</form>
<?php if(isset($success)) echo $success; ?>

<h3>Existing Products</h3>
<ul>
<?php while($row = $products->fetch_assoc()): ?>
    <li><?= $row['name'] ?> - $<?= $row['price'] ?></li>
<?php endwhile; ?>
</ul>
