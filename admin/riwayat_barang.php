<?php
require_once __DIR__ . '/../includes/admin_init.php';
Admin::wajibSuperAdmin();
require_once __DIR__ . '/../classes/Laporan.php';

[$dari, $sampai] = periodeDariGet();
$cari          = trim($_GET['cari'] ?? '');
$semuaBarang   = isset($_GET['semua']);          // centang = tampilkan juga yang tidak bergerak
$rows          = (new Laporan())->riwayatBarang($dari, $sampai, $cari, !$semuaBarang);

$totalMasuk  = array_sum(array_column($rows, 'masuk'));
$totalKeluar = array_sum(array_column($rows, 'keluar'));

$judul     = 'Riwayat Barang';
$menuAktif = 'riwayat';
require __DIR__ . '/../includes/admin_header.php';
?>

<?= kopLaporan('RIWAYAT DAN REKAPITULASI BARANG', teksPeriode($dari, $sampai)) ?>

<div class="mb-3 no-print">
    <h2 class="page-title">Riwayat Barang</h2>
    <p class="page-sub">Pergerakan barang masuk dan keluar pada satu periode, beserta stok saat ini.</p>
</div>

<form method="get" class="row g-2 align-items-end mb-3 no-print">
    <div class="col-6 col-md-2">
        <label class="form-label">Dari</label>
        <input type="date" name="dari" class="form-control" value="<?= e($dari) ?>">
    </div>
    <div class="col-6 col-md-2">
        <label class="form-label">Sampai</label>
        <input type="date" name="sampai" class="form-control" value="<?= e($sampai) ?>">
    </div>
    <div class="col-md-3">
        <label class="form-label">Cari barang</label>
        <input type="search" name="cari" class="form-control" value="<?= e($cari) ?>" placeholder="Nama barang">
    </div>
    <div class="col-md-2 d-flex align-items-center pb-2">
        <div class="form-check">
            <input class="form-check-input" type="checkbox" name="semua" id="semua" <?= $semuaBarang ? 'checked' : '' ?>>
            <label class="form-check-label small" for="semua">Termasuk yang tidak bergerak</label>
        </div>
    </div>
    <div class="col-6 col-md-1 d-grid"><button class="btn btn-navy" type="submit">Tampil</button></div>
    <div class="col-6 col-md-2 d-grid"><button class="btn btn-soft" type="button" onclick="window.print()">Cetak</button></div>
</form>

<div class="table-card">
    <?php if (!$rows): ?>
        <div class="empty-state">Tidak ada pergerakan barang pada periode ini.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr><th style="width:50px">No</th><th>Barang</th><th>Kategori</th><th class="text-end">Masuk</th><th class="text-end">Keluar</th><th class="text-end">Stok saat ini</th></tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $i => $r): ?>
                    <tr>
                        <td><?= $i + 1 ?></td>
                        <td><?= e($r['nama_barang']) ?></td>
                        <td class="small text-muted"><?= e($r['nama_kategori']) ?></td>
                        <td class="text-end"><?= (int) $r['masuk'] > 0 ? '+' . (int) $r['masuk'] : '0' ?></td>
                        <td class="text-end"><?= (int) $r['keluar'] > 0 ? '-' . (int) $r['keluar'] : '0' ?></td>
                        <td class="text-end fw-semibold"><?= (int) $r['stok'] ?> <?= e($r['satuan']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr class="table-light fw-bold">
                        <td colspan="3" class="text-end">Total</td>
                        <td class="text-end">+<?= (int) $totalMasuk ?></td>
                        <td class="text-end">-<?= (int) $totalKeluar ?></td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    <?php endif; ?>
</div>

<?= ttdLaporan() ?>

<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
