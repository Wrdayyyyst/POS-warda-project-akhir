<?php
session_start();

// Cek user sudah login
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

$error_message = '';
$success_message = '';

// --- Logika Pemrosesan Transaksi (Saat Form Disubmit) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_transaction'])) {
    $cart_items = json_decode($_POST['cart_items'], true);

    if (empty($cart_items)) {
        $error_message = 'Keranjang belanja kosong.';
    } else {
        $total_amount = 0;
        $valid_transaction = true;
        
        // 1. Validasi Stok
        foreach ($cart_items as $item) {
            $stmt = $pdo->prepare("SELECT stock FROM products WHERE id = ?");
            $stmt->execute([$item['product_id']]);
            $product = $stmt->fetch();
            
            if ($item['quantity'] > $product['stock']) {
                $error_message = "Stok produk '{$item['product_name']}' tidak cukup. Stok yang tersedia: {$product['stock']}";
                $valid_transaction = false;
                break;
            }
        }

        if ($valid_transaction) {
            // 2. Hitung Total dan Mulai Transaksi Database
            foreach ($cart_items as $item) {
                $total_amount += $item['price'] * $item['quantity'];
            }

            try {
                $pdo->beginTransaction();

                // 3. Masukkan ke tabel `transactions`
                $stmt = $pdo->prepare("INSERT INTO transactions (total_amount) VALUES (?)");
                $stmt->execute([$total_amount]);
                $transaction_id = $pdo->lastInsertId();

                // 4. Masukkan detail ke tabel `transaction_details` dan update stok
                foreach ($cart_items as $item) {
                    // Insert ke transaction_details
                    $stmt_detail = $pdo->prepare("INSERT INTO transaction_details (transaction_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
                    $stmt_detail->execute([$transaction_id, $item['product_id'], $item['quantity'], $item['price']]);

                    // Update stok produk
                    $stmt_update = $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");
                    $stmt_update->execute([$item['quantity'], $item['product_id']]);
                }

                $pdo->commit();
                $success_message = "Transaksi berhasil! Total: Rp " . number_format($total_amount, 2, ',', '.');
                // Redirect untuk menghindari form resubmission
                header("Location: transaksi.php?success=1");
                exit();

            } catch (PDOException $e) {
                $pdo->rollBack();
                $error_message = "Transaksi gagal: " . $e->getMessage();
            }
        }
    }
}

