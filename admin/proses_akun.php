<?php
require_once __DIR__ . '/../includes/admin_init.php';
Admin::wajibSuperAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: kelola_akun.php');
    exit;
}
if (!cekCsrf()) {
    flash('danger', 'Sesi tidak valid. Silakan coba lagi.');
    header('Location: kelola_akun.php');
    exit;
}

$admin = new Admin();
$aksi  = $_POST['aksi'] ?? '';
$id    = (int) ($_POST['id'] ?? 0);

$nama       = trim((string) ($_POST['nama'] ?? ''));
$username   = trim((string) ($_POST['username'] ?? ''));
$password   = (string) ($_POST['password'] ?? '');
$konfirmasi = (string) ($_POST['konfirmasi'] ?? '');

$polaUsername = '/^[A-Za-z0-9_]{4,30}$/';
$ok    = false;
$pesan = 'Aksi tidak dikenali.';

switch ($aksi) {
    case 'tambah':
        if ($nama === '' || mb_strlen($nama) > 100) {
            $pesan = 'Nama wajib diisi (maksimal 100 karakter).';
        } elseif (!preg_match($polaUsername, $username)) {
            $pesan = 'Username harus 4-30 karakter: huruf, angka, atau garis bawah.';
        } elseif (strlen($password) < 8) {
            $pesan = 'Password minimal 8 karakter.';
        } elseif ($password !== $konfirmasi) {
            $pesan = 'Konfirmasi password tidak sama.';
        } elseif ($admin->usernameDipakai($username)) {
            $pesan = 'Username sudah dipakai.';
        } else {
            $ok    = $admin->tambah($nama, $username, $password, 'admin');
            $pesan = $ok ? "Admin baru \"$username\" berhasil ditambahkan." : 'Gagal menambahkan admin.';
        }
        break;

    case 'ubah':
        if ($id <= 0 || $nama === '' || mb_strlen($nama) > 100) {
            $pesan = 'Nama wajib diisi (maksimal 100 karakter).';
        } elseif (!preg_match($polaUsername, $username)) {
            $pesan = 'Username harus 4-30 karakter: huruf, angka, atau garis bawah.';
        } else {
            $hasil = $admin->ubahProfil($id, $nama, $username);
            $ok    = $hasil['ok'];
            $pesan = $hasil['pesan'];
        }
        break;

    case 'password':
        if ($id <= 0 || !$admin->cari($id)) {
            $pesan = 'Akun tidak ditemukan.';
        } elseif (strlen($password) < 8) {
            $pesan = 'Password minimal 8 karakter.';
        } elseif ($password !== $konfirmasi) {
            $pesan = 'Konfirmasi password tidak sama.';
        } else {
            $ok    = $admin->ubahPassword($id, $password);
            $pesan = $ok ? 'Password berhasil diubah.' : 'Password tidak berubah.';
        }
        break;

    case 'status':
        $status = $_POST['status'] ?? '';
        if ($id <= 0 || !in_array($status, ['aktif', 'nonaktif'], true)) {
            $pesan = 'Data tidak valid.';
        } else {
            $hasil = $admin->ubahStatus($id, $status, (int) $_SESSION['id_admin']);
            $ok    = $hasil['ok'];
            $pesan = $hasil['pesan'];
        }
        break;
}

flash($ok ? 'success' : 'danger', $pesan);
header('Location: kelola_akun.php');
exit;
