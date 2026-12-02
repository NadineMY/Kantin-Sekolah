<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit;
}

// ---------- Filter tanggal (default: 1 bulan berjalan s.d. hari ini) ----------
function tanggal_valid($t) {
    $d = DateTime::createFromFormat('Y-m-d', $t);
    return $d && $d->format('Y-m-d') === $t;
}

$dari   = $_GET['dari']   ?? date('Y-m-01');
$sampai = $_GET['sampai'] ?? date('Y-m-d');

if (!tanggal_valid($dari))   $dari   = date('Y-m-01');
if (!tanggal_valid($sampai)) $sampai = date('Y-m-d');
if ($dari > $sampai) { $tmp = $dari; $dari = $sampai; $sampai = $tmp; }

// Rentang waktu: dari 00:00:00 sampai akhir hari "sampai"
$awal  = $dari . ' 00:00:00';
$akhir = $sampai . ' 23:59:59';

// Hanya pesanan yang pembayarannya berhasil dihitung sebagai penjualan
// (sama dengan cara admin.php menghitung pendapatan)
$syarat = "
    FROM transaksi t
    JOIN pembayaran p ON p.id_transaksi = t.id_transaksi
    WHERE p.status_pembayaran = 'berhasil'
    AND t.tanggal_transaksi BETWEEN ? AND ?
";

function ambil_semua($koneksi, $sql, $awal, $akhir) {
    $stmt = mysqli_prepare($koneksi, $sql);
    mysqli_stmt_bind_param($stmt, "ss", $awal, $akhir);
    mysqli_stmt_execute($stmt);
    $hasil = mysqli_stmt_get_result($stmt);
    return mysqli_fetch_all($hasil, MYSQLI_ASSOC);
}

