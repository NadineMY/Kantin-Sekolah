
<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'siswa') {
    header("Location: login.php");
    exit;
}

// Memproses tombol tambah dan kurang tanpa reload halaman
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['ubah_jumlah'])) {

    header('Content-Type: application/json');

    $id_produk = (int) ($_POST['id_produk'] ?? 0);
    $aksi = $_POST['aksi'] ?? '';

    if (!isset($_SESSION['keranjang'][$id_produk])) {
        echo json_encode(['berhasil' => false, 'pesan' => 'Produk tidak ditemukan di keranjang.']);
        exit;
    }

    $stmt = mysqli_prepare($koneksi,
        "SELECT stok, harga, status_produk FROM produk WHERE id_produk = ?"
    );

    mysqli_stmt_bind_param($stmt, "i", $id_produk);
    mysqli_stmt_execute($stmt);

    $hasil = mysqli_stmt_get_result($stmt);
    $produk = mysqli_fetch_assoc($hasil);

    if (!$produk || $produk['status_produk'] != 'aktif') {
        echo json_encode(['berhasil' => false, 'pesan' => 'Produk sudah tidak tersedia.']);
        exit;
    }

    $jumlah = (int) $_SESSION['keranjang'][$id_produk];

    if ($aksi == 'tambah') {

        if ($jumlah >= $produk['stok']) {
            echo json_encode([
                'berhasil' => false,
                'pesan' => 'Jumlah sudah mencapai batas stok.'
            ]);
            exit;
        }

        $jumlah++;

    } elseif ($aksi == 'kurang') {

        if ($jumlah > 1) {
            $jumlah--;
        }

    } else {
        echo json_encode(['berhasil' => false, 'pesan' => 'Aksi tidak valid.']);
        exit;
    }

    $_SESSION['keranjang'][$id_produk] = $jumlah;

    // Menghitung ulang total semua produk
    $total = 0;

    foreach ($_SESSION['keranjang'] as $id => $qty) {
        $id = (int) $id;

        $cek = mysqli_query($koneksi,
            "SELECT harga FROM produk WHERE id_produk = $id"
        );

        $data = mysqli_fetch_assoc($cek);

        if ($data) {
            $total += $data['harga'] * (int) $qty;
        }
    }

    echo json_encode([
        'berhasil' => true,
        'jumlah' => $jumlah,
        'subtotal' => $produk['harga'] * $jumlah,
        'total' => $total,
        'stok' => (int) $produk['stok']
    ]);

    exit;
}

$keranjang = $_SESSION['keranjang'] ?? [];
$total = 0;
$ada_produk = false;
$bisa_checkout = true;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Keranjang KantinKu</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #F7F5EF;
            color: #35483A;
        }

        .header {
            background: #355B49;
            color: white;
            padding: 22px 6%;
        }

        .header h2 {
            margin: 0;
        }

        .container {
            max-width: 1000px;
            margin: auto;
            padding: 35px 6%;
        }

        .judul {
            color: #355B49;
            margin-bottom: 25px;
        }

        .produk {
            display: flex;
            align-items: center;
            gap: 18px;
            background: white;
            padding: 18px;
            border-radius: 15px;
            margin-bottom: 15px;
        }

        .produk img {
            width: 100px;
            height: 100px;
            object-fit: cover;
            border-radius: 12px;
        }

        .info {
            flex: 1;
        }

        .info h3 {
            margin: 0 0 8px;
            color: #355B49;
        }

        .harga {
            color: #78947C;
            font-weight: bold;
        }

        .kontrol-jumlah {
            display: flex;
            align-items: center;
            gap: 12px;
            margin: 12px 0;
        }

        .kontrol-jumlah button {
            width: 32px;
            height: 32px;
            border: none;
            border-radius: 7px;
            background: #E3EBE1;
            color: #355B49;
            font-size: 20px;
            font-weight: bold;
            cursor: pointer;
        }

        .kontrol-jumlah button:hover {
            background: #78947C;
            color: white;
        }

        .kontrol-jumlah button:disabled {
            opacity: 0.4;
            cursor: not-allowed;
        }

        .angka-jumlah {
            min-width: 20px;
            text-align: center;
            font-weight: bold;
        }

        .hapus {
            background: #F5E5E1;
            color: #A65348;
            border: none;
            padding: 9px 15px;
            border-radius: 8px;
            cursor: pointer;
        }

        .peringatan {
            color: #A65348;
            font-size: 14px;
        }

        .ringkasan {
            background: white;
            padding: 22px;
            border-radius: 15px;
            margin-top: 25px;
        }

        .total {
            display: flex;
            justify-content: space-between;
            font-size: 19px;
            font-weight: bold;
            color: #355B49;
        }

        .tombol {
            display: inline-block;
            padding: 12px 20px;
            border-radius: 9px;
            text-decoration: none;
            margin-top: 15px;
            text-align: center;
        }

        .checkout {
            background: #78947C;
            color: white;
        }

        .kosong {
            background: white;
            padding: 35px;
            text-align: center;
            border-radius: 15px;
        }

        @media (max-width: 550px) {
            .produk {
                flex-wrap: wrap;
            }

            .produk img {
                width: 80px;
                height: 80px;
            }

            .tombol {
                display: block;
                margin: 12px 0 0;
            }
        }
    </style>
    <link rel="stylesheet" href="kembali.css">
