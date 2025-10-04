<?php

// Konfigurasi Database
$host = 'localhost'; // Ganti jika host database Anda berbeda
$db_name = 'db_projectakhir'; // Ganti dengan nama database Anda
$username = 'root'; // Ganti dengan username database Anda
$password = ''; // Ganti dengan password database Anda

// Membuat koneksi database menggunakan PDO
try {
    $conn = new PDO("mysql:host=$host;dbname=$db_name;charset=utf8", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    // echo "Koneksi database berhasil!"; // Opsional: untuk menguji koneksi
} catch(PDOException $e) {
    // Jika koneksi gagal, hentikan skrip dan tampilkan pesan kesalahan
    die("Koneksi gagal: " . $e->getMessage());
}

?>
