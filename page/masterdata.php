<?php
session_start();

// Cek apakah pengguna sudah login dan memiliki role 'admin'
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    // Jika tidak, alihkan ke halaman lain
    header('Location: dashboard.php');
    exit;
}

// ... (lanjutkan kode halaman master data)

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Database Connection
$host = 'localhost';
$dbname = 'db_projectakhir';
$username_db = 'root';
$password_db = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username_db, $password_db);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Koneksi database gagal: " . $e->getMessage());
}

$message = '';
$error = '';

// --- Logika untuk Menambah Kategori ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_category'])) {
    $category_name = trim($_POST['category_name']);
    if (!empty($category_name)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO categories (name) VALUES (?)");
            $stmt->execute([$category_name]);
            $message = "Kategori '$category_name' berhasil ditambahkan!";
        } catch (PDOException $e) {
            $error = "Gagal menambahkan kategori: " . $e->getMessage();
        }
    } else {
        $error = "Nama kategori tidak boleh kosong.";
    }
}

// --- Logika untuk Menambah Produk ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_product'])) {
    $name = trim($_POST['name']);
    $stock = (int)$_POST['stock'];
    $price = (float)$_POST['price'];
    $category_id = (int)$_POST['category_id'];

    if (!empty($name) && $stock >= 0 && $price >= 0 && $category_id > 0) {
        try {
            $stmt = $pdo->prepare("INSERT INTO products (name, stock, price, category_id) VALUES (?, ?, ?, ?)");
            $stmt->execute([$name, $stock, $price, $category_id]);
            $message = "Produk '$name' berhasil ditambahkan!";
        } catch (PDOException $e) {
            $error = "Gagal menambahkan produk: " . $e->getMessage();
        }
    } else {
        $error = "Data produk tidak lengkap atau tidak valid.";
    }
}

// Mengambil data Kategori dan Produk untuk Tampilan
$stmt_categories = $pdo->query("SELECT * FROM categories ORDER BY name");
$categories = $stmt_categories->fetchAll(PDO::FETCH_ASSOC);

$stmt_products = $pdo->query("SELECT p.id, p.name, p.stock, p.price, c.name as category_name FROM products p JOIN categories c ON p.category_id = c.id ORDER BY p.name");
$products = $stmt_products->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Master Data | POS System</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif; margin: 0; background-color: #f0f2f5; display: flex; }
        .sidebar { width: 250px; background-color: #ffffff; height: 100vh; padding: 20px; box-shadow: 2px 0 5px rgba(0, 0, 0, 0.1); position: fixed; }
        .sidebar .logo-container { text-align: center; margin-bottom: 30px; padding-bottom: 20px; border-bottom: 1px solid #e0e0e0; }
        .sidebar .logo-text { font-size: 24px; font-weight: bold; color: #4a90e2; }
        .sidebar .nav-menu { list-style: none; padding: 0; margin: 0; }
        .sidebar .nav-menu li { margin-bottom: 10px; }
        .sidebar .nav-menu a { display: block; padding: 12px 15px; text-decoration: none; color: #555; border-radius: 8px; transition: background-color 0.3s, color 0.3s; }
        .sidebar .nav-menu a:hover, .sidebar .nav-menu a.active { background-color: #4a90e2; color: #ffffff; }
        .sidebar .user-info { position: absolute; bottom: 20px; left: 20px; right: 20px; padding-top: 20px; border-top: 1px solid #e0e0e0; }
        .sidebar .user-info a { color: #e74c3c; text-decoration: none; margin-left: 15px; }
        .main-content { flex-grow: 1; margin-left: 250px; padding: 40px; }
        .header { font-size: 28px; font-weight: bold; color: #333; margin-bottom: 20px; }
        .content-section { background-color: #ffffff; border-radius: 12px; box-shadow: 0 4px 10px rgba(0, 0, 0, 0.05); padding: 25px; margin-bottom: 20px; }
        .message-box { padding: 15px; border-radius: 8px; margin-bottom: 20px; font-weight: bold; }
        .success { background-color: #d4edda; color: #155724; }
        .error { background-color: #f8d7da; color: #721c24; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: bold; }
        .form-group input, .form-group select { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 5px; box-sizing: border-box; }
        .submit-btn { padding: 10px 15px; background-color: #4a90e2; color: #fff; border: none; border-radius: 5px; cursor: pointer; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background-color: #f4f4f4; }
    </style>
</head>
<body>
    <div class="sidebar">
        <div class="logo-container">
            <span class="logo-text">POS System</span>
        </div>
        <ul class="nav-menu">
            <li><a href="dashboard.php">Dashboard</a></li>
            <li><a href="transaksi.php">Transaksi</a></li>
            <li><a href="master_data.php" class="active">Master Data</a></li>
            <li><a href="laporan.php">Laporan</a></li>
        </ul>
        <div class="user-info">
            Super Admin | <a href="logout.php">Logout</a>
        </div>
    </div>
    
    <div class="main-content">
        <div class="header">Master Data</div>
        
        <?php if ($message): ?>
            <div class="message-box success"><?php echo $message; ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="message-box error"><?php echo $error; ?></div>
        <?php endif; ?>

        <div class="content-section">
            <h3>Kelola Kategori</h3>
            <form action="" method="POST">
                <input type="hidden" name="add_category" value="1">
                <div class="form-group">
                    <label for="category_name">Nama Kategori</label>
                    <input type="text" id="category_name" name="category_name" required>
                </div>
                <button type="submit" class="submit-btn">Tambah Kategori</button>
            </form>
            
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nama Kategori</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($categories as $cat): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($cat['id']); ?></td>
                            <td><?php echo htmlspecialchars($cat['name']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="content-section">
            <h3>Kelola Produk</h3>
            <form action="" method="POST">
                <input type="hidden" name="add_product" value="1">
                <div class="form-group">
                    <label for="product_name">Nama Produk</label>
                    <input type="text" id="product_name" name="name" required>
                </div>
                <div class="form-group">
                    <label for="stock">Stok</label>
                    <input type="number" id="stock" name="stock" required>
                </div>
                <div class="form-group">
                    <label for="price">Harga</label>
                    <input type="number" id="price" name="price" step="0.01" required>
                </div>
                <div class="form-group">
                    <label for="category_id">Kategori</label>
                    <select id="category_id" name="category_id" required>
                        <option value="">Pilih Kategori</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo htmlspecialchars($cat['id']); ?>">
                                <?php echo htmlspecialchars($cat['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="submit-btn">Tambah Produk</button>
            </form>
            
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nama Produk</th>
                        <th>Kategori</th>
                        <th>Stok</th>
                        <th>Harga</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($products as $prod): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($prod['id']); ?></td>
                            <td><?php echo htmlspecialchars($prod['name']); ?></td>
                            <td><?php echo htmlspecialchars($prod['category_name']); ?></td>
                            <td><?php echo htmlspecialchars($prod['stock']); ?></td>
                            <td>Rp <?php echo number_format($prod['price'], 2, ',', '.'); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>