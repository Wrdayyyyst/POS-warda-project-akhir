<?php
require_once '../../system/config.php';
require_once '../../system/query/product.php';
require_once '../../system/query/category.php';
session_start();

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: ../login.php");
    exit;
}

// Proses form tambah produk
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = $_POST['name'];
    $category_id = $_POST['category_id'];
    $price = $_POST['price'];
    $stock = $_POST['stock'];

    addProduct($pdo, $name, $category_id, $price, $stock);
    header("location: product.php");
    exit;
}

$products = getAllProducts($pdo);
$categories = getAllCategories($pdo);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <title>Master Produk</title>
</head>
<body>
    <h2>Master Produk</h2>
    <h3>Tambah Produk Baru</h3>
    <form action="product.php" method="post">
        <div>
            <label>Nama Produk</label>
            <input type="text" name="name" required>
        </div>
        <div>
            <label>Kategori</label>
            <select name="category_id" required>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label>Harga</label>
            <input type="number" step="0.01" name="price" required>
        </div>
        <div>
            <label>Stok</label>
            <input type="number" name="stock" required>
        </div>
        <div>
            <input type="submit" value="Tambah Produk">
        </div>
    </form>

    <hr>
    
    <h3>Daftar Produk</h3>
    <table border="1">
        <thead>
            <tr>
                <th>ID</th>
                <th>Nama Produk</th>
                <th>Kategori</th>
                <th>Harga</th>
                <th>Stok</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($products as $prod): ?>
                <tr>
                    <td><?php echo $prod['id']; ?></td>
                    <td><?php echo htmlspecialchars($prod['name']); ?></td>
                    <td><?php echo htmlspecialchars($prod['category_name']); ?></td>
                    <td>$<?php echo number_format($prod['price'], 2); ?></td>
                    <td><?php echo $prod['stock']; ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</body>
</html>