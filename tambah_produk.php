
<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit;
}

// Mengambil daftar kategori
$query_kategori = mysqli_query($koneksi, "SELECT * FROM kategori ORDER BY nama_kategori ASC");

if (!$query_kategori) {
    die("Gagal mengambil kategori: " . mysqli_error($koneksi));
}

$pesan = "";

if (isset($_POST['simpan'])) {

    $nama_produk = trim($_POST['nama_produk']);
    $id_kategori = (int) $_POST['id_kategori'];
    $harga = (int) $_POST['harga'];
    $stok = (int) $_POST['stok'];
    $status_produk = $_POST['status_produk'];

    $gambar = "";

    // Memeriksa foto
    if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] == 0) {

        $nama_file = $_FILES['gambar']['name'];
        $tmp_file = $_FILES['gambar']['tmp_name'];
        $ukuran = $_FILES['gambar']['size'];

        $ekstensi = strtolower(pathinfo($nama_file, PATHINFO_EXTENSION));

        $ekstensi_diizinkan = ['jpg', 'jpeg', 'png'];

        if (!in_array($ekstensi, $ekstensi_diizinkan)) {
            $pesan = "Format foto harus JPG, JPEG, atau PNG.";
        } elseif ($ukuran > 2 * 1024 * 1024) {
            $pesan = "Ukuran foto maksimal 2 MB.";
        } else {

            $folder = "foto_produk/";

            if (!is_dir($folder)) {
                mkdir($folder, 0777, true);
            }

            // Membuat nama foto unik
            $nama_baru = uniqid('produk_') . '.' . $ekstensi;

            if (move_uploaded_file($tmp_file, $folder . $nama_baru)) {
                $gambar = $nama_baru;
            } else {
                $pesan = "Foto gagal diunggah.";
            }
        }

    } else {
        $pesan = "Silakan pilih foto produk.";
    }

    if ($pesan == "") {

        $query = mysqli_prepare($koneksi, "
            INSERT INTO produk
            (id_kategori, nama_produk, harga, stok, gambar, status_produk)
            VALUES (?, ?, ?, ?, ?, ?)
        ");

        mysqli_stmt_bind_param(
            $query,
            "isiiss",
            $id_kategori,
            $nama_produk,
            $harga,
            $stok,
            $gambar,
            $status_produk
        );

        if (mysqli_stmt_execute($query)) {
            header("Location: kelola_produk.php");
            exit;
        } else {
            $pesan = "Produk gagal ditambahkan: " . mysqli_error($koneksi);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Produk - KantinKu</title>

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
            color: white;
            padding: 18px 7%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
        }

        header h2 {
            margin: 0;
        }

        .container {
            max-width: 650px;
            margin: 35px auto;
            padding: 0 20px;
        }

        .form-card {
            background: white;
            padding: 30px;
            border-radius: 16px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.04);
        }

        h1 {
            margin-top: 0;
        }

        label {
            display: block;
            margin: 17px 0 8px;
            font-weight: bold;
            font-size: 14px;
        }

        input, select {
            width: 100%;
            padding: 12px;
            border: 1px solid #D8E1D7;
            border-radius: 8px;
            font-size: 14px;
        }

        input:focus, select:focus {
            outline: none;
            border-color: #78947C;
        }

        .tombol {
            display: flex;
            gap: 10px;
            margin-top: 25px;
        }

        button {
            border: none;
            padding: 12px 18px;
            border-radius: 8px;
            font-size: 14px;
            cursor: pointer;
            text-decoration: none;
            text-align: center;
        }

        button {
            background: #78947C;
            color: white;
            flex: 1;
        }

        .pesan {
            background: #F5E5E1;
            color: #995B4D;
            padding: 12px;
            border-radius: 8px;
            font-size: 14px;
        }
    </style>
    <link rel="stylesheet" href="kembali.css">
</head>

<body>

<header>
    <h2>KantinKu</h2>
    <a href="kelola_produk.php" class="btn-kembali">← Kembali</a>
</header>

<div class="container">

    <div class="form-card">

        <h1>Tambah Produk</h1>
        <p>Masukkan informasi produk kantin.</p>

        <?php if ($pesan != "") { ?>
            <div class="pesan">
                <?php echo htmlspecialchars($pesan); ?>
            </div>
        <?php } ?>

        <form method="POST" enctype="multipart/form-data">

            <label>Nama Produk</label>
            <input type="text" name="nama_produk" required>

            <label>Kategori</label>
            <select name="id_kategori" required>
                <option value="">Pilih Kategori</option>

                <?php while ($kategori = mysqli_fetch_assoc($query_kategori)) { ?>
                    <option value="<?php echo $kategori['id_kategori']; ?>">
                        <?php echo htmlspecialchars($kategori['nama_kategori']); ?>
                    </option>
                <?php } ?>

            </select>

            <label>Harga</label>
            <input type="number" name="harga" min="1" required>

            <label>Stok</label>
            <input type="number" name="stok" min="0" required>

            <label>Foto Produk</label>
            <input type="file" name="gambar" accept=".jpg,.jpeg,.png" required>

            <label>Status Produk</label>
            <select name="status_produk" required>
                <option value="aktif">Aktif</option>
                <option value="nonaktif">Nonaktif</option>
            </select>

            <div class="tombol">
                <button type="submit" name="simpan">Simpan Produk</button>
            </div>

        </form>

    </div>

</div>

</body>
</html>
