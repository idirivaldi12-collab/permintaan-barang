<?php
session_start();

if (empty($_SESSION['boleh_ajukan'])) {
    header('Location: index.php');
    exit;
}

require_once __DIR__ . '/../classes/Lokasi.php';
require_once __DIR__ . '/../classes/Barang.php';
require_once __DIR__ . '/../classes/Permohonan.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ajukan.php');
    exit;
}

$nama     = trim($_POST['nama'] ?? '');
$email    = trim($_POST['email'] ?? '');
$noHp     = trim($_POST['no_hp'] ?? '');
$idLokasi = (int) ($_POST['id_lokasi'] ?? 0);
$posisi   = trim($_POST['posisi_kerja'] ?? '');
$idBarang = $_POST['id_barang'] ?? [];
$jumlah   = $_POST['jumlah'] ?? [];

$errors = [];

// ----- Validasi data diri -----
if ($nama === '' || mb_strlen($nama) > 100) {
    $errors[] = 'Nama wajib diisi (maksimal 100 karakter).';
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Format email tidak valid.';
}
if (!preg_match('/^[0-9+\-\s]{8,20}$/', $noHp)) {
    $errors[] = 'No. HP tidak valid (8-20 karakter, hanya angka, + dan -).';
}

// ----- Validasi lokasi & posisi -----
$lokasi = $idLokasi > 0 ? (new Lokasi())->cari($idLokasi) : null;
if (!$lokasi) {
    $errors[] = 'Lokasi kerja wajib dipilih.';
} else {
    $daftarPosisi = Lokasi::daftarPosisi($lokasi);
    if ($daftarPosisi !== null) {
        if (!in_array($posisi, $daftarPosisi, true)) {
            $errors[] = 'Posisi kerja wajib dipilih.';
        }
    } elseif ($posisi === '' || mb_strlen($posisi) > 50) {
        $errors[] = 'Posisi kerja wajib diisi (maksimal 50 karakter).';
    }
}

// ----- Validasi barang (barang yang sama digabung jumlahnya) -----
$items = [];
if (!is_array($idBarang) || !is_array($jumlah)) {
    $errors[] = 'Data barang tidak valid.';
} else {
    foreach ($idBarang as $i => $id) {
        $id  = (int) $id;
        $jml = (int) ($jumlah[$i] ?? 0);
        if ($id <= 0) {
            continue; // baris kosong dilewati
        }
        if ($jml < 1 || $jml > 999) {
            $errors[] = 'Jumlah barang harus antara 1 dan 999.';
            break;
        }
        $items[$id] = ($items[$id] ?? 0) + $jml;
    }
}
if (!$items) {
    $errors[] = 'Pilih minimal satu barang.';
} elseif (count((new Barang())->idYangAda(array_keys($items))) !== count($items)) {
    $errors[] = 'Ada barang yang tidak dikenali.';
}

// ----- Jika ada error, kembali ke form dengan isian lama -----
if ($errors) {
    $_SESSION['errors'] = $errors;
    $_SESSION['old']    = $_POST;
    header('Location: ajukan.php');
    exit;
}

// ----- Simpan -----
try {
    $kode = (new Permohonan())->buat([
        'nama_pemohon' => $nama,
        'email'        => $email,
        'no_hp'        => $noHp,
        'id_lokasi'    => $idLokasi,
        'posisi_kerja' => $posisi,
    ], $items);
} catch (Throwable $e) {
    $_SESSION['errors'] = ['Terjadi kesalahan saat menyimpan. Silakan coba lagi.'];
    $_SESSION['old']    = $_POST;
    header('Location: ajukan.php');
    exit;
}

unset($_SESSION['boleh_ajukan']);
header('Location: struk.php?kode=' . urlencode($kode));
exit;
