<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['id_user'])) {
    header("Location: login.php");
    exit();
}

// 1. Inisialisasi Filter
$tgl_mulai = isset($_GET['mulai']) ? $_GET['mulai'] : date('Y-m-01');
$tgl_selesai = isset($_GET['selesai']) ? $_GET['selesai'] : date('Y-m-t');
$kat_pilihan = isset($_GET['kat']) ? $_GET['kat'] : 'Semua';

// 2. Logika Pembagian Kolom Mingguan
$start = new DateTime($tgl_mulai);
$end = new DateTime($tgl_selesai);
$end->modify('+1 day');

$weeks = [];
$current = clone $start;
$week_num = 1;

while ($current < $end) {
    $week_start = clone $current;
    $current->modify('+6 days');
    
    if ($current >= $end) {
        $week_end = clone $end;
        $week_end->modify('-1 day');
    } else {
        $week_end = clone $current;
    }
    
    $weeks[] = [
        'label' => "W$week_num",
        'range' => $week_start->format('d/m') . "-" . $week_end->format('d/m'),
        'start' => $week_start->format('Y-m-d'),
        'end' => $week_end->format('Y-m-d')
    ];
    
    $current->modify('+1 day');
    $week_num++;
}

// 3. Query Data Barang
$filter_sql = ($kat_pilihan == 'Semua') ? "" : " WHERE kategori = '$kat_pilihan' ";
$query_barang = "SELECT * FROM barang $filter_sql ORDER BY kategori, nama_barang";
$sql_barang = mysqli_query($conn, $query_barang);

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
        </a>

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
    
    <div class="canvas">
        
        <header class="header">
            <div>
                <h2 style="font-family: 'Inter', sans-serif; font-weight: 800;">DAKARA COFFEE AND TEA</h2>
                <p style="color: var(--text-muted); font-size: 14px;">Laporan mutasi barang mingguan & bulanan</p>
            </div>
            <div class="no-print">
                <button onclick="window.print()" class="btn-primary" style="background: #ef4444;">
                    <i class="fa fa-file-pdf"></i> Export PDF
                </button>
            </div>
        </header>

        <form method="GET" class="filter-card no-print">
            <div class="filter-group">
                <div class="input-box">
                    <label><i class="fa fa-map-marker-alt"></i> Area</label>
                    <select name="kat">
                        <option value="Semua">Semua Area</option>
                        <option value="Bar" <?= $kat_pilihan == 'Bar' ? 'selected' : '' ?>>Bar Area</option>
                        <option value="Kitchen" <?= $kat_pilihan == 'Kitchen' ? 'selected' : '' ?>>Kitchen Area</option>
                    </select>
                </div>
                <div class="input-box">
                    <label><i class="fa fa-calendar"></i> Dari</label>
                    <input type="date" name="mulai" value="<?= $tgl_mulai ?>">
                </div>
                <div class="input-box">
                    <label><i class="fa fa-calendar-check"></i> Sampai</label>
                    <input type="date" name="selesai" value="<?= $tgl_selesai ?>">
                </div>
                <button type="submit" class="btn-filter">
                    <i class="fa fa-sync-alt"></i> Update
                </button>
            </div>
        </form>

        <div class="report-table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th rowspan="2" class="item-col">Item Description</th>
                        <?php foreach($weeks as $w): ?>
                            <th><?= $w['label'] ?><br><small style="font-weight: 400; opacity: 0.7;"><?= $w['range'] ?></small></th>
                        <?php endforeach; ?>
                        <th rowspan="2" style="background: #fffcf5; color: var(--maroon);">Current Stock</th>
                        <th rowspan="2" class="no-print">History</th>
                    </tr>
                    <tr>
                        <?php foreach($weeks as $w): ?>
                            <th style="font-size: 9px; background: #fdfdfd; letter-spacing: 1px;">IN | OUT</th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php while($b = mysqli_fetch_assoc($sql_barang)): 
                        $id_barang = $b['id_barang'];
                    ?>
                    <tr>
                        <td class="item-col">
                            <div style="font-weight: 700; color: var(--dark-slate);"><?= $b['nama_barang'] ?></div>
                            <small style="color: var(--text-muted);"><?= $b['satuan'] ?> | <?= $b['kategori'] ?></small>
                        </td>
                        
                        <?php foreach($weeks as $w): 
                            // Bagian query di dalam loop weeks pada laporan.php
$q_trans = mysqli_query($conn, "SELECT 
            SUM(CASE WHEN tipe='masuk' THEN jumlah ELSE 0 END) as m,
            SUM(CASE WHEN tipe='keluar' THEN jumlah ELSE 0 END) as k
            FROM transaksi 
            WHERE id_barang = '$id_barang' 
            AND DATE(tanggal) BETWEEN '{$w['start']}' AND '{$w['end']}'");
$t = mysqli_fetch_assoc($q_trans);
$masuk = $t['m'] ?? 0;
$keluar = $t['k'] ?? 0;
// Hasil 'keluar' ini adalah total pemakaian barang yang dihitung otomatis dari selisih update fisik Anda.
                        ?>
                            <td>
                                <div style="display: flex; justify-content: center; gap: 8px; font-size: 12px;">
                                    <span class="in"><?= $masuk ?></span>
                                    <span style="color: #e2e8f0;">|</span>
                                    <span class="out"><?= $keluar ?></span>
                                </div>
                            </td>
                        <?php endforeach; ?>

                        <td class="stok-akhir"><?= $b['stok_sekarang'] ?></td>
                        <td class="no-print">
                            <a href="tabel.php?id=<?= $id_barang ?>&mulai=<?= $tgl_mulai ?>&selesai=<?= $tgl_selesai ?>" class="btn-view">
                                <i class="fa fa-history"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

    </div> </main>

</body>
</html>