<?php
require_once '../../system/config.php';
require_once '../../system/query/product.php';
session_start();

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: ../../page/login.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $cart_items = json_decode($_POST['cart_items'], true);
    $total_payment = $_POST['total_payment'];
    $total_products = $_POST['total_products'];
    $admin_id = $_SESSION['id'];

    try {
        $pdo->beginTransaction();

        // 1. Masukkan data ke tabel orders
        $sql_order = "INSERT INTO orders (admin_id, total_payment, total_products) VALUES (:admin_id, :total_payment, :total_products)";
        $stmt_order = $pdo->prepare($sql_order);
        $stmt_order->bindParam(':admin_id', $admin_id, PDO::PARAM_INT);
        $stmt_order->bindParam(':total_payment', $total_payment, PDO::PARAM_STR);
        $stmt_order->bindParam(':total_products', $total_products, PDO::PARAM_INT);
        $stmt_order->execute();
        $order_id = $pdo->lastInsertId();

        // 2. Masukkan detail produk ke tabel order_products dan update stok
        $sql_order_product = "INSERT INTO order_products (order_id, product_id, quantity, total_price) VALUES (:order_id, :product_id, :quantity, :total_price)";
        $stmt_order_product = $pdo->prepare($sql_order_product);

        foreach ($cart_items as $item) {
            $stmt_order_product->bindParam(':order_id', $order_id, PDO::PARAM_INT);
            $stmt_order_product->bindParam(':product_id', $item['id'], PDO::PARAM_INT);
            $stmt_order_product->bindParam(':quantity', $item['quantity'], PDO::PARAM_INT);
            $stmt_order_product->bindParam(':total_price', $item['itemTotal'], PDO::PARAM_STR);
            $stmt_order_product->execute();

            // Panggil fungsi untuk mengurangi stok
            updateStock($pdo, $item['id'], $item['quantity']);
        }

        $pdo->commit();
        echo json_encode(["success" => true, "message" => "Transaksi berhasil!"]);

    } catch (Exception $e) {
        $pdo->rollBack();
        echo json_encode(["success" => false, "message" => "Transaksi gagal: " . $e->getMessage()]);
    }
}
?>