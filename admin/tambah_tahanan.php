
<?php
session_start();

if (!isset($_SESSION["id_user"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../auth/login.php");
    exit;
}

require_once __DIR__ . "/../config/database.php";

$error = "";

function tanggalValid($tanggal) {
    if ($tanggal === "") {
        return false;
    }

    $date = DateTime::createFromFormat("!Y-m-d", $tanggal);

    return $date && $date->format("Y-m-d") === $tanggal;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Identitas tahanan
    $kode = trim($_POST["kode_tahanan"] ?? "");
    $nama = trim($_POST["nama"] ?? "");
    $nomor = trim($_POST["nomor_registrasi"] ?? "");
    $tanggal = trim($_POST["tanggal_masuk"] ?? "");
    $keterangan = trim($_POST["keterangan"] ?? "");

    $tempatLahir = trim($_POST["tempat_lahir"] ?? "");
    $tanggalLahir = trim($_POST["tanggal_lahir"] ?? "");
    $alamat = trim($_POST["alamat"] ?? "");
    $nik = trim($_POST["nik"] ?? "");
    $jenisKelamin = trim($_POST["jenis_kelamin"] ?? "");
    $kebangsaan = trim($_POST["kebangsaan"] ?? "");
    $perkara = trim($_POST["perkara"] ?? "");
    $pidana = trim($_POST["pidana"] ?? "");

    // Tanggal expirasi
    $tanggalExpirasi = trim($_POST["tanggal_expirasi"] ?? "");

    if ($tanggalLahir === "") {
        $tanggalLahir = null;
    }

    if ($jenisKelamin === "") {
        $jenisKelamin = null;
    }

    // Validasi data
    if ($kode === "" || $nama === "" || $tanggal === "" || $tanggalExpirasi === "") {

        $error = "Kode, nama, tanggal masuk, dan tanggal expirasi wajib diisi.";

    } elseif (!tanggalValid($tanggal)) {

        $error = "Format tanggal masuk tidak valid.";

    } elseif (!tanggalValid($tanggalExpirasi)) {

        $error = "Format tanggal expirasi tidak valid.";

    } elseif ($tanggalExpirasi < $tanggal) {

        $error = "Tanggal expirasi tidak boleh lebih awal dari tanggal masuk.";

    } elseif (
        $tanggalLahir !== null &&
        !tanggalValid($tanggalLahir)
    ) {

        $error = "Format tanggal lahir tidak valid.";

    } elseif (
        $jenisKelamin !== null &&
        !in_array($jenisKelamin, ["Laki-laki", "Perempuan"], true)
    ) {

        $error = "Jenis kelamin tidak valid.";

    } else {

        // Periksa kode tahanan duplikat
        $check = mysqli_prepare(
            $conn,
            "SELECT id_tahanan
             FROM tahanan
             WHERE kode_tahanan = ?
             LIMIT 1"
        );

        mysqli_stmt_bind_param($check, "s", $kode);
        mysqli_stmt_execute($check);

        $result = mysqli_stmt_get_result($check);

        if (mysqli_num_rows($result) > 0) {

            $error = "Kode tahanan sudah digunakan. Silakan gunakan kode lain.";

        } else {

            // Mulai transaksi agar kedua tabel tersimpan bersamaan
            mysqli_begin_transaction($conn);

            try {

                // Simpan identitas tahanan
                $stmt = mysqli_prepare(
                    $conn,
                    "INSERT INTO tahanan (
                        kode_tahanan,
                        nama,
                        nomor_registrasi,
                        tanggal_masuk,
                        keterangan,
                        tempat_lahir,
                        tanggal_lahir,
                        alamat,
                        nik,
                        jenis_kelamin,
                        kebangsaan,
                        perkara,
                        pidana
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
                );

                mysqli_stmt_bind_param(
                    $stmt,
                    "sssssssssssss",
                    $kode,
                    $nama,
                    $nomor,
                    $tanggal,
                    $keterangan,
                    $tempatLahir,
                    $tanggalLahir,
                    $alamat,
                    $nik,
                    $jenisKelamin,
                    $kebangsaan,
                    $perkara,
                    $pidana
                );

                if (!mysqli_stmt_execute($stmt)) {
                    throw new Exception(mysqli_stmt_error($stmt));
                }

                // Ambil ID tahanan yang baru disimpan
                $idTahanan = mysqli_insert_id($conn);

                mysqli_stmt_close($stmt);

                // Simpan tanggal masa penahanan
                $stmtMasa = mysqli_prepare(
                    $conn,
                    "INSERT INTO masa_penahanan (
                        id_tahanan,
                        tanggal_mulai,
                        tanggal_akhir,
                        keterangan
                    ) VALUES (?, ?, ?, ?)"
                );

                mysqli_stmt_bind_param(
                    $stmtMasa,
                    "isss",
                    $idTahanan,
                    $tanggal,
                    $tanggalExpirasi,
                    $keterangan
                );

                if (!mysqli_stmt_execute($stmtMasa)) {
                    throw new Exception(mysqli_stmt_error($stmtMasa));
                }

                mysqli_stmt_close($stmtMasa);

                // Simpan kedua tabel
                mysqli_commit($conn);

                mysqli_stmt_close($check);

                header("Location: tahanan.php?pesan=berhasil");
                exit;

            } catch (Exception $e) {

                mysqli_rollback($conn);

                $error = "Data gagal disimpan: " . $e->getMessage();
            }
        }

        mysqli_stmt_close($check);
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Tambah Tahanan - Rutan Kelas IIB</title>

    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body>

<div class="content" style="padding:30px;">

    <h1>Tambah Data Tahanan</h1>
    <p>Masukkan informasi data tahanan.</p>

    <?php if ($error !== ""): ?>
        <div class="alert-error">
            <?= htmlspecialchars($error, ENT_QUOTES, "UTF-8") ?>
        </div>
    <?php endif; ?>

    <form method="POST">

        <h3>Identitas Tahanan</h3>

        <div class="form-group">
            <label>Kode Tahanan *</label>
            <input type="text" name="kode_tahanan"
                value="<?= htmlspecialchars($_POST["kode_tahanan"] ?? "", ENT_QUOTES, "UTF-8") ?>"
                required>
        </div>

        <div class="form-group">
            <label>Nama Tahanan *</label>
            <input type="text" name="nama"
                value="<?= htmlspecialchars($_POST["nama"] ?? "", ENT_QUOTES, "UTF-8") ?>"
                required>
        </div>

        <div class="form-group">
            <label>Nomor Registrasi</label>
            <input type="text" name="nomor_registrasi"
                value="<?= htmlspecialchars($_POST["nomor_registrasi"] ?? "", ENT_QUOTES, "UTF-8") ?>">
        </div>

        <div class="form-group">
            <label>NIK (Data Simulasi)</label>
            <input type="text" name="nik"
                value="<?= htmlspecialchars($_POST["nik"] ?? "", ENT_QUOTES, "UTF-8") ?>">
        </div>

        <div class="form-group">
            <label>Tempat Lahir</label>
            <input type="text" name="tempat_lahir"
                value="<?= htmlspecialchars($_POST["tempat_lahir"] ?? "", ENT_QUOTES, "UTF-8") ?>">
        </div>

        <div class="form-group">
            <label>Tanggal Lahir</label>
            <input type="date" name="tanggal_lahir"
                value="<?= htmlspecialchars($_POST["tanggal_lahir"] ?? "", ENT_QUOTES, "UTF-8") ?>">
        </div>

        <div class="form-group">
            <label>Jenis Kelamin</label>
            <select name="jenis_kelamin">
                <option value="">-- Pilih Jenis Kelamin --</option>

                <option value="Laki-laki"
                    <?= ($_POST["jenis_kelamin"] ?? "") === "Laki-laki" ? "selected" : "" ?>>
                    Laki-laki
                </option>

                <option value="Perempuan"
                    <?= ($_POST["jenis_kelamin"] ?? "") === "Perempuan" ? "selected" : "" ?>>
                    Perempuan
                </option>
            </select>
        </div>

        <div class="form-group">
            <label>Alamat</label>
            <textarea name="alamat" rows="3"><?= htmlspecialchars($_POST["alamat"] ?? "", ENT_QUOTES, "UTF-8") ?></textarea>
        </div>

        <div class="form-group">
            <label>Kebangsaan</label>
            <input type="text" name="kebangsaan"
                value="<?= htmlspecialchars($_POST["kebangsaan"] ?? "", ENT_QUOTES, "UTF-8") ?>">
        </div>

        <hr>

        <h3>Informasi Perkara</h3>

        <div class="form-group">
            <label>Perkara</label>
            <textarea name="perkara" rows="3"><?= htmlspecialchars($_POST["perkara"] ?? "", ENT_QUOTES, "UTF-8") ?></textarea>
        </div>

        <div class="form-group">
            <label>Pidana</label>
            <textarea name="pidana" rows="3"><?= htmlspecialchars($_POST["pidana"] ?? "", ENT_QUOTES, "UTF-8") ?></textarea>
        </div>

        <hr>

        <h3>Informasi Penahanan</h3>

        <div class="form-group">
            <label>Tanggal Masuk *</label>
            <input type="date" name="tanggal_masuk"
                value="<?= htmlspecialchars($_POST["tanggal_masuk"] ?? "", ENT_QUOTES, "UTF-8") ?>"
                required>
        </div>

        <div class="form-group">
            <label>Tanggal Expirasi / Tanggal Akhir *</label>
            <input type="date" name="tanggal_expirasi"
                value="<?= htmlspecialchars($_POST["tanggal_expirasi"] ?? "", ENT_QUOTES, "UTF-8") ?>"
                required>
        </div>

        <div class="form-group">
            <label>Keterangan</label>
            <textarea name="keterangan" rows="4"><?= htmlspecialchars($_POST["keterangan"] ?? "", ENT_QUOTES, "UTF-8") ?></textarea>
        </div>

        <button type="submit" class="login-button">
            Simpan Data
        </button>

        <a href="tahanan.php">Kembali</a>

    </form>

</div>

</body>
</html>
