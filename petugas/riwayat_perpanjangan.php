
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

$query = mysqli_query(
    $conn,
    "SELECT
        m.id_masa,
        m.id_tahanan,
        m.tanggal_mulai,
        m.tanggal_akhir,
        m.keterangan,
        m.created_at,
        t.kode_tahanan,
        t.nama,
        CASE
            WHEN m.id_masa = (
                SELECT MAX(m2.id_masa)
                FROM masa_penahanan m2
                WHERE m2.id_tahanan = m.id_tahanan
            ) THEN 'MASA PENAHANAN TERBARU'
            ELSE 'RIWAYAT PERPANJANGAN'
        END AS status_riwayat
     FROM masa_penahanan m
     INNER JOIN tahanan t ON m.id_tahanan = t.id_tahanan
     ORDER BY m.id_tahanan DESC, m.id_masa DESC"
);

if (!$query) {
    die("Gagal mengambil data riwayat: " . e(mysqli_error($conn)));
}

$dataRiwayat = [];
$totalRiwayat = 0;

while ($row = mysqli_fetch_assoc($query)) {
    $dataRiwayat[] = $row;

    if ($row["status_riwayat"] === "RIWAYAT PERPANJANGAN") {
        $totalRiwayat++;
    }
}

$totalData = count($dataRiwayat);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Riwayat Perpanjangan - Rutan Kelas IIB</title>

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

        .history-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 17px;
            margin-bottom: 25px;
        }

        .history-stat {
            background: #fff;
            padding: 22px;
            border-radius: 12px;
            border: 1px solid #edf0ef;
        }

        .history-stat h3 {
            font-size: 13px;
            color: #697586;
            font-weight: normal;
            margin-bottom: 10px;
        }

        .history-stat p {
            font-size: 28px;
            font-weight: bold;
            color: #172b46;
            margin: 0;
        }

        .history-table-wrapper {
            width: 100%;
            overflow-x: auto;
        }

        .history-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 950px;
        }

        .history-table th,
        .history-table td {
            padding: 13px 12px;
            border-bottom: 1px solid #edf0ef;
            text-align: left;
            font-size: 12px;
        }

        .history-table th {
            background: #f1f3f6;
            color: #344054;
            font-weight: 600;
            white-space: nowrap;
        }

        .history-table tbody tr:hover {
            background: #f8f9fb;
        }

        .history-badge {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: bold;
            background: #e8edf3;
            color: #263f60;
            white-space: nowrap;
        }

        .latest-badge {
            background: #f5e8ea;
            color: #873b46;
        }

        .empty-history {
            padding: 45px 15px;
            text-align: center;
            color: #89939f;
            font-size: 13px;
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

            <a href="masa_penahanan.php" class="menu-link">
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

            <a href="riwayat_perpanjangan.php" class="menu-link active">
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
                <h2>Riwayat Perpanjangan</h2>
                <p>Riwayat masa penahanan seluruh tahanan</p>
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
                <h1>Riwayat Perpanjangan Masa Penahanan</h1>
                <p>
                    Lihat seluruh catatan masa penahanan dan riwayat perpanjangannya.
                </p>
            </div>

            <span class="role-label">PETUGAS</span>
        </section>

        <section class="history-stats">

            <div class="history-stat">
                <h3>Total Data Masa Penahanan</h3>
                <p><?= $totalData; ?></p>
            </div>

            <div class="history-stat">
                <h3>Total Riwayat Perpanjangan</h3>
                <p><?= $totalRiwayat; ?></p>
            </div>

        </section>

        <section class="content-card">

            <div class="card-heading">
                <div>
                    <h3>Daftar Riwayat Masa Penahanan</h3>
                    <p>
                        Data ditampilkan berdasarkan catatan terbaru.
                        Petugas hanya memiliki akses untuk melihat.
                    </p>
                </div>
            </div>

            <?php if (empty($dataRiwayat)): ?>

                <div class="empty-history">
                    Belum ada data riwayat masa penahanan.
                </div>

            <?php else: ?>

                <div class="history-table-wrapper">

                    <table class="history-table">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Kode Tahanan</th>
                                <th>Nama Tahanan</th>
                                <th>Tanggal Mulai</th>
                                <th>Tanggal Akhir</th>
                                <th>Keterangan</th>
                                <th>Tanggal Pencatatan</th>
                                <th>Status Riwayat</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php $no = 1; ?>

                            <?php foreach ($dataRiwayat as $row): ?>

                                <tr>
                                    <td><?= $no++; ?></td>

                                    <td><?= e($row["kode_tahanan"]); ?></td>

                                    <td><?= e($row["nama"]); ?></td>

                                    <td>
                                        <?= date(
                                            "d-m-Y",
                                            strtotime($row["tanggal_mulai"])
                                        ); ?>
                                    </td>

                                    <td>
                                        <?= date(
                                            "d-m-Y",
                                            strtotime($row["tanggal_akhir"])
                                        ); ?>
                                    </td>

                                    <td><?= e($row["keterangan"] ?: "-"); ?></td>

                                    <td>
                                        <?= $row["created_at"]
                                            ? date(
                                                "d-m-Y H:i",
                                                strtotime($row["created_at"])
                                            )
                                            : "-"; ?>
                                    </td>

                                    <td>
                                        <?php if (
                                            $row["status_riwayat"] === "MASA PENAHANAN TERBARU"
                                        ): ?>

                                            <span class="history-badge latest-badge">
                                                MASA TERBARU
                                            </span>

                                        <?php else: ?>

                                            <span class="history-badge">
                                                RIWAYAT PERPANJANGAN
                                            </span>

                                        <?php endif; ?>
                                    </td>
                                </tr>

                            <?php endforeach; ?>

                        </tbody>
                    </table>

                </div>

            <?php endif; ?>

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
