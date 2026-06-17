<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['id_user'])) {
    header("Location: login.php");
    exit();
}

// 1. Ambil Parameter Filter
$id_barang_filter = isset($_GET['id']) ? $_GET['id'] : '';
$tgl_mulai = isset($_GET['mulai']) ? $_GET['mulai'] : date('Y-m-01');
$tgl_selesai = isset($_GET['selesai']) ? $_GET['selesai'] : date('Y-m-d');
$kat_pilihan = isset($_GET['kat']) ? $_GET['kat'] : 'Semua';

// 2. Header Tanggal Dinamis (Membuat kolom tanggal harian)
$period = new DatePeriod(
    new DateTime($tgl_mulai),
    new DateInterval('P1D'),
    (new DateTime($tgl_selesai))->modify('+1 day')
);
$range_tanggal = [];
foreach ($period as $date) {
    $range_tanggal[] = $date->format('Y-m-d');
}

// 3. Query Data
$filter_sql = "";
if ($id_barang_filter != '') {
    $filter_sql .= " AND b.id_barang = '$id_barang_filter' ";
}
if ($kat_pilihan != 'Semua') {
    $filter_sql .= " AND b.kategori = '$kat_pilihan' ";
}

$query = "SELECT b.id_barang, b.nama_barang, b.satuan, b.kategori, 
                 t.tanggal, t.tipe, t.jumlah 
          FROM barang b 
          LEFT JOIN transaksi t ON b.id_barang = t.id_barang 
          AND DATE(t.tanggal) BETWEEN '$tgl_mulai' AND '$tgl_selesai'
          WHERE 1=1 $filter_sql
          ORDER BY b.kategori ASC, b.nama_barang ASC";
$sql = mysqli_query($conn, $query);

// 4. Olah Data ke Array Pivot
$data_tabel = [];
while ($row = mysqli_fetch_assoc($sql)) {
    $nama = $row['nama_barang'];
    $kat = $row['kategori'];
    $tgl = !empty($row['tanggal']) ? date('Y-m-d', strtotime($row['tanggal'])) : '';

    if (!isset($data_tabel[$kat][$nama])) {
        $data_tabel[$kat][$nama] = [
            'satuan' => $row['satuan'],
            'harian' => array_fill_keys($range_tanggal, 0)
        ];
    }

    if ($tgl != '') {
        // Kita tampilkan net mutasi (Masuk - Keluar) atau hanya keluar saja? 
        // Biasanya untuk audit harian lebih fokus ke penggunaan (keluar).
        if ($row['tipe'] == 'masuk') {
            $data_tabel[$kat][$nama]['harian'][$tgl] += $row['jumlah'];
        } else {
            $data_tabel[$kat][$nama]['harian'][$tgl] -= $row['jumlah'];
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daily Detail Report | Dakara One</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* Desain Khusus Tabel Audit Harian */
        .audit-wrapper {
            background: white;
            border-radius: 15px;
            padding: 10px;
            box-shadow: 0 10px 15px rgba(0,0,0,0.05);
            overflow-x: auto;
        }
        table { border-spacing: 0; width: 100%; border-collapse: separate; }
        
        /* Sticky Column untuk Nama Barang */
        .sticky-col {
            position: sticky;
            left: 0;
            background: white;
            z-index: 10;
            border-right: 2px solid #f1f5f9 !important;
            min-width: 200px;
            text-align: left;
            padding-left: 20px !important;
        }
        
        th { 
            background: #f8fafc; 
            font-size: 10px; 
            text-transform: uppercase; 
            color: #94a3b8; 
            padding: 15px 10px; 
            border-bottom: 2px solid #f1f5f9;
        }

        td { 
            padding: 15px 10px; 
            font-size: 12px; 
            border-bottom: 1px solid #f1f5f9; 
            text-align: center;
        }

        .cat-row { background: #fffcf5; color: var(--maroon); font-weight: 800; font-size: 11px; text-transform: uppercase; }
        
        /* Pewarnaan Angka */
        .pos { color: #16a34a; font-weight: 700; }
        .neg { color: #ef4444; font-weight: 700; }
        .zero { color: #e2e8f0; }

        .btn-back {
            text-decoration: none;
            color: #64748b;
            font-weight: 600;
            font-size: 13px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 20px;
            transition: 0.2s;
        }
        .btn-back:hover { color: var(--maroon); }
    </style>
</head>
<body>

<aside class="sidebar no-print">
    <div class="sidebar-brand" style="padding: 10px 20px; text-align: center;">
        <a href="index.php">
            <img src="dakara.png" alt="Logo" style="width: 100%; max-width: 180px;">
        </a>
    </div>
    <nav class="nav-menu">
        <a href="index.php" class="nav-link active"><i class="fa fa-th-large"></i> <span>Dashboard</span></a>
        <div style="margin-top: auto; padding-top: 20px; border-top: 1px solid rgba(255,255,255,0.1);">
            <a href="logout.php" class="nav-link" style="color: #ef4444;"><i class="fa fa-sign-out-alt"></i> <span>Logout</span></a>
        </div>
    </nav>
</aside>

<main class="main">
    <header class="header">
        <div>
            <a href="laporan.php" class="btn-back"><i class="fa fa-arrow-left"></i> Kembali ke Ringkasan Mingguan</a>
            <h2>Detail Audit Harian</h2>
            <p style="color: #64748b;">
                <?= $id_barang_filter != '' ? "Menampilkan histori spesifik barang" : "Menampilkan seluruh pergerakan barang" ?>
            </p>
        </div>
    </header>

    <div class="audit-wrapper">
        <table>
            <thead>
                <tr>
                    <th class="sticky-col">Item Description</th>
                    <?php foreach($range_tanggal as $t): ?>
                        <th><?= date('d/m', strtotime($t)) ?></th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <?php if(empty($data_tabel)): ?>
                    <tr><td colspan="<?= count($range_tanggal) + 1 ?>" style="padding:50px; color:#94a3b8;">Tidak ada data transaksi.</td></tr>
                <?php else: ?>
                    <?php foreach($data_tabel as $kat => $items): ?>
                        <tr>
                            <td colspan="<?= count($range_tanggal) + 1 ?>" class="cat-row" style="text-align:left; padding-left:20px;">
                                Area: <?= $kat ?>
                            </td>
                        </tr>
                        <?php foreach($items as $nama => $info): ?>
                        <tr>
                            <td class="sticky-col">
                                <strong><?= $nama ?></strong><br>
                                <small style="color:#94a3b8; font-weight:normal;"><?= $info['satuan'] ?></small>
                            </td>
                            <?php foreach($info['harian'] as $val): ?>
                                <td class="<?= $val > 0 ? 'pos' : ($val < 0 ? 'neg' : 'zero') ?>">
                                    <?= $val != 0 ? ($val > 0 ? '+'.$val : $val) : '0' ?>
                                </td>
                            <?php endforeach; ?>
                        </tr>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div style="margin-top: 20px; padding: 15px; background: #f8fafc; border-radius: 10px; font-size: 12px; color: #64748b; border-left: 4px solid var(--maroon);">
        <i class="fa fa-info-circle"></i> <strong>Keterangan:</strong> Angka positif (<span class="pos">+</span>) berarti barang masuk, angka negatif (<span class="neg">-</span>) berarti barang keluar/dipakai.
    </div>
</main>

</body>
</html>