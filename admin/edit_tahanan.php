
<?php
session_start();

if (!isset($_SESSION["id_user"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../auth/login.php");
    exit;
}

require_once __DIR__ . "/../config/database.php";

$error = "";

$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$id) {
    header("Location: tahanan.php");
    exit;
}

// Mengambil data tahanan
$stmt = mysqli_prepare(
    $conn,
    "SELECT * FROM tahanan WHERE id_tahanan = ? LIMIT 1"
);

mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$tahanan = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$tahanan) {
    die("Data tahanan tidak ditemukan.");
}

// Proses pembaruan data
if ($_SERVER["REQUEST_METHOD"] === "POST") {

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

    // Tanggal lahir boleh kosong
    if ($tanggalLahir === "") {
        $tanggalLahir = null;
    }

    if ($kode === "" || $nama === "" || $tanggal === "") {
        $error = "Kode tahanan, nama, dan tanggal masuk wajib diisi.";

    } elseif (
        !DateTime::createFromFormat('!Y-m-d', $tanggal) ||
        DateTime::createFromFormat('!Y-m-d', $tanggal)->format('Y-m-d') !== $tanggal
    ) {
        $error = "Format tanggal masuk tidak valid.";

    } elseif (
        $tanggalLahir !== null &&
        (
            !DateTime::createFromFormat('!Y-m-d', $tanggalLahir) ||
            DateTime::createFromFormat('!Y-m-d', $tanggalLahir)->format('Y-m-d') !== $tanggalLahir
        )
    ) {
        $error = "Format tanggal lahir tidak valid.";

    } elseif (
        $jenisKelamin !== "" &&
        !in_array($jenisKelamin, ["Laki-laki", "Perempuan"], true)
    ) {
        $error = "Jenis kelamin tidak valid.";

    } else {

        // Memeriksa kode tahanan duplikat
        $check = mysqli_prepare(
            $conn,
            "SELECT id_tahanan FROM tahanan
             WHERE kode_tahanan = ? AND id_tahanan != ? LIMIT 1"
        );

        mysqli_stmt_bind_param($check, "si", $kode, $id);
        mysqli_stmt_execute($check);

        $duplicate = mysqli_stmt_get_result($check);

        if (mysqli_num_rows($duplicate) > 0) {

            $error = "Kode tahanan sudah digunakan oleh data lain.";

        } else {

            // Memperbarui seluruh data tahanan
            $update = mysqli_prepare(
                $conn,
                "UPDATE tahanan SET
                    kode_tahanan = ?,
                    nama = ?,
                    nomor_registrasi = ?,
                    tanggal_masuk = ?,
                    keterangan = ?,
                    tempat_lahir = ?,
                    tanggal_lahir = ?,
                    alamat = ?,
                    nik = ?,
                    jenis_kelamin = ?,
                    kebangsaan = ?,
                    perkara = ?,
                    pidana = ?
                 WHERE id_tahanan = ?"
            );

            mysqli_stmt_bind_param(
                $update,
                "sssssssssssssi",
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
                $pidana,
                $id
            );

            if (mysqli_stmt_execute($update)) {

                mysqli_stmt_close($update);
                mysqli_stmt_close($check);

                header("Location: tahanan.php?pesan=diubah");
                exit;

            } else {
                $error = "Gagal memperbarui data tahanan: " . mysqli_stmt_error($update);
            }

            mysqli_stmt_close($update);
        }

        mysqli_stmt_close($check);
    }

    // Mempertahankan nilai form jika terjadi kesalahan
    $tahanan["kode_tahanan"] = $kode;
    $tahanan["nama"] = $nama;
    $tahanan["nomor_registrasi"] = $nomor;
    $tahanan["tanggal_masuk"] = $tanggal;
    $tahanan["keterangan"] = $keterangan;
    $tahanan["tempat_lahir"] = $tempatLahir;
    $tahanan["tanggal_lahir"] = $tanggalLahir;
    $tahanan["alamat"] = $alamat;
    $tahanan["nik"] = $nik;
    $tahanan["jenis_kelamin"] = $jenisKelamin;
    $tahanan["kebangsaan"] = $kebangsaan;
    $tahanan["perkara"] = $perkara;
    $tahanan["pidana"] = $pidana;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Tahanan - Rutan Kelas IIB</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<div class="content" style="padding:30px;">

    <h1>Edit Data Tahanan</h1>
    <p>Perbarui informasi data tahanan.</p>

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
                value="<?= htmlspecialchars($tahanan["kode_tahanan"] ?? "", ENT_QUOTES, "UTF-8") ?>"
                required>
        </div>

        <div class="form-group">
            <label>Nama Tahanan *</label>
            <input type="text" name="nama"
                value="<?= htmlspecialchars($tahanan["nama"] ?? "", ENT_QUOTES, "UTF-8") ?>"
                required>
        </div>

        <div class="form-group">
            <label>Nomor Registrasi</label>
            <input type="text" name="nomor_registrasi"
                value="<?= htmlspecialchars($tahanan["nomor_registrasi"] ?? "", ENT_QUOTES, "UTF-8") ?>">
        </div>

        <div class="form-group">
            <label>NIK (Data Simulasi)</label>
            <input type="text" name="nik"
                value="<?= htmlspecialchars($tahanan["nik"] ?? "", ENT_QUOTES, "UTF-8") ?>">
        </div>

        <div class="form-group">
            <label>Tempat Lahir</label>
            <input type="text" name="tempat_lahir"
                value="<?= htmlspecialchars($tahanan["tempat_lahir"] ?? "", ENT_QUOTES, "UTF-8") ?>">
        </div>

        <div class="form-group">
            <label>Tanggal Lahir</label>
            <input type="date" name="tanggal_lahir"
                value="<?= htmlspecialchars($tahanan["tanggal_lahir"] ?? "", ENT_QUOTES, "UTF-8") ?>">
        </div>

        <div class="form-group">
            <label>Jenis Kelamin</label>
            <select name="jenis_kelamin">
                <option value="">-- Pilih Jenis Kelamin --</option>
                <option value="Laki-laki"
                    <?= ($tahanan["jenis_kelamin"] ?? "") === "Laki-laki" ? "selected" : "" ?>>
                    Laki-laki
                </option>
                <option value="Perempuan"
                    <?= ($tahanan["jenis_kelamin"] ?? "") === "Perempuan" ? "selected" : "" ?>>
                    Perempuan
                </option>
            </select>
        </div>

        <div class="form-group">
            <label>Alamat</label>
            <textarea name="alamat" rows="3"><?= htmlspecialchars($tahanan["alamat"] ?? "", ENT_QUOTES, "UTF-8") ?></textarea>
        </div>

        <div class="form-group">
            <label>Kebangsaan</label>
            <input type="text" name="kebangsaan"
                value="<?= htmlspecialchars($tahanan["kebangsaan"] ?? "", ENT_QUOTES, "UTF-8") ?>">
        </div>

        <hr>

        <h3>Informasi Perkara</h3>

        <div class="form-group">
            <label>Perkara</label>
            <textarea name="perkara" rows="3"><?= htmlspecialchars($tahanan["perkara"] ?? "", ENT_QUOTES, "UTF-8") ?></textarea>
        </div>

        <div class="form-group">
            <label>Pidana</label>
            <textarea name="pidana" rows="3"><?= htmlspecialchars($tahanan["pidana"] ?? "", ENT_QUOTES, "UTF-8") ?></textarea>
        </div>

        <hr>

        <h3>Informasi Penahanan</h3>

        <div class="form-group">
            <label>Tanggal Masuk *</label>
            <input type="date" name="tanggal_masuk"
                value="<?= htmlspecialchars($tahanan["tanggal_masuk"] ?? "", ENT_QUOTES, "UTF-8") ?>"
                required>
        </div>

        <div class="form-group">
            <label>Keterangan</label>
            <textarea name="keterangan" rows="4"><?= htmlspecialchars($tahanan["keterangan"] ?? "", ENT_QUOTES, "UTF-8") ?></textarea>
        </div>

        <button type="submit" class="login-button">
            Simpan Perubahan
        </button>

        <a href="tahanan.php">Kembali</a>

    </form>

</div>

</body>
</html>
