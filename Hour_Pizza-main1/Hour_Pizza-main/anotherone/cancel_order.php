<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

// --- DATABASE CONNECTION ---
$host = 'localhost';
$dbname = 'hourpizza'; 
$username = 'root';
$password = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['order_id'])) {
    try {
        $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $orderId = $_POST['order_id'];
        $userId = $_SESSION['user_id'];

        // Delete the order only if it belongs to the logged-in user
        $stmt = $pdo->prepare("DELETE FROM orders WHERE id = ? AND user_id = ?");
        $stmt->execute([$orderId, $userId]);

        // Success! Redirect to home.php as requested
        header("Location: home.php?msg=OrderCancelled");
        exit;

    } catch (PDOException $e) {
        die("Error deleting order: " . $e->getMessage());
    }
} else {
    // If accessed directly without a POST request, go back to home
    header("Location: home.php");
    exit;
}
?>