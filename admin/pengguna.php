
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

$nama = e($_SESSION["nama"] ?? "Admin");

// Notifikasi proses pengguna
$pesan = $_GET["pesan"] ?? "";

$daftarPesan = [
    "berhasil" => ["success", "Akun pengguna berhasil ditambahkan."],
    "diubah" => ["success", "Data pengguna berhasil diperbarui."],
    "dihapus" => ["success", "Akun pengguna berhasil dihapus."],
    "gagal_hapus" => ["error", "Akun gagal dihapus atau tidak ditemukan."],
    "id_tidak_valid" => ["error", "ID pengguna tidak valid."]
];

$notifikasi = $daftarPesan[$pesan] ?? null;

// Pencarian pengguna
$pencarian = trim($_GET["cari"] ?? "");

if ($pencarian !== "") {
    $kataKunci = "%" . $pencarian . "%";

    $stmt = mysqli_prepare($conn, "
        SELECT id_user, nama, username, role
        FROM users
        WHERE nama LIKE ? OR username LIKE ?
        ORDER BY id_user DESC
    ");

    if (!$stmt) {
        die("Gagal menyiapkan pencarian: " . mysqli_error($conn));
    }

    mysqli_stmt_bind_param($stmt, "ss", $kataKunci, $kataKunci);
    mysqli_stmt_execute($stmt);
    $queryPengguna = mysqli_stmt_get_result($stmt);
} else {
    $queryPengguna = mysqli_query($conn, "
        SELECT id_user, nama, username, role
        FROM users
        ORDER BY id_user DESC
    ");
}

if (!$queryPengguna) {
    die("Gagal mengambil data pengguna: " . mysqli_error($conn));
}

$totalPengguna = mysqli_num_rows($queryPengguna);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Pengguna - Rutan Kelas IIB</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        .content-card {
            background: white;
            padding: 22px;
            border-radius: 10px;
            margin-top: 20px;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        .user-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 700px;
        }

        .user-table th,
        .user-table td {
            padding: 13px;
            border-bottom: 1px solid #ddd;
            text-align: left;
        }

        .user-table th {
            background: #f2f2f2;
        }

        .role-badge {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: bold;
        }

        .role-admin {
            background: #dbeafe;
            color: #1d4ed8;
        }

        .role-petugas {
            background: #dcfce7;
            color: #15803d;
        }

        .total-info {
            margin: 15px 0;
            color: #555;
        }

        .empty {
            text-align: center !important;
            padding: 25px !important;
            color: #777;
        }

        .btn-tambah {
            display: inline-block;
            background: #198754;
            color: white;
            padding: 10px 16px;
            border-radius: 6px;
            text-decoration: none;
            margin: 10px 0 15px;
        }

        .btn-edit {
            display: inline-block;
            background: #ffc107;
            color: #212529;
            padding: 7px 12px;
            border-radius: 5px;
            text-decoration: none;
            font-size: 13px;
            font-weight: bold;
        }

        .btn-hapus {
            display: inline-block;
            background: #dc3545;
            color: white;
            padding: 7px 12px;
            border: none;
            border-radius: 5px;
            font-size: 13px;
            font-weight: bold;
            cursor: pointer;
            margin-left: 4px;
        }

        .form-hapus {
            display: inline-block;
            margin: 0;
        }

        .form-pencarian {
            display: flex;
            gap: 8px;
            margin: 10px 0 15px;
            max-width: 500px;
        }

        .form-pencarian input {
            flex: 1;
            min-width: 0;
            padding: 10px 12px;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 14px;
        }

        .btn-cari {
            background: #0d6efd;
            color: white;
            border: none;
            padding: 10px 16px;
            border-radius: 6px;
            cursor: pointer;
        }

        .btn-reset {
            display: inline-block;
            background: #6c757d;
            color: white;
            padding: 10px 14px;
            border-radius: 6px;
            text-decoration: none;
        }

        .alert-notifikasi {
            padding: 13px 16px;
            border-radius: 6px;
            margin: 15px 0;
            font-size: 14px;
            font-weight: 500;
        }

        .alert-success {
            background: #d1e7dd;
            color: #0f5132;
            border: 1px solid #badbcc;
        }

        .alert-error {
            background: #f8d7da;
            color: #842029;
            border: 1px solid #f5c2c7;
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
                <h2>Manajemen Pengguna</h2>
                <p>Pengelolaan akun admin dan petugas</p>
            </div>

            <div class="user-info">
                <div class="user-avatar">A</div>
                <div>
                    <strong><?= $nama ?></strong>
                    <span>Administrator</span>
                </div>
            </div>

        </header>

        <section class="welcome-section">
            <div>
                <h1>Data Pengguna</h1>
                <p>
                    Daftar akun yang memiliki akses ke sistem Rutan Kelas IIB.
                </p>
            </div>

            <span class="role-label">ADMINISTRATOR</span>
        </section>

        <section class="content-card">

            <h3>Daftar Pengguna Sistem</h3>

            <?php if ($notifikasi !== null): ?>
                <div class="alert-notifikasi alert-<?= e($notifikasi[0]) ?>">
                    <?= e($notifikasi[1]) ?>
                </div>
            <?php endif; ?>

            <a href="tambah_pengguna.php" class="btn-tambah">
                + Tambah Pengguna
            </a>

            <form method="GET" action="pengguna.php" class="form-pencarian">

                <input
                    type="text"
                    name="cari"
                    placeholder="Cari nama atau username..."
                    value="<?= e($pencarian) ?>"
                >

                <button type="submit" class="btn-cari">
                    Cari
                </button>

                <?php if ($pencarian !== ""): ?>
                    <a href="pengguna.php" class="btn-reset">
                        Reset
                    </a>
                <?php endif; ?>

            </form>

            <p class="total-info">
                <?php if ($pencarian !== ""): ?>
                    Hasil pencarian:
                <?php else: ?>
                    Total akun pengguna:
                <?php endif; ?>

                <strong><?= $totalPengguna ?> akun</strong>
            </p>

            <div class="table-wrapper">

                <table class="user-table">

                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Pengguna</th>
                            <th>Username</th>
                            <th>Hak Akses</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if ($totalPengguna > 0): ?>

                        <?php $no = 1; ?>

                        <?php while ($user = mysqli_fetch_assoc($queryPengguna)): ?>

                            <tr>
                                <td><?= $no++ ?></td>

                                <td><?= e($user["nama"]) ?></td>

                                <td><?= e($user["username"]) ?></td>

                                <td>
                                    <?php if ($user["role"] === "admin"): ?>
                                        <span class="role-badge role-admin">
                                            ADMIN
                                        </span>
                                    <?php else: ?>
                                        <span class="role-badge role-petugas">
                                            PETUGAS
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <?php if ($user["role"] === "petugas"): ?>

                                        <a
                                            href="edit_pengguna.php?id=<?= (int)$user['id_user'] ?>"
                                            class="btn-edit"
                                        >
                                            Edit
                                        </a>

                                        <form
                                            action="hapus_pengguna.php"
                                            method="POST"
                                            class="form-hapus"
                                            onsubmit="return confirm('Apakah Anda yakin ingin menghapus akun petugas ini?');"
                                        >
                                            <input
                                                type="hidden"
                                                name="id_user"
                                                value="<?= (int)$user['id_user'] ?>"
                                            >

                                            <button type="submit" class="btn-hapus">
                                                Hapus
                                            </button>
                                        </form>

                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="5" class="empty">
                                <?php if ($pencarian !== ""): ?>
                                    Pengguna dengan kata kunci tersebut tidak ditemukan.
                                <?php else: ?>
                                    Belum ada akun pengguna.
                                <?php endif; ?>
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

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
