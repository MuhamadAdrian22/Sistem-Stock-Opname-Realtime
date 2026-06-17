<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

$host     = "localhost";
$user     = "root";
$password = ""; 
$database = "db_coffee_shop"; // Pastikan tidak ada spasi

$conn = mysqli_connect($host, $user, $password, $database);

if (!$conn) {
    die("Koneksi gagal: " . mysqli_connect_error());
}
?>