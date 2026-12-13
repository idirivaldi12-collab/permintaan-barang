<?php
session_start();

// Form hanya bisa dibuka setelah pemohon mengklik lingkaran di halaman awal.
if (empty($_SESSION['boleh_ajukan'])) {
    header('Location: index.php');
    exit;
}
require_once __DIR__ . '/../classes/Lokasi.php';
require_once __DIR__ . '/../classes/Barang.php';

$daftarLokasi      = (new Lokasi())->semua();
$barangPerKategori = (new Barang())->semuaPerKategori();

// Pesan error & isian lama (jika validasi gagal)
$errors = $_SESSION['errors'] ?? [];
$old    = $_SESSION['old'] ?? [];
unset($_SESSION['errors'], $_SESSION['old']);

// Pilihan posisi kerja per lokasi
$posisiMap = [];
foreach ($daftarLokasi as $l) {
    $posisiMap[$l['id_lokasi']] = Lokasi::daftarPosisi($l);
}

// Barang lama yang dipilih (untuk dipulihkan saat error)
$oldItems = [];
foreach (($old['id_barang'] ?? []) as $i => $id) {
    $oldItems[] = ['id' => $id, 'jumlah' => $old['jumlah'][$i] ?? 1];
}

$labelJenis = [
    'gedung' => 'Gedung', 'mpp' => 'Mal Pelayanan Publik', 'rsud' => 'RSUD',
    'gerai' => 'Gerai', 'kecamatan' => 'Kecamatan',
];
$lokasiPerJenis = [];
foreach ($daftarLokasi as $l) {
    $lokasiPerJenis[$l['jenis_lokasi']][] = $l;
}

$judul     = 'Form Permohonan Barang';
$heroJudul = 'Ajukan Permintaan Barang';
$heroSub   = 'Isi data, pilih barang, lalu kirim.';
$heroLangkah = ['Isi data', 'Pilih barang', 'Tunggu persetujuan'];
require __DIR__ . '/../includes/header.php';
?>

<?php if ($errors): ?>
    <div class="alert alert-danger shadow-sm">
        <strong>Permohonan belum terkirim:</strong>
        <ul class="mb-0 mt-1">
            <?php foreach ($errors as $err): ?>
                <li><?= e($err) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form action="proses_ajukan.php" method="post" id="formPermohonan" novalidate>
    <div class="panel">
        <div class="sec-title"><span class="sec-no">1</span> Data Pemohon</div>

        <div class="mb-3">
            <label class="form-label" for="nama">Nama lengkap</label>
            <input type="text" class="form-control" id="nama" name="nama" maxlength="100"
                   placeholder="Nama Anda" value="<?= e($old['nama'] ?? '') ?>" required>
        </div>
        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label" for="email">Email</label>
                <input type="email" class="form-control" id="email" name="email" maxlength="100"
                       placeholder="nama@email.com" value="<?= e($old['email'] ?? '') ?>" required>
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label" for="no_hp">No. HP</label>
                <input type="tel" class="form-control" id="no_hp" name="no_hp" maxlength="20"
                       placeholder="08xxxxxxxxxx" value="<?= e($old['no_hp'] ?? '') ?>" required>
            </div>
        </div>
        <div class="row">
            <div class="col-md-6 mb-3 mb-md-0">
                <label class="form-label" for="id_lokasi">Lokasi kerja</label>
                <select class="form-select" id="id_lokasi" name="id_lokasi" required>
                    <option value="">Pilih lokasi</option>
                    <?php foreach ($lokasiPerJenis as $jenis => $list): ?>
                        <optgroup label="<?= e($labelJenis[$jenis] ?? $jenis) ?>">
                            <?php foreach ($list as $l): ?>
                                <option value="<?= (int) $l['id_lokasi'] ?>"><?= e($l['nama_lokasi']) ?></option>
                            <?php endforeach; ?>
                        </optgroup>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Posisi kerja</label>
                <div id="wadahPosisi"></div>
            </div>
        </div>
    </div>

    <div class="panel">
        <div class="sec-title">
            <span class="sec-no">2</span> Barang yang Diminta
            <span class="count"><span id="jumlahJenis">0</span> jenis</span>
        </div>

        <div class="item-head"><span>Barang</span><span class="text-center">Jumlah</span><span></span></div>
        <div id="daftarBarang"></div>

        <button type="button" class="btn-add" id="btnTambah">
            <span class="plus">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="3" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
            </span>
            Tambah barang lain
        </button>
    </div>

    <button type="submit" class="btn-submit" id="btnAjukan">Ajukan Permohonan</button>
</form>

<div class="panel mt-4">
    <div class="sec-title" style="margin-bottom:12px">Sudah mengajukan?</div>
    <form action="struk.php" method="get" class="row g-2">
        <div class="col-8 col-sm-9">
            <input type="text" class="form-control" name="kode" placeholder="Masukkan kode, mis. REQ-20261114-001" required>
        </div>
        <div class="col-4 col-sm-3 d-grid">
            <button type="submit" class="btn-soft">Cek status</button>
        </div>
    </form>
