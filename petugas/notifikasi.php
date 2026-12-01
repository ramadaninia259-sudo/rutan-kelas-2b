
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

/* Tandai notifikasi sudah dibaca */
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $idNotifikasi = filter_input(INPUT_POST, "id_notifikasi", FILTER_VALIDATE_INT);

    if ($idNotifikasi && $idNotifikasi > 0) {
        $stmt = mysqli_prepare(
            $conn,
            "UPDATE notifikasi
             SET status = 'dibaca'
             WHERE id_notifikasi = ?
             AND status = 'belum_dibaca'"
        );

        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "i", $idNotifikasi);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }
    }

    header("Location: notifikasi.php");
    exit;
}

/* Membuat notifikasi otomatis berdasarkan masa penahanan terbaru */
$queryPeringatan = mysqli_query(
    $conn,
    "SELECT
        t.id_tahanan,
        t.nama,
        t.kode_tahanan,
        m.tanggal_akhir,
        DATEDIFF(m.tanggal_akhir, CURDATE()) AS sisa_hari
     FROM tahanan t
     INNER JOIN masa_penahanan m
        ON m.id_masa = (
            SELECT MAX(m2.id_masa)
            FROM masa_penahanan m2
            WHERE m2.id_tahanan = t.id_tahanan
        )
     WHERE DATEDIFF(m.tanggal_akhir, CURDATE()) <= 2"
);

if ($queryPeringatan) {
    while ($data = mysqli_fetch_assoc($queryPeringatan)) {
        $sisaHari = (int)$data["sisa_hari"];

        if ($sisaHari < 0) {
            $judul = "PERLU VERIFIKASI";
            $keterangan = "Tanggal akhir masa penahanan telah terlewati. Segera lakukan verifikasi.";
        } elseif ($sisaHari === 0) {
            $judul = "KELUAR HARI INI";
            $keterangan = "Masa penahanan berakhir hari ini. Segera lakukan pemeriksaan.";
        } else {
            $judul = "PRIORITAS TINGGI";
            $keterangan = "Masa penahanan akan berakhir dalam " . $sisaHari . " hari.";
        }

        $pesan = $judul . "|" . $keterangan . "|Tanggal akhir: " .
            date("d-m-Y", strtotime($data["tanggal_akhir"]));

        $cek = mysqli_prepare(
            $conn,
            "SELECT id_notifikasi
             FROM notifikasi
             WHERE id_tahanan = ? AND pesan = ?
             LIMIT 1"
        );

        if ($cek) {
            mysqli_stmt_bind_param($cek, "is", $data["id_tahanan"], $pesan);
            mysqli_stmt_execute($cek);
            $hasilCek = mysqli_stmt_get_result($cek);
            $sudahAda = mysqli_num_rows($hasilCek) > 0;
            mysqli_stmt_close($cek);

            if (!$sudahAda) {
                $insert = mysqli_prepare(
                    $conn,
                    "INSERT INTO notifikasi (id_tahanan, pesan, status)
                     VALUES (?, ?, 'belum_dibaca')"
                );

                if ($insert) {
                    mysqli_stmt_bind_param($insert, "is", $data["id_tahanan"], $pesan);
                    mysqli_stmt_execute($insert);
                    mysqli_stmt_close($insert);
                }
            }
        }
    }
}

/* Mengambil seluruh notifikasi */
$queryNotifikasi = mysqli_query(
    $conn,
    "SELECT
        n.id_notifikasi,
        n.id_tahanan,
        n.pesan,
        n.tanggal_notifikasi,
        n.status,
        t.kode_tahanan,
        t.nama
     FROM notifikasi n
     LEFT JOIN tahanan t ON n.id_tahanan = t.id_tahanan
     ORDER BY
        CASE WHEN n.status = 'belum_dibaca' THEN 0 ELSE 1 END,
        n.tanggal_notifikasi DESC,
        n.id_notifikasi DESC"
);

if (!$queryNotifikasi) {
    die("Gagal mengambil notifikasi: " . e(mysqli_error($conn)));
}

$daftarNotifikasi = [];
$totalNotifikasi = 0;
$totalBelumDibaca = 0;

