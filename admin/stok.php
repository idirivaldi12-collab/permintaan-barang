<?php
require_once __DIR__ . '/../includes/admin_init.php';
require_once __DIR__ . '/../classes/Barang.php';

$br = new Barang();

$cari   = trim($_GET['cari'] ?? '');
$idKat  = (int) ($_GET['kategori'] ?? 0);
$status = $_GET['status'] ?? '';
if (!in_array($status, ['', 'habis', 'menipis', 'aman'], true)) {
    $status = '';
}

$rows     = $br->daftarStok($cari, $idKat, $status);
$kategori = $br->daftarKategori();
$ringkas  = $br->ringkasanStok();
$bisaEdit = Admin::isSuperAdmin();
$batas    = Barang::BATAS_MENIPIS;

$judul     = 'Stok Barang';
$menuAktif = 'stok';
require __DIR__ . '/../includes/admin_header.php';
?>

<?= kopLaporan('REKAPITULASI STOK BARANG', 'Per ' . tanggalIndo(date('Y-m-d'))) ?>

<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3 no-print">
    <div>
        <h2 class="page-title">Stok Barang</h2>
        <p class="page-sub">
            <?= $ringkas['total'] ?> jenis barang &middot; <?= $ringkas['habis'] ?> habis &middot; <?= $ringkas['menipis'] ?> menipis (&le; <?= $batas ?>)
        </p>
    </div>
    <button type="button" class="btn btn-soft" onclick="window.print()">Cetak rekap stok</button>
</div>

<form method="get" class="row g-2 mb-3 no-print">
    <div class="col-md-4">
        <input type="search" name="cari" class="form-control" placeholder="Cari nama barang" value="<?= e($cari) ?>">
    </div>
    <div class="col-6 col-md-3">
        <select name="kategori" class="form-select">
            <option value="0">Semua kategori</option>
            <?php foreach ($kategori as $k): ?>
                <option value="<?= (int) $k['id_kategori'] ?>" <?= $idKat === (int) $k['id_kategori'] ? 'selected' : '' ?>><?= e($k['nama_kategori']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-6 col-md-3">
        <select name="status" class="form-select">
            <option value="">Semua status</option>
            <option value="habis" <?= $status === 'habis' ? 'selected' : '' ?>>Habis</option>
            <option value="menipis" <?= $status === 'menipis' ? 'selected' : '' ?>>Menipis</option>
            <option value="aman" <?= $status === 'aman' ? 'selected' : '' ?>>Aman</option>
        </select>
    </div>
    <div class="col-md-2 d-grid">
        <button class="btn btn-navy" type="submit">Terapkan</button>
    </div>
</form>

<div class="table-card">
    <?php if (!$rows): ?>
        <div class="empty-state">Tidak ada barang yang sesuai.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th style="width:50px">No</th><th>Nama Barang</th><th>Kategori</th>
                        <th class="text-end">Stok</th><th>Status</th>
                        <?php if ($bisaEdit): ?><th class="no-print"></th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $i => $b):
                    $s = (int) $b['stok'];
                    if ($s === 0)          { $warna = 'danger';  $lbl = 'Habis'; }
                    elseif ($s <= $batas)  { $warna = 'warning'; $lbl = 'Menipis'; }
                    else                   { $warna = 'success'; $lbl = 'Aman'; }
                ?>
                    <tr>
                        <td><?= $i + 1 ?></td>
                        <td><?= e($b['nama_barang']) ?></td>
                        <td class="small text-muted"><?= e($b['nama_kategori']) ?></td>
                        <td class="text-end fw-semibold"><?= $s ?> <?= e($b['satuan']) ?></td>
                        <td><span class="badge rounded-pill text-bg-<?= $warna ?>"><?= $lbl ?></span></td>
                        <?php if ($bisaEdit): ?>
                            <td class="text-end no-print">
                                <button type="button" class="btn btn-sm btn-soft btn-edit py-1"
                                        data-id="<?= (int) $b['id_barang'] ?>"
                                        data-nama="<?= e($b['nama_barang']) ?>"
                                        data-stok="<?= $s ?>"
                                        data-satuan="<?= e($b['satuan']) ?>">Edit stok</button>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?= ttdLaporan() ?>

<?php if ($bisaEdit): ?>
<!-- Modal edit stok (khusus super admin) -->
<div class="modal fade no-print" id="modalStok" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" method="post" action="proses_stok.php" style="border-radius:16px">
            <?= csrfField() ?>
            <input type="hidden" name="id_barang" id="mId">
            <div class="modal-header">
                <h5 class="modal-title">Edit Stok</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <p class="mb-2 fw-semibold" id="mNama"></p>
                <label class="form-label" for="mStok">Jumlah stok baru (<span id="mSatuan"></span>)</label>
                <input type="number" class="form-control" name="stok" id="mStok" min="0" max="100000" required>
                <div class="form-text">Angka ini langsung menggantikan stok yang tercatat.</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-soft" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-navy px-4">Simpan</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
<?php if ($bisaEdit): ?>
<script>
document.addEventListener('click', function (ev) {
    const t = ev.target.closest('.btn-edit');
    if (!t) return;
    document.getElementById('mId').value = t.dataset.id;
    document.getElementById('mNama').textContent = t.dataset.nama;
    document.getElementById('mSatuan').textContent = t.dataset.satuan;
    document.getElementById('mStok').value = t.dataset.stok;
    new bootstrap.Modal(document.getElementById('modalStok')).show();
});
</script>
<?php endif; ?>
