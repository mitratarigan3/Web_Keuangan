<?php
$host = "localhost";
$user = "root";
$pass = "";
$db   = "db_keuangan"; 

// Membuat koneksi
$conn = new mysqli($host, $user, $pass, $db);

// Menambahkan alias $koneksi agar tidak error pada proses_login.php
$koneksi = $conn; 

// Cek koneksi
if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}
?>