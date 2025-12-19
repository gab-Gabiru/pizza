<?php
session_start();
include "db_connect.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    exit("Unauthorized");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST['action'] === 'add_pizza') {
    $name = $_POST['name'];
    $desc = $_POST['description'];
    $tag  = $_POST['tag'];
    $price = $_POST['price'];

    // Handle Image Upload
    $target_dir = "uploads/";
    if (!file_exists($target_dir)) mkdir($target_dir, 0777, true);
    
    $image_name = time() . "_" . basename($_FILES["image"]["name"]);
    $target_file = $target_dir . $image_name;

    if (move_uploaded_file($_FILES["image"]["tmp_name"], $target_file)) {
        $stmt = $conn->prepare("INSERT INTO products (name, description, tag, base_price, image_url) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssd s", $name, $desc, $tag, $price, $target_file);
        
        if ($stmt->execute()) {
            header("Location: admin_dashboard.php?success=1");
        } else {
            echo "Error: " . $conn->error;
        }
    }
}
?>