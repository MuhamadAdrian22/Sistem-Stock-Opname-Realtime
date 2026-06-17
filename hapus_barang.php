<?php
session_start();
include 'koneksi.php';

// Proteksi Halaman
if (!isset($_SESSION['id_user'])) {
    header("Location: login.php");
    exit();
}

// Cek apakah ada ID yang dikirim
if (!isset($_GET['id'])) {
    header("Location: index.php");
    exit();
}

$id = mysqli_real_escape_string($conn, $_GET['id']);

// Ambil data barang untuk ditampilkan di konfirmasi
$query_barang = mysqli_query($conn, "SELECT * FROM barang WHERE id_barang = '$id'");
$data = mysqli_fetch_assoc($query_barang);

// Jika barang tidak ditemukan
if (!$data) {
    echo "<script>alert('Data tidak ditemukan!'); window.location='index.php';</script>";
    exit();
}

// Proses Hapus jika tombol diklik
if (isset($_POST['konfirmasi_hapus'])) {
    // 1. Hapus transaksi terkait dulu (Audit Trail)
    mysqli_query($conn, "DELETE FROM transaksi WHERE id_barang = '$id'");
    
    // 2. Hapus barang
    $hapus = mysqli_query($conn, "DELETE FROM barang WHERE id_barang = '$id'");
    
    if ($hapus) {
        header("Location: index.php?msg=deleted");
        exit();
    } else {
        echo "Error: " . mysqli_error($conn);
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Konfirmasi Hapus | Dakara One</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .confirm-box {
            max-width: 500px;
            margin: 100px auto;
            text-align: center;
        }
        .warning-icon {
            font-size: 60px;
            color: var(--danger);
            margin-bottom: 20px;
        }
        .item-name {
            font-size: 20px;
            font-weight: 800;
            color: var(--maroon);
            margin: 15px 0;
            display: block;
        }
        .btn-group {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin-top: 30px;
        }
    </style>
</head>
<body>

<aside class="sidebar">
    <div class="sidebar-brand"><h1>DAKARA</h1></div>
    <nav class="nav-menu">
        <a href="index.php" class="nav-link"><i class="fa fa-sync-alt"></i> <span>Stock Update</span></a>
        <a href="laporan.php" class="nav-link"><i class="fa fa-chart-line"></i> <span>Weekly Analytics</span></a>
    </nav>
</aside>

<main class="main">
    <div class="confirm-box canvas">
        <div class="warning-icon">
            <i class="fa fa-exclamation-triangle"></i>
        </div>
        
        <h2>Konfirmasi Hapus</h2>
        <p style="color: var(--text-muted);">Apakah Anda yakin ingin menghapus item ini secara permanen? Seluruh riwayat transaksi item ini juga akan ikut terhapus.</p>
        
        <span class="item-name"><?= htmlspecialchars($data['nama_barang']); ?></span>
        
        <form method="POST">
            <div class="btn-group">
                <a href="index.php" class="btn-primary" style="background: var(--text-muted);">
                    <i class="fa fa-arrow-left"></i> Batal
                </a>
                
                <button type="submit" name="konfirmasi_hapus" class="btn-primary" style="background: var(--danger);">
                    <i class="fa fa-trash"></i> Ya, Hapus Permanen
                </button>
            </div>
        </form>
    </div>
</main>

</body>
</html>