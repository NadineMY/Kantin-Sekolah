
<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'siswa') {
    header("Location: login.php");
    exit;
}

if (!isset($_POST['buat_pesanan'])) {
    header("Location: keranjang.php");
    exit;
}

$keranjang = $_SESSION['keranjang'] ?? [];
$id_user = (int) $_SESSION['id_user'];

if (empty($keranjang)) {
    header("Location: keranjang.php");
    exit;
}

mysqli_begin_transaction($koneksi);

try {
    $total = 0;
    $daftar_produk = [];

    // Memeriksa produk dan stok
    foreach ($keranjang as $id_produk => $jumlah) {

        $id_produk = (int) $id_produk;
        $jumlah = (int) $jumlah;

        if ($id_produk < 1 || $jumlah < 1) {
            throw new Exception("Data keranjang tidak valid.");
        }

        $query = mysqli_query($koneksi, "
            SELECT *
            FROM produk
            WHERE id_produk = $id_produk
            AND status_produk = 'aktif'
            FOR UPDATE
        ");

        $produk = mysqli_fetch_assoc($query);

        if (!$produk || $produk['stok'] < $jumlah) {
            throw new Exception(
                "Stok produk " .
                ($produk['nama_produk'] ?? '') .
                " tidak mencukupi."
            );
        }

        $subtotal = $produk['harga'] * $jumlah;
        $total += $subtotal;

        $daftar_produk[] = [
            'id_produk' => $id_produk,
            'jumlah' => $jumlah,
            'harga' => $produk['harga'],
            'subtotal' => $subtotal
        ];
    }

    // Membuat transaksi
    $tanggal = date('Y-m-d H:i:s');

    $query_transaksi = mysqli_prepare($koneksi, "
        INSERT INTO transaksi
        (id_user, tanggal_transaksi, total_harga, status_pesanan)
        VALUES (?, ?, ?, 'menunggu')
    ");

    mysqli_stmt_bind_param(
        $query_transaksi,
        "isi",
        $id_user,
        $tanggal,
        $total
    );

    if (!mysqli_stmt_execute($query_transaksi)) {
        throw new Exception("Gagal menyimpan transaksi.");
    }

    $id_transaksi = mysqli_insert_id($koneksi);

    // Menyimpan detail pesanan dan mengurangi stok
    $query_detail = mysqli_prepare($koneksi, "
        INSERT INTO detail_transaksi
        (id_transaksi, id_produk, jumlah, harga_satuan, subtotal)
        VALUES (?, ?, ?, ?, ?)
    ");

    $kurangi_stok = mysqli_prepare($koneksi, "
        UPDATE produk
        SET stok = stok - ?
        WHERE id_produk = ?
        AND stok >= ?
        AND status_produk = 'aktif'
    ");

    foreach ($daftar_produk as $item) {

        mysqli_stmt_bind_param(
            $query_detail,
            "iiiii",
            $id_transaksi,
            $item['id_produk'],
            $item['jumlah'],
            $item['harga'],
            $item['subtotal']
        );

        if (!mysqli_stmt_execute($query_detail)) {
            throw new Exception("Gagal menyimpan detail pesanan.");
        }

        mysqli_stmt_bind_param(
            $kurangi_stok,
            "iii",
            $item['jumlah'],
            $item['id_produk'],
            $item['jumlah']
        );

        if (!mysqli_stmt_execute($kurangi_stok) ||
            mysqli_stmt_affected_rows($kurangi_stok) != 1) {
            throw new Exception("Gagal mengurangi stok produk.");
        }
    }

    // Menandai bahwa stok sudah dikurangi
    $update_flag = mysqli_prepare($koneksi, "
        UPDATE transaksi
        SET stok_dikurangi = 1
        WHERE id_transaksi = ?
    ");

    mysqli_stmt_bind_param($update_flag, "i", $id_transaksi);

    if (!mysqli_stmt_execute($update_flag)) {
        throw new Exception("Gagal menyimpan status stok.");
    }

    mysqli_commit($koneksi);

    $_SESSION['keranjang'] = [];
    $_SESSION['id_transaksi'] = $id_transaksi;

    header("Location: pembayaran.php");
    exit;

} catch (Exception $e) {

    mysqli_rollback($koneksi);

    echo "Pesanan gagal: " .
         htmlspecialchars($e->getMessage());
}
?>
