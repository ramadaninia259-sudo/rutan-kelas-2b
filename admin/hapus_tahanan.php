<?php
session_start();

if (!isset($_SESSION["role"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../auth/login.php");
    exit;
}

require_once __DIR__ . "/../config/database.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: tahanan.php");
    exit;
}

$id = filter_input(INPUT_POST, "id_tahanan", FILTER_VALIDATE_INT);

if (!$id) {
    header("Location: tahanan.php?pesan=gagal");
    exit;
}

// Hapus data tahanan jika tidak memiliki riwayat masa penahanan
$stmt = mysqli_prepare($conn, "DELETE FROM tahanan WHERE id_tahanan = ?");
mysqli_stmt_bind_param($stmt, "i", $id);

if (mysqli_stmt_execute($stmt) && mysqli_stmt_affected_rows($stmt) > 0) {
    header("Location: tahanan.php?pesan=dihapus");
    exit;
}

header("Location: tahanan.php?pesan=gagal");
exit;
?>
