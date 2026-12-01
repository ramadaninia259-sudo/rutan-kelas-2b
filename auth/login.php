
<?php
session_start();

require_once __DIR__ . "/../config/database.php";

$error = "";

if (isset($_SESSION["id_user"])) {
    if ($_SESSION["role"] === "admin") {
        header("Location: ../admin/dashboard.php");
    } else {
        header("Location: ../petugas/dashboard.php");
    }
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($username === "" || $password === "") {
        $error = "Username dan password wajib diisi.";
    } else {
        $stmt = mysqli_prepare(
            $conn,
            "SELECT id_user, nama, username, password, role
             FROM users
             WHERE username = ?
             LIMIT 1"
        );

        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "s", $username);
            mysqli_stmt_execute($stmt);

            $result = mysqli_stmt_get_result($stmt);
            $user = mysqli_fetch_assoc($result);

            if ($user && password_verify($password, $user["password"])) {
                session_regenerate_id(true);

                $_SESSION["id_user"] = $user["id_user"];
                $_SESSION["nama"] = $user["nama"];
                $_SESSION["role"] = $user["role"];

                if ($user["role"] === "admin") {
                    header("Location: ../admin/dashboard.php");
                } elseif ($user["role"] === "petugas") {
                    header("Location: ../petugas/dashboard.php");
                } else {
                    $error = "Role pengguna tidak valid.";
                }

                if ($error === "") {
                    exit;
                }
            } else {
                $error = "Username atau password salah.";
            }

            mysqli_stmt_close($stmt);
        } else {
            $error = "Terjadi kesalahan saat memproses login.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Rutan Kelas IIB</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body class="login-body">

    <div class="login-container">

        <div class="login-header">
            <div class="login-icon">R</div>
            <h1>RUTAN KELAS IIB</h1>
            <p>Sistem Informasi Pengelolaan Data Tahanan</p>
        </div>

        <?php if ($error !== ""): ?>
            <div class="alert-error">
                <?= htmlspecialchars($error, ENT_QUOTES, "UTF-8") ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-group">
                <label for="username">Username</label>
                <input
                    type="text"
                    id="username"
                    name="username"
                    placeholder="Masukkan username"
                    required
                >
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Masukkan password"
                    required
                >
            </div>

            <button type="submit" class="login-button">
                Masuk
            </button>
        </form>

        <p class="login-footer">
            © 2026 Sistem Informasi Rutan Kelas IIB
        </p>

    </div>

</body>
</html>
