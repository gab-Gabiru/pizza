<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) exit;

$host = 'localhost';
$dbname = 'hourpizza';
$db_user = 'root';
$db_pass = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $db_user, $db_pass);
    $data = json_decode(file_get_contents('php://input'), true);

    if ($data['action'] == 'update_info') {
        $stmt = $pdo->prepare("UPDATE users SET first_name=?, last_name=?, age=?, birthday=?, phone=?, address=? WHERE id=?");
        $stmt->execute([$data['firstName'], $data['lastName'], $data['age'], $data['birthday'], $data['phone'], $data['address'], $_SESSION['user_id']]);
        echo json_encode(['success' => true]);
    } 

    elseif ($data['action'] == 'update_password') {
        // First check current password
        $stmt = $pdo->prepare("SELECT password FROM users WHERE id=?");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();

        // Check password (using simple check or password_verify if you hashed them)
        if ($data['currentPass'] !== $user['password']) {
            echo json_encode(['success' => false, 'message' => 'Current password incorrect']);
        } elseif ($data['newPass'] !== $data['confirmPass']) {
            echo json_encode(['success' => false, 'message' => 'New passwords do not match']);
        } else {
            $stmt = $pdo->prepare("UPDATE users SET password=? WHERE id=?");
            $stmt->execute([$data['newPass'], $_SESSION['user_id']]);
            echo json_encode(['success' => true]);
        }
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}