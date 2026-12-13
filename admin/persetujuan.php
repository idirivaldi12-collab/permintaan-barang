<?php
require_once __DIR__ . '/../includes/admin_init.php';
require_once __DIR__ . '/../classes/Permohonan.php';

$tab = [
    'menunggu'      => 'Menunggu',
    'belum_diambil' => 'Belum diambil',
    'sudah_diambil' => 'Sudah diambil',
    'ditolak'       => 'Ditolak',
    'semua'         => 'Semua',
];
$filter = $_GET['filter'] ?? 'menunggu';
if (!isset($tab[$filter])) {
    $filter = 'menunggu';
}
$cari = trim($_GET['cari'] ?? '');

$pm     = new Permohonan();
$hitung = $pm->hitungPerFilter();
$rows   = $pm->daftar($filter, $cari);

$judul     = 'Persetujuan';
$menuAktif = 'persetujuan';
require __DIR__ . '/../includes/admin_header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3">
    <div>
        <h2 class="page-title">Persetujuan Permohonan</h2>
        <p class="page-sub">Setujui atau tolak pengajuan, dan pantau apakah barang sudah diambil.</p>
    </div>
    <form method="get" class="d-flex gap-2">
        <input type="hidden" name="filter" value="<?= e($filter) ?>">
        <input type="search" name="cari" class="form-control" placeholder="Cari kode atau nama" value="<?= e($cari) ?>" style="min-width:210px">
        <button class="btn btn-navy px-3" type="submit">Cari</button>
    </form>
</div>

<ul class="nav nav-pills admin-pills gap-2 mb-3">
    <?php foreach ($tab as $kunci => $label): ?>
        <li class="nav-item">
            <a class="nav-link <?= $filter === $kunci ? 'active' : '' ?>" href="?filter=<?= e($kunci) ?>">
                <?= e($label) ?>
                <span class="badge <?= $filter === $kunci ? 'text-bg-light' : 'text-bg-secondary' ?>"><?= (int) $hitung[$kunci] ?></span>
            </a>
        </li>
    <?php endforeach; ?>
</ul>

<div class="table-card">
    <?php if (!$rows): ?>
        <div class="empty-state">
            <?= $cari !== '' ? 'Tidak ada hasil untuk pencarian tersebut.' : 'Belum ada data pada kategori ini.' ?>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table align-middle table-hover">
                <thead>
                    <tr>
                        <th>Kode</th><th>Diajukan</th><th>Pemohon</th><th>Lokasi</th>
                        <th class="text-center">Barang</th><th>Persetujuan</th><th>Pengambilan</th><th></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $r): ?>
                    <tr>
                        <td class="font-monospace small"><?= e($r['kode_permohonan']) ?></td>
                        <td class="small text-nowrap"><?= e(formatTanggal($r['tanggal_pengajuan'])) ?></td>
                        <td><?= e($r['nama_pemohon']) ?></td>
                        <td class="small"><?= e($r['nama_lokasi']) ?><div class="text-muted"><?= e($r['posisi_kerja']) ?></div></td>
                        <td class="text-center small"><?= (int) $r['jenis'] ?> jenis<div class="text-muted"><?= (int) $r['total_item'] ?> item</div></td>
                        <td><?= badgeStatus($r['status']) ?></td>
                        <td><?= badgePengambilan($r['status'], $r['status_pengambilan']) ?></td>
                        <td class="text-end">
                            <a class="btn btn-sm btn-navy" href="detail_permohonan.php?id=<?= (int) $r['id_permohonan'] ?>">Detail</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
