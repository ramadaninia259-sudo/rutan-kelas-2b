
<?php
session_start();

// Hapus seluruh data session
$_SESSION = [];

// Hapus cookie session jika digunakan
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();

    setcookie(
        session_name(),
        "",
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

// Hapus session
session_destroy();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Logout - Rutan Kelas IIB</title>
    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        .logout-page {
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            background: #f4f7f6;
            padding: 20px;
        }

        .logout-card {
            width: 100%;
            max-width: 430px;
            background: white;
            padding: 40px 30px;
            border-radius: 16px;
            text-align: center;
            box-shadow: 0 8px 30px rgba(0,0,0,.07);
        }

        .logout-icon {
            width: 65px;
            height: 65px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            border-radius: 50%;
            background: #e5f3ed;
            color: #176b50;
            font-size: 30px;
        }

        .logout-card h2 {
            color: #123f32;
            margin-bottom: 12px;
        }

        .logout-card p {
            color: #697586;
            font-size: 14px;
            line-height: 1.6;
            margin-bottom: 25px;
        }

        .logout-button {
            display: inline-block;
            padding: 12px 25px;
            background: #176b50;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: bold;
            font-size: 13px;
        }

        .logout-button:hover {
            background: #10543e;
        }
    </style>
</head>

<body>

<div class="logout-page">
    <div class="logout-card">

        <div class="logout-icon">&#10003;</div>

        <h2>Berhasil Keluar</h2>

        <p>
            Anda telah berhasil keluar dari Sistem Informasi
            Pengelolaan Data Tahanan Rutan Kelas IIB.
        </p>

        <a href="login.php" class="logout-button">
            Kembali ke Halaman Login
        </a>

    </div>
</div>

</body>
</html>
