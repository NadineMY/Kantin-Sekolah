
<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit;
}

// Mengambil seluruh data pesanan
$query = mysqli_query($koneksi, "
    SELECT transaksi.*, users.nama
    FROM transaksi
    JOIN users ON transaksi.id_user = users.id_user
    ORDER BY transaksi.id_transaksi DESC
");

if (!$query) {
    die("Gagal mengambil data pesanan: " . mysqli_error($koneksi));
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Pesanan - KantinKu</title>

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
            max-width: 1100px;
            margin: 35px auto;
            padding: 0 20px;
        }

        .tabel-container {
            background: white;
            padding: 20px;
            border-radius: 14px;
            overflow-x: auto;
            box-shadow: 0 3px 12px rgba(0,0,0,0.04);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 700px;
        }

        th, td {
            padding: 14px 12px;
            text-align: left;
            border-bottom: 1px solid #E8EDE7;
            font-size: 14px;
        }

        th {
            background: #E3EBE1;
        }

        .detail {
            background: #78947C;
            color: white;
            padding: 8px 12px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 12px;
        }

        .detail:hover {
            background: #355B49;
        }

        .status {
            background: #E3EBE1;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 12px;
        }

        .kosong {
            text-align: center;
            padding: 25px;
            color: #78877A;
        }

        @media (max-width: 600px) {
            header {
                padding: 18px 5%;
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
    <a href="admin.php" class="btn-kembali">← Kembali</a>
</header>

<div class="container">

    <h1>Data Pesanan</h1>
    <p>Daftar seluruh pesanan yang dibuat oleh siswa.</p>

    <div class="tabel-container">

        <table>
            <tr>
                <th>No</th>
                <th>Nama Siswa</th>
                <th>Tanggal</th>
                <th>Total Harga</th>
                <th>Status Pesanan</th>
                <th>Aksi</th>
            </tr>

            <?php
            $no = 1;

            if (mysqli_num_rows($query) > 0) {
                while ($pesanan = mysqli_fetch_assoc($query)) {
            ?>

            <tr>
                <td><?php echo $no++; ?></td>

                <td>
                    <?php echo htmlspecialchars($pesanan['nama']); ?>
                </td>

                <td>
                    <?php echo htmlspecialchars($pesanan['tanggal_transaksi']); ?>
                </td>

                <td>
                    Rp<?php echo number_format($pesanan['total_harga'], 0, ',', '.'); ?>
                </td>

                <td>
                    <span class="status">
                        <?php echo htmlspecialchars(ucfirst($pesanan['status_pesanan'])); ?>
                    </span>
                </td>

                <td>
                    <a
                        href="detail_admin.php?id=<?php echo $pesanan['id_transaksi']; ?>"
                        class="detail"
                    >
                        Detail
                    </a>
                </td>
            </tr>

            <?php
                }
            } else {
            ?>

            <tr>
                <td colspan="6" class="kosong">
                    Belum ada pesanan.
                </td>
            </tr>

            <?php } ?>

        </table>

    </div>

</div>

</body>
</html>
