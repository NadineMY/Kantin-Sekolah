
<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit;
}

$id_produk = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$aksi = $_GET['aksi'] ?? '';

if ($id_produk <= 0) {
    header("Location: kelola_produk.php");
    exit;
}

// Memastikan produk tersedia
$stmt = mysqli_prepare($koneksi, "
    SELECT id_produk FROM produk WHERE id_produk = ?
");

mysqli_stmt_bind_param($stmt, "i", $id_produk);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($result) == 0) {
    header("Location: kelola_produk.php");
    exit;
}

// PILIHAN 1: NONAKTIFKAN PRODUK
if ($aksi == 'nonaktif') {

    $stmt = mysqli_prepare($koneksi, "
        UPDATE produk
        SET status_produk = 'nonaktif'
        WHERE id_produk = ?
    ");

    mysqli_stmt_bind_param($stmt, "i", $id_produk);

    if (mysqli_stmt_execute($stmt)) {
        echo "<script>
            alert('Produk berhasil dinonaktifkan. Data produk tetap tersimpan.');
            window.location='kelola_produk.php';
        </script>";
    } else {
        echo "<script>
            alert('Produk gagal dinonaktifkan.');
            window.location='kelola_produk.php';
        </script>";
    }

    exit;
}

// PILIHAN 2: AKTIFKAN KEMBALI PRODUK
elseif ($aksi == 'aktif') {

    $stmt = mysqli_prepare($koneksi, "
        UPDATE produk
        SET status_produk = 'aktif'
        WHERE id_produk = ?
    ");

    mysqli_stmt_bind_param($stmt, "i", $id_produk);

    if (mysqli_stmt_execute($stmt)) {
        echo "<script>
            alert('Produk berhasil diaktifkan kembali.');
            window.location='kelola_produk.php';
        </script>";
    } else {
        echo "<script>
            alert('Produk gagal diaktifkan.');
            window.location='kelola_produk.php';
        </script>";
    }

    exit;
}

// PILIHAN 3: HAPUS PERMANEN
elseif ($aksi == 'hapus') {

    // Mengecek apakah produk pernah digunakan dalam transaksi
    $stmt = mysqli_prepare($koneksi, "
        SELECT COUNT(*) AS jumlah
        FROM detail_transaksi
        WHERE id_produk = ?
    ");

    mysqli_stmt_bind_param($stmt, "i", $id_produk);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $data = mysqli_fetch_assoc($result);

    if ($data['jumlah'] > 0) {

        echo "<script>
            alert('Produk tidak bisa dihapus karena sudah memiliki riwayat transaksi. Silakan nonaktifkan produk.');
            window.location='kelola_produk.php';
        </script>";

        exit;
    }

    // Menghapus produk jika belum pernah dipesan
    $stmt = mysqli_prepare($koneksi, "
        DELETE FROM produk
        WHERE id_produk = ?
    ");

    mysqli_stmt_bind_param($stmt, "i", $id_produk);

    if (mysqli_stmt_execute($stmt)) {
        echo "<script>
            alert('Produk berhasil dihapus permanen.');
            window.location='kelola_produk.php';
        </script>";
    } else {
        echo "<script>
            alert('Produk gagal dihapus.');
            window.location='kelola_produk.php';
        </script>";
    }

    exit;
}

// Jika pilihan tidak dikenali
else {
    header("Location: kelola_produk.php");
    exit;
}
?>
