<?php
session_start();
include "db_connect.php";

$email = $_POST['email'];
$pass  = $_POST['pass'];

$stmt = $conn->prepare(
  "SELECT id, first_name, last_name, email, address, password
   FROM users WHERE email = ?"
);
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {
    if (password_verify($pass, $row['password'])) {

        // ✅ STORE USER IN SESSION
        $_SESSION['user'] = [
          'id' => $row['id'],
          'first_name' => $row['first_name'],
          'last_name' => $row['last_name'],
          'email' => $row['email'],
          'address' => $row['address']
        ];

        header("Location: home.php");
        exit;
    }
}

header("Location: index.html?error=1");
exit;
