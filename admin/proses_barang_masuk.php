<?php
require_once __DIR__ . '/../includes/admin_init.php';
Admin::wajibSuperAdmin();
require_once __DIR__ . '/../classes/BarangMasuk.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: barang_masuk.php');
    exit;
}
if (!cekCsrf()) {
    flash('danger', 'Sesi tidak valid. Silakan coba lagi.');
    header('Location: barang_masuk.php');
    exit;
}

$idBarang   = (int) ($_POST['id_barang'] ?? 0);
$jumlahRaw  = (string) ($_POST['jumlah'] ?? '');
$tanggal    = (string) ($_POST['tanggal'] ?? '');
$keterangan = trim((string) ($_POST['keterangan'] ?? ''));

$error = null;
if ($idBarang <= 0) {
    $error = 'Pilih barang terlebih dahulu.';
} elseif (!ctype_digit($jumlahRaw) || (int) $jumlahRaw < 1 || (int) $jumlahRaw > 100000) {
    $error = 'Jumlah harus angka bulat antara 1 dan 100000.';
} elseif (!validTanggal($tanggal) || $tanggal > date('Y-m-d')) {
    $error = 'Tanggal masuk tidak valid (tidak boleh melebihi hari ini).';
} elseif (mb_strlen($keterangan) > 255) {
    $error = 'Keterangan maksimal 255 karakter.';
}

if ($error) {
    flash('danger', $error);
    header('Location: barang_masuk.php');
    exit;
}

$hasil = (new BarangMasuk())->tambah($idBarang, (int) $_SESSION['id_admin'], (int) $jumlahRaw, $tanggal, $keterangan);
flash($hasil['ok'] ? 'success' : 'danger', $hasil['pesan']);
header('Location: barang_masuk.php');
exit;
