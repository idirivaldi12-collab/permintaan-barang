<?php
require_once __DIR__ . '/../includes/admin_init.php';
require_once __DIR__ . '/../classes/Laporan.php';

[$dari, $sampai] = periodeDariGet();
$status = $_GET['status'] ?? '';
if (!in_array($status, ['', 'menunggu', 'disetujui', 'ditolak'], true)) {
    $status = '';
}
$rows = (new Laporan())->permohonanPeriode($dari, $sampai, $status);

$judul     = 'Rekap Permohonan';
$menuAktif = 'rekap_permohonan';
require __DIR__ . '/../includes/admin_header.php';
?>

<?= kopLaporan('REKAPITULASI PERMOHONAN BARANG', teksPeriode($dari, $sampai)) ?>

<div class="mb-3 no-print">
    <h2 class="page-title">Rekap Permohonan</h2>
    <p class="page-sub">Daftar pengajuan pada satu periode, lengkap dengan status persetujuan dan pengambilan.</p>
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
        <label class="form-label">Status persetujuan</label>
        <select name="status" class="form-select">
            <option value="">Semua</option>
            <option value="menunggu" <?= $status === 'menunggu' ? 'selected' : '' ?>>Menunggu</option>
            <option value="disetujui" <?= $status === 'disetujui' ? 'selected' : '' ?>>Disetujui</option>
            <option value="ditolak" <?= $status === 'ditolak' ? 'selected' : '' ?>>Ditolak</option>
        </select>
    </div>
    <div class="col-6 col-md-2 d-grid"><button class="btn btn-navy" type="submit">Tampilkan</button></div>
    <div class="col-6 col-md-3 d-grid"><button class="btn btn-soft" type="button" onclick="window.print()">Cetak rekap</button></div>
</form>

<div class="table-card">
    <div class="card-head no-print">
        Daftar Permohonan
        <span class="small text-muted fw-normal"><?= count($rows) ?> permohonan</span>
    </div>
    <?php if (!$rows): ?>
        <div class="empty-state">Tidak ada permohonan pada periode ini.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr><th style="width:44px">No</th><th>Kode</th><th>Diajukan</th><th>Pemohon</th><th>Lokasi</th><th>Barang</th><th>Persetujuan</th><th>Pengambilan</th></tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $i => $r): ?>
                    <tr>
                        <td><?= $i + 1 ?></td>
                        <td class="font-monospace small"><?= e($r['kode_permohonan']) ?></td>
                        <td class="small text-nowrap"><?= e(formatTanggal($r['tanggal_pengajuan'])) ?></td>
                        <td><?= e($r['nama_pemohon']) ?></td>
                        <td class="small"><?= e($r['nama_lokasi']) ?> - <?= e($r['posisi_kerja']) ?></td>
                        <td class="small"><?= e($r['daftar_barang'] ?? '-') ?></td>
                        <td><?= badgeStatus($r['status']) ?></td>
                        <td><?= badgePengambilan($r['status'], $r['status_pengambilan']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?= ttdLaporan() ?>

<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
