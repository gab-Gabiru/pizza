<?php
session_start();
header('Content-Type: application/json');

// --- DATABASE SETTINGS ---
$host = 'localhost';
$dbname = 'hourpizza'; // <--- CHANGE THIS TO YOUR DATABASE NAME
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Get JSON data
    $json = file_get_contents('php://input');
    $data = json_decode($json, true);

    if (!$data || empty($data['items'])) {
        throw new Exception('Cart is empty.');
    }

    $pdo->beginTransaction();

    // 1. Insert into orders
    $stmt = $pdo->prepare("INSERT INTO orders (user_id, customer_name, email, phone, delivery_address, subtotal, delivery_fee, total_amount, payment_method) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([
        $_SESSION['user_id'] ?? 0,
        $data['customer_name'],
        $data['email'],
        $data['phone'],
        $data['address'],
        $data['subtotal'],
        $data['delivery_fee'],
        $data['total'],
        $data['payment_method']
    ]);

    $orderId = $pdo->lastInsertId();

    // 2. Insert items
    $itemStmt = $pdo->prepare("INSERT INTO order_items (order_id, product_name, size_name, quantity, price, toppings) VALUES (?, ?, ?, ?, ?, ?)");
    foreach ($data['items'] as $item) {
        $toppings = !empty($item['toppings']) ? implode(', ', array_column($item['toppings'], 'name')) : 'None';
        $itemStmt->execute([
            $orderId,
            $item['product_name'],
            $item['size']['name'],
            $item['quantity'],
            $item['total_price'],
            $toppings
        ]);
    }

    $pdo->commit();
    echo json_encode(['success' => true]);

} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}