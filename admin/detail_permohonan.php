<?php
require_once __DIR__ . '/../includes/admin_init.php';
require_once __DIR__ . '/../classes/Permohonan.php';

$pm = new Permohonan();
$id = (int) ($_GET['id'] ?? 0);
$p  = $id > 0 ? $pm->cariById($id) : null;

if (!$p) {
    flash('danger', 'Permohonan tidak ditemukan.');
    header('Location: persetujuan.php');
    exit;
}

$items = $pm->detailDenganStok($id);

// Cek kecukupan stok (hanya relevan untuk yang masih menunggu)
$adaKurang = false;
foreach ($items as $it) {
    if ((int) $it['stok'] < (int) $it['jumlah']) {
        $adaKurang = true;
    }
}

$judul     = 'Detail Permohonan';
$menuAktif = 'persetujuan';
require __DIR__ . '/../includes/admin_header.php';
?>

<div class="mb-3">
    <a href="persetujuan.php" class="text-decoration-none small">&larr; Kembali ke daftar</a>
    <h2 class="page-title mt-1">Permohonan <span class="font-monospace"><?= e($p['kode_permohonan']) ?></span></h2>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="table-card mb-3">
            <div class="card-head">Data Pemohon</div>
            <dl class="info-grid p-3 mb-0">
                <dt>Nama</dt><dd><?= e($p['nama_pemohon']) ?></dd>
                <dt>Email</dt><dd><?= e($p['email']) ?></dd>
                <dt>No. HP</dt><dd><?= e($p['no_hp']) ?></dd>
                <dt>Lokasi</dt><dd><?= e($p['nama_lokasi']) ?> - <?= e($p['posisi_kerja']) ?></dd>
                <dt>Diajukan</dt><dd><?= e(formatTanggal($p['tanggal_pengajuan'])) ?></dd>
            </dl>
        </div>

        <div class="table-card">
            <div class="card-head">Barang yang Diminta</div>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th>Barang</th><th class="text-end">Diminta</th>
                            <?php if ($p['status'] === 'menunggu'): ?><th class="text-end">Stok saat ini</th><th></th><?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($items as $it): $kurang = (int) $it['stok'] < (int) $it['jumlah']; ?>
                        <tr>
                            <td><?= e($it['nama_barang']) ?></td>
                            <td class="text-end fw-semibold"><?= (int) $it['jumlah'] ?> <?= e($it['satuan']) ?></td>
                            <?php if ($p['status'] === 'menunggu'): ?>
                                <td class="text-end"><?= (int) $it['stok'] ?> <?= e($it['satuan']) ?></td>
                                <td>
                                    <?= $kurang
                                        ? '<span class="badge rounded-pill text-bg-danger">Stok kurang</span>'
                                        : '<span class="badge rounded-pill text-bg-success">Cukup</span>' ?>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="table-card">
            <div class="card-head">Status</div>
            <div class="p-3">
                <dl class="info-grid mb-3">
                    <dt>Persetujuan</dt><dd><?= badgeStatus($p['status']) ?></dd>
                    <dt>Pengambilan</dt><dd><?= badgePengambilan($p['status'], $p['status_pengambilan']) ?></dd>
                    <?php if ($p['status'] !== 'menunggu'): ?>
                        <dt>Diproses oleh</dt><dd><?= e($p['nama_admin'] ?? '-') ?></dd>
                        <dt>Waktu proses</dt><dd><?= e(formatTanggal($p['tanggal_diproses'])) ?></dd>
                    <?php endif; ?>
                    <?php if ($p['status_pengambilan'] === 'sudah_diambil'): ?>
                        <dt>Diambil pada</dt><dd><?= e(formatTanggal($p['tanggal_diambil'])) ?></dd>
                    <?php endif; ?>
                </dl>

                <?php if ($p['status'] === 'menunggu'): ?>
                    <?php if ($adaKurang): ?>
                        <div class="alert alert-warning small py-2">
                            Ada barang yang stoknya kurang, jadi permohonan belum bisa disetujui.
                            Tambah stok dulu atau tolak permohonan ini.
                        </div>
                    <?php endif; ?>
                    <div class="d-grid gap-2">
                        <form method="post" action="proses_persetujuan.php" onsubmit="return confirm('Setujui permohonan ini? Stok barang akan dikurangi.')">
                            <?= csrfField() ?>
                            <input type="hidden" name="id" value="<?= (int) $p['id_permohonan'] ?>">
                            <input type="hidden" name="aksi" value="setujui">
                            <button class="btn btn-green w-100 py-2" <?= $adaKurang ? 'disabled' : '' ?>>Setujui permohonan</button>
                        </form>
                        <form method="post" action="proses_persetujuan.php" onsubmit="return confirm('Tolak permohonan ini?')">
                            <?= csrfField() ?>
                            <input type="hidden" name="id" value="<?= (int) $p['id_permohonan'] ?>">
                            <input type="hidden" name="aksi" value="tolak">
                            <button class="btn btn-outline-danger w-100 py-2" style="border-radius:10px">Tolak permohonan</button>
                        </form>
                    </div>
                <?php elseif ($p['status'] === 'disetujui' && $p['status_pengambilan'] === 'belum_diambil'): ?>
                    <p class="small text-muted">Barang sudah disetujui. Tandai setelah pemohon datang dan mengambil barang di gudang.</p>
                    <form method="post" action="proses_persetujuan.php" onsubmit="return confirm('Tandai barang sudah diambil pemohon?')">
                        <?= csrfField() ?>
                        <input type="hidden" name="id" value="<?= (int) $p['id_permohonan'] ?>">
                        <input type="hidden" name="aksi" value="diambil">
                        <button class="btn btn-navy w-100 py-2">Tandai sudah diambil</button>
                    </form>
                <?php elseif ($p['status'] === 'ditolak'): ?>
                    <div class="alert alert-danger small py-2 mb-0">Permohonan ini ditolak.</div>
                <?php else: ?>
                    <div class="alert alert-success small py-2 mb-0">Selesai: barang sudah diambil pemohon.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
