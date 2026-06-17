<?php 
session_start();
include 'koneksi.php';

// 1. PROTEKSI HALAMAN
if (!isset($_SESSION['id_user'])) {
    header("Location: login.php");
    exit();
}

$nama_user = isset($_SESSION['nama']) ? $_SESSION['nama'] : 'Admin'; 
$role_user = isset($_SESSION['role']) ? $_SESSION['role'] : 'user';
$threshold = 10; // Batas stok kritis

// Update aktivitas user
mysqli_query($conn, "UPDATE users SET last_activity = NOW() WHERE id_user = '" . $_SESSION['id_user'] . "'");

// Query hanya mengambil barang yang stoknya menipis
$sql_critical = mysqli_query($conn, "SELECT * FROM barang WHERE stok_sekarang <= $threshold ORDER BY stok_sekarang ASC");
$jumlah_kritis = mysqli_num_rows($sql_critical);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Status Admin - Dakara</title>

    <!-- STYLE -->
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <style>
        body {
            font-family: Arial;
            background: #f8fafc;
            margin: 0;
        }

        .main {
            padding: 20px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
        }

        th, td {
            padding: 12px;
            border-bottom: 1px solid #ddd;
            text-align: center;
        }

        th {
            background: #f1f5f9;
        }

        .dot-online {
            width: 10px;
            height: 10px;
            background: #2ecc71;
            border-radius: 50%;
            display: inline-block;
            box-shadow: 0 0 8px #2ecc71;
        }

        .dot-offline {
            width: 10px;
            height: 10px;
            background: #94a3b8;
            border-radius: 50%;
            display: inline-block;
        }

        .info-box {
            margin-top: 20px;
            padding: 15px;
            background: #fff8f8;
            border-left: 5px solid #991b1b;
            border-radius: 10px;
        }

        .header {
            margin-bottom: 20px;
        }

        .btn-back {
            display: inline-block;
            padding: 8px 12px;
            background: #800000;
            color: white;
            border-radius: 6px;
            text-decoration: none;
        }
    </style>
</head>

<body>
 
<aside class="sidebar no-print">
    <div style="padding: 10px; text-align:center;">
        <a href="index.php">
            <img src="dakara.png" style="max-width:200px;">
        </a>
    </div>

  <nav class="nav-menu">
    <a href="index.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : '' ?>">
        <i class="fa fa-th-large"></i> <span>Dashboard</span>
    </a>

        <a href="alert_stok.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'alert_stok.php' ? 'active' : '' ?>">
            <i class="fa fa-bell"></i> <span>Stok Menipis</span>
            
            <?php 
               // Contoh badge notifikasi kecil
               $low_stock_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM barang WHERE stok_sekarang <= 10"));
               if($low_stock_count['total'] > 0): 
            ?>
                <span style="background: #ef4444; color: white; border-radius: 50%; padding: 2px 6px; font-size: 10px; margin-left: 5px;">
                    <?= $low_stock_count['total'] ?>
                </span>
            <?php endif; ?>
        </a>

    <?php if ($role_user != 'user'): ?>
        <a href="laporan.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'laporan.php' ? 'active' : '' ?>">
            <i class="fa fa-chart-line"></i> <span>Stock Analytics</span>
        </a>

        <a href="users_online.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'users_online.php' ? 'active' : '' ?>">
            <i class="fa fa-users-viewfinder"></i> <span>Status Admin</span>
        </a>
    <?php endif; ?>

    <div style="margin-top: auto; padding-top: 20px; border-top: 1px solid rgba(255,255,255,0.1);">
        <a href="logout.php" class="nav-link" style="color: #ef4444;"><i class="fa fa-sign-out-alt"></i> <span>Logout</span></a>
    </div>
</nav>
</aside>

<main class="main">
    <div class="no-print" style="margin-bottom: 30px; display: flex; justify-content: space-between; align-items: flex-end;">
        <div>
            <h1 style="font-family: 'Playfair Display', serif; font-size: 32px; color: var(--maroon-dark);">
                Inventory Alerts
            </h1>
            <p>Daftar bahan baku yang harus segera dipesan ulang.</p>
        </div>
        <div style="text-align: right;">
            <button onclick="window.print()" class="btn-view" style="background: white; border: 1.5px solid var(--maroon); color: var(--maroon);">
                <i class="fa fa-print"></i> Cetak Daftar Belanja
            </button>
        </div>
    </div>

    <?php if($jumlah_kritis == 0): ?>
        <div class="canvas" style="text-align: center; padding: 50px;">
            <i class="fa fa-check-circle" style="font-size: 50px; color: #16a34a; margin-bottom: 20px;"></i>
            <h2 style="color: var(--maroon-dark);">Semua Stok Aman!</h2>
            <p>Tidak ada bahan baku yang berada di bawah batas minimum.</p>
        </div>
    <?php else: ?>
        <div class="canvas">
            <header class="header">
                <h2 style="font-weight: 800; color: #ef4444;">
                    <i class="fa fa-triangle-exclamation"></i> <?= $jumlah_kritis ?> Item Perlu Perhatian
                </h2>
            </header>

            <div class="report-table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th style="text-align: left;">Nama Produk</th>
                            <th>Kategori</th>
                            <th>Stok Saat Ini</th>
                            <th>Status</th>
                            <th class="no-print">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($b = mysqli_fetch_assoc($sql_critical)): ?>
                        <tr>
                            <td style="text-align: left;">
                                <div style="font-weight: 700;"><?= htmlspecialchars($b['nama_barang']) ?></div>
                                <small style="color: var(--text-muted);"><?= htmlspecialchars($b['satuan']) ?></small>
                            </td>
                            <td style="text-align: center;">
                                <span class="status-pill"><?= $b['kategori'] ?></span>
                            </td>
                            <td style="text-align: center;">
                                <b style="color: #ef4444; font-size: 18px;"><?= $b['stok_sekarang'] ?></b>
                            </td>
                            <td style="text-align: center;">
                                <?php if($b['stok_sekarang'] <= 0): ?>
                                    <span style="color: #ef4444; font-weight: 800; border: 1px solid #ef4444; padding: 2px 8px; border-radius: 4px; font-size: 11px;">HABIS</span>
                                <?php else: ?>
                                    <span style="color: #f59e0b; font-weight: 700; font-size: 11px;">RE-ORDER SOON</span>
                                <?php endif; ?>
                            </td>
                            <td style="text-align: center;" class="no-print">
                                <a href="index.php?search=<?= urlencode($b['nama_barang']) ?>" class="btn-filter" style="text-decoration: none; font-size: 11px; background: var(--maroon); color: white;">
                                    UPDATE STOK
                                </a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>

    <div style="margin-top: 20px; color: var(--text-muted); font-size: 13px; font-style: italic;">
        *Sistem memberikan peringatan otomatis jika stok barang kurang dari atau sama dengan <b><?= $threshold ?></b> unit.
    </div>
</main>

</body>
</html>