// Mengambil daftar produk untuk ditampilkan
$stmt_products = $pdo->query("SELECT * FROM products WHERE stock > 0 ORDER BY name");
$products = $stmt_products->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transaksi POS</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif; background-color: #f0f2f5; margin: 0; padding: 20px; }
        .back-btn { display: inline-block; padding: 10px 15px; margin-bottom: 20px; background-color: #555; color: #fff; text-decoration: none; border-radius: 6px; }
        .container { max-width: 1200px; margin: auto; background-color: #fff; padding: 20px; border-radius: 12px; box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1); display: flex; gap: 20px; }
        .product-list { flex: 2; border-right: 1px solid #eee; padding-right: 20px; }
        .product-card { display: flex; justify-content: space-between; align-items: center; padding: 10px; border-bottom: 1px solid #eee; }
        .product-card:last-child { border-bottom: none; }
        .product-name { font-weight: bold; }
        .product-info { font-size: 0.9em; color: #555; }
        .add-btn { padding: 8px 12px; background-color: #4a90e2; color: #fff; border: none; border-radius: 6px; cursor: pointer; }
        .transaction-panel { flex: 1; padding-left: 20px; }
        .cart-list { list-style: none; padding: 0; }
        .cart-item { display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; }
        .cart-item-info { flex-grow: 1; }
        .cart-quantity { width: 50px; text-align: center; margin: 0 10px; }
        .remove-btn { color: #e74c3c; cursor: pointer; border: none; background: none; }
        .total-section { margin-top: 20px; padding-top: 10px; border-top: 2px solid #ddd; display: flex; justify-content: space-between; font-size: 1.2em; font-weight: bold; }
        .submit-btn { width: 100%; padding: 15px; background-color: #2ecc71; color: #fff; border: none; border-radius: 8px; font-size: 1.1em; cursor: pointer; margin-top: 10px; }
        .message-box { padding: 15px; border-radius: 8px; margin-bottom: 20px; font-weight: bold; }
        .success { background-color: #d4edda; color: #155724; }
        .error { background-color: #f8d7da; color: #721c24; }
    </style>
</head>
<body>

<a href="dashboard.php" class="back-btn">← Kembali ke Dashboard</a>

<div class="container">
    <div class="product-list">
        <h2>Daftar Produk</h2>
        <?php if ($error_message): ?>
            <div class="message-box error"><?php echo $error_message; ?></div>
        <?php endif; ?>
        <?php if (isset($_GET['success'])): ?>
            <div class="message-box success">Transaksi berhasil!</div>
        <?php endif; ?>
        
        <?php foreach ($products as $product): ?>
            <div class="product-card">
                <div>
                    <div class="product-name"><?php echo htmlspecialchars($product['name']); ?></div>
                    <div class="product-info">Stok: <?php echo $product['stock']; ?> | Rp <?php echo number_format($product['price'], 2, ',', '.'); ?></div>
                </div>
                <button class="add-btn" 
                        data-id="<?php echo $product['id']; ?>" 
                        data-name="<?php echo htmlspecialchars($product['name']); ?>" 
                        data-price="<?php echo htmlspecialchars($product['price']); ?>">
                    + Tambah
                </button>
            </div>
        <?php endforeach; ?>
    </div>
    
    <div class="transaction-panel">
        <h2>Keranjang Belanja</h2>
        <form action="" method="POST">
            <ul id="cart-items" class="cart-list">
                </ul>
            <div class="total-section">
                <span>Total:</span>
                <span id="total-amount">Rp 0.00</span>
            </div>
            <input type="hidden" name="cart_items" id="cart-items-input">
            <button type="submit" name="submit_transaction" class="submit-btn">Bayar</button>
        </form>
    </div>
</div>

<script>
    const productList = document.querySelector('.product-list');
    const cartList = document.getElementById('cart-items');
    const totalAmountEl = document.getElementById('total-amount');
    const cartItemsInput = document.getElementById('cart-items-input');
    let cart = {}; // Object untuk menyimpan item keranjang

    function renderCart() {
        cartList.innerHTML = '';
        let total = 0;
        
        for (const id in cart) {
            const item = cart[id];
            total += item.price * item.quantity;
            
            const li = document.createElement('li');
            li.className = 'cart-item';
            li.innerHTML = `
                <div class="cart-item-info">
                    ${item.name} <br>
                    <span style="font-size: 0.9em; color: #888;">Rp ${item.price}</span>
                </div>
                <input type="number" class="cart-quantity" value="${item.quantity}" min="1" data-id="${id}">
                <button type="button" class="remove-btn" data-id="${id}">&times;</button>
            `;
            cartList.appendChild(li);
        }

        totalAmountEl.textContent = `Rp ${total.toFixed(2).replace('.', ',').replace(/(\d)(?=(\d{3})+(?!\d))/g, '$1.')}`;
        
        // Update hidden input for form submission
        cartItemsInput.value = JSON.stringify(Object.values(cart));
    }

    productList.addEventListener('click', (e) => {
        if (e.target.classList.contains('add-btn')) {
            const id = e.target.dataset.id;
            const name = e.target.dataset.name;
            const price = parseFloat(e.target.dataset.price);

            if (cart[id]) {
                cart[id].quantity++;
            } else {
                cart[id] = { product_id: id, product_name: name, price: price, quantity: 1 };
            }
            renderCart();
        }
    });

    cartList.addEventListener('click', (e) => {
        if (e.target.classList.contains('remove-btn')) {
            const id = e.target.dataset.id;
            delete cart[id];
            renderCart();
        }
    });
    
    cartList.addEventListener('change', (e) => {
        if (e.target.classList.contains('cart-quantity')) {
            const id = e.target.dataset.id;
            const newQuantity = parseInt(e.target.value);
            if (newQuantity > 0) {
                cart[id].quantity = newQuantity;
            } else {
                delete cart[id];
            }
            renderCart();
        }
    });
</script>

</body>
</html>