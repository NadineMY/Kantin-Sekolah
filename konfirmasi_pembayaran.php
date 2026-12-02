
<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit;
}

// Memproses konfirmasi pembayaran
if (isset($_POST['konfirmasi'])) {

    $id_pembayaran = (int) $_POST['id_pembayaran'];
    $status = $_POST['status'];

    if (in_array($status, ['berhasil', 'ditolak'])) {

        mysqli_begin_transaction($koneksi);

        try {

            // Mengambil data pembayaran dan transaksi
            $cek = mysqli_prepare($koneksi, "
                SELECT
                    p.id_transaksi,
                    t.stok_dikurangi
                FROM pembayaran p
                JOIN transaksi t
                    ON p.id_transaksi = t.id_transaksi
                WHERE p.id_pembayaran = ?
                AND p.status_pembayaran = 'menunggu'
                FOR UPDATE
            ");

            mysqli_stmt_bind_param($cek, "i", $id_pembayaran);
            mysqli_stmt_execute($cek);

            $hasil = mysqli_stmt_get_result($cek);
            $data = mysqli_fetch_assoc($hasil);

            if (!$data) {
                throw new Exception("Pembayaran sudah diproses atau tidak ditemukan.");
            }

            $id_transaksi = (int) $data['id_transaksi'];
            $stok_dikurangi = (int) $data['stok_dikurangi'];

            // Mengubah status pembayaran
            $update_bayar = mysqli_prepare($koneksi, "
                UPDATE pembayaran
                SET status_pembayaran = ?
                WHERE id_pembayaran = ?
                AND status_pembayaran = 'menunggu'
            ");

            mysqli_stmt_bind_param(
                $update_bayar,
                "si",
                $status,
                $id_pembayaran
            );

            if (!mysqli_stmt_execute($update_bayar) ||
                mysqli_stmt_affected_rows($update_bayar) != 1) {
                throw new Exception("Gagal mengubah pembayaran.");
            }

            // Jika pembayaran ditolak, kembalikan stok
            if ($status == 'ditolak' && $stok_dikurangi == 1) {

                $detail = mysqli_prepare($koneksi, "
                    SELECT id_produk, jumlah
                    FROM detail_transaksi
                    WHERE id_transaksi = ?
                ");

                mysqli_stmt_bind_param($detail, "i", $id_transaksi);
                mysqli_stmt_execute($detail);

                $hasil_detail = mysqli_stmt_get_result($detail);

                $kembalikan = mysqli_prepare($koneksi, "
                    UPDATE produk
                    SET stok = stok + ?
                    WHERE id_produk = ?
                ");

                while ($item = mysqli_fetch_assoc($hasil_detail)) {

                    $jumlah = (int) $item['jumlah'];
                    $id_produk = (int) $item['id_produk'];

                    mysqli_stmt_bind_param(
                        $kembalikan,
                        "ii",
                        $jumlah,
                        $id_produk
                    );

                    if (!mysqli_stmt_execute($kembalikan)) {
                        throw new Exception("Gagal mengembalikan stok.");
                    }
                }

                // Menandai bahwa stok sudah dikembalikan
                $update_stok = mysqli_prepare($koneksi, "
                    UPDATE transaksi
                    SET stok_dikurangi = 0
                    WHERE id_transaksi = ?
                ");

                mysqli_stmt_bind_param(
                    $update_stok,
                    "i",
                    $id_transaksi
                );

                if (!mysqli_stmt_execute($update_stok)) {
                    throw new Exception("Gagal memperbarui status stok.");
                }
            }

            // Mengubah status pesanan
            $status_pesanan = ($status == 'berhasil')
                ? 'diproses'
                : 'dibatalkan';

            $update_pesanan = mysqli_prepare($koneksi, "
                UPDATE transaksi
                SET status_pesanan = ?
                WHERE id_transaksi = ?
            ");

            mysqli_stmt_bind_param(
                $update_pesanan,
                "si",
                $status_pesanan,
                $id_transaksi
            );

            if (!mysqli_stmt_execute($update_pesanan)) {
                throw new Exception("Gagal mengubah status pesanan.");
            }

            mysqli_commit($koneksi);

        } catch (Exception $e) {

            mysqli_rollback($koneksi);

            die("Konfirmasi gagal: " .
                htmlspecialchars($e->getMessage()));
        }
    }

    header("Location: konfirmasi_pembayaran.php");
    exit;
}

// Mengambil data pembayaran
$query = mysqli_query($koneksi, "
    SELECT pembayaran.*, transaksi.total_harga,
           transaksi.tanggal_transaksi, users.nama
    FROM pembayaran
    JOIN transaksi ON pembayaran.id_transaksi = transaksi.id_transaksi
    JOIN users ON transaksi.id_user = users.id_user
    ORDER BY pembayaran.id_pembayaran DESC
");
?>


<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Konfirmasi Pembayaran</title>

<style>
* {
    box-sizing: border-box;
    font-family: Arial, sans-serif;
}

body {
    margin: 0;
    padding: 68px 20px 30px;
    background: #F7F5EF;
    color: #355B49;
}

.container {
    max-width: 1200px;
    margin: auto;
}

h2 {
    margin-bottom: 8px;
}

.deskripsi {
    color: #78877A;
    margin-bottom: 25px;
}

.tabel {
    background: white;
    padding: 20px;
    border-radius: 15px;
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 950px;
}

th, td {
    padding: 14px;
    text-align: left;
    border-bottom: 1px solid #E8EDE6;
    font-size: 14px;
}

th {
    background: #E3EBE1;
}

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

.bukti {
    border: none;
    background: none;
    color: #5F7D65;
    font-weight: bold;
    cursor: pointer;
    font-size: 14px;
}

.aksi {
    display: flex;
    gap: 7px;
}

.aksi button {
    border: none;
    padding: 8px 12px;
    border-radius: 7px;
    color: white;
    cursor: pointer;
    font-size: 12px;
}

.terima {
    background: #78947C;
}

.tolak {
    background: #C66B64;
}




.kosong {
    text-align: center;
    padding: 68px 20px 30px;
    color: #78877A;
}

.modal-bukti {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,0.85);
    justify-content: center;
    align-items: center;
    padding: 50px 20px;
    z-index: 999;
}

.modal-bukti img {
    max-width: 90%;
    max-height: 85vh;
    object-fit: contain;
}

.tutup-bukti {
    position: absolute;
    top: 20px;
    right: 25px;
    background: white;
    color: #355B49;
    border: none;
    border-radius: 50%;
    width: 42px;
    height: 42px;
    font-size: 28px;
    cursor: pointer;
}
</style>
<link rel="stylesheet" href="kembali.css">
</head>

<body>

<a href="admin.php" class="btn-kembali pojok">← Kembali</a>

<div class="container">

<h2>Konfirmasi Pembayaran</h2>

<p class="deskripsi">
    Periksa bukti pembayaran dan tentukan status pembayaran siswa.
</p>

<div class="tabel">

<table>
<tr>
    <th>No. Pesanan</th>
    <th>Nama Siswa</th>
    <th>Metode</th>
    <th>Total</th>
    <th>Bukti</th>
    <th>Status</th>
    <th>Aksi</th>
</tr>

<?php if (mysqli_num_rows($query) > 0) { ?>

<?php while ($data = mysqli_fetch_assoc($query)) { ?>

<tr>

<td>#<?php echo $data['id_transaksi']; ?></td>

<td>
<?php echo htmlspecialchars($data['nama']); ?>
</td>

<td>
<?php echo htmlspecialchars($data['metode']); ?>
</td>

<td>
Rp<?php echo number_format($data['total_harga'], 0, ',', '.'); ?>
</td>

<td>
<?php if (!empty($data['bukti_pembayaran'])) { ?>

<button type="button" class="bukti"
onclick="bukaBukti(<?php echo htmlspecialchars(json_encode('bukti_pembayaran/' . $data['bukti_pembayaran']), ENT_QUOTES); ?>)">
Lihat Bukti
</button>

<?php } else { ?>
-
<?php } ?>
</td>

<td class="status <?php echo htmlspecialchars($data['status_pembayaran']); ?>">
<?php echo htmlspecialchars($data['status_pembayaran']); ?>
</td>

<td>

<?php if ($data['status_pembayaran'] == 'menunggu') { ?>

<div class="aksi">

<form method="POST" onsubmit="return confirm('Terima pembayaran ini?')">
    <input type="hidden" name="id_pembayaran"
           value="<?php echo $data['id_pembayaran']; ?>">
    <input type="hidden" name="status" value="berhasil">
    <button type="submit" name="konfirmasi" class="terima">
        Terima
    </button>
</form>

<form method="POST" onsubmit="return confirm('Tolak pembayaran ini?')">
    <input type="hidden" name="id_pembayaran"
           value="<?php echo $data['id_pembayaran']; ?>">
    <input type="hidden" name="status" value="ditolak">
    <button type="submit" name="konfirmasi" class="tolak">
        Tolak
    </button>
</form>

</div>

<?php } else { ?>

Sudah dikonfirmasi

<?php } ?>

</td>

</tr>

<?php } ?>

<?php } else { ?>

<tr>
<td colspan="7" class="kosong">Belum ada pembayaran.</td>
</tr>

<?php } ?>

</table>

</div>
</div>

<div class="modal-bukti" id="modalBukti">
    <button class="tutup-bukti" onclick="tutupBukti()">×</button>
    <img id="gambarBukti" src="" alt="Bukti Pembayaran">
</div>

<script>
function bukaBukti(gambar) {
    document.getElementById('gambarBukti').src = gambar;
    document.getElementById('modalBukti').style.display = 'flex';
}

function tutupBukti() {
    document.getElementById('modalBukti').style.display = 'none';
    document.getElementById('gambarBukti').src = '';
}
</script>

</body>
</html>
