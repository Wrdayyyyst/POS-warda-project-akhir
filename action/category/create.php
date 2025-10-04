<?php
require_once '../../system/config.php';
require_once '../../system/query/category.php';
session_start();

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: ../../page/login.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $category_name = trim($_POST['category_name']);
    if (!empty($category_name)) {
        if (addCategory($pdo, $category_name)) {
            header("location: ../../page/master/category.php");
            exit;
        } else {
            echo "Terjadi kesalahan saat menambahkan kategori.";
        }
    } else {
        echo "Nama kategori tidak boleh kosong.";
    }
}
?>