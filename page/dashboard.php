<?php
session_start();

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

// Mengambil data untuk Dashboard
// 1. Total Produk
$total_produk = 0;
$stmt_produk = $pdo->query("SELECT COUNT(*) AS total FROM products");
$result_produk = $stmt_produk->fetch(PDO::FETCH_ASSOC);
if ($result_produk) {
    $total_produk = $result_produk['total'];
}

// 2. Transaksi Hari Ini (Logic for Dashboard Card)
$transaksi_hari_ini = 0;
$today = date("Y-m-d");
$stmt_transaksi = $pdo->prepare("SELECT COUNT(*) AS total FROM transactions WHERE DATE(created_at) = ?");
$stmt_transaksi->execute([$today]);
$result_transaksi = $stmt_transaksi->fetch(PDO::FETCH_ASSOC);
if ($result_transaksi) {
    $transaksi_hari_ini = $result_transaksi['total'];
}

// 3. Data Penjualan Bulanan untuk Grafik
$stmt_grafik = $pdo->query("SELECT DATE_FORMAT(created_at, '%Y-%m') AS month, SUM(total_amount) AS total_sales FROM transactions GROUP BY month ORDER BY month");
$monthly_sales_data = $stmt_grafik->fetchAll(PDO::FETCH_ASSOC);

$labels = [];
$data = [];
foreach ($monthly_sales_data as $row) {
    $labels[] = date('F Y', strtotime($row['month']));
    $data[] = $row['total_sales'];
}
$chart_data = json_encode(['labels' => $labels, 'data' => $data]);

// Menentukan konten halaman berdasarkan URL
$page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin | POS System</title>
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
        .card-container { display: flex; gap: 20px; margin-bottom: 30px; }
        .card { background-color: #ffffff; border-radius: 12px; box-shadow: 0 4px 10px rgba(0, 0, 0, 0.05); padding: 25px; flex-grow: 1; text-align: left; }
        .card h3 { font-size: 16px; color: #888; margin: 0; }
        .card .value { font-size: 36px; font-weight: bold; color: #333; margin-top: 10px; }
        .content-section { background-color: #ffffff; border-radius: 12px; box-shadow: 0 4px 10px rgba(0, 0, 0, 0.05); padding: 25px; }
        .content-section h3 { margin-top: 0; color: #333; }
        .content-section p { color: #888; }
        .table-container { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background-color: #f4f4f4; color: #333; }
        tr:hover { background-color: #f9f9f9; }
    </style>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>

    <div class="sidebar">
        <div class="logo-container">
            <span class="logo-text">POS System</span>
        </div>
        <ul class="nav-menu">
            <li><a href="?page=dashboard" class="<?php echo ($page == 'dashboard') ? 'active' : ''; ?>">Dashboard</a></li>
            <li><a href="transaksi.php">Transaksi</a></li>
            <li><a href="masterdata.php">Master Data</a></li>
            <li><a href="laporan.php">Laporan</a></li>
        </ul>
        <div class="user-info">
            Super Admin | <a href="logout.php">Logout</a>
        </div>
    </div>

    <div class="main-content">
        <div class="header">
            <?php 
                if ($page == 'dashboard') {
                    echo 'Dashboard';
                } elseif ($page == 'transaksi') {
                    echo 'Transaksi';
                } elseif ($page == 'master_data') {
                    echo 'Master Data';
                } elseif ($page == 'laporan') {
                    echo 'Laporan';
                }
            ?>
        </div>

        <?php if ($page == 'dashboard'): ?>
            <div class="card-container">
                <div class="card">
                    <h3>Total Produk</h3>
                    <div class="value"><?php echo $total_produk; ?></div>
                </div>
                <div class="card">
                    <h3>Transaksi Hari Ini</h3>
                    <div class="value"><?php echo $transaksi_hari_ini; ?></div>
                </div>
            </div>
            
            <div class="content-section">
                <h3>Grafik Penjualan Bulanan</h3>
                <canvas id="monthlySalesChart" width="400" height="200"></canvas>
            </div>

        <?php elseif ($page == 'transaksi'): 
            // Ambil semua transaksi hari ini
            $stmt_list_transaksi = $pdo->prepare("SELECT * FROM transactions WHERE DATE(created_at) = ? ORDER BY created_at DESC");
            $stmt_list_transaksi->execute([$today]);
            $transactions_today = $stmt_list_transaksi->fetchAll(PDO::FETCH_ASSOC);
        ?>
            <div class="content-section">
                <h3>Daftar Transaksi Hari Ini</h3>
                <?php if (count($transactions_today) > 0): ?>
                    <div class="table-container">
                        <table>
                            <thead>
                                <tr>
                                    <th>ID Transaksi</th>
                                    <th>Total Jumlah</th>
                                    <th>Waktu</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($transactions_today as $transaksi): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($transaksi['id']); ?></td>
                                        <td>Rp <?php echo number_format($transaksi['total_amount'], 2, ',', '.'); ?></td>
                                        <td><?php echo date('H:i:s', strtotime($transaksi['created_at'])); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p>Tidak ada transaksi hari ini.</p>
                <?php endif; ?>
            </div>

        <?php elseif ($page == 'master_data'): ?>
            <div class="content-section">
                <h3>Halaman Master Data</h3>
                <p>Konten untuk halaman master data akan diletakkan di sini. Anda bisa membuat sub-menu di sini (Admin, Customer, Category, Product).</p>
            </div>

        <?php elseif ($page == 'laporan'): ?>
            <div class="content-section">
                <h3>Halaman Laporan</h3>
                <p>Konten untuk halaman laporan akan diletakkan di sini.</p>
            </div>
            
        <?php endif; ?>
    </div>

    <script>
    const chartData = <?php echo $chart_data; ?>;
    const ctx = document.getElementById('monthlySalesChart');
    if (ctx) {
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: chartData.labels,
                datasets: [{
                    label: 'Penjualan Bulanan',
                    data: chartData.data,
                    backgroundColor: 'rgba(74, 144, 226, 0.8)',
                    borderColor: 'rgba(74, 144, 226, 1)',
                    borderWidth: 1
                }]
            },
            options: {
                scales: {
                    y: { beginAtZero: true, title: { display: true, text: 'Total Penjualan' } },
                    x: { title: { display: true, text: 'Bulan' } }
                },
                responsive: true,
                maintainAspectRatio: false
            }
        });
    }
    </script>
</body>
</html>