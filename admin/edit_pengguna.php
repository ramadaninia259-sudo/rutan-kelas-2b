
<?php
session_start();

if (!isset($_SESSION["id_user"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../auth/login.php");
    exit;
}

require_once __DIR__ . "/../config/database.php";

function e($value) {
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}

$error = "";

$idUser = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$idUser || $idUser <= 0) {
    header("Location: pengguna.php");
    exit;
}

$stmt = mysqli_prepare(
    $conn,
    "SELECT id_user, nama, username, role FROM users WHERE id_user = ?"
);

mysqli_stmt_bind_param($stmt, "i", $idUser);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$pengguna = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$pengguna || $pengguna["role"] !== "petugas") {
    header("Location: pengguna.php");
    exit;
}

$nama = $pengguna["nama"];
$username = $pengguna["username"];

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nama = trim($_POST["nama"] ?? "");
    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($nama === "" || $username === "") {

        $error = "Nama dan username wajib diisi.";

    } elseif (strlen($nama) > 100 || strlen($username) > 50) {

        $error = "Nama maksimal 100 karakter dan username maksimal 50 karakter.";

    } elseif ($password !== "" && strlen($password) < 6) {

        $error = "Password baru minimal 6 karakter.";

    } else {

        $cek = mysqli_prepare(
            $conn,
            "SELECT id_user FROM users
             WHERE username = ? AND id_user != ?"
        );

        mysqli_stmt_bind_param($cek, "si", $username, $idUser);
        mysqli_stmt_execute($cek);

        $hasilCek = mysqli_stmt_get_result($cek);

        if (mysqli_num_rows($hasilCek) > 0) {

            $error = "Username sudah digunakan oleh pengguna lain.";

        } else {

            if ($password !== "") {

                $passwordHash = password_hash($password, PASSWORD_DEFAULT);

                $update = mysqli_prepare(
                    $conn,
                    "UPDATE users
                     SET nama = ?, username = ?, password = ?
                     WHERE id_user = ? AND role = 'petugas'"
                );

                mysqli_stmt_bind_param(
                    $update,
                    "sssi",
                    $nama,
                    $username,
                    $passwordHash,
                    $idUser
                );

            } else {

                $update = mysqli_prepare(
                    $conn,
                    "UPDATE users
                     SET nama = ?, username = ?
                     WHERE id_user = ? AND role = 'petugas'"
                );

                mysqli_stmt_bind_param(
                    $update,
                    "ssi",
                    $nama,
                    $username,
                    $idUser
                );
            }

            if (mysqli_stmt_execute($update)) {

                mysqli_stmt_close($update);
                mysqli_stmt_close($cek);

                header("Location: pengguna.php?pesan=diubah");
                exit;

            } else {

                $error = "Gagal memperbarui pengguna: " . mysqli_error($conn);
                mysqli_stmt_close($update);
            }
        }

        mysqli_stmt_close($cek);
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Pengguna - Rutan Kelas IIB</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        .form-card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            margin-top: 20px;
            max-width: 650px;
        }

        .form-group {
            margin-bottom: 18px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
        }

        .form-group input {
            width: 100%;
            padding: 11px;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 14px;
        }

        .form-actions {
            display: flex;
            gap: 10px;
            margin-top: 22px;
        }

        .btn {
            padding: 11px 18px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            text-decoration: none;
            font-size: 14px;
        }

        .btn-save {
            background: #198754;
            color: white;
        }

        .btn-back {
            background: #6c757d;
            color: white;
        }

        .alert-error {
            background: #f8d7da;
            color: #842029;
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 18px;
        }

        .info {
            background: #eef4ff;
            color: #1d4ed8;
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 18px;
        }
    </style>
</head>

<body>

<div class="dashboard-layout">

    <aside class="sidebar">

        <div class="sidebar-brand">
            <div class="brand-icon">R</div>
            <div>
                <h2>RUTAN KELAS IIB</h2>
                <span>Sistem Informasi Tahanan</span>
            </div>
        </div>

        <div class="sidebar-menu">

            <p class="menu-label">MENU UTAMA</p>

            <a href="dashboard.php" class="menu-link">
                &#9638; Dashboard
            </a>

            <a href="tahanan.php" class="menu-link">
                &#9823; Data Tahanan
            </a>

            <a href="masa_penahanan.php" class="menu-link">
                &#9719; Monitoring Penahanan
            </a>

            <a href="notifikasi.php" class="menu-link">
                ♧ Notifikasi
            </a>

            <a href="masa_penahanan.php" class="menu-link">
                &#9636; Riwayat Perpanjangan
            </a>

            <a href="laporan.php" class="menu-link">
                &#9635; Laporan
            </a>

            <p class="menu-label">PENGATURAN</p>

            <a href="pengguna.php" class="menu-link active">
                &#9823; Manajemen Pengguna
            </a>

        </div>

        <div class="sidebar-bottom">
            <a href="../auth/logout.php" class="logout-link">
                &#10142; Keluar dari Sistem
            </a>
        </div>

    </aside>

    <main class="main-content">

        <header class="topbar">
            <div>
                <h2>Edit Pengguna</h2>
                <p>Perbarui informasi akun petugas</p>
            </div>

            <div class="user-info">
                <div class="user-avatar">A</div>
                <div>
                    <strong><?= e($_SESSION["nama"] ?? "Admin") ?></strong>
                    <span>Administrator</span>
                </div>
            </div>
        </header>

        <section class="welcome-section">
            <div>
                <h1>Edit Akun Petugas</h1>
                <p>Ubah informasi akun yang dipilih.</p>
            </div>

            <span class="role-label">ADMINISTRATOR</span>
        </section>

        <section class="form-card">

            <?php if ($error !== ""): ?>
                <div class="alert-error">
                    <?= e($error) ?>
                </div>
            <?php endif; ?>

            <div class="info">
                Akun yang sedang diedit memiliki hak akses
                <strong>PETUGAS</strong>.
            </div>

            <form method="POST">

                <div class="form-group">
                    <label for="nama">Nama Petugas</label>
                    <input
                        type="text"
                        id="nama"
                        name="nama"
                        value="<?= e($nama) ?>"
                        maxlength="100"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="username">Username</label>
                    <input
                        type="text"
                        id="username"
                        name="username"
                        value="<?= e($username) ?>"
                        maxlength="50"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="password">Password Baru</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        minlength="6"
                        placeholder="Kosongkan jika tidak ingin mengubah password"
                    >
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-save">
                        Simpan Perubahan
                    </button>

                    <a href="pengguna.php" class="btn btn-back">
                        Kembali
                    </a>
                </div>

            </form>

        </section>

        <footer class="dashboard-footer">
            Sistem Informasi Pengelolaan Data Tahanan Rutan Kelas IIB
            <br>
            &copy; 2026
        </footer>

    </main>

</div>

</body>
</html>
