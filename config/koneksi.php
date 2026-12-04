<?php

$host     = "127.0.0.1";
$user     = "admin_basdat";
$password = "123456";
$database = "tubesbasdat";

$conn = mysqli_connect($host, $user, $password, $database);

if (!$conn) {
    die("Koneksi gagal: " . mysqli_connect_error());
}

mysqli_set_charset($conn, "utf8mb4");

?>