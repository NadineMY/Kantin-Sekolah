
<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit;
}

// Mengambil ID pesanan
$id_transaksi = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($id_transaksi <= 0) {
    header("Location: data_pesanan.php");
    exit;
}

// Memproses perubahan status pesanan
if (isset($_POST['ubah_status'])) {

    $status_baru = $_POST['status_baru'];

    if (!in_array($status_baru, ['diproses', 'selesai'])) {
        die("Status tidak valid.");
    }

    // Mengambil status pesanan saat ini
    $stmt = mysqli_prepare($koneksi, "
        SELECT status_pesanan
        FROM transaksi
        WHERE id_transaksi = ?
    ");

    mysqli_stmt_bind_param($stmt, "i", $id_transaksi);
    mysqli_stmt_execute($stmt);

    $hasil_status = mysqli_stmt_get_result($stmt);
    $data_status = mysqli_fetch_assoc($hasil_status);

    if (!$data_status) {
        die("Pesanan tidak ditemukan.");
    }

    $status_lama = $data_status['status_pesanan'];

    // Memastikan perubahan status sesuai urutan
    $boleh_ubah =
        ($status_lama == 'menunggu' && $status_baru == 'diproses') ||
        ($status_lama == 'diproses' && $status_baru == 'selesai');

    if (!$boleh_ubah) {
        die("Perubahan status tidak diperbolehkan.");
    }

    // Memastikan pembayaran sudah berhasil
    $stmt_bayar = mysqli_prepare($koneksi, "
        SELECT status_pembayaran
        FROM pembayaran
        WHERE id_transaksi = ?
    ");

    mysqli_stmt_bind_param($stmt_bayar, "i", $id_transaksi);
    mysqli_stmt_execute($stmt_bayar);

    $hasil_bayar = mysqli_stmt_get_result($stmt_bayar);
    $data_bayar = mysqli_fetch_assoc($hasil_bayar);

    if (!$data_bayar || $data_bayar['status_pembayaran'] != 'berhasil') {
        die("Pembayaran belum berhasil. Pesanan belum bisa diproses.");
    }

    // Memperbarui status pesanan
    $update = mysqli_prepare($koneksi, "
        UPDATE transaksi
        SET status_pesanan = ?
        WHERE id_transaksi = ?
    ");

    mysqli_stmt_bind_param($update, "si", $status_baru, $id_transaksi);

    if (!mysqli_stmt_execute($update)) {
        die("Gagal mengubah status pesanan.");
    }

    header("Location: detail_admin.php?id=" . $id_transaksi . "&berhasil=1");
    exit;
}

// Mengambil informasi pesanan, siswa, dan pembayaran
$stmt = mysqli_prepare($koneksi, "
    SELECT
        transaksi.*,
        users.nama,
        pembayaran.metode,
        pembayaran.status_pembayaran,
        pembayaran.bukti_pembayaran
    FROM transaksi
    JOIN users ON transaksi.id_user = users.id_user
    LEFT JOIN pembayaran
        ON transaksi.id_transaksi = pembayaran.id_transaksi
    WHERE transaksi.id_transaksi = ?
");

mysqli_stmt_bind_param($stmt, "i", $id_transaksi);
mysqli_stmt_execute($stmt);

$hasil = mysqli_stmt_get_result($stmt);
$pesanan = mysqli_fetch_assoc($hasil);

if (!$pesanan) {
    die("Pesanan tidak ditemukan.");
}

// Mengambil produk yang dipesan
$stmt_produk = mysqli_prepare($koneksi, "
    SELECT
        detail_transaksi.*,
        produk.nama_produk
    FROM detail_transaksi
    LEFT JOIN produk
        ON detail_transaksi.id_produk = produk.id_produk
    WHERE detail_transaksi.id_transaksi = ?
");

mysqli_stmt_bind_param($stmt_produk, "i", $id_transaksi);
mysqli_stmt_execute($stmt_produk);

$detail_produk = mysqli_stmt_get_result($stmt_produk);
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

        .container {
            max-width: 950px;
            margin: 35px auto;
            padding: 0 20px;
        }

        .kartu {
            background: white;
            padding: 25px;
            border-radius: 14px;
            margin-bottom: 22px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.04);
        }

        h1 {
            margin-bottom: 8px;
        }

        h3 {
            color: #355B49;
            margin-top: 0;
        }

        .baris {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            padding: 12px 0;
            border-bottom: 1px solid #E8EDE7;
        }

        .label {
            color: #78877A;
        }

        .nilai {
            font-weight: bold;
            text-align: right;
        }

        .tabel-container {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 500px;
        }

        th, td {
            padding: 13px 10px;
            text-align: left;
            border-bottom: 1px solid #E8EDE7;
            font-size: 14px;
        }

        th {
            background: #E3EBE1;
        }

        .total {
            display: flex;
            justify-content: space-between;
            padding-top: 20px;
            font-size: 18px;
            font-weight: bold;
            color: #78947C;
        }

        .bukti {
            max-width: 250px;
            width: 100%;
            border-radius: 10px;
            margin-top: 12px;
        }

        .tombol-status {
            background: #78947C;
            color: white;
            border: none;
            padding: 12px 18px;
            border-radius: 8px;
            cursor: pointer;
            margin-top: 18px;
            font-size: 14px;
        }

        .tombol-status:hover {
            background: #355B49;
        }

        .pesan-berhasil {
            background: #E3EBE1;
            color: #355B49;
            padding: 13px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .selesai {
            color: #78947C;
            font-weight: bold;
            margin-top: 15px;
        }

        .kosong {
            text-align: center;
            padding: 20px;
            color: #78877A;
        }

        @media (max-width: 600px) {
            header {
                padding: 18px 5%;
            }

            .baris {
                flex-direction: column;
                gap: 5px;
            }

            .nilai {
                text-align: left;
            }

            .container {
                padding: 0 12px;
            }
        }
    </style>
    <link rel="stylesheet" href="kembali.css">
</head>

<body>

<header>
    <h2>KantinKu</h2>
    <a href="data_pesanan.php" class="btn-kembali">← Kembali</a>
</header>

<div class="container">

    <h1>Detail Pesanan #<?php echo $id_transaksi; ?></h1>
    <p>Informasi lengkap pesanan siswa.</p>

    <?php if (isset($_GET['berhasil'])) { ?>
        <div class="pesan-berhasil">
            Status pesanan berhasil diperbarui!
        </div>
    <?php } ?>

    <!-- INFORMASI SISWA -->
    <div class="kartu">

        <h3>Informasi Pesanan</h3>

        <div class="baris">
            <span class="label">Nama Siswa</span>
            <span class="nilai">
                <?php echo htmlspecialchars($pesanan['nama']); ?>
            </span>
        </div>

        <div class="baris">
            <span class="label">Tanggal Pesanan</span>
            <span class="nilai">
                <?php echo htmlspecialchars($pesanan['tanggal_transaksi']); ?>
            </span>
        </div>

        <div class="baris">
            <span class="label">Status Pesanan</span>
            <span class="nilai">
                <?php echo htmlspecialchars(ucfirst($pesanan['status_pesanan'])); ?>
            </span>
        </div>

        <!-- TOMBOL UBAH STATUS -->
        <?php if ($pesanan['status_pesanan'] == 'menunggu') { ?>

            <form method="POST">
                <input type="hidden" name="status_baru" value="diproses">

                <button type="submit" name="ubah_status" class="tombol-status">
                    Mulai Proses Pesanan
                </button>
            </form>

        <?php } elseif ($pesanan['status_pesanan'] == 'diproses') { ?>

            <form method="POST">
                <input type="hidden" name="status_baru" value="selesai">

                <button type="submit" name="ubah_status" class="tombol-status">
                    Tandai Pesanan Selesai
                </button>
            </form>

        <?php } elseif ($pesanan['status_pesanan'] == 'selesai') { ?>

            <p class="selesai">Pesanan sudah selesai.</p>

        <?php } ?>

    </div>

    <!-- DAFTAR PRODUK -->
    <div class="kartu">

        <h3>Produk yang Dipesan</h3>

        <div class="tabel-container">

            <table>
                <tr>
                    <th>Nama Produk</th>
                    <th>Jumlah</th>
                    <th>Harga Satuan</th>
                    <th>Subtotal</th>
                </tr>

                <?php if (mysqli_num_rows($detail_produk) > 0) { ?>

                    <?php while ($item = mysqli_fetch_assoc($detail_produk)) { ?>

                        <tr>
                            <td>
                                <?php echo htmlspecialchars($item['nama_produk'] ?? 'Produk tidak tersedia'); ?>
                            </td>

                            <td>
                                <?php echo $item['jumlah']; ?>
                            </td>

                            <td>
                                Rp<?php echo number_format($item['harga_satuan'], 0, ',', '.'); ?>
                            </td>

                            <td>
                                Rp<?php echo number_format($item['subtotal'], 0, ',', '.'); ?>
                            </td>
                        </tr>

                    <?php } ?>

                <?php } else { ?>

                    <tr>
                        <td colspan="4" class="kosong">
                            Tidak ada detail produk.
                        </td>
                    </tr>

                <?php } ?>

            </table>

        </div>

        <div class="total">
            <span>Total Pembayaran</span>
            <span>
                Rp<?php echo number_format($pesanan['total_harga'], 0, ',', '.'); ?>
            </span>
        </div>

    </div>

    <!-- INFORMASI PEMBAYARAN -->
    <div class="kartu">

        <h3>Informasi Pembayaran</h3>

        <div class="baris">
            <span class="label">Metode Pembayaran</span>
            <span class="nilai">
                <?php echo htmlspecialchars($pesanan['metode'] ?? '-'); ?>
            </span>
        </div>

        <div class="baris">
            <span class="label">Status Pembayaran</span>
            <span class="nilai">
                <?php echo htmlspecialchars(ucfirst($pesanan['status_pembayaran'] ?? 'Belum ada')); ?>
            </span>
        </div>

        <?php if (!empty($pesanan['bukti_pembayaran'])) { ?>

            <p><strong>Bukti Pembayaran:</strong></p>

            <img
                src="bukti_pembayaran/<?php echo htmlspecialchars(basename($pesanan['bukti_pembayaran'])); ?>"
                alt="Bukti Pembayaran"
                class="bukti"
            >

        <?php } ?>

    </div>

</div>

</body>
</html>
