
<?php
session_start();

if (!isset($_SESSION["id_user"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../auth/login.php");
    exit;
}

require_once __DIR__ . "/../config/database.php";

$error = "";

function tanggalValid($tanggal) {
    $date = DateTime::createFromFormat("!Y-m-d", $tanggal);
    return $date && $date->format("Y-m-d") === $tanggal;
}

$tahanan = mysqli_query($conn, "
    SELECT id_tahanan, kode_tahanan, nama
    FROM tahanan
    ORDER BY nama ASC
");

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $id_tahanan = (int)($_POST["id_tahanan"] ?? 0);
    $tanggal_mulai = trim($_POST["tanggal_mulai"] ?? "");
    $tanggal_akhir = trim($_POST["tanggal_akhir"] ?? "");
    $keterangan = trim($_POST["keterangan"] ?? "");

    if ($id_tahanan <= 0 || $tanggal_mulai === "" || $tanggal_akhir === "") {
        $error = "Semua data wajib harus diisi.";

    } elseif (!tanggalValid($tanggal_mulai) || !tanggalValid($tanggal_akhir)) {
        $error = "Format tanggal tidak valid.";

    } elseif ($tanggal_akhir < $tanggal_mulai) {
        $error = "Tanggal akhir tidak boleh lebih awal dari tanggal mulai.";

    } else {

        // Pastikan tahanan tersedia
        $cek = mysqli_prepare(
            $conn,
            "SELECT id_tahanan FROM tahanan WHERE id_tahanan = ?"
        );

        mysqli_stmt_bind_param($cek, "i", $id_tahanan);
        mysqli_stmt_execute($cek);

        $hasil = mysqli_stmt_get_result($cek);

        if (mysqli_num_rows($hasil) === 0) {
            $error = "Data tahanan tidak ditemukan.";

        } else {

            // Ambil tanggal akhir riwayat terakhir
            $riwayat = mysqli_prepare(
                $conn,
                "SELECT tanggal_akhir
                 FROM masa_penahanan
                 WHERE id_tahanan = ?
                 ORDER BY tanggal_akhir DESC, id_masa DESC
                 LIMIT 1"
            );

            mysqli_stmt_bind_param($riwayat, "i", $id_tahanan);
            mysqli_stmt_execute($riwayat);

            $hasilRiwayat = mysqli_stmt_get_result($riwayat);
            $dataRiwayat = mysqli_fetch_assoc($hasilRiwayat);

            if (
                $dataRiwayat &&
                $tanggal_mulai <= $dataRiwayat["tanggal_akhir"]
            ) {
                $error = "Tanggal mulai harus setelah tanggal akhir masa penahanan sebelumnya.";

            } else {

                $stmt = mysqli_prepare(
                    $conn,
                    "INSERT INTO masa_penahanan
                    (id_tahanan, tanggal_mulai, tanggal_akhir, keterangan)
                    VALUES (?, ?, ?, ?)"
                );

                mysqli_stmt_bind_param(
                    $stmt,
                    "isss",
                    $id_tahanan,
                    $tanggal_mulai,
                    $tanggal_akhir,
                    $keterangan
                );

                if (mysqli_stmt_execute($stmt)) {
                    mysqli_stmt_close($stmt);
                    mysqli_stmt_close($riwayat);
                    mysqli_stmt_close($cek);

                    header("Location: masa_penahanan.php?pesan=berhasil");
                    exit;
                } else {
                    $error = "Gagal menyimpan data masa penahanan.";
                }

                mysqli_stmt_close($stmt);
            }

            mysqli_stmt_close($riwayat);
        }

        mysqli_stmt_close($cek);
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Masa Penahanan</title>
    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        .content {
            max-width: 700px;
            margin: 30px auto;
            padding: 25px;
        }

        .form-container {
            background: white;
            padding: 25px;
            border-radius: 8px;
        }

        .form-group {
            margin-bottom: 18px;
        }

        .form-group label {
            display: block;
            margin-bottom: 7px;
            font-weight: bold;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 5px;
            box-sizing: border-box;
        }

        .btn-simpan {
            padding: 10px 18px;
            background: #198754;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }

        .btn-kembali {
            display: inline-block;
            margin-left: 8px;
            color: #333;
            text-decoration: none;
        }

        .error {
            background: #f8d7da;
            color: #842029;
            padding: 12px;
            margin-bottom: 15px;
            border-radius: 5px;
        }
    </style>
</head>

<body>

<div class="content">
    <h2>Tambah Masa Penahanan</h2>

    <div class="form-container">

        <?php if ($error !== ""): ?>
            <div class="error">
                <?= htmlspecialchars($error, ENT_QUOTES, "UTF-8") ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <div class="form-group">
                <label for="id_tahanan">Pilih Tahanan *</label>

                <select name="id_tahanan" id="id_tahanan" required>
                    <option value="">-- Pilih Tahanan --</option>

                    <?php while ($row = mysqli_fetch_assoc($tahanan)): ?>
                        <option value="<?= (int)$row["id_tahanan"] ?>"
                            <?= (isset($_POST["id_tahanan"]) &&
                            (int)$_POST["id_tahanan"] === (int)$row["id_tahanan"])
                            ? "selected" : "" ?>>

                            <?= htmlspecialchars(
                                $row["kode_tahanan"] . " - " . $row["nama"],
                                ENT_QUOTES,
                                "UTF-8"
                            ) ?>

                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="tanggal_mulai">Tanggal Mulai Penahanan *</label>

                <input
                    type="date"
                    name="tanggal_mulai"
                    id="tanggal_mulai"
                    value="<?= htmlspecialchars($_POST["tanggal_mulai"] ?? "") ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label for="tanggal_akhir">Tanggal Expirasi *</label>

                <input
                    type="date"
                    name="tanggal_akhir"
                    id="tanggal_akhir"
                    value="<?= htmlspecialchars($_POST["tanggal_akhir"] ?? "") ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label for="keterangan">Keterangan</label>

                <textarea
                    name="keterangan"
                    id="keterangan"
                    rows="4"
                ><?= htmlspecialchars($_POST["keterangan"] ?? "") ?></textarea>
            </div>

            <button type="submit" class="btn-simpan">
                Simpan
            </button>

            <a href="masa_penahanan.php" class="btn-kembali">
                Kembali
            </a>

        </form>
    </div>
</div>

</body>
</html>
