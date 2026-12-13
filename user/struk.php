<?php
require_once __DIR__ . '/../classes/Permohonan.php';

function tgl(?string $t): string
{
    return $t ? date('d/m/Y H:i', strtotime($t)) : '';
}

$kode = strtoupper(trim($_GET['kode'] ?? ''));
$modelPermohonan = new Permohonan();
$p = $kode !== '' ? $modelPermohonan->cariByKode($kode) : null;

$judul     = 'Struk Permohonan';
$heroJudul = 'Struk Permohonan';
$heroSub   = 'Pantau status permohonan barang Anda di sini.';
require __DIR__ . '/../includes/header.php';

if (!$p): ?>
    <div class="panel text-center">
        <div class="mb-2" style="font-size:2rem">🔍</div>
        <p class="mb-3">Permohonan dengan kode <strong><?= e($kode) ?></strong> tidak ditemukan.<br>
            <span class="text-muted">Periksa kembali kodenya.</span></p>
        <a href="index.php" class="btn-brand text-decoration-none d-inline-block">Kembali ke form</a>
    </div>
<?php
    require __DIR__ . '/../includes/footer.php';
    exit;
endif;

$items = $modelPermohonan->detail((int) $p['id_permohonan']);

$s   = $p['status'];
$amb = $p['status_pengambilan'];

// Status tiap tahap pada indikator
$step2 = $s === 'disetujui' ? 'done' : ($s === 'ditolak' ? 'rejected' : 'current');
$step3 = $s === 'disetujui' ? ($amb === 'sudah_diambil' ? 'done' : 'current') : '';
$lbl2  = $s === 'disetujui' ? 'Disetujui' : ($s === 'ditolak' ? 'Ditolak' : 'Menunggu');
?>

<div class="receipt">
    <div class="receipt-head">
        <img src="../assets/img/logo-dukcapil.png" class="receipt-logo" alt="Logo Dukcapil">
        <div><small>STRUK PERMOHONAN BARANG</small></div>
        <div class="kode"><?= e($p['kode_permohonan']) ?></div>
        <small>DISDUKCAPIL Karawang - Bidang Adminduk</small>
    </div>

    <div class="receipt-body">
        <div class="stepper">
            <div class="step done">
                <div class="dot">&#10003;</div>
                <span class="lbl">Diajukan</span>
                <span class="tgl"><?= tgl($p['tanggal_pengajuan']) ?></span>
            </div>
            <div class="step <?= $step2 ?>">
                <div class="dot"><?= $step2 === 'done' ? '&#10003;' : ($step2 === 'rejected' ? '&#10005;' : '2') ?></div>
                <span class="lbl"><?= $lbl2 ?></span>
                <span class="tgl"><?= $s !== 'menunggu' ? tgl($p['tanggal_diproses']) : '' ?></span>
            </div>
            <div class="step <?= $step3 ?>">
                <div class="dot"><?= $step3 === 'done' ? '&#10003;' : '3' ?></div>
                <span class="lbl">Diambil</span>
                <span class="tgl"><?= $step3 === 'done' ? tgl($p['tanggal_diambil']) : '' ?></span>
            </div>
        </div>

        <div class="mt-3">
            <?php if ($s === 'menunggu'): ?>
                <div class="note note-warning">Permohonan sedang menunggu persetujuan petugas gudang. Simpan kode di atas, lalu muat ulang halaman ini untuk melihat status terbaru.</div>
            <?php elseif ($s === 'disetujui' && $amb === 'belum_diambil'): ?>
                <div class="note note-info">Permohonan disetujui<?= $p['nama_admin'] ? ' oleh ' . e($p['nama_admin']) : '' ?>. Silakan ambil barang di gudang dan tunjukkan struk ini kepada petugas.</div>
            <?php elseif ($s === 'disetujui'): ?>
                <div class="note note-success">Barang sudah diambil. Terima kasih.</div>
            <?php else: ?>
                <div class="note note-danger">Permohonan ditolak. Silakan hubungi petugas gudang atau ajukan kembali.</div>
            <?php endif; ?>
        </div>

        <div class="tear"></div>

        <div class="kv"><span>Nama</span><span><?= e($p['nama_pemohon']) ?></span></div>
        <div class="kv"><span>Email</span><span><?= e($p['email']) ?></span></div>
        <div class="kv"><span>No. HP</span><span><?= e($p['no_hp']) ?></span></div>
        <div class="kv"><span>Lokasi</span><span><?= e($p['nama_lokasi']) ?> - <?= e($p['posisi_kerja']) ?></span></div>

        <div class="tear"></div>

        <div class="fw-bold mb-1">Daftar Barang</div>
        <?php foreach ($items as $it): ?>
            <div class="item-line">
                <span><?= e($it['nama_barang']) ?></span>
                <span class="jml"><?= (int) $it['jumlah'] ?> <?= e($it['satuan']) ?></span>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<div class="d-flex flex-wrap gap-2 mt-3 no-print">
    <a href="struk.php?kode=<?= urlencode($p['kode_permohonan']) ?>" class="btn-soft text-decoration-none">Muat ulang status</a>
    <button type="button" class="btn-soft" onclick="window.print()">Cetak struk</button>
    <a href="index.php" class="btn-brand text-decoration-none ms-auto">Ajukan baru</a>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
