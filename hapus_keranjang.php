
<?php
session_start();

if (isset($_POST['id_produk'])) {

    $id_produk = (int) $_POST['id_produk'];

    unset($_SESSION['keranjang'][$id_produk]);
}

header("Location: keranjang.php");
exit;
?>
