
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

// Menghitung notifikasi belum dibaca
$queryJumlahNotifikasi = mysqli_query($conn, "
    SELECT COUNT(*) AS total
    FROM notifikasi
    WHERE status = 'belum_dibaca'
");

if (!$queryJumlahNotifikasi) {
    die("Gagal menghitung notifikasi: " . e(mysqli_error($conn)));
}

$jumlahNotifikasi = (int)mysqli_fetch_assoc($queryJumlahNotifikasi)["total"];

/*
|--------------------------------------------------------------------------
| Mengambil hanya satu masa penahanan terbaru setiap tahanan
|--------------------------------------------------------------------------
*/

$sqlTerbaru = "
    SELECT
        t.id_tahanan,
        t.kode_tahanan,
        t.nama,
        mp.tanggal_mulai,
        mp.tanggal_akhir,
        DATEDIFF(mp.tanggal_akhir, CURDATE()) AS sisa_hari
    FROM tahanan t
    INNER JOIN masa_penahanan mp
        ON mp.id_tahanan = t.id_tahanan
    WHERE NOT EXISTS (
        SELECT 1
        FROM masa_penahanan mp2
        WHERE mp2.id_tahanan = mp.id_tahanan
        AND (
            mp2.tanggal_mulai > mp.tanggal_mulai
            OR (
                mp2.tanggal_mulai = mp.tanggal_mulai
                AND mp2.tanggal_akhir > mp.tanggal_akhir
            )
            OR (
                mp2.tanggal_mulai = mp.tanggal_mulai
                AND mp2.tanggal_akhir = mp.tanggal_akhir
                AND mp2.id_masa > mp.id_masa
            )
        )
    )
";

// Total tahanan
$queryTotal = mysqli_query($conn, "
    SELECT COUNT(*) AS total
    FROM tahanan
");

if (!$queryTotal) {
    die("Gagal menghitung total tahanan: " . e(mysqli_error($conn)));
}

$totalTahanan = (int)mysqli_fetch_assoc($queryTotal)["total"];

// Statistik berdasarkan masa penahanan terbaru
$queryStatistik = mysqli_query($conn, "
    SELECT
        COUNT(CASE WHEN sisa_hari >= 0 THEN 1 END) AS aktif,
        COUNT(CASE WHEN sisa_hari BETWEEN 1 AND 10 THEN 1 END) AS mendekati,
        COUNT(CASE WHEN sisa_hari < 0 THEN 1 END) AS verifikasi
    FROM (
        $sqlTerbaru
    ) AS data_terbaru
");

if (!$queryStatistik) {
    die("Gagal mengambil statistik: " . e(mysqli_error($conn)));
}

$statistik = mysqli_fetch_assoc($queryStatistik);

$penahananAktif = (int)$statistik["aktif"];
$mendekatiAkhir = (int)$statistik["mendekati"];
$perluVerifikasi = (int)$statistik["verifikasi"];

// Monitoring maksimal 10 tahanan
$queryMonitoring = mysqli_query($conn, "
    SELECT *
    FROM (
        $sqlTerbaru
    ) AS data_terbaru
    ORDER BY
        tanggal_akhir ASC,
        kode_tahanan ASC
    LIMIT 10
");

if (!$queryMonitoring) {
    die("Gagal mengambil data monitoring: " . e(mysqli_error($conn)));
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard Admin - Rutan Kelas IIB</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        :root {
            --navy: #172b46;
            --navy-light: #263f60;
            --maroon: #873b46;
            --gold: #b89555;
            --text: #273446;
            --muted: #788494;
            --border: #e1e5eb;
            --background: #f1f3f6;
        }

        /* SIDEBAR NAVY GELAP */
        html body .dashboard-layout > aside.sidebar {
            background: #172b46 !important;
            background-color: #172b46 !important;
            background-image: none !important;
            color: #ffffff !important;
        }

        html body .dashboard-layout > aside.sidebar::before,
        html body .dashboard-layout > aside.sidebar::after {
            background: transparent !important;
            background-image: none !important;
        }

        .sidebar-brand {
            border-bottom: 1px solid rgba(255,255,255,0.15);
        }

        .sidebar-brand h2 {
            color: #ffffff !important;
        }

        .sidebar-brand span {
            color: #c4ceda !important;
        }

        .sidebar-menu {
            padding-top: 12px;
        }

        .menu-label {
            color: #aebdce !important;
        }

        /* MENU SIDEBAR */
        html body .dashboard-layout > aside.sidebar .menu-link {
            display: flex !important;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            position: relative;
            transition: background 0.2s ease, color 0.2s ease;
            color: #e0e7ef !important;
            background: transparent !important;
            border-radius: 7px;
        }

        html body .dashboard-layout > aside.sidebar .menu-link:hover {
            background: #263f60 !important;
            color: #ffffff !important;
        }

        html body .dashboard-layout > aside.sidebar .menu-link.active {
            background: #344e70 !important;
            color: #ffffff !important;
        }

        .menu-icon {
            width: 19px;
            height: 19px;
            min-width: 19px;
            color: #bdc8d6;
            display: inline-flex;
            align-items: center;
            justify-content: center;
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

        .menu-link:hover .menu-icon,
        .menu-link.active .menu-icon {
            color: #ffffff;
        }

        .badge-notifikasi {
            margin-left: auto;
            float: none;
            background: #873b46;
            color: #ffffff;
            padding: 3px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: bold;
            min-width: 12px;
            text-align: center;
        }

        .logout-link {
            display: flex;
            align-items: center;
            gap: 11px;
            color: #e0e7ef !important;
            background: transparent !important;
        }

        .logout-link:hover {
            background: #873b46 !important;
            color: #ffffff !important;
        }

        .logout-icon {
            width: 18px;
            height: 18px;
            display: inline-flex;
        }

        .logout-icon svg {
            width: 18px;
            height: 18px;
            stroke: currentColor;
            fill: none;
            stroke-width: 1.8;
            stroke-linecap: round;
            stroke-linejoin: round;
        }

        /* IKON STATISTIK */
        .stat-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .stat-icon svg {
            width: 25px;
            height: 25px;
            stroke: currentColor;
            fill: none;
            stroke-width: 1.8;
            stroke-linecap: round;
            stroke-linejoin: round;
        }

        .stat-icon.green {
            background: #e8edf3 !important;
            color: #263f60 !important;
        }

        .stat-icon.blue {
            background: #e8edf3 !important;
            color: #344e70 !important;
        }

        .stat-icon.orange {
            background: #f4eddf !important;
            color: #a17c3d !important;
        }

        .stat-icon.red {
            background: #f3e7e9 !important;
            color: #873b46 !important;
        }

        /* TABEL MONITORING */
        .monitoring-container {
            width: 100%;
            overflow-x: auto;
        }

        .monitoring-table {
            width: 100%;
            min-width: 700px;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .monitoring-table th,
        .monitoring-table td {
            padding: 13px 10px;
            border-bottom: 1px solid #e6e9ee;
            text-align: left;
            vertical-align: middle;
            font-size: 12px;
            overflow-wrap: anywhere;
        }

        .monitoring-table th {
            background: #e9edf2;
            color: #344054;
            font-weight: 700;
            white-space: nowrap;
        }

        .monitoring-table tbody tr:hover {
            background: #f4f6f9;
        }

        .monitoring-table th:nth-child(1),
        .monitoring-table td:nth-child(1) {
            width: 6%;
            text-align: center;
        }

        .monitoring-table th:nth-child(2),
        .monitoring-table td:nth-child(2) {
            width: 18%;
        }

        .monitoring-table th:nth-child(3),
        .monitoring-table td:nth-child(3) {
            width: 24%;
        }

        .monitoring-table th:nth-child(4),
        .monitoring-table td:nth-child(4) {
            width: 16%;
            white-space: nowrap;
        }

        .monitoring-table th:nth-child(5),
        .monitoring-table td:nth-child(5) {
            width: 16%;
            white-space: nowrap;
        }

        .monitoring-table th:nth-child(6),
        .monitoring-table td:nth-child(6) {
            width: 20%;
            text-align: center;
        }

        /* STATUS PRIORITAS */
        .status {
            display: inline-block;
            max-width: 100%;
            padding: 6px 7px;
            border-radius: 6px;
            font-size: 9px;
            font-weight: bold;
            line-height: 1.3;
            text-align: center;
            white-space: normal;
            overflow-wrap: break-word;
        }

        .status-hari-ini {
            background: #263445;
            color: #ffffff;
        }

        .status-merah {
            background: #e41534;
            color: #ffffff;
        }

        .status-kuning {
            background: #f4ad09;
            color: #282d35;
        }

        .status-hijau {
            background: #00eb6e;
            color: #ffffff;
        }

        .status-aman {
            background: #ffffff;
            color: #344054;
            border: 1px solid #cbd2dc;
        }

        .status-verifikasi {
            background: #343a40;
            color: #ffffff;
        }

        .status-kosong {
            background: #eeeeee;
            color: #555555;
        }

        .lihat-semua {
            display: inline-block;
            margin-top: 15px;
            color: #263f60;
            text-decoration: none;
            font-weight: bold;
        }

        .lihat-semua:hover {
            color: #873b46;
        }

        .monitoring-empty {
            text-align: center !important;
            padding: 30px !important;
            color: #89939f;
        }

        /* LOGO RUTAN */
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

        @media (max-width: 768px) {
            .monitoring-table {
                min-width: 700px;
            }
        }
    </style>
</head>

<body>

<div class="dashboard-layout">

    <aside class="sidebar" style="background:#172b46 !important; background-color:#172b46 !important; background-image:none !important;">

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

            <a href="masa_penahanan.php" class="menu-link">
                <span class="menu-icon">
                    <svg viewBox="0 0 24 24">
                        <path d="M3 12a9 9 0 1 0 2.64-6.36L3 8"/>
                        <path d="M3 3v5h5"/>
                        <path d="M12 7v5l3 2"/>
                    </svg>
                </span>
                <span>Riwayat Perpanjangan</span>
            </a>

            <a href="laporan.php" class="menu-link">
                <span class="menu-icon">
                    <svg viewBox="0 0 24 24">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                        <path d="M14 2v6h6"/>
                        <path d="M8 13h8"/>
                        <path d="M8 17h8"/>
                    </svg>
                </span>
                <span>Laporan</span>
            </a>

            <p class="menu-label">PENGATURAN</p>

            <a href="pengguna.php" class="menu-link">
                <span class="menu-icon">
                    <svg viewBox="0 0 24 24">
                        <path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                        <circle cx="10" cy="7" r="4"/>
                        <path d="M20 8v6"/>
                        <path d="M17 11h6"/>
                    </svg>
                </span>
                <span>Manajemen Pengguna</span>
            </a>

        </div>

        <div class="sidebar-bottom">
            <a href="../auth/logout.php" class="logout-link">
                <span class="logout-icon">
                    <svg viewBox="0 0 24 24">
                        <path d="M10 17l5-5-5-5"/>
                        <path d="M15 12H3"/>
                        <path d="M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"/>
                    </svg>
                </span>
                <span>Keluar dari Sistem</span>
            </a>
        </div>

    </aside>

    <main class="main-content">

        <header class="topbar">
            <div>
                <h2>Dashboard</h2>
                <p>Ringkasan pengelolaan data tahanan</p>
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
                <h1>Selamat Datang, <?= $nama ?>!</h1>
                <p>Berikut ringkasan informasi pengelolaan data tahanan.</p>
            </div>
            <span class="role-label">ADMINISTRATOR</span>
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
                        <path d="M12 3 2.8 19a2 2 0 0 0 1.7 3h15a2 2 0 0 0 1.7-3L12 3z"/>
                        <path d="M12 9v4"/>
                        <path d="M12 17h.01"/>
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
                    <p>Menampilkan masa penahanan terbaru setiap tahanan.</p>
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
                            $sisaHari = (int)$row["sisa_hari"];

                            if ($sisaHari < 0) {
                                $classStatus = "status-verifikasi";
                                $labelStatus = "PERLU VERIFIKASI";
                            } elseif ($sisaHari === 0) {
                                $classStatus = "status-hari-ini";
                                $labelStatus = "KELUAR HARI INI";
                            } elseif ($sisaHari <= 2) {
                                $classStatus = "status-merah";
                                $labelStatus = "PRIORITAS TINGGI";
                            } elseif ($sisaHari <= 4) {
                                $classStatus = "status-kuning";
                                $labelStatus = "PRIORITAS SEDANG";
                            } elseif ($sisaHari <= 10) {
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
                                <td><?= $sisaHari ?> hari</td>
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
                                Belum ada data masa penahanan.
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
