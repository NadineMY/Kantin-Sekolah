<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit;
}

// Mengambil statistik pesanan
$query_statistik = mysqli_query($koneksi, "
    SELECT
        COUNT(*) AS total_pesanan,
        SUM(status_pesanan = 'menunggu') AS menunggu,
        SUM(status_pesanan = 'diproses') AS diproses,
        SUM(status_pesanan = 'selesai') AS selesai
    FROM transaksi
");

$statistik = mysqli_fetch_assoc($query_statistik);

// Mengambil total pendapatan dari pembayaran berhasil
$query_pendapatan = mysqli_query($koneksi, "
    SELECT COALESCE(SUM(t.total_harga), 0) AS total_pendapatan
    FROM transaksi t
    WHERE EXISTS (
        SELECT 1
        FROM pembayaran p
        WHERE p.id_transaksi = t.id_transaksi
        AND p.status_pembayaran = 'berhasil'
    )
");

$pendapatan = mysqli_fetch_assoc($query_pendapatan);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - KantinKu</title>

    <style>
        * {
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            margin: 0;
            background: #F7F5EF;
            color: #355B49;
        }

        header {
            background: #78947C;
            padding: 18px 7%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            color: white;
        }

        header h2 {
            margin: 0;
        }

        .logout {
            background: white;
            color: #355B49;
            padding: 10px 18px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 14px;
        }

        .container {
            max-width: 1100px;
            margin: 40px auto;
            padding: 0 20px;
        }

        .welcome {
            background: #E3EBE1;
            padding: 30px;
            border-radius: 16px;
            margin-bottom: 30px;
        }

        .welcome h1 {
            margin-top: 0;
            margin-bottom: 10px;
        }

        .welcome p {
            margin-bottom: 0;
            color: #617565;
        }

        .judul {
            margin-bottom: 18px;
        }

        .statistik {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
            gap: 18px;
            margin-bottom: 35px;
        }

        .stat-card {
            background: white;
            padding: 22px;
            border-radius: 14px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.04);
        }

        .stat-card p {
            color: #78877A;
            font-size: 14px;
            margin: 0 0 12px;
        }

        .stat-card h2 {
            margin: 0;
            font-size: 27px;
        }

        .pendapatan {
            grid-column: 1 / -1;
            background: #E3EBE1;
        }

        .pendapatan h2 {
            font-size: 25px;
        }

        .menu {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
        }

        .menu-card {
            background: white;
            padding: 25px;
            border-radius: 14px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.04);
            text-decoration: none;
            color: #355B49;
            display: block;
            transition: 0.3s;
        }

        a.menu-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 6px 18px rgba(0,0,0,0.08);
        }

        .menu-card .ikon {
            font-size: 30px;
            margin-bottom: 15px;
        }

        .menu-card h3 {
            margin: 0 0 10px;
        }

        .menu-card p {
            color: #78877A;
            font-size: 14px;
            line-height: 1.5;
            margin: 0;
        }

        footer {
            text-align: center;
            padding: 25px;
            color: #78877A;
            font-size: 13px;
        }

        @media (max-width: 500px) {
            header {
                padding: 16px 5%;
            }

            .welcome {
                padding: 22px;
            }
        }
    </style>
</head>

<body>

<header>
    <h2>KantinKu</h2>
    <a href="logout.php" class="logout">Logout</a>
</header>

<div class="container">

    <div class="welcome">
        <h1>Selamat Datang, Admin!</h1>
        <p>
            Kelola produk, pesanan, dan pembayaran kantin
            melalui dashboard KantinKu.
        </p>
    </div>

    <h2 class="judul">Statistik KantinKu</h2>

    <div class="statistik">

        <div class="stat-card">
            <p>📋 Total Pesanan</p>
            <h2>
                <?php echo $statistik['total_pesanan'] ?? 0; ?>
            </h2>
        </div>

        <div class="stat-card">
            <p>🕒 Pesanan Menunggu</p>
            <h2>
                <?php echo $statistik['menunggu'] ?? 0; ?>
            </h2>
        </div>

        <div class="stat-card">
            <p>🍱 Pesanan Diproses</p>
            <h2>
                <?php echo $statistik['diproses'] ?? 0; ?>
            </h2>
        </div>

        <div class="stat-card">
            <p>✅ Pesanan Selesai</p>
            <h2>
                <?php echo $statistik['selesai'] ?? 0; ?>
            </h2>
        </div>

        <div class="stat-card pendapatan">
            <p>💰 Total Pendapatan</p>
            <h2>
                Rp<?php echo number_format($pendapatan['total_pendapatan'] ?? 0, 0, ',', '.'); ?>
            </h2>
        </div>

    </div>

    <h2 class="judul">Menu Pengelolaan</h2>

    <div class="menu">

        <a href="kelola_produk.php" class="menu-card">
            <div class="ikon">📦</div>
            <h3>Kelola Produk</h3>
            <p>Tambahkan, ubah, dan hapus produk makanan atau minuman.</p>
        </a>

        <a href="data_pesanan.php" class="menu-card">
            <div class="ikon">🛒</div>
            <h3>Data Pesanan</h3>
            <p>Lihat daftar pesanan yang dibuat oleh siswa.</p>
        </a>

        <a href="konfirmasi_pembayaran.php" class="menu-card">
            <div class="ikon">💳</div>
            <h3>Konfirmasi Pembayaran</h3>
            <p>Lihat dan periksa pembayaran siswa.</p>
        </a>

        <a href="laporan_penjualan.php" class="menu-card">
            <div class="ikon">📊</div>
            <h3>Laporan Penjualan</h3>
            <p>Pendapatan, produk terlaris, dan penjualan per hari.</p>
        </a>

    </div>

</div>

<footer>
    © 2026 KantinKu - Sistem Informasi Penjualan Kantin Sekolah
</footer>

</body>
</html>