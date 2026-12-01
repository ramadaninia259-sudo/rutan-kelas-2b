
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

// Mengambil data tahanan dan masa penahanan terbaru
$sql = "
    SELECT
        t.id_tahanan,
        t.kode_tahanan,
        t.nama,
        t.nomor_registrasi,
        t.tanggal_masuk,
        t.tanggal_lahir,
        t.keterangan,
        mp.tanggal_akhir,

        CASE
            WHEN mp.tanggal_akhir IS NOT NULL
            THEN DATEDIFF(mp.tanggal_akhir, CURDATE())
            ELSE NULL
        END AS sisa_hari,

        CASE
            WHEN t.tanggal_lahir IS NOT NULL
            THEN TIMESTAMPDIFF(YEAR, t.tanggal_lahir, CURDATE())
            ELSE NULL
        END AS umur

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

    ORDER BY
        CASE
            WHEN mp.tanggal_akhir IS NULL THEN 1
            ELSE 0
        END ASC,
        DATEDIFF(mp.tanggal_akhir, CURDATE()) ASC,
        t.id_tahanan DESC
";

$query = mysqli_query($conn, $sql);

if (!$query) {
    die("Gagal mengambil data: " . mysqli_error($conn));
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Data Tahanan - Rutan Kelas IIB</title>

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
            min-width: 1200px;
        }

        th, td {
            padding: 14px;
            border-bottom: 1px solid #ddd;
            text-align: left;
            white-space: nowrap;
        }

        th {
            background: #f2f2f2;
        }

        .btn-tambah,
        .btn-edit,
        .btn-hapus {
            display: inline-block;
            padding: 8px 12px;
            border-radius: 5px;
            color: white;
            text-decoration: none;
            border: none;
            cursor: pointer;
            font-size: 14px;
        }

        .btn-tambah {
            background: #198754;
            margin-bottom: 15px;
        }

        .btn-edit {
            background: #0d6efd;
        }

        .btn-hapus {
            background: #dc3545;
        }

        .pesan {
            padding: 12px;
            margin-bottom: 15px;
            border-radius: 5px;
            background: #e8f5e9;
        }

        .aksi {
            display: flex;
            gap: 6px;
            align-items: center;
        }

        .aksi form {
            margin: 0;
        }

        /* Tampilan status */
        .status {
            display: inline-block;
            padding: 9px 15px;
            border-radius: 8px;
            font-weight: bold;
            text-align: center;
            min-width: 75px;
        }

        /* Sisa 0 hari */
        .status-hari-ini {
            background-color: #000000;
            color: white;
        }

        /* Sisa 1 sampai 2 hari */
        .status-merah {
            background-color: #e40f25;
            color: white;
        }

        /* Sisa 3 sampai 4 hari */
        .status-kuning {
            background-color: #ffbf00;
            color: #212529;
        }

        /* Sisa 5 sampai 10 hari */
        .status-hijau {
            background-color: #03ff8a;
            color: white;
        }

        /* Sisa lebih dari 10 hari */
        .status-aman {
            background-color: white;
            color: #6c6b6b;
            border: 1px solid #ddd;
        }

        /* Sudah melewati tanggal akhir */
        .status-verifikasi {
            background-color: #343a40;
            color: white;
        }

        /* Belum memiliki data masa penahanan */
        .status-kosong {
            background-color: #eeeeee;
            color: #555;
        }
    </style>
</head>

<body>

<div class="content">

    <h2>Data Tahanan</h2>

    <?php if (isset($_GET["pesan"])): ?>

        <?php if ($_GET["pesan"] === "berhasil"): ?>
            <div class="pesan">
                Data tahanan berhasil ditambahkan.
            </div>

        <?php elseif ($_GET["pesan"] === "diubah"): ?>
            <div class="pesan">
                Data tahanan berhasil diperbarui.
            </div>

        <?php elseif ($_GET["pesan"] === "dihapus"): ?>
            <div class="pesan">
                Data tahanan berhasil dihapus.
            </div>

       

        <?php elseif ($_GET["pesan"] === "gagal"): ?>
            <div class="pesan">
                Data gagal dihapus atau permintaan tidak valid.
            </div>
        <?php endif; ?>

    <?php endif; ?>

    <a href="tambah_tahanan.php" class="btn-tambah">
        + Tambah Tahanan
    </a>

    <div class="table-container">

        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Kode Tahanan</th>
                    <th>Nama Tahanan</th>
                    <th>Umur</th>
                    <th>Nomor Registrasi</th>
                    <th>Tanggal Masuk</th>
                    <th>Tanggal Akhir</th>
                    <th>Sisa Hari</th>
                    <th>Status Prioritas</th>
                    <th>Keterangan</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>

            <?php if (mysqli_num_rows($query) > 0): ?>

                <?php $no = 1; ?>

                <?php while ($row = mysqli_fetch_assoc($query)): ?>

                    <?php
                    $sisaHari = $row["sisa_hari"];

                    // Menentukan status berdasarkan sisa hari
                    if ($sisaHari === null) {

                        $classStatus = "status-kosong";
                        $labelStatus = "BELUM ADA DATA";

                    } elseif ((int)$sisaHari < 0) {

                        $classStatus = "status-verifikasi";
                        $labelStatus = " ";

                    } elseif ((int)$sisaHari === 0) {

                        $classStatus = "status-hari-ini";
                        $labelStatus = "KELUAR HARI INI";

                    } elseif ((int)$sisaHari >= 1 && (int)$sisaHari <= 2) {

                        $classStatus = "status-merah";
                        $labelStatus = "";

                    } elseif ((int)$sisaHari >= 3 && (int)$sisaHari <= 4) {

                        $classStatus = "status-kuning";
                        $labelStatus = "";

                    } elseif ((int)$sisaHari >= 5 && (int)$sisaHari <= 10) {

                        $classStatus = "status-hijau";
                        $labelStatus = "";

                    } else {

                        $classStatus = "status-aman";
                        $labelStatus = "-";
                    }

                    // Format tanggal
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

                        <td>
                            <?= $row["umur"] !== null
                                ? e($row["umur"]) . " tahun"
                                : "-" ?>
                        </td>

                        <td>
                            <?= e($row["nomor_registrasi"]) ?: "-" ?>
                        </td>

                        <td><?= e($tanggalMasuk) ?></td>

                        <td><?= e($tanggalAkhir) ?></td>

                        <td>
                            <?php if ($sisaHari !== null): ?>
                                <?= e($sisaHari) ?> hari
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>

                        <td>
                            <span class="status <?= e($classStatus) ?>">
                                <?= e($labelStatus) ?>
                            </span>
                        </td>

                        <td>
                            <?= e($row["keterangan"]) ?: "-" ?>
                        </td>

                        <td>
                            <div class="aksi">

                                <a
                                    href="edit_tahanan.php?id=<?= (int)$row["id_tahanan"] ?>"
                                    class="btn-edit">
                                    Edit
                                </a>

                                <form
                                    action="/rutan_kelas_2b/admin/hapus_tahanan.php"
                                    method="POST"
                                    onsubmit="return confirm('Yakin ingin menghapus data tahanan ini?');">

                                    <input
                                        type="hidden"
                                        name="id_tahanan"
                                        value="<?= (int)$row["id_tahanan"] ?>">

                                    <button type="submit" class="btn-hapus">
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>

                <?php endwhile; ?>

            <?php else: ?>

                <tr>
                    <td colspan="11" style="text-align:center;">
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