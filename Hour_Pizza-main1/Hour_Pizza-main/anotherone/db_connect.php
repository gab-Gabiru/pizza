<?php
$conn = new mysqli("localhost", "root", "", "hourpizza");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>
