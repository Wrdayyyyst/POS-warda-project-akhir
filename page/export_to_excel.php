<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    die("Akses tidak sah.");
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

// Set header untuk export file Excel
header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment; filename="laporan_penjualan_' . date('Y-m-d') . '.xls"');
header('Pragma: no-cache');
header('Expires: 0');

// Output data sebagai format tabel yang dapat dibaca Excel
echo "ID Transaksi\tTanggal & Waktu\tNama Produk\tJumlah\tHarga Item\tTotal per Item\n";

if (count($report_data) > 0) {
    foreach ($report_data as $row) {
        echo $row['transaction_id'] . "\t";
        echo date('d-m-Y H:i:s', strtotime($row['transaction_date'])) . "\t";
        echo $row['product_name'] . "\t";
        echo $row['quantity'] . "\t";
        echo number_format($row['item_price'], 2, ',', '.') . "\t";
        echo number_format($row['total_item_price'], 2, ',', '.') . "\n";
    }
}
?>