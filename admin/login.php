<?php
require_once __DIR__ . '/../classes/Admin.php';
require_once __DIR__ . '/../includes/helpers.php';

$admin = new Admin(); // otomatis memulai sesi

if (Admin::sudahLogin()) {
    header('Location: dashboard.php');
    exit;
}

$error    = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!cekCsrf()) {
        $error = 'Sesi tidak valid. Silakan muat ulang halaman.';
    } elseif ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } elseif ($admin->login($username, $password)) {
        header('Location: dashboard.php');
        exit;
    } else {
        $error = 'Username atau password salah, atau akun tidak aktif.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login Admin - Permintaan Barang</title>
    <link rel="icon" type="image/png" href="../assets/img/logo-dukcapil.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= @filemtime(__DIR__ . '/../assets/css/style.css') ?>">
    <link rel="stylesheet" href="../assets/css/admin.css?v=<?= @filemtime(__DIR__ . '/../assets/css/admin.css') ?>">
</head>
<body class="login-body">
<div class="login-wrap">
    <img src="../assets/img/logo-dukcapil.png" class="login-logo" alt="Logo Dukcapil">
    <div class="login-card">
        <h1>Login Petugas Gudang</h1>
        <p class="sub">Sistem Permintaan Barang Bidang Adminduk</p>

        <?php if ($error): ?>
            <div class="alert alert-danger py-2"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" autocomplete="off">
            <?= csrfField() ?>
            <div class="mb-3">
                <label class="form-label" for="username">Username</label>
                <input type="text" class="form-control" id="username" name="username"
                       value="<?= e($username) ?>" required autofocus>
            </div>
            <div class="mb-4">
                <label class="form-label" for="password">Password</label>
                <input type="password" class="form-control" id="password" name="password" required>
            </div>
            <button type="submit" class="btn-submit">Masuk</button>
        </form>
    </div>
    <a href="../user/index.php" class="d-inline-block mt-3 text-white-50 small text-decoration-none">&larr; Ke halaman pemohon</a>
</div>
<script src="../assets/js/password-toggle.js"></script>
</body>
</html>
