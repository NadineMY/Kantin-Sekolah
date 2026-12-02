
<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit;
}

// Mengambil semua data produk dan kategori
$query = mysqli_query($koneksi, "
    SELECT produk.*, kategori.nama_kategori
    FROM produk
    JOIN kategori ON produk.id_kategori = kategori.id_kategori
    ORDER BY produk.id_produk DESC
");

if (!$query) {
    die("Gagal mengambil data produk: " . mysqli_error($koneksi));
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Produk - KantinKu</title>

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
            color: white;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        header h2 {
            margin: 0;
        }

        .container {
            max-width: 1100px;
            margin: 35px auto;
            padding: 0 20px;
        }

        .judul {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 22px;
            flex-wrap: wrap;
        }

        .tambah {
            background: #78947C;
            color: white;
            padding: 12px 18px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 14px;
        }

        .tabel-container {
            background: white;
            padding: 20px;
            border-radius: 14px;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 950px;
        }

        th, td {
            padding: 14px 12px;
            text-align: left;
            border-bottom: 1px solid #E8EDE7;
            font-size: 14px;
        }

        th {
            background: #E3EBE1;
            color: #355B49;
        }

        .foto {
            width: 65px;
            height: 65px;
            object-fit: cover;
            border-radius: 8px;
        }

        .status {
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 12px;
        }

        .aktif {
            background: #E3EBE1;
            color: #355B49;
        }

        .nonaktif {
            background: #F5E5E1;
            color: #995B4D;
        }

        .aksi {
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
        }

        .edit, .nonaktifkan, .hapus {
            display: inline-block;
            color: white;
            padding: 8px 11px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 12px;
        }

        .edit {
            background: #78947C;
        }

        .edit:hover {
            background: #355B49;
        }

        .nonaktifkan {
            background: #D6A85F;
        }

        .nonaktifkan:hover {
            background: #B88B45;
        }

        .hapus {
            background: #B96B5D;
        }

        .hapus:hover {
            background: #91483D;
        }

        .kosong {
            text-align: center;
            color: #78877A;
            padding: 25px;
        }

        footer {
            text-align: center;
            padding: 25px;
            color: #78877A;
            font-size: 13px;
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

    <div class="judul">
        <div>
            <h1>Kelola Produk</h1>
            <p>Daftar makanan dan minuman kantin.</p>
        </div>

        <a href="tambah_produk.php" class="tambah">
            + Tambah Produk
        </a>
    </div>

    <div class="tabel-container">

        <table>
            <tr>
                <th>No</th>
                <th>Foto</th>
                <th>Nama Produk</th>
                <th>Kategori</th>
                <th>Harga</th>
                <th>Stok</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>

            <?php
            $no = 1;

            if (mysqli_num_rows($query) > 0) {
                while ($produk = mysqli_fetch_assoc($query)) {

                    // Menyesuaikan nama file foto lama dan baru
                    $nama_gambar = $produk['gambar'];

                    if (!empty($nama_gambar) &&
                        pathinfo($nama_gambar, PATHINFO_EXTENSION) == '') {
                        $nama_gambar .= '.jpg';
                    }
            ?>

            <tr>
                <td><?php echo $no++; ?></td>

                <td>
                    <?php if (!empty($nama_gambar)) { ?>
                        <img
                            src="foto_produk/<?php echo htmlspecialchars($nama_gambar); ?>"
                            class="foto"
                            alt="Foto produk"
                        >
                    <?php } else { ?>
                        Tidak ada foto
                    <?php } ?>
                </td>

                <td>
                    <?php echo htmlspecialchars($produk['nama_produk']); ?>
                </td>

                <td>
                    <?php echo htmlspecialchars($produk['nama_kategori']); ?>
                </td>

                <td>
                    Rp<?php echo number_format($produk['harga'], 0, ',', '.'); ?>
                </td>

                <td>
                    <?php echo $produk['stok']; ?>
                </td>

                <td>
                    <span class="status <?php echo htmlspecialchars($produk['status_produk']); ?>">
                        <?php echo ucfirst($produk['status_produk']); ?>
                    </span>
                </td>

                <td>
                    <div class="aksi">

                        <a
                            href="edit_produk.php?id=<?php echo $produk['id_produk']; ?>"
                            class="edit">
                            Edit
                        </a>

                        <?php if ($produk['status_produk'] == 'aktif') { ?>

                            <a
                                href="hapus_produk.php?id=<?php echo $produk['id_produk']; ?>&aksi=nonaktif"
                                class="nonaktifkan"
                                onclick="return confirm('Yakin ingin menonaktifkan produk ini?')">
                                Nonaktifkan
                            </a>

                        <?php } else { ?>

                            <a
                                href="hapus_produk.php?id=<?php echo $produk['id_produk']; ?>&aksi=aktif"
                                class="nonaktifkan"
                                onclick="return confirm('Aktifkan kembali produk ini?')">
                                Aktifkan
                            </a>

                        <?php } ?>

                        <a
                            href="hapus_produk.php?id=<?php echo $produk['id_produk']; ?>&aksi=hapus"
                            class="hapus"
                            onclick="return confirm('Yakin ingin menghapus produk secara permanen?')">
                            Hapus
                        </a>

                    </div>
                </td>
            </tr>

            <?php
                }
            } else {
            ?>

            <tr>
                <td colspan="8" class="kosong">
                    Belum ada produk.
                </td>
            </tr>

            <?php } ?>

        </table>

    </div>

</div>

<footer>
    © 2026 KantinKu - Sistem Informasi Penjualan Kantin Sekolah
</footer>

</body>
</html>