// 1. Ringkasan
$ringkasan = ambil_semua($koneksi, "
    SELECT COUNT(*) AS jumlah_pesanan,
           COALESCE(SUM(t.total_harga), 0) AS total_pendapatan
    $syarat
", $awal, $akhir)[0];

$item = ambil_semua($koneksi, "
    SELECT COALESCE(SUM(d.jumlah), 0) AS total_item
    FROM detail_transaksi d
    JOIN transaksi t ON t.id_transaksi = d.id_transaksi
    JOIN pembayaran p ON p.id_transaksi = t.id_transaksi
    WHERE p.status_pembayaran = 'berhasil'
    AND t.tanggal_transaksi BETWEEN ? AND ?
", $awal, $akhir)[0];

$rata_rata = $ringkasan['jumlah_pesanan'] > 0
    ? round($ringkasan['total_pendapatan'] / $ringkasan['jumlah_pesanan'])
    : 0;

// 2. Penjualan per hari
$per_hari = ambil_semua($koneksi, "
    SELECT DATE(t.tanggal_transaksi) AS hari,
           COUNT(*) AS jumlah_pesanan,
           SUM(t.total_harga) AS pendapatan
    $syarat
    GROUP BY DATE(t.tanggal_transaksi)
    ORDER BY hari DESC
", $awal, $akhir);

// 3. Produk terlaris
$terlaris = ambil_semua($koneksi, "
    SELECT pr.nama_produk,
           SUM(d.jumlah) AS terjual,
           SUM(d.subtotal) AS pendapatan
    FROM detail_transaksi d
    JOIN transaksi t ON t.id_transaksi = d.id_transaksi
    JOIN pembayaran p ON p.id_transaksi = t.id_transaksi
    JOIN produk pr ON pr.id_produk = d.id_produk
    WHERE p.status_pembayaran = 'berhasil'
    AND t.tanggal_transaksi BETWEEN ? AND ?
    GROUP BY pr.id_produk, pr.nama_produk
    ORDER BY terjual DESC, pendapatan DESC
    LIMIT 10
", $awal, $akhir);

// 4. Per metode pembayaran
$per_metode = ambil_semua($koneksi, "
    SELECT p.metode,
           COUNT(*) AS jumlah_pesanan,
           SUM(t.total_harga) AS pendapatan
    $syarat
    GROUP BY p.metode
    ORDER BY pendapatan DESC
", $awal, $akhir);

function rp($angka) {
    return 'Rp' . number_format((int) $angka, 0, ',', '.');
}

$maks_terjual = 0;
foreach ($terlaris as $r) {
    $maks_terjual = max($maks_terjual, (int) $r['terjual']);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Penjualan - KantinKu</title>

    <style>
        * { box-sizing: border-box; font-family: Arial, sans-serif; }

        body {
            margin: 0;
            background: #F7F5EF;
            color: #355B49;
        }

        header {
            background: #78947C;
            color: white;
            padding: 18px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        header h2 { margin: 0; }

        .container {
            max-width: 1050px;
            margin: 0 auto;
            padding: 30px 20px 50px;
        }

        h1 { margin: 0 0 6px; font-size: 26px; }
        .sub { margin: 0 0 24px; color: #829184; font-size: 14px; }

        .filter {
            background: white;
            border-radius: 14px;
            padding: 18px 20px;
            box-shadow: 0 3px 16px rgba(0,0,0,0.05);
            display: flex;
            flex-wrap: wrap;
            gap: 14px;
            align-items: flex-end;
            margin-bottom: 24px;
        }

        .filter label {
            display: block;
            font-size: 13px;
            font-weight: bold;
            margin-bottom: 6px;
        }

        .filter input[type=date] {
            padding: 10px 12px;
            border: 1px solid #DDE5DC;
            border-radius: 9px;
            font-size: 14px;
            color: #355B49;
        }

        .btn {
            padding: 11px 20px;
            border: none;
            border-radius: 9px;
            background: #78947C;
            color: white;
            font-weight: bold;
            font-size: 14px;
            cursor: pointer;
            text-decoration: none;
        }
        .btn:hover { background: #5F7D65; }
        .btn.abu { background: #DDE5DC; color: #355B49; }
        .btn.abu:hover { background: #cdd8cc; }

        .kartu-ringkas {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 16px;
            margin-bottom: 26px;
        }

        .kartu {
            background: white;
            border-radius: 14px;
            padding: 20px;
            box-shadow: 0 3px 16px rgba(0,0,0,0.05);
        }

        .kartu p { margin: 0 0 8px; font-size: 13px; color: #829184; }
        .kartu h3 { margin: 0; font-size: 24px; }
        .kartu.utama { background: #78947C; color: white; }
        .kartu.utama p { color: #E9F0E8; }

        .grid-2 {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(380px, 1fr));
            gap: 20px;
        }

        .panel {
            background: white;
            border-radius: 14px;
            padding: 22px;
            box-shadow: 0 3px 16px rgba(0,0,0,0.05);
            margin-bottom: 20px;
            overflow-x: auto;
        }

        .panel h2 { margin: 0 0 16px; font-size: 18px; }

        table { width: 100%; border-collapse: collapse; font-size: 14px; }

        th {
            text-align: left;
            color: #829184;
            font-size: 12px;
            text-transform: uppercase;
            padding: 8px 10px;
            border-bottom: 2px solid #EEF2EC;
        }

        td { padding: 11px 10px; border-bottom: 1px solid #EEF2EC; }
        td.angka, th.angka { text-align: right; }

        .batang {
            height: 8px;
            background: #EEF2EC;
            border-radius: 6px;
            margin-top: 6px;
            overflow: hidden;
        }
        .batang span {
            display: block;
            height: 100%;
            background: #78947C;
            border-radius: 6px;
        }

        .kosong {
            text-align: center;
            color: #829184;
            padding: 22px 0;
            font-size: 14px;
        }

        @media print {
            header, .filter, .tombol-cetak { display: none; }
            body { background: white; }
            .panel, .kartu { box-shadow: none; border: 1px solid #ddd; }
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

    <h1>Laporan Penjualan</h1>
    <p class="sub">
        Periode <?php echo date('d/m/Y', strtotime($dari)); ?>
        s.d. <?php echo date('d/m/Y', strtotime($sampai)); ?>
        — hanya pesanan dengan pembayaran berhasil.
    </p>

    <form method="GET" class="filter">
        <div>
            <label for="dari">Dari tanggal</label>
            <input type="date" id="dari" name="dari"
                   value="<?php echo htmlspecialchars($dari); ?>" required>
        </div>
        <div>
            <label for="sampai">Sampai tanggal</label>
            <input type="date" id="sampai" name="sampai"
                   value="<?php echo htmlspecialchars($sampai); ?>" required>
        </div>
        <button type="submit" class="btn">Tampilkan</button>
        <a href="laporan_penjualan.php" class="btn abu">Bulan Ini</a>
        <button type="button" class="btn abu tombol-cetak"
                onclick="window.print()">Cetak</button>
    </form>

    <div class="kartu-ringkas">
        <div class="kartu utama">
            <p>Total Pendapatan</p>
            <h3><?php echo rp($ringkasan['total_pendapatan']); ?></h3>
        </div>
        <div class="kartu">
            <p>Jumlah Pesanan</p>
            <h3><?php echo (int) $ringkasan['jumlah_pesanan']; ?></h3>
        </div>
        <div class="kartu">
            <p>Item Terjual</p>
            <h3><?php echo (int) $item['total_item']; ?></h3>
        </div>
        <div class="kartu">
            <p>Rata-rata per Pesanan</p>
            <h3><?php echo rp($rata_rata); ?></h3>
        </div>
    </div>

    <div class="grid-2">

        <div class="panel">
            <h2>Produk Terlaris</h2>
            <?php if (empty($terlaris)) { ?>
                <div class="kosong">Belum ada penjualan pada periode ini.</div>
            <?php } else { ?>
                <table>
                    <tr>
                        <th>Produk</th>
                        <th class="angka">Terjual</th>
                        <th class="angka">Pendapatan</th>
                    </tr>
                    <?php foreach ($terlaris as $r) {
                        $lebar = $maks_terjual > 0
                            ? round($r['terjual'] / $maks_terjual * 100) : 0; ?>
                        <tr>
                            <td>
                                <?php echo htmlspecialchars($r['nama_produk']); ?>
                                <div class="batang"><span style="width:<?php echo $lebar; ?>%"></span></div>
                            </td>
                            <td class="angka"><?php echo (int) $r['terjual']; ?></td>
                            <td class="angka"><?php echo rp($r['pendapatan']); ?></td>
                        </tr>
                    <?php } ?>
                </table>
            <?php } ?>
        </div>

        <div class="panel">
            <h2>Metode Pembayaran</h2>
            <?php if (empty($per_metode)) { ?>
                <div class="kosong">Belum ada data.</div>
            <?php } else { ?>
                <table>
                    <tr>
                        <th>Metode</th>
                        <th class="angka">Pesanan</th>
                        <th class="angka">Pendapatan</th>
                    </tr>
                    <?php foreach ($per_metode as $r) { ?>
                        <tr>
                            <td><?php echo htmlspecialchars($r['metode']); ?></td>
                            <td class="angka"><?php echo (int) $r['jumlah_pesanan']; ?></td>
                            <td class="angka"><?php echo rp($r['pendapatan']); ?></td>
                        </tr>
                    <?php } ?>
                </table>
            <?php } ?>
        </div>

    </div>

    <div class="panel">
        <h2>Penjualan per Hari</h2>
        <?php if (empty($per_hari)) { ?>
            <div class="kosong">Belum ada penjualan pada periode ini.</div>
        <?php } else { ?>
            <table>
                <tr>
                    <th>Tanggal</th>
                    <th class="angka">Pesanan</th>
                    <th class="angka">Pendapatan</th>
                </tr>
                <?php foreach ($per_hari as $r) { ?>
                    <tr>
                        <td><?php echo date('d/m/Y', strtotime($r['hari'])); ?></td>
                        <td class="angka"><?php echo (int) $r['jumlah_pesanan']; ?></td>
                        <td class="angka"><?php echo rp($r['pendapatan']); ?></td>
                    </tr>
                <?php } ?>
            </table>
        <?php } ?>
    </div>

</div>

</body>
</html>