<?php
// Pastikan file koneksi database sudah di-load
require_once 'config.php'; // Ganti 'config.php' dengan jalur yang benar jika berbeda.

// Data Admin Baru
$admin_name = 'Super Admin';
$admin_email = 'admin2@pos.com'; // Contoh email baru
$plain_password = 'secretpassword123';

// Enkripsi password menggunakan password_hash()
$hashed_password = password_hash($plain_password, PASSWORD_BCRYPT);

// Memasukkan data admin baru ke database
try {
    $sql = "INSERT INTO admins (name, email, password) VALUES (:name, :email, :password)";
    $stmt = $conn->prepare($sql);
    $stmt->bindParam(':name', $admin_name);
    $stmt->bindParam(':email', $admin_email);
    $stmt->bindParam(':password', $hashed_password);
    
    if ($stmt->execute()) {
        echo "Admin baru berhasil ditambahkan! Anda bisa login dengan:<br>";
        echo "<b>Email:</b> " . $admin_email . "<br>";
        echo "<b>Password:</b> " . $plain_password . "<br>";
    } else {
        echo "Gagal menambahkan admin baru.";
    }
} catch (PDOException $e) {
    echo "Terjadi kesalahan: " . $e->getMessage();
}

?>
