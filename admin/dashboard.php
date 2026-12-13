<?php
require_once __DIR__ . '/../includes/admin_init.php';
require_once __DIR__ . '/../classes/Permohonan.php';
require_once __DIR__ . '/../classes/Barang.php';

$pm = new Permohonan();
$br = new Barang();

$stat    = $pm->statistik();
$stok    = $br->ringkasanStok();
$terbaru = array_slice($pm->daftar('menunggu'), 0, 5);
$rendah  = $br->stokRendah(8);

$judul     = 'Dashboard';
$menuAktif = 'dashboard';
require __DIR__ . '/../includes/admin_header.php';
?>

<div class="mb-4">
    <h2 class="page-title">Halo, <?= e($_SESSION['nama']) ?></h2>
    <p class="page-sub">Ringkasan permohonan dan stok gudang hari ini.</p>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <a class="stat-card" href="persetujuan.php?filter=menunggu">
            <span class="stat-icon ic-amber">&#9203;</span>
            <span><div class="stat-num"><?= $stat['menunggu'] ?></div><div class="stat-label">Menunggu persetujuan</div></span>
        </a>
    </div>
    <div class="col-6 col-lg-3">
        <a class="stat-card" href="persetujuan.php?filter=belum_diambil">
            <span class="stat-icon ic-sky">&#128230;</span>
            <span><div class="stat-num"><?= $stat['belum_diambil'] ?></div><div class="stat-label">Disetujui, belum diambil</div></span>
        </a>
    </div>
    <div class="col-6 col-lg-3">
        <a class="stat-card" href="persetujuan.php?filter=semua">
            <span class="stat-icon ic-green">&#9989;</span>
            <span><div class="stat-num"><?= $stat['disetujui_hari_ini'] ?></div><div class="stat-label">Disetujui hari ini</div></span>
        </a>
    </div>
    <div class="col-6 col-lg-3">
        <a class="stat-card" href="stok.php?status=habis">
            <span class="stat-icon ic-red">&#9888;&#65039;</span>
            <span><div class="stat-num"><?= $stok['habis'] ?></div><div class="stat-label">Barang stok habis</div></span>
        </a>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="table-card">
            <div class="card-head">
                Menunggu persetujuan
                <a href="persetujuan.php?filter=menunggu" class="btn btn-sm btn-soft py-1">Lihat semua</a>
            </div>
            <?php if (!$terbaru): ?>
                <div class="empty-state">Tidak ada permohonan yang menunggu. &#127881;</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead><tr><th>Kode</th><th>Pemohon</th><th>Diajukan</th><th></th></tr></thead>
                        <tbody>
                        <?php foreach ($terbaru as $r): ?>
                            <tr>
                                <td class="font-monospace small"><?= e($r['kode_permohonan']) ?></td>
                                <td><?= e($r['nama_pemohon']) ?><div class="small text-muted"><?= e($r['nama_lokasi']) ?></div></td>
                                <td class="small"><?= e(formatTanggal($r['tanggal_pengajuan'])) ?></td>
                                <td class="text-end"><a class="btn btn-sm btn-navy" href="detail_permohonan.php?id=<?= (int) $r['id_permohonan'] ?>">Proses</a></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="table-card">
            <div class="card-head">
                Stok perlu perhatian
                <a href="stok.php" class="btn btn-sm btn-soft py-1">Semua stok</a>
            </div>
            <?php if (!$rendah): ?>
                <div class="empty-state">Semua stok aman.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table align-middle">
                        <tbody>
                        <?php foreach ($rendah as $b): ?>
                            <tr>
                                <td><?= e($b['nama_barang']) ?></td>
                                <td class="text-end">
                                    <span class="badge rounded-pill text-bg-<?= (int) $b['stok'] === 0 ? 'danger' : 'warning' ?>">
                                        <?= (int) $b['stok'] ?> <?= e($b['satuan']) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
