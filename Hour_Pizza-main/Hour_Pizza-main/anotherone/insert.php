<?php
include "db_connect.php";
//connect to db
$firstname = $_POST['first_name'];
$lastname = $_POST['last_name'];
$password = $_POST['pass'];
$address = $_POST['address'];

$email = $_POST['email'];
$hashedPass = password_hash($password, PASSWORD_DEFAULT);


$stmt = $conn->prepare(
  "INSERT INTO users (first_name, last_name, email, password, address)
   VALUES (?, ?, ?, ?, ?)"
);

$stmt->bind_param(
  "sssss",
  $firstname,
  $lastname,
  $email,
  $hashedPass,
  $address
);

if ($stmt->execute()) {
    echo "Data inserted successfully!";
} else {
    echo "Error: " . $stmt->error;
}

mysqli_close($conn);
?>