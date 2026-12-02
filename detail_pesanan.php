
<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'siswa') {
    header("Location: login.php");
    exit;
}

$id_user = (int) $_SESSION['id_user'];
$id_transaksi = isset($_GET['id']) ? (int) $_GET['id'] : 0;

// Mengambil data transaksi
$query = mysqli_prepare($koneksi, "
    SELECT t.*, p.metode, p.status_pembayaran
    FROM transaksi t
    LEFT JOIN pembayaran p
        ON t.id_transaksi = p.id_transaksi
    WHERE t.id_transaksi = ? AND t.id_user = ?
");

mysqli_stmt_bind_param($query, "ii", $id_transaksi, $id_user);
mysqli_stmt_execute($query);

$hasil = mysqli_stmt_get_result($query);
$transaksi = mysqli_fetch_assoc($hasil);

if (!$transaksi) {
    die("Pesanan tidak ditemukan.");
}

// Mengambil detail produk
$detail = mysqli_prepare($koneksi, "
    SELECT d.*, p.nama_produk
    FROM detail_transaksi d
    JOIN produk p ON d.id_produk = p.id_produk
    WHERE d.id_transaksi = ?
");

mysqli_stmt_bind_param($detail, "i", $id_transaksi);
mysqli_stmt_execute($detail);

$hasil_detail = mysqli_stmt_get_result($detail);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Pesanan - KantinKu</title>

    <style>
        * {
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            margin: 0;
            background-color: #F7F5EF;
            color: #355B49;
        }

        /* HEADER */
        header {
            background-color: #355B49;
            color: white;
            padding: 20px 6%;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        header h2 {
            margin: 0;
            font-size: 25px;
            letter-spacing: 1px;
        }

        /* KONTEN */
        .container {
            max-width: 850px;
            margin: 35px auto;
            padding: 0 20px;
        }

        .judul {
            margin-bottom: 25px;
        }

        .judul h2 {
            margin-bottom: 8px;
        }

        .judul p {
            color: #78877A;
            font-size: 14px;
            margin-top: 0;
        }

        /* CARD */
        .card {
            background-color: white;
            padding: 25px;
            border-radius: 16px;
            margin-bottom: 20px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.04);
            border: 1px solid #EEF0E9;
        }

        .card h3 {
            color: #355B49;
            margin-top: 0;
            margin-bottom: 22px;
        }

        /* INFORMASI */
        .baris {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            margin-bottom: 16px;
            font-size: 14px;
        }

        .baris:last-child {
            margin-bottom: 0;
        }

        .label {
            color: #78877A;
        }

        .nilai {
            font-weight: bold;
            text-align: right;
            color: #355B49;
        }

        /* PRODUK */
        .produk {
            border-bottom: 1px solid #E5EAE3;
            padding: 17px 0;
        }

        .produk:first-of-type {
            padding-top: 0;
        }

        .produk:last-child {
            border-bottom: none;
        }

        .produk h4 {
            margin: 0 0 12px;
            color: #355B49;
            font-size: 15px;
        }

        .harga-produk {
            color: #78877A;
            font-size: 13px;
        }

        /* TOTAL */
        .total {
            background-color: #E3EBE1;
            padding: 20px;
            border-radius: 12px;
            margin-top: 18px;
        }

        .total .baris {
            margin: 0;
        }

        .total .nilai {
            color: #355B49;
            font-size: 18px;
        }

        /* STATUS */
        .status {
            color: #9A762D;
            font-weight: bold;
        }

        /* TOMBOL */
        .tombol {
            display: inline-block;
            background-color: #78947C;
            color: white;
            padding: 12px 20px;
            border-radius: 9px;
            text-decoration: none;
            font-size: 14px;
            transition: 0.2s;
        }

        .tombol:hover {
            background-color: #355B49;
        }

        /* RESPONSIVE */
        @media (max-width: 600px) {
            header {
                padding: 18px 5%;
            }

            header h2 {
                font-size: 21px;
            }

            .container {
                margin-top: 25px;
                padding: 0 5%;
            }

            .card {
                padding: 18px;
            }

            .baris {
                font-size: 13px;
            }

            .total .nilai {
                font-size: 16px;
            }
        }
    </style>
    <link rel="stylesheet" href="kembali.css">
</head>

<body>

    <!-- HEADER -->
    <header>

        <h2>KantinKu.</h2>

        <a href="riwayat_pesanan.php" class="btn-kembali">← Kembali</a>

    </header>

    <!-- KONTEN -->
    <div class="container">

        <div class="judul">
            <h2>Detail Pesanan</h2>
            <p>Informasi lengkap mengenai pesananmu.</p>
        </div>

        <!-- INFORMASI PESANAN -->
        <div class="card">

            <h3>Informasi Pesanan</h3>

            <div class="baris">
                <span class="label">Nomor Pesanan</span>

                <strong class="nilai">
                    #<?php echo $transaksi['id_transaksi']; ?>
                </strong>
            </div>

            <div class="baris">
                <span class="label">Tanggal Pesanan</span>

                <span class="nilai">
                    <?php echo htmlspecialchars($transaksi['tanggal_transaksi']); ?>
                </span>
            </div>

        </div>

        <!-- DAFTAR PRODUK -->
        <div class="card">

            <h3>Daftar Produk</h3>

            <?php while ($produk = mysqli_fetch_assoc($hasil_detail)) { ?>

                <div class="produk">

                    <h4>
                        <?php echo htmlspecialchars($produk['nama_produk']); ?>
                    </h4>

                    <div class="baris">

                        <span class="harga-produk">
                            <?php echo $produk['jumlah']; ?> x
                            Rp<?php echo number_format($produk['harga_satuan'], 0, ',', '.'); ?>
                        </span>

                        <strong class="nilai">
                            Rp<?php echo number_format($produk['subtotal'], 0, ',', '.'); ?>
                        </strong>

                    </div>

                </div>

            <?php } ?>

            <div class="total">

                <div class="baris">

                    <strong>Total Pembayaran</strong>

                    <strong class="nilai">
                        Rp<?php echo number_format($transaksi['total_harga'], 0, ',', '.'); ?>
                    </strong>

                </div>

            </div>

        </div>

        <!-- INFORMASI PEMBAYARAN -->
        <div class="card">

            <h3>Informasi Pembayaran</h3>

            <div class="baris">
                <span class="label">Metode Pembayaran</span>

                <strong class="nilai">
                    <?php echo htmlspecialchars($transaksi['metode'] ?? 'Belum dibayar'); ?>
                </strong>
            </div>

            <div class="baris">
                <span class="label">Status Pembayaran</span>

                <span class="status">
                    <?php echo htmlspecialchars(
                        ucfirst($transaksi['status_pembayaran'] ?? 'Belum dibayar')
                    ); ?>
                </span>
            </div>

        </div>


    </div>

</body>
</html>
