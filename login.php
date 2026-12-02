<?php
session_start();
include 'koneksi.php';

$pesan = "";

if (isset($_POST['login'])) {

    $username = $_POST['username'];
    $password = $_POST['password'];

    $query = mysqli_prepare($koneksi,
        "SELECT * FROM users WHERE username = ?"
    );

    mysqli_stmt_bind_param($query, "s", $username);
    mysqli_stmt_execute($query);

    $hasil = mysqli_stmt_get_result($query);
    $user = mysqli_fetch_assoc($hasil);

    if ($user && password_verify($password, $user['password'])) {

        $_SESSION['id_user'] = $user['id_user'];
        $_SESSION['nama'] = $user['nama'];
        $_SESSION['role'] = $user['role'];

        if ($user['role'] == 'admin') {
            header("Location: admin.php");
            exit;
        } else {
            header("Location: siswa.php");
            exit;
        }

    } else {
        $pesan = "Username atau password salah!";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login KantinKu</title>

    <style>
        * {
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            margin: 0;
            min-height: 100vh;
            background: #F7F5EF;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
            color: #355B49;
        }

        .login-container {
            width: 100%;
            max-width: 400px;
            background: white;
            padding: 35px;
            border-radius: 18px;
            box-shadow: 0 5px 25px rgba(0,0,0,0.06);
        }

        .logo {
            text-align: center;
            margin-bottom: 30px;
        }

        .logo h1 {
            margin: 0;
            font-size: 32px;
            color: #355B49;
        }

        .logo p {
            color: #829184;
            font-size: 14px;
            margin-top: 10px;
        }

        .form-group {
            margin-bottom: 18px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-size: 14px;
            font-weight: bold;
        }

        .form-group input {
            width: 100%;
            padding: 13px;
            border: 1px solid #DDE5DC;
            border-radius: 9px;
            outline: none;
            font-size: 14px;
        }

        .form-group input:focus {
            border-color: #78947C;
        }

        .tombol {
            width: 100%;
            padding: 14px;
            border: none;
            border-radius: 9px;
            background: #78947C;
            color: white;
            font-size: 15px;
            font-weight: bold;
            cursor: pointer;
            margin-top: 8px;
        }

        .tombol:hover {
            background: #5F7D65;
        }

        .pesan {
            color: #C0392B;
            text-align: center;
            font-size: 13px;
            margin-top: 18px;
        }

        .daftar {
            text-align: center;
            margin-top: 22px;
            font-size: 13px;
            color: #829184;
        }

        .daftar a {
            color: #5F7D65;
            font-weight: bold;
            text-decoration: none;
        }

        .daftar a:hover {
            text-decoration: underline;
        }

        .footer {
            text-align: center;
            color: #829184;
            font-size: 12px;
            margin-top: 25px;
        }

        .pw-wrap { position: relative; }
        .pw-wrap input { padding-right: 46px; }
        .pw-toggle {
            position: absolute;
            right: 8px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #5F7D65;
            cursor: pointer;
            padding: 6px;
            display: flex;
            align-items: center;
            line-height: 0;
        }
        .pw-toggle:hover { color: #355B49; }
    </style>
</head>

<body>

<div class="login-container">

    <div class="logo">
        <h1>KantinKu.</h1>
        <p>Selamat datang! Silakan login untuk melanjutkan.</p>
    </div>

    <form method="POST">

        <div class="form-group">
            <label>Username</label>
            <input type="text" name="username"
                   placeholder="Masukkan username" required>
        </div>

        <div class="form-group">
            <label>Password</label>
<div class="pw-wrap">
            <input type="password" name="password"
                   placeholder="Masukkan password" required>
            <button type="button" class="pw-toggle" aria-label="Tampilkan password" data-mata='<svg class="ikon-mata" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>' data-mata-coret='<svg class="ikon-mata" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.94 10.94 0 0 1 12 20c-7 0-11-8-11-8a18.5 18.5 0 0 1 5.06-5.94M9.9 4.24A9.1 9.1 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19M14.12 14.12a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>'><svg class="ikon-mata" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.94 10.94 0 0 1 12 20c-7 0-11-8-11-8a18.5 18.5 0 0 1 5.06-5.94M9.9 4.24A9.1 9.1 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19M14.12 14.12a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg></button>
            </div>
        </div>

        <button type="submit" name="login" class="tombol">
            Login
        </button>

    </form>

    <?php if ($pesan != "") { ?>
        <p class="pesan">
            <?php echo htmlspecialchars($pesan); ?>
        </p>
    <?php } ?>

    <div class="daftar">
        Belum punya akun?
        <a href="daftar.php">Daftar sekarang</a>
    </div>

    <div class="footer">
        © 2026 KantinKu - Kantin Sekolah
    </div>

</div>

<script>
    document.querySelectorAll('.pw-toggle').forEach(function (tombol) {
        tombol.addEventListener('click', function () {
            const input = tombol.parentElement.querySelector('input');
            const tampil = input.type === 'password';
            input.type = tampil ? 'text' : 'password';
            tombol.innerHTML = tampil ? tombol.dataset.mata : tombol.dataset.mataCoret;
            tombol.setAttribute('aria-label', tampil ? 'Sembunyikan password' : 'Tampilkan password');
        });
    });
</script>

</body>
</html>