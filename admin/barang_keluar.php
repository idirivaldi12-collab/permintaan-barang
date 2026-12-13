<?php
require_once __DIR__ . '/../includes/admin_init.php';
Admin::wajibSuperAdmin();
require_once __DIR__ . '/../classes/Laporan.php';

[$dari, $sampai] = periodeDariGet();
$ambil = $_GET['ambil'] ?? '';
if (!in_array($ambil, ['', 'belum_diambil', 'sudah_diambil'], true)) {
    $ambil = '';
}

$lap      = new Laporan();
$rincian  = $lap->barangKeluar($dari, $sampai, $ambil);
$perBarang = $lap->keluarPerBarang($dari, $sampai);

$judul     = 'Rekap Barang Keluar';
$menuAktif = 'barang_keluar';
require __DIR__ . '/../includes/admin_header.php';
?>

<?= kopLaporan('REKAPITULASI BARANG KELUAR', teksPeriode($dari, $sampai)) ?>

<div class="mb-3 no-print">
    <h2 class="page-title">Rekap Barang Keluar</h2>
    <p class="page-sub">Barang yang keluar dari gudang, yaitu permohonan yang sudah disetujui.</p>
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
        <label class="form-label">Pengambilan</label>
        <select name="ambil" class="form-select">
            <option value="">Semua</option>
            <option value="belum_diambil" <?= $ambil === 'belum_diambil' ? 'selected' : '' ?>>Belum diambil</option>
            <option value="sudah_diambil" <?= $ambil === 'sudah_diambil' ? 'selected' : '' ?>>Sudah diambil</option>
        </select>
    </div>
    <div class="col-6 col-md-2 d-grid"><button class="btn btn-navy" type="submit">Tampilkan</button></div>
    <div class="col-6 col-md-3 d-grid"><button class="btn btn-soft" type="button" onclick="window.print()">Cetak rekap</button></div>
</form>

<div class="table-card mb-4">
    <div class="card-head">Total per Barang</div>
    <?php if (!$perBarang): ?>
        <div class="empty-state">Belum ada barang keluar pada periode ini.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead><tr><th style="width:50px">No</th><th>Barang</th><th class="text-end">Total keluar</th><th class="text-end">Jumlah permohonan</th></tr></thead>
                <tbody>
                <?php foreach ($perBarang as $i => $r): ?>
                    <tr>
                        <td><?= $i + 1 ?></td>
                        <td><?= e($r['nama_barang']) ?></td>
                        <td class="text-end fw-semibold"><?= (int) $r['total'] ?> <?= e($r['satuan']) ?></td>
                        <td class="text-end"><?= (int) $r['jml_permohonan'] ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<div class="table-card">
    <div class="card-head">Rincian Barang Keluar</div>
    <?php if (!$rincian): ?>
        <div class="empty-state">Tidak ada data.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr><th>Disetujui</th><th>Kode</th><th>Pemohon</th><th>Lokasi</th><th>Barang</th><th class="text-end">Jumlah</th><th>Pengambilan</th></tr>
                </thead>
                <tbody>
                <?php foreach ($rincian as $r): ?>
                    <tr>
                        <td class="small text-nowrap"><?= e(formatTanggal($r['tanggal_diproses'])) ?></td>
                        <td class="font-monospace small"><?= e($r['kode_permohonan']) ?></td>
                        <td><?= e($r['nama_pemohon']) ?></td>
                        <td class="small"><?= e($r['nama_lokasi']) ?> - <?= e($r['posisi_kerja']) ?></td>
                        <td><?= e($r['nama_barang']) ?></td>
                        <td class="text-end fw-semibold"><?= (int) $r['jumlah'] ?> <?= e($r['satuan']) ?></td>
                        <td><?= badgePengambilan('disetujui', $r['status_pengambilan']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?= ttdLaporan() ?>

<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
