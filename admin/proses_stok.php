<?php
require_once __DIR__ . '/../includes/admin_init.php';
require_once __DIR__ . '/../classes/Barang.php';

Admin::wajibSuperAdmin(); // hanya super admin yang boleh mengubah stok

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: stok.php');
    exit;
}
if (!cekCsrf()) {
    flash('danger', 'Sesi tidak valid. Silakan coba lagi.');
    header('Location: stok.php');
    exit;
}

$idBarang = (int) ($_POST['id_barang'] ?? 0);
$stokRaw  = $_POST['stok'] ?? '';

if ($idBarang <= 0 || !ctype_digit((string) $stokRaw) || (int) $stokRaw > 100000) {
    flash('danger', 'Data stok tidak valid (harus angka bulat 0 - 100000).');
    header('Location: stok.php');
    exit;
}

$ok = (new Barang())->perbaruiStok($idBarang, (int) $stokRaw);
flash($ok ? 'success' : 'warning', $ok ? 'Stok berhasil diperbarui.' : 'Tidak ada perubahan (angka stok sama atau barang tidak ditemukan).');
header('Location: stok.php');
exit;
