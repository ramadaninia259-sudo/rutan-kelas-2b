
<?php
session_start();

if (
    !isset($_SESSION["id_user"]) ||
    !isset($_SESSION["role"]) ||
    $_SESSION["role"] !== "petugas"
) {
    header("Location: ../auth/login.php");
    exit;
}

require_once __DIR__ . "/../config/database.php";

function e($value) {
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}

$nama = $_SESSION["nama"] ?? "Petugas";

// Menghitung jumlah notifikasi yang belum dibaca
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

// Mengambil hanya masa penahanan terbaru setiap tahanan
$query = mysqli_query($conn, "
    SELECT
        mp.id_masa,
        mp.id_tahanan,
        t.kode_tahanan,
        t.nama,
        mp.tanggal_mulai,
        mp.tanggal_akhir,
        mp.keterangan,
        DATEDIFF(mp.tanggal_akhir, CURDATE()) AS sisa_hari
    FROM masa_penahanan mp
    INNER JOIN tahanan t
        ON mp.id_tahanan = t.id_tahanan
    WHERE mp.id_masa = (
        SELECT MAX(m2.id_masa)
        FROM masa_penahanan m2
        WHERE m2.id_tahanan = mp.id_tahanan
    )
    ORDER BY mp.id_tahanan DESC
");

if (!$query) {
    die("Gagal mengambil data masa penahanan: " . e(mysqli_error($conn)));
}

$totalRiwayat = mysqli_num_rows($query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Monitoring Penahanan - Petugas</title>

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

        .menu-link {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .menu-icon {
            width: 20px;
            height: 20px;
            min-width: 20px;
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

        .badge-notifikasi {
            display: inline-block;
            margin-left: auto;
            padding: 2px 7px;
            border-radius: 20px;
            background: #873b46;
            color: #ffffff;
            font-size: 11px;
            font-weight: bold;
            line-height: 1.5;
            vertical-align: middle;
        }

        .content-card {
            overflow: hidden;
        }

        .table-container {
            width: 100%;
            overflow-x: auto;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 1000px;
        }

        .data-table th,
        .data-table td {
            padding: 12px;
            border-bottom: 1px solid #edf0ef;
            text-align: left;
            font-size: 12px;
        }

        .data-table th {
            background: #f5f7f6;
            color: #344054;
            white-space: nowrap;
        }

        .data-table tbody tr:hover {
            background: #f9fbfa;
        }

        .total-info {
            margin: 18px 0;
            color: #697586;
            font-size: 13px;
        }

        .status {
            display: inline-block;
            padding: 7px 11px;
            border-radius: 7px;
            font-size: 11px;
            font-weight: bold;
            text-align: center;
            white-space: nowrap;
        }

        .status-hari-ini {
            background: #212529;
            color: white;
        }

        .status-merah {
            background: #ff0328;
            color: white;
        }

        .status-kuning {
            background: #14d354;
            color: #273446;
        }

        .status-hijau {
            background: #52677d;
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

        .empty-data {
            text-align: center !important;
            padding: 35px !important;
            color: #89939f;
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
                Dashboard
            </a>

            <a href="tahanan.php" class="menu-link">
                <span class="menu-icon">
                    <svg viewBox="0 0 24 24">
                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                        <circle cx="9" cy="7" r="4"/>
                        <path d="M22 21v-2a4 4 0 0 0-3-3.87"/>
                        <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                    </svg>
                </span>
                Data Tahanan
            </a>

            <a href="masa_penahanan.php" class="menu-link active">
                <span class="menu-icon">
                    <svg viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="9"/>
                        <path d="M12 7v5l3 2"/>
                    </svg>
                </span>
                Monitoring Penahanan
            </a>

            <a href="notifikasi.php" class="menu-link">
                <span class="menu-icon">
                    <svg viewBox="0 0 24 24">
                        <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/>
                        <path d="M10 21h4"/>
                    </svg>
                </span>
                Notifikasi

                <?php if ($jumlahNotifikasi > 0): ?>
                    <span class="badge-notifikasi">
                        <?= $jumlahNotifikasi; ?>
                    </span>
                <?php endif; ?>
            </a>

            <a href="riwayat_perpanjangan.php" class="menu-link">
                <span class="menu-icon">
                    <svg viewBox="0 0 24 24">
                        <path d="M3 12a9 9 0 1 0 3-6.7L3 8"/>
                        <path d="M3 3v5h5"/>
                        <path d="M12 7v5l3 2"/>
                    </svg>
                </span>
                Riwayat Perpanjangan
            </a>

        </div>

        <div class="sidebar-bottom">
            <a href="../auth/logout.php" class="logout-link"
               onclick="return confirm('Apakah Anda yakin ingin keluar?')">

                <span class="menu-icon">
                    <svg viewBox="0 0 24 24">
                        <path d="M10 17l5-5-5-5"/>
                        <path d="M15 12H3"/>
                        <path d="M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"/>
                    </svg>
                </span>

                Keluar dari Sistem
            </a>
        </div>

    </aside>

    <main class="main-content">

        <header class="topbar">
            <div>
                <h2>Monitoring Penahanan</h2>
                <p>Informasi masa penahanan terbaru setiap tahanan</p>
            </div>

            <div class="user-info">
                <div class="user-avatar">P</div>
                <div>
                    <strong><?= e($nama); ?></strong>
                    <span>Petugas</span>
                </div>
            </div>
        </header>

        <section class="welcome-section">
            <div>
                <h1>Monitoring Masa Penahanan</h1>
                <p>
                    Menampilkan masa penahanan terbaru setiap tahanan.
                </p>
            </div>

            <span class="role-label">PETUGAS</span>
        </section>

        <section class="content-card">

            <div class="card-heading">
                <div>
                    <h3>Daftar Masa Penahanan</h3>
                    <p>
                        Pantau tanggal akhir dan status prioritas masa penahanan terbaru.
                    </p>
                </div>
            </div>

            <p class="total-info">
                Total tahanan yang dimonitor:
                <strong><?= $totalRiwayat; ?></strong>
            </p>

            <div class="table-container">

                <table class="data-table">

                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Kode Tahanan</th>
                            <th>Nama Tahanan</th>
                            <th>Tanggal Mulai</th>
                            <th>Tanggal Akhir</th>
                            <th>Sisa Hari</th>
                            <th>Status Prioritas</th>
                            <th>Keterangan</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if ($totalRiwayat > 0): ?>

                        <?php $no = 1; ?>

                        <?php while ($row = mysqli_fetch_assoc($query)): ?>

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

                            $tanggalMulai = !empty($row["tanggal_mulai"])
                                ? date("d-m-Y", strtotime($row["tanggal_mulai"]))
                                : "-";

                            $tanggalAkhir = !empty($row["tanggal_akhir"])
                                ? date("d-m-Y", strtotime($row["tanggal_akhir"]))
                                : "-";
                            ?>

                            <tr>
                                <td><?= $no++; ?></td>
                                <td><?= e($row["kode_tahanan"]); ?></td>
                                <td><?= e($row["nama"]); ?></td>
                                <td><?= e($tanggalMulai); ?></td>
                                <td><?= e($tanggalAkhir); ?></td>
                                <td><?= $sisaHari; ?> hari</td>

                                <td>
                                    <span class="status <?= e($classStatus); ?>">
                                        <?= e($labelStatus); ?>
                                    </span>
                                </td>

                                <td><?= e($row["keterangan"] ?: "-"); ?></td>
                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="8" class="empty-data">
                                Belum ada data masa penahanan.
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
