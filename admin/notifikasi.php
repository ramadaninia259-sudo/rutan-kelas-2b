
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

// Proses tombol Tandai Sudah Dibaca
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["id_notifikasi"])) {

    $idNotifikasi = (int)$_POST["id_notifikasi"];

    if ($idNotifikasi > 0) {
        $stmtUpdate = mysqli_prepare($conn, "
            UPDATE notifikasi
            SET status = 'dibaca'
            WHERE id_notifikasi = ?
              AND status = 'belum_dibaca'
        ");

        if (!$stmtUpdate) {
            die("Gagal menyiapkan perubahan notifikasi: " . mysqli_error($conn));
        }

        mysqli_stmt_bind_param($stmtUpdate, "i", $idNotifikasi);

        if (!mysqli_stmt_execute($stmtUpdate)) {
            die("Gagal mengubah status notifikasi: " . mysqli_stmt_error($stmtUpdate));
        }

        mysqli_stmt_close($stmtUpdate);
    }

    header("Location: notifikasi.php");
    exit;
}

// Mengambil masa penahanan terbaru setiap tahanan
$queryData = mysqli_query($conn, "
    SELECT
        t.id_tahanan,
        t.kode_tahanan,
        t.nama,
        mp.tanggal_akhir,
        DATEDIFF(mp.tanggal_akhir, CURDATE()) AS sisa_hari
    FROM tahanan t
    INNER JOIN (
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
    WHERE DATEDIFF(mp.tanggal_akhir, CURDATE()) <= 2
");

if (!$queryData) {
    die("Gagal mengambil data masa penahanan: " . mysqli_error($conn));
}

// Memeriksa notifikasi yang sudah pernah dibuat
$stmtCek = mysqli_prepare($conn, "
    SELECT id_notifikasi
    FROM notifikasi
    WHERE id_tahanan = ?
      AND pesan = ?
    LIMIT 1
");

if (!$stmtCek) {
    die("Gagal menyiapkan pemeriksaan notifikasi: " . mysqli_error($conn));
}

// Membuat notifikasi baru
$stmtTambah = mysqli_prepare($conn, "
    INSERT INTO notifikasi (id_tahanan, pesan, status)
    VALUES (?, ?, 'belum_dibaca')
");

if (!$stmtTambah) {
    die("Gagal menyiapkan pembuatan notifikasi: " . mysqli_error($conn));
}

// Membuat notifikasi otomatis
while ($row = mysqli_fetch_assoc($queryData)) {

    $sisaHari = (int)$row["sisa_hari"];

    if ($sisaHari < 0) {
        $judul = "PERLU VERIFIKASI";
        $keterangan = "Tanggal akhir masa penahanan telah terlewati. Data perlu diverifikasi.";
    } elseif ($sisaHari === 0) {
        $judul = "KELUAR HARI INI";
        $keterangan = "Masa penahanan berakhir hari ini.";
    } else {
        $judul = "PRIORITAS TINGGI";
        $keterangan = "Masa penahanan akan berakhir dalam " . $sisaHari . " hari.";
    }

    $tanggalAkhir = date("d-m-Y", strtotime($row["tanggal_akhir"]));

    $pesan = $judul . "|"
           . $keterangan . "|"
           . "Tanggal akhir: " . $tanggalAkhir;

    $idTahanan = (int)$row["id_tahanan"];

    mysqli_stmt_bind_param($stmtCek, "is", $idTahanan, $pesan);

    if (!mysqli_stmt_execute($stmtCek)) {
        die("Gagal memeriksa notifikasi: " . mysqli_stmt_error($stmtCek));
    }

    mysqli_stmt_store_result($stmtCek);

    $sudahAda = mysqli_stmt_num_rows($stmtCek) > 0;

    mysqli_stmt_free_result($stmtCek);

    if (!$sudahAda) {
        mysqli_stmt_bind_param($stmtTambah, "is", $idTahanan, $pesan);

        if (!mysqli_stmt_execute($stmtTambah)) {
            die("Gagal menyimpan notifikasi: " . mysqli_stmt_error($stmtTambah));
        }
    }
}

mysqli_stmt_close($stmtCek);
mysqli_stmt_close($stmtTambah);

// Mengambil seluruh notifikasi
$queryNotifikasi = mysqli_query($conn, "
    SELECT
        n.id_notifikasi,
        n.id_tahanan,
        n.pesan,
        n.tanggal_notifikasi,
        n.status,
        t.kode_tahanan,
        t.nama
    FROM notifikasi n
    INNER JOIN tahanan t ON n.id_tahanan = t.id_tahanan
    ORDER BY
        CASE
            WHEN n.status = 'belum_dibaca' THEN 0
            ELSE 1
        END ASC,
        n.tanggal_notifikasi DESC,
        n.id_notifikasi DESC
");

if (!$queryNotifikasi) {
    die("Gagal mengambil daftar notifikasi: " . mysqli_error($conn));
}

$totalNotifikasi = mysqli_num_rows($queryNotifikasi);

// Menghitung notifikasi belum dibaca
$queryBelumDibaca = mysqli_query($conn, "
    SELECT COUNT(*) AS total
    FROM notifikasi
    WHERE status = 'belum_dibaca'
");

if (!$queryBelumDibaca) {
    die("Gagal menghitung notifikasi belum dibaca: " . mysqli_error($conn));
}

$jumlahBelumDibaca = (int)mysqli_fetch_assoc($queryBelumDibaca)["total"];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Notifikasi Admin - Rutan Kelas IIB</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        :root {
            --navy: #172b46;
            --navy-light: #263f60;
            --maroon: #873b46;
            --text: #273446;
            --muted: #788494;
            --border: #e1e5eb;
        }

        /* SIDEBAR */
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
            display: flex;
            align-items: center;
            gap: 12px;
            border-bottom: 1px solid rgba(255,255,255,0.15);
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

        /* LOGO DAN NOTIFIKASI */
        .notification-container {
            display: grid;
            gap: 15px;
        }

        .notification-item {
            background: #ffffff;
            border: 1px solid #e1e5eb;
            border-left: 5px solid #873b46;
            border-radius: 8px;
            padding: 18px;
        }

        .notification-item.hari-ini {
            border-left-color: #263f60;
        }

        .notification-item.verifikasi {
            border-left-color: #52677d;
        }

        .notification-item.sudah-dibaca {
            border-left-color: #788494;
            opacity: 0.85;
        }

        .notification-item h3 {
            margin: 0 0 10px;
            font-size: 16px;
            color: #273446;
        }

        .notification-item p {
            margin: 6px 0;
            color: #555555;
        }

        .notification-count {
            margin-bottom: 20px;
            color: #666666;
        }

        .notification-empty {
            background: #ffffff;
            padding: 30px;
            text-align: center;
            border-radius: 8px;
            color: #666666;
        }

        .notification-badge {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 5px;
            font-size: 12px;
            font-weight: bold;
            color: #ffffff;
            background: #873b46;
        }

        .hari-ini .notification-badge {
            background: #263f60;
        }

        .verifikasi .notification-badge {
            background: #52677d;
        }

        .badge-dibaca {
            background: #788494;
        }

        .tombol-dibaca {
            display: inline-block;
            margin-top: 12px;
            padding: 9px 14px;
            border: none;
            border-radius: 6px;
            background: #172b46;
            color: #ffffff;
            font-size: 13px;
            font-weight: bold;
            cursor: pointer;
        }

        .tombol-dibaca:hover {
            background: #263f60;
        }

        .status-dibaca {
            display: inline-block;
            margin-top: 12px;
            color: #52677d;
            font-size: 13px;
            font-weight: bold;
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

            <a href="notifikasi.php" class="menu-link active">
                <span class="menu-icon">
                    <svg viewBox="0 0 24 24">
                        <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/>
                        <path d="M10 21h4"/>
                    </svg>
                </span>
                <span>Notifikasi</span>

                <?php if ($jumlahBelumDibaca > 0): ?>
                    <span class="badge-notifikasi">
                        <?= $jumlahBelumDibaca ?>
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
                ↪ Keluar dari Sistem
            </a>
        </div>

    </aside>

    <main class="main-content">

        <header class="topbar">
            <div>
                <h2>Notifikasi</h2>
                <p>Informasi masa penahanan yang memerlukan perhatian</p>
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
                <h1>Notifikasi Masa Penahanan</h1>
                <p>Daftar tahanan dengan kondisi masa penahanan yang perlu diperhatikan.</p>
            </div>

            <span class="role-label">ADMINISTRATOR</span>
        </section>

        <section class="content-card">

            <h3>Daftar Notifikasi</h3>

            <p class="notification-count">
                Total notifikasi: <strong><?= $totalNotifikasi ?></strong>
                |
                Belum dibaca: <strong><?= $jumlahBelumDibaca ?></strong>
            </p>

            <div class="notification-container">

                <?php if ($totalNotifikasi > 0): ?>

                    <?php while ($row = mysqli_fetch_assoc($queryNotifikasi)): ?>

                        <?php
                        $bagianPesan = explode("|", $row["pesan"], 3);

                        $judul = $bagianPesan[0] ?? "NOTIFIKASI";
                        $keterangan = $bagianPesan[1] ?? $row["pesan"];
                        $tanggalKeterangan = $bagianPesan[2] ?? "";

                        if ($judul === "KELUAR HARI INI") {
                            $kelas = "hari-ini";
                        } elseif ($judul === "PERLU VERIFIKASI") {
                            $kelas = "verifikasi";
                        } else {
                            $kelas = "";
                        }

                        $sudahDibaca = ($row["status"] === "dibaca");

                        if ($sudahDibaca) {
                            $kelas .= " sudah-dibaca";
                        }

                        $tanggalNotifikasi = !empty($row["tanggal_notifikasi"])
                            ? date("d-m-Y H:i", strtotime($row["tanggal_notifikasi"]))
                            : "-";
                        ?>

                        <div class="notification-item <?= e($kelas) ?>">

                            <h3><?= e($judul) ?></h3>

                            <span class="notification-badge <?= $sudahDibaca ? 'badge-dibaca' : '' ?>">
                                <?= $sudahDibaca ? "SUDAH DIBACA" : e($judul) ?>
                            </span>

                            <p>
                                <strong>Kode Tahanan:</strong>
                                <?= e($row["kode_tahanan"]) ?>
                            </p>

                            <p>
                                <strong>Nama Tahanan:</strong>
                                <?= e($row["nama"]) ?>
                            </p>

                            <p>
                                <strong>Keterangan:</strong>
                                <?= e($keterangan) ?>
                            </p>

                            <?php if ($tanggalKeterangan !== ""): ?>
                                <p>
                                    <strong><?= e($tanggalKeterangan) ?></strong>
                                </p>
                            <?php endif; ?>

                            <p>
                                <strong>Tanggal Notifikasi:</strong>
                                <?= e($tanggalNotifikasi) ?>
                            </p>

                            <?php if (!$sudahDibaca): ?>

                                <form method="POST" action="notifikasi.php">
                                    <input
                                        type="hidden"
                                        name="id_notifikasi"
                                        value="<?= (int)$row["id_notifikasi"] ?>"
                                    >

                                    <button type="submit" class="tombol-dibaca">
                                        Tandai Sudah Dibaca
                                    </button>
                                </form>

                            <?php else: ?>

                                <span class="status-dibaca">
                                    &#10004; Notifikasi sudah dibaca
                                </span>

                            <?php endif; ?>

                        </div>

                    <?php endwhile; ?>

                <?php else: ?>

                    <div class="notification-empty">
                        <h3>Tidak Ada Notifikasi</h3>
                        <p>Belum ada masa penahanan yang masuk ke dalam tiga kondisi notifikasi.</p>
                    </div>

                <?php endif; ?>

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
