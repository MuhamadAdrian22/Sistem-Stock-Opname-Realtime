<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['id_user'])) {
    header("Location: login.php");
    exit();
}

$pesan = "";

// Logika Simpan Data
if (isset($_POST['simpan'])) {
    $nama     = mysqli_real_escape_string($conn, $_POST['nama_barang']);
    $kategori = $_POST['kategori'];
    $satuan   = mysqli_real_escape_string($conn, $_POST['satuan']);
    $stok     = $_POST['stok_awal'];
    $stok_min = $_POST['stok_min'];

    $query = "INSERT INTO barang (nama_barang, kategori, satuan, stok_sekarang, stok_min) 
          VALUES ('$nama', '$kategori', '$satuan', '$stok', '$stok_min')";
    
    if (mysqli_query($conn, $query)) {
        $pesan = "<div class='error-msg' style='background:#dcfce7; color:#16a34a; border-color:#16a34a;'>
                    <i class='fa fa-check-circle'></i> Barang berhasil ditambahkan!
                  </div>";
    } else {
        $pesan = "<div class='error-msg'>
                    <i class='fa fa-times-circle'></i> Gagal menambah barang: " . mysqli_error($conn) . "
                  </div>";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Barang | Dakara One</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <style>
        /* Tambahan khusus form agar lebih rapi di tengah canvas */
        .form-container {
            max-width: 600px;
            margin: 0 auto;
        }
        .form-footer {
            margin-top: 30px;
            display: flex;
            gap: 15px;
            justify-content: flex-end;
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

        <a href="laporan.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'laporan.php' ? 'active' : '' ?>">
            <i class="fa fa-chart-line"></i> <span>Stock Analytics</span>
        </a>

        <a href="users_online.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'users_online.php' ? 'active' : '' ?>">
            <i class="fa fa-users-viewfinder"></i> <span>Status Admin</span>
        </a>

    <div style="margin-top: auto; padding-top: 20px; border-top: 1px solid rgba(255,255,255,0.1);">
        <a href="logout.php" class="nav-link" style="color: #ef4444;"><i class="fa fa-sign-out-alt"></i> <span>Logout</span></a>
    </div>
</nav>
</aside>

<main class="main">
    <div class="canvas">
        <header class="header">
            <div>
                <h2 style="font-weight: 800;">Register New Item</h2>
                <p style="color: var(--text-muted); font-size: 14px;">Tambahkan barang baru ke dalam inventaris Dakara</p>
            </div>
            <a href="index.php" class="btn-view" style="font-size: 14px;">
                <i class="fa fa-arrow-left"></i> Kembali
            </a>
        </header>

        <div class="form-container">
            <?= $pesan ?>

            <form action="" method="POST" class="filter-card" style="background: #fdfdfd; border: 1px solid #edf2f7;">
                <div style="display: flex; flex-direction: column; gap: 20px; padding: 10px;">
                    
                    <div class="input-box">
                        <label><i class="fa fa-tag"></i> NAMA BARANG</label>
                        <input type="text" name="nama_barang" placeholder="Contoh: Espresso Beans Arabica" required>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                        <div class="input-box">
                            <label><i class="fa fa-layer-group"></i> KATEGORI / AREA</label>
                            <select name="kategori" required>
                                <option value="">Pilih Area...</option>
                                <option value="Bar">Bar Area</option>
                                <option value="Kitchen">Kitchen Area</option>
                                <option value="Logistik">Logistik</option>
                            </select>
                        </div>
                        <div class="input-box">
                            <label><i class="fa fa-weight-hanging"></i> SATUAN</label>
                            <input type="text" name="satuan" placeholder="Contoh: Gram, Kg, Pcs" required>
                        </div>
                    </div>

                    <div class="input-box">
                        <label><i class="fa fa-boxes"></i> STOK AWAL</label>
                        <input type="number" name="stok_awal" value="0" min="0" required>
                        <small style="color: var(--text-muted); font-size: 11px;">Stok akan otomatis terdaftar sebagai saldo awal.</small>
                    </div>

                    <div class="input-box">
                       <label><i class="fa fa-bell"></i> BATAS STOK MINIMAL</label>
                       <input type="number" name="stok_min" value="10" min="1" required>
                       <small style="color: var(--text-muted); font-size: 11px;">
                        Notifikasi akan muncul jika stok di bawah angka ini
                      </small>
                    </div>

                    <div class="form-footer">
                        <button type="reset" class="btn-view" style="padding: 12px 25px;">Reset</button>
                        <button type="submit" name="simpan" class="btn-primary">
                            <i class="fa fa-save"></i> Simpan Barang
                        </button>
                    </div>

                </div>
            </form>
        </div>
    </div>
</main>

</body>
</html>