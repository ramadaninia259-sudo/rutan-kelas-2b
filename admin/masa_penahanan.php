
<?php
session_start();

if (!isset($_SESSION["id_user"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../auth/login.php");
    exit;
}

require_once __DIR__ . "/../config/database.php";

// Mengamankan output HTML
function e($value) {
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}

// Mengambil SATU masa penahanan terbaru untuk setiap tahanan
$sql = "
    SELECT
        mp.*,
        t.kode_tahanan,
        t.nama,
        DATEDIFF(mp.tanggal_akhir, CURDATE()) AS sisa_hari
    FROM masa_penahanan mp

    INNER JOIN tahanan t
        ON mp.id_tahanan = t.id_tahanan

    INNER JOIN (
        SELECT
            id_tahanan,
            MAX(id_masa) AS id_masa_terbaru
        FROM masa_penahanan
        GROUP BY id_tahanan
    ) terbaru
        ON mp.id_tahanan = terbaru.id_tahanan
        AND mp.id_masa = terbaru.id_masa_terbaru

    ORDER BY mp.id_masa DESC
";

$query = mysqli_query($conn, $sql);

if (!$query) {
    die("Gagal mengambil data masa penahanan: " . e(mysqli_error($conn)));
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Monitoring Masa Penahanan - Rutan Kelas IIB</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        .content {
            padding: 25px;
        }

        .table-container {
            overflow-x: auto;
            background: white;
            padding: 20px;
            border-radius: 8px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 1100px;
        }

        th, td {
            padding: 12px;
            border-bottom: 1px solid #ddd;
            text-align: left;
            white-space: nowrap;
        }

        th {
            background: #f2f2f2;
        }

        .btn-tambah {
            display: inline-block;
            padding: 9px 13px;
            background: #198754;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            margin-bottom: 15px;
        }

        .pesan {
            padding: 12px;
            margin-bottom: 15px;
            border-radius: 5px;
            background: #e8f5e9;
        }

        .status {
            display: inline-block;
            padding: 8px 12px;
            border-radius: 7px;
            font-weight: bold;
            text-align: center;
        }

        .status-hari-ini {
            background: #212529;
            color: white;
        }

        .status-merah {
            background: #dc3545;
            color: white;
        }

        .status-kuning {
            background: #ffc107;
            color: #212529;
        }

        .status-hijau {
            background: #198754;
            color: white;
        }

        .status-aman {
            background: white;
            color: #333333;
            border: 1px solid #dddddd;
        }

        .status-verifikasi {
            background: #343a40;
            color: white;
        }
    </style>
</head>

<body>

<div class="content">

    <h2>Monitoring Masa Penahanan</h2>

    <?php if (isset($_GET["pesan"]) && $_GET["pesan"] === "berhasil"): ?>
        <div class="pesan">
            Data masa penahanan berhasil ditambahkan.
        </div>
    <?php endif; ?>

    <a href="tambah_masa_penahanan.php" class="btn-tambah">
        + Tambah Masa Penahanan
    </a>

    <div class="table-container">

        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Kode Tahanan</th>
                    <th>Nama Tahanan</th>
                    <th>Tanggal Mulai</th>
                    <th>Tanggal Akhir</th>
                    <th>Sisa Hari</th>
                    <th>Status Masa Penahanan</th>
                    <th>Keterangan</th>
                </tr>
            </thead>

            <tbody>

                <?php if (mysqli_num_rows($query) > 0): ?>

                    <?php $no = 1; ?>

                    <?php while ($row = mysqli_fetch_assoc($query)): ?>

                        <?php
                        $tanggalMulai = !empty($row["tanggal_mulai"])
                            ? date("d-m-Y", strtotime($row["tanggal_mulai"]))
                            : "-";

                        $tanggalAkhir = !empty($row["tanggal_akhir"])
                            ? date("d-m-Y", strtotime($row["tanggal_akhir"]))
                            : "-";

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
                        ?>

                        <tr>
                            <td><?= $no++ ?></td>
                            <td><?= e($row["kode_tahanan"]) ?></td>
                            <td><?= e($row["nama"]) ?></td>
                            <td><?= e($tanggalMulai) ?></td>
                            <td><?= e($tanggalAkhir) ?></td>
                            <td><?= e($sisaHari) ?> hari</td>
                            <td>
                                <span class="status <?= e($classStatus) ?>">
                                    <?= e($labelStatus) ?>
                                </span>
                            </td>
                            <td><?= e($row["keterangan"]) ?: "-" ?></td>
                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="8" style="text-align:center;">
                            Belum ada data masa penahanan.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>
        </table>

    </div>

</div>

</body>
</html>
