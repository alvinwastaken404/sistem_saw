<?php
require_once __DIR__ . '/error.php';
$host = 'localhost';
$user = 'root';
$password = '';
$database = 'spk_test';
$koneksi = mysqli_connect($host, $user, $password, $database);
if (!$koneksi) {
    die("Koneksi gagal: " . mysqli_connect_error());
}
?>