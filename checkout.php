
<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'siswa') {
    header("Location: login.php");
    exit;
}

$keranjang = $_SESSION['keranjang'] ?? [];
$total = 0;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout KantinKu</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #F7F5EF;
            color: #35483A;
        }

        .header {
            background: #355B49;
            color: white;
            padding: 22px 6%;
        }

        .header h2 {
            margin: 0;
        }

        .container {
            max-width: 750px;
            margin: 40px auto;
            padding: 0 20px;
        }

        .judul {
            color: #355B49;
            margin-bottom: 25px;
        }

        .kartu {
            background: white;
            padding: 25px;
            border-radius: 16px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.04);
        }

        .produk {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            padding: 15px 0;
            border-bottom: 1px solid #EAEDE7;
        }

        .nama {
            font-weight: bold;
            color: #355B49;
        }

        .harga {
            color: #78947C;
            font-weight: bold;
        }

        .total {
            display: flex;
            justify-content: space-between;
            margin-top: 25px;
            padding-top: 18px;
            border-top: 2px solid #E3EBE1;
            font-size: 19px;
            font-weight: bold;
            color: #355B49;
        }

        .keterangan {
            color: #777;
            font-size: 14px;
            margin-top: 20px;
        }

        .tombol {
            display: inline-block;
            padding: 13px 20px;
            border: none;
            border-radius: 9px;
            text-decoration: none;
            cursor: pointer;
            font-size: 14px;
            margin-top: 20px;
        }

        .buat {
            background: #78947C;
            color: white;
        }

        .buat:hover {
            background: #355B49;
        }

        .kosong {
            text-align: center;
            padding: 35px;
            background: white;
            border-radius: 15px;
        }

        @media (max-width: 500px) {
            .tombol {
                display: block;
                width: 100%;
                text-align: center;
                margin: 12px 0 0;
            }
        }
    </style>
    <link rel="stylesheet" href="kembali.css">
</head>

<body>

    <div class="header">
        <h2>KantinKu.</h2>
        <p>Konfirmasi Pesanan</p>
        <a href="keranjang.php" class="btn-kembali">← Kembali</a>
    </div>

    <div class="container">

        <h2 class="judul">Periksa Pesananmu</h2>

        <?php if (empty($keranjang)) { ?>

            <div class="kosong">
                <h3>Keranjang masih kosong</h3>
                <p>Silakan pilih produk terlebih dahulu.</p>

                <a href="siswa.php" class="tombol buat">
                    Kembali Belanja
                </a>
            </div>

        <?php } else { ?>

            <div class="kartu">

                <?php foreach ($keranjang as $id_produk => $jumlah) {

                    $id_produk = (int) $id_produk;

                    $query = mysqli_query($koneksi,
                        "SELECT * FROM produk WHERE id_produk = $id_produk"
                    );

                    $produk = mysqli_fetch_assoc($query);

                    if (!$produk) {
                        continue;
                    }

                    $subtotal = $produk['harga'] * $jumlah;
                    $total += $subtotal;
                ?>

                    <div class="produk">

                        <div>
                            <div class="nama">
                                <?php echo htmlspecialchars($produk['nama_produk']); ?>
                            </div>

                            <small>
                                Rp<?php echo number_format($produk['harga'], 0, ',', '.'); ?>
                                x <?php echo $jumlah; ?>
                            </small>
                        </div>

                        <div class="harga">
                            Rp<?php echo number_format($subtotal, 0, ',', '.'); ?>
                        </div>

                    </div>

                <?php } ?>

                <div class="total">
                    <span>Total Pembayaran</span>

                    <span>
                        Rp<?php echo number_format($total, 0, ',', '.'); ?>
                    </span>
                </div>

                <p class="keterangan">
                    Silakan periksa kembali pesananmu sebelum membuat pesanan.
                </p>

                <form method="POST" action="proses_checkout.php" style="display:inline;">
                    <button type="submit" name="buat_pesanan" class="tombol buat">
                        Buat Pesanan
                    </button>
                </form>

            </div>

        <?php } ?>

    </div>

</body>
</html>
