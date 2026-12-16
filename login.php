<?php
require_once 'koneksi.php';
require_once 'auth.php';

if (sudah_login()) {
    header('Location: ' . ($_SESSION['role'] === 'owner' ? 'index.php' : 'kasir.php'));
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    $stmt = mysqli_prepare($conn, "SELECT id_user, username, password, nama, role FROM users WHERE username = ?");
    mysqli_stmt_bind_param($stmt, "s", $username);
    mysqli_stmt_execute($stmt);
    $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['id_user'] = (int) $user['id_user'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['nama'] = $user['nama'];
        $_SESSION['role'] = $user['role'];
        header('Location: ' . ($user['role'] === 'owner' ? 'index.php' : 'kasir.php'));
        exit;
    }

    $error = 'Username atau password salah, coba lagi ya.';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk - Kopi Senja POS</title>
    <link rel="stylesheet" href="css/bootstrap.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>
<main class="container">
    <div class="row justify-content-center align-items-center" style="min-height: 100vh;">
        <div class="col-md-5 col-lg-4">
            <div class="text-center mb-4">
                <div style="font-size: 3rem;">☕</div>
                <h2 class="fw-bold mb-1">Kopi Senja</h2>
                <p class="text-muted">Kasir, stok &amp; absensi dalam satu tempat</p>
            </div>
            <div class="kartu p-4">
                <?php if ($error !== '') { ?>
                <div class="alert alert-danger rounded-3"><?= e($error) ?></div>
                <?php } ?>
                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Username</label>
                        <input type="text" name="username" class="form-control py-2" placeholder="owner / kasir" required autofocus>
                    </div>
                    <div class="mb-4">
                        <label class="form-label fw-semibold">Password</label>
                        <input type="password" name="password" class="form-control py-2" placeholder="••••••••" required>
                    </div>
                    <button type="submit" class="btn btn-kopi w-100 py-2 fw-bold">Masuk</button>
                </form>
                <p class="text-muted small text-center mt-3 mb-0">
                    Demo: owner / owner123 · kasir / kasir123
                </p>
            </div>
        </div>
    </div>
</main>
<script src="js/bootstrap.bundle.min.js"></script>
</body>
</html>
