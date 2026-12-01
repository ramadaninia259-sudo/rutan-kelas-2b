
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
$success = "";

$nama = "";
$username = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nama = trim($_POST["nama"] ?? "");
    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($nama === "" || $username === "" || $password === "") {

        $error = "Semua kolom wajib diisi.";

    } elseif (strlen($password) < 6) {

        $error = "Password minimal 6 karakter.";

    } else {

        $cekUsername = mysqli_prepare(
            $conn,
            "SELECT id_user FROM users WHERE username = ?"
        );

        mysqli_stmt_bind_param($cekUsername, "s", $username);
        mysqli_stmt_execute($cekUsername);

        $hasilUsername = mysqli_stmt_get_result($cekUsername);

        if (mysqli_num_rows($hasilUsername) > 0) {

            $error = "Username sudah digunakan.";

        } else {

            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            $role = "petugas";

            $stmt = mysqli_prepare(
                $conn,
                "INSERT INTO users (nama, username, password, role)
                 VALUES (?, ?, ?, ?)"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "ssss",
                $nama,
                $username,
                $passwordHash,
                $role
            );

            if (mysqli_stmt_execute($stmt)) {

                header("Location: pengguna.php?pesan=berhasil");
                exit;

            } else {

                $error = "Gagal menyimpan akun: " . mysqli_error($conn);
            }

            mysqli_stmt_close($stmt);
        }

        mysqli_stmt_close($cekUsername);
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Pengguna - Rutan Kelas IIB</title>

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

        .role-info {
            background: #eef4ff;
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 18px;
            color: #1d4ed8;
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
                <h2>Tambah Pengguna</h2>
                <p>Membuat akun baru untuk petugas</p>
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
                <h1>Tambah Akun Petugas</h1>
                <p>Masukkan informasi akun petugas yang akan dibuat.</p>
            </div>

            <span class="role-label">ADMINISTRATOR</span>
        </section>

        <section class="form-card">

            <?php if ($error !== ""): ?>
                <div class="alert-error">
                    <?= e($error) ?>
                </div>
            <?php endif; ?>

            <div class="role-info">
                Hak akses akun yang dibuat secara otomatis adalah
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
                    <label for="password">Password</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        minlength="6"
                        required
                    >
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-save">
                        Simpan Pengguna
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
