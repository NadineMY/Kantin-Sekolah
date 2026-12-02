<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'siswa') {
    header("Location: login.php");
    exit;
}

if (!isset($_SESSION['keranjang'])) {
    $_SESSION['keranjang'] = [];
}

if (isset($_POST['tambah_keranjang'])) {

    $id_produk = (int) $_POST['id_produk'];
    $ajax = ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest';

    $berhasil = false;
    $pesan = 'Produk tidak tersedia.';

    // Memeriksa produk aktif dan stok
    $cek = mysqli_prepare($koneksi,
        "SELECT stok FROM produk WHERE id_produk = ? AND status_produk = 'aktif'"
    );
    mysqli_stmt_bind_param($cek, "i", $id_produk);
    mysqli_stmt_execute($cek);
    $produk_cek = mysqli_fetch_assoc(mysqli_stmt_get_result($cek));

    if ($produk_cek) {
        $di_keranjang = (int) ($_SESSION['keranjang'][$id_produk] ?? 0);

        if ($di_keranjang >= (int) $produk_cek['stok']) {
            $pesan = 'Jumlah sudah mencapai batas stok.';
        } else {
            $_SESSION['keranjang'][$id_produk] = $di_keranjang + 1;
            $berhasil = true;
            $pesan = 'Ditambahkan ke keranjang.';
        }
    }

    // Permintaan dari JavaScript: kirim JSON, halaman tidak dimuat ulang
    if ($ajax) {
        header('Content-Type: application/json');
        echo json_encode([
            'berhasil' => $berhasil,
            'pesan' => $pesan,
            'total_keranjang' => array_sum($_SESSION['keranjang'])
        ]);
        exit;
    }

    // Cadangan tanpa JavaScript: redirect agar refresh tidak mengulang POST
    header("Location: siswa.php");
    exit;
}

$query_kategori = mysqli_query($koneksi, "SELECT * FROM kategori");

$query_produk = mysqli_query($koneksi, "
    SELECT produk.*, kategori.nama_kategori
    FROM produk
    JOIN kategori ON produk.id_kategori = kategori.id_kategori
    WHERE produk.status_produk = 'aktif'
");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>KantinKu - Beranda</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background-color: #F7F5EF;
            color: #35483A;
        }

        /* HEADER */
        .header {
            background-color: #355B49;
            padding: 20px 6%;
            color: white;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            font-size: 25px;
            font-weight: bold;
            letter-spacing: 1px;
        }

        .header-kanan {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .keranjang {
            background-color: #78947C;
            color: white;
            padding: 11px 18px;
            border-radius: 10px;
            text-decoration: none;
        }

        .riwayat {
            color: white;
            text-decoration: none;
            padding: 10px 14px;
            border-radius: 10px;
        }

        .riwayat:hover {
            background-color: #78947C;
        }

        .logout {
            color: white;
            text-decoration: none;
            padding: 10px;
        }

        /* KONTEN */
        .content {
            max-width: 1200px;
            margin: auto;
            padding: 30px 6%;
        }

        /* SAPAAN */
        .welcome {
            background-color: #E3EBE1;
            padding: 30px;
            border-radius: 18px;
            margin-bottom: 25px;
        }

        .welcome h2 {
            color: #355B49;
            margin-top: 0;
            margin-bottom: 10px;
        }

        .welcome p {
            color: #657568;
            margin-bottom: 0;
        }

        /* SEARCH */
        .search {
            width: 100%;
            padding: 15px 18px;
            border: 1px solid #D8DED5;
            border-radius: 12px;
            background-color: white;
            font-size: 14px;
            outline: none;
            margin-bottom: 30px;
        }

        .search:focus {
            border-color: #78947C;
        }

        /* JUDUL */
        .judul-bagian {
            color: #355B49;
            margin-bottom: 15px;
        }

        /* KATEGORI */
        .daftar-kategori {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-bottom: 30px;
        }

        .kategori {
            background-color: #E3EBE1;
            color: #355B49;
            padding: 11px 18px;
            border-radius: 20px;
            font-size: 13px;
            border: none;
            cursor: pointer;
            transition: 0.2s;
        }

        .kategori:hover,
        .kategori.aktif {
            background-color: #355B49;
            color: white;
        }

        /* PRODUK */
        .daftar-produk {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(210px, 1fr));
            gap: 22px;
        }

        .kartu-produk {
            background-color: white;
            padding: 13px;
            border-radius: 16px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.04);
            transition: 0.2s;
        }

        .kartu-produk:hover {
            transform: translateY(-4px);
            box-shadow: 0 6px 18px rgba(0,0,0,0.08);
        }

        .kartu-produk img {
            width: 100%;
            height: 155px;
            object-fit: cover;
            border-radius: 12px;
        }

        .kartu-produk h4 {
            color: #355B49;
            margin: 13px 0 8px;
            font-size: 16px;
        }

        .harga {
            color: #78947C;
            font-weight: bold;
            font-size: 17px;
            margin: 8px 0;
        }

        .nama-kategori {
            display: inline-block;
            background-color: #F0F3ED;
            color: #657568;
            padding: 6px 10px;
            border-radius: 15px;
            font-size: 11px;
        }

        /* TOMBOL TAMBAH */
        .tombol-tambah {
            width: 100%;
            padding: 11px;
            margin-top: 15px;
            background-color: #78947C;
            color: white;
            border: none;
            border-radius: 9px;
            cursor: pointer;
            font-size: 13px;
        }

        .tombol-tambah:hover {
            background-color: #355B49;
        }

        .tidak-ada {
            color: #888;
            padding: 20px 0;
        }

        /* RESPONSIVE */
        @media (max-width: 600px) {
            .header {
                padding: 18px 5%;
            }

            .logo {
                font-size: 21px;
            }

            .header-kanan {
                gap: 7px;
            }

            .keranjang {
                padding: 9px 12px;
                font-size: 12px;
            }

            .logout {
                font-size: 13px;
            }

            .content {
                padding: 22px 5%;
            }

            .daftar-produk {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 12px;
            }

            .kartu-produk img {
                height: 120px;
            }
        }
    </style>