while ($row = mysqli_fetch_assoc($queryNotifikasi)) {
    $daftarNotifikasi[] = $row;
    $totalNotifikasi++;

    if ($row["status"] === "belum_dibaca") {
        $totalBelumDibaca++;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Notifikasi Petugas - Rutan Kelas IIB</title>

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

        .notification-stats {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 17px;
            margin-bottom: 25px;
        }

        .notification-stat {
            background: #fff;
            padding: 20px;
            border-radius: 12px;
            border: 1px solid #edf0ef;
        }

        .notification-stat p {
            color: #697586;
            font-size: 12px;
        }

        .notification-stat h2 {
            font-size: 26px;
            margin-top: 8px;
        }

        .notification-list {
            display: flex;
            flex-direction: column;
            gap: 15px;
            margin-top: 20px;
        }

        .notification-item {
            background: #fff;
            border: 1px solid #edf0ef;
            border-left: 5px solid #873b46;
            border-radius: 10px;
            padding: 20px;
        }

        .notification-item.read {
            border-left-color: #89939f;
            opacity: 0.85;
        }

        .notification-item h3 {
            font-size: 15px;
            margin-bottom: 12px;
            color: #263445;
        }

        .notification-item p {
            font-size: 13px;
            color: #697586;
            margin: 8px 0;
            line-height: 1.5;
        }

        .notification-meta {
            font-size: 11px;
            color: #89939f;
            margin-top: 12px;
        }

        .notification-status {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 6px;
            font-size: 10px;
            font-weight: bold;
            margin-top: 12px;
            background: #f5e8ea;
            color: #873b46;
        }

        .notification-status.read-status {
            background: #eeeeee;
            color: #555;
        }

        .btn-read {
            display: inline-block;
            margin-top: 12px;
            padding: 10px 14px;
            border: none;
            border-radius: 7px;
            background: #873b46;
            color: white;
            font-size: 12px;
            font-weight: bold;
            cursor: pointer;
        }

        .btn-read:hover {
            background: #682d36;
        }

        .empty-notification {
            text-align: center;
            padding: 45px 15px;
            color: #89939f;
            font-size: 13px;
        }

        @media (max-width: 700px) {
            .notification-stats {
                grid-template-columns: 1fr;
            }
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

            <a href="notifikasi.php" class="menu-link active">
                <span class="menu-icon">
                    <svg viewBox="0 0 24 24">
                        <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/>
                        <path d="M10 21h4"/>
                    </svg>
                </span>
                Notifikasi

                <?php if ($totalBelumDibaca > 0): ?>
                    <span class="badge-notifikasi">
                        <?= $totalBelumDibaca; ?>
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
                <h2>Notifikasi Petugas</h2>
                <p>Informasi peringatan masa penahanan</p>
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
                <h1>Daftar Notifikasi</h1>
                <p>
                    Pantau peringatan dan informasi masa penahanan.
                </p>
            </div>

            <span class="role-label">PETUGAS</span>
        </section>

        <section class="notification-stats">

            <div class="notification-stat">
                <p>Total Notifikasi</p>
                <h2><?= $totalNotifikasi; ?></h2>
            </div>

            <div class="notification-stat">
                <p>Belum Dibaca</p>
                <h2><?= $totalBelumDibaca; ?></h2>
            </div>

        </section>

        <section class="content-card">

            <div class="card-heading">
                <div>
                    <h3>Daftar Pemberitahuan</h3>
                    <p>
                        Notifikasi terbaru ditampilkan terlebih dahulu.
                    </p>
                </div>
            </div>

            <?php if (empty($daftarNotifikasi)): ?>

                <div class="empty-notification">
                    Belum ada notifikasi.
                </div>

            <?php else: ?>

                <div class="notification-list">

                    <?php foreach ($daftarNotifikasi as $row): ?>

                        <?php
                        $bagianPesan = explode("|", $row["pesan"]);

                        $judul = $bagianPesan[0] ?? "NOTIFIKASI";
                        $keterangan = $bagianPesan[1] ?? $row["pesan"];
                        $tanggalAkhir = $bagianPesan[2] ?? "";

                        $sudahDibaca = $row["status"] === "dibaca";
                        ?>

                        <div class="notification-item <?= $sudahDibaca ? 'read' : ''; ?>">

                            <h3><?= e($judul); ?></h3>

                            <p>
                                <strong>Kode Tahanan:</strong>
                                <?= e($row["kode_tahanan"] ?? "-"); ?>
                            </p>

                            <p>
                                <strong>Nama Tahanan:</strong>
                                <?= e($row["nama"] ?? "Data tahanan tidak ditemukan"); ?>
                            </p>

                            <p><?= e($keterangan); ?></p>

                            <?php if ($tanggalAkhir !== ""): ?>
                                <p><?= e($tanggalAkhir); ?></p>
                            <?php endif; ?>

                            <div class="notification-meta">
                                Diterima:
                                <?= e(
                                    $row["tanggal_notifikasi"]
                                        ? date("d-m-Y H:i", strtotime($row["tanggal_notifikasi"]))
                                        : "-"
                                ); ?>
                            </div>

                            <?php if ($sudahDibaca): ?>

                                <span class="notification-status read-status">
                                    SUDAH DIBACA
                                </span>

                            <?php else: ?>

                                <span class="notification-status">
                                    BELUM DIBACA
                                </span>

                                <form method="POST" action="notifikasi.php">
                                    <input
                                        type="hidden"
                                        name="id_notifikasi"
                                        value="<?= (int)$row["id_notifikasi"]; ?>"
                                    >

                                    <button type="submit" class="btn-read">
                                        Tandai Sudah Dibaca
                                    </button>
                                </form>

                            <?php endif; ?>

                        </div>

                    <?php endforeach; ?>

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
