<?php
session_start();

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

// Mengambil data laporan
$stmt = $pdo->query("SELECT
    t.id AS transaction_id,
    t.created_at AS transaction_date,
    p.name AS product_name,
    td.quantity,
    td.price AS item_price,
    (td.quantity * td.price) AS total_item_price
FROM
    transaction_details td
JOIN
    transactions t ON td.transaction_id = t.id
JOIN
    products p ON td.product_id = p.id
ORDER BY
    t.created_at DESC, t.id DESC");

$report_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Penjualan | POS System</title>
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
        .export-btn { padding: 10px 20px; background-color: #27ae60; color: #fff; border: none; border-radius: 5px; text-decoration: none; display: inline-block; margin-bottom: 20px; }
        .table-container { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background-color: #f4f4f4; }
        tr:hover { background-color: #f9f9f9; }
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
            <li><a href="masterdata.php">Master Data</a></li>
            <li><a href="laporan.php" class="active">Laporan</a></li>
        </ul>
        <div class="user-info">
            Super Admin | <a href="logout.php">Logout</a>
        </div>
    </div>
    
    <div class="main-content">
        <div class="header">Laporan Penjualan</div>
        
        <div class="content-section">
            <a href="export_to_excel.php" class="export-btn">Export ke Excel</a>

            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>ID Transaksi</th>
                            <th>Tanggal & Waktu</th>
                            <th>Nama Produk</th>
                            <th>Jumlah</th>
                            <th>Harga Item</th>
                            <th>Total per Item</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($report_data) > 0): ?>
                            <?php foreach ($report_data as $row): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($row['transaction_id']); ?></td>
                                    <td><?php echo date('d-m-Y H:i:s', strtotime($row['transaction_date'])); ?></td>
                                    <td><?php echo htmlspecialchars($row['product_name']); ?></td>
                                    <td><?php echo htmlspecialchars($row['quantity']); ?></td>
                                    <td>Rp <?php echo number_format($row['item_price'], 2, ',', '.'); ?></td>
                                    <td>Rp <?php echo number_format($row['total_item_price'], 2, ',', '.'); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6">Belum ada data penjualan.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>