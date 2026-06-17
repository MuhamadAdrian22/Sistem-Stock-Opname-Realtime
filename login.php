<?php
session_start();
include 'koneksi.php';

// Jika sudah login, langsung lempar ke index
if (isset($_SESSION['id_user'])) {
    header("Location: index.php");
    exit();
}

$error_msg = "";

if (isset($_POST['login'])) {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = mysqli_real_escape_string($conn, $_POST['password']); 

    // Query untuk mencocokkan user
    $query = mysqli_query($conn, "SELECT * FROM users WHERE username='$username' AND password='$password'");
    
    if (mysqli_num_rows($query) > 0) {
        $data = mysqli_fetch_assoc($query);
        
        // MENYIMPAN DATA KE SESSION
        $_SESSION['id_user'] = $data['id_user'];
        $_SESSION['nama']    = $data['nama']; // Memastikan nama disimpan
        $_SESSION['role']    = $data['role']; // Opsional: jika ada role admin/user
        
        header("Location: index.php");
        exit();
    } else {
        $error_msg = "Username atau password salah!";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Dakara One</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <link rel="stylesheet" href="style.css"> 
    
    <style>
        body {
            background-color: var(--maroon-dark); /* Menggunakan warna maroon gelap */
            display: flex;
            align-items: center;
            justify-content: center;
            height: 100vh;
            margin: 0;
            overflow: hidden;
        }

        .login-canvas {
            background: var(--white);
            width: 100%;
            max-width: 400px;
            padding: 50px 40px;
            border-radius: 30px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.5);
            text-align: center;
            border: 1px solid rgba(212, 175, 55, 0.3);
            animation: fadeIn 0.8s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .login-brand h1 {
            color: var(--maroon);
            font-family: 'Playfair Display', serif;
            font-size: 36px;
            letter-spacing: 5px;
            margin-bottom: 5px;
            font-weight: 800;
        }

        .login-brand p {
            color: var(--gold);
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 3px;
            margin-bottom: 40px;
            font-weight: 700;
        }

        .form-group {
            text-align: left;
            margin-bottom: 25px;
        }

        .form-group label {
            font-size: 11px;
            font-weight: 700;
            color: var(--text-muted);
            margin-bottom: 10px;
            display: block;
            letter-spacing: 1px;
        }

        .input-wrapper {
            position: relative;
        }

        .input-wrapper i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
        }

        .input-wrapper input {
            width: 100%;
            padding: 15px 15px 15px 45px;
            border: 1.5px solid var(--border);
            border-radius: 12px;
            font-size: 14px;
            transition: 0.3s;
            background: #f8fafc;
        }

        .input-wrapper input:focus {
            border-color: var(--maroon);
            outline: none;
            background: white;
            box-shadow: 0 0 0 4px rgba(128, 0, 0, 0.1);
        }

        .btn-login {
            width: 100%;
            background: var(--maroon);
            color: white;
            border: none;
            padding: 16px;
            border-radius: 12px;
            font-weight: 700;
            font-size: 14px;
            cursor: pointer;
            transition: 0.3s;
            margin-top: 10px;
            letter-spacing: 1px;
        }

        .btn-login:hover {
            background: var(--maroon-dark);
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(128, 0, 0, 0.2);
        }

        .error-box {
            background: #fee2e2;
            color: #ef4444;
            padding: 15px;
            border-radius: 12px;
            font-size: 13px;
            margin-bottom: 25px;
            border-left: 5px solid #ef4444;
            text-align: left;
            display: flex;
            align-items: center;
            gap: 10px;
        }
    </style>
</head>
<body>

    <div class="login-canvas">
        <div class="login-brand">
            <h1>DAKARA</h1>
            <p>Premium Inventory System</p>
        </div>

        <?php if ($error_msg): ?>
            <div class="error-box">
                <i class="fa fa-circle-exclamation"></i>
                <?= $error_msg; ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label>USERNAME</label>
                <div class="input-wrapper">
                    <i class="fa fa-user"></i>
                    <input type="text" name="username" placeholder="Masukkan username" required autocomplete="off">
                </div>
            </div>

            <div class="form-group">
                <label>PASSWORD</label>
                <div class="input-wrapper">
                    <i class="fa fa-lock"></i>
                    <input type="password" name="password" placeholder="••••••••" required>
                </div>
            </div>

            <button type="submit" name="login" class="btn-login">
                MASUK KE DASHBOARD
            </button>
        </form>

        <footer style="margin-top: 35px; font-size: 11px; color: var(--text-muted);">
            &copy; <?= date('Y') ?> <b>Dakara One</b>. Managed by Operations Team.
        </footer>
    </div>

</body>
</html>