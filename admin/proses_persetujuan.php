<?php
require_once __DIR__ . '/../includes/admin_init.php';
require_once __DIR__ . '/../classes/Permohonan.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: persetujuan.php');
    exit;
}

$id   = (int) ($_POST['id'] ?? 0);
$aksi = $_POST['aksi'] ?? '';

if (!cekCsrf()) {
    flash('danger', 'Sesi tidak valid. Silakan coba lagi.');
    header('Location: persetujuan.php');
    exit;
}
if ($id <= 0) {
    flash('danger', 'Permohonan tidak valid.');
    header('Location: persetujuan.php');
    exit;
}

$pm      = new Permohonan();
$idAdmin = (int) $_SESSION['id_admin'];

switch ($aksi) {
    case 'setujui':
        $hasil = $pm->setujui($id, $idAdmin);
        break;
    case 'tolak':
        $hasil = $pm->tolak($id, $idAdmin);
        break;
    case 'diambil':
        $hasil = $pm->tandaiDiambil($id);
        break;
    default:
        $hasil = ['ok' => false, 'pesan' => 'Aksi tidak dikenali.'];
}

flash($hasil['ok'] ? 'success' : 'danger', $hasil['pesan']);
header('Location: detail_permohonan.php?id=' . $id);
exit;
