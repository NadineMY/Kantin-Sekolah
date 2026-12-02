<?php
session_start();
$_SESSION['hitung'] = ($_SESSION['hitung'] ?? 0) + 1;
echo "ID sesi: " . session_id() . "<br>";
echo "Hitungan: " . $_SESSION['hitung'] . "<br>";
echo "Folder sesi: " . session_save_path() . "<br>";
echo "Folder bisa ditulis: " . (is_writable(session_save_path() ?: sys_get_temp_dir()) ? 'ya' : 'TIDAK') . "<br>";
echo "Cookie diterima: " . (isset($_COOKIE['PHPSESSID']) ? 'ya' : 'belum') . "<br>";