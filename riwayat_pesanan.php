
<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'siswa') {
    header("Location: login.php");
    exit;
}

$id_user = (int) $_SESSION['id_user'];

$query = mysqli_prepare($koneksi, "
    SELECT 
        t.id_transaksi,
        t.tanggal_transaksi,
        t.total_harga,
        t.status_pesanan,
        p.metode,
        p.status_pembayaran
    FROM transaksi t
    LEFT JOIN pembayaran p
        ON t.id_transaksi = p.id_transaksi
    WHERE t.id_user = ?
    ORDER BY t.id_transaksi DESC
");

mysqli_stmt_bind_param($query, "i", $id_user);
mysqli_stmt_execute($query);

$hasil = mysqli_stmt_get_result($query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Riwayat Pesanan - KantinKu</title>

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


.container {
    max-width: 900px;
    margin: 35px auto;
    padding: 0 20px;
}

.judul {
    margin-bottom: 25px;
}

.judul h2 {
    margin-bottom: 8px;
    color: #355B49;
}

.judul p {
    color: #78877A;
    font-size: 14px;
    margin-top: 0;
}

.pesanan {
    background-color: white;
    padding: 25px;
    border-radius: 16px;
    margin-bottom: 20px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.04);
    border: 1px solid #EEF0E9;
}

.pesanan-atas {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    margin-bottom: 20px;
    padding-bottom: 15px;
    border-bottom: 1px solid #EDF0EA;
}

.nomor {
    font-weight: bold;
    font-size: 16px;
}

.label-pesanan {
    background-color: #E3EBE1;
    color: #355B49;
    padding: 7px 12px;
    border-radius: 20px;
    font-size: 11px;
}

.baris {
    display: flex;
    justify-content: space-between;
    gap: 15px;
    margin-bottom: 15px;
    font-size: 14px;
}

.label {
    color: #78877A;
}

.nilai {
    font-weight: bold;
    text-align: right;
    color: #355B49;
}

.total {
    color: #78947C;
    font-size: 17px;
}

/* STATUS PEMBAYARAN */
.status {
    font-weight: bold;
}

.menunggu {
    color: #9A762D;
}

.berhasil {
    color: #4F805B;
}

.ditolak {
    color: #B94B4B;
}

/* STATUS PESANAN */
.status-pesanan {
    display: inline-block;
    padding: 6px 11px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: bold;
}

.status-menunggu {
    background: #FFF2D8;
    color: #9A762D;
}

.status-diproses {
    background: #E3EBF5;
    color: #496C91;
}

.status-selesai {
    background: #E3EBE1;
    color: #4F805B;
}

.status-dibatalkan {
    background: #F8E5E3;
    color: #B94B4B;
}

.detail {
    display: block;
    margin-top: 22px;
    background-color: #78947C;
    color: white;
    padding: 12px;
    border-radius: 9px;
    text-decoration: none;
    text-align: center;
    font-size: 13px;
    transition: 0.2s;
}

.detail:hover {
    background-color: #355B49;
}

.kosong {
    background-color: white;
    padding: 45px 20px;
    border-radius: 16px;
    text-align: center;
    color: #78877A;
}

.kosong h3 {
    color: #355B49;
}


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

    .pesanan {
        padding: 18px;
    }

    .baris {
        font-size: 13px;
    }

    .total {
        font-size: 15px;
    }
}
</style>
<link rel="stylesheet" href="kembali.css">
</head>

<body>

<header>
    <h2>KantinKu.</h2>
    <a href="siswa.php" class="btn-kembali">← Kembali</a>
</header>

<div class="container">

    <div class="judul">
        <h2>Riwayat Pesanan</h2>
        <p>
            Lihat semua pesanan yang pernah kamu buat di KantinKu.
        </p>
    </div>

    <?php if (mysqli_num_rows($hasil) > 0) { ?>

        <?php while ($pesanan = mysqli_fetch_assoc($hasil)) { ?>

            <?php
            $status_pesanan = $pesanan['status_pesanan'];

            $class_pesanan = [
                'menunggu' => 'status-menunggu',
                'diproses' => 'status-diproses',
                'selesai' => 'status-selesai',
                'dibatalkan' => 'status-dibatalkan'
            ];

            $class_status = $class_pesanan[$status_pesanan] ?? 'status-menunggu';
            ?>

            <div class="pesanan">

                <div class="pesanan-atas">
                    <span class="nomor">
                        Pesanan #<?php echo $pesanan['id_transaksi']; ?>
                    </span>

                    <span class="label-pesanan">
                        KantinKu
                    </span>
                </div>

                <div class="baris">
                    <span class="label">Tanggal Pesanan</span>
                    <span class="nilai">
                        <?php echo htmlspecialchars($pesanan['tanggal_transaksi']); ?>
                    </span>
                </div>

                <div class="baris">
                    <span class="label">Total Pembayaran</span>
                    <strong class="nilai total">
                        Rp<?php echo number_format($pesanan['total_harga'], 0, ',', '.'); ?>
                    </strong>
                </div>

                <div class="baris">
                    <span class="label">Metode Pembayaran</span>
                    <span class="nilai">
                        <?php echo htmlspecialchars($pesanan['metode'] ?? 'Belum dibayar'); ?>
                    </span>
                </div>

                <div class="baris">
                    <span class="label">Status Pembayaran</span>
                    <span class="status <?php echo htmlspecialchars($pesanan['status_pembayaran'] ?? 'menunggu'); ?>">
                        <?php echo htmlspecialchars(
                            ucfirst($pesanan['status_pembayaran'] ?? 'Belum dibayar')
                        ); ?>
                    </span>
                </div>

                <div class="baris">
                    <span class="label">Status Pesanan</span>
                    <span class="status-pesanan <?php echo $class_status; ?>">
                        <?php echo htmlspecialchars(ucfirst($status_pesanan)); ?>
                    </span>
                </div>

                <a
                    class="detail"
                    href="detail_pesanan.php?id=<?php echo $pesanan['id_transaksi']; ?>"
                >
                    Lihat Detail Pesanan
                </a>

            </div>

        <?php } ?>

    <?php } else { ?>

        <div class="kosong">
            <h3>Belum Ada Pesanan</h3>
            <p>Pesanan yang kamu buat akan muncul di sini.</p>
        </div>

    <?php } ?>


</div>

</body>
</html>
