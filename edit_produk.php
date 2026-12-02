
<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit;
}

$id_produk = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($id_produk <= 0) {
    die("ID produk tidak valid.");
}

// Mengambil data produk
$stmt = mysqli_prepare($koneksi, "SELECT * FROM produk WHERE id_produk = ?");
mysqli_stmt_bind_param($stmt, "i", $id_produk);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$produk = mysqli_fetch_assoc($result);

if (!$produk) {
    die("Produk tidak ditemukan.");
}

// Mengambil kategori
$kategori = mysqli_query($koneksi, "SELECT * FROM kategori ORDER BY nama_kategori ASC");

$pesan = "";

if (isset($_POST['update'])) {
    $nama_produk = trim($_POST['nama_produk']);
    $id_kategori = (int) $_POST['id_kategori'];
    $harga = (int) $_POST['harga'];
    $stok = (int) $_POST['stok'];
    $status_produk = $_POST['status_produk'];

    $gambar = $produk['gambar'];

    // Jika admin memilih foto baru
    if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] != 4) {
        $nama_file = $_FILES['gambar']['name'];
        $tmp_file = $_FILES['gambar']['tmp_name'];
        $ukuran = $_FILES['gambar']['size'];
        $ekstensi = strtolower(pathinfo($nama_file, PATHINFO_EXTENSION));

        if (!in_array($ekstensi, ['jpg', 'jpeg', 'png'])) {
            $pesan = "Format foto harus JPG, JPEG, atau PNG.";
        } elseif ($ukuran > 2 * 1024 * 1024) {
            $pesan = "Ukuran foto maksimal 2 MB.";
        } else {
            $gambar_baru = uniqid('produk_') . '.' . $ekstensi;

            if (move_uploaded_file($tmp_file, 'foto_produk/' . $gambar_baru)) {
                $gambar = $gambar_baru;
            } else {
                $pesan = "Gagal mengunggah foto.";
            }
        }
    }

    if ($pesan == "") {
        $stmt = mysqli_prepare($koneksi, "
            UPDATE produk
            SET nama_produk = ?, id_kategori = ?, harga = ?,
                stok = ?, gambar = ?, status_produk = ?
            WHERE id_produk = ?
        ");

        mysqli_stmt_bind_param(
            $stmt,
            "siiissi",
            $nama_produk,
            $id_kategori,
            $harga,
            $stok,
            $gambar,
            $status_produk,
            $id_produk
        );

        if (mysqli_stmt_execute($stmt)) {
            header("Location: kelola_produk.php");
            exit;
        } else {
            $pesan = "Gagal memperbarui produk.";
        }
    }
}

// Menampilkan foto lama
$foto_lama = $produk['gambar'];

if (!empty($foto_lama) && pathinfo($foto_lama, PATHINFO_EXTENSION) == '') {
    $foto_lama .= '.jpg';
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Produk - KantinKu</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f5f3eb;
            margin: 0;
            padding: 68px 20px 30px;
            color: #405447;
        }

        .container {
            max-width: 550px;
            margin: auto;
            background: white;
            padding: 68px 20px 30px;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.06);
        }

        h2 {
            margin-top: 0;
        }

        label {
            display: block;
            margin-top: 15px;
            margin-bottom: 7px;
            font-weight: bold;
        }

        input, select {
            width: 100%;
            padding: 11px;
            border: 1px solid #d8dfd5;
            border-radius: 8px;
        }

        img {
            width: 120px;
            height: 100px;
            object-fit: cover;
            border-radius: 8px;
            margin-top: 8px;
        }

        button {
            width: 100%;
            padding: 12px;
            margin-top: 22px;
            border: none;
            border-radius: 8px;
            background: #78917d;
            color: white;
            font-weight: bold;
            cursor: pointer;
        }

        .pesan {
            color: #b33a3a;
            margin-top: 12px;
        }
    </style>
    <link rel="stylesheet" href="kembali.css">
</head>

<body>

<a href="kelola_produk.php" class="btn-kembali pojok">← Kembali</a>

<div class="container">

    <h2>Edit Produk</h2>
    <p>Ubah informasi produk KantinKu.</p>

    <?php if ($pesan != ""): ?>
        <p class="pesan"><?php echo htmlspecialchars($pesan); ?></p>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">

        <label>Nama Produk</label>
        <input type="text" name="nama_produk"
            value="<?php echo htmlspecialchars($produk['nama_produk']); ?>"
            required>

        <label>Kategori</label>
        <select name="id_kategori" required>
            <?php while ($kat = mysqli_fetch_assoc($kategori)): ?>
                <option value="<?php echo $kat['id_kategori']; ?>"
                    <?php echo ($produk['id_kategori'] == $kat['id_kategori']) ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($kat['nama_kategori']); ?>
                </option>
            <?php endwhile; ?>
        </select>

        <label>Harga</label>
        <input type="number" name="harga"
            value="<?php echo $produk['harga']; ?>" min="0" required>

        <label>Stok</label>
        <input type="number" name="stok"
            value="<?php echo $produk['stok']; ?>" min="0" required>

        <label>Foto Saat Ini</label>
        <?php if (!empty($foto_lama)): ?>
            <img src="foto_produk/<?php echo htmlspecialchars($foto_lama); ?>" alt="Foto produk">
        <?php else: ?>
            <p>Belum ada foto.</p>
        <?php endif; ?>

        <label>Ganti Foto (Opsional)</label>
        <input type="file" name="gambar" accept=".jpg,.jpeg,.png">

        <label>Status Produk</label>
        <select name="status_produk" required>
            <option value="aktif" <?php echo ($produk['status_produk'] == 'aktif') ? 'selected' : ''; ?>>
                Aktif
            </option>
            <option value="nonaktif" <?php echo ($produk['status_produk'] == 'nonaktif') ? 'selected' : ''; ?>>
                Nonaktif
            </option>
        </select>

        <button type="submit" name="update">Simpan Perubahan</button>

    </form>


</div>

</body>
</html>