</head>

<body>

<div class="header">
    <h2>KantinKu.</h2>
    <p>Keranjang Belanja</p>
    <a href="siswa.php" class="btn-kembali">← Kembali</a>
</div>

<div class="container">

    <h2 class="judul">Keranjang Saya</h2>

    <?php if (empty($keranjang)) { ?>

        <div class="kosong">
            <h3>Keranjang masih kosong</h3>
            <p>Yuk, pilih makanan dan minuman favoritmu!</p>

            <a href="siswa.php" class="tombol checkout">
                Mulai Belanja
            </a>
        </div>

    <?php } else { ?>

        <?php foreach ($keranjang as $id_produk => $jumlah) {

            $id_produk = (int) $id_produk;
            $jumlah = (int) $jumlah;

            $query = mysqli_query($koneksi,
                "SELECT * FROM produk WHERE id_produk = $id_produk"
            );

            $produk = mysqli_fetch_assoc($query);

            if (!$produk) {
                $bisa_checkout = false;
                continue;
            }

            $ada_produk = true;

            $subtotal = $produk['harga'] * $jumlah;
            $total += $subtotal;

            $gambar = $produk['gambar'];

            if (!preg_match('/\.(jpg|jpeg|png|webp)$/i', $gambar)) {
                $gambar .= '.jpg';
            }

            $tersedia = (
                $produk['status_produk'] == 'aktif' &&
                $produk['stok'] >= $jumlah
            );

            if (!$tersedia) {
                $bisa_checkout = false;
            }
        ?>

            <div class="produk"
                 data-id="<?php echo $id_produk; ?>"
                 data-harga="<?php echo $produk['harga']; ?>"
                 data-stok="<?php echo $produk['stok']; ?>">

                <img
                    src="foto_produk/<?php echo htmlspecialchars($gambar); ?>"
                    alt="<?php echo htmlspecialchars($produk['nama_produk']); ?>"
                >

                <div class="info">

                    <h3>
                        <?php echo htmlspecialchars($produk['nama_produk']); ?>
                    </h3>

                    <p class="harga">
                        Rp<?php echo number_format($produk['harga'], 0, ',', '.'); ?>
                    </p>

                    <div class="kontrol-jumlah">

                        <span>Jumlah:</span>

                        <button type="button"
                                class="btn-kurang"
                                <?php echo ($jumlah <= 1 || !$tersedia) ? 'disabled' : ''; ?>>
                            −
                        </button>

                        <span class="angka-jumlah">
                            <?php echo $jumlah; ?>
                        </span>

                        <button type="button"
                                class="btn-tambah"
                                <?php echo (!$tersedia || $jumlah >= $produk['stok']) ? 'disabled' : ''; ?>>
                            +
                        </button>

                    </div>

                    <p>
                        Stok tersedia:
                        <span class="angka-stok"><?php echo $produk['stok']; ?></span>
                    </p>

                    <strong>
                        Subtotal:
                        <span class="angka-subtotal">
                            Rp<?php echo number_format($subtotal, 0, ',', '.'); ?>
                        </span>
                    </strong>

                    <?php if ($produk['status_produk'] != 'aktif') { ?>
                        <p class="peringatan">Produk sudah tidak tersedia.</p>
                    <?php } elseif ($jumlah > $produk['stok']) { ?>
                        <p class="peringatan">Stok tidak mencukupi.</p>
                    <?php } ?>

                </div>

                <form method="POST" action="hapus_keranjang.php">
                    <input type="hidden"
                           name="id_produk"
                           value="<?php echo $id_produk; ?>">

                    <button type="submit" class="hapus">
                        Hapus
                    </button>
                </form>

            </div>

        <?php } ?>

        <?php if (!$ada_produk) { ?>

            <div class="kosong">
                <h3>Produk di keranjang sudah tidak tersedia</h3>
                <a href="siswa.php" class="tombol checkout">
                    Mulai Belanja
                </a>
            </div>

        <?php } else { ?>

            <div class="ringkasan">

                <div class="total">
                    <span>Total Belanja</span>

                    <span id="total-belanja">
                        Rp<?php echo number_format($total, 0, ',', '.'); ?>
                    </span>
                </div>

                <a href="checkout.php"
                   id="tombol-checkout"
                   class="tombol checkout"
                   style="<?php echo $bisa_checkout ? '' : 'display:none;'; ?>">
                    Lanjut Checkout
                </a>

                <p id="peringatan-checkout"
                   class="peringatan"
                   style="<?php echo $bisa_checkout ? 'display:none;' : ''; ?>">
                    Periksa stok atau ketersediaan produk sebelum checkout.
                </p>

            </div>

        <?php } ?>

    <?php } ?>

