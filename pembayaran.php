
<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'siswa') {
    header("Location: login.php");
    exit;
}

if (!isset($_SESSION['id_transaksi'])) {
    header("Location: siswa.php");
    exit;
}

$id_transaksi = (int) $_SESSION['id_transaksi'];
$id_user = (int) $_SESSION['id_user'];

$query = mysqli_query($koneksi, "
    SELECT * FROM transaksi
    WHERE id_transaksi = $id_transaksi
    AND id_user = $id_user
");

$transaksi = mysqli_fetch_assoc($query);

if (!$transaksi) {
    die("Transaksi tidak ditemukan.");
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembayaran KantinKu</title>

    <style>
        * {
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            margin: 0;
            padding: 30px 15px;
            background: #F7F5EF;
            color: #355B49;
        }

        .container {
            max-width: 500px;
            margin: 40px auto 30px;
        }

        .judul {
            text-align: center;
            margin-bottom: 25px;
        }

        .judul h2 {
            margin-bottom: 8px;
            font-size: 27px;
        }

        .judul p {
            color: #78877A;
            font-size: 14px;
        }

        .card {
            background: white;
            padding: 25px;
            border-radius: 16px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        }

        .total {
            background: #E3EBE1;
            padding: 20px;
            border-radius: 12px;
            text-align: center;
            margin-bottom: 25px;
        }

        .total p {
            margin: 0 0 8px;
            color: #617565;
        }

        .total h3 {
            margin: 0;
            font-size: 28px;
            color: #355B49;
        }

        .label-judul {
            font-weight: bold;
            margin-bottom: 15px;
        }

        .metode {
            display: block;
            border: 1px solid #DDE5DC;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 12px;
            cursor: pointer;
            transition: 0.2s;
        }

        .metode:hover {
            background: #F1F5EF;
        }

        .metode input {
            margin-right: 10px;
            accent-color: #78947C;
        }

        #bagian_bukti {
            display: none;
            background: #F1F5EF;
            padding: 15px;
            border-radius: 10px;
            margin-top: 18px;
        }

        #bagian_bukti p {
            font-weight: bold;
            font-size: 14px;
        }

        input[type="file"] {
            width: 100%;
            font-size: 13px;
        }

        .tombol {
            width: 100%;
            padding: 14px;
            margin-top: 22px;
            border: none;
            border-radius: 10px;
            background: #78947C;
            color: white;
            font-size: 15px;
            font-weight: bold;
            cursor: pointer;
        }

        .tombol:hover {
            background: #5F7D65;
        }
    </style>
    <link rel="stylesheet" href="kembali.css">
</head>

<body>

<a href="siswa.php" class="btn-kembali pojok">← Kembali</a>

<div class="container">

    <div class="judul">
        <h2>Pembayaran KantinKu</h2>
        <p>Selesaikan pembayaran pesananmu</p>
    </div>

    <div class="card">

        <div class="total">
            <p>Total Pesanan</p>
            <h3>
                Rp<?php echo number_format($transaksi['total_harga'], 0, ',', '.'); ?>
            </h3>
        </div>

        <form method="POST" action="proses_pembayaran.php"
              enctype="multipart/form-data">

            <p class="label-judul">Pilih Metode Pembayaran</p>

            <label class="metode">
                <input type="radio" name="metode" value="Tunai"
                       onchange="aturBukti()" required>
                Tunai
            </label>

            <label class="metode">
                <input type="radio" name="metode" value="Transfer"
                       onchange="aturBukti()">
                Transfer
            </label>

            <label class="metode">
                <input type="radio" name="metode" value="QRIS"
                       onchange="aturBukti()">
                QRIS
            </label>

            <div id="bagian_bukti">
                <p>Upload Bukti Pembayaran</p>
                <input type="file" name="bukti"
                       accept="image/jpeg,image/png">
                <small>Format JPG atau PNG, maksimal 2 MB.</small>
            </div>

            <button type="submit" name="bayar" class="tombol">
                Konfirmasi Pembayaran
            </button>

        </form>


    </div>

</div>

<script>
function aturBukti() {
    let pilihan = document.querySelector(
        'input[name="metode"]:checked'
    ).value;

    let bagian = document.getElementById('bagian_bukti');
    let bukti = document.querySelector('input[name="bukti"]');

    if (pilihan == 'Transfer' || pilihan == 'QRIS') {
        bagian.style.display = 'block';
        bukti.required = true;
    } else {
        bagian.style.display = 'none';
        bukti.required = false;
        bukti.value = '';
    }
}
</script>

</body>
</html>