</head>

<body>

    <!-- HEADER -->
    <div class="header">

        <div class="logo">
            KantinKu.
        </div>

        <div class="header-kanan">

            <a href="riwayat_pesanan.php" class="riwayat">
                📋 Riwayat Pesanan
            </a>

            <a href="keranjang.php" class="keranjang">
                🛒 Keranjang
                (<span id="jumlahKeranjang"><?php echo array_sum($_SESSION['keranjang']); ?></span>)
            </a>

            <a href="logout.php" class="logout">
                Logout
            </a>

        </div>

    </div>

    <div class="content">

        <!-- SAPAAN -->
        <div class="welcome">

            <h2>
                Halo, <?php echo htmlspecialchars($_SESSION['nama']); ?>!
            </h2>

            <p>
                Selamat datang di KantinKu.
                Yuk, pilih makanan dan minuman favoritmu!
            </p>

        </div>

        <!-- SEARCH -->
        <input
            type="text"
            class="search"
            id="cariProduk"
            placeholder="Cari makanan atau minuman..."
        >

        <!-- KATEGORI -->
        <h3 class="judul-bagian">Kategori Produk</h3>

        <div class="daftar-kategori">

            <button
                type="button"
                class="kategori aktif"
                data-kategori="semua"
            >
                Semua
            </button>

            <?php while ($kategori = mysqli_fetch_assoc($query_kategori)) { ?>

                <button
                    type="button"
                    class="kategori"
                    data-kategori="<?php echo htmlspecialchars(strtolower($kategori['nama_kategori'])); ?>"
                >
                    <?php echo htmlspecialchars($kategori['nama_kategori']); ?>
                </button>

            <?php } ?>

        </div>

        <!-- DAFTAR PRODUK -->
        <h3 class="judul-bagian">Daftar Produk</h3>

        <div class="daftar-produk" id="daftarProduk">

            <?php while ($produk = mysqli_fetch_assoc($query_produk)) { ?>

                <div
                    class="kartu-produk"
                    data-kategori="<?php echo htmlspecialchars(strtolower($produk['nama_kategori'])); ?>"
                >

                    <?php
                        $nama_gambar = $produk['gambar'];

                        if (!empty($nama_gambar) && pathinfo($nama_gambar, PATHINFO_EXTENSION) == '') {
                            $nama_gambar .= '.jpg';
                        }
                        ?>

                        <img
                            src="foto_produk/<?php echo htmlspecialchars($nama_gambar); ?>"
                            alt="<?php echo htmlspecialchars($produk['nama_produk']); ?>"
                        >

                    <h4>
                        <?php echo htmlspecialchars($produk['nama_produk']); ?>
                    </h4>

                    <p class="harga">
                        Rp<?php echo number_format($produk['harga'], 0, ',', '.'); ?>
                    </p>

                    <span class="nama-kategori">
                        <?php echo htmlspecialchars($produk['nama_kategori']); ?>
                    </span>

                    <form method="POST" class="form-tambah">

                        <input
                            type="hidden"
                            name="id_produk"
                            value="<?php echo $produk['id_produk']; ?>"
                        >

                        <button
                            type="submit"
                            name="tambah_keranjang"
                            class="tombol-tambah"
                        >
                            + Tambah ke Keranjang
                        </button>

                    </form>

                </div>

            <?php } ?>

        </div>

        <p id="produkKosong" class="tidak-ada" style="display:none;">
            Produk tidak ditemukan.
        </p>

    </div>

    <!-- JAVASCRIPT FILTER DAN PENCARIAN -->
    <script>

        const inputCari = document.getElementById('cariProduk');
        const daftarProduk = document.querySelectorAll('.kartu-produk');
        const tombolKategori = document.querySelectorAll('.kategori');
        const pesanKosong = document.getElementById('produkKosong');

        let kategoriAktif = 'semua';

        function tampilkanProduk() {

            const kataKunci = inputCari.value.toLowerCase();
            let jumlahProduk = 0;

            daftarProduk.forEach(function(produk) {

                const nama = produk.querySelector('h4').textContent.toLowerCase();
                const kategori = produk.dataset.kategori;

                const cocokKategori =
                    kategoriAktif === 'semua' ||
                    kategori === kategoriAktif;

                const cocokPencarian =
                    nama.includes(kataKunci) ||
                    kategori.includes(kataKunci);

                if (cocokKategori && cocokPencarian) {

                    produk.style.display = 'block';
                    jumlahProduk++;

                } else {

                    produk.style.display = 'none';

                }

            });

            if (jumlahProduk === 0) {
                pesanKosong.style.display = 'block';
            } else {
                pesanKosong.style.display = 'none';
            }

        }

        // FUNGSI TOMBOL KATEGORI
        tombolKategori.forEach(function(tombol) {

            tombol.addEventListener('click', function() {

                kategoriAktif = this.dataset.kategori;

                tombolKategori.forEach(function(item) {
                    item.classList.remove('aktif');
                });

                this.classList.add('aktif');

                tampilkanProduk();

            });

        });

        // FUNGSI PENCARIAN
        inputCari.addEventListener('input', tampilkanProduk);

        // TAMBAH KE KERANJANG TANPA MEMUAT ULANG HALAMAN
        const toast = document.createElement('div');
        toast.style.cssText = 'position:fixed;bottom:24px;left:50%;transform:translateX(-50%);' +
            'background:#355B49;color:#fff;padding:12px 22px;border-radius:10px;font-size:14px;' +
            'box-shadow:0 4px 18px rgba(0,0,0,.2);opacity:0;pointer-events:none;transition:opacity .25s;z-index:999';
        document.body.appendChild(toast);

        let timerToast;
        function tampilToast(pesan, sukses) {
            toast.textContent = pesan;
            toast.style.background = sukses ? '#355B49' : '#C0392B';
            toast.style.opacity = '1';
            clearTimeout(timerToast);
            timerToast = setTimeout(function() { toast.style.opacity = '0'; }, 1800);
        }

        document.querySelectorAll('.form-tambah').forEach(function(form) {

            form.addEventListener('submit', async function(e) {

                e.preventDefault();

                const tombol = form.querySelector('button');
                tombol.disabled = true;

                const data = new FormData(form);
                data.append('tambah_keranjang', '1');

                try {
                    const respon = await fetch('siswa.php', {
                        method: 'POST',
                        body: data,
                        headers: { 'X-Requested-With': 'XMLHttpRequest' }
                    });

                    const hasil = await respon.json();

                    if (hasil.berhasil) {
                        document.getElementById('jumlahKeranjang').textContent = hasil.total_keranjang;
                    }

                    tampilToast(hasil.pesan, hasil.berhasil);

                } catch (err) {
                    // Jika sesi habis atau terjadi kesalahan, muat ulang halaman
                    location.reload();
                }

                tombol.disabled = false;

            });

        });

    </script>

</body>
</html>