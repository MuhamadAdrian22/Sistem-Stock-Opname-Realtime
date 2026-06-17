<?php
session_start();
include 'koneksi.php';

// 1. PROTEKSI HALAMAN
if (!isset($_SESSION['id_user'])) {
    header("Location: login.php");
    exit();
}

// Ambil data dari session hasil login
$id_user_login = $_SESSION['id_user'];
$nama_user     = isset($_SESSION['nama']) ? $_SESSION['nama'] : 'User'; 
$role_user     = isset($_SESSION['role']) ? $_SESSION['role'] : 'user';

// UPDATE AKTIVITAS (Gunakan id_user secara konsisten)
mysqli_query($conn, "UPDATE users SET last_activity = NOW() WHERE id_user = '$id_user_login'");

// --- 2. LOGIKA HAPUS (HANYA ADMIN/OWNER) ---
// GANTI / TAMBAHKAN DI BAGIAN ATAS:
$id_user_login = $_SESSION['id_user'];
$nama_user     = isset($_SESSION['nama']) ? $_SESSION['nama'] : 'Staff'; 
$role_user     = isset($_SESSION['role']) ? $_SESSION['role'] : 'user'; // Tambahkan ini
// --- 3. LOGIKA UPDATE STOK ---
if (isset($_POST['update_stok'])) {
    $id = $_POST['id_barang'];
    $stok_baru = $_POST['stok_baru'];
    
    $q_lama = mysqli_query($conn, "SELECT stok_sekarang FROM barang WHERE id_barang='$id'");
    $data_lama = mysqli_fetch_assoc($q_lama);
    
    if ($data_lama) {
        $selisih = $stok_baru - $data_lama['stok_sekarang'];
        if ($selisih != 0) {
            $tipe = ($selisih > 0) ? 'masuk' : 'keluar';
            $jumlah = abs($selisih);
            $ket = "Update Fisik oleh $nama_user: " . $data_lama['stok_sekarang'] . " -> " . $stok_baru;
            
            mysqli_query($conn, "INSERT INTO transaksi (id_barang, id_user, tipe, jumlah, tanggal, keterangan) 
                                VALUES ('$id', '$id_user_login', '$tipe', '$jumlah', NOW(), '$ket')");
            
            mysqli_query($conn, "UPDATE barang SET stok_sekarang = '$stok_baru' WHERE id_barang = '$id'");
            header("Location: index.php?status=updated");
            exit();
        }
    }
}

// --- 4. DATA DASHBOARD ---
$threshold = 10;
$q_bar = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM barang WHERE kategori='Bar' AND stok_sekarang <= $threshold"));
$q_ktc = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM barang WHERE kategori='Kitchen' AND stok_sekarang <= $threshold"));
$q_pkg = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM barang WHERE kategori='Packaging' AND stok_sekarang <= $threshold"));



// --- 5. DATA TABEL, FILTER & PENCARIAN ---
$kat_pilihan = isset($_GET['kat']) ? $_GET['kat'] : 'Semua';
$search      = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$conditions = [];

if ($kat_pilihan != 'Semua') {
    $conditions[] = "kategori = '$kat_pilihan'";
}
if ($search != '') {
    $conditions[] = "nama_barang LIKE '%$search%'";
}

$where_clause = "";
if (count($conditions) > 0) {
    $where_clause = " WHERE " . implode(' AND ', $conditions);
}

$sql_barang = mysqli_query($conn, "SELECT * FROM barang $where_clause ORDER BY kategori, nama_barang");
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
                Welcome, <?= htmlspecialchars(explode(' ', trim((string)$nama_user))[0]); ?>!
            </h1>
            <p>Semoga harimu menyenangkan!</p>
        </div>
        <div style="text-align: right;">
            <p style="font-weight: 700; color: var(--maroon);"><?= date('l, d F Y'); ?></p>
            <span class="status-pill" style="background: #dcfce7; color: #16a34a; font-size: 10px;">SYSTEM ONLINE</span>
        </div>
    </div>

    <div class="stats-grid no-print">
        <div class="stat-card">
            <div class="stat-info"><h3>Bar Critical</h3><p class="stat-value <?= $q_bar['total'] > 0 ? 'text-danger' : '' ?>"><?= $q_bar['total'] ?></p></div>
        </div>
        <div class="stat-card">
            <div class="stat-info"><h3>Kitchen Critical</h3><p class="stat-value <?= $q_ktc['total'] > 0 ? 'text-danger' : '' ?>"><?= $q_ktc['total'] ?></p></div>
        </div>
        <div class="stat-card">
            <div class="stat-info"><h3>Packaging</h3><p class="stat-value"><?= $q_pkg['total'] ?></p></div>
        </div>
    </div>

    <div class="canvas">
      <header class="header">
        <h2 style="font-weight: 800;">Stok Opname Fisik</h2>
          <div class="no-print" style="display: flex; gap: 10px;">
           <button onclick="window.print()" class="btn-view" title="Print Laporan">
             <i class="fa fa-print"></i>
           </button>
        
        <a href="input_barang.php" class="btn-primary">
            <i class="fa fa-plus"></i> Tambah Barang
        </a>
         </div>
        </header>

        <form method="GET" class="filter-card no-print" style="display: flex; gap: 15px; background: white; padding: 15px; border-radius: 12px; margin-bottom: 20px; box-shadow: var(--shadow-sm);">
         <div style="flex: 1; position: relative;">
          <i class="fa fa-search" style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: #94a3b8;"></i>
          <input type="text" name="search" value="<?= isset($_GET['search']) ? htmlspecialchars($_GET['search']) : '' ?>" 
               placeholder="Cari nama barang..." 
               style="width: 100%; padding: 10px 10px 10px 35px; border-radius: 8px; border: 1.5px solid #e2e8f0; outline: none;">
      </div>

    <div style="width: 200px;">
        <select name="kat" onchange="this.form.submit()" style="width: 100%; padding: 10px; border-radius: 8px; border: 1.5px solid #e2e8f0; cursor: pointer;">
            <option value="Semua">Semua Area</option>
            <option value="Bar" <?= $kat_pilihan == 'Bar' ? 'selected' : '' ?>>Bar Area</option>
            <option value="Kitchen" <?= $kat_pilihan == 'Kitchen' ? 'selected' : '' ?>>Kitchen Area</option>
            <option value="Packaging" <?= $kat_pilihan == 'Packaging' ? 'selected' : '' ?>>Packaging</option>
        </select>
    </div>

    <button type="submit" class="btn-primary" style="padding: 10px 20px;">Cari</button>
    
    <?php if($search != '' || $kat_pilihan != 'Semua'): ?>
        <a href="index.php" class="btn-view" style="padding: 10px; display: flex; align-items: center; justify-content: center; text-decoration: none; background: #f1f5f9;">
            <i class="fa fa-sync-alt"></i>
        </a>
    <?php endif; ?>
</form>

        <div class="report-table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th style="text-align: left;">Nama Produk</th>
                        <th>Area</th>
                        <th>Stok</th>
                        <th>Update Fisik</th>
                        <th class="no-print">Manage</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($b = mysqli_fetch_assoc($sql_barang)): ?>
                    <tr>
                        <td style="text-align: left;">
                            <div style="font-weight: 700;"><?= htmlspecialchars($b['nama_barang']) ?></div>
                            <small style="color: var(--text-muted);"><?= htmlspecialchars($b['satuan']) ?></small>
                        </td>
                        <td style="text-align: center;"><span class="status-pill"><?= $b['kategori'] ?></span></td>
                        <td style="text-align: center;">
                            <span style="font-weight: 800; color: <?= $b['stok_sekarang'] <= $threshold ? 'red' : 'inherit' ?>;">
                                <?= $b['stok_sekarang'] ?>
                            </span>
                        </td>
                        <td style="text-align: center;">
                            <form method="POST" style="display: flex; gap: 5px; justify-content: center;">
                                <input type="hidden" name="id_barang" value="<?= $b['id_barang'] ?>">
                                <input type="number" name="stok_baru" value="<?= $b['stok_sekarang'] ?>" style="width: 70px; text-align: center;">
                                <button type="submit" name="update_stok" class="btn-filter">SET</button>
                            </form>
                        </td>
                        <td style="text-align: center;" class="no-print">
                            <div style="display: flex; gap: 15px; justify-content: center;">
                                <a href="tabel.php?id=<?= $b['id_barang'] ?>" style="color: var(--gold);" title="History"><i class="fa fa-history"></i></a>
                                <?php if ($role_user == 'admin' || $role_user == 'owner'): ?>
                                    <a href="javascript:void(0)" onclick="showDeleteGui('<?= $b['id_barang'] ?>', '<?= addslashes($b['nama_barang']) ?>')" style="color: #ef4444;" title="Hapus"><i class="fa fa-trash"></i></a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<script>
function showDeleteGui(id, nama) {
    Swal.fire({
        title: 'Hapus Item?',
        html: `Hapus <b>${nama}</b>?<br><small>Seluruh riwayat stok item ini akan hilang.</small>`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#800000',
        confirmButtonText: 'Ya, Hapus'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = "index.php?hapus=" + id;
        }
    })
}

// Notifications
const urlParams = new URLSearchParams(window.location.search);
if (urlParams.get('msg') === 'deleted') {
    Swal.fire('Berhasil!', 'Item telah dihapus.', 'success');
    window.history.replaceState({}, document.title, "index.php");
}
if (urlParams.get('status') === 'updated') {
    Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'Stok diperbarui', showConfirmButton: false, timer: 2000 });
    window.history.replaceState({}, document.title, "index.php");
}
</script>
</body>
</html>