</div>

<script>
function formatRupiah(angka) {
    return 'Rp' + Number(angka).toLocaleString('id-ID');
}

document.querySelectorAll('.produk').forEach(function(kartu) {

    const id = kartu.dataset.id;

    const tombolKurang = kartu.querySelector('.btn-kurang');
    const tombolTambah = kartu.querySelector('.btn-tambah');

    async function ubahJumlah(aksi) {

        tombolKurang.disabled = true;
        tombolTambah.disabled = true;

        const data = new FormData();
        data.append('ubah_jumlah', '1');
        data.append('id_produk', id);
        data.append('aksi', aksi);

        try {
            const response = await fetch('keranjang.php', {
                method: 'POST',
                body: data
            });

            const hasil = await response.json();

            if (!hasil.berhasil) {
                alert(hasil.pesan);
                tombolKurang.disabled = false;
                tombolTambah.disabled = false;
                return;
            }

            kartu.querySelector('.angka-jumlah').textContent = hasil.jumlah;

            kartu.querySelector('.angka-subtotal').textContent =
                formatRupiah(hasil.subtotal);

            kartu.querySelector('.angka-stok').textContent = hasil.stok;

            document.getElementById('total-belanja').textContent =
                formatRupiah(hasil.total);

            tombolKurang.disabled = hasil.jumlah <= 1;
            tombolTambah.disabled = hasil.jumlah >= hasil.stok;

            const tombolCheckout = document.getElementById('tombol-checkout');
            const peringatan = document.getElementById('peringatan-checkout');

            if (tombolCheckout && peringatan) {
                const semuaKartu = document.querySelectorAll('.produk');

                let stokAman = true;

                semuaKartu.forEach(function(item) {
                    const jumlah = parseInt(item.querySelector('.angka-jumlah').textContent);
                    const stok = parseInt(item.dataset.stok);

                    if (jumlah > stok || item.querySelector('.peringatan')) {
                        stokAman = false;
                    }
                });

                tombolCheckout.style.display = stokAman ? 'inline-block' : 'none';
                peringatan.style.display = stokAman ? 'none' : 'block';
            }

        } catch (error) {
            alert('Terjadi kesalahan. Silakan coba lagi.');
            tombolKurang.disabled = false;
            tombolTambah.disabled = false;
        }
    }

    tombolKurang.addEventListener('click', function() {
        ubahJumlah('kurang');
    });

    tombolTambah.addEventListener('click', function() {
        ubahJumlah('tambah');
    });

});
</script>

</body>
</html>