</div>

<!-- Template satu baris barang -->
<template id="tplBaris">
    <div class="item-row baris-barang">
        <select name="id_barang[]" class="form-select item-select" required>
            <option value="">Pilih barang</option>
            <?php foreach ($barangPerKategori as $kategori => $list): ?>
                <optgroup label="<?= e($kategori) ?>">
                    <?php foreach ($list as $b): ?>
                        <option value="<?= (int) $b['id_barang'] ?>">
                            <?= e($b['nama_barang']) ?> (stok: <?= (int) $b['stok'] ?> <?= e($b['satuan']) ?>)
                        </option>
                    <?php endforeach; ?>
                </optgroup>
            <?php endforeach; ?>
        </select>
        <input type="number" name="jumlah[]" class="form-control qty" min="1" max="999" value="1" inputmode="numeric" required>
        <button type="button" class="btn-trash btn-hapus" title="Hapus barang" aria-label="Hapus barang">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#dc2626" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="3 6 5 6 21 6"/>
                <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/>
                <path d="M10 11v6M14 11v6"/>
                <path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/>
            </svg>
        </button>
    </div>
</template>

<script>
const posisiMap = <?= json_encode($posisiMap) ?>;
const oldData   = <?= json_encode(['id_lokasi' => $old['id_lokasi'] ?? '', 'posisi' => $old['posisi_kerja'] ?? '']) ?>;
const oldItems  = <?= json_encode($oldItems) ?>;

const selLokasi    = document.getElementById('id_lokasi');
const wadahPosisi  = document.getElementById('wadahPosisi');
const daftarBarang = document.getElementById('daftarBarang');
const tplBaris     = document.getElementById('tplBaris');
const labelJumlah  = document.getElementById('jumlahJenis');

// ----- Posisi kerja: dropdown bila ada daftar, kolom teks bila tidak -----
function buatPosisi(idLokasi, nilai) {
    wadahPosisi.innerHTML = '';
    let el;
    if (!idLokasi) {
        el = document.createElement('input');
        el.className = 'form-control';
        el.disabled = true;
        el.placeholder = 'Pilih lokasi terlebih dahulu';
        wadahPosisi.appendChild(el);
        return;
    }
    const daftar = posisiMap[idLokasi];
    if (daftar) {
        el = document.createElement('select');
        el.className = 'form-select';
        el.innerHTML = '<option value="">Pilih posisi</option>';
        daftar.forEach(p => {
            const o = document.createElement('option');
            o.value = p;
            o.textContent = p;
            el.appendChild(o);
        });
    } else {
        el = document.createElement('input');
        el.type = 'text';
        el.className = 'form-control';
        el.maxLength = 50;
        el.placeholder = 'Contoh: Operator Pelayanan';
    }
    el.name = 'posisi_kerja';
    el.required = true;
    if (nilai) el.value = nilai;
    wadahPosisi.appendChild(el);
}
selLokasi.addEventListener('change', () => buatPosisi(selLokasi.value, ''));

// ----- Baris barang -----
function hitungJenis() {
    let n = 0;
    daftarBarang.querySelectorAll('.item-select').forEach(s => { if (s.value) n++; });
    labelJumlah.textContent = n;
}
function tambahBaris(id, jumlah) {
    const baris = tplBaris.content.cloneNode(true);
    if (id) baris.querySelector('select').value = id;
    if (jumlah) baris.querySelector('input').value = jumlah;
    daftarBarang.appendChild(baris);
    hitungJenis();
}
document.getElementById('btnTambah').addEventListener('click', () => tambahBaris());
daftarBarang.addEventListener('change', hitungJenis);
daftarBarang.addEventListener('click', (ev) => {
    const tombol = ev.target.closest('.btn-hapus');
    if (!tombol) return;
    const baris = tombol.closest('.baris-barang');
    if (daftarBarang.querySelectorAll('.baris-barang').length > 1) {
        baris.remove();
    } else { // baris terakhir: kosongkan saja
        baris.querySelector('select').value = '';
        baris.querySelector('input').value = 1;
    }
    hitungJenis();
});

// ----- Pemulihan isian & kondisi awal -----
if (oldData.id_lokasi) selLokasi.value = oldData.id_lokasi;
buatPosisi(selLokasi.value, oldData.posisi);
if (oldItems.length) oldItems.forEach(i => tambahBaris(i.id, i.jumlah)); else tambahBaris();

// ----- Cegah klik ganda -----
document.getElementById('formPermohonan').addEventListener('submit', function (ev) {
    if (!this.checkValidity()) {
        ev.preventDefault();
        this.reportValidity();
        return;
    }
    const btn = document.getElementById('btnAjukan');
    btn.disabled = true;
    btn.textContent = 'Mengirim...';
});
</script>

<?php require __DIR__ . '/../includes/footer.php'; ?>
