<?php
include "db_connect.php";

if (!is_dir("uploads")) { mkdir("uploads", 0777, true); }

/* ===============================
   HANDLE POST REQUESTS
================================ */
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // --- CASE 1: EDITING A USER (Including Password) ---
    if (isset($_POST['action']) && $_POST['action'] === 'edit_user') {
        $u_id    = $_POST["user_id"];
        $f_name  = trim($_POST["first_name"]);
        $l_name  = trim($_POST["last_name"]);
        $u_email = trim($_POST["email"]);
        $u_pass  = trim($_POST["password"]);

        if (!empty($u_pass)) {
            // If admin typed a new password, hash it and update
            $hashed_pass = password_hash($u_pass, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE users SET first_name=?, last_name=?, email=?, password=? WHERE id=?");
            $stmt->bind_param("ssssi", $f_name, $l_name, $u_email, $hashed_pass, $u_id);
        } else {
            // If password field is empty, don't change the existing password
            $stmt = $conn->prepare("UPDATE users SET first_name=?, last_name=?, email=? WHERE id=?");
            $stmt->bind_param("sssi", $f_name, $l_name, $u_email, $u_id);
        }
        
        $stmt->execute();
        $success = "User updated successfully!";
    } 
    // --- CASE 2: ADD/EDIT PRODUCT ---
    else {
        $id = $_POST["id"] ?? "";
        $name = trim($_POST["name"]);
        $base_price = trim($_POST["base_price"]);
        $description = trim($_POST["description"]);
        $image_name = "";

        if (!empty($_FILES["image"]["name"])) {
            $ext = pathinfo($_FILES["image"]["name"], PATHINFO_EXTENSION);
            $image_name = uniqid("prod_") . "." . $ext;
            move_uploaded_file($_FILES["image"]["tmp_name"], "uploads/" . $image_name);
        }

        if ($id) {
            if ($image_name) {
                $stmt = $conn->prepare("UPDATE products SET name=?, base_price=?, description=?, image_url=? WHERE id=?");
                $stmt->bind_param("sdssi", $name, $base_price, $description, $image_name, $id);
            } else {
                $stmt = $conn->prepare("UPDATE products SET name=?, base_price=?, description=? WHERE id=?");
                $stmt->bind_param("sdsi", $name, $base_price, $description, $id);
            }
            $stmt->execute();
            $success = "Product updated successfully!";
        } else {
            $stmt = $conn->prepare("INSERT INTO products (name, base_price, description, image_url) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("sdss", $name, $base_price, $description, $image_name);
            $stmt->execute();
            $success = "Product added successfully!";
        }
    }
}

$products = $conn->query("SELECT * FROM products ORDER BY id DESC");
$users = $conn->query("SELECT id, first_name, last_name, email FROM users ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Hour Pizza — Admin Panel</title>
<style>
    body{ font-family:Inter,Arial,sans-serif; background:#f9f9f9; margin:0; color:#222; }
    header{ background:#8200da; color:#fff; padding:20px; text-align:center; }
    .container{ max-width:1200px; margin:40px auto; padding:20px; background:#fff; border-radius:20px; }
    h1,h2{ color:#8200da; text-align:center; }
    form{ display:flex; flex-direction:column; gap:12px; margin-bottom:40px; background:#f3e8ff; padding:20px; border-radius:15px; }
    input, textarea{ padding:12px; border-radius:10px; border:1px solid #ccc; font-family: inherit; }
    button{ padding:12px; border:none; border-radius:12px; background:linear-gradient(90deg,#ac46ff,#f6329a); color:#fff; font-weight:600; cursor:pointer; }
    .success{ text-align:center; color:green; margin-bottom:20px; font-weight:bold; }
    .products{ display:flex; flex-wrap:wrap; gap:20px; justify-content:center; }
    .card{ width:250px; background:#fff; border-radius:14px; box-shadow:0 6px 20px rgba(0,0,0,.06); overflow:hidden; }
    .card .image{ height:150px; background-size:cover; background-position:center; }
    .card-content{ padding:12px; }
    .bottom{ display:flex; justify-content:space-between; padding:12px; align-items:center; }
    table{ width:100%; border-collapse:collapse; margin-top:30px; }
    th,td{ padding:12px; border-bottom:1px solid #ddd; text-align:left; }
    th{ background:#f3e8ff; }
    .edit-badge{ background:#8200da; color:white; padding:4px 8px; border-radius:6px; cursor:pointer; font-size:12px; border:none; }
</style>
</head>
<body>

<header>
    <h1>Admin Panel</h1>
    <p>Manage Products, Users & Security</p>
</header>

<div class="container">

<?php if(isset($success)) echo "<p class='success'>$success</p>"; ?>

<div id="productSection">
    <h2 id="prod-form-title">Manage Product</h2>
    <form method="POST" enctype="multipart/form-data" id="productForm">
        <input type="hidden" name="id" id="pid">
        <input type="text" name="name" id="pname" placeholder="Product name" required>
        <input type="number" step="0.01" name="base_price" id="pprice" placeholder="Base price" required>
        <textarea name="description" id="pdesc" placeholder="Description"></textarea>
        <input type="file" name="image" accept="image/*">
        <button type="submit">Save Product</button>
    </form>
</div>

<div id="userFormContainer" style="display:none;">
    <h2>Edit User Security & Profile</h2>
    <form method="POST">
        <input type="hidden" name="action" value="edit_user">
        <input type="hidden" name="user_id" id="u_id">
        <input type="text" name="first_name" id="u_first" placeholder="First Name" required>
        <input type="text" name="last_name" id="u_last" placeholder="Last Name" required>
        <input type="email" name="email" id="u_email" placeholder="Email Address" required>
        
        <label style="font-size: 12px; color: #666; margin-top: 5px;">New Password (leave blank to keep current)</label>
        <input type="password" name="password" id="u_pass" placeholder="Enter new password">
        
        <button type="submit" style="background:#222;">Update User Account</button>
        <button type="button" onclick="cancelUserEdit()" style="background:#ccc; margin-top:5px; color:#333;">Cancel</button>
    </form>
</div>

<h2>Products</h2>
<div class="products">
<?php while($p = $products->fetch_assoc()): ?>
    <div class="card">
        <div class="image" style="background-image:url('uploads/<?= htmlspecialchars($p['image_url']) ?>')"></div>
        <div class="card-content">
            <h3 style="margin:0;"><?= htmlspecialchars($p['name']) ?></h3>
            <p style="font-size:13px; color:#555;"><?= htmlspecialchars($p['description']) ?></p>
        </div>
        <div class="bottom">
            <strong>₱<?= number_format($p['base_price'],2) ?></strong>
            <button class="edit-badge" onclick="editProduct('<?= $p['id'] ?>','<?= addslashes($p['name']) ?>','<?= $p['base_price'] ?>','<?= addslashes($p['description']) ?>')">Edit</button>
        </div>
    </div>
<?php endwhile; ?>
</div>

<h2>Registered Users</h2>
<table>
    <tr><th>ID</th><th>First</th><th>Last</th><th>Email</th><th>Action</th></tr>
    <?php while($u = $users->fetch_assoc()): ?>
    <tr>
        <td><?= $u['id'] ?></td>
        <td><?= htmlspecialchars($u['first_name']) ?></td>
        <td><?= htmlspecialchars($u['last_name']) ?></td>
        <td><?= htmlspecialchars($u['email']) ?></td>
        <td>
            <button class="edit-badge" onclick="editUser('<?= $u['id'] ?>', '<?= addslashes($u['first_name']) ?>', '<?= addslashes($u['last_name']) ?>', '<?= addslashes($u['email']) ?>')">Edit Account</button>
        </td>
    </tr>
    <?php endwhile; ?>
</table>

</div>

<script>
function editProduct(id,name,price,desc){
    document.getElementById("userFormContainer").style.display = "none";
    document.getElementById("productSection").style.display = "block";
    document.getElementById("pid").value = id;
    document.getElementById("pname").value = name;
    document.getElementById("pprice").value = price;
    document.getElementById("pdesc").value = desc;
    window.scrollTo({top:0,behavior:"smooth"});
}

function editUser(id, first, last, email){
    document.getElementById("productSection").style.display = "none";
    document.getElementById("userFormContainer").style.display = "block";
    document.getElementById("u_id").value = id;
    document.getElementById("u_first").value = first;
    document.getElementById("u_last").value = last;
    document.getElementById("u_email").value = email;
    document.getElementById("u_pass").value = ""; // Clear password field for security
    window.scrollTo({top:0,behavior:"smooth"});
}

function cancelUserEdit() {
    document.getElementById("userFormContainer").style.display = "none";
    document.getElementById("productSection").style.display = "block";
}
</script>
</body>
</html>