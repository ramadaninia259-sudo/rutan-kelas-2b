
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

$sql = "
    SELECT
        t.id_tahanan,
        t.kode_tahanan,
        t.nama,
        t.nomor_registrasi,
        t.tanggal_masuk,
        t.keterangan,
        m.tanggal_mulai,
        m.tanggal_akhir,
        DATEDIFF(m.tanggal_akhir, CURDATE()) AS sisa_hari
    FROM tahanan t
    LEFT JOIN masa_penahanan m
        ON m.id_masa = (
            SELECT MAX(m2.id_masa)
            FROM masa_penahanan m2
            WHERE m2.id_tahanan = t.id_tahanan
        )
    ORDER BY t.id_tahanan DESC
";

$query = mysqli_query($conn, $sql);

if (!$query) {
    die("Gagal mengambil data laporan: " . mysqli_error($conn));
}

$dataLaporan = [];

while ($row = mysqli_fetch_assoc($query)) {
    $dataLaporan[] = $row;
}

$totalTahanan = count($dataLaporan);

function statusPenahanan($sisaHari) {
    if ($sisaHari === null) {
        return "BELUM ADA MASA PENAHANAN";
    }

    $sisaHari = (int)$sisaHari;

    if ($sisaHari < 0) {
        return "PERLU VERIFIKASI";
    } elseif ($sisaHari === 0) {
        return "KELUAR HARI INI";
    } elseif ($sisaHari <= 2) {
        return "PRIORITAS TINGGI";
    } elseif ($sisaHari <= 4) {
        return "PRIORITAS SEDANG";
    } elseif ($sisaHari <= 10) {
        return "PRIORITAS RENDAH";
    }

    return "AMAN";
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Data Tahanan</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f4f6f9;
            margin: 0;
            padding: 25px;
            color: #333;
        }

        .container {
            max-width: 1200px;
            margin: auto;
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 20px;
        }

        h2 {
            margin: 0 0 8px;
        }

        .info {
            color: #666;
            font-size: 14px;
        }

        .actions {
            display: flex;
            gap: 10px;
        }

        .btn {
            border: none;
            padding: 10px 15px;
            border-radius: 6px;
            text-decoration: none;
            cursor: pointer;
            font-size: 14px;
        }

        .btn-print {
            background: #198754;
            color: white;
        }

        .btn-back {
            background: #6c757d;
            color: white;
        }

        .summary {
            margin: 20px 0;
            padding: 15px;
            background: #eef4ff;
            border-left: 4px solid #2563eb;
            border-radius: 5px;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 1000px;
            font-size: 13px;
        }

        th, td {
            border: 1px solid #ddd;
            padding: 10px;
            text-align: left;
        }

        th {
            background: #1f3b57;
            color: white;
            text-align: center;
        }

        tbody tr:nth-child(even) {
            background: #f8f9fa;
        }

        .status {
            font-weight: bold;
            font-size: 11px;
        }

        .empty {
            text-align: center;
            padding: 25px;
            color: #777;
        }

        @media print {
            body {
                background: white;
                padding: 0;
            }

            .container {
                box-shadow: none;
                padding: 0;
                max-width: 100%;
            }

            .actions {
                display: none;
            }

            table {
                min-width: 0;
                font-size: 9px;
            }

            th, td {
                padding: 6px;
            }

            @page {
                size: landscape;
                margin: 12mm;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <div class="header">
        <div>
            <h2>Laporan Data Tahanan</h2>
            <div class="info">
                Rutan Kelas IIB | Dicetak oleh: <?= $nama ?>
            </div>
            <div class="info">
                Tanggal cetak: <?= date("d-m-Y H:i") ?>
            </div>
        </div>

        <div class="actions">
            <a href="dashboard.php" class="btn btn-back">Kembali</a>
            <button onclick="window.print()" class="btn btn-print">
                Cetak Laporan
            </button>
        </div>
    </div>

    <div class="summary">
        <strong>Total Data Tahanan:</strong>
        <?= $totalTahanan ?> orang
    </div>

    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Kode Tahanan</th>
                    <th>Nama Tahanan</th>
                    <th>Nomor Registrasi</th>
                    <th>Tanggal Masuk</th>
                    <th>Mulai Penahanan</th>
                    <th>Akhir Penahanan</th>
                    <th>Sisa Hari</th>
                    <th>Status</th>
                </tr>
            </thead>

            <tbody>
                <?php if ($totalTahanan > 0): ?>
                    <?php $no = 1; ?>
                    <?php foreach ($dataLaporan as $data): ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td><?= e($data["kode_tahanan"]) ?></td>
                            <td><?= e($data["nama"]) ?></td>
                            <td><?= e($data["nomor_registrasi"]) ?></td>
                            <td>
                                <?= $data["tanggal_masuk"]
                                    ? date("d-m-Y", strtotime($data["tanggal_masuk"]))
                                    : "-" ?>
                            </td>
                            <td>
                                <?= $data["tanggal_mulai"]
                                    ? date("d-m-Y", strtotime($data["tanggal_mulai"]))
                                    : "-" ?>
                            </td>
                            <td>
                                <?= $data["tanggal_akhir"]
                                    ? date("d-m-Y", strtotime($data["tanggal_akhir"]))
                                    : "-" ?>
                            </td>
                            <td>
                                <?= $data["sisa_hari"] !== null
                                    ? (int)$data["sisa_hari"] . " hari"
                                    : "-" ?>
                            </td>
                            <td class="status">
                                <?= e(statusPenahanan($data["sisa_hari"])) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="9" class="empty">
                            Belum ada data tahanan.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

</div>

</body>
</html>
