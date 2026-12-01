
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

$jumlahNotifikasi = 0;

if ($queryJumlahNotifikasi) {
    $dataNotifikasi = mysqli_fetch_assoc($queryJumlahNotifikasi);
    $jumlahNotifikasi = (int)($dataNotifikasi["total"] ?? 0);
}

$sql = "
    SELECT
        t.id_tahanan,
        t.kode_tahanan,
        t.nama,
        t.nomor_registrasi,
        t.tanggal_masuk,
        t.jenis_kelamin,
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
    ORDER BY t.id_tahanan DESC
";

$query = mysqli_query($conn, $sql);

if (!$query) {
    die("Gagal mengambil data tahanan: " . mysqli_error($conn));
}

$totalTahanan = mysqli_num_rows($query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Data Tahanan - Petugas</title>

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

        /* IKON SIDEBAR */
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
            background: #873b46;
            color: #ffffff;
            padding: 3px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: bold;
            min-width: 12px;
            text-align: center;
        }

        .content-card {
            overflow: hidden;
        }

        .table-container {
            overflow-x: auto;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 950px;
        }

        .data-table th,
        .data-table td {
            padding: 12px;
            border-bottom: 1px solid #ddd;
            text-align: left;
        }

        .data-table th {
            background: #f2f2f2;
        }

        .total-info {
            margin-bottom: 18px;
            color: #555;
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
            background: #f00024;
            color: white;
        }

        .status-kuning {
            background: #fce300;
            color: #273446;
        }

        .status-hijau {
            background: #16bc37;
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

        .empty-data {
            text-align: center !important;
            padding: 30px !important;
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

            <a href="dashboard.php" class="menu-link">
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

            <a href="tahanan.php" class="menu-link active">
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
                <h2>Data Tahanan</h2>
                <p>Informasi data tahanan yang terdaftar</p>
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
                <h1>Data Tahanan</h1>
                <p>Petugas dapat melihat informasi data tahanan.</p>
            </div>

            <span class="role-label">PETUGAS</span>
        </section>

        <section class="content-card">

            <div class="card-heading">
                <div>
                    <h3>Daftar Data Tahanan</h3>
                    <p>Informasi tahanan dan masa penahanan terbaru.</p>
                </div>
            </div>

            <p class="total-info">
                Total data tahanan:
                <strong><?= $totalTahanan ?></strong>
            </p>

            <div class="table-container">

                <table class="data-table">

                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Kode Tahanan</th>
                            <th>Nama Tahanan</th>
                            <th>Jenis Kelamin</th>
                            <th>Nomor Registrasi</th>
                            <th>Tanggal Masuk</th>
                            <th>Tanggal Akhir</th>
                            <th>Sisa Hari</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if ($totalTahanan > 0): ?>

                        <?php $no = 1; ?>

                        <?php while ($row = mysqli_fetch_assoc($query)): ?>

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

                            $tanggalMasuk = !empty($row["tanggal_masuk"])
                                ? date("d-m-Y", strtotime($row["tanggal_masuk"]))
                                : "-";

                            $tanggalAkhir = !empty($row["tanggal_akhir"])
                                ? date("d-m-Y", strtotime($row["tanggal_akhir"]))
                                : "-";
                            ?>

                            <tr>
                                <td><?= $no++ ?></td>
                                <td><?= e($row["kode_tahanan"]) ?></td>
                                <td><?= e($row["nama"]) ?></td>
                                <td><?= e($row["jenis_kelamin"] ?: "-") ?></td>
                                <td><?= e($row["nomor_registrasi"] ?: "-") ?></td>
                                <td><?= e($tanggalMasuk) ?></td>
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
                            <td colspan="9" class="empty-data">
                                Belum ada data tahanan.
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
