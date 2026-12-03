<?php
$host = "localhost";
$user = "CHANGE_ME";  // database user
$pass = "CHANGE_ME";  // database password
$db   = "globef";   // Nama database

$conn = mysqli_connect($host, $user, $pass, $db);

if (!$conn) {
    die(json_encode(["status" => "error", "pesan" => "Koneksi database gagal: " . mysqli_connect_error()]));
}
?>
