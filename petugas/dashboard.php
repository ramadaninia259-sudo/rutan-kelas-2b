
<?php
session_start();

if (!isset($_SESSION["id_user"]) || $_SESSION["role"] !== "petugas") {
    header("Location: ../auth/login.php");
    exit;
}

require_once __DIR__ . "/../config/database.php";

function e($value) {
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}

$nama = $_SESSION["nama"] ?? "Petugas";

// Menghitung notifikasi yang belum dibaca
$queryJumlahNotifikasi = mysqli_query($conn, "
    SELECT COUNT(*) AS total
    FROM notifikasi
    WHERE status = 'belum_dibaca'
");

if (!$queryJumlahNotifikasi) {
    die("Gagal menghitung notifikasi: " . mysqli_error($conn));
}

$jumlahNotifikasi = (int)mysqli_fetch_assoc($queryJumlahNotifikasi)["total"];

// Mengambil masa penahanan terbaru setiap tahanan
$sqlTerbaru = "
    SELECT
        t.id_tahanan,
        t.kode_tahanan,
        t.nama,
        mp.tanggal_mulai,
        mp.tanggal_akhir,
        DATEDIFF(mp.tanggal_akhir, CURDATE()) AS sisa_hari
    FROM tahanan t
    LEFT JOIN (
        SELECT m1.*
        FROM masa_penahanan m1
        INNER JOIN (
            SELECT
                id_tahanan,
                MAX(id_masa) AS id_masa_terbaru
            FROM masa_penahanan
            GROUP BY id_tahanan
        ) m2 ON m1.id_masa = m2.id_masa_terbaru
    ) mp ON t.id_tahanan = mp.id_tahanan
";

// Menghitung total tahanan
$queryTotal = mysqli_query($conn, "
    SELECT COUNT(*) AS total
    FROM tahanan
");

if (!$queryTotal) {
    die("Gagal menghitung total tahanan: " . mysqli_error($conn));
}

$totalTahanan = (int)mysqli_fetch_assoc($queryTotal)["total"];

// Menghitung statistik
$queryStatistik = mysqli_query($conn, "
    SELECT
        COUNT(
            CASE WHEN sisa_hari >= 0 THEN 1 END
        ) AS aktif,

        COUNT(
            CASE WHEN sisa_hari BETWEEN 1 AND 10 THEN 1 END
        ) AS mendekati,

        COUNT(
            CASE WHEN sisa_hari < 0 THEN 1 END
        ) AS verifikasi

    FROM (
        $sqlTerbaru
    ) AS data_terbaru
");

if (!$queryStatistik) {
    die("Gagal mengambil statistik: " . mysqli_error($conn));
}

$statistik = mysqli_fetch_assoc($queryStatistik);

$penahananAktif = (int)$statistik["aktif"];
$mendekatiAkhir = (int)$statistik["mendekati"];
$perluVerifikasi = (int)$statistik["verifikasi"];

// Mengambil monitoring terbaru
$queryMonitoring = mysqli_query($conn, "
    SELECT *
    FROM (
        $sqlTerbaru
    ) AS data_terbaru
    ORDER BY
        CASE
            WHEN tanggal_akhir IS NULL THEN 1
            ELSE 0
        END ASC,
        tanggal_akhir ASC
    LIMIT 10
");

if (!$queryMonitoring) {
    die("Gagal mengambil data monitoring: " . mysqli_error($conn));
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard Petugas - Rutan Kelas IIB</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        .sidebar-brand {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .brand-icon {
            width: 48px;
            height: 48px;
            min-width: 48px;
            padding: 4px;
            background: #ffffff;
            border-radius: 9px;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }

        .brand-icon img {
            width: 100%;
            height: 100%;
            object-fit: contain;
            display: block;
        }

        /* IKON MENU SIDEBAR */
        .sidebar-menu .menu-link {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
        }

        .menu-icon {
            width: 19px;
            height: 19px;
            min-width: 19px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: inherit;
        }

        .menu-icon svg {
            width: 19px;
            height: 19px;
            display: block;
            stroke: currentColor;
            fill: none;
            stroke-width: 1.8;
            stroke-linecap: round;
            stroke-linejoin: round;
        }

        .badge-notifikasi {
            margin-left: auto;
            float: none;
            background: #873b46;
            color: white;
            padding: 3px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: bold;
            min-width: 12px;
            text-align: center;
        }

        /* IKON KARTU STATISTIK */
        .stat-icon {
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .stat-icon svg {
            width: 25px;
            height: 25px;
            display: block;
            stroke: currentColor;
            fill: none;
            stroke-width: 1.8;
            stroke-linecap: round;
            stroke-linejoin: round;
        }

        .monitoring-container {
            overflow-x: auto;
        }

        .monitoring-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 750px;
        }

        .monitoring-table th,
        .monitoring-table td {
            padding: 12px;
            border-bottom: 1px solid #ddd;
            text-align: left;
        }

        .monitoring-table th {
            background: #f2f2f2;
        }

        .status {
            display: inline-block;
            padding: 7px 11px;
            border-radius: 7px;
            font-size: 12px;
            font-weight: bold;
            text-align: center;
        }

        .status-hari-ini {
            background: #212529;
            color: white;
        }

        .status-merah {
            background: #d40826;
            color: white;
        }

        .status-kuning {
            background: #efae09;
            color: #273446;
        }

        .status-hijau {
            background: #0fb546;
            color: white;
        }

        .status-aman {
            background: white;
            color: #333;
            border: 1px solid #ddd;
        }

        .status-verifikasi {
            background: #343a40;
            color: white;
        }

        .status-kosong {
            background: #eeeeee;
            color: #555;
        }

        .lihat-semua {
            display: inline-block;
            margin-top: 15px;
            color: #263f60;
            text-decoration: none;
            font-weight: bold;
        }

        .monitoring-empty {
            text-align: center;
            padding: 30px;
            color: #666;
        }
    </style>
</head>

<body>

<div class="dashboard-layout">

    <aside class="sidebar">

        <div class="sidebar-brand">
            <div class="brand-icon">
                <img src="../assets/img/logorutan.jpg" alt="Logo Rutan">
            </div>

            <div>
                <h2>RUTAN KELAS IIB</h2>
                <span>Sistem Informasi Tahanan</span>
            </div>
        </div>

        <div class="sidebar-menu">

            <p class="menu-label">MENU UTAMA</p>

            <a href="dashboard.php" class="menu-link active">
                <span class="menu-icon">
                    <svg viewBox="0 0 24 24">
                        <rect x="3" y="3" width="7" height="7" rx="1"/>
                        <rect x="14" y="3" width="7" height="7" rx="1"/>
                        <rect x="3" y="14" width="7" height="7" rx="1"/>
                        <rect x="14" y="14" width="7" height="7" rx="1"/>
                    </svg>
                </span>
                <span>Dashboard</span>
            </a>

            <a href="tahanan.php" class="menu-link">
                <span class="menu-icon">
                    <svg viewBox="0 0 24 24">
                        <path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                        <circle cx="10" cy="7" r="4"/>
                        <path d="M20 21v-2a4 4 0 0 0-3-3.87"/>
                        <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                    </svg>
                </span>
                <span>Data Tahanan</span>
            </a>

            <a href="masa_penahanan.php" class="menu-link">
                <span class="menu-icon">
                    <svg viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="9"/>
                        <path d="M12 7v5l3 2"/>
                    </svg>
                </span>
                <span>Monitoring Penahanan</span>
            </a>

            <a href="notifikasi.php" class="menu-link">
                <span class="menu-icon">
                    <svg viewBox="0 0 24 24">
                        <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/>
                        <path d="M10 21h4"/>
                    </svg>
                </span>
                <span>Notifikasi</span>

                <?php if ($jumlahNotifikasi > 0): ?>
                    <span class="badge-notifikasi">
                        <?= $jumlahNotifikasi ?>
                    </span>
                <?php endif; ?>
            </a>

            <a href="riwayat_perpanjangan.php" class="menu-link">
                <span class="menu-icon">
                    <svg viewBox="0 0 24 24">
                        <path d="M3 12a9 9 0 1 0 2.64-6.36L3 8"/>
                        <path d="M3 3v5h5"/>
                        <path d="M12 7v5l3 2"/>
                    </svg>
                </span>
                <span>Riwayat Perpanjangan</span>
            </a>

        </div>

        <div class="sidebar-bottom">
            <a href="../auth/logout.php" class="logout-link">
                <span class="menu-icon">
                    <svg viewBox="0 0 24 24">
                        <path d="M10 17l5-5-5-5"/>
                        <path d="M15 12H3"/>
                        <path d="M12 3h7a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-7"/>
                    </svg>
                </span>
                <span>Keluar dari Sistem</span>
            </a>
        </div>

    </aside>

    <main class="main-content">

        <header class="topbar">

            <div>
                <h2>Dashboard Petugas</h2>
                <p>Informasi dan monitoring data tahanan</p>
            </div>

            <div class="user-info">
                <div class="user-avatar">P</div>

                <div>
                    <strong><?= e($nama) ?></strong>
                    <span>Petugas</span>
                </div>
            </div>

        </header>

        <section class="welcome-section">

            <div>
                <h1>Selamat Datang, <?= e($nama) ?>!</h1>
                <p>
                    Berikut ringkasan informasi dan monitoring masa penahanan.
                </p>
            </div>

            <span class="role-label">PETUGAS</span>

        </section>

        <section class="stat-grid">

            <div class="stat-card">
                <div class="stat-icon green">
                    <svg viewBox="0 0 24 24">
                        <path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                        <circle cx="10" cy="7" r="4"/>
                        <path d="M20 21v-2a4 4 0 0 0-3-3.87"/>
                        <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                    </svg>
                </div>

                <div>
                    <p>Total Data Tahanan</p>
                    <h2><?= $totalTahanan ?></h2>
                    <span>Data terdaftar</span>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon blue">
                    <svg viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="9"/>
                        <path d="M12 7v5l3 2"/>
                    </svg>
                </div>

                <div>
                    <p>Penahanan Aktif</p>
                    <h2><?= $penahananAktif ?></h2>
                    <span>Termasuk yang berakhir hari ini</span>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon orange">
                    <svg viewBox="0 0 24 24">
                        <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/>
                        <path d="M10 21h4"/>
                    </svg>
                </div>

                <div>
                    <p>Mendekati Batas Akhir</p>
                    <h2><?= $mendekatiAkhir ?></h2>
                    <span>Sisa masa penahanan 1-10 hari</span>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon red">
                    <svg viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="9"/>
                        <path d="M12 8v5"/>
                        <path d="M12 16h.01"/>
                    </svg>
                </div>

                <div>
                    <p>Perlu Verifikasi</p>
                    <h2><?= $perluVerifikasi ?></h2>
                    <span>Tanggal akhir telah terlewati</span>
                </div>
            </div>

        </section>

        <section class="content-card">

            <div class="card-heading">
                <div>
                    <h3>Monitoring Masa Penahanan</h3>
                    <p>
                        Daftar masa penahanan terbaru berdasarkan tanggal akhir.
                    </p>
                </div>
            </div>

            <div class="monitoring-container">

                <table class="monitoring-table">

                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Kode Tahanan</th>
                            <th>Nama Tahanan</th>
                            <th>Tanggal Akhir</th>
                            <th>Sisa Hari</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if (mysqli_num_rows($queryMonitoring) > 0): ?>

                        <?php $no = 1; ?>

                        <?php while ($row = mysqli_fetch_assoc($queryMonitoring)): ?>

                            <?php
                            $sisaHari = $row["sisa_hari"];

                            if ($sisaHari === null) {
                                $classStatus = "status-kosong";
                                $labelStatus = "BELUM ADA DATA";
                            } elseif ((int)$sisaHari < 0) {
                                $classStatus = "status-verifikasi";
                                $labelStatus = "PERLU VERIFIKASI";
                            } elseif ((int)$sisaHari === 0) {
                                $classStatus = "status-hari-ini";
                                $labelStatus = "KELUAR HARI INI";
                            } elseif ((int)$sisaHari <= 2) {
                                $classStatus = "status-merah";
                                $labelStatus = "PRIORITAS TINGGI";
                            } elseif ((int)$sisaHari <= 4) {
                                $classStatus = "status-kuning";
                                $labelStatus = "PRIORITAS SEDANG";
                            } elseif ((int)$sisaHari <= 10) {
                                $classStatus = "status-hijau";
                                $labelStatus = "PRIORITAS RENDAH";
                            } else {
                                $classStatus = "status-aman";
                                $labelStatus = "AMAN";
                            }

                            $tanggalAkhir = !empty($row["tanggal_akhir"])
                                ? date("d-m-Y", strtotime($row["tanggal_akhir"]))
                                : "-";
                            ?>

                            <tr>
                                <td><?= $no++ ?></td>
                                <td><?= e($row["kode_tahanan"]) ?></td>
                                <td><?= e($row["nama"]) ?></td>
                                <td><?= e($tanggalAkhir) ?></td>

                                <td>
                                    <?= $sisaHari !== null
                                        ? e($sisaHari) . " hari"
                                        : "-" ?>
                                </td>

                                <td>
                                    <span class="status <?= e($classStatus) ?>">
                                        <?= e($labelStatus) ?>
                                    </span>
                                </td>
                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="6" class="monitoring-empty">
                                Belum ada data tahanan.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

            <a href="masa_penahanan.php" class="lihat-semua">
                Lihat Monitoring Masa Penahanan -&gt;
            </a>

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
