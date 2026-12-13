<?php
$judul     = $judul ?? 'Admin';
$menuAktif = $menuAktif ?? '';

$isSA = ($_SESSION['role'] ?? '') === 'super_admin';

// Menu yang tampil (menu khusus super admin hanya muncul untuk super admin)
$menuUtama = [
    'dashboard'   => ['dashboard.php',   'Dashboard'],
    'persetujuan' => ['persetujuan.php', 'Persetujuan'],
    'stok'        => ['stok.php',        'Stok Barang'],
];
if ($isSA) {
    $menuUtama['barang_masuk'] = ['barang_masuk.php', 'Barang Masuk'];
}
$menuRekap = ['rekap_permohonan' => ['rekap_permohonan.php', 'Rekap Permohonan']];
if ($isSA) {
    $menuRekap['barang_keluar'] = ['barang_keluar.php',  'Rekap Barang Keluar'];
    $menuRekap['riwayat']       = ['riwayat_barang.php', 'Riwayat Barang'];
}
$menuAkun = $isSA ? ['akun' => ['kelola_akun.php', 'Kelola Akun']] : [];

$namaAdmin = $_SESSION['nama'] ?? '';
$roleAdmin = $_SESSION['role'] ?? 'admin';
$flash     = ambilFlash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($judul) ?> - Admin Gudang</title>
    <link rel="icon" type="image/png" href="../assets/img/logo-dukcapil.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= @filemtime(__DIR__ . '/../assets/css/style.css') ?>">
    <link rel="stylesheet" href="../assets/css/admin.css?v=<?= @filemtime(__DIR__ . '/../assets/css/admin.css') ?>">
    <link rel="stylesheet" href="../assets/css/print.css?v=<?= @filemtime(__DIR__ . '/../assets/css/print.css') ?>">
</head>
<body class="admin-body">
<nav class="navbar navbar-expand-lg admin-nav no-print">
    <div class="container">
        <a class="brand text-decoration-none" href="dashboard.php">
            <img src="../assets/img/logo-dukcapil.png" class="brand-logo" alt="Logo Dukcapil">
            <span class="brand-text">Admin Gudang<small>Dukcapil Kabupaten Karawang</small></span>
        </a>
        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#menuAdmin" aria-label="Menu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="menuAdmin">
            <ul class="navbar-nav me-auto ms-lg-4 gap-lg-1 mt-3 mt-lg-0">
                <?php foreach ($menuUtama as $kunci => [$file, $label]): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $menuAktif === $kunci ? 'active' : '' ?>" href="<?= e($file) ?>"><?= e($label) ?></a>
                    </li>
                <?php endforeach; ?>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle <?= array_key_exists($menuAktif, $menuRekap) ? 'active' : '' ?>" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">Rekapitulasi</a>
                    <ul class="dropdown-menu">
                        <?php foreach ($menuRekap as $kunci => [$file, $label]): ?>
                            <li><a class="dropdown-item <?= $menuAktif === $kunci ? 'active' : '' ?>" href="<?= e($file) ?>"><?= e($label) ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </li>
                <?php foreach ($menuAkun as $kunci => [$file, $label]): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $menuAktif === $kunci ? 'active' : '' ?>" href="<?= e($file) ?>"><?= e($label) ?></a>
                    </li>
                <?php endforeach; ?>
            </ul>
            <div class="user-chip mt-3 mt-lg-0">
                <div class="text-end lh-sm">
                    <div class="fw-semibold"><?= e($namaAdmin) ?></div>
                    <small><?= e(labelRole($roleAdmin)) ?></small>
                </div>
                <a href="logout.php" class="btn btn-sm btn-light fw-semibold">Keluar</a>
            </div>
        </div>
    </div>
</nav>
<main class="container admin-main">
<?php if ($flash): ?>
    <div class="alert alert-<?= e($flash['tipe']) ?> alert-dismissible fade show shadow-sm no-print" role="alert">
        <?= e($flash['pesan']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
<?php endif; ?>
