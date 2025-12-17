<?php
$servername = "localhost";
$username = "root";
$password = "";
$database = "hour_pizza";

$conn = mysqli_connect($servername, $username, $password, $database);

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}
?>
