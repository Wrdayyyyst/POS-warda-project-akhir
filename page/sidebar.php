<?php
session_start();
?>

<div class="sidebar">
    <ul>
        <li><a href="dashboard.php">Dashboard</a></li>
        <li><a href="transaksi.php">Transaksi</a></li>
        
        <?php 
        // Periksa apakah 'user_role' ada dan nilainya adalah 'admin'
        if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin'): 
        ?>
            <li><a href="masterdata.php">Master Data</a></li>
        <?php endif; ?>

        <li><a href="laporan.php">Laporan</a></li>
        </ul>
</div>