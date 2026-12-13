<?php
require_once __DIR__ . '/../includes/admin_init.php';
Admin::wajibSuperAdmin();
require_once __DIR__ . '/../classes/Barang.php';
require_once __DIR__ . '/../classes/BarangMasuk.php';

[$dari, $sampai] = periodeDariGet();
$idFilter    = (int) ($_GET['barang'] ?? 0);
$perKategori = (new Barang())->semuaPerKategori();
$rows        = (new BarangMasuk())->daftar($dari, $sampai, $idFilter);
$hariIni     = date('Y-m-d');

$judul     = 'Barang Masuk';
$menuAktif = 'barang_masuk';
require __DIR__ . '/../includes/admin_header.php';
?>

<?= kopLaporan('REKAPITULASI BARANG MASUK', teksPeriode($dari, $sampai)) ?>

<div class="mb-3 no-print">
    <h2 class="page-title">Barang Masuk</h2>
    <p class="page-sub">Catat suplai barang ke gudang. Stok akan bertambah otomatis.</p>
</div>

<div class="table-card mb-4 no-print">
    <div class="card-head">Catat Barang Masuk</div>
    <form method="post" action="proses_barang_masuk.php" class="p-3 row g-3">
        <?= csrfField() ?>
        <div class="col-md-5">
            <label class="form-label" for="id_barang">Barang</label>
            <select class="form-select" id="id_barang" name="id_barang" required>
                <option value="">Pilih barang</option>
                <?php foreach ($perKategori as $kategori => $list): ?>
                    <optgroup label="<?= e($kategori) ?>">
                        <?php foreach ($list as $b): ?>
                            <option value="<?= (int) $b['id_barang'] ?>"><?= e($b['nama_barang']) ?> (stok: <?= (int) $b['stok'] ?> <?= e($b['satuan']) ?>)</option>
                        <?php endforeach; ?>
                    </optgroup>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label" for="jumlah">Jumlah</label>
            <input type="number" class="form-control" id="jumlah" name="jumlah" min="1" max="100000" required>
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label" for="tanggal">Tanggal masuk</label>
            <input type="date" class="form-control" id="tanggal" name="tanggal" value="<?= e($hariIni) ?>" max="<?= e($hariIni) ?>" required>
        </div>
        <div class="col-md-3">
            <label class="form-label" for="keterangan">Keterangan</label>
            <input type="text" class="form-control" id="keterangan" name="keterangan" maxlength="255" placeholder="Mis. pengadaan Nov 2026">
        </div>
        <div class="col-12">
            <button type="submit" class="btn btn-green px-4 py-2">Simpan dan tambah stok</button>
        </div>
    </form>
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
    <div class="col-md-4">
        <label class="form-label">Barang</label>
        <select name="barang" class="form-select">
            <option value="0">Semua barang</option>
            <?php foreach ($perKategori as $kategori => $list): ?>
                <optgroup label="<?= e($kategori) ?>">
                    <?php foreach ($list as $b): ?>
                        <option value="<?= (int) $b['id_barang'] ?>" <?= $idFilter === (int) $b['id_barang'] ? 'selected' : '' ?>><?= e($b['nama_barang']) ?></option>
                    <?php endforeach; ?>
                </optgroup>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-6 col-md-2 d-grid"><button class="btn btn-navy" type="submit">Tampilkan</button></div>
    <div class="col-6 col-md-2 d-grid"><button class="btn btn-soft" type="button" onclick="window.print()">Cetak rekap</button></div>
</form>

<div class="table-card">
    <div class="card-head no-print">
        Rekap Barang Masuk
        <span class="small text-muted fw-normal"><?= e(teksPeriode($dari, $sampai)) ?> &middot; <?= count($rows) ?> transaksi</span>
    </div>
    <?php if (!$rows): ?>
        <div class="empty-state">Belum ada barang masuk pada periode ini.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr><th style="width:50px">No</th><th>Tanggal</th><th>Barang</th><th class="text-end">Jumlah</th><th>Keterangan</th><th>Petugas</th></tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $i => $r): ?>
                    <tr>
                        <td><?= $i + 1 ?></td>
                        <td class="text-nowrap"><?= e(formatTanggal($r['tanggal_masuk'], false)) ?></td>
                        <td><?= e($r['nama_barang']) ?></td>
                        <td class="text-end fw-semibold"><?= (int) $r['jumlah'] ?> <?= e($r['satuan']) ?></td>
                        <td class="small"><?= e($r['keterangan'] ?? '-') ?></td>
                        <td class="small"><?= e($r['nama_admin']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?= ttdLaporan() ?>

<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
