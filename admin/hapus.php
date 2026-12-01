<?php
echo "TOMBOL HAPUS BERHASIL MEMANGGIL FILE PHP";
echo "<br>Metode: " . $_SERVER["REQUEST_METHOD"];
echo "<br>ID Tahanan: " . ($_POST["id_tahanan"] ?? "TIDAK TERKIRIM");
exit;