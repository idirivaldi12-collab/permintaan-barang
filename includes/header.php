<?php
if (!function_exists('e')) {
    /** Mengamankan teks sebelum ditampilkan di HTML (cegah XSS). */
    function e($teks): string
    {
        return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
    }
}
$judul     = $judul ?? 'Permintaan Barang';
$heroJudul = $heroJudul ?? $judul;
$heroSub   = $heroSub ?? '';
$heroLangkah = $heroLangkah ?? [];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($judul) ?> - Permintaan Barang Adminduk</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="icon" type="image/png" href="../assets/img/logo-dukcapil.png">
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= @filemtime(__DIR__ . '/../assets/css/style.css') ?>">
    <link rel="stylesheet" href="../assets/css/print.css?v=<?= @filemtime(__DIR__ . '/../assets/css/print.css') ?>">
</head>
<body>
<div class="topbar no-print">
    <div class="container-narrow">
        <span class="brand">
            <img src="../assets/img/logo-dukcapil.png" class="brand-logo" alt="Logo Dukcapil">
            <span class="brand-text">Permintaan Barang<small>Dukcapil Kabupaten Karawang</small></span>
        </span>
    </div>
</div>
<div class="hero no-print">
    <div class="container-narrow">
        <h1><?= e($heroJudul) ?></h1>
        <?php if ($heroSub !== ''): ?><p><?= e($heroSub) ?></p><?php endif; ?>
        <?php if ($heroLangkah): ?>
            <div class="hero-steps">
                <?php foreach ($heroLangkah as $i => $teks): ?>
                    <span class="hero-step"><b><?= $i + 1 ?></b><?= e($teks) ?></span>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
<div class="container-narrow page-wrap">
