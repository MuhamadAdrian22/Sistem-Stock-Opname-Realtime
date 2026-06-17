<?php
// ===== SESSION AMAN =====
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include 'koneksi.php';

// ===== PROTEKSI LOGIN =====
if (!isset($_SESSION['id_user'])) {
    header("Location: login.php");
    exit();
}

// ===== AMBIL DATA SESSION =====
$id_user_login = $_SESSION['id_user'];
$role_user     = $_SESSION['role'] ?? 'user';

// ===== PROTEKSI ROLE =====
// hanya admin & owner yang boleh akses
if ($role_user !== 'admin' && $role_user !== 'owner') {
    header("Location: index.php");
    exit();
}

// ===== UPDATE LAST ACTIVITY =====
mysqli_query($conn, "UPDATE users SET last_activity = NOW() WHERE id_user = '$id_user_login'");

// ===== AMBIL DATA USER =====
$query = mysqli_query($conn, "SELECT * FROM users ORDER BY last_activity DESC");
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

    <?php if ($role_user != 'user'): ?>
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
    <?php endif; ?>

    <div style="margin-top: auto; padding-top: 20px; border-top: 1px solid rgba(255,255,255,0.1);">
        <a href="logout.php" class="nav-link" style="color: #ef4444;"><i class="fa fa-sign-out-alt"></i> <span>Logout</span></a>
    </div>
</nav>
</aside>


<main class="main">

    <div class="header">
        <h2>User Activity Monitor</h2>
        <p><?= date('l, d F Y'); ?></p>
        <a href="index.php" class="btn-back">
            <i class="fa fa-arrow-left"></i> Kembali
        </a>
    </div>

    <table>
        <thead>
            <tr>
                <th>Nama User</th>
                <th>Role</th>
                <th>Status</th>
                <th>Aktivitas Terakhir</th>
            </tr>
        </thead>

        <tbody>
            <?php while ($u = mysqli_fetch_assoc($query)): 
                
                $last_seen_ts = strtotime($u['last_activity']);
                $is_online = (time() - $last_seen_ts) < 300; // 5 menit
            ?>

            <tr>
                <td>
                    <b><?= htmlspecialchars($u['username']); ?></b><br>
                    <small>ID: <?= $u['id_user']; ?></small>
                </td>

                <td>
                    <?= htmlspecialchars($u['role'] ?? 'Staff'); ?>
                </td>

                <td>
                    <?php if ($is_online): ?>
                        <span class="dot-online"></span> <b style="color:green;">Online</b>
                    <?php else: ?>
                        <span class="dot-offline"></span> <span style="color:gray;">Offline</span>
                    <?php endif; ?>
                </td>

                <td>
                    <?= date('H:i', $last_seen_ts); ?><br>
                    <small><?= date('d M Y', $last_seen_ts); ?></small>
                </td>
            </tr>

            <?php endwhile; ?>
        </tbody>
    </table>

    <div class="info-box">
        Status <b>Online</b> dihitung dari aktivitas terakhir dalam 5 menit.
    </div>

</main>

</body>
</html>