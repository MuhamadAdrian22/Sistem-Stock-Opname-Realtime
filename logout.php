<?php
// 1. Memulai session agar sistem tahu session mana yang akan dihapus
session_start();

// 2. Menghapus semua variabel session
session_unset();

// 3. Menghancurkan session secara total dari server
session_destroy();

// 4. Mengarahkan pengguna kembali ke halaman login.php
header("Location: login.php");
exit();
?>