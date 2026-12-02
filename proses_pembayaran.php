
<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'siswa') {
    header("Location: login.php");
    exit;
}

if (!isset($_POST['bayar'])) {
    header("Location: pembayaran.php");
    exit;
}

$id_transaksi = (int) $_SESSION['id_transaksi'];
$id_user = (int) $_SESSION['id_user'];
$metode = $_POST['metode'] ?? '';

if (!in_array($metode, ['Tunai', 'Transfer', 'QRIS'])) {
    die("Metode pembayaran tidak valid.");
}

// Memeriksa transaksi
$cek = mysqli_prepare($koneksi, "
    SELECT id_transaksi, total_harga FROM transaksi
    WHERE id_transaksi = ? AND id_user = ?
");

mysqli_stmt_bind_param($cek, "ii", $id_transaksi, $id_user);
mysqli_stmt_execute($cek);

$hasil = mysqli_stmt_get_result($cek);
$transaksi = mysqli_fetch_assoc($hasil);

if (!$transaksi) {
    die("Transaksi tidak ditemukan.");
}

// Memeriksa pembayaran sebelumnya
$cek_bayar = mysqli_prepare($koneksi, "
    SELECT id_pembayaran FROM pembayaran
    WHERE id_transaksi = ?
");

mysqli_stmt_bind_param($cek_bayar, "i", $id_transaksi);
mysqli_stmt_execute($cek_bayar);

$hasil_bayar = mysqli_stmt_get_result($cek_bayar);

if (mysqli_num_rows($hasil_bayar) > 0) {
    die("Pembayaran sudah dibuat.");
}

$nama_file = NULL;
$tujuan = NULL;

// Upload bukti Transfer dan QRIS
if ($metode == 'Transfer' || $metode == 'QRIS') {

    if (!isset($_FILES['bukti']) ||
        $_FILES['bukti']['error'] != UPLOAD_ERR_OK) {
        die("Silakan pilih foto bukti pembayaran.");
    }

    if ($_FILES['bukti']['size'] > 2 * 1024 * 1024) {
        die("Ukuran foto maksimal 2 MB.");
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $tipe = finfo_file($finfo, $_FILES['bukti']['tmp_name']);
    finfo_close($finfo);

    $format = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png'
    ];

    if (!isset($format[$tipe])) {
        die("Foto harus berformat JPG atau PNG.");
    }

    $nama_file = uniqid('bukti_', true) . '.' . $format[$tipe];

    $tujuan = __DIR__ . '/bukti_pembayaran/' . $nama_file;

    if (!move_uploaded_file(
        $_FILES['bukti']['tmp_name'], $tujuan
    )) {
        die("Gagal mengupload foto. Periksa folder bukti_pembayaran.");
    }
}

// Menyimpan pembayaran ke database
$query = mysqli_prepare($koneksi, "
    INSERT INTO pembayaran
    (id_transaksi, metode, bukti_pembayaran, status_pembayaran)
    VALUES (?, ?, ?, 'menunggu')
");

mysqli_stmt_bind_param(
    $query, "iss",
    $id_transaksi, $metode, $nama_file
);

if (mysqli_stmt_execute($query)) {

    unset($_SESSION['id_transaksi']);

    $berhasil = true;

} else {

    if ($nama_file != NULL && file_exists($tujuan)) {
        unlink($tujuan);
    }

    $berhasil = false;
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hasil Pembayaran KantinKu</title>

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

        .card {
            width: 100%;
            max-width: 450px;
            background: white;
            padding: 35px;
            border-radius: 18px;
            text-align: center;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
        }

        .ikon {
            width: 75px;
            height: 75px;
            background: #E3EBE1;
            color: #5F7D65;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 38px;
            margin: 0 auto 20px;
        }

        h2 {
            margin-bottom: 10px;
        }

        .deskripsi {
            color: #78877A;
            font-size: 14px;
            line-height: 1.6;
        }

        .detail {
            background: #F1F5EF;
            padding: 18px;
            border-radius: 12px;
            margin-top: 25px;
            text-align: left;
        }

        .baris {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 14px;
            font-size: 14px;
        }

        .baris:last-child {
            margin-bottom: 0;
        }

        .status {
            color: #9A762D;
            font-weight: bold;
        }

        .tombol {
            display: block;
            background: #78947C;
            color: white;
            text-decoration: none;
            padding: 14px;
            border-radius: 9px;
            margin-top: 25px;
            font-weight: bold;
        }

        .tombol:hover {
            background: #5F7D65;
        }
    </style>
</head>

<body>

<div class="card">

    <?php if ($berhasil) { ?>

        <div class="ikon">✓</div>

        <h2>Pembayaran Berhasil!</h2>

        <p class="deskripsi">
            Data pembayaranmu berhasil disimpan.
            Silakan tunggu konfirmasi dari admin.
        </p>

        <div class="detail">

            <div class="baris">
                <span>Nomor Pesanan</span>
                <strong>#<?php echo $id_transaksi; ?></strong>
            </div>

            <div class="baris">
                <span>Total Pembayaran</span>
                <strong>
                    Rp<?php echo number_format(
                        $transaksi['total_harga'], 0, ',', '.'
                    ); ?>
                </strong>
            </div>

            <div class="baris">
                <span>Metode</span>
                <strong><?php echo htmlspecialchars($metode); ?></strong>
            </div>

            <div class="baris">
                <span>Status</span>
                <span class="status">Menunggu Konfirmasi</span>
            </div>

        </div>

        <a href="siswa.php" class="tombol">
            Kembali ke Beranda
        </a>

    <?php } else { ?>

        <div class="ikon">!</div>

        <h2>Pembayaran Gagal</h2>

        <p class="deskripsi">
            Pembayaran belum berhasil disimpan.
            Silakan periksa kembali.
        </p>

        <a href="siswa.php" class="tombol">
            Kembali ke Beranda
        </a>

    <?php } ?>

</div>

</body>
</html>
