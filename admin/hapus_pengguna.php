<?php
session_start();

if (!isset($_SESSION["id_user"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../auth/login.php");
    exit;
}

require_once __DIR__ . "/../config/database.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: pengguna.php");
    exit;
}

$id = isset($_POST["id_user"]) ? (int)$_POST["id_user"] : 0;

if ($id <= 0) {
    header("Location: pengguna.php?pesan=id_tidak_valid");
    exit;
}

// Pastikan akun yang akan dihapus adalah Petugas
$stmt = mysqli_prepare(
    $conn,
    "DELETE FROM users WHERE id_user = ? AND role = 'petugas'"
);

if (!$stmt) {
    die("Gagal menyiapkan penghapusan: " . mysqli_error($conn));
}

mysqli_stmt_bind_param($stmt, "i", $id);

if (mysqli_stmt_execute($stmt)) {
    if (mysqli_stmt_affected_rows($stmt) > 0) {
        header("Location: pengguna.php?pesan=dihapus");
        exit;
    }

    header("Location: pengguna.php?pesan=gagal_hapus");
    exit;
}

die("Gagal menghapus pengguna: " . mysqli_stmt_error($stmt));